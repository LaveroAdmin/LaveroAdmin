<?php

namespace LaveroAdmin\Admin\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use LaveroAdmin\Admin\Auth\Database\OperationLog;
use LaveroAdmin\Admin\Auth\Database\Passkey;
use LaveroAdmin\Admin\Auth\Session\AdminSessionTracker;
use LaveroAdmin\Admin\Auth\TwoFactor\RecoveryCodes;
use LaveroAdmin\Admin\Auth\TwoFactor\TwoFactorAuthenticator;
use LaveroAdmin\Admin\Auth\WebAuthn\PasskeyService;
use LaveroAdmin\Admin\Facades\Admin;
use LaveroAdmin\Admin\Form;
use LaveroAdmin\Admin\Layout\Content;

class AuthController extends Controller
{
    /**
     * @var string
     */
    protected $loginView = 'admin::login';

    /**
     * Show the login page.
     *
     * @return \Illuminate\Contracts\View\Factory|Redirect|\Illuminate\View\View
     */
    public function getLogin()
    {
        if ($this->guard()->check()) {
            return redirect($this->redirectPath());
        }

        return view($this->loginView, [
            'passkeysEnabled' => $this->passkeysEnabled() && $this->passkeysTableExists(),
        ]);
    }

    /**
     * Handle a login request.
     *
     * @param Request $request
     *
     * @return mixed
     */
    public function postLogin(Request $request)
    {
        $this->loginValidator($request->all())->validate();

        $rate_limit_key = 'login-tries-'.Admin::guardName().'|'.sha1($request->input($this->username()).'|'.$request->ip());

        if (config('admin.auth.throttle_logins', true)) {
            $maxAttempts = config('admin.auth.throttle_attempts', 5);
            if (RateLimiter::tooManyAttempts($rate_limit_key, $maxAttempts)) {
                $seconds = RateLimiter::availableIn($rate_limit_key);

                $message = Lang::has('auth.throttle')
                    ? trans('auth.throttle', ['seconds' => $seconds])
                    : (Lang::has('admin.throttle_logins')
                        ? trans('admin.throttle_logins', ['seconds' => $seconds])
                        : "Too many login attempts. Please try again in {$seconds} seconds.");

                return back()->withInput()->withErrors([
                    $this->username() => $message,
                ]);
            }
        }

        $credentials = $request->only([$this->username(), 'password']);
        $remember    = $request->get('remember', false);

        if ($this->guard()->attempt($credentials, $remember)) {
            RateLimiter::clear($rate_limit_key);

            $user = $this->guard()->user();
            if ($user && method_exists($user, 'hasTwoFactorEnabled') && $user->hasTwoFactorEnabled()) {
                $userId = $user->getAuthIdentifier();
                $this->guard()->logout();
                $request->session()->put('admin.2fa.user_id', $userId);
                $request->session()->put('admin.2fa.remember', $remember);
                $request->session()->put('admin.2fa.expires_at', now()->addMinutes(10)->timestamp);

                return redirect(admin_url('auth/2fa'));
            }

            return $this->sendLoginResponse($request);
        }

        if (config('admin.auth.throttle_logins', true)) {
            $throttle_timeout = config('admin.auth.throttle_timeout', 900);
            RateLimiter::hit($rate_limit_key, $throttle_timeout);
        }

        return back()->withInput()->withErrors([
            $this->username() => $this->getFailedLoginMessage(),
        ]);
    }

    /**
     * Get a validator for an incoming login request.
     *
     * @param array $data
     *
     * @return \Illuminate\Contracts\Validation\Validator
     */
    protected function loginValidator(array $data)
    {
        return Validator::make($data, [
            $this->username() => 'required',
            'password'        => 'required',
        ]);
    }

    /**
     * Handle user logout via POST.
     *
     * @param Request $request Incoming request.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function postLogout(Request $request)
    {
        AdminSessionTracker::forgetCurrent($request);

        $this->guard()->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect(config('admin.route.prefix'));
    }

    /**
     * Legacy logout alias delegating to postLogout().
     *
     * @param Request $request Incoming request.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function getLogout(Request $request)
    {
        return $this->postLogout($request);
    }

    /**
     * Render the redesigned tabbed account settings page.
     *
     * @param Content $content Layout content builder.
     *
     * @return Content
     */
    public function getSetting(Content $content)
    {
        $user = Admin::user();
        $connection = config('admin.database.connection') ?: config('database.default');

        $roles = method_exists($user, 'roles') ? $user->roles()->get() : collect();
        $permissions = method_exists($user, 'allPermissions') ? $user->allPermissions() : collect();

        $apiTokensTable = config('admin.database.api_tokens_table', 'admin_api_tokens');
        $apiTokensTableExists = Schema::connection($connection)->hasTable($apiTokensTable);
        $tokens = ($apiTokensTableExists && method_exists($user, 'apiTokens'))
            ? $user->apiTokens()->latest('id')->get()
            : collect();

        $operationLogEnabled = (bool) config('admin.operation_log.enable', true);
        $operationLogTable = config('admin.database.operation_log_table', 'admin_operation_log');
        $operationLogExists = $operationLogEnabled && Schema::connection($connection)->hasTable($operationLogTable);
        $recentLogs = $operationLogExists
            ? OperationLog::query()
                ->where('user_id', $user->getAuthIdentifier())
                ->latest('id')
                ->limit(15)
                ->get()
            : collect();

        $passkeysEnabled = $this->passkeysEnabled();
        $passkeysTableExists = $passkeysEnabled && $this->passkeysTableExists();
        $passkeys = ($passkeysTableExists && method_exists($user, 'passkeys'))
            ? $user->passkeys()->latest('id')->get()
            : collect();

        $sessionsEnabled = AdminSessionTracker::isEnabled();
        $sessionsTableExists = $sessionsEnabled && AdminSessionTracker::tableExists();
        $currentSessionId = request()->hasSession() ? (string) request()->session()->getId() : '';
        $sessions = ($sessionsTableExists && method_exists($user, 'adminSessions'))
            ? $user->adminSessions()->active()->orderByDesc('last_activity_at')->orderByDesc('id')->get()
            : collect();

        $allowedTabs = ['profile', 'security'];
        if ($sessionsEnabled) {
            $allowedTabs[] = 'sessions';
        }
        $allowedTabs[] = 'tokens';
        if ($operationLogEnabled) {
            $allowedTabs[] = 'activity';
        }

        $activeTab = (string) request()->query('tab', 'profile');
        $errors = session('errors');
        if ($errors && method_exists($errors, 'hasBag') && $errors->hasBag('password')) {
            $activeTab = 'security';
        }
        if (!in_array($activeTab, $allowedTabs, true)) {
            $activeTab = 'profile';
        }

        $rawAvatar = method_exists($user, 'getRawOriginal')
            ? $user->getRawOriginal('avatar')
            : ($user->getAttributes()['avatar'] ?? null);

        return $content
            ->title(trans('admin.user_setting'))
            ->body(view('admin::auth.setting', [
                'user'                 => $user,
                'hasCustomAvatar'      => !empty($rawAvatar),
                'roles'                => $roles,
                'permissions'          => $permissions,
                'tokens'               => $tokens,
                'apiTokensTableExists' => $apiTokensTableExists,
                'passkeysEnabled'      => $passkeysEnabled,
                'passkeysTableExists'  => $passkeysTableExists,
                'passkeys'             => $passkeys,
                'sessionsEnabled'      => $sessionsEnabled,
                'sessionsTableExists'  => $sessionsTableExists,
                'sessions'             => $sessions,
                'currentSessionId'     => $currentSessionId,
                'operationLogEnabled'  => $operationLogEnabled,
                'operationLogExists'   => $operationLogExists,
                'recentLogs'           => $recentLogs,
                'activeTab'            => $activeTab,
            ]));
    }

    /**
     * Show 2FA challenge screen.
     *
     * @param Request $request
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\Http\RedirectResponse|\Illuminate\View\View
     */
    public function get2FaChallenge(Request $request)
    {
        $expiresAt = (int) $request->session()->get('admin.2fa.expires_at', 0);
        if (!$request->session()->has('admin.2fa.user_id') || ($expiresAt > 0 && time() > $expiresAt)) {
            $request->session()->forget(['admin.2fa.user_id', 'admin.2fa.remember', 'admin.2fa.expires_at']);

            return redirect(admin_url('auth/login'));
        }

        return view('admin::auth.2fa');
    }

    /**
     * Verify 2FA challenge.
     *
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\Http\Response
     */
    public function post2FaChallenge(Request $request)
    {
        $expiresAt = (int) $request->session()->get('admin.2fa.expires_at', 0);
        if (!$request->session()->has('admin.2fa.user_id') || ($expiresAt > 0 && time() > $expiresAt)) {
            $request->session()->forget(['admin.2fa.user_id', 'admin.2fa.remember', 'admin.2fa.expires_at']);

            return redirect(admin_url('auth/login'));
        }

        $request->validate([
            'code' => 'required|string',
        ]);

        $userId = $request->session()->get('admin.2fa.user_id');
        $rateKey = '2fa-tries-'.Admin::guardName().'|'.sha1($userId.'|'.$request->ip());
        $maxAttempts = (int) config('admin.auth.throttle_attempts', 5);
        $decaySeconds = (int) config('admin.auth.throttle_timeout', 900);

        if (config('admin.auth.throttle_logins', true) && RateLimiter::tooManyAttempts($rateKey, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($rateKey);

            return back()->withErrors([
                'code' => Lang::has('admin.throttle_logins')
                    ? trans('admin.throttle_logins', ['seconds' => $seconds])
                    : "Too many attempts. Please try again in {$seconds} seconds.",
            ]);
        }

        $userModel = config('admin.database.users_model');
        $user = $userModel::find($userId);

        if (!$user) {
            $request->session()->forget(['admin.2fa.user_id', 'admin.2fa.remember', 'admin.2fa.expires_at']);

            return redirect(admin_url('auth/login'));
        }

        $code = trim((string) $request->input('code'));
        $totp = new TwoFactorAuthenticator();
        $valid = false;

        if (strlen($code) === 6 && ctype_digit($code)) {
            $matchedSlice = $totp->verifyKeyWithTimeSlice((string) $user->two_factor_secret, $code);
            if ($matchedSlice !== null) {
                $replayKey = 'admin:2fa:used:'.$userId.':'.$matchedSlice;
                if (Cache::add($replayKey, 1, 120)) {
                    $valid = true;
                }
            }
        }

        if (!$valid && !empty($user->two_factor_recovery_codes)) {
            $remaining = RecoveryCodes::verifyAndConsume($user->two_factor_recovery_codes, $code);
            if ($remaining !== false) {
                $user->two_factor_recovery_codes = $remaining;
                $user->save();
                $valid = true;
            }
        }

        if ($valid) {
            RateLimiter::clear($rateKey);
            $remember = $request->session()->get('admin.2fa.remember', false);
            $this->guard()->loginUsingId($userId, $remember);
            $request->session()->forget(['admin.2fa.user_id', 'admin.2fa.remember', 'admin.2fa.expires_at']);

            return $this->sendLoginResponse($request, '2fa');
        }

        if (config('admin.auth.throttle_logins', true)) {
            RateLimiter::hit($rateKey, $decaySeconds);
        }

        return back()->withErrors([
            'code' => trans('admin.two_factor_invalid_code_or_recovery'),
        ]);
    }

    /**
     * Setup 2FA: generate secret and QR code and store pending state in session.
     *
     * @param Request $request Incoming request.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function setup2Fa(Request $request)
    {
        $user = Admin::user();
        $totp = new TwoFactorAuthenticator();
        $secret = $totp->generateSecretKey();
        $company = config('admin.name', 'Lavero Admin');
        $qrUrl = $totp->getQrCodeUrl($company, $user->username, $secret);
        $recoveryCodes = RecoveryCodes::generate(8);

        $request->session()->put('admin.2fa.pending_secret', $secret);
        $request->session()->put('admin.2fa.pending_recovery_codes', $recoveryCodes);
        $request->session()->put('admin.2fa.pending_expires_at', now()->addMinutes(15)->timestamp);

        return response()->json([
            'status'         => true,
            'secret'         => $secret,
            'qr_url'         => $qrUrl,
            'recovery_codes' => $recoveryCodes,
        ]);
    }

    /**
     * Confirm 2FA setup using server-stored pending secret and recovery codes.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function confirm2Fa(Request $request)
    {
        $request->validate([
            'code' => 'required|string',
        ]);

        $secret = (string) $request->session()->get('admin.2fa.pending_secret', '');
        $recoveryCodes = $request->session()->get('admin.2fa.pending_recovery_codes', []);
        $expiresAt = (int) $request->session()->get('admin.2fa.pending_expires_at', 0);

        if ($secret === '' || !is_array($recoveryCodes) || empty($recoveryCodes) || ($expiresAt > 0 && time() > $expiresAt)) {
            $request->session()->forget(['admin.2fa.pending_secret', 'admin.2fa.pending_recovery_codes', 'admin.2fa.pending_expires_at']);

            return response()->json([
                'status'  => false,
                'message' => trans('admin.two_factor_invalid_code_check_time'),
            ], 422);
        }

        $totp = new TwoFactorAuthenticator();
        $code = (string) $request->input('code');

        if (!$totp->verifyKey($secret, $code)) {
            return response()->json([
                'status'  => false,
                'message' => trans('admin.two_factor_invalid_code_check_time'),
            ], 422);
        }

        $user = Admin::user();
        if (method_exists($user, 'confirmTwoFactor')) {
            $user->confirmTwoFactor($secret, $recoveryCodes);
        }

        $request->session()->forget(['admin.2fa.pending_secret', 'admin.2fa.pending_recovery_codes', 'admin.2fa.pending_expires_at']);

        return response()->json([
            'status'  => true,
            'message' => trans('admin.two_factor_enabled_success'),
        ]);
    }

    /**
     * Disable 2FA after confirming the user's current password.
     *
     * @param Request $request Incoming request.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function disable2Fa(Request $request)
    {
        $request->validate([
            'password' => 'required|string',
        ]);

        $user = Admin::user();
        if (!$user || !Hash::check((string) $request->input('password'), (string) $user->password)) {
            return response()->json([
                'status'  => false,
                'message' => $this->getFailedLoginMessage(),
            ], 422);
        }

        if (method_exists($user, 'disableTwoFactor')) {
            $user->disableTwoFactor();
        }

        return response()->json([
            'status'  => true,
            'message' => trans('admin.two_factor_disabled_success'),
        ]);
    }

    /**
     * Regenerate 2FA recovery codes after confirming the user's current password.
     *
     * @param Request $request Incoming request.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function regenerate2FaRecoveryCodes(Request $request)
    {
        $request->validate([
            'password' => 'required|string',
        ]);

        $user = Admin::user();
        if (!$user || !Hash::check((string) $request->input('password'), (string) $user->password)) {
            return response()->json([
                'status'  => false,
                'message' => trans('admin.setting_current_password_invalid'),
            ], 422);
        }

        if (!method_exists($user, 'hasTwoFactorEnabled') || !$user->hasTwoFactorEnabled()) {
            return response()->json([
                'status'  => false,
                'message' => trans('admin.two_factor_disabled'),
            ], 422);
        }

        $codes = RecoveryCodes::generate(8);
        $user->two_factor_recovery_codes = RecoveryCodes::hashAll($codes);
        $user->save();

        return response()->json([
            'status'         => true,
            'message'        => trans('admin.two_factor_recovery_regenerated'),
            'recovery_codes' => $codes,
        ]);
    }

    /**
     * Generate WebAuthn authentication options for discoverable passkey sign-in.
     *
     * @param Request $request Incoming request.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function passkeyLoginOptions(Request $request)
    {
        if (!$this->passkeysEnabled() || !$this->passkeysTableExists()) {
            return response()->json([
                'status'  => false,
                'message' => trans('admin.passkeys_disabled'),
            ], 404);
        }

        $options = $this->passkeyService()->createAuthenticationOptions($request);

        $request->session()->put('admin.passkey.login_challenge', $options['challenge']);
        $request->session()->put('admin.passkey.login_expires_at', now()->addMinutes(5)->timestamp);

        return response()->json([
            'status'    => true,
            'publicKey' => $options['publicKey'],
        ]);
    }

    /**
     * Verify a WebAuthn assertion and authenticate the matching administrator.
     *
     * @param Request $request Incoming request.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function passkeyLoginVerify(Request $request)
    {
        if (!$this->passkeysEnabled() || !$this->passkeysTableExists()) {
            return response()->json([
                'status'  => false,
                'message' => trans('admin.passkeys_disabled'),
            ], 404);
        }

        $rateKey = 'passkey-login-tries-' . Admin::guardName() . '|' . sha1((string) $request->ip());
        $maxAttempts = (int) config('admin.auth.throttle_attempts', 5);
        $decaySeconds = (int) config('admin.auth.throttle_timeout', 900);

        if (config('admin.auth.throttle_logins', true) && RateLimiter::tooManyAttempts($rateKey, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($rateKey);
            $message = Lang::has('admin.throttle_logins')
                ? trans('admin.throttle_logins', ['seconds' => $seconds])
                : "Too many login attempts. Please try again in {$seconds} seconds.";

            return response()->json([
                'status'  => false,
                'message' => $message,
            ], 429);
        }

        $expectedChallenge = (string) $request->session()->pull('admin.passkey.login_challenge', '');
        $expiresAt = (int) $request->session()->pull('admin.passkey.login_expires_at', 0);

        if ($expectedChallenge === '' || ($expiresAt > 0 && time() > $expiresAt)) {
            return response()->json([
                'status'  => false,
                'message' => trans('admin.passkey_challenge_expired'),
            ], 422);
        }

        $validated = $request->validate([
            'id'                => 'required|string|max:512',
            'clientDataJSON'    => 'required|string',
            'authenticatorData' => 'required|string',
            'signature'         => 'required|string',
            'remember'          => 'nullable|boolean',
        ]);

        /** @var class-string<Passkey> $passkeyModel */
        $passkeyModel = config('admin.database.passkeys_model', Passkey::class);
        $passkey = $passkeyModel::findByCredentialId((string) $validated['id']);

        if (!$passkey) {
            if (config('admin.auth.throttle_logins', true)) {
                RateLimiter::hit($rateKey, $decaySeconds);
            }

            return response()->json([
                'status'  => false,
                'message' => trans('admin.passkey_not_found'),
            ], 401);
        }

        try {
            $result = $this->passkeyService()->verifyAuthentication(
                $request,
                $validated,
                $expectedChallenge,
                $passkey
            );
        } catch (\Throwable $e) {
            if (config('admin.auth.throttle_logins', true)) {
                RateLimiter::hit($rateKey, $decaySeconds);
            }

            return response()->json([
                'status'  => false,
                'message' => trans('admin.passkey_verify_failed'),
            ], 401);
        }

        $user = $passkey->user()->first();
        if (!$user) {
            if (config('admin.auth.throttle_logins', true)) {
                RateLimiter::hit($rateKey, $decaySeconds);
            }

            return response()->json([
                'status'  => false,
                'message' => trans('admin.passkey_not_found'),
            ], 401);
        }

        RateLimiter::clear($rateKey);
        $passkey->markUsed($result['sign_count'], $request->ip(), $result['backup_state']);

        $remember = (bool) $request->boolean('remember');
        $bypassTwoFactor = (bool) config('admin.auth.passkeys.bypass_two_factor', true) && $result['user_verified'];

        if (!$bypassTwoFactor && method_exists($user, 'hasTwoFactorEnabled') && $user->hasTwoFactorEnabled()) {
            $request->session()->put('admin.2fa.user_id', $user->getAuthIdentifier());
            $request->session()->put('admin.2fa.remember', $remember);
            $request->session()->put('admin.2fa.expires_at', now()->addMinutes(10)->timestamp);

            return response()->json([
                'status'   => true,
                'redirect' => admin_url('auth/2fa'),
            ]);
        }

        $this->guard()->login($user, $remember);
        $request->session()->regenerate();
        AdminSessionTracker::recordLogin($request, $user, 'passkey');
        admin_toastr(trans('admin.login_successful'));

        return response()->json([
            'status'   => true,
            'redirect' => redirect()->intended($this->redirectPath())->getTargetUrl(),
        ]);
    }

    /**
     * Generate WebAuthn registration options for adding a passkey to the current user.
     *
     * @param Request $request Incoming request.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function passkeyRegisterOptions(Request $request)
    {
        if (!$this->passkeysEnabled()) {
            return response()->json([
                'status'  => false,
                'message' => trans('admin.passkeys_disabled'),
            ], 404);
        }

        if (!$this->passkeysTableExists()) {
            return response()->json([
                'status'  => false,
                'message' => trans('admin.passkeys_migration_missing'),
            ], 503);
        }

        $user = Admin::user();
        $excludeIds = method_exists($user, 'passkeys')
            ? $user->passkeys()->pluck('credential_id')->all()
            : [];

        $options = $this->passkeyService()->createRegistrationOptions($request, $user, $excludeIds);

        $request->session()->put('admin.passkey.register_challenge', $options['challenge']);
        $request->session()->put('admin.passkey.register_expires_at', now()->addMinutes(5)->timestamp);

        return response()->json([
            'status'    => true,
            'publicKey' => $options['publicKey'],
        ]);
    }

    /**
     * Verify and persist a newly registered WebAuthn passkey for the current user.
     *
     * @param Request $request Incoming request.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function passkeyRegisterVerify(Request $request)
    {
        if (!$this->passkeysEnabled()) {
            return response()->json([
                'status'  => false,
                'message' => trans('admin.passkeys_disabled'),
            ], 404);
        }

        if (!$this->passkeysTableExists()) {
            return response()->json([
                'status'  => false,
                'message' => trans('admin.passkeys_migration_missing'),
            ], 503);
        }

        $expectedChallenge = (string) $request->session()->pull('admin.passkey.register_challenge', '');
        $expiresAt = (int) $request->session()->pull('admin.passkey.register_expires_at', 0);

        if ($expectedChallenge === '' || ($expiresAt > 0 && time() > $expiresAt)) {
            return response()->json([
                'status'  => false,
                'message' => trans('admin.passkey_challenge_expired'),
            ], 422);
        }

        $validated = $request->validate([
            'name'              => 'required|string|max:120',
            'id'                => 'nullable|string|max:512',
            'clientDataJSON'    => 'required|string',
            'attestationObject' => 'required|string',
            'transports'        => 'nullable|array',
            'transports.*'      => 'string|max:32',
        ]);

        try {
            $credential = $this->passkeyService()->verifyRegistration($request, $validated, $expectedChallenge);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => false,
                'message' => trans('admin.passkey_register_failed'),
            ], 422);
        }

        /** @var class-string<Passkey> $passkeyModel */
        $passkeyModel = config('admin.database.passkeys_model', Passkey::class);
        if ($passkeyModel::findByCredentialId($credential['credential_id'])) {
            return response()->json([
                'status'  => false,
                'message' => trans('admin.passkey_already_exists'),
            ], 409);
        }

        $user = Admin::user();
        $passkey = $user->passkeys()->create(array_merge($credential, [
            'name' => trim((string) $validated['name']),
        ]));

        return response()->json([
            'status'  => true,
            'message' => trans('admin.passkey_added'),
            'passkey' => [
                'id'           => $passkey->id,
                'name'         => $passkey->name,
                'algorithm'    => $passkey->algorithm_label,
                'backup_state' => (bool) $passkey->backup_state,
                'last_used_at' => null,
                'last_used_ip' => null,
                'created_at'   => $passkey->created_at ? $passkey->created_at->format('Y-m-d H:i') : null,
            ],
        ], 201);
    }

    /**
     * Rename a passkey owned by the authenticated administrator.
     *
     * @param Request $request Incoming request.
     * @param int     $id      Passkey identifier.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function renamePasskey(Request $request, $id)
    {
        if (!$this->passkeysTableExists()) {
            return response()->json([
                'status'  => false,
                'message' => trans('admin.passkeys_migration_missing'),
            ], 503);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:120',
        ]);

        $passkey = Admin::user()->passkeys()->where('id', (int) $id)->first();
        if (!$passkey) {
            return response()->json([
                'status'  => false,
                'message' => trans('admin.passkey_not_found'),
            ], 404);
        }

        $passkey->name = trim((string) $validated['name']);
        $passkey->save();

        return response()->json([
            'status'  => true,
            'message' => trans('admin.passkey_renamed'),
            'passkey' => [
                'id'   => $passkey->id,
                'name' => $passkey->name,
            ],
        ]);
    }

    /**
     * Delete a passkey owned by the authenticated administrator.
     *
     * @param Request $request Incoming request.
     * @param int     $id      Passkey identifier.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function deletePasskey(Request $request, $id)
    {
        if (!$this->passkeysTableExists()) {
            return response()->json([
                'status'  => false,
                'message' => trans('admin.passkeys_migration_missing'),
            ], 503);
        }

        $passkey = Admin::user()->passkeys()->where('id', (int) $id)->first();
        if (!$passkey) {
            return response()->json([
                'status'  => false,
                'message' => trans('admin.passkey_not_found'),
            ], 404);
        }

        $passkey->delete();

        return response()->json([
            'status'  => true,
            'message' => trans('admin.passkey_deleted'),
        ]);
    }

    /**
     * Determine whether passkey authentication is enabled in configuration.
     *
     * @return bool
     */
    protected function passkeysEnabled(): bool
    {
        return (bool) config('admin.auth.passkeys.enabled', true);
    }

    /**
     * Determine whether the admin passkeys database table exists.
     *
     * @return bool
     */
    protected function passkeysTableExists(): bool
    {
        $tableName = config('admin.database.passkeys_table', 'admin_passkeys');
        $connection = config('admin.database.connection') ?: config('database.default');

        return Schema::connection($connection)->hasTable($tableName);
    }

    /**
     * Resolve the WebAuthn passkey verifier service instance.
     *
     * @return PasskeyService
     */
    protected function passkeyService(): PasskeyService
    {
        return new PasskeyService();
    }

    /**
     * Create a new personal API token for the authenticated administrator.
     *
     * @param Request $request Incoming request.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function createApiToken(Request $request)
    {
        $tableName = config('admin.database.api_tokens_table', 'admin_api_tokens');
        $connection = config('admin.database.connection') ?: config('database.default');

        if (!Schema::connection($connection)->hasTable($tableName)) {
            return response()->json([
                'status'  => false,
                'message' => trans('admin.api_tokens_migration_missing'),
            ], 503);
        }

        $validated = $request->validate([
            'name'       => 'required|string|max:120',
            'abilities'  => 'nullable|string|max:255',
            'expires_in' => 'nullable|in:never,7,30,90,365',
        ]);

        $rawAbilities = trim((string) ($validated['abilities'] ?? '*'));
        $abilities = $rawAbilities === '' ? ['*'] : explode(',', $rawAbilities);

        $expiresIn = $validated['expires_in'] ?? 'never';
        $expiresAt = ($expiresIn !== 'never' && ctype_digit((string) $expiresIn))
            ? now()->addDays((int) $expiresIn)
            : null;

        $user = Admin::user();
        $issued = $user->createApiToken(trim($validated['name']), $abilities, $expiresAt);
        $token = $issued['token'];

        return response()->json([
            'status'           => true,
            'message'          => trans('admin.api_token_created'),
            'plain_text_token' => $issued['plain_text_token'],
            'token'            => [
                'id'           => $token->id,
                'name'         => $token->name,
                'masked_token' => $token->masked_token,
                'abilities'    => $token->abilities,
                'expires_at'   => $token->expires_at ? $token->expires_at->format('Y-m-d H:i') : null,
                'created_at'   => $token->created_at ? $token->created_at->format('Y-m-d H:i') : null,
            ],
        ], 201);
    }

    /**
     * Revoke (delete) all personal API tokens owned by the authenticated administrator.
     *
     * @param Request $request Incoming request.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function revokeAllApiTokens(Request $request)
    {
        $tableName = config('admin.database.api_tokens_table', 'admin_api_tokens');
        $connection = config('admin.database.connection') ?: config('database.default');

        if (!Schema::connection($connection)->hasTable($tableName)) {
            return response()->json([
                'status'  => false,
                'message' => trans('admin.api_tokens_migration_missing'),
            ], 503);
        }

        $deleted = Admin::user()->apiTokens()->delete();

        return response()->json([
            'status'  => true,
            'deleted' => (int) $deleted,
            'message' => trans('admin.api_tokens_revoked_all'),
        ]);
    }

    /**
     * Revoke (delete) a personal API token owned by the authenticated administrator.
     *
     * @param Request $request Incoming request.
     * @param int     $id      Token identifier.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function revokeApiToken(Request $request, $id)
    {
        $tableName = config('admin.database.api_tokens_table', 'admin_api_tokens');
        $connection = config('admin.database.connection') ?: config('database.default');

        if (!Schema::connection($connection)->hasTable($tableName)) {
            return response()->json([
                'status'  => false,
                'message' => trans('admin.api_tokens_migration_missing'),
            ], 503);
        }

        $token = Admin::user()->apiTokens()->where('id', (int) $id)->first();
        if (!$token) {
            return response()->json([
                'status'  => false,
                'message' => trans('admin.api_token_not_found'),
            ], 404);
        }

        $token->delete();

        return response()->json([
            'status'  => true,
            'message' => trans('admin.api_token_revoked'),
        ]);
    }

    /**
     * Update user profile settings or delegate to legacy settingForm().
     *
     * @param Request $request Incoming request.
     *
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function putSetting(Request $request)
    {
        if ($request->input('_section') !== 'profile') {
            return $this->settingForm()->update(Admin::user()->id);
        }

        $validated = $request->validate([
            'name'          => 'required|string|max:255',
            'avatar'        => 'nullable|image|max:4096',
            'remove_avatar' => 'nullable|boolean',
        ]);

        $user = Admin::user();
        $user->name = trim((string) $validated['name']);

        $diskName = (string) config('admin.upload.disk', 'admin');
        $disks = (array) config('filesystems.disks', []);
        $hasDisk = $diskName !== '' && array_key_exists($diskName, $disks);
        $rawAvatar = method_exists($user, 'getRawOriginal')
            ? (string) $user->getRawOriginal('avatar')
            : (string) ($user->getAttributes()['avatar'] ?? '');

        if ($request->boolean('remove_avatar')) {
            if ($hasDisk && $rawAvatar !== '' && !url()->isValidUrl($rawAvatar)) {
                Storage::disk($diskName)->delete($rawAvatar);
            }
            $user->avatar = null;
        } elseif ($request->hasFile('avatar') && $hasDisk) {
            $directory = trim((string) config('admin.upload.directory.image', 'images'), '/');
            $storedPath = Storage::disk($diskName)->putFile($directory, $request->file('avatar'));

            if ($storedPath) {
                if ($rawAvatar !== '' && !url()->isValidUrl($rawAvatar)) {
                    Storage::disk($diskName)->delete($rawAvatar);
                }
                $user->avatar = $storedPath;
            }
        }

        $user->save();

        admin_toastr(trans('admin.update_succeeded'));

        return redirect(admin_url('auth/setting?tab=profile'));
    }

    /**
     * Update the authenticated administrator password after verifying current password.
     *
     * @param Request $request Incoming request.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function updatePassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'current_password' => 'required|string',
            'password'         => 'required|string|min:6|confirmed',
        ]);

        if ($validator->fails()) {
            return redirect(admin_url('auth/setting?tab=security'))
                ->withErrors($validator, 'password');
        }

        $user = Admin::user();
        if (!$user || !Hash::check((string) $request->input('current_password'), (string) $user->password)) {
            return redirect(admin_url('auth/setting?tab=security'))
                ->withErrors([
                    'current_password' => trans('admin.setting_current_password_invalid'),
                ], 'password');
        }

        $user->password = Hash::make((string) $request->input('password'));
        $user->save();

        admin_toastr(trans('admin.setting_password_updated'));

        return redirect(admin_url('auth/setting?tab=security'));
    }

    /**
     * Model-form for user setting.
     *
     * @return Form
     */
    protected function settingForm()
    {
        $class = config('admin.database.users_model');

        $form = new Form(new $class());

        $form->display('username', trans('admin.username'));
        $form->text('name', trans('admin.name'))->rules('required');
        $form->image('avatar', trans('admin.avatar'));
        $form->password('password', trans('admin.password'))->rules('nullable|confirmed');
        $form->password('password_confirmation', trans('admin.password_confirmation'))->rules('nullable');

        $form->setAction(admin_url('auth/setting'));

        $form->ignore(['password_confirmation']);

        $form->saving(function (Form $form) {
            if (!empty($form->password) && $form->model()->password !== $form->password) {
                $form->password = Hash::make($form->password);
            } else {
                $form->password = $form->model()->password;
            }
        });

        $form->saved(function () {
            admin_toastr(trans('admin.update_succeeded'));

            return redirect(admin_url('auth/setting'));
        });

        return $form;
    }

    /**
     * @return string|\Symfony\Component\Translation\TranslatorInterface
     */
    protected function getFailedLoginMessage()
    {
        return Lang::has('auth.failed')
            ? trans('auth.failed')
            : 'These credentials do not match our records.';
    }

    /**
     * Get the post login redirect path.
     *
     * @return string
     */
    protected function redirectPath()
    {
        if (method_exists($this, 'redirectTo')) {
            return $this->redirectTo();
        }

        return property_exists($this, 'redirectTo') ? $this->redirectTo : config('admin.route.prefix');
    }

    /**
     * Revoke a single tracked session owned by the authenticated administrator.
     *
     * @param Request $request Incoming request.
     * @param int     $id      Session record identifier.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function revokeSession(Request $request, $id)
    {
        if (!AdminSessionTracker::tableExists()) {
            return response()->json([
                'status'  => false,
                'message' => trans('admin.sessions_migration_missing'),
            ], 503);
        }

        $session = Admin::user()->adminSessions()->active()->where('id', (int) $id)->first();
        if (!$session) {
            return response()->json([
                'status'  => false,
                'message' => trans('admin.session_not_found'),
            ], 404);
        }

        $currentSessionId = $request->hasSession() ? (string) $request->session()->getId() : '';
        if ($session->isCurrent($currentSessionId)) {
            return response()->json([
                'status'  => false,
                'message' => trans('admin.session_cannot_revoke_current'),
            ], 422);
        }

        $session->revoke();

        return response()->json([
            'status'  => true,
            'message' => trans('admin.session_revoked'),
        ]);
    }

    /**
     * Revoke all active sessions owned by the authenticated administrator except the current one.
     *
     * @param Request $request Incoming request.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function revokeOtherSessions(Request $request)
    {
        if (!AdminSessionTracker::tableExists()) {
            return response()->json([
                'status'  => false,
                'message' => trans('admin.sessions_migration_missing'),
            ], 503);
        }

        $revoked = AdminSessionTracker::revokeOtherSessions($request, Admin::user());

        return response()->json([
            'status'  => true,
            'revoked' => (int) $revoked,
            'message' => trans('admin.sessions_revoked_others'),
        ]);
    }

    /**
     * Send the response after the user was authenticated.
     *
     * @param \Illuminate\Http\Request $request    Incoming request.
     * @param string                   $authMethod Sign-in method label.
     *
     * @return \Illuminate\Http\Response
     */
    protected function sendLoginResponse(Request $request, string $authMethod = 'password')
    {
        admin_toastr(trans('admin.login_successful'));

        $request->session()->regenerate();
        AdminSessionTracker::recordLogin($request, $this->guard()->user(), $authMethod);

        return redirect()->intended($this->redirectPath());
    }

    /**
     * Get the login username to be used by the controller.
     *
     * @return string
     */
    protected function username()
    {
        return 'username';
    }

    /**
     * Get the guard to be used during authentication.
     *
     * @return \Illuminate\Contracts\Auth\StatefulGuard
     */
    protected function guard()
    {
        return Admin::guard();
    }
}

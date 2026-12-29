<?php

namespace LaveroAdmin\Admin\Middleware;

use Closure;
use LaveroAdmin\Admin\Auth\Session\AdminSessionTracker;
use LaveroAdmin\Admin\Facades\Admin;

class Authenticate
{
    /**
     * Handle an incoming request.
     *
     * @param \Illuminate\Http\Request $request
     * @param \Closure                 $next
     *
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        $previousGuard = config('auth.defaults.guard');
        \config(['auth.defaults.guard' => 'admin']);

        try {
            $redirectTo = admin_base_path(config('admin.auth.redirect_to', 'auth/login'));

            if (Admin::guard()->guest() && !$this->shouldPassThrough($request)) {
                return redirect()->to($redirectTo);
            }

            if (!Admin::guard()->guest() && !$this->shouldPassThrough($request)) {
                if (!AdminSessionTracker::checkAndTouch($request, Admin::guard()->user())) {
                    Admin::guard()->logout();
                    if ($request->hasSession()) {
                        $request->session()->invalidate();
                        $request->session()->regenerateToken();
                    }

                    if ($request->expectsJson()) {
                        return response()->json([
                            'status'  => false,
                            'message' => trans('admin.session_revoked_notice'),
                        ], 401);
                    }

                    if (function_exists('admin_toastr')) {
                        admin_toastr(trans('admin.session_revoked_notice'), 'warning');
                    }

                    return redirect()->to($redirectTo);
                }
            }

            return $next($request);
        } finally {
            \config(['auth.defaults.guard' => $previousGuard]);
        }
    }

    /**
     * Determine if the request has a URI that should pass through verification.
     *
     * @param \Illuminate\Http\Request $request
     *
     * @return bool
     */
    protected function shouldPassThrough($request)
    {
        // The following routes do not authenticate the login
        $excepts = config('admin.auth.excepts', []);

        if (config('admin.auth.passkeys.enabled', true)) {
            $excepts = array_merge($excepts, [
                'auth/passkeys/login/options',
                'auth/passkeys/login/verify',
            ]);
        }

        array_delete($excepts, [
            '_handle_action_',
            '_handle_form_',
            '_handle_selectable_',
            '_handle_renderable_',
        ]);

        return collect($excepts)
            ->map('admin_base_path')
            ->contains(function ($except) use ($request) {
                if ($except !== '/') {
                    $except = trim($except, '/');
                }

                return $request->is($except);
            });
    }
}

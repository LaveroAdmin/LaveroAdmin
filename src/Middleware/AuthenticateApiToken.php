<?php

namespace LaveroAdmin\Admin\Middleware;

use Closure;
use Illuminate\Http\Request;
use LaveroAdmin\Admin\Auth\Database\ApiToken;
use LaveroAdmin\Admin\Facades\Admin;

/**
 * Authenticate requests using personal admin API tokens (Bearer or X-API-Key).
 */
class AuthenticateApiToken
{
    /**
     * Handle an incoming request.
     *
     * @param Request $request   Incoming HTTP request.
     * @param Closure $next      Next middleware callback.
     * @param string  ...$scopes Optional required token abilities.
     *
     * @return mixed
     */
    public function handle(Request $request, Closure $next, string ...$scopes)
    {
        $plainText = $this->extractToken($request);

        if ($plainText === null) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $tokenModel = config('admin.database.api_tokens_model', ApiToken::class);
        $token = $tokenModel::findByPlainText($plainText);

        if (!$token) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        if ($token->isExpired()) {
            return response()->json(['message' => 'Token expired.'], 401);
        }

        foreach ($scopes as $scope) {
            $scope = trim($scope);
            if ($scope !== '' && !$token->can($scope)) {
                return response()->json(['message' => 'Insufficient token abilities.'], 403);
            }
        }

        $user = $token->user;
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $token->markUsed($request->ip());

        Admin::guard()->setUser($user);
        $request->setUserResolver(static function () use ($user) {
            return $user;
        });
        $request->attributes->set('admin_api_token', $token);

        return $next($request);
    }

    /**
     * Extract plaintext API token from Authorization Bearer header or X-API-Key header.
     *
     * @param Request $request Incoming HTTP request.
     *
     * @return string|null
     */
    protected function extractToken(Request $request): ?string
    {
        $bearer = $request->bearerToken();
        if (is_string($bearer) && trim($bearer) !== '') {
            return trim($bearer);
        }

        $header = $request->header('X-API-Key');
        if (is_string($header) && trim($header) !== '') {
            return trim($header);
        }

        return null;
    }
}

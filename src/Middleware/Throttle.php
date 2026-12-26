<?php

namespace LaveroAdmin\Admin\Middleware;

use Closure;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\RateLimiter;
use LaveroAdmin\Admin\Facades\Admin;

class Throttle
{
    protected $loginView = 'admin::login';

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
        if (Admin::guard()->guest()
            && config('admin.auth.throttle_logins', true)
            && $request->isMethod('post')
            && $request->is(trim(admin_base_path('auth/login'), '/'))
        ) {
            $throttleAttempts = (int) config('admin.auth.throttle_attempts', 5);
            $username = (string) $request->input('username', '');
            $rateKey = 'login-tries-'.Admin::guardName().'|'.sha1($username.'|'.$request->ip());

            if (RateLimiter::tooManyAttempts($rateKey, $throttleAttempts)) {
                $errors = new \Illuminate\Support\MessageBag();
                $errors->add('attempts', $this->getToManyAttemptsMessage());

                return response()->view($this->loginView, ['errors' => $errors], 429);
            }
        }

        return $next($request);
    }

    protected function getToManyAttemptsMessage()
    {
        return Lang::has('auth.to_many_attempts')
            ? trans('auth.to_many_attempts')
            : 'To many attempts!';
    }
}

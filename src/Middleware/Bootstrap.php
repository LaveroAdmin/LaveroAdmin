<?php

namespace LaveroAdmin\Admin\Middleware;

use Closure;
use Illuminate\Http\Request;
use LaveroAdmin\Admin\Facades\Admin;

class Bootstrap
{
    public function handle(Request $request, Closure $next)
    {
        if (config('admin.https') || config('admin.secure')) {
            url()->forceScheme('https');
            $request->server->set('HTTPS', true);
        }

        Admin::bootstrap();

        return $next($request);
    }
}

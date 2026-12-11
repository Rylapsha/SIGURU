<?php

namespace App\Http\Middleware;

use App\Services\AccessControlService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequirePermission
{
    public function __construct(private AccessControlService $access)
    {
    }

    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        if (! $request->session()->has('admin_id') && ! $request->user()) {
            return redirect()->route('login');
        }

        abort_unless($this->access->allowsAny($permissions), 403, 'Anda tidak memiliki izin untuk melakukan tindakan ini.');

        return $next($request);
    }
}

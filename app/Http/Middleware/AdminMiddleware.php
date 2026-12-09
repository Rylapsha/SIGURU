<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->has('admin_id')) {
            if (Auth::guard('web')->check()) {
                abort(403, 'Akses pengelola sekolah diperlukan.');
            }

            return redirect()->route('login');
        }

        $role = $request->session()->get('admin_role');
        $role = Admin::normalizeRole($role);

        if ($role !== null) {
            $request->session()->put('admin_role', $role);
        }

        if ($role !== null && ! in_array($role, Admin::ROLES, true)) {
            abort(403, 'Jabatan akun sekolah tidak memiliki akses.');
        }

        $admin = Admin::find($request->session()->get('admin_id'));

        if ($admin) {
            if (! $request->session()->has('admin_display_name')) {
                $request->session()->put('admin_display_name', $admin->nama_tanpa_gelar);
            }

            $request->session()->put('admin_role_label', $admin->role_label);
        }

        return $next($request);
    }
}

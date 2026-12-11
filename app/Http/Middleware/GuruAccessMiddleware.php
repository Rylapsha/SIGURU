<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use App\Models\Guru;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class GuruAccessMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('web');
        $user = $guard->user();

        if ($user instanceof Guru) {
            $guru = Guru::find($user->getAuthIdentifier());

            if (! $guru || ! $guru->is_active) {
                $guard->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->withErrors([
                    'nip' => 'Akun guru sedang nonaktif. Silakan hubungi pihak sekolah.',
                ]);
            }

            $guard->setUser($guru);

            return $next($request);
        }

        if ($user !== null) {
            abort(403, 'Akses khusus guru diperlukan.');
        }

        $adminId = $request->session()->get('admin_id');

        if (! $adminId) {
            return redirect()->route('login');
        }

        $admin = Admin::find($adminId);

        $guru = $admin?->resolvedGuru();

        abort_unless(
            $guru && $guru->is_active,
            403,
            'Fitur guru hanya tersedia bagi akun pengelola yang terhubung dengan akun guru aktif.'
        );

        $adminRole = app(\App\Services\AccessControlService::class)->sessionRoleForAdmin($admin);

        $request->session()->put([
            'admin_role' => $adminRole,
            'admin_display_name' => $admin->nama_tanpa_gelar,
            'admin_role_label' => app(\App\Services\AccessControlService::class)->roleLabelForAdmin($admin),
        ]);
        $guard->setUser($guru);

        try {
            return $next($request);
        } finally {
            $guard->forgetUser();
        }
    }
}

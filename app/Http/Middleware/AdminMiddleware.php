<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use App\Models\Guru;
use App\Services\AccessControlService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    public function __construct(private AccessControlService $access)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->has('admin_id')) {
            if (Auth::guard('web')->check()) {
                abort(403, 'Akses pengelola sekolah diperlukan.');
            }

            return redirect()->route('login');
        }

        $admin = Admin::find($request->session()->get('admin_id'));

        abort_unless($admin, 403, 'Akun pengelola sekolah tidak ditemukan.');

        if (! $this->access->hasActiveManagementPosition($admin)) {
            $guru = $admin->resolvedGuru();

            if ($guru instanceof Guru && $guru->is_active) {
                Auth::guard('web')->login($guru);
                $request->session()->forget([
                    'admin_id',
                    'admin_username',
                    'admin_foto',
                    'admin_role',
                    'admin_display_name',
                    'admin_role_label',
                ]);
                $request->session()->regenerate();

                return redirect()->route('dashboard');
            }

            $request->session()->forget([
                'admin_id',
                'admin_username',
                'admin_foto',
                'admin_role',
                'admin_display_name',
                'admin_role_label',
            ]);

            return redirect()->route('login')->withErrors([
                'nip' => 'Akun ini sudah tidak memegang jabatan aktif dan akun Gurunya belum aktif.',
            ]);
        }

        $request->session()->put([
            'admin_role' => $this->access->sessionRoleForAdmin($admin),
            'admin_display_name' => $admin->nama_tanpa_gelar,
            'admin_role_label' => $this->access->roleLabelForAdmin($admin),
        ]);

        if (! $request->session()->has('admin_username')) {
            $request->session()->put('admin_username', $admin->username);
        }

        return $next($request);
    }
}

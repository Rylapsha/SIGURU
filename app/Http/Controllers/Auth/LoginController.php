<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Guru;
use App\Services\AccessControlService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class LoginController extends Controller
{
    public function login(Request $request, AccessControlService $access)
    {
        $credentials = $request->validate([
            'nip' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $username = $credentials['nip'];
        $password = $credentials['password'];

        // 1. Periksa akun Admin
        $admin = Admin::where('username', $username)->first();

        if ($admin) {
            $linkedGuru = $admin->resolvedGuru();
            $adminPasswordValid = Hash::check($password, $admin->password);
            $guruPasswordValid = $linkedGuru && Hash::check($password, $linkedGuru->password);

            if (! $adminPasswordValid && ! $guruPasswordValid) {
                return back()->withErrors([
                    'nip' => 'Username atau password akun sekolah salah.',
                ])->onlyInput('nip');
            }

            if (! $access->hasActiveManagementPosition($admin)) {
                if ($linkedGuru && $linkedGuru->is_active) {
                    return $this->loginAsGuru($request, $linkedGuru);
                }

                return back()->withErrors([
                    'nip' => 'Akun ini tidak memiliki kewenangan pengelola sekolah yang aktif.',
                ])->onlyInput('nip');
            }

            $adminRole = $access->sessionRoleForAdmin($admin);

            // Akhiri autentikasi Guru jika sebelumnya aktif
            if (Auth::check()) {
                Auth::logout();
            }

            $request->session()->forget([
                'admin_id',
                'admin_username',
                'admin_foto',
                'admin_role',
                'admin_display_name',
                'admin_role_label',
                'guru_activation_pending_id',
                'guru_activation_pending_fingerprint',
                'guru_activation_pending_expires_at',
                'guru_activation_completed_id',
                'guru_activation_completed_expires_at',
            ]);

            $request->session()->regenerate();

            $request->session()->put([
                'admin_id' => $admin->id,
                'admin_username' => $admin->username,
                'admin_foto' => $admin->foto,
                'admin_role' => $adminRole,
                'admin_display_name' => $admin->nama_tanpa_gelar,
                'admin_role_label' => $access->roleLabelForAdmin($admin),
            ]);

            return redirect()->route('admin.dashboard');
        }

        // 2. Login Guru menggunakan NIP dan password.
        $guru = Guru::where('nip', $username)->first();

        if ($guru && ! $guru->is_active) {
            return back()->withErrors([
                'nip' => 'Akun guru belum aktif. Silakan gunakan menu Aktivasi Akun.',
            ])->onlyInput('nip');
        }

        if ($guru && $guru->is_active && Hash::check($password, $guru->password)) {
            return $this->loginAsGuru($request, $guru);
        }

        return back()->withErrors([
            'nip' => 'NIP atau password yang dimasukkan salah.',
        ])->onlyInput('nip');
    }

    public function logout(Request $request)
    {
        if (Auth::check()) {
            Auth::logout();
        }

        $request->session()->forget([
            'admin_id',
            'admin_username',
            'admin_foto',
            'admin_role',
            'admin_display_name',
            'admin_role_label',
            'guru_activation_pending_id',
            'guru_activation_pending_fingerprint',
            'guru_activation_pending_expires_at',
            'guru_activation_completed_id',
            'guru_activation_completed_expires_at',
        ]);

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function loginAsGuru(Request $request, Guru $guru)
    {
        if (Auth::check()) {
            Auth::logout();
        }

        $request->session()->forget([
            'admin_id',
            'admin_username',
            'admin_foto',
            'admin_role',
            'admin_display_name',
            'admin_role_label',
            'guru_activation_pending_id',
            'guru_activation_pending_fingerprint',
            'guru_activation_pending_expires_at',
            'guru_activation_completed_id',
            'guru_activation_completed_expires_at',
        ]);

        Auth::login($guru, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }
}

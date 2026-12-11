<!--begin::Aside-->
<div id="kt_aside"
    class="aside aside-light aside-hoverable admin-aside"
    data-kt-drawer="true"
    data-kt-drawer-name="aside"
    data-kt-drawer-activate="{default: true, lg: false}"
    data-kt-drawer-overlay="true"
    data-kt-drawer-width="{default:'200px', '300px': '250px'}"
    data-kt-drawer-direction="start"
    data-kt-drawer-toggle="#kt_aside_mobile_toggle">

    <!--begin::Brand-->
    <div class="aside-logo flex-column-auto" id="kt_aside_logo">

        <a href="{{ route('admin.dashboard') }}"
            class="d-flex align-items-center justify-content-center">

            <img
                alt="Logo SIGURU"
                src="{{ asset('asset/img/logos1.png') }}"
                class="h-60px logo">
        </a>

        <!--begin::Aside toggler-->
        <div id="kt_aside_toggle"
            class="btn btn-icon w-auto px-0 btn-active-color-primary aside-toggle"
            data-kt-toggle="true"
            data-kt-toggle-state="active"
            data-kt-toggle-target="body"
            data-kt-toggle-name="aside-minimize">

            <span class="svg-icon svg-icon-1 rotate-180">
                <svg xmlns="http://www.w3.org/2000/svg"
                    width="24" height="24"
                    viewBox="0 0 24 24" fill="none">

                    <path opacity="0.5"
                        d="M14.2657 11.4343L18.45 7.25C18.8642 6.83579 18.8642 6.16421 18.45 5.75C18.0358 5.33579 17.3642 5.33579 16.95 5.75L11.4071 11.2929C11.0166 11.6834 11.0166 12.3166 11.4071 12.7071L16.95 18.25C17.3642 18.6642 18.0358 18.6642 18.45 18.25C18.8642 17.8358 18.8642 17.1642 18.45 16.75L14.2657 12.5657C13.9533 12.2533 13.9533 11.7467 14.2657 11.4343Z"
                        fill="currentColor" />

                    <path
                        d="M8.2657 11.4343L12.45 7.25C12.8642 6.83579 12.8642 6.16421 12.45 5.75C12.0358 5.33579 11.3642 5.33579 10.95 5.75L5.40712 11.2929C5.01659 11.6834 5.01659 12.3166 5.40712 12.7071L10.95 18.25C11.3642 18.6642 12.0358 18.6642 12.45 18.25C12.8642 17.8358 12.8642 17.1642 12.45 16.75L8.2657 12.5657C7.95328 12.2533 7.95328 11.7467 8.2657 11.4343Z"
                        fill="currentColor" />
                </svg>
            </span>
        </div>
        <!--end::Aside toggler-->

    </div>
    <!--end::Brand-->

    <!--begin::Aside menu-->
    <div class="aside-menu flex-column-fluid">

        <div class="hover-scroll-overlay-y my-5 my-lg-5"
            id="kt_aside_menu_wrapper"
            data-kt-scroll="true"
            data-kt-scroll-activate="{default: false, lg: true}"
            data-kt-scroll-height="auto"
            data-kt-scroll-dependencies="#kt_aside_logo, #kt_aside_footer"
            data-kt-scroll-wrappers="#kt_aside_menu"
            data-kt-scroll-offset="0">

            <!--begin::Menu-->
            <div class="menu menu-column menu-title-gray-800
                        menu-state-title-primary menu-state-icon-primary
                        menu-state-bullet-primary menu-arrow-gray-500"
                id="kt_aside_menu"
                data-kt-menu="true"
                data-kt-menu-expand="false">

                <div class="menu-content p-5">
                    <span class="menu-section text-muted text-uppercase fs-8 ls-1">
                        MENU UTAMA
                    </span>
                </div>

                <div class="menu-item">
                    <a href="{{ route('admin.dashboard') }}"
                        class="menu-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">

                        <span class="menu-icon">
                            <i class="bi bi-grid-1x2-fill fs-3"></i>
                        </span>

                        <span class="menu-title">Dashboard</span>
                    </a>
                </div>

                <div class="menu-item">
                    <div class="menu-content">
                        <div class="separator mx-1 my-4"></div>
                    </div>
                </div>

                <div class="menu-content p-5">
                    <span class="menu-section text-muted text-uppercase fs-8 ls-1">
                        DATA SAYA
                    </span>
                </div>

                <div class="menu-item">
                    <a href="{{ route('admin.profil') }}"
                        class="menu-link {{ request()->routeIs('admin.profil') ? 'active' : '' }}">

                        <span class="menu-icon">
                            <i class="bi bi-person-vcard-fill fs-3"></i>
                        </span>

                        <span class="menu-title">Profil Saya</span>
                    </a>
                </div>

                @if (\App\Models\Admin::normalizeRole(session('admin_role')) === 'wakil_kurikulum')
                <div class="menu-item">
                    <a href="{{ route('dokumen.index') }}"
                        class="menu-link {{ request()->routeIs('dokumen.*') ? 'active' : '' }}">
                        <span class="menu-icon">
                            <i class="bi bi-folder-fill fs-3"></i>
                        </span>
                        <span class="menu-title">Dokumen</span>
                    </a>
                </div>

                <div class="menu-item">
                    <a href="{{ route('guru.supervisi') }}"
                        class="menu-link {{ request()->routeIs('guru.supervisi*') ? 'active' : '' }}">
                        <span class="menu-icon">
                            <i class="bi bi-clipboard2-check-fill fs-3"></i>
                        </span>
                        <span class="menu-title">Supervisi</span>
                    </a>
                </div>
                @endif

                <div class="menu-item">
                    <div class="menu-content">
                        <div class="separator mx-1 my-4"></div>
                    </div>
                </div>

                <div class="menu-content p-5">
                    <span class="menu-section text-muted text-uppercase fs-8 ls-1">
                        DATA SEKOLAH
                    </span>
                </div>

                <div class="menu-item">
                    <a href="{{ route('admin.guru.index') }}"
                        class="menu-link {{ request()->routeIs('admin.guru.*') ? 'active' : '' }}">

                        <span class="menu-icon">
                            <i class="bi bi-people-fill fs-3"></i>
                        </span>

                        <span class="menu-title"> Data Guru</span>
                    </a>
                </div>

                <div class="menu-item">
                    <a href="{{ route('admin.mata-pelajaran.index') }}"
                        class="menu-link {{ request()->routeIs('admin.mata-pelajaran.*') ? 'active' : '' }}">

                        <span class="menu-icon">
                            <i class="bi bi-journal-text fs-3"></i>
                        </span>

                        <span class="menu-title">Mata Pelajaran</span>
                    </a>
                </div>

                <div class="menu-item">
                    <a href="{{ route('admin.supervisi.index') }}"
                        class="menu-link {{ request()->routeIs('admin.supervisi.*') ? 'active' : '' }}">

                        <span class="menu-icon">
                            <i class="bi bi-clipboard2-check-fill fs-3"></i>
                        </span>

                        <span class="menu-title">Jadwal Supervisi</span>
                    </a>
                </div>

                <div class="menu-item">
                    <a href="{{ route('admin.agenda.index') }}"
                        class="menu-link {{ request()->routeIs('admin.agenda.*') ? 'active' : '' }}">

                        <span class="menu-icon">
                            <i class="bi bi-calendar-event fs-3"></i>
                        </span>

                        <span class="menu-title">Agenda Kegiatan</span>
                    </a>
                </div>

                @if (app(\App\Services\AccessControlService::class)->allowsAny([
                    'admin.users.manage', 'admin.users.view', 'admin.settings.manage', 'admin.users.activation',
                ]))
                    <div class="menu-item"><div class="menu-content"><div class="separator mx-1 my-4"></div></div></div>
                    <div class="menu-content p-5"><span class="menu-section text-muted text-uppercase fs-8 ls-1">TATA KELOLA</span></div>
                @endif

                @permission('admin.users.activation')
                <div class="menu-item">
                    <a href="{{ route('admin.aktivasi-guru.index') }}"
                        class="menu-link {{ request()->routeIs('admin.aktivasi-guru.*') ? 'active' : '' }}">
                        <span class="menu-icon"><i class="bi bi-person-lock fs-3"></i></span>
                        <span class="menu-title">Aktivasi Akun Guru</span>
                    </a>
                </div>
                @endpermission

                @if (app(\App\Services\AccessControlService::class)->allowsAny(['admin.users.manage', 'admin.users.view']))
                <div class="menu-item">
                    <a href="{{ route('admin.governance.accounts.index') }}"
                        class="menu-link {{ request()->routeIs('admin.governance.accounts.*') ? 'active' : '' }}">
                        <span class="menu-icon"><i class="bi bi-person-vcard fs-3"></i></span>
                        <span class="menu-title">Akun Pengelola</span>
                    </a>
                </div>
                @endif

                @permission('admin.settings.manage')
                    <div class="menu-item">
                        <a href="{{ route('admin.governance.settings.show') }}"
                            class="menu-link {{ request()->routeIs('admin.governance.settings.*') ? 'active' : '' }}">
                            <span class="menu-icon"><i class="bi bi-gear-fill fs-3"></i></span>
                            <span class="menu-title">Pengaturan Sekolah</span>
                        </a>
                    </div>
                @endpermission

                <div class="menu-item">
                    <div class="menu-content">
                        <div class="separator mx-1 my-4"></div>
                    </div>
                </div>

                <div class="menu-item">
                    <form id="admin-logout-form"
                        action="{{ route('logout') }}"
                        method="POST"
                        class="w-100">
                        @csrf

                        <button type="button"
                            id="admin-logout-button"
                            class="menu-link border-0 bg-transparent w-100 text-start">

                            <span class="menu-icon">
                                <i class="bi bi-box-arrow-right fs-3"></i>
                            </span>

                            <span class="menu-title">Logout</span>
                        </button>
                    </form>
                </div>

            </div>
            <!--end::Menu-->

        </div>
    </div>
    <!--end::Aside menu-->

</div>
<!--end::Aside-->

<style>
    #kt_aside.admin-aside {
        color: #1d3557;
    }

    #kt_aside.admin-aside #kt_aside_logo {
        min-height: 70px;
        padding: 0 1.25rem;
        border-bottom: 1px solid #d6e6f2;
    }

    #kt_aside.admin-aside .menu {
        padding-right: 10px;
        padding-left: 10px;
    }

    #kt_aside.admin-aside .menu-item {
        margin-bottom: 5px;
    }

    #kt_aside.admin-aside .menu-item>.menu-link {
        min-height: 44px;
        margin: 0;
        padding: 10px 12px !important;
        border-radius: 8px !important;
    }

    @media (max-width: 991.98px) {
        #kt_aside.admin-aside #kt_aside_logo {
            min-height: 64px;
        }
    }
</style>

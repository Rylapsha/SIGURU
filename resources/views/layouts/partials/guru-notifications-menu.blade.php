@php
$notificationItems = collect();
$unreadNotificationCount = 0;

if ($notificationRecipient instanceof \App\Models\Guru) {
$notificationItems = $notificationRecipient->notifications()->latest()->limit(10)->get();
$unreadNotificationCount = $notificationRecipient->unreadNotifications()->count();
}
@endphp


<style>
    #kt_header .btn.guru-notification-toggle {
        border: 0;
        border-radius: 50%;
        background-color: #d7e5f7;
        box-shadow: none;
        transition: background-color 0.2s ease, color 0.2s ease;
    }

    #kt_header .guru-notification-toggle .bi-bell {
        color: #102e4c !important;
    }

    #kt_header .btn.guru-notification-toggle:hover,
    #kt_header .btn.guru-notification-toggle:focus-visible {
        background-color: #3c4596 !important;
    }

    #kt_header .guru-notification-toggle:hover .bi-bell,
    #kt_header .guru-notification-toggle:focus-visible .bi-bell {
        color: #193b63 !important;
    }


    /* ==============================
       NOTIFICATION DROPDOWN
    ============================== */

    .guru-notification-dropdown {
        box-sizing: border-box;
        width: 360px !important;
        min-width: 0 !important;
        max-width: calc(100vw - 24px) !important;
        overflow-x: hidden;
    }


    /* ==============================
       NOTIFICATION ICON
    ============================== */

    .guru-notification-icon-unread {
        background: #e1edfb !important;
        color: #175a9a !important;
    }


    /* ==============================
       NOTIFICATION LIST
    ============================== */

    .guru-notification-list {
        max-height: 360px;
        overflow-y: auto;
        overflow-x: hidden;
    }


    /* ==============================
       NOTIFICATION ITEM
    ============================== */

    .guru-notification-item {
        height: 120px;
        box-sizing: border-box;
        overflow: hidden;
    }


    /* ==============================
       NOTIFICATION MESSAGE
    ============================== */

    .guru-notification-message {
        display: -webkit-box;
        -webkit-box-orient: vertical;
        -webkit-line-clamp: 2;
        overflow: hidden;
        line-height: 1.25;
        white-space: normal;
    }
</style>


@if ($notificationRecipient instanceof \App\Models\Guru)
<div class="d-flex align-items-center ms-1 ms-lg-3 me-1 me-lg-1">
    <button type="button"
        class="btn btn-icon guru-notification-toggle w-30px h-30px w-md-40px h-md-40px position-relative"
        aria-label="Notifikasi{{ $unreadNotificationCount > 0 ? ', '.$unreadNotificationCount.' belum dibaca' : '' }}"
        title="Notifikasi"
        data-kt-menu-trigger="click"
        data-kt-menu-attach="parent"
        data-kt-menu-placement="bottom-end">
        <i class="bi bi-bell fs-2" aria-hidden="true"></i>
        @if ($unreadNotificationCount > 0)
        <span class="position-absolute top-0 start-100 translate-middle badge badge-circle badge-danger"
            style="min-width: 18px; height: 18px; font-size: 10px;">
            {{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}
        </span>
        @endif
    </button>

    <div class="menu menu-sub menu-sub-dropdown menu-column menu-rounded menu-gray-800 menu-state-bg menu-state-primary fw-semibold py-0 guru-notification-dropdown"
        data-kt-menu="true">
        <div class="d-flex align-items-center justify-content-between px-5 py-4">
            <div>
                <div class="fw-bold text-gray-900">Notifikasi</div>
                <div class="text-muted fs-8">Aktivitas terbaru</div>
            </div>
            @if ($unreadNotificationCount > 0)
            <form method="POST" action="{{ route('notifikasi.read-all') }}" class="m-0">
                @csrf
                <button type="submit" class="btn btn-sm btn-light-primary py-2 px-3">
                    Tandai dibaca
                </button>
            </form>
            @endif
        </div>

        <div class="separator"></div>

        <div class="guru-notification-list">
            @forelse ($notificationItems as $guruNotification)
            @php
            $guruNotificationData = $guruNotification->data ?? [];
            $guruNotificationCategory = data_get($guruNotificationData, 'category');
            $guruNotificationIcon = match ($guruNotificationCategory) {
            'dokumen_komentar' => 'bi-file-earmark-text',
            'supervisi_penilaian', 'supervisi_komentar', 'supervisi_tindak_lanjut' => 'bi-clipboard-check',
            'supervisi_jadwal', 'supervisi_status', 'agenda_kegiatan' => 'bi-calendar-event',
            'profil_diperbarui' => 'bi-person-vcard',
            default => 'bi-bell',
            };
            $guruNotificationUnread = $guruNotification->read_at === null;
            $guruNotificationMessage = (string) data_get($guruNotificationData, 'message', '');

            if (str_starts_with(strtolower($guruNotificationMessage), 'admin ')) {
            $guruNotificationMessage = 'Pihak sekolah'.substr($guruNotificationMessage, 5);
            }
            @endphp
            <a href="{{ route('notifikasi.open', $guruNotification->id) }}"
                class="d-flex align-items-start px-5 py-4 text-decoration-none guru-notification-item {{ $guruNotificationUnread ? 'bg-light-primary' : '' }}">
                <span class="symbol symbol-40px me-3 flex-shrink-0">
                    <span class="symbol-label {{ $guruNotificationUnread ? 'guru-notification-icon-unread' : 'bg-light text-gray-600' }}">
                        <i class="bi {{ $guruNotificationIcon }} fs-4" aria-hidden="true"></i>
                    </span>
                </span>
                <span class="d-flex flex-column flex-grow-1 min-w-0">
                    <span class="d-flex align-items-center justify-content-between gap-2">
                        <span class="fw-bold text-gray-900 text-truncate">
                            {{ data_get($guruNotificationData, 'title', 'Pembaruan') }}
                        </span>
                        @if ($guruNotificationUnread)
                        <span class="bullet bullet-dot bg-primary flex-shrink-0" aria-label="Belum dibaca"></span>
                        @endif
                    </span>
                    <span class="text-gray-600 fs-7 mt-1 guru-notification-message">
                        {{ $guruNotificationMessage }}
                    </span>
                    <span class="text-muted fs-8 mt-2">
                        {{ $guruNotification->created_at?->locale('id')->diffForHumans() }}
                    </span>
                </span>
            </a>
            @empty
            <div class="text-center text-muted px-5 py-10">
                <i class="bi bi-bell-slash fs-2x d-block mb-3" aria-hidden="true"></i>
                Belum ada notifikasi.
            </div>
            @endforelse
        </div>
    </div>
</div>
@endif

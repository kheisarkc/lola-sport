@php
    $isCustomer = request()->routeIs('schedule', 'reservations.*');
    $isSchedule = $isCustomer && request()->routeIs('schedule');
    $isStaff = ! $isCustomer && (bool) auth()->user()?->isStaff();
    $isOwner = ! $isCustomer && (bool) auth()->user()?->isOwner();
    $isWorkspace = $isStaff || $isOwner;
    $isAuth = ! auth()->check() && request()->routeIs('login');
    // Hindari duplikasi banner error global ketika error field sudah tampil inline di /pesan atau di kartu /cek.
    $hideInlineFieldErrors = request()->routeIs('reservations.create');
    $hideLookupErrors = request()->routeIs('reservations.lookup');
    $globalErrors = collect();
    if ($isCustomer && $errors->any() && ! $hideLookupErrors) {
        $globalErrors = $hideInlineFieldErrors
            ? collect($errors->getMessages())
                ->except(['customer_name', 'customer_phone', 'pembayaran'])
                ->flatten()
            : collect($errors->all());
    }
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0F1D30">
    <link rel="icon" href="{{ asset('images/logo.webp') }}" type="image/webp">
    <title>{{ $title ?? 'Jadwal' }} · Lola Sport</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
    {{-- ?v= berubah tiap CSS diubah, jadi browser boleh menyimpan CSS lama-lama tanpa tertinggal versi. --}}
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    {{-- Halaman tujuan diambil lebih dulu saat link disentuh/ditunjuk, jadi pindah halaman terasa instan. --}}
    @verbatim
    <script type="speculationrules">
    {"prefetch": [{"where": {"and": [
        {"href_matches": "/*"},
        {"not": {"href_matches": "/*/unduh"}},
        {"not": {"selector_matches": ".slot-available, [data-no-prefetch]"}}
    ]}, "eagerness": "moderate"}]}
    </script>
    @endverbatim
</head>
<body @class([
    'is-panel' => auth()->check() && ! $isCustomer,
    'has-bottom-nav' => auth()->check() && ! $isCustomer,
    'is-staff' => $isStaff,
    'is-staff-schedule' => $isStaff && request()->routeIs('staff.schedule'),
    'is-owner' => $isOwner,
    'is-owner-wide' => $isOwner && request()->routeIs('owner.revenue', 'owner.courts.*'),
    'is-auth' => $isAuth,
    'is-customer' => $isCustomer,
    'is-customer-schedule' => $isSchedule,
])>
@if ($isCustomer)
    <header @class(['c-topbar', 'c-topbar-over-hero' => $isSchedule]) id="c-topbar">
        <div class="c-topbar-inner">
            <a class="c-brand" href="{{ route('schedule') }}">
                <img class="c-brand-logo" src="{{ asset('images/logo.webp') }}" alt="" width="32" height="32">
                <span class="c-brand-text">
                    Lola Sport
                    <small>Futsal &amp; Badminton · Bogor</small>
                </span>
            </a>
            <nav class="c-nav" aria-label="Menu utama">
                <a href="{{ route('schedule') }}" @class(['active' => request()->routeIs('schedule', 'reservations.create')])>Jadwal</a>
                <a href="{{ route('reservations.lookup') }}" @class(['active' => request()->routeIs('reservations.lookup')])>Cek pesanan</a>
            </nav>
        </div>
    </header>

    <div @class(['c-top-canvas', 'c-top-canvas-schedule' => $isSchedule])>
        @if ($isSchedule)
            <img class="c-canvas-photo" src="{{ asset('images/hero.webp') }}" alt="" width="1360" height="798" fetchpriority="high">
            <div class="c-canvas-grad" aria-hidden="true"></div>
        @endif

        @yield('hero')
    </div>

    <main @class(['c-sheet' => $isSchedule, 'c-sub-main' => ! $isSchedule])>
        <div class="c-container">
            @if (session('success'))
                <div class="c-alert c-alert-turf" role="status">
                    <x-icon name="check-circle" />
                    <div>{{ session('success') }}</div>
                </div>
            @endif
            @if ($globalErrors->isNotEmpty())
                <div class="c-alert c-alert-danger" role="alert">
                    <x-icon name="alert-circle" />
                    <div>
                        @if ($globalErrors->count() === 1)
                            {{ $globalErrors->first() }}
                        @else
                            <ul>
                                @foreach ($globalErrors as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    @yield('bottom-bar')

    <footer class="c-footer">
        <div class="c-footer-inner">
            <div class="c-footer-brand">
                <img src="{{ asset('images/logo.webp') }}" alt="" width="30" height="30">
                <div>
                    <strong>Lola Sport Bogor</strong>
                    <span>Futsal &amp; Badminton · Buka <span class="nowrap">07.00 - 01.00 WIB</span></span>
                </div>
            </div>
            <div class="c-footer-meta">
                <span>Prototipe Capstone Kelompok Arto, Telkom University</span>
                @auth
                    <a class="c-staff-link" href="{{ auth()->user()->homeUrl() }}">Kembali ke panel {{ strtolower(auth()->user()->role->label()) }}</a>
                @else
                    <a class="c-staff-link" href="{{ route('login') }}">Masuk pegawai</a>
                @endauth
            </div>
        </div>
    </footer>

    <script>
        (function () {
            var topbar = document.getElementById('c-topbar');
            if (!topbar) return;
            var onScroll = function () { topbar.classList.toggle('is-scrolled', window.scrollY > 12); };
            onScroll();
            window.addEventListener('scroll', onScroll, { passive: true });
        })();
    </script>
@else
    <header @class(['topbar', 'topbar-public' => ! auth()->check()])>
        <div class="topbar-inner">
            @auth
                <a class="brand" href="{{ auth()->user()->homeUrl() }}">
                    <img class="brand-logo" src="{{ asset('images/logo.webp') }}" alt="" width="40" height="40">
                    <span class="brand-text">Lola Sport <small>{{ auth()->user()->role->label() }}</small></span>
                </a>
                @if ($isWorkspace)
                    <div class="workspace-actions">
                        <a class="s-user-pill" href="{{ route('account.edit') }}" title="{{ auth()->user()->name }}">
                            <x-icon name="user" class="s-user-pill-ico" />
                            <span>Akun saya</span>
                        </a>
                        @if ($isOwner && ! request()->routeIs('account.*'))
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="owner-signout" data-loading-text="Keluar...">
                                    <x-icon name="log-out" class="s-ico-sm" /> Keluar
                                </button>
                            </form>
                        @endif
                    </div>
                @endif
            @else
                <a class="brand" href="{{ route('schedule') }}">
                    <img class="brand-logo" src="{{ asset('images/logo.webp') }}" alt="" width="40" height="40">
                    <span class="brand-text">Lola Sport <small>Futsal &amp; Badminton</small></span>
                </a>
                <nav class="nav" aria-label="Menu utama">
                    <a href="{{ route('schedule') }}" @class(['active' => request()->routeIs('schedule')])>Jadwal</a>
                    <a href="{{ route('reservations.lookup') }}" @class(['active' => request()->routeIs('reservations.lookup')])>Cek pesanan</a>
                </nav>
            @endauth
        </div>
    </header>

    @yield('hero')

    <main @class(['s-sheet' => $isWorkspace || $isAuth])>
        @if ($isWorkspace || $isAuth)<div class="s-container">@endif
        @if (session('success'))
            <div class="alert alert-success" role="status">{{ session('success') }}</div>
        @endif
        @if (session('warning'))
            <div class="alert alert-warning" role="status">{{ session('warning') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-error" role="alert">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
        @if ($isWorkspace || $isAuth)</div>@endif
    </main>

    @if (auth()->user()?->isStaff())
        {{-- Menu pegawai di bawah layar: selalu terlihat dan mudah dijangkau jempol. --}}
        @php
            $waiting = $waiting ?? \App\Models\Payment::waitingCount();
            $detailParams = request()->routeIs('staff.bookings.show') && isset($booking)
                ? ['tanggal' => $booking->play_date->format('Y-m-d')] : [];
            $newOrderParams = request()->routeIs('staff.schedule', 'staff.bookings.create') && isset($date)
                ? ['tanggal' => $date->format('Y-m-d')] : $detailParams;
        @endphp
        <nav class="bottom-nav" aria-label="Menu pegawai">
            <a href="{{ route('staff.schedule', $detailParams) }}" @class(['active' => request()->routeIs('staff.schedule', 'staff.bookings.show')])>
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>
                Jadwal
            </a>
            <a href="{{ route('staff.payments.index') }}" @class(['active' => request()->routeIs('staff.payments.*')])>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6"/></svg>
                Cek bukti
                @if ($waiting > 0)<span class="nav-count" aria-label="{{ $waiting }} menunggu">{{ $waiting }}</span>@endif
            </a>
            <a href="{{ route('staff.bookings.create', $newOrderParams) }}" @class(['active' => request()->routeIs('staff.bookings.create')])>
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/></svg>
                Pesan baru
            </a>
            <a href="{{ route('staff.more') }}" @class(['active' => request()->routeIs('staff.more', 'staff.blocks.*', 'account.*')])>
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="5" cy="12" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="19" cy="12" r="1.5"/></svg>
                Lainnya
            </a>
        </nav>
    @elseif (auth()->user()?->isOwner())
        {{-- Menu pemilik: melihat angka, transaksi, kelola penjaga, dan pengaturan. --}}
        <nav class="bottom-nav" aria-label="Menu pemilik">
            <a href="{{ route('owner.revenue') }}" @class(['active' => request()->routeIs('owner.revenue')])>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg>
                Ringkasan
            </a>
            <a href="{{ route('owner.transactions') }}" @class(['active' => request()->routeIs('owner.transactions')])>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 6h13M8 12h13M8 18h13"/><circle cx="3.5" cy="6" r="1"/><circle cx="3.5" cy="12" r="1"/><circle cx="3.5" cy="18" r="1"/></svg>
                Transaksi
            </a>
            <a href="{{ route('owner.accounts.index') }}" @class(['active' => request()->routeIs('owner.accounts.*')])>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                Penjaga
            </a>
            <a href="{{ route('owner.courts.index') }}" @class(['active' => request()->routeIs('owner.courts.*', 'account.*')])>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 2h4l.6 2.4 1.9 1.1 2.4-.7 2 3.5-1.8 1.8v3.8l1.8 1.8-2 3.5-2.4-.7-1.9 1.1L14 22h-4l-.6-2.4-1.9-1.1-2.4.7-2-3.5 1.8-1.8v-3.8L3.1 8.3l2-3.5 2.4.7 1.9-1.1z"/><circle cx="12" cy="12" r="3.3"/></svg>
                Pengaturan
            </a>
        </nav>
    @else
        <footer class="footer">
            <div class="footer-inner">
                <div class="footer-brand">
                    <img src="{{ asset('images/logo.webp') }}" alt="" width="36" height="36">
                    <div>
                        <strong>Lola Sport Bogor</strong>
                        Futsal &amp; Badminton · Buka <span class="nowrap">07.00 - 01.00 WIB</span>
                    </div>
                </div>
                <div class="footer-meta">
                    <span>Prototipe Capstone Kelompok Arto, Telkom University</span>
                    @if (! auth()->check() && ! request()->routeIs('login'))
                        <a class="staff-link" href="{{ route('login') }}">Masuk pegawai</a>
                    @endif
                </div>
            </div>
        </footer>
    @endif
@endif
<script>
    // Cegah pengiriman ganda dan tampilkan label proses saat formulir dikirim.
    document.addEventListener('submit', function (event) {
        if (event.defaultPrevented || event.target.method.toLowerCase() !== 'post') return;
        var buttons = event.target.querySelectorAll('button[type="submit"]');
        setTimeout(function () {
            buttons.forEach(function (b) {
                if (!b.dataset.origText) b.dataset.origText = b.textContent;
                if (b.dataset.loadingText) b.textContent = b.dataset.loadingText;
                b.disabled = true;
                b.setAttribute('aria-busy', 'true');
            });
        }, 0);
    });
    // Pulihkan tombol saat kembali lewat tombol back browser.
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('button[aria-busy="true"]').forEach(function (b) {
            if (b.dataset.origText) b.textContent = b.dataset.origText;
            b.disabled = false;
            b.removeAttribute('aria-busy');
        });
    });
</script>
</body>
</html>

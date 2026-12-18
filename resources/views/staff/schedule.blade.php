@extends('layouts.app', ['title' => 'Hari ini'])

{{-- UC-06: layar utama pegawai dengan kanvas atas selaras pelanggan, papan lapangan, dan antrean tugas. --}}
@use('App\Enums\BookingStatus')

@php
    $isToday = $date->equalTo($today);
    $dateParam = $date->format('Y-m-d');
    $groups = [
        'cek' => ['Perlu cek bukti bayar', fn ($b) => $b->hasPendingPayment()],
        'sisa' => ['Belum lunas', fn ($b) => $b->status === BookingStatus::Confirmed && $b->remainingAmount() > 0],
        'siap' => ['Lunas, tinggal datang', fn ($b) => $b->status === BookingStatus::Confirmed && $b->ends_at->isFuture()],
        'main' => ['Sedang main', fn ($b) => $b->status === BookingStatus::CheckedIn && $b->ends_at->isFuture()],
        'tunggu' => ['Menunggu pelanggan bayar', fn ($b) => $b->status === BookingStatus::Pending],
        'tutup' => ['Lapangan ditutup', fn ($b) => $b->isBlock() && $b->status->isActive() && $b->ends_at->isFuture()],
        'lewat' => ['Lewat jam, belum ditandai', fn ($b) => $b->status === BookingStatus::Confirmed],
    ];
    $rest = $bookings;
    $sorted = [];
    foreach ($groups as $key => [$title, $match]) {
        $sorted[$key] = $rest->filter($match);
        $rest = $rest->diff($sorted[$key]);
    }
    $done = $rest;
    $openCount = $bookings->count() - $done->count();

    $boardRows = $board ?? collect();
    $slotCount = $boardRows->isNotEmpty() ? count($boardRows->first()['slots']) : 0;
    $pastRowCount = 0;
    $futureRowCount = 0;
    for ($idx = 0; $idx < $slotCount; $idx++) {
        $firstSlot = $boardRows->first()['slots'][$idx];
        if (! $firstSlot['start']->isFuture()) {
            $pastRowCount++;
        } else {
            $futureRowCount++;
        }
    }
    $canHidePast = $isToday && $pastRowCount > 0 && $futureRowCount > 0;

    $describeSlotBooking = function ($slotBooking) {
        if ($slotBooking->isBlock()) {
            return ['is-blocked', 'Ditutup', $slotBooking->note ?: 'Ditutup'];
        }
        if ($slotBooking->hasPendingPayment()) {
            return ['is-amber', $slotBooking->customer_name, 'Cek bukti'];
        }
        if ($slotBooking->status === BookingStatus::Pending) {
            return ['is-amber', $slotBooking->customer_name, 'Tunggu bayar'];
        }
        if ($slotBooking->status === BookingStatus::CheckedIn) {
            return ['is-turf', $slotBooking->customer_name, 'Sedang main'];
        }
        if ($slotBooking->remainingAmount() > 0) {
            return ['is-slate', $slotBooking->customer_name, 'Sisa '.rupiah($slotBooking->remainingAmount())];
        }

        return ['is-turf', $slotBooking->customer_name, 'Lunas · Siap'];
    };
@endphp

@section('hero')
    <section class="s-hero">
        <div class="s-container">
            <div class="s-hero-top">
                <div class="s-hero-title">
                    <h1>{{ $isToday ? 'Hari ini' : tanggal($date) }}</h1>
                    @if ($isToday)<p>{{ tanggal($date) }}</p>@endif
                </div>
                <a class="btn btn-success s-hero-cta" href="{{ route('staff.bookings.create', ['tanggal' => $dateParam]) }}">
                    <x-icon name="plus-circle" class="s-btn-ico" />
                    Pesanan baru
                </a>
            </div>

            @include('staff.partials.date-picker', ['route' => 'staff.schedule'])
        </div>
    </section>
@endsection

@section('content')
    <form method="GET" action="{{ route('staff.schedule') }}" class="search-box s-sheet-search" role="search">
        <label class="sr-only" for="cari">Cari pesanan</label>
        <div class="s-search-input-wrap">
            <x-icon name="search" class="s-search-ico" />
            <input id="cari" name="cari" type="search" value="{{ $search }}" placeholder="Cari kode, nama, atau nomor WA" autocomplete="off">
        </div>
        <button class="btn" type="submit">Cari</button>
    </form>

    @if ($results !== null)
        <section class="list-section" aria-labelledby="hasil-cari">
            <div class="s-section-head">
                <h2 id="hasil-cari">Hasil cari "{{ $search }}"</h2>
                <a class="s-clear-link" href="{{ route('staff.schedule', ['tanggal' => $dateParam]) }}">Tutup hasil cari</a>
            </div>
            <div class="s-card-grid">
                @forelse ($results as $booking)
                    @include('staff.partials.booking-card', ['booking' => $booking, 'withDate' => true])
                @empty
                    <div class="card empty-state s-span-all">
                        <p><strong>Tidak ada pesanan yang cocok.</strong></p>
                        <p class="muted">Periksa lagi kode booking, nama, atau nomor WhatsApp.</p>
                    </div>
                @endforelse
            </div>
        </section>
    @else
        @if ($waiting > 0)
            <a class="attention" href="{{ route('staff.payments.index') }}">
                <span class="s-att-left">
                    <x-icon name="alert-circle" class="s-ico-sm" />
                    <span>{{ $waiting }} bukti bayar perlu dicek</span>
                </span>
                <x-icon name="chevron-right" class="s-ico-sm" />
            </a>
        @endif

        <div class="s-kpi-strip tnum" aria-label="Ringkasan hari ini">
            <a class="s-kpi-card {{ $waiting > 0 ? 'is-amber' : '' }}" href="{{ route('staff.payments.index') }}">
                <b class="s-kpi-num">{{ $waiting }}</b>
                <div class="s-kpi-txt">
                    <strong>Cek bukti</strong>
                    <span>{{ $waiting > 0 ? 'Cek di riwayat QRIS' : 'Semua sudah dicek' }}</span>
                </div>
            </a>
            <a class="s-kpi-card {{ $sorted['sisa']->count() > 0 ? 'is-slate' : '' }}" href="#kelompok-sisa">
                <b class="s-kpi-num">{{ $sorted['sisa']->count() }}</b>
                <div class="s-kpi-txt">
                    <strong>Belum lunas</strong>
                    <span>Tagih sisa di kasir</span>
                </div>
            </a>
            <a class="s-kpi-card {{ ($sorted['siap']->count() + $sorted['main']->count()) > 0 ? 'is-turf' : '' }}" href="#kelompok-{{ $sorted['siap']->isNotEmpty() ? 'siap' : 'main' }}">
                <b class="s-kpi-num">{{ $sorted['siap']->count() + $sorted['main']->count() }}</b>
                <div class="s-kpi-txt">
                    <strong>Siap / Main</strong>
                    <span>Sudah lunas</span>
                </div>
            </a>
        </div>

        @if ($boardRows->isNotEmpty())
            <div class="s-mode-switch" role="tablist" aria-label="Pilih tampilan jadwal">
                <button type="button" class="s-mode-btn is-active" data-staff-mode="queue" role="tab" aria-selected="true">
                    Antrean tugas <span class="tnum">({{ $openCount }})</span>
                </button>
                <button type="button" class="s-mode-btn" data-staff-mode="board" role="tab" aria-selected="false">
                    Papan {{ $boardRows->count() }} lapangan
                </button>
            </div>
        @endif

        <div class="s-hybrid-split" id="staff-hybrid" data-mobile-mode="queue">
            @if ($boardRows->isNotEmpty())
                <section class="card s-board-panel" aria-labelledby="judul-papan">
                    <div class="s-board-head">
                        <div>
                            <h2 id="judul-papan">Papan {{ $boardRows->count() }} lapangan</h2>
                            <p class="small muted">Ketuk slot kosong untuk catat pesanan baru, atau ketuk nama untuk buka detail.</p>
                        </div>
                        @if ($canHidePast)
                            <button type="button" class="btn btn-outline s-past-btn" id="toggle-past-rows" aria-expanded="false">
                                Tampilkan {{ $pastRowCount }} jam lewat
                            </button>
                        @endif
                    </div>

                    <div class="s-board-legend" aria-label="Arti warna papan">
                        <span class="s-leg is-open">Kosong</span>
                        <span class="s-leg is-amber">Cek / Tunggu</span>
                        <span class="s-leg is-slate">Belum lunas</span>
                        <span class="s-leg is-turf">Lunas / Main</span>
                        <span class="s-leg is-blocked">Ditutup</span>
                    </div>

                    {{-- Tampilan HP/tablet: pil per-lapangan + grid 2 kolom ramah jempol tanpa geser tabel. --}}
                    <div class="s-board-mobile" id="staff-board-mobile" data-hide-past="{{ $canHidePast ? '1' : '0' }}">
                        <div class="s-mcourt-tabs" role="tablist" aria-label="Pilih lapangan di papan">
                            @foreach ($boardRows as $row)
                                <button type="button"
                                        class="s-mcourt-tab {{ $loop->first ? 'is-active' : '' }}"
                                        data-board-court="{{ $row['court']->id }}"
                                        role="tab"
                                        aria-selected="{{ $loop->first ? 'true' : 'false' }}">
                                    {{ $row['court']->name }}
                                </button>
                            @endforeach
                        </div>

                        @foreach ($boardRows as $row)
                            @php $court = $row['court']; @endphp
                            <div class="s-mcourt-panel {{ $loop->first ? 'is-active' : '' }}" data-board-panel="{{ $court->id }}">
                                <div class="s-mcourt-meta tnum">
                                    <strong>{{ $court->name }}</strong>
                                    <span>{{ rupiah($court->hourly_rate) }}/jam</span>
                                </div>
                                <div class="s-mslot-grid tnum">
                                    @foreach ($row['slots'] as $slot)
                                        @php
                                            $isPastSlot = ! $slot['start']->isFuture();
                                            $slotBooking = $slot['booking'] ? ($bookingsById->get($slot['booking']->id) ?? $slot['booking']) : null;
                                            $rangeLabel = rentang_jam($slot['start'], $slot['start']->addHour());
                                        @endphp
                                        @if ($slot['status'] === 'available')
                                            <a class="s-cell is-open s-mcell {{ $isPastSlot ? 's-past-item' : '' }}"
                                               href="{{ route('staff.bookings.create', ['tanggal' => $dateParam, 'lapangan' => $court->id, 'jam' => $slot['start']->hour]) }}"
                                               aria-label="Catat pesanan {{ $court->name }} jam {{ jam($slot['start']) }}">
                                                <span class="s-mcell-time">{{ $rangeLabel }}</span>
                                                <small>+ Kosong</small>
                                            </a>
                                        @elseif ($slotBooking !== null)
                                            @php [$cellTone, $cellName, $cellSub] = $describeSlotBooking($slotBooking); @endphp
                                            <a class="s-cell {{ $cellTone }} s-mcell {{ $isPastSlot ? 's-past-item' : '' }}"
                                               href="{{ route('staff.bookings.show', $slotBooking) }}">
                                                <span class="s-mcell-time">{{ $rangeLabel }}</span>
                                                <span class="s-cell-name">{{ $cellName }}</span>
                                                <small>{{ $cellSub }}</small>
                                            </a>
                                        @else
                                            <span class="s-cell is-past s-mcell {{ $isPastSlot ? 's-past-item' : '' }}">
                                                <span class="s-mcell-time">{{ $rangeLabel }}</span>
                                                <small>Lewat</small>
                                            </span>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- Tampilan desktop: matriks 4 lapangan berdampingan. --}}
                    <div class="s-board-desktop">
                        <div class="s-matrix-wrap">
                            <table class="s-matrix tnum" id="staff-board-table" data-hide-past="{{ $canHidePast ? '1' : '0' }}">
                                <thead>
                                    <tr>
                                        <th scope="col">Jam</th>
                                        @foreach ($boardRows as $row)
                                            <th scope="col">
                                                {{ $row['court']->name }}
                                                <small>{{ rupiah($row['court']->hourly_rate) }}</small>
                                            </th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @for ($idx = 0; $idx < $slotCount; $idx++)
                                        @php
                                            $rowStart = $boardRows->first()['slots'][$idx]['start'];
                                            $isPastRow = ! $rowStart->isFuture();
                                        @endphp
                                        <tr @class(['s-past-row' => $isPastRow])>
                                            <th scope="row" class="s-hr-cell">{{ jam($rowStart) }}</th>
                                            @foreach ($boardRows as $row)
                                                @php
                                                    $court = $row['court'];
                                                    $slot = $row['slots'][$idx];
                                                    $slotBooking = $slot['booking'] ? ($bookingsById->get($slot['booking']->id) ?? $slot['booking']) : null;
                                                @endphp
                                                <td>
                                                    @if ($slot['status'] === 'available')
                                                        <a class="s-cell is-open"
                                                           href="{{ route('staff.bookings.create', ['tanggal' => $dateParam, 'lapangan' => $court->id, 'jam' => $slot['start']->hour]) }}"
                                                           aria-label="Catat pesanan {{ $court->name }} jam {{ jam($slot['start']) }}">
                                                            + Kosong
                                                        </a>
                                                    @elseif ($slotBooking !== null)
                                                        @php [$cellTone, $cellName, $cellSub] = $describeSlotBooking($slotBooking); @endphp
                                                        <a class="s-cell {{ $cellTone }}" href="{{ route('staff.bookings.show', $slotBooking) }}">
                                                            <span class="s-cell-name">{{ $cellName }}</span>
                                                            <small>{{ $cellSub }}</small>
                                                        </a>
                                                    @else
                                                        <span class="s-cell is-past">Lewat</span>
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endfor
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>
            @endif

            <div class="s-queue-panel">
                @if ($openCount > 0)
                    <nav class="group-chips" aria-label="Lompat ke kelompok">
                        @foreach ($groups as $key => [$title])
                            @if ($sorted[$key]->isNotEmpty())
                                <a href="#kelompok-{{ $key }}" class="group-chip group-{{ $key }}">{{ $title }} <b class="tnum">{{ $sorted[$key]->count() }}</b></a>
                            @endif
                        @endforeach
                    </nav>
                @endif

                @foreach ($groups as $key => [$title])
                    @if ($sorted[$key]->isNotEmpty())
                        <section class="list-section group-{{ $key }}" id="kelompok-{{ $key }}" aria-labelledby="judul-{{ $key }}">
                            <h2 id="judul-{{ $key }}">{{ $title }} <span class="group-count tnum">{{ $sorted[$key]->count() }}</span></h2>
                            <div class="s-queue-cards">
                                @foreach ($sorted[$key] as $booking)
                                    @include('staff.partials.booking-card', ['booking' => $booking])
                                @endforeach
                            </div>
                        </section>
                    @endif
                @endforeach

                @if ($openCount === 0)
                    <div class="card empty-state">
                        <p><strong>Belum ada pesanan yang perlu diurus {{ $isToday ? 'hari ini' : 'di tanggal ini' }}.</strong></p>
                        <p class="muted">Pesanan baru dari pelanggan atau catat langsung akan muncul di sini.</p>
                    </div>
                @endif

                <a class="btn btn-lg btn-block btn-outline s-add-btn" href="{{ route('staff.bookings.create', ['tanggal' => $dateParam]) }}">+ Pesanan baru</a>

                @if ($done->isNotEmpty())
                    <details class="done-list">
                        <summary>
                            <span>{{ $done->count() }} pesanan selesai atau batal</span>
                            <x-icon name="chevron-down" class="s-chev" />
                        </summary>
                        <div class="s-queue-cards s-done-grid">
                            @foreach ($done as $booking)
                                @include('staff.partials.booking-card', ['booking' => $booking])
                            @endforeach
                        </div>
                    </details>
                @endif
            </div>
        </div>

        <script>
            (function () {
                var hybrid = document.getElementById('staff-hybrid');
                var modeBtns = document.querySelectorAll('[data-staff-mode]');
                modeBtns.forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        var mode = btn.dataset.staffMode;
                        if (hybrid) hybrid.dataset.mobileMode = mode;
                        modeBtns.forEach(function (b) {
                            var active = b === btn;
                            b.classList.toggle('is-active', active);
                            b.setAttribute('aria-selected', active ? 'true' : 'false');
                        });
                    });
                });

                var courtBtns = document.querySelectorAll('[data-board-court]');
                var courtPanels = document.querySelectorAll('[data-board-panel]');
                courtBtns.forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        var id = btn.dataset.boardCourt;
                        courtBtns.forEach(function (b) {
                            var active = b === btn;
                            b.classList.toggle('is-active', active);
                            b.setAttribute('aria-selected', active ? 'true' : 'false');
                        });
                        courtPanels.forEach(function (p) {
                            p.classList.toggle('is-active', p.dataset.boardPanel === id);
                        });
                    });
                });

                var pastBtn = document.getElementById('toggle-past-rows');
                var table = document.getElementById('staff-board-table');
                var mobileBoard = document.getElementById('staff-board-mobile');
                if (pastBtn && (table || mobileBoard)) {
                    var origLabel = pastBtn.textContent.trim();
                    pastBtn.addEventListener('click', function () {
                        var current = (table || mobileBoard).dataset.hidePast === '1';
                        var nextVal = current ? '0' : '1';
                        if (table) table.dataset.hidePast = nextVal;
                        if (mobileBoard) mobileBoard.dataset.hidePast = nextVal;
                        pastBtn.setAttribute('aria-expanded', current ? 'true' : 'false');
                        pastBtn.textContent = current ? 'Sembunyikan jam lewat' : origLabel;
                    });
                }
            })();
        </script>
    @endif
@endsection

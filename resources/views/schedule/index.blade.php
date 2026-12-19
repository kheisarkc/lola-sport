@extends('layouts.app', ['title' => 'Jadwal'])

{{-- UC-01: jadwal publik tanpa identitas pemesan (KNF-03). --}}
@php
    $sports = collect($board)->groupBy(fn ($row) => $row['court']->sport);
    $cheapest = collect($board)->min(fn ($row) => $row['court']->hourly_rate);
    $nextDate = $date->addDay();
    $hasNextDate = $nextDate->lte($lastDate);
    $requestedCourtId = (int) request()->query('lapangan');
    $firstOpenCourtId = $requestedCourtId
        ?: (collect($board)->first(fn ($row) => collect($row['slots'])->where('status', 'available')->isNotEmpty())['court']->id
            ?? ($board[0]['court']->id ?? null));
    $shortDate = $date->locale('id')->translatedFormat('D, j M');
    $calGridStart = $firstDate->startOfWeek(\Carbon\CarbonInterface::MONDAY);
    $calGridEnd = $lastDate->endOfWeek(\Carbon\CarbonInterface::SUNDAY);
    $calTitle = $firstDate->month === $lastDate->month
        ? $firstDate->locale('id')->translatedFormat('F Y')
        : $firstDate->locale('id')->translatedFormat('M').' - '.$lastDate->locale('id')->translatedFormat('M Y');
@endphp

@section('hero')
    <section class="c-hero">
        <div class="c-hero-inner">
            <h1>Lola Sport Bogor</h1>
            <div class="c-hero-meta tnum">
                <span>Futsal &amp; Badminton</span>
                <span class="c-meta-dot" aria-hidden="true">·</span>
                <span><x-icon name="clock" class="c-ico-xs" />07.00 - 01.00 WIB</span>
                @if ($cheapest)
                    <span class="c-meta-dot" aria-hidden="true">·</span>
                    <span>Mulai {{ rupiah($cheapest) }}/jam</span>
                @endif
            </div>
        </div>

        <div class="c-date-scroller-wrap">
            <div class="c-date-scroller">
                <button type="button" class="c-date-arrow" data-scroll="-1" aria-label="Tanggal sebelumnya">
                    <x-icon name="chevron-left" class="c-ico-sm" />
                </button>
                <div class="c-date-fade">
                    <nav class="c-date-strip tnum" aria-label="Pilih tanggal">
                        @for ($day = $firstDate; $day->lte($lastDate); $day = $day->addDay())
                            <a href="{{ route('schedule', ['tanggal' => $day->format('Y-m-d')]) }}"
                               @class(['c-day', 'active' => $day->equalTo($date)])
                               @if ($day->equalTo($date)) aria-current="date" @endif>
                                @if ($day->equalTo($firstDate))
                                    Hari ini
                                @elseif ($day->equalTo($firstDate->addDay()))
                                    Besok
                                @else
                                    {{ $day->locale('id')->translatedFormat('D') }}
                                @endif
                                <strong>{{ $day->format('j') }}</strong>
                                <small>{{ $day->locale('id')->translatedFormat('M') }}</small>
                            </a>
                        @endfor
                    </nav>
                </div>
                <button type="button" class="c-date-arrow" data-scroll="1" aria-label="Tanggal berikutnya">
                    <x-icon name="chevron-right" class="c-ico-sm" />
                </button>
                <button type="button"
                        class="c-cal-btn"
                        id="c-cal-btn"
                        aria-haspopup="dialog"
                        aria-expanded="false"
                        aria-controls="c-cal-modal">
                    <x-icon name="calendar" class="c-ico-sm" />
                    <span>Kalender</span>
                </button>
            </div>
        </div>
    </section>
@endsection

@section('content')
    <x-my-bookings :bookings="$myBookings" />

    <details class="c-howto c-howto-top">
        <summary class="c-howto-sum">
            <span class="c-howto-ico" aria-hidden="true"><x-icon name="info" class="c-ico-sm" /></span>
            <span class="c-howto-head">
                <strong class="c-howto-title" id="cara-pesan">Cara pesan &amp; aturan DP</strong>
                <span class="c-howto-brief tnum">DP {{ $setting->dp_percent }}% atau lunas · kirim bukti QRIS maks {{ $setting->hold_minutes }} menit</span>
            </span>
            <span class="c-howto-toggle">
                <span>Detail</span>
                <x-icon name="chevron-down" class="c-chev" />
            </span>
        </summary>
        <dl class="c-howto-rules" aria-labelledby="cara-pesan">
            <div class="c-howto-item">
                <dt>1. Pilih jam kosong</dt>
                <dd>Pilih satu atau beberapa jam berurutan di satu lapangan, lalu tekan Lanjut.</dd>
            </div>
            <div class="c-howto-item">
                <dt>2. Bayar DP {{ $setting->dp_percent }}% atau lunas</dt>
                <dd>Kirim bukti bayar QRIS maksimal {{ $setting->hold_minutes }} menit agar slot tetap terkunci.</dd>
            </div>
            <div class="c-howto-item">
                <dt>3. Datang dan main</dt>
                <dd>Tunjukkan kode booking ke pegawai. Sisa pembayaran bisa lewat web atau tunai di tempat.</dd>
            </div>
        </dl>
    </details>

    <div class="c-sheet-head" id="pilih-lapangan">
        @if ($sports->count() > 1)
            <div class="c-pills" role="group" aria-label="Pilih cabang olahraga">
                <button type="button" class="c-pill active" data-sport="semua" aria-pressed="true">Semua</button>
                @foreach ($sports as $sport => $rows)
                    <button type="button" class="c-pill" data-sport="{{ $sport }}" aria-pressed="false">{{ $rows->first()['court']->sportLabel() }}</button>
                @endforeach
            </div>
        @endif
        <div class="c-date-heading">
            <h2>{{ tanggal($date) }}</h2>
            <span class="c-wib">WIB</span>
        </div>
    </div>

    <div class="c-hidden-pick" id="hidden-pick-banner" hidden>
        <span id="hidden-pick-text"></span>
        <div class="c-hidden-pick-actions">
            <button type="button" id="btn-show-pick">Lihat pilihan</button>
            <button type="button" id="btn-clear-pick">Hapus</button>
        </div>
    </div>

    <div class="c-feedback" id="slot-feedback" role="status" aria-live="polite" hidden>
        <x-icon name="info" class="c-ico-sm" />
        <span id="slot-feedback-text"></span>
    </div>

    @forelse ($board as $row)
        @php
            $court = $row['court'];
            $slots = collect($row['slots'])->values()->map(function ($slot, $idx) use ($date) {
                $hour = $slot['start']->hour;
                $slot['index'] = $idx;
                $slot['hour'] = $hour;
                $slot['nextDay'] = ! $slot['start']->isSameDay($date);
                return $slot;
            });
            $availableSlots = $slots->where('status', 'available');
            $available = $availableSlots->count();
            $firstAvailStart = $availableSlots->first() ? jam($availableSlots->first()['start']) : null;
            $past = $slots->where('status', 'past')->count();
            $isOpen = $court->id === $firstOpenCourtId;
            $periods = [
                ['key' => 'pagi', 'label' => 'Pagi', 'items' => $slots->filter(fn ($s) => $s['hour'] >= 7 && $s['hour'] <= 11)],
                ['key' => 'siang', 'label' => 'Siang', 'items' => $slots->filter(fn ($s) => $s['hour'] >= 12 && $s['hour'] <= 17)],
                ['key' => 'malam', 'label' => 'Malam', 'items' => $slots->filter(fn ($s) => $s['hour'] >= 18 || $s['hour'] === 0)],
            ];
            $activePeriods = collect($periods)->filter(fn ($p) => $p['items']->contains(fn ($s) => $s['status'] !== 'past'));
        @endphp
        <section @class(['c-court', 'court-card', 'is-open' => $isOpen])
                 data-sport="{{ $court->sport }}"
                 data-court-id="{{ $court->id }}"
                 aria-labelledby="court-{{ $court->id }}">
            <div class="c-court-desktop">
                <div class="c-court-head">
                    <img class="c-court-thumb" src="{{ $court->photoUrl() }}" alt="Foto {{ $court->name }} di Lola Sport" width="64" height="64" loading="lazy">
                    <div class="c-court-info">
                        <div class="c-court-top">
                            <h3 id="court-{{ $court->id }}">{{ $court->name }}</h3>
                            <span class="c-court-price tnum">{{ rupiah($court->hourly_rate) }}/jam</span>
                        </div>
                        <div class="c-court-sub tnum">
                            <span>{{ $court->sportLabel() }}</span>
                            <span class="c-sep" aria-hidden="true">·</span>
                            @if ($available > 0)
                                <span class="c-avail">{{ $available }} jam kosong{{ $firstAvailStart ? ' · mulai '.$firstAvailStart : '' }}</span>
                            @else
                                <span class="c-avail is-zero">Tidak ada jam kosong</span>
                            @endif
                        </div>
                    </div>
                    <button type="button"
                            class="c-court-toggle"
                            data-toggle-court="{{ $court->id }}"
                            aria-expanded="{{ $isOpen ? 'true' : 'false' }}"
                            aria-controls="court-panel-{{ $court->id }}"
                            aria-label="Tampilkan atau sembunyikan jadwal {{ $court->name }}">
                        <x-icon name="chevron-down" class="c-chev" />
                    </button>
                </div>

                <div class="c-court-body" id="court-panel-{{ $court->id }}">
                    @if ($available === 0)
                        <div class="c-court-full">
                            <span>Semua jadwal {{ $court->name }} di tanggal ini sudah penuh.</span>
                            @if ($hasNextDate)
                                <a data-next-date class="c-btn c-btn-outline c-btn-sm" href="{{ route('schedule', ['tanggal' => $nextDate->format('Y-m-d')]) }}">
                                    Lihat besok
                                    <x-icon name="arrow-right" class="c-ico-xs" />
                                </a>
                            @endif
                        </div>
                    @elseif ($activePeriods->count() >= 2)
                        <div class="c-period-tabs" role="group" aria-label="Saring waktu {{ $court->name }}">
                            <button type="button" class="c-period-tab active" data-period-filter="all" aria-pressed="true">Semua</button>
                            @foreach ($activePeriods as $ap)
                                <button type="button" class="c-period-tab" data-period-filter="{{ $ap['key'] }}" aria-pressed="false">{{ $ap['label'] }}</button>
                            @endforeach
                        </div>
                    @endif

                    <div @class(['c-slots-wrap', 'hide-past' => $past > 0])>
                        @foreach ($periods as $period)
                            @if ($period['items']->isNotEmpty())
                                @php $onlyPast = $period['items']->every(fn ($s) => $s['status'] === 'past'); @endphp
                                <div @class(['c-period', 'is-only-past' => $onlyPast]) data-period-group="{{ $period['key'] }}">
                                    <div class="c-period-label">{{ $period['label'] }}</div>
                                    <div class="c-slots tnum">
                                        @foreach ($period['items'] as $slot)
                                            @php
                                                $start = $slot['start'];
                                                $end = $start->addHour();
                                                $nextDay = $slot['nextDay'];
                                                $nextDayShort = $nextDay ? $start->locale('id')->translatedFormat('D, j M') : null;
                                            @endphp
                                            @if ($slot['status'] === 'available')
                                                <a class="c-slot c-slot-open slot-available"
                                                   href="{{ route('reservations.create', ['lapangan' => $court->id, 'tanggal' => $date->format('Y-m-d'), 'jam' => $start->hour, 'durasi' => 1]) }}"
                                                   data-court="{{ $court->id }}"
                                                   data-court-name="{{ $court->name }}"
                                                   data-sport="{{ $court->sport }}"
                                                   data-index="{{ $slot['index'] }}"
                                                   data-hour="{{ $start->hour }}"
                                                   data-start="{{ jam($start) }}"
                                                   data-end="{{ jam($end) }}"
                                                   data-date-label="{{ $nextDayShort ?? $shortDate }}"
                                                   data-price="{{ $court->hourly_rate }}"
                                                   aria-label="Pilih {{ $court->name }} jam {{ jam($start) }}{{ $nextDay ? ', '.tanggal($start) : '' }}">
                                                    <span class="c-slot-dur">60 Menit</span>
                                                    <span class="c-slot-row">
                                                        <span class="c-slot-check" aria-hidden="true"><x-icon name="check" class="c-ico-xs" /></span>
                                                        <span class="c-slot-time"><span class="nowrap">{{ rentang_jam($start, $end) }}</span></span>
                                                    </span>
                                                    @if ($nextDayShort)
                                                        <span class="c-slot-note">{{ $nextDayShort }}</span>
                                                    @endif
                                                </a>
                                            @else
                                                <span @class(['c-slot', 'c-slot-'.$slot['status'], 'slot-'.$slot['status']])>
                                                    <span class="c-slot-time"><span class="nowrap">{{ rentang_jam($start, $end) }}</span></span>
                                                    <span class="c-slot-note">
                                                        @if ($nextDayShort && $slot['status'] !== 'past'){{ $nextDayShort }} · @endif{{ ['booked' => 'Terisi', 'blocked' => 'Ditutup', 'past' => 'Lewat'][$slot['status']] }}
                                                    </span>
                                                </span>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>

                    @if ($past > 0)
                        <button type="button" class="c-past-toggle" aria-expanded="false"
                                data-show="{{ $past }} jam sudah lewat · <strong>Tampilkan</strong>"
                                data-hide="<strong>Sembunyikan jam yang sudah lewat</strong>">
                            {{ $past }} jam sudah lewat · <strong>Tampilkan</strong>
                        </button>
                    @endif
                </div>
            </div>
        </section>
    @empty
        <div class="c-empty">Belum ada lapangan yang aktif.</div>
    @endforelse
@endsection

@section('bottom-bar')
    {{-- Dialog mini-kalender 30 hari (KF-26) dirender di luar .c-top-canvas agar tidak terpotong. --}}
    <div class="c-cal-backdrop" id="c-cal-modal" hidden>
        <div class="c-cal-dialog" role="dialog" aria-modal="true" aria-labelledby="c-cal-title">
            <div class="c-cal-head">
                <div>
                    <h2 id="c-cal-title">{{ $calTitle }}</h2>
                    <span class="c-cal-sub">Pilih tanggal dalam 30 hari ke depan</span>
                </div>
                <button type="button" class="c-cal-close" id="c-cal-close" aria-label="Tutup kalender">
                    <x-icon name="x" class="c-ico-sm" />
                </button>
            </div>
            <div class="c-cal-weekdays" aria-hidden="true">
                <span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span><span>Min</span>
            </div>
            <div class="c-cal-grid tnum">
                @for ($cd = $calGridStart; $cd->lte($calGridEnd); $cd = $cd->addDay())
                    @php
                        $inRange = $cd->gte($firstDate) && $cd->lte($lastDate);
                        $isSelected = $cd->equalTo($date);
                        $isToday = $cd->equalTo($firstDate);
                        $showMonth = $cd->day === 1 || $cd->equalTo($firstDate);
                    @endphp
                    @if ($inRange)
                        <a href="{{ route('schedule', ['tanggal' => $cd->format('Y-m-d')]) }}"
                           @class(['c-cal-day', 'is-active' => $isSelected, 'is-today' => $isToday])
                           @if ($isSelected) aria-current="date" @endif
                           aria-label="{{ tanggal($cd) }}">
                            <span>{{ $cd->format('j') }}</span>
                            @if ($showMonth)
                                <small>{{ $cd->locale('id')->translatedFormat('M') }}</small>
                            @endif
                        </a>
                    @else
                        <span class="c-cal-day is-out" aria-hidden="true">{{ $cd->format('j') }}</span>
                    @endif
                @endfor
            </div>
        </div>
    </div>

    <div class="c-float-bar-wrap" id="select-bar" hidden data-base="{{ route('reservations.create') }}" data-date="{{ $date->format('Y-m-d') }}">
        <div class="c-float-bar">
            <div class="c-float-info tnum" aria-live="polite">
                <strong id="select-bar-court"></strong>
                <span id="select-bar-detail"></span>
            </div>
            <div class="c-float-right">
                <strong class="c-float-total tnum" id="select-bar-total"></strong>
                <button type="button" class="c-float-clear" id="select-bar-clear" aria-label="Batal pilih">
                    <x-icon name="x" class="c-ico-sm" />
                </button>
                <a class="c-float-go" id="select-bar-next" href="#">
                    Lanjut
                    <x-icon name="arrow-right" class="c-ico-sm" />
                </a>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var currentSport = 'semua';
            var chips = document.querySelectorAll('.c-pill[data-sport]');
            var cards = document.querySelectorAll('.c-court[data-sport]');
            var bar = document.getElementById('select-bar');
            var hiddenBanner = document.getElementById('hidden-pick-banner');
            var hiddenText = document.getElementById('hidden-pick-text');
            var feedbackBox = document.getElementById('slot-feedback');
            var feedbackText = document.getElementById('slot-feedback-text');
            var links = Array.prototype.slice.call(document.querySelectorAll('a.slot-available[data-court]'));
            var chosen = { court: null, idx: [] };
            var feedbackTimer = null;
            var rupiah = function (n) { return 'Rp' + n.toLocaleString('id-ID'); };

            function showFeedback(msg) {
                if (!feedbackBox || !feedbackText) return;
                feedbackText.textContent = msg;
                feedbackBox.hidden = false;
                clearTimeout(feedbackTimer);
                feedbackTimer = setTimeout(function () { feedbackBox.hidden = true; }, 4500);
            }

            // Popover mini-kalender 30 hari dengan dukungan tombol Escape dan pemulihan fokus.
            var calBtn = document.getElementById('c-cal-btn');
            var calModal = document.getElementById('c-cal-modal');
            var calClose = document.getElementById('c-cal-close');

            function closeCal(restoreFocus) {
                if (!calModal || calModal.hidden) return;
                calModal.hidden = true;
                if (calBtn) {
                    calBtn.setAttribute('aria-expanded', 'false');
                    if (restoreFocus) calBtn.focus();
                }
            }

            if (calBtn && calModal) {
                calBtn.addEventListener('click', function () {
                    calModal.hidden = false;
                    calBtn.setAttribute('aria-expanded', 'true');
                    var activeDay = calModal.querySelector('.c-cal-day.is-active') || calClose;
                    if (activeDay) activeDay.focus();
                });
                if (calClose) calClose.addEventListener('click', function () { closeCal(true); });
                calModal.addEventListener('click', function (event) {
                    if (event.target === calModal) closeCal(true);
                });
                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape' && !calModal.hidden) closeCal(true);
                });
            }

            document.querySelectorAll('[data-toggle-court]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var card = btn.closest('.c-court');
                    var isOpen = card.classList.toggle('is-open');
                    btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                });
            });

            // Bawa filter ke tanggal lain, tanpa membawa pilihan jam reservasi.
            var dateLinks = document.querySelectorAll('a.c-day, a.c-cal-day, a[data-next-date]');
            function syncDates() {
                var filters = new URLSearchParams();
                if (currentSport !== 'semua') filters.set('olahraga', currentSport);
                cards.forEach(function (card) {
                    var active = card.querySelector('.c-period-tab.active');
                    if (active && active.dataset.periodFilter !== 'all') {
                        filters.set('waktu_' + card.dataset.courtId, active.dataset.periodFilter);
                    }
                });
                dateLinks.forEach(function (link) {
                    var url = new URL(link.href);
                    var date = url.searchParams.get('tanggal');
                    url.search = filters.toString();
                    url.searchParams.set('tanggal', date);
                    link.href = url.href;
                });
            }
            document.querySelectorAll('.c-period-tabs').forEach(function (group) {
                var body = group.closest('.c-court-body');
                var tabs = group.querySelectorAll('.c-period-tab');
                var periods = body.querySelectorAll('[data-period-group]');
                tabs.forEach(function (tab) {
                    tab.addEventListener('click', function () {
                        var target = tab.dataset.periodFilter;
                        tabs.forEach(function (t) {
                            var on = t === tab;
                            t.classList.toggle('active', on);
                            t.setAttribute('aria-pressed', on ? 'true' : 'false');
                        });
                        periods.forEach(function (p) {
                            p.hidden = target !== 'all' && p.dataset.periodGroup !== target;
                        });
                        syncDates();
                    });
                });
            });

            function applySportFilter(sport) {
                currentSport = sport;
                chips.forEach(function (c) {
                    var on = c.dataset.sport === sport;
                    c.classList.toggle('active', on);
                    c.setAttribute('aria-pressed', on ? 'true' : 'false');
                });
                var firstVisible = null;
                var anyVisibleOpen = false;
                cards.forEach(function (card) {
                    var hide = sport !== 'semua' && card.dataset.sport !== sport;
                    card.hidden = hide;
                    if (!hide) {
                        if (!firstVisible) firstVisible = card;
                        if (card.classList.contains('is-open')) anyVisibleOpen = true;
                    }
                });
                if (firstVisible && !anyVisibleOpen) {
                    firstVisible.classList.add('is-open');
                    var trg = firstVisible.querySelector('[data-toggle-court]');
                    if (trg) trg.setAttribute('aria-expanded', 'true');
                }
                updateHiddenBanner();
                syncDates();
            }

            chips.forEach(function (chip) {
                chip.addEventListener('click', function () { applySportFilter(chip.dataset.sport); });
            });

            // Aturan bisnis: satu pesanan hanya untuk jam berurutan di satu lapangan.
            links.forEach(function (link) {
                link.setAttribute('role', 'button');
                link.setAttribute('aria-pressed', 'false');
                link.addEventListener('click', function (event) {
                    event.preventDefault();
                    choose(link.dataset.court, Number(link.dataset.index), true);
                });
                link.addEventListener('keydown', function (event) {
                    if (event.key !== ' ') return;
                    event.preventDefault();
                    choose(link.dataset.court, Number(link.dataset.index), true);
                });
            });

            function choose(court, i, announce) {
                var min = chosen.idx.length ? Math.min.apply(null, chosen.idx) : i;
                var max = chosen.idx.length ? Math.max.apply(null, chosen.idx) : i;
                var target = links.find(function (l) { return l.dataset.court === court && Number(l.dataset.index) === i; });
                if (chosen.court !== court || chosen.idx.length === 0) {
                    if (announce && chosen.court && chosen.court !== court && target) {
                        showFeedback('Pilihan dipindah ke ' + target.dataset.courtName + '. Satu pesanan untuk satu lapangan.');
                    }
                    chosen = { court: court, idx: [i] };
                } else if (chosen.idx.indexOf(i) !== -1) {
                    chosen.idx = (i === min || i === max) ? chosen.idx.filter(function (x) { return x !== i; }) : [i];
                    if (chosen.idx.length === 0) chosen.court = null;
                } else if (i === max + 1 || i === min - 1) {
                    chosen.idx.push(i);
                } else {
                    chosen.idx = [i];
                    if (announce && target) {
                        showFeedback('Pilihan dipindah ke jam ' + target.dataset.start + ' karena durasi harus berurutan.');
                    }
                }
                render();
            }

            function getPicked() {
                return links.filter(function (l) {
                    return l.dataset.court === chosen.court && chosen.idx.indexOf(Number(l.dataset.index)) !== -1;
                }).sort(function (a, b) { return Number(a.dataset.index) - Number(b.dataset.index); });
            }

            function updateHiddenBanner() {
                if (!hiddenBanner) return;
                var picked = getPicked();
                if (!picked.length) { hiddenBanner.hidden = true; return; }
                var first = picked[0], last = picked[picked.length - 1];
                var isHidden = currentSport !== 'semua' && first.dataset.sport !== currentSport;
                hiddenBanner.hidden = !isHidden;
                if (isHidden) {
                    hiddenText.textContent = 'Pilihan aktif: ' + first.dataset.courtName + ', ' + first.dataset.dateLabel + ', ' + first.dataset.start + ' - ' + last.dataset.end;
                }
            }

            function render() {
                var picked = getPicked();
                links.forEach(function (l) {
                    var on = picked.indexOf(l) !== -1;
                    l.classList.toggle('selected', on);
                    l.setAttribute('aria-pressed', on ? 'true' : 'false');
                });
                bar.hidden = picked.length === 0;
                document.body.classList.toggle('has-select-bar', picked.length > 0);
                updateHiddenBanner();
                if (picked.length === 0) return;

                var first = picked[0], last = picked[picked.length - 1];
                document.getElementById('select-bar-court').textContent = first.dataset.courtName + ' · ' + first.dataset.dateLabel;
                document.getElementById('select-bar-detail').textContent = picked.length + ' jam · ' + first.dataset.start + ' - ' + last.dataset.end + ' WIB';
                document.getElementById('select-bar-total').textContent = rupiah(Number(first.dataset.price) * picked.length);
                document.getElementById('select-bar-next').href = bar.dataset.base + '?' + new URLSearchParams({
                    lapangan: first.dataset.court, tanggal: bar.dataset.date, jam: first.dataset.hour, durasi: picked.length
                }).toString();
            }

            document.getElementById('select-bar-clear').addEventListener('click', function () {
                chosen = { court: null, idx: [] };
                render();
            });
            document.getElementById('btn-show-pick').addEventListener('click', function () {
                applySportFilter('semua');
                if (chosen.court) {
                    var card = document.querySelector('.c-court[data-court-id="' + chosen.court + '"]');
                    if (card) {
                        card.classList.add('is-open');
                        var trg = card.querySelector('[data-toggle-court]');
                        if (trg) trg.setAttribute('aria-expanded', 'true');
                        card.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'nearest' });
                    }
                }
            });
            document.getElementById('btn-clear-pick').addEventListener('click', function () {
                chosen = { court: null, idx: [] };
                render();
            });

            // Pulihkan pilihan jam saat pelanggan kembali dari /pesan lewat tautan Ubah jam.
            var params = new URLSearchParams(location.search);
            if (Array.from(chips).some(function (chip) { return chip.dataset.sport === params.get('olahraga'); })) {
                applySportFilter(params.get('olahraga'));
            }
            cards.forEach(function (card) {
                var time = params.get('waktu_' + card.dataset.courtId);
                if (!time) return;
                var tab = Array.from(card.querySelectorAll('.c-period-tab')).find(function (t) {
                    return t.dataset.periodFilter === time;
                });
                if (tab) tab.click();
            });
            var firstParam = links.filter(function (l) {
                return l.dataset.court === params.get('lapangan') && l.dataset.hour === params.get('jam');
            })[0];
            if (firstParam) {
                var count = Math.max(1, Number(params.get('durasi')) || 1);
                for (var k = 0; k < count; k++) choose(firstParam.dataset.court, Number(firstParam.dataset.index) + k, false);
            }

            document.querySelectorAll('.c-past-toggle').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var wrap = btn.previousElementSibling;
                    var hidden = wrap.classList.toggle('hide-past');
                    btn.setAttribute('aria-expanded', hidden ? 'false' : 'true');
                    btn.innerHTML = hidden ? btn.dataset.show : btn.dataset.hide;
                });
            });

            var strip = document.querySelector('.c-date-strip');
            if (strip) {
                var active = strip.querySelector('a.active');
                if (active) strip.scrollLeft = Math.max(0, active.offsetLeft - strip.offsetLeft - 12);
                document.querySelectorAll('.c-date-arrow').forEach(function (arrow) {
                    arrow.addEventListener('click', function () {
                        var calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                        strip.scrollBy({ left: Number(arrow.dataset.scroll) * strip.clientWidth * 0.75, behavior: calm ? 'auto' : 'smooth' });
                    });
                });
            }
        })();
    </script>
@endsection

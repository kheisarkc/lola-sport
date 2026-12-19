@extends('layouts.app', ['title' => 'Pesanan baru'])

{{-- UC-07: pesanan pelanggan datang langsung atau telepon; tersimpan bersama uang diterima. --}}
@php
    $court = $row['court'] ?? null;
    $slots = collect($row['slots'] ?? []);
    $dateParam = $date->format('Y-m-d');
@endphp

@section('hero')
    <section class="s-hero">
        <div class="s-container">
            <div class="s-hero-title">
                <h1>Pesanan baru</h1>
                <p>Catat pesanan dari WhatsApp atau di lokasi setelah menerima pembayaran.</p>
            </div>

            @include('staff.partials.date-picker', ['route' => 'staff.bookings.create', 'params' => ['lapangan' => $court?->id], 'allowPast' => false])

            @if ($court !== null)
                <nav class="court-tabs s-hero-courts" aria-label="Pilih lapangan">
                    @foreach ($courts as $c)
                        <a href="{{ route('staff.bookings.create', ['tanggal' => $dateParam, 'lapangan' => $c->id]) }}"
                           @class(['active' => $c->id === $court->id])
                           @if ($c->id === $court->id) aria-current="page" @endif>{{ $c->name }}</a>
                    @endforeach
                </nav>
            @endif
        </div>
    </section>
@endsection

@section('content')
    @if ($court === null)
        <div class="card empty-state">Belum ada lapangan yang aktif.</div>
    @else
        <form method="POST" action="{{ route('staff.bookings.store') }}" id="walk-in" class="card s-walkin-form" novalidate>
            @csrf
            <input type="hidden" name="court_id" value="{{ $court->id }}">
            <input type="hidden" name="date" value="{{ $dateParam }}">
            <input type="hidden" name="hour" id="hour" value="{{ $initialHour ?? old('hour') }}">
            <input type="hidden" name="duration" id="duration" value="{{ old('duration', 1) }}">

            <fieldset class="field s-step-sec">
                <legend>1. Pilih jam main <span class="hint">{{ rupiah($court->hourly_rate) }}/jam. Bisa pilih beberapa jam berurutan.</span></legend>
                <div class="staff-slots tnum">
                    @foreach ($slots as $slot)
                        @if ($slot['status'] === 'available')
                            <button type="button" class="staff-slot" data-index="{{ $loop->index }}" data-hour="{{ $slot['start']->hour }}"
                                    data-start="{{ jam($slot['start']) }}" data-end="{{ jam($slot['start']->addHour()) }}" aria-pressed="false">
                                <span class="s-slot-t"><span class="nowrap">{{ rentang_jam($slot['start'], $slot['start']->addHour()) }}</span></span>
                                <small>Kosong</small>
                            </button>
                        @elseif ($slot['status'] !== 'past')
                            <span class="staff-slot is-taken" title="{{ $slot['status'] === 'blocked' ? 'Ditutup' : 'Terisi' }}">
                                <span class="s-slot-t"><span class="nowrap">{{ rentang_jam($slot['start'], $slot['start']->addHour()) }}</span></span>
                                <small>{{ $slot['status'] === 'blocked' ? 'Ditutup' : 'Terisi' }}</small>
                            </span>
                        @endif
                    @endforeach
                </div>
                @if ($slots->where('status', 'available')->isEmpty())
                    <p class="muted">Tidak ada jam kosong di lapangan ini pada tanggal ini.</p>
                @endif
                <p class="picked tnum" id="picked" aria-live="polite">Belum ada jam dipilih.</p>
            </fieldset>

            <div class="s-step-sec">
                <div class="field" data-field="customer_name">
                    <label for="customer_name">2. Nama pemesan</label>
                    <input id="customer_name" name="customer_name" value="{{ old('customer_name') }}" placeholder="Nama lengkap pemesan" required maxlength="80" autocomplete="off">
                    <span class="s-field-err" id="err-customer_name" role="alert" hidden></span>
                </div>
                <div class="field" data-field="customer_phone">
                    <label for="customer_phone">Nomor WhatsApp</label>
                    <input id="customer_phone" name="customer_phone" value="{{ old('customer_phone') }}" inputmode="tel" placeholder="08xxxxxxxxxx" required>
                    <span class="s-field-err" id="err-customer_phone" role="alert" hidden></span>
                </div>
            </div>

            <fieldset class="field s-step-sec" data-field="pembayaran">
                <legend>3. Pembayaran yang diterima</legend>
                <div class="money-choice tnum">
                    <label>
                        <input type="radio" name="pembayaran" value="dp" @checked(old('pembayaran') === 'dp') required>
                        <span>DP <strong data-money="dp">-</strong></span>
                    </label>
                    <label>
                        <input type="radio" name="pembayaran" value="lunas" @checked(old('pembayaran') === 'lunas')>
                        <span>Lunas <strong data-money="lunas">-</strong></span>
                    </label>
                </div>
                <span class="s-field-err" id="err-pembayaran" role="alert" hidden></span>
            </fieldset>

            <fieldset class="field s-step-sec" data-field="cara">
                <legend>4. Cara pembayaran</legend>
                <div class="money-choice">
                    <label>
                        <input type="radio" name="cara" value="tunai" @checked(old('cara') === 'tunai') required>
                        <span>Tunai <small>Uang diterima langsung</small></span>
                    </label>
                    <label>
                        <input type="radio" name="cara" value="qris" @checked(old('cara') === 'qris')>
                        <span>QRIS <small>Periksa riwayat QRIS</small></span>
                    </label>
                </div>
                <span class="s-field-err" id="err-cara" role="alert" hidden></span>
            </fieldset>

            <div class="walkin-review" hidden id="order-review">
                <strong>{{ $court->name }}</strong>
                <span id="order-time"></span>
            </div>
            <button class="btn btn-lg btn-block btn-success" type="submit" id="save" data-loading-text="Menyimpan pesanan...">Simpan pesanan</button>
        </form>

        <script>
            (function () {
                var rate = {{ $court->hourly_rate }}, dpPercent = {{ \App\Models\Setting::current()->dp_percent }};
                var form = document.getElementById('walk-in');
                var buttons = Array.prototype.slice.call(document.querySelectorAll('.staff-slot[data-index]'));
                var picked = [];
                var pickedEl = document.getElementById('picked');
                var rupiah = function (n) { return 'Rp' + n.toLocaleString('id-ID'); };

                function setErr(field, msg) {
                    var wrap = form.querySelector('[data-field="' + field + '"]');
                    var err = document.getElementById('err-' + field);
                    if (!wrap || !err) return;
                    wrap.classList.toggle('has-error', Boolean(msg));
                    err.hidden = !msg;
                    err.textContent = msg || '';
                }

                buttons.forEach(function (b) {
                    b.addEventListener('click', function () { choose(Number(b.dataset.index)); });
                });

                function choose(i) {
                    var min = Math.min.apply(null, picked), max = Math.max.apply(null, picked);
                    if (picked.length === 0) picked = [i];
                    else if (picked.indexOf(i) !== -1) picked = (i === min || i === max) ? picked.filter(function (x) { return x !== i; }) : [i];
                    else if (i === max + 1 || i === min - 1) picked.push(i);
                    else picked = [i];
                    render();
                }

                function render() {
                    var on = buttons.filter(function (b) { return picked.indexOf(Number(b.dataset.index)) !== -1; })
                        .sort(function (a, b) { return a.dataset.index - b.dataset.index; });
                    buttons.forEach(function (b) {
                        var sel = on.indexOf(b) !== -1;
                        b.classList.toggle('selected', sel);
                        b.setAttribute('aria-pressed', sel ? 'true' : 'false');
                        var sm = b.querySelector('small');
                        if (sm) sm.textContent = sel ? 'Dipilih' : 'Kosong';
                    });
                    var total = rate * on.length;
                    document.querySelector('[data-money="dp"]').textContent = on.length ? rupiah(Math.ceil(total * dpPercent / 100)) : '-';
                    document.querySelector('[data-money="lunas"]').textContent = on.length ? rupiah(total) : '-';
                    document.getElementById('hour').value = on.length ? on[0].dataset.hour : '';
                    document.getElementById('duration').value = on.length || 1;
                    var review = document.getElementById('order-review');
                    review.hidden = !on.length;
                    if (on.length) {
                        var dateLabel = on[0].dataset.hour === '0'
                            ? @js(tanggal($date->addDay())) : @js(tanggal($date));
                        document.getElementById('order-time').textContent = dateLabel + ' · ' +
                            on[0].dataset.start + ' - ' + on[on.length - 1].dataset.end + ' WIB · ' + rupiah(total);
                    }
                    pickedEl.classList.remove('is-error');
                    pickedEl.classList.toggle('has-pick', on.length > 0);
                    pickedEl.textContent = on.length
                        ? 'Terpilih: ' + on.length + ' jam (' + on[0].dataset.start + ' - ' + on[on.length - 1].dataset.end + ' WIB) · Total ' + rupiah(total)
                        : 'Belum ada jam dipilih.';
                }

                function normPhone(raw) {
                    var d = raw.replace(/\D/g, '');
                    if (d.indexOf('62') === 0) d = '0' + d.slice(2);
                    return d;
                }

                var nameIn = document.getElementById('customer_name');
                var phoneIn = document.getElementById('customer_phone');
                // Hanya untuk satu perpindahan tanggal/lapangan di tab dan akun yang sama.
                // Data penyewa tidak masuk URL. Jam dan pembayaran harus dipilih kembali.
                var draftKey = 'walkin-switch-' + @js(auth()->id());
                try {
                    var draft = JSON.parse(sessionStorage.getItem(draftKey));
                    sessionStorage.removeItem(draftKey);
                    if (draft && draft.to === location.href && draft.until > Date.now()) {
                        nameIn.value = draft.name;
                        phoneIn.value = draft.phone;
                    }
                } catch (err) { /* Penyimpanan tab tidak tersedia. */ }
                function carryContact(url) {
                    if (!nameIn.value && !phoneIn.value) return;
                    try {
                        sessionStorage.setItem(draftKey, JSON.stringify({
                            to: url, name: nameIn.value, phone: phoneIn.value, until: Date.now() + 30000
                        }));
                    } catch (err) { /* Navigasi biasa masih berfungsi. */ }
                }
                document.querySelectorAll('.date-chips a, .court-tabs a').forEach(function (link) {
                    link.addEventListener('click', function (event) {
                        if (!event.defaultPrevented && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey) {
                            carryContact(link.href);
                        }
                    });
                });
                document.getElementById('tanggal-kalender').addEventListener('change', function (event) {
                    var calendar = event.target.form;
                    if (event.target.value) carryContact(calendar.action + '?' + new URLSearchParams(new FormData(calendar)));
                }, true);
                nameIn.addEventListener('input', function () { if (nameIn.value.trim()) setErr('customer_name', ''); });
                phoneIn.addEventListener('input', function () { if (phoneIn.value.trim()) setErr('customer_phone', ''); });
                form.querySelectorAll('input[name="pembayaran"]').forEach(function (r) {
                    r.addEventListener('change', function () { setErr('pembayaran', ''); });
                });
                form.querySelectorAll('input[name="cara"]').forEach(function (r) {
                    r.addEventListener('change', function () { setErr('cara', ''); });
                });

                form.addEventListener('submit', function (e) {
                    var firstBad = null;
                    if (!document.getElementById('hour').value) {
                        pickedEl.textContent = 'Pilih minimal 1 jam main terlebih dahulu.';
                        pickedEl.classList.add('is-error');
                        firstBad = firstBad || buttons[0] || pickedEl;
                    }
                    if (!nameIn.value.trim()) {
                        setErr('customer_name', 'Nama pemesan wajib diisi.');
                        firstBad = firstBad || nameIn;
                    } else if (nameIn.value.trim().length < 2) {
                        setErr('customer_name', 'Nama minimal 2 karakter.');
                        firstBad = firstBad || nameIn;
                    } else { setErr('customer_name', ''); }
                    var norm = normPhone(phoneIn.value);
                    if (!phoneIn.value.trim()) {
                        setErr('customer_phone', 'Nomor WhatsApp wajib diisi.');
                        firstBad = firstBad || phoneIn;
                    } else if (!/^08\d{8,11}$/.test(norm)) {
                        setErr('customer_phone', 'Nomor WhatsApp harus diawali 08 dan berisi 10 sampai 13 angka.');
                        firstBad = firstBad || phoneIn;
                    } else { setErr('customer_phone', ''); }
                    if (!form.querySelector('input[name="pembayaran"]:checked')) {
                        setErr('pembayaran', 'Pilih DP atau Lunas terlebih dahulu.');
                        firstBad = firstBad || form.querySelector('input[name="pembayaran"]');
                    } else { setErr('pembayaran', ''); }
                    if (!form.querySelector('input[name="cara"]:checked')) {
                        setErr('cara', 'Pilih cara bayar Tunai atau QRIS.');
                        firstBad = firstBad || form.querySelector('input[name="cara"]');
                    } else { setErr('cara', ''); }

                    if (firstBad) {
                        e.preventDefault();
                        if (typeof firstBad.focus === 'function') firstBad.focus();
                    }
                });

                // Pulihkan pilihan jam sebelumnya bila validasi server gagal.
                var oldHour = document.getElementById('hour').value, oldDuration = Number(document.getElementById('duration').value) || 1;
                var start = buttons.filter(function (b) { return b.dataset.hour === oldHour; })[0];
                if (start) for (var k = 0; k < oldDuration; k++) choose(Number(start.dataset.index) + k);
            })();
        </script>
    @endif
@endsection

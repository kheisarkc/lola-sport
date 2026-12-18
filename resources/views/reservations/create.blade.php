@extends('layouts.app', ['title' => 'Pesan lapangan'])

{{-- UC-02 langkah 2: data pemesan (KF-03) dan pilihan DP atau lunas. --}}
@php
    $end = $start->addHours($duration);
    $plan = old('pembayaran', 'dp');
    $changeUrl = route('schedule', [
        'tanggal' => $date->format('Y-m-d'), 'lapangan' => $court->id, 'jam' => $start->hour, 'durasi' => $duration,
    ]).'#pilih-lapangan';
    $initialDue = $plan === 'lunas' ? $total : $minimumDp;
@endphp

@section('hero')
    <div class="c-sub-hero">
        <a class="c-sub-back" href="{{ $changeUrl }}">
            <x-icon name="arrow-left" class="c-ico-sm" />
            Kembali ke jadwal
        </a>
        <h1>Data dan pembayaran</h1>
    </div>
@endsection

@section('content')
    <x-booking-steps :current="2" />

    <div class="c-two-col-pesan">
        <aside class="c-order-col">
            <section class="c-order-strip" aria-labelledby="ringkasan">
                <img class="c-order-thumb" src="{{ $court->photoUrl() }}" alt="Foto {{ $court->name }} di Lola Sport" width="60" height="60">
                <div class="c-order-info tnum">
                    <div class="c-order-top">
                        <h2 id="ringkasan">{{ $court->name }}</h2>
                        <a class="c-order-change" href="{{ $changeUrl }}">Ubah jam</a>
                    </div>
                    <p>{{ tanggal($start) }} · <span class="nowrap">{{ rentang_jam($start, $end) }} WIB</span></p>
                    <p class="c-order-rate">{{ $duration }} jam × {{ rupiah($court->hourly_rate) }}/jam</p>
                </div>
            </section>
        </aside>

        <section class="c-panel" aria-labelledby="data-pemesan">
            <form method="POST" action="{{ route('reservations.store') }}" id="pesan-form" novalidate>
                @csrf
                <input type="hidden" name="court_id" value="{{ $court->id }}">
                <input type="hidden" name="date" value="{{ $date->format('Y-m-d') }}">
                <input type="hidden" name="hour" value="{{ $start->hour }}">
                <input type="hidden" name="duration" value="{{ $duration }}">

                <div class="c-panel-sec">
                    <h2 class="c-panel-title" id="data-pemesan">Data pemesan</h2>
                    <div @class(['c-field', 'has-error' => $errors->has('customer_name')]) data-field="customer_name">
                        <label for="customer_name">Nama pemesan</label>
                        <input id="customer_name" name="customer_name" type="text" value="{{ old('customer_name') }}" autocomplete="name" placeholder="Nama lengkap pemesan" required maxlength="80" aria-describedby="err-customer_name">
                        <span class="c-field-err" id="err-customer_name" role="alert" @if (! $errors->has('customer_name')) hidden @endif>
                            <x-icon name="alert-circle" class="c-ico-xs" />
                            <span>{{ $errors->first('customer_name') }}</span>
                        </span>
                    </div>
                    <div @class(['c-field', 'has-error' => $errors->has('customer_phone')]) data-field="customer_phone">
                        <label for="customer_phone">Nomor WhatsApp</label>
                        <input id="customer_phone" name="customer_phone" type="tel" value="{{ old('customer_phone') }}" inputmode="tel" autocomplete="tel" placeholder="08xxxxxxxxxx" required aria-describedby="hint-phone err-customer_phone">
                        <span class="c-hint" id="hint-phone">Untuk cek status pesanan nanti.</span>
                        <span class="c-field-err" id="err-customer_phone" role="alert" @if (! $errors->has('customer_phone')) hidden @endif>
                            <x-icon name="alert-circle" class="c-ico-xs" />
                            <span>{{ $errors->first('customer_phone') }}</span>
                        </span>
                    </div>
                </div>

                <div class="c-panel-sec">
                    <fieldset class="c-pay-choice">
                        <legend>Mau bayar berapa sekarang?</legend>
                        <label class="c-pay-opt tnum">
                            <input type="radio" name="pembayaran" value="dp" data-due="{{ $minimumDp }}" data-rem="{{ $total - $minimumDp }}" @checked($plan !== 'lunas')>
                            <span class="c-pay-opt-body">
                                <strong>Bayar DP {{ $setting->dp_percent }}%</strong>
                                <small>Sisa {{ rupiah($total - $minimumDp) }} dibayar sebelum main (QRIS atau tunai).</small>
                            </span>
                            <span class="c-pay-opt-amt">{{ rupiah($minimumDp) }}</span>
                        </label>
                        <label class="c-pay-opt tnum">
                            <input type="radio" name="pembayaran" value="lunas" data-due="{{ $total }}" data-rem="0" @checked($plan === 'lunas')>
                            <span class="c-pay-opt-body">
                                <strong>Bayar lunas</strong>
                                <small>Langsung lunas, tanpa sisa tagihan di tempat.</small>
                            </span>
                            <span class="c-pay-opt-amt">{{ rupiah($total) }}</span>
                        </label>
                    </fieldset>
                </div>

                <div class="c-panel-sec c-panel-foot">
                    <div class="c-total-rows tnum">
                        <div class="c-total-row"><span>Total sewa</span><span>{{ rupiah($total) }}</span></div>
                        <div class="c-total-row"><span>Sisa pembayaran</span><span id="pesan-rem-text">{{ rupiah($total - $initialDue) }}</span></div>
                        <div class="c-total-row is-due"><span>Bayar sekarang</span><strong id="pesan-due-text">{{ rupiah($initialDue) }}</strong></div>
                    </div>
                    <button class="c-btn c-btn-block" type="submit" data-loading-text="Menyimpan pesanan...">Pesan dan bayar</button>
                    <p class="c-foot-note">
                        Slot ditahan {{ $setting->hold_minutes }} menit sampai bukti bayar dikirim.
                    </p>
                </div>
            </form>
        </section>
    </div>

    <script>
        (function () {
            var rup = function (n) { return 'Rp' + Number(n).toLocaleString('id-ID'); };
            var dueEl = document.getElementById('pesan-due-text');
            var remEl = document.getElementById('pesan-rem-text');
            document.querySelectorAll('input[name="pembayaran"]').forEach(function (radio) {
                radio.addEventListener('change', function () {
                    if (!radio.checked) return;
                    dueEl.textContent = rup(radio.dataset.due);
                    remEl.textContent = rup(radio.dataset.rem);
                });
            });

            // Validasi inline Bahasa Indonesia selaras aturan backend ReservationRequest.
            var form = document.getElementById('pesan-form');
            var nameIn = document.getElementById('customer_name');
            var phoneIn = document.getElementById('customer_phone');

            function setErr(fieldName, msg) {
                var wrap = form.querySelector('[data-field="' + fieldName + '"]');
                var err = document.getElementById('err-' + fieldName);
                var inp = wrap ? wrap.querySelector('input') : null;
                if (!wrap || !err) return;
                wrap.classList.toggle('has-error', Boolean(msg));
                err.hidden = !msg;
                err.querySelector('span').textContent = msg || '';
                if (inp) inp.setAttribute('aria-invalid', msg ? 'true' : 'false');
            }

            function normalizePhone(raw) {
                var digits = raw.replace(/\D/g, '');
                if (digits.indexOf('62') === 0) digits = '0' + digits.slice(2);
                return digits;
            }

            nameIn.addEventListener('input', function () { if (nameIn.value.trim()) setErr('customer_name', ''); });
            phoneIn.addEventListener('input', function () { if (phoneIn.value.trim()) setErr('customer_phone', ''); });

            form.addEventListener('submit', function (event) {
                var firstBad = null;
                if (!nameIn.value.trim()) {
                    setErr('customer_name', 'Nama pemesan wajib diisi.');
                    firstBad = firstBad || nameIn;
                } else {
                    setErr('customer_name', '');
                }
                var norm = normalizePhone(phoneIn.value);
                if (!phoneIn.value.trim()) {
                    setErr('customer_phone', 'Nomor WhatsApp wajib diisi.');
                    firstBad = firstBad || phoneIn;
                } else if (!/^08\d{8,11}$/.test(norm)) {
                    setErr('customer_phone', 'Nomor WhatsApp harus diawali 08 dan berisi 10 sampai 13 angka.');
                    firstBad = firstBad || phoneIn;
                } else {
                    setErr('customer_phone', '');
                }
                if (firstBad) {
                    event.preventDefault();
                    firstBad.focus();
                }
            });
        })();
    </script>
@endsection

@extends('layouts.app', ['title' => 'Cek pesanan'])

{{-- UC-04: cek status memakai kode booking + nomor WhatsApp (KF-05), plus jalan keluar saat lupa kode. --}}
@php
    $forgotWhatsApp = 'https://wa.me/'.config('lola.whatsapp').'?text='.rawurlencode(
        "Halo Lola Sport, saya lupa kode booking.
Atas nama: 
Main tanggal: 
Lapangan: "
    );
@endphp
@section('hero')
    <div class="c-sub-hero c-sub-hero-narrow">
        <h1>Cek pesanan</h1>
        <p>Gunakan kode booking dan nomor WhatsApp pemesanan.</p>
    </div>
@endsection

@section('content')
    <div class="c-narrow">
        <x-my-bookings :bookings="$myBookings" title="Pesanan di perangkat ini"
                       note="Tersimpan di browser ini, jadi bisa langsung dibuka tanpa kode." />

        <section class="c-panel">
            <div class="c-panel-sec">
                @if ($errors->any())
                    <div class="c-alert c-alert-danger" role="alert">
                        <x-icon name="alert-circle" />
                        <div>{{ $errors->first() }}</div>
                    </div>
                @endif

                <form method="POST" action="{{ route('reservations.lookup') }}" id="cek-form" novalidate>
                    @csrf
                    <div @class(['c-field', 'has-error' => $errors->has('code')]) data-field="code">
                        <label for="code">Kode booking</label>
                        <input id="code" name="code" type="text" value="{{ old('code', $prefillCode) }}" placeholder="LS-XXXXXX" autocapitalize="characters" autocomplete="off" required aria-describedby="err-code">
                        <span class="c-field-err" id="err-code" role="alert" hidden>
                            <x-icon name="alert-circle" class="c-ico-xs" />
                            <span></span>
                        </span>
                    </div>
                    <div @class(['c-field', 'has-error' => $errors->has('code') || $errors->has('customer_phone')]) data-field="customer_phone">
                        <label for="customer_phone">Nomor WhatsApp</label>
                        <input id="customer_phone" name="customer_phone" type="tel" value="{{ old('customer_phone') }}" inputmode="tel" autocomplete="tel" placeholder="08xxxxxxxxxx" required aria-describedby="err-customer_phone">
                        <span class="c-field-err" id="err-customer_phone" role="alert" hidden>
                            <x-icon name="alert-circle" class="c-ico-xs" />
                            <span></span>
                        </span>
                    </div>
                    <button class="c-btn c-btn-block" type="submit" style="margin-top:4px" data-loading-text="Mencari pesanan...">Lihat reservasi</button>
                </form>
            </div>
        </section>

        <details class="c-panel c-forgot" id="lupa-kode" @if ($errors->has('code')) open @endif>
            <summary>
                <x-icon name="info" class="c-ico-sm" />
                <span>Lupa kode booking?</span>
                <x-icon name="chevron-down" class="c-ico-sm c-forgot-chev" />
            </summary>
            <div class="c-forgot-body">
                <ol class="c-forgot-steps">
                    <li>
                        <strong>Cari di WhatsApp kamu.</strong>
                        Kalau sudah menekan "Simpan kode ke WhatsApp", cari chat berisi <em>Kode booking Lola Sport</em>.
                    </li>
                    <li>
                        <strong>Chat penjaga dari nomor yang dipakai saat memesan.</strong>
                        Sebutkan nama, tanggal main, dan lapangan. Penjaga mengirim kodenya ke nomor itu.
                    </li>
                </ol>
                <a class="c-btn c-btn-wa c-btn-block" href="{{ $forgotWhatsApp }}" target="_blank" rel="noopener">
                    <x-icon name="whatsapp" />
                    Chat penjaga lewat WhatsApp
                </a>
                <p class="c-forgot-note">Demi keamanan, kode hanya dikirim ke nomor WhatsApp yang tercatat di pesanan.</p>
            </div>
        </details>

        <p class="c-lookup-foot">
            Belum punya pesanan? <a href="{{ route('schedule') }}">Lihat jadwal lapangan</a>
        </p>
    </div>

    <script>
        (function () {
            var form = document.getElementById('cek-form');
            var codeIn = document.getElementById('code');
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

            if (codeIn) {
                codeIn.addEventListener('input', function () {
                    var pos = codeIn.selectionStart;
                    codeIn.value = codeIn.value.toUpperCase();
                    if (pos !== null) codeIn.setSelectionRange(pos, pos);
                    if (codeIn.value.trim()) setErr('code', '');
                });
            }
            if (phoneIn) {
                phoneIn.addEventListener('input', function () {
                    if (phoneIn.value.trim()) setErr('customer_phone', '');
                });
            }

            form.addEventListener('submit', function (event) {
                var firstBad = null;
                if (!codeIn.value.trim()) {
                    setErr('code', 'Kode booking wajib diisi.');
                    firstBad = firstBad || codeIn;
                } else {
                    setErr('code', '');
                }
                if (!phoneIn.value.trim()) {
                    setErr('customer_phone', 'Nomor WhatsApp wajib diisi.');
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

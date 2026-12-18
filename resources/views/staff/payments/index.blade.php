@extends('layouts.app', ['title' => 'Cek bayar'])

{{-- UC-08: semua bukti menunggu, paling lama di atas. Pastikan uang benar-benar masuk di riwayat QRIS. --}}
@section('hero')
    <section class="s-hero s-hero-sub">
        <div class="s-container">
            <div class="s-hero-title">
                <h1>Cek bayar @if ($pending->isNotEmpty())<span class="s-hero-count tnum">{{ $pending->count() }}</span>@endif</h1>
                @if ($pending->isNotEmpty())
                    <p>Urutan paling atas adalah bukti yang paling lama menunggu.</p>
                @else
                    <p>Semua bukti transfer QRIS pelanggan yang menunggu verifikasi.</p>
                @endif
            </div>
        </div>
    </section>
@endsection

@section('content')
    @if ($pending->isEmpty())
        <div class="card empty-state">
            <span class="s-empty-ico"><x-icon name="check-circle" /></span>
            <p><strong>Semua bukti sudah dicek.</strong></p>
            <p class="muted">Bukti baru dari pelanggan akan muncul di sini.</p>
            <a class="btn btn-outline" href="{{ route('staff.schedule') }}">Ke Hari ini</a>
        </div>
    @else
        <div class="alert alert-info s-guide-box">
            <x-icon name="info" class="s-ico-sm" />
            <div>
                Buka aplikasi QRIS Lola Sport dulu. Tekan <strong>Uang sudah masuk</strong> hanya kalau nominalnya
                ada di riwayat QRIS sekitar jam bukti dikirim. Foto bukti bisa diedit.
            </div>
        </div>

        <div class="s-proof-list">
            @foreach ($pending as $payment)
                @php $booking = $payment->booking; @endphp
                <section class="card proof-item" id="bukti-{{ $payment->id }}" aria-labelledby="bukti-judul-{{ $payment->id }}">
                    <div class="proof-item-top">
                        @if (str_ends_with(strtolower((string) $payment->proof_path), '.pdf'))
                            <a class="proof-thumb proof-thumb-pdf" href="{{ route('staff.payments.proof', $payment) }}" target="_blank" rel="noopener">
                                <x-icon name="file-check" />
                                <span>Buka PDF</span>
                            </a>
                        @else
                            <a class="proof-thumb" href="{{ route('staff.payments.proof', $payment) }}" target="_blank" rel="noopener" title="Ketuk untuk memperbesar">
                                <img src="{{ route('staff.payments.proof', $payment) }}" alt="Bukti bayar {{ $booking->code }}" width="104" height="128" loading="lazy">
                                <span class="s-zoom-tag">Perbesar</span>
                            </a>
                        @endif
                        <div class="proof-item-info tnum">
                            <span class="s-proof-kicker">Nominal bukti</span>
                            <h2 id="bukti-judul-{{ $payment->id }}">{{ rupiah($payment->amount) }}</h2>
                            <p class="s-proof-who"><strong>{{ $booking->customer_name }}</strong> · dikirim {{ jam($payment->created_at) }}@unless ($payment->created_at->isToday()), {{ tanggal($payment->created_at) }}@endunless</p>
                            <p class="small">
                                {{ $booking->court->name }}, {{ tanggal($booking->starts_at) }} <span class="nowrap">{{ rentang_jam($booking->starts_at, $booking->ends_at) }} WIB</span>
                            </p>
                            <p class="small">
                                Kode: <a class="s-code-link" href="{{ route('staff.bookings.show', $booking) }}">{{ $booking->code }}</a>
                            </p>
                        </div>
                    </div>

                    <div class="s-proof-actions">
                        <form method="POST" action="{{ route('staff.payments.approve', $payment) }}">
                            @csrf
                            <button class="btn btn-lg btn-block btn-success" type="submit" data-loading-text="Menyimpan...">
                                <x-icon name="check" class="s-btn-ico" />
                                Uang sudah masuk
                            </button>
                        </form>
                        <details class="reject">
                            <summary class="btn btn-block btn-danger">Tidak ada di riwayat QRIS</summary>
                            <form method="POST" action="{{ route('staff.payments.reject', $payment) }}" class="s-reject-form" novalidate>
                                @csrf
                                <div class="s-preset-wrap">
                                    <span class="s-preset-label">Pilih cepat alasan:</span>
                                    <div class="s-presets">
                                        @foreach (['Uang belum masuk di riwayat QRIS', 'Nominal tidak sesuai tagihan', 'Foto bukti tidak terbaca'] as $preset)
                                            <button type="button" class="s-preset-btn" data-fill-target="reason-{{ $payment->id }}" data-fill-text="{{ $preset }}">{{ $preset }}</button>
                                        @endforeach
                                    </div>
                                </div>
                                <div class="field" data-field="reason">
                                    <label for="reason-{{ $payment->id }}">Alasan, dikirim ke pelanggan</label>
                                    <input id="reason-{{ $payment->id }}" name="reason" required minlength="3" maxlength="200" value="Uang belum masuk di riwayat QRIS">
                                    <span class="s-field-err" role="alert" hidden>Alasan penolakan minimal 3 huruf.</span>
                                </div>
                                <button class="btn btn-danger-solid btn-block" type="submit" data-loading-text="Menolak bukti...">Tolak bukti</button>
                            </form>
                        </details>
                    </div>
                </section>
            @endforeach
        </div>

        <script>
            (function () {
                document.querySelectorAll('[data-fill-target]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        var input = document.getElementById(btn.dataset.fillTarget);
                        if (!input) return;
                        input.value = btn.dataset.fillText;
                        input.focus();
                        var err = input.parentElement.querySelector('.s-field-err');
                        if (err) err.hidden = true;
                        input.parentElement.classList.remove('has-error');
                    });
                });
                document.querySelectorAll('.s-reject-form').forEach(function (form) {
                    form.addEventListener('submit', function (event) {
                        var input = form.querySelector('input[name="reason"]');
                        var err = form.querySelector('.s-field-err');
                        if (!input || input.value.trim().length >= 3) return;
                        event.preventDefault();
                        input.parentElement.classList.add('has-error');
                        if (err) err.hidden = false;
                        input.focus();
                    });
                });
            })();
        </script>
    @endif
@endsection

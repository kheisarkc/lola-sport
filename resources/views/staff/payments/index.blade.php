@extends('layouts.app', ['title' => 'Cek bukti'])

{{-- UC-08: semua bukti menunggu, paling lama di atas. Pastikan uang benar-benar masuk di riwayat QRIS. --}}
@section('hero')
    <section class="s-hero s-hero-sub">
        <div class="s-container">
            <div class="s-hero-title">
                <h1>Cek bukti @if ($pending->isNotEmpty())<span class="s-hero-count tnum">{{ $pending->count() }}</span>@endif</h1>
                @if ($pending->isNotEmpty())
                    <p>Semua tanggal main, dari bukti terlama.</p>
                @endif
            </div>
        </div>
    </section>
@endsection

@section('content')
    @if ($receipt = session('receipt'))
        <div class="alert alert-success s-receipt" role="status">
            <strong>{{ $receipt['message'] }} {{ $receipt['balance'] }}</strong>
            <span>{{ $receipt['name'] }} · {{ $receipt['code'] }}</span>
            <span>Main {{ $receipt['schedule'] }} WIB</span>
            <a class="btn btn-outline" href="{{ route('staff.schedule', ['tanggal' => $receipt['date']]) }}#pesanan-{{ $receipt['code'] }}">Lihat pesanan di jadwal</a>
        </div>
    @endif
    @if ($pending->isEmpty())
        <div class="card empty-state">
            <span class="s-empty-ico"><x-icon name="check-circle" /></span>
            <p><strong>Semua bukti sudah dicek.</strong></p>
            <p class="muted">Bukti pembayaran baru akan muncul di sini.</p>
            @unless ($receipt)
                <a class="btn btn-outline" href="{{ route('staff.schedule') }}">Lihat jadwal main</a>
            @endunless
        </div>
    @else
        <div class="alert alert-info s-guide-box">
            <x-icon name="info" class="s-ico-sm" />
            <div>
                Cocokkan nominal dan waktu pembayaran dengan riwayat QRIS Lola Sport.

            </div>
        </div>

        <div class="s-proof-list">
            @foreach ($pending as $payment)
                @php
                    $booking = $payment->booking;
                    $paid = $booking->paidAmount();
                    $kind = $paid > 0 ? 'Pelunasan' : ($payment->amount >= $booking->total ? 'Bayar penuh' : 'DP');
                    $left = $booking->total - $paid - $payment->amount;
                    $outcome = $left > 0 ? 'Sisa pembayaran '.rupiah($left).'.' : 'Pesanan akan lunas.';
                @endphp
                <section class="card proof-item" id="bukti-{{ $payment->id }}" aria-labelledby="bukti-judul-{{ $payment->id }}">
                    <div class="proof-item-top">
                        @if (str_ends_with(strtolower((string) $payment->proof_path), '.pdf'))
                            <a class="proof-thumb proof-thumb-pdf" href="{{ route('staff.payments.proof', $payment) }}" target="_blank" rel="noopener">
                                <x-icon name="file-check" />
                                <span>Buka PDF</span>
                            </a>
                        @else
                            <a class="proof-thumb" href="{{ route('staff.payments.proof', $payment) }}" target="_blank" rel="noopener" title="Perbesar bukti">
                                <img src="{{ route('staff.payments.proof', $payment) }}" alt="Bukti bayar {{ $booking->code }}" width="104" height="128" loading="lazy">
                                <span class="s-zoom-tag">Perbesar</span>
                            </a>
                        @endif
                        <div class="proof-item-info tnum">
                            <span class="s-proof-kicker">{{ $kind }} QRIS</span>
                            <h2 id="bukti-judul-{{ $payment->id }}">{{ rupiah($payment->amount) }}</h2>
                            <p class="s-proof-who"><strong>{{ $booking->customer_name }}</strong> · dikirim {{ jam($payment->created_at) }}@unless ($payment->created_at->isToday()), {{ tanggal($payment->created_at) }}@endunless</p>
                            <p class="small">
                                {{ $booking->court->name }}, {{ tanggal($booking->starts_at) }} <span class="nowrap">{{ rentang_jam($booking->starts_at, $booking->ends_at) }} WIB</span>
                            </p>
                            <p class="small">
                                <span class="booking-card-code">{{ $booking->code }}</span>
                            </p>
                        </div>
                    </div>

                    <p class="next-note tnum">Total sewa {{ rupiah($booking->total) }}. @if ($paid)DP diterima {{ rupiah($paid) }}. @endif<strong>Jika disetujui, {{ $left > 0 ? 'sisa '.rupiah($left) : 'pesanan lunas' }}.</strong></p>
                    <div class="s-proof-actions">
                        <form method="POST" action="{{ route('staff.payments.approve', $payment) }}"
                              onsubmit="return confirm({{ Js::from($kind.' '.rupiah($payment->amount).' dari '.$booking->customer_name.' ('.$booking->code.') sudah masuk di riwayat QRIS Lola Sport? '.$outcome) }});">
                            @csrf
                            <button class="btn btn-lg btn-block btn-success" type="submit" data-loading-text="Menyimpan...">
                                <x-icon name="check" class="s-btn-ico" />
                                Uang sudah masuk
                            </button>
                        </form>
                        <details class="reject">
                            <summary class="btn btn-block btn-danger">Tolak bukti pembayaran</summary>
                            <form method="POST" action="{{ route('staff.payments.reject', $payment) }}" class="s-reject-form" novalidate
                                  onsubmit="return confirm({{ Js::from('Tolak bukti '.$booking->code.'? '.($paid ? 'DP tetap diterima.' : 'Pesanan akan dibatalkan.')) }});">
                                @csrf
                                <p class="small">{{ $paid ? 'Pesanan tetap aktif. Pelanggan bisa kirim ulang bukti pelunasan.' : 'Menolak bukti pertama akan membatalkan pesanan dan membuka kembali jam ini.' }}</p>
                                <div class="s-preset-wrap">
                                    <span class="s-preset-label">Pilih alasan penolakan</span>
                                    <div class="s-presets">
                                        @foreach (['Uang belum masuk di riwayat QRIS', 'Nominal tidak sesuai tagihan', 'Foto bukti tidak terbaca'] as $preset)
                                            <button type="button" class="s-preset-btn" data-fill-target="reason-{{ $payment->id }}" data-fill-text="{{ $preset }}">{{ $preset }}</button>
                                        @endforeach
                                    </div>
                                </div>
                                <div class="field" data-field="reason">
                                    <label for="reason-{{ $payment->id }}">Alasan yang dilihat penyewa</label>
                                    <input id="reason-{{ $payment->id }}" name="reason" required minlength="3" maxlength="200" value="Uang belum masuk di riwayat QRIS">
                                    <span class="s-field-err" role="alert" hidden>Tulis alasan minimal 3 karakter.</span>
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

@extends('layouts.app', ['title' => 'Pesanan '.$booking->code])

{{-- Detail pesanan pegawai: tunai (UC-09), batal (UC-10), kehadiran (UC-12), buka slot (UC-13). --}}
@use('App\Enums\BookingStatus')

@php
    $paid = $booking->paidAmount();
    $remaining = $booking->total - $paid;
    $hasProof = $booking->hasPendingPayment();
    $active = $booking->status->isActive();
    // Pesan siap kirim berisi kode booking: juga dipakai saat pelanggan lupa kode (hanya ke nomor di pesanan).
    $wa = 'https://wa.me/62'.substr((string) $booking->customer_phone, 1).'?text='.rawurlencode(
        'Halo '.$booking->customer_name.", ini Lola Sport.
"
        .'Kode booking kamu: '.$booking->code."
"
        .$booking->court->name.' · '.tanggal($booking->starts_at).' · '.rentang_jam($booking->starts_at, $booking->ends_at)." WIB
"
        .'Cek pesanan: '.route('reservations.lookup', ['kode' => $booking->code])
    );
    $payClass = match (true) {
        $paid === 0 => 'pay-unpaid',
        $paid >= $booking->total => 'pay-paid',
        default => 'pay-dp',
    };
@endphp

@section('hero')
    <section class="s-hero s-hero-sub">
        <div class="s-container">
            <a class="s-hero-back" href="{{ route('staff.schedule', ['tanggal' => $booking->play_date->format('Y-m-d')]) }}">
                <x-icon name="arrow-left" class="s-ico-sm" />
                {{ tanggal($booking->play_date) }}
            </a>
            <div class="s-hero-title">
                <h1>{{ $booking->isBlock() ? 'Lapangan ditutup' : $booking->customer_name }}</h1>
            </div>
            <div class="booking-card-tags s-hero-tags">
                <span class="booking-card-code">{{ $booking->code }}</span>
                <x-status :status="$booking->status" />
                @unless ($booking->isBlock())
                    <span class="badge badge-money {{ $payClass }}">{{ $booking->paymentLabel() }}</span>
                @endunless
            </div>
        </div>
    </section>
@endsection

@section('content')
    <div class="s-detail-grid">
        <div class="s-detail-main">
            <div class="detail-action">
                @include('staff.partials.next-action', ['booking' => $booking])

                @if ($booking->status === BookingStatus::Pending && $paid === 0 && ! $hasProof)
                    {{-- Pelanggan web datang dan membayar langsung di meja sebelum batas waktu. --}}
                    <details class="reject">
                        <summary class="btn btn-block btn-outline">Pelanggan bayar langsung di tempat</summary>
                        <form method="POST" action="{{ route('staff.payments.cash', $booking) }}" class="card s-inline-pay-form"
                              onsubmit="return confirm('Uangnya sudah diterima?');">
                            @csrf
                            <input type="hidden" name="paid_before" value="{{ $paid }}">
                            <fieldset class="field">
                                <legend>Uang yang diterima</legend>
                                <div class="money-choice tnum">
                                    <label><input type="radio" name="amount" value="{{ $booking->minimum_dp }}" required><span>DP <strong>{{ rupiah($booking->minimum_dp) }}</strong></span></label>
                                    <label><input type="radio" name="amount" value="{{ $remaining }}"><span>Lunas <strong>{{ rupiah($remaining) }}</strong></span></label>
                                </div>
                            </fieldset>
                            <fieldset class="field">
                                <legend>Dibayar pakai</legend>
                                <div class="money-choice">
                                    <label><input type="radio" name="cara" value="tunai" required><span>Tunai</span></label>
                                    <label><input type="radio" name="cara" value="qris"><span>QRIS</span></label>
                                </div>
                            </fieldset>
                            <button class="btn btn-lg btn-block btn-success" type="submit" data-loading-text="Menyimpan...">Simpan pembayaran</button>
                        </form>
                    </details>
                @endif
            </div>

            <section class="card">
                <h2>Ringkasan pesanan</h2>
                <dl class="summary tnum">
                    <dt>Main</dt><dd>{{ tanggal($booking->starts_at) }}, <span class="nowrap">{{ rentang_jam($booking->starts_at, $booking->ends_at) }} WIB</span></dd>
                    <dt>Lapangan</dt><dd>{{ $booking->court->name }}</dd>
                    @if ($booking->isBlock())
                        <dt>Alasan</dt><dd>{{ $booking->note }}</dd>
                    @else
                        <dt>WhatsApp</dt><dd>{{ $booking->customer_phone }}</dd>
                        <dt>Total</dt><dd>{{ rupiah($booking->total) }}</dd>
                        <dt>Sudah bayar</dt><dd>{{ rupiah($paid) }}</dd>
                        <dt>Sisa</dt><dd><strong>{{ rupiah($remaining) }}</strong></dd>
                        <dt>Dipesan</dt><dd>{{ $booking->source === \App\Enums\BookingSource::Website ? 'Lewat web' : 'Dicatat pegawai' }}</dd>
                        @if ($booking->status === BookingStatus::Pending)
                            <dt>Batas kirim bukti</dt><dd>{{ waktu($booking->expires_at) }}</dd>
                        @endif
                        @if ($booking->checked_in_at)
                            <dt>Datang</dt><dd>{{ waktu($booking->checked_in_at) }}</dd>
                        @endif
                        @if ($booking->note)
                            <dt>Catatan</dt><dd>{{ $booking->note }}</dd>
                        @endif
                    @endif
                </dl>
            </section>

            @if ($booking->isBlock())
                @if ($active)
                    <form method="POST" action="{{ route('staff.bookings.cancel', $booking) }}"
                          onsubmit="return confirm('Buka lagi jam ini supaya bisa dipesan?');">
                        @csrf
                        <button class="btn btn-lg btn-block btn-outline" type="submit" data-loading-text="Membuka...">Buka lapangan lagi</button>
                    </form>
                @endif
            @else
                <div class="more-actions">
                    <a class="btn btn-wa btn-block" href="{{ $wa }}" target="_blank" rel="noopener">
                        <x-icon name="whatsapp" class="s-btn-ico" />
                        Chat WhatsApp pelanggan
                    </a>
                    <p class="small muted s-wa-hint">Pesan sudah berisi kode booking. Pelanggan lupa kode? Kirim hanya ke nomor ini, bukan ke nomor lain yang meminta.</p>

                    @if ($booking->status === BookingStatus::Confirmed && $booking->starts_at->isPast())
                        <form method="POST" action="{{ route('staff.bookings.no-show', $booking) }}"
                              onsubmit="return confirm({{ Js::from($booking->customer_name.' tidak datang? Uang yang sudah dibayar tidak dikembalikan.') }});">
                            @csrf
                            <button class="btn btn-outline btn-block" type="submit" data-loading-text="Menyimpan...">Pelanggan tidak datang</button>
                        </form>
                    @endif

                    @if ($active && $booking->starts_at->isFuture())
                        <details class="reject">
                            <summary class="btn btn-block btn-danger">Batalkan pesanan</summary>
                            <form method="POST" action="{{ route('staff.bookings.cancel', $booking) }}"
                                  onsubmit="return confirm('Yakin batalkan pesanan ini? Tidak bisa diurungkan.');">
                                @csrf
                                <div class="field">
                                    <label for="reason">Alasan</label>
                                    <input id="reason" name="reason" maxlength="200" placeholder="Tulis alasan pembatalan (opsional)">
                                </div>
                                <p class="small">Uang yang sudah dibayar ({{ rupiah($paid) }}) tidak dikembalikan dan tetap tercatat.</p>
                                <button class="btn btn-danger-solid btn-block" type="submit" data-loading-text="Membatalkan...">Ya, batalkan</button>
                            </form>
                        </details>
                    @endif
                </div>
            @endif
        </div>

        <div class="s-detail-side">
            @unless ($booking->isBlock())
                <section class="card">
                    <h2>Pembayaran</h2>
                    @if ($booking->payments->isEmpty())
                        <p class="muted">Belum ada pembayaran.</p>
                    @else
                        <ul class="pay-list tnum">
                            @foreach ($booking->payments as $payment)
                                <li>
                                    <div>
                                        <strong>{{ rupiah($payment->amount) }}</strong> · {{ $payment->method->label() }}
                                        @if ($payment->proof_path)
                                            · <a href="{{ route('staff.payments.proof', $payment) }}" target="_blank" rel="noopener">lihat bukti</a>
                                        @endif
                                        <div class="small muted">
                                            {{ waktu($payment->created_at) }}@if ($payment->reviewer), diperiksa {{ $payment->reviewer->name }}@endif
                                        </div>
                                        @if ($payment->rejection_reason)<div class="small s-err-text">{{ $payment->rejection_reason }}</div>@endif
                                    </div>
                                    <span class="badge badge-{{ $payment->status->value }}">{{ $payment->status->label() }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endunless

            <section class="card">
                <h2>Riwayat perubahan</h2>
                <ul class="timeline tnum">
                    @foreach ($booking->events as $event)
                        <li>
                            <strong>{{ $event->label() }}</strong>
                            <span class="muted small">· {{ $event->actor?->name ?? 'Sistem/pelanggan' }} · {{ waktu($event->created_at) }}</span>
                            @if (! empty($event->details['reason']))
                                <div class="small">{{ $event->details['reason'] }}</div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>
    </div>
@endsection

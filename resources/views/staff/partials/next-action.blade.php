{{-- Tombol utama sesuai status pesanan: cek bukti -> sisa bayar -> datang -> lewat jam. --}}
@php
    $proof = $booking->payments->firstWhere('status', \App\Enums\PaymentStatus::Pending);
    $left = $booking->total - $booking->paidAmount();
    $arriveFrom = $booking->starts_at->subMinutes((int) config('lola.check_in_early_minutes'));
    $confirmed = $booking->status === \App\Enums\BookingStatus::Confirmed;
@endphp

@if ($booking->isBlock())
@elseif ($proof)
    <a class="btn btn-lg btn-block" href="{{ route('staff.payments.index') }}#bukti-{{ $proof->id }}">
        <x-icon name="receipt" class="s-btn-ico" />
        Cek bukti {{ rupiah($proof->amount) }}
    </a>
@elseif ($confirmed && $left > 0)
    @unless ($inDetail ?? false)
        <p class="next-note tnum">DP {{ rupiah($booking->total - $left) }} dari {{ rupiah($booking->total) }}. <strong>Sisa {{ rupiah($left) }}.</strong></p>
    @endunless
    <details class="counter-payment">
        <summary class="btn btn-block btn-outline">Catat pelunasan di tempat</summary>
        <p class="small">Pilih cara bayar hanya jika sisa {{ rupiah($left) }} sudah diterima di tempat.</p>
        <div class="pay-pair">
            @foreach (['tunai' => 'Tunai', 'qris' => 'QRIS di tempat'] as $cara => $text)
                <form method="POST" action="{{ route('staff.payments.cash', $booking) }}"
                      onsubmit="return confirm({{ Js::from('Pelunasan '.$text.' '.rupiah($left).' untuk '.$booking->customer_name.' ('.$booking->code.') sudah diterima? Pesanan akan ditandai lunas.') }});">
                    @csrf
                    <input type="hidden" name="amount" value="{{ $left }}">
                    <input type="hidden" name="cara" value="{{ $cara }}">
                    <button class="btn btn-lg btn-block" type="submit" data-loading-text="Mencatat...">{{ $text }}</button>
                </form>
            @endforeach
        </div>
    </details>
@elseif ($confirmed && now()->lt($booking->ends_at))
    @if (now()->gte($arriveFrom))
        <form method="POST" action="{{ route('staff.bookings.check-in', $booking) }}">
            @csrf
            <button class="btn btn-lg btn-block btn-success" type="submit" data-loading-text="Menyimpan...">
                <x-icon name="user-check" class="s-btn-ico" />
                Pelanggan datang
            </button>
        </form>
    @else
        <p class="next-note">Lunas. Tombol "Pelanggan datang" muncul mulai {{ waktu($arriveFrom) }}.</p>
    @endif
@elseif ($confirmed)
    <form method="POST" action="{{ route('staff.bookings.no-show', $booking) }}"
          onsubmit="return confirm({{ Js::from($booking->customer_name.' tidak datang? Uang yang sudah dibayar tidak dikembalikan.') }});">
        @csrf
        <button class="btn btn-lg btn-block btn-outline" type="submit" data-loading-text="Menyimpan...">Tandai tidak datang</button>
    </form>
@elseif ($booking->status === \App\Enums\BookingStatus::Pending)
    <p class="next-note">Pelanggan harus mengirim bukti QRIS lewat web sebelum {{ waktu($booking->expires_at) }}.</p>
@endif

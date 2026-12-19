{{-- Kartu pesanan di layar pegawai; bagian atas dapat diketuk untuk membuka detail. --}}
@php
    $withDate ??= false;
    $paid = $booking->paidAmount();
    $payClass = match (true) {
        $paid === 0 => 'pay-unpaid',
        $paid >= $booking->total => 'pay-paid',
        default => 'pay-dp',
    };
@endphp
<article class="booking-card" id="pesanan-{{ $booking->code }}">
    <a class="booking-card-head" href="{{ route('staff.bookings.show', $booking) }}">
        <div class="booking-card-top">
            <span class="booking-card-time tnum">
                @if ($withDate){{ tanggal($booking->starts_at) }} · @endif<span class="nowrap">{{ rentang_jam($booking->starts_at, $booking->ends_at) }}</span>
                <span class="booking-card-court">{{ $booking->court->name }}</span>
            </span>
            <x-icon name="chevron-right" class="s-card-arrow" />
        </div>
        @if ($booking->isBlock())
            <span class="booking-card-who">Lapangan ditutup · {{ $booking->note }}</span>
        @else
            <span class="booking-card-who">{{ $booking->customer_name }} · <span class="tnum">{{ $booking->customer_phone }}</span></span>
            <span class="booking-card-tags">
                <x-status :status="$booking->status" />
                @unless ($booking->status === \App\Enums\BookingStatus::Review)
                    <span class="badge badge-money {{ $payClass }}">{{ $booking->paymentLabel() }}</span>
                @endunless
                <span class="booking-card-code">{{ $booking->code }}</span>
            </span>
        @endif
    </a>
    @include('staff.partials.next-action', ['booking' => $booking])
</article>

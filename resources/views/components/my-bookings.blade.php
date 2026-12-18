{{-- Pesanan di browser ini yang belum selesai (lihat App\Support\BookingAccess). --}}
@props(['bookings', 'title' => 'Pesanan kamu', 'note' => null])
@if ($bookings->isNotEmpty())
    <section class="my-bookings c-my-bookings" aria-labelledby="pesanan-kamu">
        <h2 id="pesanan-kamu" class="c-my-bookings-head">
            <x-icon name="calendar" class="c-ico-sm" />
            {{ $title }}
        </h2>
        @if ($note)
            <p class="c-my-bookings-note">{{ $note }}</p>
        @endif
        <ul>
            @foreach ($bookings as $mine)
                <li>
                    <div class="c-my-bookings-info tnum">
                        <strong>{{ $mine->court->name }} · {{ $mine->code }}</strong>
                        <span>{{ tanggal($mine->starts_at) }} · <span class="nowrap">{{ rentang_jam($mine->starts_at, $mine->ends_at) }} WIB</span></span>
                        <span @class(['c-my-bookings-status', 'is-pending' => $mine->status === \App\Enums\BookingStatus::Pending])>
                            {{ $mine->status->label() }}
                            @if ($mine->status === \App\Enums\BookingStatus::Pending)
                                · sebelum {{ jam($mine->expires_at) }} WIB
                            @endif
                        </span>
                    </div>
                    <a class="c-btn c-btn-sm c-my-bookings-cta" href="{{ route('reservations.show', $mine) }}">
                        {{ $mine->status === \App\Enums\BookingStatus::Pending ? 'Lanjut bayar' : 'Lihat' }}
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
@endif

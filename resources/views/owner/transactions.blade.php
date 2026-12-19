@extends('layouts.app', ['title' => 'Transaksi'])

{{-- UC-15: rincian uang masuk yang membentuk angka di Ringkasan (KF-21). Hanya melihat. --}}
@php
    $filterParams = $filter === 'semua' ? [] : ['cara' => $filter];
@endphp

@section('hero')
    <section class="s-hero">
        <div class="s-container">
            <div class="s-hero-top">
                <div class="s-hero-title">
                    <h1>Transaksi</h1>
                    <p class="tnum">{{ $period->label() }}</p>
                </div>
            </div>
            @include('owner.partials.period', ['route' => 'owner.transactions', 'params' => $filterParams])
        </div>
    </section>
@endsection

@section('content')
    <p class="small muted">Filter tanggal mengikuti waktu uang diterima. DP dan pelunasan tercatat terpisah dengan kode pesanan yang sama.</p>
    <nav class="group-chips" aria-label="Saring transaksi">
        @foreach (\App\Http\Controllers\Owner\RevenueController::FILTERS as $key => $label)
            <a href="{{ route('owner.transactions', $period->query() + ($key === 'semua' ? [] : ['cara' => $key])) }}"
               @class(['group-chip', 'is-active' => $filter === $key]) @if ($filter === $key) aria-current="true" @endif>
                {{ $label }} <b class="tnum">{{ $counts[$key] }}</b>
            </a>
        @endforeach
    </nav>

    <div class="o-tx-bar tnum">
        <div class="tx-total">
            <span>{{ $transactions->count() }} transaksi · {{ $transactions->pluck('booking_id')->unique()->count() }} pesanan</span>
            <strong>{{ rupiah($total) }}</strong>
        </div>
        <a class="btn btn-outline o-export-btn" href="{{ route('owner.transactions.export', $period->query() + $filterParams) }}">
            <x-icon name="download" class="s-btn-ico" />
            Unduh CSV (Excel)
        </a>
    </div>
    <p class="small muted o-export-note">Isi file CSV sama dengan daftar transaksi yang tampil di bawah.</p>

    @if ($transactions->isEmpty())
        <section class="card empty-state">
            <p><strong>Belum ada transaksi pada periode ini (Rp0).</strong></p>
            <p class="muted">Coba pilih rentang waktu lain atau lihat semua metode pembayaran.</p>
        </section>
    @else
        <ul class="tx-list tnum">
            @foreach ($transactions as $payment)
                @php
                    $booking = $payment->booking;
                    $kindTone = match ($payment->kind) {
                        'full' => 'badge-confirmed',
                        'dp' => 'badge-pending',
                        default => 'badge-money',
                    };
                @endphp
                <li class="tx-card">
                    <div class="tx-top">
                        <strong class="tx-amount">{{ rupiah($payment->amount) }}</strong>
                        <span class="badge {{ $kindTone }}">{{ \App\Services\RevenueReport::KINDS[$payment->kind] }}</span>
                        <span class="badge">{{ $payment->method->label() }}{{ $payment->method === \App\Enums\PaymentMethod::Qris && ! $payment->proof_path ? ' di tempat' : '' }}</span>
                        @if (\App\Services\OwnerSummary::isForfeited($payment))
                            <span class="badge badge-{{ $booking->status->value }}">Hangus · {{ $booking->status->label() }}</span>
                        @endif
                    </div>
                    <p class="tx-who"><strong>{{ $booking->customer_name }}</strong> · <span class="booking-card-code">{{ $booking->code }}</span></p>
                    <p class="tx-meta">
                        Main {{ $booking->play_date->locale('id')->translatedFormat('D, j M') }}, <span class="nowrap">{{ rentang_jam($booking->starts_at, $booking->ends_at) }}</span> · {{ $booking->court->name }}<br>
                        Diterima {{ waktu($payment->reviewed_at) }}@if ($payment->reviewer) oleh {{ $payment->reviewer->name }}@endif
                    </p>
                </li>
            @endforeach
        </ul>
    @endif
@endsection

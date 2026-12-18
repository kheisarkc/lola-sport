@extends('layouts.app', ['title' => 'Lainnya'])

@section('hero')
    <section class="s-hero s-hero-sub">
        <div class="s-container">
            <div class="s-hero-title">
                <h1>Lainnya</h1>
                <p>Masuk sebagai <strong>{{ auth()->user()->name }}</strong>.</p>
            </div>
        </div>
    </section>
@endsection

@section('content')
    <nav class="menu-list" aria-label="Menu lainnya">
        <a href="{{ route('account.edit') }}" class="s-menu-item">
            <span class="s-menu-ico"><x-icon name="key" /></span>
            <span class="s-menu-text">
                <strong>Akun saya</strong>
                <span>Ubah nama dan ganti kata sandi.</span>
            </span>
            <x-icon name="chevron-right" class="s-card-arrow" />
        </a>
        <a href="{{ route('staff.blocks.create') }}" class="s-menu-item">
            <span class="s-menu-ico"><x-icon name="ban" /></span>
            <span class="s-menu-text">
                <strong>Tutup lapangan</strong>
                <span>Untuk perbaikan atau acara, supaya jam itu tidak bisa dipesan.</span>
            </span>
            <x-icon name="chevron-right" class="s-card-arrow" />
        </a>
        <a href="{{ route('schedule') }}" target="_blank" rel="noopener" class="s-menu-item">
            <span class="s-menu-ico"><x-icon name="external-link" /></span>
            <span class="s-menu-text">
                <strong>Lihat jadwal versi pelanggan</strong>
                <span>Tampilan yang dilihat pelanggan di web.</span>
            </span>
            <x-icon name="chevron-right" class="s-card-arrow" />
        </a>
    </nav>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="btn btn-lg btn-block btn-danger" data-loading-text="Keluar...">
            <x-icon name="log-out" class="s-btn-ico" />
            Keluar
        </button>
    </form>
@endsection

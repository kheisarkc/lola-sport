@extends('layouts.app', ['title' => 'Pengaturan'])

{{-- UC-16: lapangan, harga, aturan pemesanan (KF-18, KF-25), serta pintasan akun dan keluar. --}}
@section('hero')
    <section class="s-hero s-hero-sub">
        <div class="s-container">
            <div class="s-hero-title">
                <h1>Pengaturan</h1>
                <p>Perubahan hanya berlaku untuk pesanan baru. Pesanan lama tetap memakai harga dan aturan saat dipesan.</p>
            </div>
        </div>
    </section>
@endsection

@section('content')
    <div class="o-settings-grid">
        <div class="o-settings-main">
            <section class="card">
                <h2>Aturan pemesanan</h2>
                <form method="POST" action="{{ route('owner.settings.update') }}" class="o-rules-form" novalidate>
                    @csrf
                    @method('PUT')
                    <div class="o-rules-fields">
                        <div class="field">
                            <label for="dp_percent">Minimal DP (%)</label>
                            <input id="dp_percent" type="number" name="dp_percent" min="1" max="100" value="{{ old('dp_percent', $setting->dp_percent) }}" required>
                        </div>
                        <div class="field">
                            <label for="hold_minutes">Batas kirim bukti bayar (menit)</label>
                            <input id="hold_minutes" type="number" name="hold_minutes" min="5" max="240" value="{{ old('hold_minutes', $setting->hold_minutes) }}" required>
                        </div>
                    </div>
                    <button class="btn" type="submit" data-loading-text="Menyimpan...">Simpan aturan</button>
                </form>
                <p class="small muted o-rules-note">Aturan standar Lola Sport: DP 50% dan batas kirim bukti 30 menit. Bisa diubah kapan saja.</p>
            </section>

            <section class="o-courts-sec" aria-labelledby="judul-lapangan">
                <div class="o-sec-head">
                    <h2 id="judul-lapangan">Lapangan dan harga</h2>
                    <span class="small muted">Ketuk lapangan untuk ubah nama, harga, atau status aktif.</span>
                </div>

                <div class="o-court-list">
                    @foreach ($courts as $court)
                        <details class="card o-court-item" @if ((string) old('_court') === (string) $court->id) open @endif>
                            <summary class="o-court-sum tnum">
                                <div class="o-court-sum-main">
                                    <strong>{{ $court->name }}</strong>
                                    <span>{{ $sports[$court->sport] ?? ucfirst($court->sport) }} · {{ rupiah($court->hourly_rate) }}/jam</span>
                                </div>
                                <div class="o-court-sum-right">
                                    @if ($court->active)
                                        <span class="badge badge-confirmed">Aktif</span>
                                    @else
                                        <span class="badge badge-cancelled">Nonaktif</span>
                                    @endif
                                    <span class="o-court-edit-lbl">
                                        Ubah
                                        <x-icon name="chevron-down" class="s-chev" />
                                    </span>
                                </div>
                            </summary>
                            <form method="POST" action="{{ route('owner.courts.update', $court) }}" class="o-court-form">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="_court" value="{{ $court->id }}">
                                @include('owner.partials.court-fields', ['court' => $court, 'prefix' => 'court-'.$court->id])
                                <button class="btn btn-outline" type="submit" data-loading-text="Menyimpan...">Simpan perubahan</button>
                            </form>
                        </details>
                    @endforeach
                </div>

                <details class="card add-court o-add-court" @if (old('_court') === 'new') open @endif>
                    <summary>
                        <span class="o-add-left">
                            <x-icon name="plus-circle" class="s-ico-sm" />
                            <span>Tambah lapangan</span>
                        </span>
                        <x-icon name="chevron-down" class="s-chev" />
                    </summary>
                    <form method="POST" action="{{ route('owner.courts.store') }}" class="o-court-form">
                        @csrf
                        <input type="hidden" name="_court" value="new">
                        @include('owner.partials.court-fields', ['court' => null, 'prefix' => 'new'])
                        <button class="btn" type="submit" data-loading-text="Menambah...">Tambah lapangan</button>
                    </form>
                </details>
            </section>
        </div>

        <aside class="o-settings-side" aria-label="Akun dan sesi">
            <h2 class="o-side-title">Akun</h2>
            <nav class="menu-list" aria-label="Pengaturan akun">
                <a href="{{ route('owner.accounts.index') }}" class="s-menu-item">
                    <span class="s-menu-ico"><x-icon name="users" /></span>
                    <span class="s-menu-text">
                        <strong>Akun penjaga</strong>
                        <span>Tambah penjaga, reset kata sandi, atau nonaktifkan penjaga.</span>
                    </span>
                    <x-icon name="chevron-right" class="s-card-arrow" />
                </a>
                <a href="{{ route('account.edit') }}" class="s-menu-item">
                    <span class="s-menu-ico"><x-icon name="key" /></span>
                    <span class="s-menu-text">
                        <strong>Akun saya</strong>
                        <span>Ubah nama, email, dan kata sandi pemilik.</span>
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
        </aside>
    </div>
@endsection

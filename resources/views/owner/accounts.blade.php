@extends('layouts.app', ['title' => 'Akun penjaga'])

{{-- Pemilik mengelola akun penjaga. Akun tidak dihapus, hanya dinonaktifkan. --}}
@section('hero')
    <section class="s-hero s-hero-sub">
        <div class="s-container">
            <a class="s-hero-back" href="{{ route('owner.courts.index') }}">
                <x-icon name="arrow-left" class="s-ico-sm" />
                Pengaturan
            </a>
            <div class="s-hero-title">
                <h1>Akun penjaga</h1>
                <p>Setiap penjaga punya akun sendiri, supaya laporan "dicatat siapa" tetap akurat.</p>
            </div>
        </div>
    </section>
@endsection

@section('content')
    @if ($temp = session('temporary_password'))
        <section class="alert alert-success acc-temp" role="status" aria-live="polite">
            <p><strong>Kata sandi sementara untuk {{ $temp['name'] }}</strong> ({{ $temp['email'] }})</p>
            <div class="acc-temp-row">
                <code class="acc-temp-code tnum" id="temp-pass">{{ $temp['password'] }}</code>
                <button type="button" class="btn btn-outline" data-copy="temp-pass">
                    <x-icon name="copy" class="s-btn-ico" />
                    <span>Salin</span>
                </button>
            </div>
            <p class="small">Berikan langsung ke penjaganya. Kata sandi ini hanya tampil sekali dan wajib diganti saat login pertama.</p>
        </section>
    @endif

    <details class="card add-court acc-add" @if ($errors->any() && ! old('_account')) open @endif>
        <summary>
            <span class="o-add-left">
                <x-icon name="plus-circle" class="s-ico-sm" />
                <span>Tambah akun penjaga</span>
            </span>
            <x-icon name="chevron-down" class="s-chev" />
        </summary>
        <form method="POST" action="{{ route('owner.accounts.store') }}" id="add-staff-form" class="o-add-staff-form" novalidate>
            @csrf
            <div class="o-rules-fields">
                <div class="field" data-field="name">
                    <label for="new-name">Nama penjaga</label>
                    <input id="new-name" name="name" value="{{ old('_account') ? '' : old('name') }}" placeholder="Nama lengkap penjaga" maxlength="80" autocomplete="off" required>
                    <span class="s-field-err" id="err-new-name" role="alert" hidden>Nama penjaga wajib diisi.</span>
                </div>
                <div class="field" data-field="email">
                    <label for="new-email">Email untuk masuk</label>
                    <input id="new-email" name="email" type="email" value="{{ old('_account') ? '' : old('email') }}" placeholder="penjaga@lola.test" maxlength="120" autocomplete="off" required>
                    <span class="hint">Hanya dipakai untuk login. Aplikasi tidak mengirim email.</span>
                    <span class="s-field-err" id="err-new-email" role="alert" hidden>Email wajib diisi dengan format benar.</span>
                </div>
            </div>
            <p class="small muted">Kata sandi sementara dibuat otomatis setelah akun disimpan.</p>
            <button class="btn btn-lg btn-success" type="submit" data-loading-text="Membuat akun...">Buat akun penjaga</button>
        </form>
    </details>

    @if ($staff->isEmpty())
        <div class="card empty-state">
            <p><strong>Belum ada akun penjaga.</strong></p>
            <p class="muted">Tambahkan akun untuk setiap penjaga yang bertugas.</p>
        </div>
    @else
        <div class="o-acc-grid">
            @foreach ($staff as $account)
                <article @class(['card', 'acc-card', 'is-inactive' => ! $account->active]) aria-labelledby="acc-{{ $account->id }}">
                    <div class="acc-head">
                        <div class="acc-id">
                            <h2 id="acc-{{ $account->id }}">{{ $account->name }}</h2>
                            <p class="small muted">{{ $account->email }}</p>
                        </div>
                        <div class="acc-badges">
                            @if ($account->active)
                                <span class="badge badge-confirmed">Aktif</span>
                            @else
                                <span class="badge badge-cancelled">Nonaktif</span>
                            @endif
                            @if ($account->active && $account->must_change_password)
                                <span class="badge badge-pending">Belum ganti kata sandi</span>
                            @endif
                        </div>
                    </div>

                    <details class="acc-edit" @if (old('_account') == $account->id) open @endif>
                        <summary>
                            <span>Ubah nama atau email</span>
                            <x-icon name="chevron-down" class="s-chev" />
                        </summary>
                        <form method="POST" action="{{ route('owner.accounts.update', $account) }}">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="_account" value="{{ $account->id }}">
                            <div class="field">
                                <label for="name-{{ $account->id }}">Nama penjaga</label>
                                <input id="name-{{ $account->id }}" name="name" value="{{ old('_account') == $account->id ? old('name') : $account->name }}" maxlength="80" required>
                            </div>
                            <div class="field">
                                <label for="email-{{ $account->id }}">Email untuk masuk</label>
                                <input id="email-{{ $account->id }}" name="email" type="email" value="{{ old('_account') == $account->id ? old('email') : $account->email }}" maxlength="120" required>
                            </div>
                            <button class="btn btn-outline btn-block" type="submit" data-loading-text="Menyimpan...">Simpan perubahan</button>
                        </form>
                    </details>

                    <div class="acc-actions">
                        @if ($account->active)
                            <form method="POST" action="{{ route('owner.accounts.reset', $account) }}"
                                  onsubmit="return confirm({{ Js::from('Buat kata sandi sementara baru untuk '.$account->name.'? Kata sandi lamanya tidak berlaku lagi.') }});">
                                @csrf
                                <button class="btn btn-outline btn-block" type="submit" data-loading-text="Mereset...">Reset kata sandi</button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('owner.accounts.toggle', $account) }}"
                              onsubmit="return confirm({{ Js::from($account->active
                                  ? $account->name.' tidak bisa masuk lagi dan langsung keluar dari HP-nya. Namanya tetap ada di riwayat. Lanjutkan?'
                                  : 'Aktifkan lagi akun '.$account->name.'?') }});">
                            @csrf
                            <button @class(['btn btn-block', 'btn-danger' => $account->active, 'btn-outline' => ! $account->active]) type="submit" data-loading-text="Menyimpan...">
                                {{ $account->active ? 'Nonaktifkan akun' : 'Aktifkan lagi' }}
                            </button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
    @endif

    @if ($history->isNotEmpty())
        <section class="card o-acc-history">
            <h2>Riwayat perubahan akun</h2>
            <ul class="timeline tnum">
                @foreach ($history as $event)
                    <li>
                        <strong>{{ $event->label() }}</strong>: {{ $event->details['name'] ?? '-' }}
                        <span class="muted small">· {{ $event->actor?->name ?? 'Sistem' }} · {{ waktu($event->created_at) }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <script>
        (function () {
            document.querySelectorAll('[data-copy]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var el = document.getElementById(btn.dataset.copy);
                    if (!el || !navigator.clipboard) return;
                    navigator.clipboard.writeText(el.textContent.trim()).then(function () {
                        var label = btn.querySelector('span');
                        if (label) label.textContent = 'Tersalin';
                        else btn.textContent = 'Tersalin';
                    }).catch(function () {});
                });
            });

            var addForm = document.getElementById('add-staff-form');
            if (addForm) {
                var nameIn = document.getElementById('new-name');
                var emailIn = document.getElementById('new-email');
                var errName = document.getElementById('err-new-name');
                var errEmail = document.getElementById('err-new-email');
                nameIn.addEventListener('input', function () {
                    if (nameIn.value.trim()) { nameIn.closest('.field').classList.remove('has-error'); errName.hidden = true; }
                });
                emailIn.addEventListener('input', function () {
                    if (emailIn.value.trim()) { emailIn.closest('.field').classList.remove('has-error'); errEmail.hidden = true; }
                });
                addForm.addEventListener('submit', function (event) {
                    var firstBad = null;
                    if (!nameIn.value.trim()) {
                        nameIn.closest('.field').classList.add('has-error');
                        errName.hidden = false;
                        firstBad = firstBad || nameIn;
                    }
                    if (!emailIn.value.trim() || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailIn.value.trim())) {
                        emailIn.closest('.field').classList.add('has-error');
                        errEmail.hidden = false;
                        firstBad = firstBad || emailIn;
                    }
                    if (firstBad) {
                        event.preventDefault();
                        firstBad.focus();
                    }
                });
            }
        })();
    </script>
@endsection

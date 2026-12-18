@extends('layouts.app', ['title' => 'Akun saya'])

{{-- Akun saya untuk pegawai dan pemilik: ubah nama, (email pemilik), ganti kata sandi, dan keluar. --}}
@php
    $isStaffUser = $user->isStaff();
    $backUrl = $isStaffUser ? route('staff.more') : route('owner.courts.index');
    $backLabel = $isStaffUser ? 'Lainnya' : 'Pengaturan';
    $forced = $user->must_change_password;
@endphp

@section('hero')
    <section class="s-hero s-hero-sub">
        <div class="s-container">
            @unless ($forced)
                <a class="s-hero-back" href="{{ $backUrl }}">
                    <x-icon name="arrow-left" class="s-ico-sm" />
                    {{ $backLabel }}
                </a>
            @endunless
            <div class="s-hero-title">
                <h1>{{ $forced ? 'Buat kata sandi baru' : 'Akun saya' }}</h1>
                <p>Masuk sebagai <strong>{{ $user->name }}</strong> ({{ $user->role->label() }}).</p>
            </div>
        </div>
    </section>
@endsection

@section('content')
    <div @class(['s-acc-grid' => ! $forced, 's-acc-forced' => $forced])>
        @unless ($forced)
            <div class="s-acc-col">
                <section class="card" aria-labelledby="judul-data">
                    <h2 id="judul-data">Data akun</h2>
                    <form method="POST" action="{{ route('account.update') }}" id="account-data-form" novalidate>
                        @csrf
                        @method('PUT')
                        <div class="field" data-field="name">
                            <label for="name">Nama</label>
                            <input id="name" name="name" value="{{ old('name', $user->name) }}" placeholder="Nama tampilan di laporan" maxlength="80" required>
                            <span class="s-field-err" id="err-name" role="alert" hidden>Nama wajib diisi.</span>
                        </div>
                        <div class="field" data-field="email">
                            <label for="email">Email untuk masuk</label>
                            @if ($isStaffUser)
                                <input id="email" type="email" value="{{ $user->email }}" readonly aria-describedby="email-hint">
                                <span class="hint" id="email-hint">Email hanya bisa diubah pemilik.</span>
                            @else
                                <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" placeholder="nama@lola.test" maxlength="120" required>
                                <span class="s-field-err" id="err-email" role="alert" hidden>Email wajib diisi dengan format benar.</span>
                            @endif
                        </div>
                        <button class="btn btn-outline btn-block" type="submit" data-loading-text="Menyimpan...">Simpan data</button>
                    </form>
                </section>

                <form method="POST" action="{{ route('logout') }}" class="s-acc-logout">
                    @csrf
                    <button type="submit" class="btn btn-lg btn-block btn-danger" data-loading-text="Keluar...">
                        <x-icon name="log-out" class="s-btn-ico" />
                        Keluar
                    </button>
                </form>
            </div>
        @endunless

        <div class="s-acc-col">
            <section class="card" aria-labelledby="judul-sandi">
                <h2 id="judul-sandi">{{ $forced ? 'Ganti kata sandi sementara' : 'Ganti kata sandi' }}</h2>
                @if ($forced)
                    <p class="small muted">Kata sandi sementara dari pemilik hanya untuk login pertama. Buat kata sandi baru yang hanya kamu yang tahu.</p>
                @endif
                <form method="POST" action="{{ route('account.password') }}" id="account-pass-form" novalidate>
                    @csrf
                    @method('PUT')
                    <div class="field" data-field="current_password">
                        <label for="current_password">{{ $forced ? 'Kata sandi sementara' : 'Kata sandi lama' }}</label>
                        <div class="s-pass-wrap">
                            <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
                            <button type="button" class="s-pass-toggle" data-toggle-pass="current_password" aria-label="Lihat sandi sekarang" aria-pressed="false">
                                <x-icon name="eye" class="s-pass-eye" />
                                <x-icon name="eye-off" class="s-pass-eye-off" hidden />
                            </button>
                        </div>
                        <span class="s-field-err" id="err-current_password" role="alert" hidden></span>
                    </div>
                    <div class="field" data-field="password">
                        <label for="password">Kata sandi baru</label>
                        <div class="s-pass-wrap">
                            <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required aria-describedby="password-hint">
                            <button type="button" class="s-pass-toggle" data-toggle-pass="password" aria-label="Lihat sandi baru" aria-pressed="false">
                                <x-icon name="eye" class="s-pass-eye" />
                                <x-icon name="eye-off" class="s-pass-eye-off" hidden />
                            </button>
                        </div>
                        <span class="hint" id="password-hint">Minimal 8 karakter. Jangan sama dengan kata sandi lama.</span>
                        <span class="s-field-err" id="err-password" role="alert" hidden></span>
                    </div>
                    <div class="field" data-field="password_confirmation">
                        <label for="password_confirmation">Ulangi kata sandi baru</label>
                        <div class="s-pass-wrap">
                            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
                            <button type="button" class="s-pass-toggle" data-toggle-pass="password_confirmation" aria-label="Lihat ulangan sandi baru" aria-pressed="false">
                                <x-icon name="eye" class="s-pass-eye" />
                                <x-icon name="eye-off" class="s-pass-eye-off" hidden />
                            </button>
                        </div>
                        <span class="s-field-err" id="err-password_confirmation" role="alert" hidden></span>
                    </div>
                    <button class="btn btn-lg btn-block" type="submit" data-loading-text="Menyimpan...">Simpan kata sandi baru</button>
                </form>
            </section>

            @if ($forced)
                <form method="POST" action="{{ route('logout') }}" class="s-acc-logout">
                    @csrf
                    <button type="submit" class="btn btn-lg btn-block btn-danger" data-loading-text="Keluar...">
                        <x-icon name="log-out" class="s-btn-ico" />
                        Keluar
                    </button>
                </form>
            @endif
        </div>
    </div>

    <script>
        (function () {
            document.querySelectorAll('[data-toggle-pass]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var target = document.getElementById(btn.dataset.togglePass);
                    if (!target) return;
                    var show = target.type === 'password';
                    target.type = show ? 'text' : 'password';
                    btn.setAttribute('aria-pressed', show ? 'true' : 'false');
                    btn.setAttribute('aria-label', show ? 'Sembunyikan sandi' : 'Lihat sandi');
                    var eye = btn.querySelector('.s-pass-eye');
                    var eyeOff = btn.querySelector('.s-pass-eye-off');
                    if (eye) eye.hidden = show;
                    if (eyeOff) eyeOff.hidden = !show;
                });
            });

            var dataForm = document.getElementById('account-data-form');
            if (dataForm) {
                var nameIn = document.getElementById('name');
                var errName = document.getElementById('err-name');
                if (nameIn && errName) {
                    nameIn.addEventListener('input', function () {
                        if (nameIn.value.trim()) {
                            nameIn.closest('.field').classList.remove('has-error');
                            errName.hidden = true;
                        }
                    });
                    dataForm.addEventListener('submit', function (event) {
                        if (!nameIn.value.trim()) {
                            event.preventDefault();
                            nameIn.closest('.field').classList.add('has-error');
                            errName.hidden = false;
                            nameIn.focus();
                        }
                    });
                }
            }

            var passForm = document.getElementById('account-pass-form');
            if (passForm) {
                var cur = document.getElementById('current_password');
                var pwd = document.getElementById('password');
                var conf = document.getElementById('password_confirmation');

                function setErr(id, msg) {
                    var wrap = passForm.querySelector('[data-field="' + id + '"]');
                    var err = document.getElementById('err-' + id);
                    if (!wrap || !err) return;
                    wrap.classList.toggle('has-error', Boolean(msg));
                    err.hidden = !msg;
                    err.textContent = msg || '';
                }

                cur.addEventListener('input', function () { if (cur.value) setErr('current_password', ''); });
                pwd.addEventListener('input', function () { if (pwd.value.length >= 8) setErr('password', ''); });
                conf.addEventListener('input', function () { if (conf.value === pwd.value) setErr('password_confirmation', ''); });

                passForm.addEventListener('submit', function (event) {
                    var firstBad = null;
                    if (!cur.value) {
                        setErr('current_password', 'Kata sandi sekarang wajib diisi.');
                        firstBad = firstBad || cur;
                    } else { setErr('current_password', ''); }
                    if (pwd.value.length < 8) {
                        setErr('password', 'Kata sandi baru minimal 8 karakter.');
                        firstBad = firstBad || pwd;
                    } else if (pwd.value === cur.value) {
                        setErr('password', 'Kata sandi baru harus berbeda dari yang lama.');
                        firstBad = firstBad || pwd;
                    } else { setErr('password', ''); }
                    if (conf.value !== pwd.value) {
                        setErr('password_confirmation', 'Ulangi kata sandi baru dengan sama persis.');
                        firstBad = firstBad || conf;
                    } else { setErr('password_confirmation', ''); }
                    if (firstBad) {
                        event.preventDefault();
                        firstBad.focus();
                    }
                });
            }
        })();
    </script>
@endsection

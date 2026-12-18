@extends('layouts.app', ['title' => 'Masuk'])

{{-- UC-05: hanya pegawai dan pemilik yang login. --}}
@section('hero')
    <section class="s-hero s-hero-sub a-hero">
        <div class="s-container a-narrow">
            <div class="s-hero-title">
                <h1>Masuk</h1>
                <p>Khusus pegawai dan pemilik Lola Sport.</p>
            </div>
        </div>
    </section>
@endsection

@section('content')
    @php $demoPass = \Database\Seeders\DatabaseSeeder::DEMO_PASSWORD; @endphp
    <section class="card a-narrow a-card">
        <form method="POST" action="{{ route('login') }}" id="login-form" novalidate>
            @csrf
            <div @class(['field', 'has-error' => $errors->has('email')]) data-field="email">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="nama@lola.test" autocomplete="username" required autofocus aria-describedby="err-email">
                <span class="s-field-err" id="err-email" role="alert" hidden></span>
            </div>
            <div @class(['field', 'has-error' => $errors->has('password')]) data-field="password">
                <label for="password">Kata sandi</label>
                <div class="s-pass-wrap">
                    <input id="password" name="password" type="password" placeholder="Masukkan kata sandi" autocomplete="current-password" required aria-describedby="err-password">
                    <button type="button" class="s-pass-toggle" data-toggle-pass="password" aria-label="Lihat sandi" aria-pressed="false">
                        <x-icon name="eye" class="s-pass-eye" />
                        <x-icon name="eye-off" class="s-pass-eye-off" hidden />
                    </button>
                </div>
                <span class="s-field-err" id="err-password" role="alert" hidden></span>
            </div>
            <button class="btn btn-lg btn-block" type="submit" data-loading-text="Memeriksa akun...">Masuk</button>
        </form>

        <div class="alert alert-info small demo-accounts a-demo">
            <strong>Akun demo untuk mencoba</strong>
            <dl>
                <dt>Pegawai</dt>
                <dd>
                    <span>pegawai@lola.test</span>
                    <button type="button" class="a-demo-fill" data-demo-email="pegawai@lola.test" data-demo-pass="{{ $demoPass }}">Pakai</button>
                </dd>
                <dt>Pemilik</dt>
                <dd>
                    <span>pemilik@lola.test</span>
                    <button type="button" class="a-demo-fill" data-demo-email="pemilik@lola.test" data-demo-pass="{{ $demoPass }}">Pakai</button>
                </dd>
                <dt>Kata sandi</dt>
                <dd><span>{{ $demoPass }}</span></dd>
            </dl>
        </div>
    </section>

    <p class="a-back-note">
        Mau pesan lapangan? <a href="{{ route('schedule') }}">Lihat jadwal tanpa login</a>
    </p>

    <script>
        (function () {
            var form = document.getElementById('login-form');
            var emailIn = document.getElementById('email');
            var passIn = document.getElementById('password');

            function setErr(name, msg) {
                var wrap = form.querySelector('[data-field="' + name + '"]');
                var err = document.getElementById('err-' + name);
                if (!wrap || !err) return;
                wrap.classList.toggle('has-error', Boolean(msg));
                err.hidden = !msg;
                err.textContent = msg || '';
            }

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

            document.querySelectorAll('[data-demo-email]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    emailIn.value = btn.dataset.demoEmail;
                    passIn.value = btn.dataset.demoPass;
                    setErr('email', '');
                    setErr('password', '');
                    var submitBtn = form.querySelector('button[type="submit"]');
                    if (submitBtn) submitBtn.focus();
                });
            });

            emailIn.addEventListener('input', function () { if (emailIn.value.trim()) setErr('email', ''); });
            passIn.addEventListener('input', function () { if (passIn.value) setErr('password', ''); });

            form.addEventListener('submit', function (event) {
                var firstBad = null;
                if (!emailIn.value.trim()) {
                    setErr('email', 'Email wajib diisi.');
                    firstBad = firstBad || emailIn;
                } else {
                    setErr('email', '');
                }
                if (!passIn.value) {
                    setErr('password', 'Kata sandi wajib diisi.');
                    firstBad = firstBad || passIn;
                } else {
                    setErr('password', '');
                }
                if (firstBad) {
                    event.preventDefault();
                    firstBad.focus();
                }
            });
        })();
    </script>
@endsection

@extends('layouts.app', ['title' => 'Tutup lapangan'])

{{-- UC-13: menutup slot untuk perawatan atau acara. --}}
@section('hero')
    <section class="s-hero s-hero-sub">
        <div class="s-container">
            <a class="s-hero-back" href="{{ route('staff.more') }}">
                <x-icon name="arrow-left" class="s-ico-sm" />
                Lainnya
            </a>
            <div class="s-hero-title">
                <h1>Tutup lapangan</h1>
                <p>Jam yang ditutup tampil "Ditutup" di jadwal pelanggan dan tidak bisa dipesan.</p>
            </div>
        </div>
    </section>
@endsection

@section('content')
    <section class="card s-narrow-card">
        <form method="POST" action="{{ route('staff.blocks.store') }}" id="block-form" novalidate>
            @csrf
            @include('staff.partials.slot-fields', ['defaults' => ['date' => $today->format('Y-m-d')]])
            <div class="field" data-field="reason">
                <label for="reason">Alasan</label>
                <input id="reason" name="reason" value="{{ old('reason') }}" placeholder="Alasan tutup, mis. perbaikan rumput" required maxlength="200">
                <span class="s-field-err" id="err-reason" role="alert" hidden>Alasan penutupan wajib diisi.</span>
            </div>
            <button class="btn btn-lg btn-block" type="submit" data-loading-text="Menyimpan...">Tutup lapangan</button>
        </form>
    </section>
    <p class="small muted s-foot-hint">Untuk membuka lagi, buka kartunya di Hari ini lalu tekan "Buka lapangan lagi".</p>

    <script>
        (function () {
            var form = document.getElementById('block-form');
            var reasonIn = document.getElementById('reason');
            var err = document.getElementById('err-reason');
            if (!form || !reasonIn) return;
            reasonIn.addEventListener('input', function () {
                if (reasonIn.value.trim()) {
                    reasonIn.parentElement.classList.remove('has-error');
                    if (err) err.hidden = true;
                }
            });
            form.addEventListener('submit', function (event) {
                if (!reasonIn.value.trim()) {
                    event.preventDefault();
                    reasonIn.parentElement.classList.add('has-error');
                    if (err) err.hidden = false;
                    reasonIn.focus();
                }
            });
        })();
    </script>
@endsection

@extends('layouts.app', ['title' => 'Reservasi '.$booking->code])

{{-- UC-04 status reservasi dan UC-03 kirim bukti pembayaran. --}}
@php
    $paid = $booking->paidAmount();
    $remaining = $booking->total - $paid;
    $waiting = $booking->hasPendingPayment();
    $canPay = $booking->status->isActive() && $remaining > 0 && ! $waiting;
    $isPending = $booking->status === \App\Enums\BookingStatus::Pending;
    // Null bila dibuka dari perangkat lain lewat /cek sehingga pilihan DP/lunas ditanyakan di sini.
    $choice = old('amount') !== null ? ((int) old('amount') === $remaining ? 'lunas' : 'dp') : $plan;
    $dueNow = $choice === 'lunas' ? $remaining : $booking->minimum_dp;
    $last = $booking->payments->sortByDesc('id')->first();
    $rejected = $last?->status === \App\Enums\PaymentStatus::Rejected ? $last : null;
    $showWhatsApp = $booking->status === \App\Enums\BookingStatus::Review
        || $booking->status === \App\Enums\BookingStatus::Confirmed
        || ($booking->status === \App\Enums\BookingStatus::Cancelled && $rejected);
    $whatsApp = 'https://wa.me/'.config('lola.whatsapp').'?text='.rawurlencode('Halo Lola Sport, saya mau tanya pesanan '.$booking->code.'.');
    // wa.me tanpa nomor: pelanggan memilih chat sendiri ("Message yourself") supaya kode tersimpan di WhatsApp-nya.
    $saveToWhatsApp = 'https://wa.me/?text='.rawurlencode(
        'Kode booking Lola Sport: '.$booking->code."
"
        .$booking->court->name.' · '.tanggal($booking->starts_at).' · '.rentang_jam($booking->starts_at, $booking->ends_at)." WIB
"
        .'Cek pesanan: '.route('reservations.lookup', ['kode' => $booking->code])
    );
    $heroTitle = match (true) {
        $isPending => 'Selesaikan pembayaran',
        $booking->status === \App\Enums\BookingStatus::Confirmed => 'Tiket reservasi kamu',
        default => 'Status reservasi',
    };
    $payBadgeClass = match (true) {
        $paid === 0 => 'c-badge-unpaid',
        $paid >= $booking->total => 'c-badge-paid',
        default => 'c-badge-dp',
    };
@endphp

@section('hero')
    <div class="c-sub-hero c-sub-hero-ticket">
        <a class="c-sub-back" href="{{ route('schedule') }}">
            <x-icon name="arrow-left" class="c-ico-sm" />
            Kembali ke jadwal
        </a>
        <h1>{{ $heroTitle }}</h1>
    </div>
@endsection

@section('content')
    @if ($isPending)
        <x-booking-steps :current="3" />
    @endif

    <div class="c-ticket-layout">
        <article class="c-ticket">
            <div class="c-ticket-sec">
                <div class="c-ticket-badges">
                    <x-status :status="$booking->status" />
                    @unless ($waiting && $paid === 0)
                        <span class="c-badge {{ $payBadgeClass }}">
                            <span class="c-badge-dot" aria-hidden="true"></span>
                            {{ $booking->paymentLabel() }}
                        </span>
                    @endunless
                </div>

                <div class="c-ticket-code-row">
                    <div>
                        <span class="c-code-label">Kode booking</span>
                        <span class="code-box" id="booking-code-val">{{ $booking->code }}</span>
                    </div>
                    <button type="button" class="c-copy-btn" data-copy-text="{{ $booking->code }}">
                        <x-icon name="copy" class="c-ico-xs" />
                        <span>Salin</span>
                    </button>
                </div>
                <div class="c-code-save">
                    <a class="c-btn c-btn-wa-soft c-btn-sm c-code-save-btn" href="{{ $saveToWhatsApp }}" target="_blank" rel="noopener">
                        <x-icon name="whatsapp" />
                        Simpan kode ke WhatsApp
                    </a>
                    <p class="c-code-hint">Kirim ke chat kamu sendiri. Kodenya tetap ada walau ganti HP atau browser.</p>
                </div>

                @if ($isPending)
                    <div class="c-next-strip c-next-amber tnum">
                        <x-icon name="clock" class="c-ico-sm" />
                        <div>
                            Bayar lewat QRIS lalu kirim bukti sebelum <strong>{{ waktu($booking->expires_at) }}</strong>@if ($canPay) <span class="countdown" data-deadline="{{ $booking->expires_at->toIso8601String() }}"></span>@endif.
                            Lewat dari itu pesanan batal otomatis.
                        </div>
                    </div>
                @elseif ($booking->status === \App\Enums\BookingStatus::Review)
                    <div class="c-next-strip c-next-info">
                        <x-icon name="info" class="c-ico-sm" />
                        <div>Bukti diterima. Penjaga sedang mengecek uang masuk. Buka lagi halaman ini untuk melihat hasilnya.</div>
                    </div>
                @elseif ($booking->status === \App\Enums\BookingStatus::Expired)
                    <div class="c-next-strip c-next-danger">
                        <x-icon name="clock" class="c-ico-sm" />
                        <div>Bukti pembayaran tidak dikirim sampai batas waktu. Silakan pesan ulang dari jadwal.</div>
                    </div>
                @elseif ($booking->status === \App\Enums\BookingStatus::Confirmed && $waiting)
                    <div class="c-next-strip c-next-info">
                        <x-icon name="info" class="c-ico-sm" />
                        <div>DP sudah diterima. Bukti pelunasan {{ rupiah($remaining) }} sedang diperiksa. Jangan bayar lagi.</div>
                    </div>
                @elseif ($booking->status === \App\Enums\BookingStatus::Confirmed && $rejected)
                    <div class="c-next-strip c-next-danger">
                        <x-icon name="info" class="c-ico-sm" />
                        <div>Bukti pelunasan ditolak. {{ $rejected->rejection_reason }}. DP tetap tercatat. Jika sudah membayar, kirim ulang bukti atau hubungi penjaga sebelum membayar lagi.</div>
                    </div>
                @elseif ($booking->status === \App\Enums\BookingStatus::Confirmed && $remaining > 0)
                    <div class="c-next-strip c-next-turf tnum">
                        <x-icon name="check-circle" class="c-ico-sm" />
                        <div>Jadwal kamu aman. Sisa {{ rupiah($remaining) }} dibayar sebelum main, lewat QRIS di sini atau tunai di tempat.</div>
                    </div>
                @elseif ($booking->status === \App\Enums\BookingStatus::Confirmed)
                    <div class="c-next-strip c-next-turf">
                        <x-icon name="check-circle" class="c-ico-sm" />
                        <div>Jadwal kamu aman dan sudah lunas. Tunjukkan kode booking ke penjaga saat datang.</div>
                    </div>
                @elseif ($booking->status === \App\Enums\BookingStatus::CheckedIn)
                    <div class="c-next-strip c-next-turf">
                        <x-icon name="check-circle" class="c-ico-sm" />
                        <div>Selamat bermain.</div>
                    </div>
                @elseif ($booking->status === \App\Enums\BookingStatus::Cancelled && $rejected && $paid === 0)
                    <div class="c-next-strip c-next-danger">
                        <x-icon name="x-circle" class="c-ico-sm" />
                        <div>
                            <strong>Bukti ditolak:</strong> {{ $rejected->rejection_reason }}.
                            Pesanan dibatalkan dan jamnya dibuka lagi. Kalau uang sudah terkirim, chat penjaga lewat WhatsApp dengan menyebut kode ini.
                        </div>
                    </div>
                @elseif (in_array($booking->status, [\App\Enums\BookingStatus::Cancelled, \App\Enums\BookingStatus::NoShow], true))
                    <div class="c-next-strip c-next-danger">
                        <x-icon name="x-circle" class="c-ico-sm" />
                        <div>
                            Pesanan ini sudah selesai ({{ strtolower($booking->status->label()) }}).
                            @if ($paid > 0) Uang yang sudah dibayar tidak dikembalikan. @endif
                        </div>
                    </div>
                @endif
            </div>

            @if ($canPay)
                <div class="c-tear" aria-hidden="true"><div class="c-tear-line"></div></div>

                <div class="c-ticket-sec">
                    <h2 class="c-panel-title">{{ $paid > 0 ? 'Kirim bukti pelunasan' : 'Kirim bukti pembayaran' }}</h2>
                    <form method="POST" action="{{ route('reservations.pay', $booking) }}" enctype="multipart/form-data" id="pay-form" novalidate>
                        @csrf
                        @if ($paid === 0 && $choice !== null)
                            <input type="hidden" name="amount" value="{{ $dueNow }}">
                            <div class="pay-fixed c-pay-fixed tnum">
                                <div>
                                    <span class="c-pay-fixed-label">{{ $choice === 'lunas' ? 'Bayar lunas' : 'Bayar DP' }}</span>
                                    <strong class="c-pay-fixed-amt">{{ rupiah($dueNow) }}</strong>
                                    <a class="c-pay-switch" href="{{ route('reservations.show', [$booking, 'bayar' => $choice === 'lunas' ? 'dp' : 'lunas']) }}">
                                        Ganti ke {{ $choice === 'lunas' ? 'DP '.rupiah($booking->minimum_dp) : 'lunas '.rupiah($remaining) }}
                                    </a>
                                </div>
                                <button type="button" class="c-copy-btn" data-copy-text="{{ $dueNow }}">
                                    <x-icon name="copy" class="c-ico-xs" />
                                    <span>Salin nominal</span>
                                </button>
                            </div>
                        @elseif ($paid === 0)
                            <fieldset class="c-pay-choice" style="margin-bottom:14px">
                                <legend>Mau bayar DP atau lunas?</legend>
                                <label class="c-pay-opt tnum">
                                    <input type="radio" name="amount" value="{{ $booking->minimum_dp }}" checked>
                                    <span class="c-pay-opt-body">
                                        <strong>Bayar DP</strong>
                                        <small>Sisa {{ rupiah($remaining - $booking->minimum_dp) }} dilunasi sebelum main.</small>
                                    </span>
                                    <span class="c-pay-opt-amt">{{ rupiah($booking->minimum_dp) }}</span>
                                </label>
                                <label class="c-pay-opt tnum">
                                    <input type="radio" name="amount" value="{{ $remaining }}">
                                    <span class="c-pay-opt-body">
                                        <strong>Bayar lunas</strong>
                                        <small>Langsung lunas, tanpa sisa tagihan di tempat.</small>
                                    </span>
                                    <span class="c-pay-opt-amt">{{ rupiah($remaining) }}</span>
                                </label>
                            </fieldset>
                        @else
                            <input type="hidden" name="amount" value="{{ $remaining }}">
                            <div class="pay-fixed c-pay-fixed tnum">
                                <div>
                                    <span class="c-pay-fixed-label">Pelunasan</span>
                                    <strong class="c-pay-fixed-amt">{{ rupiah($remaining) }}</strong>
                                </div>
                                <button type="button" class="c-copy-btn" data-copy-text="{{ $remaining }}">
                                    <x-icon name="copy" class="c-ico-xs" />
                                    <span>Salin nominal</span>
                                </button>
                            </div>
                        @endif

                        <div class="c-qris">
                            <div class="c-qris-top">
                                <div class="c-qris-brand">
                                    <span class="c-qris-tag">QRIS</span>
                                    <strong>Lola Sport Bogor</strong>
                                </div>
                                <span class="c-qris-demo">Simulasi demo</span>
                            </div>
                            <div class="c-qris-body">
                                <div class="c-qris-frame" aria-hidden="true">
                                    <svg viewBox="0 0 29 29" width="76" height="76" aria-hidden="true">
                                        <path fill="currentColor" d="M0 0h7v7H0zM1 1v5h5V1zM2 2h3v3H2zM22 0h7v7h-7zM23 1v5h5V1zM24 2h3v3h-3zM0 22h7v7H0zM1 23v5h5v-5zM2 24h3v3H2z"/>
                                        <path fill="currentColor" d="M9 1h2v2H9zM13 1h3v2h-3zM18 1h2v4h-2zM9 5h4v2H9zM15 5h2v2h-2zM1 9h2v4H1zM5 9h4v2H5zM11 9h2v2h-2zM15 9h4v2h-4zM21 9h2v4h-2zM25 9h3v2h-3zM3 13h4v2H3zM9 13h6v2H9zM17 13h2v4h-2zM23 13h4v2h-4zM1 17h4v2H1zM7 17h4v2H7zM13 17h2v4h-2zM20 17h3v2h-3zM25 17h3v4h-3zM9 21h2v4H9zM13 23h4v2h-4zM19 21h4v2h-4zM19 25h2v3h-2zM23 23h5v2h-5zM25 27h3v2h-3zM11 27h4v2h-4z"/>
                                    </svg>
                                </div>
                                <p>QRIS demo (simulasi, belum terhubung rekening asli). Unggah foto atau PDF bukti bayar di bawah setelah transfer.</p>
                            </div>
                        </div>

                        <div @class(['c-field', 'has-error' => $errors->has('proof')]) id="field-proof">
                            <label for="proof">Bukti pembayaran</label>
                            <div class="c-upload-box" id="c-upload-box">
                                <input id="proof" name="proof" type="file" accept=".jpg,.jpeg,.png,.pdf" required aria-describedby="err-proof">
                                <div class="c-upload-empty" id="c-upload-empty">
                                    <x-icon name="upload" class="c-upload-ico" />
                                    <strong>Pilih foto atau PDF bukti bayar</strong>
                                    <span>Format JPG, PNG, atau PDF · maksimal 2 MB</span>
                                </div>
                                <div class="c-upload-picked" id="c-upload-picked" hidden>
                                    <img class="c-upload-thumb" id="c-upload-thumb" width="48" height="48" alt="Pratinjau bukti bayar" hidden>
                                    <span class="c-upload-picked-ico" id="c-upload-pdf-ico"><x-icon name="file-check" /></span>
                                    <div class="c-upload-picked-meta">
                                        <strong id="c-upload-name"></strong>
                                        <span id="c-upload-size"></span>
                                    </div>
                                </div>
                            </div>
                            <span class="c-field-err" id="err-proof" role="alert" @if (! $errors->has('proof')) hidden @endif>
                                <x-icon name="alert-circle" class="c-ico-xs" />
                                <span>{{ $errors->first('proof') }}</span>
                            </span>
                        </div>

                        <button class="c-btn c-btn-block" type="submit" data-loading-text="Mengirim bukti...">Kirim bukti</button>
                        @if ($paid > 0)
                            {{-- Tunai hanya untuk pelunasan; pembayaran pertama wajib QRIS agar slot aman. --}}
                            <p class="c-foot-note">Sisa ini juga bisa dibayar tunai ke pegawai sebelum main.</p>
                        @endif
                    </form>
                </div>
            @endif
        </article>

        <div class="c-ticket-side">
            <section class="c-panel c-ticket-detail-panel">
                <div class="c-tear c-tear-mobile" aria-hidden="true"><div class="c-tear-line"></div></div>
                <div class="c-panel-sec">
                    <h2 class="c-panel-title">Detail pesanan</h2>
                    <dl class="c-dl tnum">
                        <div class="c-dl-row"><dt>Lapangan</dt><dd>{{ $booking->court->name }}</dd></div>
                        <div class="c-dl-row"><dt>Tanggal</dt><dd>{{ tanggal($booking->starts_at) }}</dd></div>
                        <div class="c-dl-row"><dt>Jam</dt><dd><span class="nowrap">{{ rentang_jam($booking->starts_at, $booking->ends_at) }} WIB</span></dd></div>
                        <div class="c-dl-row"><dt>Pemesan</dt><dd>{{ $booking->customer_name }}</dd></div>
                        <div class="c-dl-row"><dt>Total sewa</dt><dd>{{ rupiah($booking->total) }}</dd></div>
                        <div class="c-dl-row"><dt>Sudah diterima</dt><dd>{{ rupiah($paid) }}</dd></div>
                        <div class="c-dl-row"><dt>Sisa pembayaran</dt><dd>{{ rupiah($remaining) }}</dd></div>
                    </dl>
                </div>

                @if ($booking->payments->isNotEmpty())
                    <div class="c-panel-sec">
                        <h2 class="c-panel-title">Riwayat pembayaran</h2>
                        @php $received = 0; @endphp
                        <ul class="c-pay-list tnum">
                            @foreach ($booking->payments as $payment)
                                <li>
                                    <div>
                                        <strong>{{ $received > 0 ? 'Pelunasan' : ($payment->amount >= $booking->total ? 'Bayar penuh' : 'DP') }} {{ rupiah($payment->amount) }}</strong>
                                        @if ($payment->status === \App\Enums\PaymentStatus::Approved)
                                            @php $received += $payment->amount; @endphp
                                        @endif
                                        <small>{{ $payment->method->label() }} · {{ waktu($payment->reviewed_at ?? $payment->created_at) }}</small>
                                        @if ($payment->rejection_reason)
                                            <small class="c-reject-reason">{{ $payment->rejection_reason }}</small>
                                        @endif
                                    </div>
                                    <span class="badge badge-{{ $payment->status->value }}">{{ $payment->status->label() }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if (($isPending && $booking->payments->isEmpty()) || $showWhatsApp || $booking->status === \App\Enums\BookingStatus::Confirmed || in_array($booking->status, [\App\Enums\BookingStatus::Expired, \App\Enums\BookingStatus::Cancelled, \App\Enums\BookingStatus::NoShow], true))
                    <div class="c-panel-sec c-panel-foot">
                        @if ($booking->status === \App\Enums\BookingStatus::Confirmed)
                            <button type="button"
                                    class="c-btn c-btn-block"
                                    id="btn-save-ics"
                                    style="margin-bottom:10px"
                                    data-code="{{ $booking->code }}"
                                    data-court="{{ $booking->court->name }}"
                                    data-start="{{ $booking->starts_at->utc()->format('Ymd\THis\Z') }}"
                                    data-end="{{ $booking->ends_at->utc()->format('Ymd\THis\Z') }}">
                                <x-icon name="calendar" class="c-ico-sm" />
                                Simpan ke kalender
                            </button>
                        @endif

                        @if ($isPending && $booking->payments->isEmpty())
                            <form method="POST" action="{{ route('reservations.cancel', $booking) }}" id="cancel-form">
                                @csrf
                                <button class="c-btn c-btn-danger-outline c-btn-block" type="submit" id="btn-cancel-open">Batalkan pesanan</button>
                                <div class="c-cancel-confirm" id="cancel-confirm-box" hidden role="region" aria-label="Konfirmasi pembatalan pesanan">
                                    <p>Batalkan pesanan <strong>{{ $booking->code }}</strong>? Jam ini akan langsung dibuka lagi untuk orang lain.</p>
                                    <div class="c-cancel-actions">
                                        <button type="button" class="c-btn c-btn-outline c-btn-sm" id="btn-cancel-back">Kembali</button>
                                        <button type="submit" class="c-btn c-btn-danger c-btn-sm" id="btn-cancel-yes" data-loading-text="Membatalkan...">Ya, batalkan</button>
                                    </div>
                                </div>
                            </form>
                            <p class="c-foot-note">Salah pilih jam? Batalkan untuk pesan ulang dari jadwal.</p>
                        @endif

                        @if ($showWhatsApp)
                            <a class="c-btn c-btn-wa c-btn-block" href="{{ $whatsApp }}" target="_blank" rel="noopener">
                                <x-icon name="whatsapp" />
                                Tanya lewat WhatsApp
                            </a>
                            <p class="c-foot-note">
                                @if ($booking->status === \App\Enums\BookingStatus::Confirmed)
                                    Mau batal atau pindah jam? Chat penjaga dengan menyebut kode booking.
                                @else
                                    Untuk bertanya. Bukti bayar tetap diunggah di halaman ini.
                                @endif
                            </p>
                        @endif

                        @if (in_array($booking->status, [\App\Enums\BookingStatus::Expired, \App\Enums\BookingStatus::Cancelled, \App\Enums\BookingStatus::NoShow], true))
                            <a class="c-btn c-btn-block" style="margin-top: {{ $showWhatsApp ? '10px' : '0' }}" href="{{ route('schedule') }}">Pesan ulang dari jadwal</a>
                        @endif
                    </div>
                @endif
            </section>
        </div>
    </div>

    <script>
        (function () {
            var el = document.querySelector('.countdown');
            if (el) {
                var deadline = new Date(el.dataset.deadline).getTime();
                function tick() {
                    var left = Math.max(0, Math.floor((deadline - Date.now()) / 1000));
                    el.textContent = left > 0
                        ? '(sisa ' + Math.floor(left / 60) + ':' + String(left % 60).padStart(2, '0') + ')'
                        : '(waktu habis, muat ulang halaman)';
                    if (left > 0) setTimeout(tick, 1000);
                }
                tick();
            }

            document.querySelectorAll('[data-copy-text]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var text = btn.dataset.copyText;
                    var span = btn.querySelector('span');
                    var old = span ? span.textContent : '';
                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        navigator.clipboard.writeText(text).catch(function () {});
                    }
                    if (span) {
                        span.textContent = 'Tersalin';
                        setTimeout(function () { span.textContent = old; }, 1600);
                    }
                });
            });

            // Konfirmasi pembatalan in-app menggantikan dialog confirm() bawaan browser.
            var cancelOpen = document.getElementById('btn-cancel-open');
            var cancelBox = document.getElementById('cancel-confirm-box');
            var cancelBack = document.getElementById('btn-cancel-back');
            if (cancelOpen && cancelBox) {
                function closeCancel(restoreFocus) {
                    if (cancelBox.hidden) return;
                    cancelBox.hidden = true;
                    cancelOpen.hidden = false;
                    if (restoreFocus) cancelOpen.focus();
                }
                cancelOpen.addEventListener('click', function (event) {
                    event.preventDefault();
                    cancelOpen.hidden = true;
                    cancelBox.hidden = false;
                    if (cancelBack) cancelBack.focus();
                });
                if (cancelBack) cancelBack.addEventListener('click', function () { closeCancel(true); });
                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape' && !cancelBox.hidden) closeCancel(true);
                });
            }

            var icsBtn = document.getElementById('btn-save-ics');
            if (icsBtn) {
                icsBtn.addEventListener('click', function () {
                    var lines = [
                        'BEGIN:VCALENDAR',
                        'VERSION:2.0',
                        'PRODID:-//Lola Sport Bogor//Reservasi//ID',
                        'BEGIN:VEVENT',
                        'UID:' + icsBtn.dataset.code + '@lolasport.local',
                        'DTSTART:' + icsBtn.dataset.start,
                        'DTEND:' + icsBtn.dataset.end,
                        'SUMMARY:Main di ' + icsBtn.dataset.court + ' (Lola Sport)',
                        'LOCATION:Lola Sport Bogor',
                        'DESCRIPTION:Kode booking: ' + icsBtn.dataset.code,
                        'END:VEVENT',
                        'END:VCALENDAR'
                    ].join('\r\n');
                    var blob = new Blob([lines], { type: 'text/calendar;charset=utf-8' });
                    var url = URL.createObjectURL(blob);
                    var a = document.createElement('a');
                    a.href = url;
                    a.download = 'lola-sport-' + icsBtn.dataset.code + '.ics';
                    document.body.appendChild(a);
                    a.click();
                    a.remove();
                    setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
                });
            }

            var payForm = document.getElementById('pay-form');
            var fileInput = document.getElementById('proof');
            var fieldProof = document.getElementById('field-proof');
            var errProof = document.getElementById('err-proof');
            var uploadBox = document.getElementById('c-upload-box');
            var uploadEmpty = document.getElementById('c-upload-empty');
            var uploadPicked = document.getElementById('c-upload-picked');
            var uploadThumb = document.getElementById('c-upload-thumb');
            var uploadPdfIco = document.getElementById('c-upload-pdf-ico');
            var uploadName = document.getElementById('c-upload-name');
            var uploadSize = document.getElementById('c-upload-size');
            var thumbUrl = null;

            function setProofErr(msg) {
                if (!fieldProof || !errProof) return;
                fieldProof.classList.toggle('has-error', Boolean(msg));
                errProof.hidden = !msg;
                errProof.querySelector('span').textContent = msg || '';
            }

            if (fileInput && uploadBox) {
                fileInput.addEventListener('change', function () {
                    if (thumbUrl) { URL.revokeObjectURL(thumbUrl); thumbUrl = null; }
                    var file = fileInput.files && fileInput.files[0];
                    if (!file) {
                        uploadBox.classList.remove('has-file');
                        uploadEmpty.hidden = false;
                        uploadPicked.hidden = true;
                        uploadThumb.hidden = true;
                        uploadPdfIco.hidden = false;
                        return;
                    }
                    if (file.size > 2 * 1024 * 1024) {
                        fileInput.value = '';
                        uploadBox.classList.remove('has-file');
                        uploadEmpty.hidden = false;
                        uploadPicked.hidden = true;
                        setProofErr('Ukuran berkas melebihi 2 MB. Pilih berkas yang lebih kecil.');
                        return;
                    }
                    setProofErr('');
                    uploadBox.classList.add('has-file');
                    uploadEmpty.hidden = true;
                    uploadPicked.hidden = false;
                    uploadName.textContent = file.name;
                    var kb = Math.max(1, Math.round(file.size / 1024));
                    uploadSize.textContent = kb + ' KB · siap dikirim (ketuk untuk ganti)';

                    if (file.type && file.type.indexOf('image/') === 0) {
                        thumbUrl = URL.createObjectURL(file);
                        uploadThumb.src = thumbUrl;
                        uploadThumb.hidden = false;
                        uploadPdfIco.hidden = true;
                    } else {
                        uploadThumb.hidden = true;
                        uploadPdfIco.hidden = false;
                    }
                });
            }

            if (payForm && fileInput) {
                payForm.addEventListener('submit', function (event) {
                    if (!fileInput.files || fileInput.files.length === 0) {
                        event.preventDefault();
                        setProofErr('Pilih foto atau PDF bukti pembayaran terlebih dahulu.');
                        fileInput.focus();
                    }
                });
            }
        })();
    </script>
@endsection

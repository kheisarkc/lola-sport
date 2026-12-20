<?php

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

// UC-03, UC-08, UC-09, KF-06, KF-12, KF-13, KNF-05

function sendProof($booking, int $amount, ?UploadedFile $file = null)
{
    return test()->post("/reservasi/{$booking->code}/bayar", [
        'amount' => $amount,
        'paid_before' => $booking->paidAmount(),
        'proof' => $file ?? proofFile(),
    ]);
}

it('stores the proof privately and counts nothing until a staff member approves it', function () {
    $booking = bookAsCustomer(); // total 260.000, DP 130.000

    sendProof($booking, 130000, UploadedFile::fake()->createWithContent('bukti.pdf', "%PDF-1.4\0isi bukti"))
        ->assertSessionHasNoErrors();

    $payment = Payment::query()->firstOrFail();
    expect($payment->proof->bytes())->toBe("%PDF-1.4\0isi bukti")
        ->and($payment->proof->mime)->toBe('application/pdf');
    expect($payment->status)->toBe(PaymentStatus::Pending)
        ->and($booking->refresh()->status)->toBe(BookingStatus::Review)
        ->and($booking->paidAmount())->toBe(0);

    $this->actingAs(staff())->post("/pegawai/pembayaran/{$payment->id}/terima")->assertSessionHasNoErrors();
    expect($booking->refresh()->status)->toBe(BookingStatus::Confirmed)
        ->and($booking->paidAmount())->toBe(130000)
        ->and($booking->paymentLabel())->toBe('DP diterima');
});

it('keeps a booking under review after the hold deadline', function () {
    $booking = bookAsCustomer();
    sendProof($booking, 130000);
    $this->travel(2)->hours();

    $this->get('/?tanggal=2026-11-12');
    expect($booking->refresh()->status)->toBe(BookingStatus::Review);
});

it('enforces minimum DP, exact settlement and no overpayment', function () {
    $booking = bookAsCustomer();

    sendProof($booking, 129999)->assertSessionHasErrors('aturan');
    sendProof($booking, 260001)->assertSessionHasErrors('aturan');
    sendProof($booking, 130000)->assertSessionHasNoErrors();
    sendProof($booking, 130000)->assertSessionHasErrors('aturan'); // masih ada yang menunggu

    $this->actingAs(staff())->post('/pegawai/pembayaran/'.Payment::query()->first()->id.'/terima');
    auth()->logout();

    sendProof($booking, 100000)->assertSessionHasErrors('aturan');
    sendProof($booking, 130000)->assertSessionHasNoErrors();
});

it('accepts full payment at once', function () {
    $booking = bookAsCustomer();
    sendProof($booking, 260000);
    $this->actingAs(staff())->post('/pegawai/pembayaran/'.Payment::query()->first()->id.'/terima');

    expect($booking->refresh()->paymentLabel())->toBe('Lunas');
});

it('validates the proof file type and size', function () {
    $booking = bookAsCustomer();

    sendProof($booking, 130000, UploadedFile::fake()->create('jahat.html', 1, 'text/html'))->assertSessionHasErrors('proof');
    sendProof($booking, 130000, UploadedFile::fake()->create('besar.pdf', 2100, 'application/pdf'))->assertSessionHasErrors('proof');
    sendProof($booking, 130000, UploadedFile::fake()->create('bukti.pdf', 50, 'application/pdf'))->assertSessionHasNoErrors();
});

it('cannot approve the same proof twice', function () {
    $booking = bookAsCustomer();
    sendProof($booking, 130000);
    $payment = Payment::query()->firstOrFail();

    $this->actingAs(staff());
    $this->post("/pegawai/pembayaran/{$payment->id}/terima")->assertSessionHasNoErrors();
    $this->post("/pegawai/pembayaran/{$payment->id}/terima")->assertSessionHasErrors('aturan');
    expect($booking->paidAmount())->toBe(130000);
});

it('requires a reason to reject and cancels the booking when the first DP proof is rejected', function () {
    $booking = bookAsCustomer();
    sendProof($booking, 130000);
    $payment = Payment::query()->firstOrFail();
    $this->travel(20)->minutes();

    $this->actingAs(staff());
    $this->post("/pegawai/pembayaran/{$payment->id}/tolak", ['reason' => ''])->assertSessionHasErrors('reason');
    $this->post("/pegawai/pembayaran/{$payment->id}/tolak", ['reason' => 'Nominal tidak ada di mutasi'])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success', 'Bukti ditolak. Pesanan dibatalkan dan jamnya tersedia kembali.');

    expect($payment->refresh()->status)->toBe(PaymentStatus::Rejected)
        ->and($booking->refresh()->status)->toBe(BookingStatus::Cancelled)
        ->and($booking->note)->toBe('Bukti DP ditolak: Nominal tidak ada di mutasi');
});

it('keeps a confirmed booking confirmed when a settlement proof is rejected', function () {
    $booking = bookAsCustomer();
    approveWebDp($booking);
    auth()->logout();
    sendProof($booking, 130000);

    $settlement = Payment::query()->where('status', PaymentStatus::Pending)->firstOrFail();
    $this->actingAs(staff())->post("/pegawai/pembayaran/{$settlement->id}/tolak", ['reason' => 'Bukti buram'])
        ->assertSessionHas('success', 'Bukti ditolak. Pelanggan bisa mengirim ulang.');

    expect($booking->refresh()->status)->toBe(BookingStatus::Confirmed)
        ->and($booking->paidAmount())->toBe(130000);
});

it('rejects a stale DP form while allowing a new settlement of the same amount', function (string $method) {
    $booking = staffBooking();
    $url = "/pegawai/reservasi/{$booking->code}/tunai";
    $input = ['amount' => 130000, 'cara' => $method, 'paid_before' => 0];
    $this->actingAs(staff())->post($url, $input)->assertSessionHasNoErrors();
    $this->post($url, $input)->assertSessionHasErrors('aturan');
    expect($booking->fresh()->remainingAmount())->toBe(130000);

    $this->get("/pegawai/reservasi/{$booking->code}")->assertSee('name="paid_before" value="130000"', false);
    $this->post($url, [...$input, 'paid_before' => 130000])->assertSessionHasNoErrors();
    expect($booking->fresh()->remainingAmount())->toBe(0);
})->with(['tunai', 'qris']);

it('does not turn a stale proof form into a second payment after approval', function () {
    $booking = bookAsCustomer();
    sendProof($booking, 130000);
    $payment = $booking->payments()->firstOrFail();
    $this->actingAs(staff())->post("/pegawai/pembayaran/{$payment->id}/terima")->assertSessionHasNoErrors();
    auth()->logout();

    $this->post("/reservasi/{$booking->code}/bayar", [
        'amount' => 130000, 'paid_before' => 0, 'proof' => proofFile(),
    ])->assertSessionHasErrors('aturan');
    expect($booking->payments()->count())->toBe(1);
    $this->get("/reservasi/{$booking->code}")->assertSee('name="paid_before" value="130000"', false);
});

it('opens legacy private proofs only for staff and returns 404 if missing', function () {
    $booking = bookAsCustomer();
    $payment = $booking->payments()->create([
        'amount' => 130000, 'method' => 'qris', 'status' => PaymentStatus::Pending, 'proof_path' => 'proofs/old.pdf',
    ]);
    $url = "/pegawai/pembayaran/{$payment->id}/bukti";
    $this->actingAs(staff())->get($url)->assertNotFound();
    Storage::disk('local')->put('proofs/old.pdf', '%PDF-1.4 old proof');
    $this->actingAs(owner())->get($url)->assertForbidden();
    $this->actingAs(staff())->get($url)->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertStreamedContent('%PDF-1.4 old proof');
    Storage::disk('local')->put('other.pdf', '%PDF-1.4 other');
    $payment->update(['proof_path' => 'other.pdf']);
    $this->get($url)->assertNotFound();
});

it('requires verified QRIS proof before any counter payment on a web booking', function () {
    $booking = bookAsCustomer();
    $url = "/pegawai/reservasi/{$booking->code}";
    $this->actingAs(staff())->get($url)->assertOk()
        ->assertSee('bukti QRIS')->assertDontSee($url.'/tunai')->assertDontSee('Pelanggan bayar langsung di tempat');

    foreach (['tunai', 'qris'] as $method) {
        foreach ([$booking->minimum_dp, $booking->total] as $amount) {
            $this->post($url.'/tunai', ['amount' => $amount, 'cara' => $method])->assertSessionHasErrors('aturan');
        }
    }
    $this->post($url.'/tunai', ['amount' => 130000, 'paid_before' => 130000])->assertSessionHasErrors('aturan');
    expect($booking->refresh()->status)->toBe(BookingStatus::Pending)
        ->and($booking->payments()->count())->toBe(0)
        ->and($booking->paidAmount())->toBe(0);
});

it('allows counter settlement after web DP verification only', function (string $method) {
    $booking = bookAsCustomer();
    sendProof($booking, 130000)->assertSessionHasNoErrors();
    $payment = $booking->payments()->firstOrFail();
    $url = "/pegawai/reservasi/{$booking->code}/tunai";
    $this->actingAs(staff())->post($url, ['amount' => 130000, 'cara' => $method])->assertSessionHasErrors('aturan');
    $this->post("/pegawai/pembayaran/{$payment->id}/terima")->assertSessionHasNoErrors();
    $this->post($url, ['amount' => 130000, 'cara' => $method, 'paid_before' => 130000])->assertSessionHasNoErrors();
    expect($booking->refresh()->remainingAmount())->toBe(0)
        ->and($booking->payments()->count())->toBe(2);
})->with(['tunai', 'qris']);

it('records cash immediately as received money', function () {
    $booking = staffBooking();
    $this->actingAs(staff());

    $this->post("/pegawai/reservasi/{$booking->code}/tunai", ['amount' => 50000])->assertSessionHasErrors('aturan');
    $this->post("/pegawai/reservasi/{$booking->code}/tunai", ['amount' => 260000])->assertSessionHasNoErrors();
    $this->post("/pegawai/reservasi/{$booking->code}/tunai", ['amount' => 1])->assertSessionHasErrors('aturan');

    $cash = Payment::query()->firstOrFail();
    expect($cash->status)->toBe(PaymentStatus::Approved)
        ->and($cash->reviewed_at)->not->toBeNull()
        ->and($booking->refresh()->paymentLabel())->toBe('Lunas');
});

it('shows proof files only to staff', function () {
    $booking = bookAsCustomer();
    sendProof($booking, 130000);
    $payment = Payment::query()->firstOrFail();

    $this->get("/pegawai/pembayaran/{$payment->id}/bukti")->assertRedirect('/masuk');
    $this->actingAs(owner())->get("/pegawai/pembayaran/{$payment->id}/bukti")->assertForbidden();
    $this->actingAs(staff())->get("/pegawai/pembayaran/{$payment->id}/bukti")
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');
});

it('refuses payments for expired reservations', function () {
    $booking = bookAsCustomer();
    $this->travel(30)->minutes();

    sendProof($booking, 130000)->assertSessionHasErrors('aturan');
    expect($booking->refresh()->status)->toBe(BookingStatus::Expired);
});

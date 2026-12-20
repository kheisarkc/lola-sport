<?php

use Database\Seeders\DatabaseSeeder;

// T-01: setelah keluar, tombol Kembali dapat menyimpan ulang tujuan dari akun sebelumnya.
it('discards a previous role destination after logout and login', function (string $previous, string $path, string $next, string $home) {
    $this->actingAs($previous === 'pegawai' ? staff() : owner());
    $this->get($path)->assertOk();
    $this->post('/keluar')->assertRedirect('/masuk');
    $this->get($path)->assertRedirect('/masuk')->assertSessionHas('url.intended', url($path));

    $this->post('/masuk', ['email' => $next.'@lola.test', 'password' => DatabaseSeeder::DEMO_PASSWORD])
        ->assertRedirect($home)
        ->assertSessionMissing('url.intended');

    $this->get($home)->assertOk();
    $this->get($path)->assertForbidden();
})->with([
    ['pegawai', '/pegawai/lainnya', 'pemilik', '/pemilik'],
    ['pemilik', '/pemilik/transaksi', 'pegawai', '/pegawai'],
    ['pegawai', '/pegawai', 'pemilik', '/pemilik'],
    ['pemilik', '/pemilik', 'pegawai', '/pegawai'],
]);

it('opens the proof queue when switching from owner to staff with a pending proof', function () {
    $booking = bookAsCustomer();
    $this->post("/reservasi/{$booking->code}/bayar", ['amount' => 130000, 'proof' => proofFile()])
        ->assertSessionHasNoErrors();

    $this->get('/pemilik/lapangan')->assertRedirect('/masuk');
    $this->post('/masuk', ['email' => staff()->email, 'password' => DatabaseSeeder::DEMO_PASSWORD])
        ->assertRedirect('/pegawai/verifikasi')
        ->assertSessionMissing('url.intended');
    $this->get('/pegawai/verifikasi')->assertOk()->assertSee($booking->code);
});

it('preserves an intended page available to the signed-in role', function (string $role, string $path) {
    $this->get($path)->assertRedirect('/masuk');
    $this->post('/masuk', ['email' => $role.'@lola.test', 'password' => DatabaseSeeder::DEMO_PASSWORD])
        ->assertRedirect($path)
        ->assertSessionMissing('url.intended');
    $this->get($path)->assertOk();
})->with([
    ['pegawai', '/pegawai?tanggal=2026-11-11'],
    ['pemilik', '/pemilik/transaksi?cara=tunai'],
    ['pegawai', '/akun'],
    ['pemilik', '/akun'],
]);

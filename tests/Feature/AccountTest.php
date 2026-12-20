<?php

use App\Enums\UserRole;
use App\Models\AuditEvent;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

// Kelola akun penjaga oleh pemilik, Akun saya, dan perintah lola:pemilik.

function createStaffAsOwner(string $name = 'Budi Penjaga', string $email = 'budi@lola.test'): array
{
    $response = test()->actingAs(owner())->post('/pemilik/akun', ['name' => $name, 'email' => $email]);
    $response->assertRedirect('/pemilik/akun');

    return [User::query()->where('email', strtolower(trim($email)))->firstOrFail(), session('temporary_password')['password']];
}

it('lets the owner add a staff account with a one-time temporary password', function () {
    [$user, $password] = createStaffAsOwner('Budi Penjaga', ' BUDI@Lola.test ');

    expect($user->role)->toBe(UserRole::Staff)
        ->and($user->email)->toBe('budi@lola.test')
        ->and($user->active)->toBeTrue()
        ->and($user->must_change_password)->toBeTrue()
        ->and($password)->toMatch('/^[A-Z0-9]{4}-[A-Z0-9]{4}$/');

    $this->get('/pemilik/akun')->assertSee($password)->assertSee('Budi Penjaga')->assertSee('Belum ganti kata sandi');
    // Hanya tampil sekali.
    $this->get('/pemilik/akun')->assertDontSee($password);
    expect(AuditEvent::query()->where('action', 'account_created')->value('actor_id'))->toBe(owner()->id);
});

it('forces a new staff member to replace the temporary password before working', function () {
    [$user, $password] = createStaffAsOwner();
    auth()->logout();

    $this->get('/pemilik/transaksi')->assertRedirect('/masuk');
    $this->post('/masuk', ['email' => 'budi@lola.test', 'password' => $password])
        ->assertRedirect('/akun')
        ->assertSessionMissing('url.intended');
    $this->get('/pegawai')->assertRedirect('/akun');
    $this->get('/akun')->assertOk()->assertSee('Buat kata sandi baru')->assertSee('Kata sandi sementara');

    $this->put('/akun/kata-sandi', ['current_password' => 'salah-sekali', 'password' => 'SandiBaru123', 'password_confirmation' => 'SandiBaru123'])
        ->assertSessionHasErrors('current_password');
    $this->put('/akun/kata-sandi', ['current_password' => $password, 'password' => 'pendek', 'password_confirmation' => 'pendek'])
        ->assertSessionHasErrors('password');

    $this->put('/akun/kata-sandi', ['current_password' => $password, 'password' => 'SandiBaru123', 'password_confirmation' => 'SandiBaru123'])
        ->assertRedirect('/pegawai');
    expect($user->refresh()->must_change_password)->toBeFalse();
    $this->get('/pegawai')->assertOk();
});

it('lets the owner edit a staff account and rejects a duplicate email', function () {
    [$user] = createStaffAsOwner();

    $this->put("/pemilik/akun/{$user->id}", ['name' => 'Budi Santoso', 'email' => 'pegawai@lola.test', '_account' => $user->id])
        ->assertSessionHasErrors('email');
    $this->put("/pemilik/akun/{$user->id}", ['name' => 'Budi Santoso', 'email' => 'budi.s@lola.test', '_account' => $user->id])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->name)->toBe('Budi Santoso')->and($user->email)->toBe('budi.s@lola.test');
});

it('resets a forgotten staff password to a new temporary one', function () {
    [$user, $first] = createStaffAsOwner();
    $this->post("/pemilik/akun/{$user->id}/reset-sandi")->assertRedirect('/pemilik/akun');
    $second = session('temporary_password')['password'];
    auth()->logout();

    expect($second)->not->toBe($first);
    $this->post('/masuk', ['email' => 'budi@lola.test', 'password' => $first])->assertSessionHasErrors('email');
    $this->post('/masuk', ['email' => 'budi@lola.test', 'password' => $second])->assertRedirect('/akun');
});

it('deactivates instead of deleting: no login, active session ends, name stays in history', function () {
    $staff = staff();
    $booking = counterBooking();
    $this->actingAs($staff)->post("/pegawai/reservasi/{$booking->code}/tunai", ['amount' => 130000]);

    $this->actingAs(owner())->post("/pemilik/akun/{$staff->id}/status")->assertRedirect('/pemilik/akun');
    expect($staff->refresh()->active)->toBeFalse();

    // Masih login di HP penjaga: langsung keluar.
    $this->actingAs($staff)->get('/pegawai')->assertRedirect('/masuk');
    $this->assertGuest();

    $this->post('/masuk', ['email' => 'pegawai@lola.test', 'password' => DatabaseSeeder::DEMO_PASSWORD])
        ->assertSessionHasErrors(['email' => 'Akun ini sudah dinonaktifkan. Hubungi pemilik Lola Sport.']);
    $this->assertGuest();

    // Riwayat pesanan tetap menyebut nama penjaga.
    $this->actingAs(owner())->get('/pemilik/transaksi')->assertSee('Pegawai Demo');

    $this->post("/pemilik/akun/{$staff->id}/status");
    expect($staff->refresh()->active)->toBeTrue();
});

it('keeps account management for the owner only and never touches owner accounts', function () {
    $this->actingAs(staff())->get('/pemilik/akun')->assertForbidden();
    $this->actingAs(staff())->post('/pemilik/akun', ['name' => 'X', 'email' => 'x@lola.test'])->assertForbidden();

    $owner = owner();
    $this->actingAs($owner)->post("/pemilik/akun/{$owner->id}/status")->assertNotFound();
    $this->actingAs($owner)->post("/pemilik/akun/{$owner->id}/reset-sandi")->assertNotFound();
    expect($owner->refresh()->active)->toBeTrue();
});

it('lets staff change their own name but not their login email', function () {
    $staff = staff();
    $this->actingAs($staff)->get('/akun')->assertOk()->assertSee('Email hanya bisa diubah pemilik');

    $this->put('/akun', ['name' => 'Pegawai Baru', 'email' => 'iseng@lola.test'])->assertSessionHasNoErrors();
    expect($staff->refresh()->name)->toBe('Pegawai Baru')->and($staff->email)->toBe('pegawai@lola.test');
});

it('creates the owner account from the command line, or resets its password', function () {
    $this->artisan('lola:pemilik', ['email' => 'ica@lolasport.test', '--nama' => 'Ica'])
        ->expectsOutputToContain('Akun pemilik dibuat.')
        ->assertSuccessful();

    $owner = User::query()->where('email', 'ica@lolasport.test')->firstOrFail();
    expect($owner->isOwner())->toBeTrue()->and($owner->must_change_password)->toBeTrue();

    $this->artisan('lola:pemilik', ['email' => 'ica@lolasport.test'])->expectsOutputToContain('Kata sandi pemilik direset.')->assertSuccessful();
    $this->artisan('lola:pemilik', ['email' => 'pegawai@lola.test'])->assertFailed();
    expect(staff()->refresh()->isStaff())->toBeTrue();
});

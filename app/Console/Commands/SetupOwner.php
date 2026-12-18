<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Akun pemilik dibuat saat serah terima, bukan lewat web (tidak ada pendaftaran umum).
 * Dipakai juga bila pemilik lupa kata sandi: akunnya mendapat kata sandi sementara baru.
 */
class SetupOwner extends Command
{
    protected $signature = 'lola:pemilik {email : Email untuk login pemilik} {--nama=Pemilik Lola Sport : Nama yang tampil}';

    protected $description = 'Buat akun pemilik atau reset kata sandinya, lalu tampilkan kata sandi sementara';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));
        if (Validator::make(['email' => $email], ['email' => ['required', 'email']])->fails()) {
            $this->error('Email tidak valid.');

            return self::FAILURE;
        }

        $user = User::query()->where('email', $email)->first();
        if ($user !== null && ! $user->isOwner()) {
            $this->error('Email ini dipakai akun penjaga. Pakai email lain untuk pemilik.');

            return self::FAILURE;
        }

        $password = User::temporaryPassword();
        $created = $user === null;
        $user ??= new User(['email' => $email, 'name' => (string) $this->option('nama'), 'role' => UserRole::Owner]);
        $user->fill(['password' => $password, 'active' => true, 'must_change_password' => true])->save();

        $this->info($created ? 'Akun pemilik dibuat.' : 'Kata sandi pemilik direset.');
        $this->line('Email                : '.$user->email);
        $this->line('Kata sandi sementara : '.$password);
        $this->line('Berikan langsung ke pemilik. Kata sandi ini wajib diganti saat login pertama.');

        return self::SUCCESS;
    }
}

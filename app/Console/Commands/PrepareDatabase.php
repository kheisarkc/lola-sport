<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Dijalankan setiap container Vercel menyala: migrasi, lalu data awal bila database masih kosong.
 * Beberapa container bisa menyala bersamaan, jadi pekerjaan dijaga advisory lock PostgreSQL.
 */
class PrepareDatabase extends Command
{
    protected $signature = 'lola:siapkan-database';

    protected $description = 'Migrasi database dan isi data awal bila masih kosong (aman dijalankan berulang)';

    private const LOCK_KEY = 728301;

    public function handle(): int
    {
        DB::select('select pg_advisory_lock(?)', [self::LOCK_KEY]);
        try {
            $this->call('migrate', ['--force' => true]);

            if (! User::query()->exists()) {
                $this->call('db:seed', ['--force' => true]);
            }
        } finally {
            DB::select('select pg_advisory_unlock(?)', [self::LOCK_KEY]);
        }

        return self::SUCCESS;
    }
}

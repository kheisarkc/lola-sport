<?php

namespace App\Support;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * Pesanan yang boleh dibuka pelanggan di browser ini (tanpa akun, KF-03).
 *
 * Hak akses dicatat di session dan juga di cookie terenkripsi yang bertahan lebih lama
 * dari session, supaya pelanggan yang kembali beberapa jam atau hari kemudian tidak perlu
 * mengetik ulang kode booking. Isi cookie dienkripsi Laravel sehingga tidak bisa dipalsukan.
 */
class BookingAccess
{
    public const SESSION_KEY = 'reservasi_saya';

    public const COOKIE = 'lola_pesanan';

    /** Reservasi paling jauh 30 hari ke depan, ditambah jeda setelah tanggal main. */
    private const COOKIE_DAYS = 45;

    /** Cukup untuk beberapa pesanan sekaligus tanpa cookie membengkak. */
    private const MAX_CODES = 10;

    /**
     * @return list<string>
     */
    public static function codes(Request $request): array
    {
        $fromCookie = json_decode((string) $request->cookie(self::COOKIE, ''), true);
        $fromCookie = is_array($fromCookie) ? array_filter($fromCookie, 'is_string') : [];

        return array_values(array_unique([
            ...$request->session()->get(self::SESSION_KEY, []),
            ...$fromCookie,
        ]));
    }

    public static function grant(Request $request, Booking $booking): void
    {
        $codes = array_values(array_unique([...self::codes($request), $booking->code]));
        $codes = array_slice($codes, -self::MAX_CODES);

        $request->session()->put(self::SESSION_KEY, $codes);
        // Cookie::make: httpOnly dan SameSite mengikuti config/session.php.
        Cookie::queue(Cookie::make(self::COOKIE, (string) json_encode($codes), self::COOKIE_DAYS * 24 * 60));
    }

    public static function allows(Request $request, Booking $booking): bool
    {
        return ! $booking->isBlock() && in_array($booking->code, self::codes($request), true);
    }

    /**
     * Pesanan di browser ini yang belum selesai, supaya pelanggan bisa melanjutkan
     * pembayaran atau melihat kodenya lagi.
     *
     * @return Collection<int, Booking>
     */
    public static function openBookings(Request $request): Collection
    {
        $codes = self::codes($request);
        if ($codes === []) {
            return new Collection;
        }

        return Booking::query()
            ->with('court')
            ->whereIn('code', $codes)
            ->whereIn('status', BookingStatus::active())
            ->where('ends_at', '>', now())
            ->orderBy('starts_at')
            ->get()
            ->reject(fn (Booking $booking) => $booking->status === BookingStatus::Pending && $booking->expires_at->isPast())
            ->values();
    }
}

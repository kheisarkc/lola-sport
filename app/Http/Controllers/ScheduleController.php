<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\ScheduleBoard;
use App\Support\BookingAccess;
use App\Support\OperatingHours;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * UC-01: pelanggan melihat ketersediaan jadwal tanpa login.
 */
class ScheduleController extends Controller
{
    public function index(Request $request, ScheduleBoard $board): View
    {
        $date = $this->chosenDate($request);
        $slots = $board->forDate($date);

        return view('schedule.index', [
            'date' => $date,
            'board' => $slots,
            // Pesanan di browser ini yang belum selesai, supaya bisa dilanjutkan atau dilihat kodenya.
            'myBookings' => BookingAccess::openBookings($request),
            'setting' => Setting::current(),
            'firstDate' => OperatingHours::today(),
            'lastDate' => OperatingHours::lastBookableDate(),
        ]);
    }

    /**
     * Tanggal di luar hari ini sampai 30 hari ke depan dikembalikan ke hari ini.
     */
    private function chosenDate(Request $request): CarbonImmutable
    {
        $today = OperatingHours::today();
        $input = $request->query('tanggal');
        if (! is_string($input) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $input)) {
            return $today;
        }
        $date = CarbonImmutable::parse($input)->startOfDay();

        return $date->between($today, OperatingHours::lastBookableDate()) ? $date : $today;
    }
}

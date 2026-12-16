<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Room;
use App\Services\AvailabilityService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, AvailabilityService $availability)
    {
        $user = $request->user();
        $isStaff = $user->hasRole(UserRole::Admin, UserRole::Kepsek);

        $scope = fn () => Booking::query()
            ->when(! $isStaff, fn ($q) => $q->where('user_id', $user->id));

        $stats = [
            'pending' => $scope()->where('status', BookingStatus::Pending->value)->count(),
            'approved' => $scope()->where('status', BookingStatus::Approved->value)->count(),
            'rejected' => $scope()->where('status', BookingStatus::Rejected->value)->count(),
            'rooms_available' => $this->roomsAvailableNow($availability),
        ];

        $recentBookings = $scope()
            ->with(['room', 'organization'])
            ->latest()
            ->take(5)
            ->get();

        return view('dashboard', compact('stats', 'recentBookings'));
    }

    private function roomsAvailableNow(AvailabilityService $availability): int
    {
        $tz = config('siperan.timezone');
        $now = now($tz);
        $date = $now->toDateString();
        $open = config('siperan.operating_hours.start');
        $close = config('siperan.operating_hours.end');

        // Di luar jam operasional, pakai seluruh jam operasional sebagai acuan.
        $start = $now->format('H:i') >= $open && $now->format('H:i') < $close ? $now->format('H:i') : $open;
        $end = $close;

        return Room::where('is_active', true)->get()
            ->filter(fn (Room $r) => $availability->roomStatus($r, $date, $start, $end)['color'] === 'green')
            ->count();
    }
}
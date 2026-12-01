<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\VerifyBookingRequest;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class VerificationController extends Controller
{
    public function index()
    {
        $bookings = Booking::with(['room', 'organization', 'user'])
            ->where('status', BookingStatus::Pending->value)
            ->oldest()
            ->paginate(10);

        return view('admin.verifications.index', compact('bookings'));
    }

    public function show(Booking $booking)
    {
        Gate::authorize('verify', $booking);

        $booking->load(['room', 'organization', 'user', 'facilities', 'processor']);

        return view('admin.verifications.show', compact('booking'));
    }

    public function approve(Booking $booking, BookingService $service): RedirectResponse
    {
        Gate::authorize('verify', $booking);

        $service->approve($booking, auth()->user());

        return redirect()->route('admin.verifications.index')
            ->with('success', 'Pengajuan disetujui.');
    }

    public function reject(VerifyBookingRequest $request, Booking $booking, BookingService $service): RedirectResponse
    {
        $service->reject($booking, $request->user(), $request->validated('reject_reason'));

        return redirect()->route('admin.verifications.index')
            ->with('success', 'Pengajuan ditolak.');
    }
}
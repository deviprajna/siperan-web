<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\Room;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    public function create()
    {
        Gate::authorize('create', Booking::class);

        $organizations = auth()->user()->organizationsForBooking();
        $rooms = Room::where('is_active', true)->orderBy('name')->get();
        $facilities = Facility::orderBy('name')->get(['id', 'name', 'stock']);
        $rules = [
            'open' => config('siperan.operating_hours.start'),
            'close' => config('siperan.operating_hours.end'),
            'min_days_before' => config('siperan.min_days_before'),
            'max_duration_hours' => config('siperan.max_duration_hours'),
        ];

        return view('bookings.create', compact('organizations', 'rooms', 'facilities', 'rules'));
    }

    public function store(StoreBookingRequest $request, BookingService $service): RedirectResponse
    {
        $data = $request->validated();

        $path = $request->file('letter_file')->store(config('siperan.letter.directory'), 'public');
        $data['letter_file'] = $path;

        try {
            $service->create($request->user(), $data, $request->input('facilities', []));
        } catch (ValidationException $e) {
            Storage::disk('public')->delete($path);

            throw $e;
        }

        // TODO: ganti ke bookings.index setelah method index dibuat
        return redirect()->route('monitoring.index')
            ->with('success', 'Pengajuan berhasil dikirim dan menunggu verifikasi admin.');
    }
}
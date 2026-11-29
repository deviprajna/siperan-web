<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\Room;
use App\Services\BookingService;
use Illuminate\Http\Request;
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

        return redirect()->route('bookings.index')
            ->with('success', 'Pengajuan berhasil dikirim dan menunggu verifikasi admin.');
    }
    
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Booking::class);

        $bookings = Booking::with(['room', 'organization'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate(10);

        return view('bookings.index', compact('bookings'));
    }

    public function show(Booking $booking)
    {
        Gate::authorize('view', $booking);

        $booking->load(['room', 'organization', 'user', 'facilities', 'processor']);

        return view('bookings.show', compact('booking'));
    }

    public function cancel(Booking $booking, BookingService $service): RedirectResponse
    {
        Gate::authorize('cancel', $booking);

        $service->cancel($booking);

        return back()->with('success', 'Pengajuan berhasil dibatalkan.');
    }

    public function letter(Booking $booking)
    {
        Gate::authorize('viewLetter', $booking);

        abort_unless($booking->letter_file && Storage::disk('public')->exists($booking->letter_file), 404);

        return Storage::disk('public')->response($booking->letter_file);
    }
}
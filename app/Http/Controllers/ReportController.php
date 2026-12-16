<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'status' => ['nullable', 'in:'.implode(',', array_column(BookingStatus::cases(), 'value'))],
            'room_id' => ['nullable', 'integer'],
        ]);

        $filters = [
            'from' => $request->query('from'),
            'to' => $request->query('to'),
            'status' => $request->query('status'),
            'room_id' => $request->query('room_id'),
        ];

        $query = Booking::query()
            ->when($filters['from'], fn ($q, $v) => $q->whereDate('booking_date', '>=', $v))
            ->when($filters['to'], fn ($q, $v) => $q->whereDate('booking_date', '<=', $v))
            ->when($filters['room_id'], fn ($q, $v) => $q->where('room_id', $v));

        $counts = (clone $query)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $summary = [
            'total' => $counts->sum(),
            'approved' => (int) ($counts[BookingStatus::Approved->value] ?? 0),
            'rejected' => (int) ($counts[BookingStatus::Rejected->value] ?? 0),
            'cancelled' => (int) ($counts[BookingStatus::Cancelled->value] ?? 0),
            'pending' => (int) ($counts[BookingStatus::Pending->value] ?? 0),
        ];

        $bookings = $query
            ->when($filters['status'], fn ($q, $v) => $q->where('status', $v))
            ->with(['room', 'organization', 'user'])
            ->latest('booking_date')
            ->paginate(15)
            ->withQueryString();

        return view('reports.index', compact('summary', 'bookings', 'filters'));
    }
}
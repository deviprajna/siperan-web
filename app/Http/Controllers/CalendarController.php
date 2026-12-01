<?php

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Models\BlockedDate;
use App\Models\Booking;
use App\Models\ClassSchedule;
use App\Models\Room;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CalendarController extends Controller
{
    public function index()
    {
        $rooms = Room::where('is_active', true)->orderBy('name')->get();

        return view('calendar.index', compact('rooms'));
    }

    public function events(Request $request): JsonResponse
    {
        $data = $request->validate([
            'start' => ['required', 'date'],
            'end' => ['required', 'date'],
            'room_id' => ['nullable', 'integer'],
        ]);

        $tz = config('siperan.timezone');
        $start = Carbon::parse($data['start'], $tz)->startOfDay();
        $end = Carbon::parse($data['end'], $tz)->startOfDay();
        $roomId = $data['room_id'] ?? null;

        return response()->json(array_merge(
            $this->bookingEvents($start, $end, $roomId),
            $this->classEvents($start, $end, $roomId),
            $this->blockedEvents($start, $end, $roomId),
        ));
    }

    private function bookingEvents(Carbon $start, Carbon $end, ?int $roomId): array
    {
        return Booking::with(['room', 'organization'])
            ->whereIn('status', [BookingStatus::Pending->value, BookingStatus::Approved->value])
            ->whereDate('booking_date', '>=', $start->toDateString())
            ->whereDate('booking_date', '<=', $end->toDateString())
            ->when($roomId, fn ($q) => $q->where('room_id', $roomId))
            ->get()
            ->map(fn (Booking $b) => [
                'id' => 'booking-'.$b->id,
                'title' => $b->event_name,
                'start' => $b->booking_date->toDateString().'T'.substr($b->start_time, 0, 5).':00',
                'end' => $b->booking_date->toDateString().'T'.substr($b->end_time, 0, 5).':00',
                'extendedProps' => [
                    'type' => 'booking',
                    'status' => $b->status->value,
                    'status_label' => $b->status->label(),
                    'room_code' => $b->room->code,
                    'room_name' => $b->room->name,
                    'organization' => $b->organization?->name,
                ],
            ])->all();
    }

    private function classEvents(Carbon $start, Carbon $end, ?int $roomId): array
    {
        $schedules = ClassSchedule::with('room')
            ->when($roomId, fn ($q) => $q->where('room_id', $roomId))
            ->get();

        $events = [];

        for ($day = $start->copy(); $day->lte($end); $day->addDay()) {
            foreach ($schedules->where('day_of_week', $day->dayOfWeekIso) as $c) {
                $date = $day->toDateString();

                $events[] = [
                    'id' => 'class-'.$c->id.'-'.$date,
                    'title' => $c->class_name.' - '.$c->subject,
                    'start' => $date.'T'.substr($c->start_time, 0, 5).':00',
                    'end' => $date.'T'.substr($c->end_time, 0, 5).':00',
                    'extendedProps' => [
                        'type' => 'class',
                        'status' => 'kbm',
                        'status_label' => 'Jadwal KBM',
                        'room_code' => $c->room->code,
                        'room_name' => $c->room->name,
                    ],
                ];
            }
        }

        return $events;
    }

    private function blockedEvents(Carbon $start, Carbon $end, ?int $roomId): array
    {
        return BlockedDate::with('room')
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->when($roomId, fn ($q) => $q->where(fn ($w) => $w->where('room_id', $roomId)->orWhereNull('room_id')))
            ->get()
            ->map(fn (BlockedDate $b) => [
                'id' => 'blocked-'.$b->id,
                'title' => $b->reason,
                'start' => $b->start_date->toDateString(),
                'end' => $b->end_date->copy()->addDay()->toDateString(),
                'allDay' => true,
                'extendedProps' => [
                    'type' => 'blocked',
                    'status' => 'blocked',
                    'status_label' => 'Diblokir',
                    'room_code' => $b->room?->code,
                    'room_name' => $b->room?->name,
                ],
            ])->all();
    }
}
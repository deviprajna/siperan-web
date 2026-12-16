<?php

namespace App\Http\Controllers;

use App\Enums\RoomType;
use App\Models\Room;
use App\Services\AvailabilityService;
use Illuminate\Http\Request;

class MonitoringController extends Controller
{
    public function index(Request $request, AvailabilityService $availability)
    {
        $request->validate([
            'type' => ['nullable', 'string'],
            'min_capacity' => ['nullable', 'integer', 'min:1'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i', 'after:start_time'],
        ]);

        $filters = [
            'type' => $request->query('type'),
            'min_capacity' => $request->query('min_capacity'),
            'date' => $request->query('date', now(config('siperan.timezone'))->toDateString()),
            'start_time' => $request->query('start_time', config('siperan.operating_hours.start')),
            'end_time' => $request->query('end_time', config('siperan.operating_hours.end')),
        ];

        $rooms = Room::query()
            ->when($filters['type'], fn ($q, $type) => $q->where('type', $type))
            ->when($filters['min_capacity'], fn ($q, $min) => $q->where('capacity', '>=', $min))
            ->orderBy('name')
            ->get()
            ->map(function (Room $room) use ($availability, $filters) {
                $status = $availability->roomStatus(
                    $room,
                    $filters['date'],
                    $filters['start_time'],
                    $filters['end_time']
                );

                return [
                    'id' => $room->id,
                    'code' => $room->code,
                    'name' => $room->name,
                    'type' => $room->type->value,
                    'type_label' => $this->typeLabel($room->type),
                    'location' => $room->location,
                    'capacity' => $room->capacity,
                    'status_color' => $status['color'],
                    'status_label' => $status['label'],
                    'status_note' => $status['note'],
                ];
            });

        $roomTypes = collect(RoomType::cases())
            ->mapWithKeys(fn (RoomType $type) => [$type->value => $this->typeLabel($type)])
            ->all();

        return view('monitoring.index', compact('rooms', 'filters', 'roomTypes'));
    }

    private function typeLabel(RoomType $type): string
    {
        return method_exists($type, 'label')
            ? $type->label()
            : ucfirst(str_replace('_', ' ', $type->value));
    }
}
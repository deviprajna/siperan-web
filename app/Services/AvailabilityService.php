<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Room;
use Carbon\Carbon;

class AvailabilityService
{
    public function roomStatus(Room $room, string $date, ?string $start = null, ?string $end = null): array
    {
        $start ??= config('siperan.operating_hours.start');
        $end ??= config('siperan.operating_hours.end');

        $blocked = $this->blockedDateFor($room, $date);

        if (! $room->is_active) {
            return $this->result('gray', 'Nonaktif', 'Ruangan tidak aktif');
        }

        if ($blocked) {
            return $this->result('gray', 'Diblokir', $blocked->reason);
        }

        $class = $this->classScheduleFor($room, $date, $start, $end);

        if ($class) {
            return $this->result('red', 'Jadwal KBM', $class->class_name.' - '.$class->subject);
        }

        $booking = $this->bookingFor($room, $date, $start, $end);

        if ($booking) {
            $label = $booking->status === BookingStatus::Approved ? 'Dipinjam' : 'Menunggu';

            return $this->result('yellow', $label, $booking->event_name);
        }

        return $this->result('green', 'Tersedia', null);
    }

    public function isBookable(Room $room, string $date, string $start, string $end): bool
    {
        $color = $this->roomStatus($room, $date, $start, $end)['color'];

        if (in_array($color, ['gray', 'red'], true)) {
            return false;
        }

        $booking = $this->bookingFor($room, $date, $start, $end);

        return ! ($booking && $booking->status === BookingStatus::Approved);
    }

    public function overlaps(string $newStart, string $newEnd, string $oldStart, string $oldEnd): bool
    {
        return $this->toMinutes($newStart) < $this->toMinutes($oldEnd)
            && $this->toMinutes($newEnd) > $this->toMinutes($oldStart);
    }

    private function blockedDateFor(Room $room, string $date)
    {
        return $room->blockedDates()
            ->orWhereNull('room_id')
            ->get()
            ->first(fn ($b) => $b->start_date->toDateString() <= $date
                && $b->end_date->toDateString() >= $date);
    }

    private function classScheduleFor(Room $room, string $date, string $start, string $end)
    {
        $day = Carbon::parse($date)->dayOfWeekIso;

        return $room->classSchedules()
            ->where('day_of_week', $day)
            ->get()
            ->first(fn ($c) => $this->overlaps($start, $end, $c->start_time, $c->end_time));
    }

    private function bookingFor(Room $room, string $date, string $start, string $end)
    {
        return $room->bookings()
            ->whereDate('booking_date', $date)
            ->whereIn('status', [BookingStatus::Approved->value, BookingStatus::Pending->value])
            ->get()
            ->filter(fn ($b) => $this->overlaps($start, $end, $b->start_time, $b->end_time))
            ->sortBy(fn ($b) => $b->status === BookingStatus::Approved ? 0 : 1)
            ->first();
    }

    private function result(string $color, string $label, ?string $note): array
    {
        return ['color' => $color, 'label' => $label, 'note' => $note];
    }

    private function toMinutes(string $time): int
    {
        [$hour, $minute] = array_map('intval', explode(':', $time));

        return $hour * 60 + $minute;
    }
}
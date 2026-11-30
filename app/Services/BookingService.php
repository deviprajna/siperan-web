<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function __construct(private AvailabilityService $availability)
    {
    }

    public function create(User $user, array $data, array $facilities = []): Booking
    {
        return DB::transaction(function () use ($user, $data, $facilities) {
            $room = Room::whereKey($data['room_id'])->lockForUpdate()->firstOrFail();

            $this->ensureBookable($room, $data['booking_date'], $data['start_time'], $data['end_time']);

            $booking = Booking::create([
                'user_id' => $user->id,
                'organization_id' => $data['organization_id'] ?? null,
                'room_id' => $room->id,
                'booking_date' => $data['booking_date'],
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'event_name' => $data['event_name'],
                'purpose' => $data['purpose'],
                'participants' => $data['participants'] ?? null,
                'letter_file' => $data['letter_file'] ?? null,
                'status' => BookingStatus::Pending,
            ]);

            foreach ($facilities as $facilityId => $quantity) {
                if ((int) $quantity > 0) {
                    $booking->facilities()->attach($facilityId, ['quantity' => (int) $quantity]);
                }
            }

            return $booking;
        });
    }

    public function approve(Booking $booking, User $admin): Booking
    {
        return DB::transaction(function () use ($booking, $admin) {
            $room = Room::whereKey($booking->room_id)->lockForUpdate()->firstOrFail();

            $this->ensurePending($booking);
            $this->ensureBookable(
                $room,
                $booking->booking_date->toDateString(),
                $booking->start_time,
                $booking->end_time
            );

            return $this->process($booking, $admin, BookingStatus::Approved);
        });
    }

    public function reject(Booking $booking, User $admin, string $reason): Booking
    {
        $this->ensurePending($booking);

        return $this->process($booking, $admin, BookingStatus::Rejected, $reason);
    }

    public function cancel(Booking $booking): Booking
    {
        if (! in_array($booking->status, [BookingStatus::Pending, BookingStatus::Approved], true)) {
            throw ValidationException::withMessages(['status' => 'Pengajuan ini tidak bisa dibatalkan.']);
        }

        $booking->update(['status' => BookingStatus::Cancelled]);

        return $booking;
    }

    public function expireStalePending(): int
    {
        $cutoff = now(config('siperan.timezone'))->subDays(config('siperan.pending_expiry_days'));
        $days = config('siperan.pending_expiry_days');

        return Booking::where('status', BookingStatus::Pending->value)
            ->where('created_at', '<=', $cutoff)
            ->update([
                'status' => BookingStatus::Rejected->value,
                'reject_reason' => "Pengajuan kedaluwarsa karena tidak diproses admin dalam {$days} hari.",
                'processed_by' => null,
                'processed_at' => now(config('siperan.timezone')),
            ]);
    }

    private function process(Booking $booking, User $admin, BookingStatus $status, ?string $reason = null): Booking
    {
        $booking->update([
            'status' => $status,
            'reject_reason' => $reason,
            'processed_by' => $admin->id,
            'processed_at' => now(config('siperan.timezone')),
        ]);

        return $booking;
    }

    private function ensurePending(Booking $booking): void
    {
        if ($booking->status !== BookingStatus::Pending) {
            throw ValidationException::withMessages(['status' => 'Pengajuan ini sudah diproses.']);
        }
    }

    private function ensureBookable(Room $room, string $date, string $start, string $end): void
    {
        if (! $this->availability->isBookable($room, $date, $start, $end)) {
            throw ValidationException::withMessages([
                'room_id' => 'Ruangan tidak tersedia pada tanggal dan jam tersebut.',
            ]);
        }
    }
}
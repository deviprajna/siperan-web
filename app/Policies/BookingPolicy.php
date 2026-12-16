<?php

namespace App\Policies;

use App\Enums\BookingStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Booking $booking): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::Kepsek)
            || $booking->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->canSubmitBooking();
    }

    public function cancel(User $user, Booking $booking): bool
    {
        return $booking->user_id === $user->id
            && in_array($booking->status, [BookingStatus::Pending, BookingStatus::Approved], true);
    }

    public function verify(User $user, Booking $booking): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function viewLetter(User $user, Booking $booking): bool
    {
        return $user->hasRole(UserRole::Admin) || $booking->user_id === $user->id;
    }
}
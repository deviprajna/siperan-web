<?php

namespace App\Services;

class AvailabilityService
{
    public function overlaps(string $newStart, string $newEnd, string $oldStart, string $oldEnd): bool
    {
        return $this->toMinutes($newStart) < $this->toMinutes($oldEnd)
            && $this->toMinutes($newEnd) > $this->toMinutes($oldStart);
    }

    private function toMinutes(string $time): int
    {
        [$hour, $minute] = array_map('intval', explode(':', $time));

        return $hour * 60 + $minute;
    }
}
<?php

namespace App\Models;

use App\Enums\OrganizationPosition;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'identity_number', 'email', 'password', 'phone', 'role', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    public function advisedOrganizations(): HasMany
    {
        return $this->hasMany(Organization::class, 'advisor_id');
    }

    public function organizationMemberships(): HasMany
    {
        return $this->hasMany(OrganizationMember::class);
    }

    public function organizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class, 'organization_members')
            ->withPivot(['position', 'period_start', 'period_end', 'is_active'])
            ->withTimestamps();
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function processedBookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'processed_by');
    }

    public function hasRole(UserRole|string ...$roles): bool
    {
        foreach ($roles as $role) {
            $expected = $role instanceof UserRole ? $role : UserRole::tryFrom($role);
            if ($expected !== null && $this->role === $expected) {
                return true;
            }
        }

        return false;
    }

    public function isActiveOfficer(): bool
    {
        return $this->organizationMemberships()
            ->where('is_active', true)
            ->whereIn('position', [
                OrganizationPosition::Ketua->value,
                OrganizationPosition::Wakil->value,
                OrganizationPosition::Sekretaris->value,
                OrganizationPosition::Bendahara->value,
            ])
            ->where(function (Builder $query): void {
                $query->whereNull('period_end')
                    ->orWhereDate('period_end', '>=', now()->toDateString());
            })
            ->whereHas('organization', fn (Builder $query) => $query->where('is_active', true))
            ->exists();
    }

    public function canSubmitBooking(): bool
    {
        return $this->hasRole(UserRole::Siswa, UserRole::Guru);
    }

    /**
     * @return Collection<int, Organization>
     */
    public function organizationsForBooking(): Collection
    {
        $eligiblePositions = array_map(
            fn (OrganizationPosition $position): string => $position->value,
            array_filter(
                OrganizationPosition::cases(),
                fn (OrganizationPosition $position): bool => $position->canSubmitBooking(),
            ),
        );

        return $this->organizations()
            ->where('organizations.is_active', true)
            ->wherePivot('is_active', true)
            ->wherePivotIn('position', $eligiblePositions)
            ->where(function (Builder $query): void {
                $query->whereNull('organization_members.period_end')
                    ->orWhereDate('organization_members.period_end', '>=', now()->toDateString());
            })
            ->get();
    }
}

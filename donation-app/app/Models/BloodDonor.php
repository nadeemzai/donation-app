<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\BloodGroup;
use Database\Factories\BloodDonorFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A donor on the blood donor register. Written only by BloodDonorService. Holds health data:
 * no automatic change log (the audit log must not hold blood groups); the service logs
 * who did what instead. Removing someone from the register deletes this row.
 *
 * @property int $id
 * @property int $donor_id
 * @property BloodGroup $blood_group
 * @property string $city
 * @property string|null $area
 * @property Carbon|null $last_donated_on
 * @property bool $is_available
 * @property Carbon $consent_at
 * @property string $consent_by
 * @property string|null $consent_note
 * @property Carbon|null $last_contacted_at
 * @property int $contact_count
 * @property string|null $staff_note
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Donor $donor
 */
class BloodDonor extends Model
{
    /** @use HasFactory<BloodDonorFactory> */
    use HasFactory;

    /** Whole blood: at least 3 months (90 days) between donations. */
    public const GAP_DAYS = 90;

    public const BY_WEBSITE = 'website';

    public const BY_APP = 'app';

    public const BY_STAFF = 'staff';

    protected $guarded = ['id'];

    protected $attributes = [
        'is_available' => true,
        'contact_count' => 0,
    ];

    /** Can give blood today (90 days since the last donation, or never donated). */
    public function isEligible(?Carbon $on = null): bool
    {
        $on ??= today();

        return $this->last_donated_on === null || $this->last_donated_on->copy()->addDays(self::GAP_DAYS)->lte($on);
    }

    public function eligibleFrom(): ?Carbon
    {
        return $this->last_donated_on?->copy()->addDays(self::GAP_DAYS);
    }

    /**
     * Available and past the 90-day gap.
     *
     * @param  Builder<BloodDonor>  $query
     * @return Builder<BloodDonor>
     */
    public function scopeReady(Builder $query): Builder
    {
        return $query->where('is_available', true)
            ->where(fn (Builder $q) => $q->whereNull('last_donated_on')->orWhereDate('last_donated_on', '<=', today()->subDays(self::GAP_DAYS)));
    }

    /**
     * @return BelongsTo<Donor, $this>
     */
    public function donor(): BelongsTo
    {
        return $this->belongsTo(Donor::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'blood_group' => BloodGroup::class,
            'last_donated_on' => 'date',
            'is_available' => 'boolean',
            'consent_at' => 'datetime',
            'last_contacted_at' => 'datetime',
            'contact_count' => 'integer',
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\BloodGroup;
use App\Models\BloodDonor;
use App\Models\Donor;
use App\Models\User;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * The blood donor register. The only place registrations change.
 *
 *   save()          → a donor joins (with consent) or updates their details
 *   withdraw()      → leaves the register: the health data is deleted, not archived
 *   markContacted() → staff record that they asked the donor to give
 *
 * Audit entries say who did what, never the blood group (the audit log is seen by more roles).
 */
class BloodDonorService
{
    /**
     * @param  array{blood_group: BloodGroup|string, city: string, area?: string|null, last_donated_on?: string|null, is_available?: bool|null, staff_note?: string|null}  $data
     * @param  string  $by  BloodDonor::BY_WEBSITE | BY_APP | BY_STAFF
     * @param  bool  $consent  required to join; not asked again on updates
     */
    public function save(Donor $donor, array $data, string $by, bool $consent = false, ?string $consentNote = null, ?User $staff = null): BloodDonor
    {
        $group = $data['blood_group'] instanceof BloodGroup ? $data['blood_group'] : BloodGroup::tryFrom((string) $data['blood_group']);
        $city = trim($data['city']);

        if ($group === null) {
            throw new DomainException(__('Choose your blood group.'));
        }

        if ($city === '') {
            throw new DomainException(__('Enter your city.'));
        }

        $lastDonated = filled($data['last_donated_on'] ?? null) ? Carbon::parse((string) $data['last_donated_on'])->startOfDay() : null;

        if ($lastDonated !== null && $lastDonated->isFuture()) {
            throw new DomainException(__('The date of your last donation cannot be in the future.'));
        }

        return DB::transaction(function () use ($donor, $data, $by, $consent, $consentNote, $staff, $group, $city, $lastDonated): BloodDonor {
            $existing = BloodDonor::query()->where('donor_id', $donor->id)->lockForUpdate()->first();
            $joining = $existing === null;

            if ($joining && ! $consent) {
                throw new DomainException(__('Please agree to be contacted for blood donation.'));
            }

            if ($joining && $by === BloodDonor::BY_STAFF && blank($consentNote)) {
                throw new DomainException('Write how the donor agreed (e.g. "Signed form at the camp, 12 Jan").');
            }

            $entry = $existing ?? new BloodDonor([
                'donor_id' => $donor->id,
                'consent_at' => now(),
                'consent_by' => $by,
                'consent_note' => filled($consentNote) ? mb_substr(trim((string) $consentNote), 0, 255) : null,
            ]);

            $entry->fill([
                'blood_group' => $group,
                'city' => mb_substr($city, 0, 100),
                'area' => filled($data['area'] ?? null) ? mb_substr(trim((string) $data['area']), 0, 100) : null,
                'last_donated_on' => $lastDonated?->toDateString(),
                'is_available' => (bool) ($data['is_available'] ?? true),
            ]);

            if ($by === BloodDonor::BY_STAFF && array_key_exists('staff_note', $data)) {
                $entry->staff_note = filled($data['staff_note']) ? trim((string) $data['staff_note']) : null;
            }

            $entry->save();

            activity('audit')->performedOn($donor)->causedBy($staff)->event($joining ? 'blood_donor_joined' : 'blood_donor_updated')
                ->withProperties(['by' => $by])
                ->log($joining ? "{$donor->donor_code} joined the blood donor register ({$by})" : "{$donor->donor_code} updated their blood donor details ({$by})");

            return $entry->refresh();
        });
    }

    /** Leaves the register. The row (with the blood group) is deleted. */
    public function withdraw(BloodDonor $entry, ?User $staff = null, ?string $reason = null): void
    {
        DB::transaction(function () use ($entry, $staff, $reason): void {
            $donor = Donor::withTrashed()->findOrFail($entry->donor_id);
            BloodDonor::query()->whereKey($entry->id)->delete();

            activity('audit')->performedOn($donor)->causedBy($staff)->event('blood_donor_left')
                ->withProperties(array_filter(['by' => $staff !== null ? 'staff' : 'donor', 'reason' => $reason]))
                ->log(($donor->donor_code ?? 'A donor').' left the blood donor register'.($staff !== null ? ' (removed by staff)' : ''));
        });
    }

    /** Staff asked this donor to give blood (by phone / WhatsApp). */
    public function markContacted(BloodDonor $entry, User $staff, string $note): BloodDonor
    {
        $note = trim($note) !== '' ? trim($note) : throw new DomainException('Write what the contact was about (hospital, date, answer).');

        return DB::transaction(function () use ($entry, $staff, $note): BloodDonor {
            $locked = BloodDonor::query()->lockForUpdate()->findOrFail($entry->id);
            $locked->forceFill(['last_contacted_at' => now(), 'contact_count' => $locked->contact_count + 1])->save();

            activity('audit')->performedOn($locked->donor)->causedBy($staff)->event('blood_donor_contacted')
                ->withProperties(['note' => mb_substr($note, 0, 500)])
                ->log("Blood donor {$locked->donor->donor_code} contacted: ".mb_substr($note, 0, 200));

            return $locked;
        });
    }
}

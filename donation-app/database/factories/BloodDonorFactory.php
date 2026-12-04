<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\BloodGroup;
use App\Models\BloodDonor;
use App\Models\Donor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An available donor in Lahore who never gave blood (eligible), registered on the website.
 *
 * @extends Factory<BloodDonor>
 */
class BloodDonorFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'donor_id' => Donor::factory(),
            'blood_group' => BloodGroup::OPositive,
            'city' => 'Lahore',
            'area' => 'Johar Town',
            'last_donated_on' => null,
            'is_available' => true,
            'consent_at' => now(),
            'consent_by' => BloodDonor::BY_WEBSITE,
        ];
    }
}

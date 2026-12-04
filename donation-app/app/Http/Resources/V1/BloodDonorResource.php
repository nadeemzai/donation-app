<?php

declare(strict_types=1);

namespace App\Http\Resources\V1;

use App\Models\BloodDonor;
use App\Support\ApiFormat;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The logged-in donor's own blood donor registration. Staff notes and contact history are
 * never sent to the app.
 *
 * @mixin BloodDonor
 */
class BloodDonorResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var BloodDonor $entry */
        $entry = $this->resource;

        return [
            'blood_group' => $entry->blood_group->value,
            'city' => $entry->city,
            'area' => $entry->area,
            'last_donated_on' => ApiFormat::date($entry->last_donated_on),
            'is_available' => $entry->is_available,
            'can_give_now' => $entry->is_available && $entry->isEligible(),
            'can_give_from' => ApiFormat::date($entry->eligibleFrom()),
            'joined_at' => ApiFormat::time($entry->consent_at),
        ];
    }
}

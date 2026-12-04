<?php

declare(strict_types=1);

namespace App\Filament\Resources\BloodDonors\Pages;

use App\Filament\Resources\BloodDonors\BloodDonorResource;
use App\Models\BloodDonor;
use App\Models\Donor;
use App\Services\BloodDonorService;
use DomainException;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

/** Staff add someone who agreed in person (blood camp, office) — the consent note is required. */
class CreateBloodDonor extends CreateRecord
{
    protected static string $resource = BloodDonorResource::class;

    protected static bool $canCreateAnother = false;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        try {
            $donor = Donor::query()->findOrFail($data['donor_id'] ?? null);

            return app(BloodDonorService::class)->save($donor, [
                'blood_group' => (string) ($data['blood_group'] ?? ''),
                'city' => (string) ($data['city'] ?? ''),
                'area' => is_string($data['area'] ?? null) ? $data['area'] : null,
                'last_donated_on' => is_string($data['last_donated_on'] ?? null) ? $data['last_donated_on'] : null,
                'is_available' => (bool) ($data['is_available'] ?? true),
                'staff_note' => is_string($data['staff_note'] ?? null) ? $data['staff_note'] : null,
            ], BloodDonor::BY_STAFF, (bool) ($data['consent'] ?? false), is_string($data['consent_note'] ?? null) ? $data['consent_note'] : null, BloodDonorResource::currentUser());
        } catch (DomainException $e) {
            Notification::make()->danger()->title('Not saved')->body($e->getMessage())->send();
            $this->halt(shouldRollbackDatabaseTransaction: true);

            throw $e; // not reached — halt() always throws
        }
    }

    protected function getRedirectUrl(): string
    {
        return BloodDonorResource::getUrl('index');
    }
}

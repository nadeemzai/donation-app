<?php

declare(strict_types=1);

namespace App\Filament\Resources\BloodDonors\Pages;

use App\Filament\Resources\BloodDonors\BloodDonorResource;
use App\Models\BloodDonor;
use App\Services\BloodDonorService;
use DomainException;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditBloodDonor extends EditRecord
{
    protected static string $resource = BloodDonorResource::class;

    public function getTitle(): string
    {
        $record = $this->getRecord();

        return $record instanceof BloodDonor ? 'Blood donor · '.$record->donor->name : 'Blood donor';
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [BloodDonorResource::contactAction()];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        assert($record instanceof BloodDonor);

        try {
            return app(BloodDonorService::class)->save($record->donor, [
                'blood_group' => (string) ($data['blood_group'] ?? ''),
                'city' => (string) ($data['city'] ?? ''),
                'area' => is_string($data['area'] ?? null) ? $data['area'] : null,
                'last_donated_on' => is_string($data['last_donated_on'] ?? null) ? $data['last_donated_on'] : null,
                'is_available' => (bool) ($data['is_available'] ?? true),
                'staff_note' => is_string($data['staff_note'] ?? null) ? $data['staff_note'] : null,
            ], BloodDonor::BY_STAFF, staff: BloodDonorResource::currentUser());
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

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\BloodDonorRequest;
use App\Http\Resources\V1\BloodDonorResource;
use App\Models\BloodDonor;
use App\Models\Donor;
use App\Services\BloodDonorService;
use App\Support\ApiResponse;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group Me
 *
 * The logged-in donor's place on the blood donor register.
 *
 * @authenticated
 */
class BloodDonorController extends Controller
{
    public function __construct(private readonly BloodDonorService $register) {}

    /**
     * My blood donor registration
     *
     * `data` is null when the donor has not joined.
     */
    public function show(Request $request): JsonResponse
    {
        $entry = BloodDonor::query()->where('donor_id', $this->donor($request)->id)->first();

        return ApiResponse::success($entry !== null ? BloodDonorResource::make($entry)->resolve($request) : null);
    }

    /**
     * Join or update
     *
     * Joining needs `eligible` and `consent` set to true. Later updates don't.
     */
    public function save(BloodDonorRequest $request): JsonResponse
    {
        $donor = $this->donor($request);
        $joining = ! BloodDonor::query()->where('donor_id', $donor->id)->exists();

        try {
            $entry = $this->register->save($donor, [
                'blood_group' => (string) $request->validated('blood_group'),
                'city' => (string) $request->validated('city'),
                'area' => $request->validated('area'),
                'last_donated_on' => $request->validated('last_donated_on'),
                'is_available' => $request->has('is_available') ? $request->boolean('is_available') : true,
            ], BloodDonor::BY_APP, consent: $request->boolean('consent'));
        } catch (DomainException $e) {
            return ApiResponse::error($e->getMessage(), 422, ['blood_group' => [$e->getMessage()]]);
        }

        return ApiResponse::success(
            BloodDonorResource::make($entry)->resolve($request),
            $joining ? __('Thank you — you are now on our blood donor register.') : __('Your blood donor details are saved.'),
            $joining ? 201 : 200,
        );
    }

    /**
     * Leave the register
     *
     * Deletes the donor's blood details.
     */
    public function withdraw(Request $request): JsonResponse
    {
        $entry = BloodDonor::query()->where('donor_id', $this->donor($request)->id)->first();

        if ($entry !== null) {
            $this->register->withdraw($entry);
        }

        return ApiResponse::success(null, __('You have left the blood donor register and your blood details have been deleted.'));
    }

    private function donor(Request $request): Donor
    {
        $donor = $request->user();
        abort_unless($donor instanceof Donor, 401);

        return $donor;
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Enums\BloodGroup;
use App\Models\BloodDonor;
use App\Models\Donor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BloodDonorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() instanceof Donor;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $donor = $this->user();
        $joining = ! ($donor instanceof Donor && BloodDonor::query()->where('donor_id', $donor->id)->exists());

        return [
            'blood_group' => ['required', Rule::enum(BloodGroup::class)],
            'city' => ['required', 'string', 'max:100'],
            'area' => ['nullable', 'string', 'max:100'],
            'last_donated_on' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today', 'after:1950-01-01'],
            'is_available' => ['sometimes', 'boolean'],
            'eligible' => $joining ? ['accepted'] : ['nullable'],
            'consent' => $joining ? ['accepted'] : ['nullable'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'blood_group.required' => __('Choose your blood group.'),
            'eligible.accepted' => __('Please confirm you can give blood (age, weight and health).'),
            'consent.accepted' => __('Please agree to be contacted for blood donation.'),
            'last_donated_on.before_or_equal' => __('The date of your last donation cannot be in the future.'),
        ];
    }

    /**
     * @return array<string, array{description: string, example: mixed}>
     */
    public function bodyParameters(): array
    {
        return [
            'blood_group' => ['description' => 'One of A+, A-, B+, B-, AB+, AB-, O+, O-.', 'example' => 'B+'],
            'city' => ['description' => 'City where the donor can give blood.', 'example' => 'Lahore'],
            'area' => ['description' => 'Area / neighbourhood (optional).', 'example' => 'Johar Town'],
            'last_donated_on' => ['description' => 'Date of the last blood donation (optional, YYYY-MM-DD).', 'example' => '2026-09-01'],
            'is_available' => ['description' => 'false to pause (not called).', 'example' => true],
            'eligible' => ['description' => 'Joining only: confirms 18–60 years, 50 kg or more, in good health.', 'example' => true],
            'consent' => ['description' => 'Joining only: agrees to be contacted by phone / WhatsApp when blood is needed.', 'example' => true],
        ];
    }
}

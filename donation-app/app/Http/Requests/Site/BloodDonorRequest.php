<?php

declare(strict_types=1);

namespace App\Http\Requests\Site;

use App\Enums\BloodGroup;
use App\Models\BloodDonor;
use App\Models\Donor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Joining or updating the blood donor register from the donor portal. Consent and the
 * health declaration are asked only when joining.
 */
class BloodDonorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('donor') instanceof Donor;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $donor = $this->user('donor');
        $joining = ! ($donor instanceof Donor && BloodDonor::query()->where('donor_id', $donor->id)->exists());

        return [
            'blood_group' => ['required', Rule::enum(BloodGroup::class)],
            'city' => ['required', 'string', 'max:100'],
            'area' => ['nullable', 'string', 'max:100'],
            'last_donated_on' => ['nullable', 'date', 'before_or_equal:today', 'after:1950-01-01'],
            'is_available' => ['boolean'],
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
}

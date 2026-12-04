<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Enums\BloodGroup;
use App\Http\Controllers\Controller;
use App\Http\Requests\Site\BloodDonorRequest;
use App\Models\BloodDonor;
use App\Models\Donor;
use App\Services\BloodDonorService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Blood donor register on the website: a public page explaining it, and the donor's own
 * registration in "My donations" (login by one-time code, like the rest of the portal).
 */
class BloodDonorController extends Controller
{
    public function __construct(private readonly BloodDonorService $register) {}

    /** Public page: what it is and how to join. */
    public function info(Request $request): View
    {
        return view('site.blood-donors', ['loggedIn' => $request->user('donor') instanceof Donor]);
    }

    public function show(Request $request): View
    {
        $donor = $this->donor($request);

        return view('site.donor.blood', [
            'donor' => $donor,
            'entry' => BloodDonor::query()->where('donor_id', $donor->id)->first(),
            'groups' => BloodGroup::options(),
        ]);
    }

    public function save(BloodDonorRequest $request): RedirectResponse
    {
        $donor = $this->donor($request);
        $joining = ! BloodDonor::query()->where('donor_id', $donor->id)->exists();

        try {
            $this->register->save($donor, [
                'blood_group' => (string) $request->validated('blood_group'),
                'city' => (string) $request->validated('city'),
                'area' => $request->validated('area'),
                'last_donated_on' => $request->validated('last_donated_on'),
                'is_available' => $request->boolean('is_available', true),
            ], BloodDonor::BY_WEBSITE, consent: $request->boolean('consent'));
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['blood_group' => $e->getMessage()]);
        }

        return redirect()->route('donor.blood.show')
            ->with('status', $joining ? __('Thank you — you are now on our blood donor register.') : __('Your blood donor details are saved.'));
    }

    public function withdraw(Request $request): RedirectResponse
    {
        $entry = BloodDonor::query()->where('donor_id', $this->donor($request)->id)->first();

        if ($entry !== null) {
            $this->register->withdraw($entry);
        }

        return redirect()->route('donor.blood.show')->with('status', __('You have left the blood donor register and your blood details have been deleted.'));
    }

    private function donor(Request $request): Donor
    {
        $donor = $request->user('donor');
        abort_unless($donor instanceof Donor, 403);

        return $donor;
    }
}

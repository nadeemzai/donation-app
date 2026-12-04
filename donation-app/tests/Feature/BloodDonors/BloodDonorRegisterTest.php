<?php

declare(strict_types=1);

use App\Enums\BloodGroup;
use App\Enums\Role;
use App\Filament\Resources\BloodDonors\Pages\CreateBloodDonor;
use App\Filament\Resources\BloodDonors\Pages\ListBloodDonors;
use App\Models\BloodDonor;
use App\Models\Donor;
use App\Services\BloodDonorService;
use App\Services\DonorMergeService;
use Filament\Actions\Testing\TestAction;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

// Blood donor register: donors join from the website or app with consent; a few staff roles
// find and contact them. Health data — never in the audit log, deleted when a donor leaves.

function joinForm(array $overrides = []): array
{
    return [
        'blood_group' => 'B+', 'city' => 'Lahore', 'area' => 'Johar Town', 'last_donated_on' => '',
        'is_available' => '1', 'eligible' => '1', 'consent' => '1', ...$overrides,
    ];
}

describe('on the website', function () {
    it('shows the public page and sends guests to log in first', function () {
        $this->get('/blood-donors')->assertOk()->assertSee('Become a blood donor')->assertSee('Who can give blood');
        $this->get(route('donor.blood.show'))->assertRedirect(route('donor.login'));
    });

    it('lets a logged-in donor join with consent', function () {
        $donor = Donor::factory()->create(['city' => 'Karachi']);

        $this->actingAs($donor, 'donor')->get(route('donor.blood.show'))->assertOk()->assertSee('Karachi')->assertSee('Join the register');

        $this->actingAs($donor, 'donor')->put(route('donor.blood.save'), joinForm())
            ->assertRedirect(route('donor.blood.show'))
            ->assertSessionHas('status', 'Thank you — you are now on our blood donor register.');

        $entry = $donor->bloodDonor()->sole();
        expect($entry->blood_group)->toBe(BloodGroup::BPositive)
            ->and($entry->consent_by)->toBe(BloodDonor::BY_WEBSITE)
            ->and($entry->consent_at)->not->toBeNull()
            ->and($entry->isEligible())->toBeTrue();
    });

    it('needs consent, the health declaration and a real blood group to join', function () {
        $donor = Donor::factory()->create();

        $this->actingAs($donor, 'donor')->put(route('donor.blood.save'), joinForm(['consent' => '0', 'eligible' => '0', 'blood_group' => 'C+']))
            ->assertSessionHasErrors(['consent', 'eligible', 'blood_group']);

        $this->actingAs($donor, 'donor')->put(route('donor.blood.save'), joinForm(['last_donated_on' => now()->addDay()->toDateString()]))
            ->assertSessionHasErrors('last_donated_on');

        expect(BloodDonor::query()->count())->toBe(0);
    });

    it('updates details without asking for consent again, and can pause', function () {
        $entry = BloodDonor::factory()->create();

        $this->actingAs($entry->donor, 'donor')
            ->put(route('donor.blood.save'), ['blood_group' => 'O+', 'city' => 'Lahore', 'last_donated_on' => now()->subDays(10)->toDateString(), 'is_available' => '0'])
            ->assertSessionHas('status', 'Your blood donor details are saved.');

        $entry->refresh();
        expect($entry->is_available)->toBeFalse()
            ->and($entry->isEligible())->toBeFalse()
            ->and($entry->eligibleFrom()?->toDateString())->toBe(now()->subDays(10)->addDays(90)->toDateString());
    });

    it('deletes the blood details when the donor leaves', function () {
        $entry = BloodDonor::factory()->create();

        $this->actingAs($entry->donor, 'donor')->delete(route('donor.blood.withdraw'))->assertRedirect(route('donor.blood.show'));

        expect(BloodDonor::query()->count())->toBe(0)
            ->and(Activity::query()->where('event', 'blood_donor_left')->exists())->toBeTrue();
    });

    it('never writes the blood group into the audit log', function () {
        $donor = Donor::factory()->create();
        $this->actingAs($donor, 'donor')->put(route('donor.blood.save'), joinForm(['blood_group' => 'AB-']));

        $logged = Activity::query()->where('event', 'like', 'blood_donor_%')->get()
            ->map(fn (Activity $a): string => $a->description.json_encode($a->properties))->implode(' ');

        expect($logged)->not->toBeEmpty()->not->toContain('AB-');
    });

    it('is in Urdu too', function () {
        $donor = Donor::factory()->create();

        $this->get('/lang/ur');
        $this->actingAs($donor, 'donor')->get(route('donor.blood.show'))->assertSee('بلڈ گروپ');
    });
});

describe('in the app', function () {
    it('joins, reads, updates and leaves through the API', function () {
        $donor = Donor::factory()->create();
        Sanctum::actingAs($donor);

        $this->getJson('/api/v1/me/blood-donor')->assertOk()->assertJsonPath('data', null);

        $this->putJson('/api/v1/me/blood-donor', ['blood_group' => 'A-', 'city' => 'Multan'])->assertStatus(422);

        $this->putJson('/api/v1/me/blood-donor', ['blood_group' => 'A-', 'city' => 'Multan', 'eligible' => true, 'consent' => true])
            ->assertCreated()
            ->assertJsonPath('data.blood_group', 'A-')
            ->assertJsonPath('data.can_give_now', true)
            ->assertJsonMissingPath('data.staff_note');

        $this->putJson('/api/v1/me/blood-donor', ['blood_group' => 'A-', 'city' => 'Multan', 'is_available' => false])
            ->assertOk()->assertJsonPath('data.is_available', false);

        expect($donor->bloodDonor()->sole()->consent_by)->toBe(BloodDonor::BY_APP);

        $this->deleteJson('/api/v1/me/blood-donor')->assertOk();
        expect(BloodDonor::query()->count())->toBe(0);
    });
});

describe('for staff', function () {
    it('finds donors of a group in a city who can give now', function () {
        $ready = BloodDonor::factory()->create(['blood_group' => BloodGroup::BPositive, 'city' => 'Lahore']);
        $tooSoon = BloodDonor::factory()->create(['blood_group' => BloodGroup::BPositive, 'city' => 'Lahore', 'last_donated_on' => now()->subDays(30)]);
        $paused = BloodDonor::factory()->create(['blood_group' => BloodGroup::BPositive, 'city' => 'Lahore', 'is_available' => false]);
        $otherGroup = BloodDonor::factory()->create(['blood_group' => BloodGroup::ONegative, 'city' => 'Lahore']);
        $otherCity = BloodDonor::factory()->create(['blood_group' => BloodGroup::BPositive, 'city' => 'Karachi']);

        expect(BloodDonor::query()->ready()->pluck('id')->all())->toEqualCanonicalizing([$ready->id, $otherGroup->id, $otherCity->id]);

        Livewire::actingAs(staffUser(Role::Manager))->test(ListBloodDonors::class)
            ->filterTable('blood_group', ['B+'])
            ->filterTable('city', ['city' => 'lahore'])
            ->filterTable('ready', true)
            ->assertCanSeeTableRecords([$ready])
            ->assertCanNotSeeTableRecords([$tooSoon, $paused, $otherGroup, $otherCity]);
    });

    it('records a contact and removes a donor on request', function () {
        $entry = BloodDonor::factory()->create();

        Livewire::actingAs(staffUser(Role::Manager))->test(ListBloodDonors::class)
            ->callAction(TestAction::make('contact')->table($entry), ['note' => 'B+ for Services Hospital — coming today'])
            ->assertHasNoActionErrors()
            ->callAction(TestAction::make('remove')->table($entry), ['reason' => 'Asked by phone'])
            ->assertHasNoActionErrors();

        expect(Activity::query()->where('event', 'blood_donor_contacted')->exists())->toBeTrue()
            ->and(BloodDonor::query()->count())->toBe(0);
    });

    it('adds someone who agreed in person, with a note on how', function () {
        $donor = Donor::factory()->create();

        Livewire::actingAs(staffUser(Role::Manager))->test(CreateBloodDonor::class)
            ->fillForm(['donor_id' => $donor->id, 'blood_group' => 'O-', 'city' => 'Lahore', 'is_available' => true, 'consent_note' => 'Signed form at the camp', 'consent' => true])
            ->call('create')
            ->assertHasNoFormErrors();

        expect($donor->bloodDonor()->sole())
            ->consent_by->toBe(BloodDonor::BY_STAFF)
            ->consent_note->toBe('Signed form at the camp');
    });

    it('lets field officers look but not change, and keeps everyone else out', function () {
        $entry = BloodDonor::factory()->create();

        Livewire::actingAs(staffUser(Role::FieldOfficer))->test(ListBloodDonors::class)
            ->assertCanSeeTableRecords([$entry])
            ->assertActionHidden(TestAction::make('contact')->table($entry))
            ->assertActionHidden(TestAction::make('remove')->table($entry));

        foreach ([Role::Finance, Role::CampaignManager, Role::Trustee, Role::Auditor] as $role) {
            $this->actingAs(staffUser($role))->get('/admin/blood-donors')->assertForbidden();
        }
    });

    it('moves the registration when duplicate donors are merged', function () {
        $entry = BloodDonor::factory()->create();
        $survivor = Donor::factory()->create();

        app(DonorMergeService::class)->merge($entry->donor, $survivor);

        expect(BloodDonor::query()->sole()->donor_id)->toBe($survivor->id);
    });
});

it('requires consent in the service itself', function () {
    app(BloodDonorService::class)->save(Donor::factory()->create(), ['blood_group' => 'A+', 'city' => 'Lahore'], BloodDonor::BY_WEBSITE);
})->throws(DomainException::class);

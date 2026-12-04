{{-- Donor portal: join / update / leave the blood donor register. --}}
@extends('layouts.site')

@section('title', __('Blood donor'))

@push('head')<meta name="robots" content="noindex">@endpush

@php($joining = $entry === null)
@php($orgName = app(\App\Settings\GeneralSettings::class)->org_name ?: 'Imdaad')

@section('content')
<section class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
    <h1 class="font-display text-3xl font-bold">{{ __('Blood donor') }}</h1>
    <div class="mt-6">@include('site.donor._nav')</div>

    @if ($joining)
        <p class="mt-8 text-ink-700">{{ __('Join our blood donor register. When a patient needs your blood group in your city, we may call you.') }}
            <a href="{{ route('blood-donors') }}" class="font-medium text-brand-700 hover:underline">{{ __('Who can give blood') }}</a></p>
    @else
        <div class="mt-8 rounded-2xl bg-ink-900/[0.03] p-5 text-sm">
            <p class="font-medium">
                {{ __('You are on our blood donor register.') }}
                @if (! $entry->is_available)
                    <span class="ms-2 rounded-full bg-amber-50 px-3 py-1 text-amber-800">{{ __('Paused') }}</span>
                @elseif ($entry->isEligible())
                    <span class="ms-2 rounded-full bg-emerald-50 px-3 py-1 text-emerald-700">{{ __('Can give now') }}</span>
                @else
                    <span class="ms-2 rounded-full bg-sky-50 px-3 py-1 text-sky-800">{{ __('Can give again from :date', ['date' => $entry->eligibleFrom()?->format('d M Y')]) }}</span>
                @endif
            </p>
            <p class="mt-1 text-ink-500">{{ __('Joined on :date', ['date' => $entry->consent_at->format('d M Y')]) }}</p>
        </div>
    @endif

    <form method="POST" action="{{ route('donor.blood.save') }}" class="mt-8 space-y-6">
        @csrf
        @method('PUT')

        <div>
            <label for="blood_group" class="block text-sm font-medium">{{ __('Blood group') }}</label>
            <select id="blood_group" name="blood_group" required class="mt-1 w-full rounded-xl border-ink-900/15 px-4 py-3 focus:border-brand-500 focus:ring-brand-100">
                <option value="">{{ __('Choose') }}</option>
                @foreach ($groups as $value => $label)
                    <option value="{{ $value }}" @selected(old('blood_group', $entry?->blood_group->value) === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @error('blood_group')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
        </div>

        <div class="grid gap-6 sm:grid-cols-2">
            <div>
                <label for="city" class="block text-sm font-medium">{{ __('City') }}</label>
                <input id="city" name="city" type="text" required maxlength="100" value="{{ old('city', $entry->city ?? $donor->city) }}"
                       class="mt-1 w-full rounded-xl border-ink-900/15 px-4 py-3 focus:border-brand-500 focus:ring-brand-100">
                @error('city')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="area" class="block text-sm font-medium">{{ __('Area (optional)') }}</label>
                <input id="area" name="area" type="text" maxlength="100" value="{{ old('area', $entry?->area) }}"
                       class="mt-1 w-full rounded-xl border-ink-900/15 px-4 py-3 focus:border-brand-500 focus:ring-brand-100">
                @error('area')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
            </div>
        </div>

        <div>
            <label for="last_donated_on" class="block text-sm font-medium">{{ __('When did you last give blood? (optional)') }}</label>
            <input id="last_donated_on" name="last_donated_on" type="date" max="{{ today()->toDateString() }}" value="{{ old('last_donated_on', $entry?->last_donated_on?->toDateString()) }}"
                   class="mt-1 w-full rounded-xl border-ink-900/15 px-4 py-3 focus:border-brand-500 focus:ring-brand-100">
            <p class="mt-1 text-xs text-ink-500">{{ __('Leave empty if you have never given blood.') }}</p>
            @error('last_donated_on')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
        </div>

        <div>
            <input type="hidden" name="is_available" value="0">
            <label class="flex items-center gap-3">
                <input type="checkbox" name="is_available" value="1" @checked(old('is_available', $entry->is_available ?? true)) class="rounded border-ink-900/30 text-brand-600 focus:ring-brand-200">
                <span>{{ __('I am available to be called') }}</span>
            </label>
            <p class="mt-1 text-xs text-ink-500">{{ __('Untick to pause — for example while travelling or unwell.') }}</p>
        </div>

        @if ($joining)
            <fieldset class="space-y-3 rounded-2xl border border-ink-900/10 p-5">
                <label class="flex items-start gap-3">
                    <input type="checkbox" name="eligible" value="1" @checked(old('eligible')) class="mt-1 rounded border-ink-900/30 text-brand-600 focus:ring-brand-200">
                    <span>{{ __('I am 18 to 60 years old, weigh at least 50 kg and am in good health.') }}</span>
                </label>
                @error('eligible')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                <label class="flex items-start gap-3">
                    <input type="checkbox" name="consent" value="1" @checked(old('consent')) class="mt-1 rounded border-ink-900/30 text-brand-600 focus:ring-brand-200">
                    <span>{{ __('I agree that :name keeps my blood group and city to contact me by phone or WhatsApp when blood is needed. I can leave at any time.', ['name' => $orgName]) }}</span>
                </label>
                @error('consent')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
            </fieldset>
        @endif

        <button type="submit" class="btn-primary">{{ $joining ? __('Join the register') : __('Save') }}</button>
    </form>

    @unless ($joining)
        <form method="POST" action="{{ route('donor.blood.withdraw') }}" class="mt-10 border-t border-ink-900/10 pt-6"
              onsubmit="return confirm(@js(__('Leave the blood donor register? Your blood details will be deleted.')))">
            @csrf
            @method('DELETE')
            <p class="text-sm text-ink-500">{{ __('You can leave the register at any time. Your blood details will be deleted.') }}</p>
            <button type="submit" class="mt-3 text-sm font-medium text-red-700 hover:underline">{{ __('Leave the register') }}</button>
        </form>
    @endunless
</section>
@endsection

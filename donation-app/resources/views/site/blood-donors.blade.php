{{-- Blood donor register: public page (what it is, how to join). --}}
@extends('layouts.site')

@section('title', __('Become a blood donor'))
@section('description', __('Join our blood donor register. When a patient needs your blood group in your city, we may call you.'))

@section('content')
<section class="bg-brand-50/60">
    <div class="mx-auto max-w-4xl px-4 py-12 sm:px-6 lg:px-8">
        <h1 class="font-display text-3xl font-bold sm:text-4xl">{{ __('Become a blood donor') }}</h1>
        <p class="mt-3 max-w-2xl text-lg text-ink-700">{{ __('Join our blood donor register. When a patient needs your blood group in your city, we may call you.') }}</p>
        <div class="mt-6">
            <a href="{{ route('donor.blood.show') }}" class="btn-primary">{{ $loggedIn ? __('My blood donor details') : __('Register as a blood donor') }}</a>
            @unless ($loggedIn)
                <p class="mt-2 text-sm text-ink-500">{{ __('You log in with your mobile number or email and a one-time code — no password needed.') }}</p>
            @endunless
        </div>
    </div>
</section>

<section class="mx-auto max-w-4xl px-4 py-12 sm:px-6 lg:px-8">
    <div class="grid gap-8 md:grid-cols-2">
        <div>
            <h2 class="font-display text-xl font-semibold">{{ __('Who can give blood') }}</h2>
            <ul class="mt-3 list-disc space-y-1 ps-5 text-ink-700">
                <li>{{ __('Aged 18 to 60') }}</li>
                <li>{{ __('Weight 50 kg or more') }}</li>
                <li>{{ __('In good health on the day') }}</li>
                <li>{{ __('At least 3 months since your last donation') }}</li>
            </ul>
            <p class="mt-3 text-sm text-ink-500">{{ __('The blood bank checks every donor before donation.') }}</p>
        </div>
        <div>
            <h2 class="font-display text-xl font-semibold">{{ __('Your privacy') }}</h2>
            <ul class="mt-3 list-disc space-y-1 ps-5 text-ink-700">
                <li>{{ __('Your blood group is never shown on the website.') }}</li>
                <li>{{ __('Only a few of our staff can see it, to contact you when blood is needed.') }}</li>
                <li>{{ __('You can pause or leave the register at any time; leaving deletes your blood details.') }}</li>
            </ul>
        </div>
    </div>
</section>
@endsection

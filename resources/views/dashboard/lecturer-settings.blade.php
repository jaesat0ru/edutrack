@extends('layouts.lecturer')

@section('title', 'Settings')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/settings.css') }}">
    @include('layouts.partials.settings-layout')
@endpush

@section('content')
    <div class="page-heading"><h1>Settings</h1></div>

    <section class="dashboard-card">
        <h2 class="dashboard-card__title settings-title">Profile</h2>

        <div class="profile-row">
            <div class="profile-fields">
                <label class="field-label" for="settingsEmail">Email</label>
                <input type="email" id="settingsEmail" class="field-input" value="{{ auth()->user()->email }}" placeholder="Enter Email">

                <label class="field-label" for="settingsPassword">Password</label>
                <input type="password" id="settingsPassword" class="field-input" placeholder="••••••••••">

                <label class="field-label" for="settingsInstitution">Institution</label>
                <input type="text" id="settingsInstitution" class="field-input" placeholder="Enter Institution">

                <label class="field-label" for="settingsCourse">Course</label>
                <input type="text" id="settingsCourse" class="field-input" value="{{ auth()->user()->course }}" placeholder="Enter Course">
            </div>

            <div class="profile-picture-block">
                <p class="field-label">Profile Picture</p>
                <svg viewBox="0 0 100 100" class="profile-picture">
                    <circle cx="50" cy="50" r="50" fill="#dcdcdc"></circle>
                    <circle cx="50" cy="38" r="18" fill="#9e9e9e"></circle>
                    <path d="M50 60c-22 0-38 14-38 30v10h76v-10c0-16-16-30-38-30z" fill="#9e9e9e"></path>
                </svg>
                <button type="button" class="btn-edit-picture">Edit</button>
            </div>
        </div>
    </section>

    <section class="dashboard-card">
        <h2 class="dashboard-card__title settings-title">Notifications</h2>
        @foreach ([
            ['Assignment deadline alerts', true],
            ['Plagiarism alerts', true],
            ['Contribution alerts', false],
            ['Academic risk warnings', true],
            ['Email notifications', true],
        ] as [$label, $on])
            <div class="toggle-row">
                <span class="toggle-label">{{ $label }}</span>
                <label class="toggle-switch">
                    <input type="checkbox" @checked($on)>
                    <span class="toggle-slider"></span>
                </label>
            </div>
            @unless ($loop->last)<hr class="toggle-divider">@endunless
        @endforeach
    </section>

    <section class="dashboard-card">
        <h2 class="dashboard-card__title settings-title">Privacy &amp; Security</h2>
        @foreach (['Login activity', 'Data sharing consent', 'Change Password'] as $label)
            <div class="privacy-row"><span class="privacy-label">{{ $label }}</span></div>
            @unless ($loop->last)<hr class="toggle-divider">@endunless
        @endforeach
    </section>
@endsection
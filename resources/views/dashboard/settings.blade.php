@extends('layouts.app')

@section('title', 'Settings - EduTrack')

@section('page-css')
    <link rel="stylesheet" href="{{ asset('css/settings.css') }}">
@endsection

@section('content')

    <h1 class="page-title">Settings</h1>

    {{-- Profile --}}
    <section class="card">
        <h2 class="card__title">Profile</h2>

        <div class="profile-row">
            <div class="profile-fields">
                <label class="field-label" for="settingsEmail">Email</label>
                <input type="email" id="settingsEmail" class="field-input" placeholder="Enter Email">

                <label class="field-label" for="settingsName">Name</label>
                <input type="text" id="settingsName" class="field-input" placeholder="John Doe">

                <label class="field-label" for="settingsStudy">Study</label>
                <input type="text" id="settingsStudy" class="field-input" placeholder="Enter Study">

                <label class="field-label" for="settingsCourse">Course</label>
                <input type="text" id="settingsCourse" class="field-input" placeholder="Enter Course">
            </div>

            <div class="profile-picture-block">
                <p class="field-label">Profile Picture</p>
                {{-- Same blank-person placeholder used in the navbar, just bigger --}}
                <svg viewBox="0 0 100 100" class="profile-picture">
                    <circle cx="50" cy="50" r="50" fill="#dcdcdc"></circle>
                    <circle cx="50" cy="38" r="18" fill="#9e9e9e"></circle>
                    <path d="M50 60c-22 0-38 14-38 30v10h76v-10c0-16-16-30-38-30z" fill="#9e9e9e"></path>
                </svg>
                <button type="button" class="btn-edit-picture">Edit</button>
            </div>
        </div>
    </section>

    {{-- Notifications --}}
    <section class="card">
        <h2 class="card__title">Notifications</h2>


        <div class="toggle-row">
            <span class="toggle-label">Assignment deadline alerts</span>
            <label class="toggle-switch">
                <input type="checkbox" checked>
                <span class="toggle-slider"></span>
            </label>
        </div>
        <hr class="toggle-divider">

        <div class="toggle-row">
            <span class="toggle-label">Plagiarism alerts</span>
            <label class="toggle-switch">
                <input type="checkbox" checked>
                <span class="toggle-slider"></span>
            </label>
        </div>
        <hr class="toggle-divider">

        <div class="toggle-row">
            <span class="toggle-label">Contribution alerts</span>
            <label class="toggle-switch">
                <input type="checkbox">
                <span class="toggle-slider"></span>
            </label>
        </div>
        <hr class="toggle-divider">

        <div class="toggle-row">
            <span class="toggle-label">Academic risk warnings</span>
            <label class="toggle-switch">
                <input type="checkbox" checked>
                <span class="toggle-slider"></span>
            </label>
        </div>
        <hr class="toggle-divider">

        <div class="toggle-row">
            <span class="toggle-label">Email notifications</span>
            <label class="toggle-switch">
                <input type="checkbox" checked>
                <span class="toggle-slider"></span>
            </label>
        </div>
    </section>

    {{-- Privacy & Security --}}
    <section class="card">
        <h2 class="card__title">Privacy &amp; Security</h2>

        <div class="privacy-row">
            <span class="privacy-label">Login activity</span>
        </div>
        <hr class="toggle-divider">

        <div class="privacy-row">
            <span class="privacy-label">Data sharing consent</span>
        </div>
        <hr class="toggle-divider">

        <div class="privacy-row">
            <span class="privacy-label">Change Password</span>
        </div>
    </section>

@endsection
@extends(auth()->user()->role === 'lecturer' ? 'layouts.lecturer-settings' : 'layouts.app')

@section('title', 'Settings - EduTrack')

@section('page-css')
    <link rel="stylesheet" href="{{ asset('css/settings.css') }}">
    <link rel="stylesheet" href="{{ asset('css/settings-alerts.css') }}">
    <link rel="stylesheet" href="{{ asset('css/settings-privacy.css') }}">
    <link rel="stylesheet" href="{{ asset('css/settings-photo.css') }}">
@endsection

@section('content')

    <div class="{{ auth()->user()->role === 'lecturer' ? 'lecturer-settings-page' : '' }}">
    <h1 class="page-title">Settings</h1>

    @if (session('status'))
        <p class="settings-status" role="status">{{ session('status') }}</p>
    @endif

    @if ($errors->any())
        <div class="settings-errors" role="alert">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="card">
        <h2 class="card__title">Profile</h2>

        <div class="profile-row">
            <div class="profile-fields">
                <form method="POST" action="{{ route('settings.profile.update') }}" id="profileDetailsForm">
                    @csrf
                    @method('PUT')

                    <label class="field-label" for="settingsEmail">Email</label>
                    <input type="email" id="settingsEmail" name="email" class="field-input" value="{{ old('email', auth()->user()->email) }}" placeholder="Enter Email" autocomplete="email" required>

                    <label class="field-label" for="settingsName">Name</label>
                    <input type="text" id="settingsName" name="name" class="field-input" value="{{ old('name', auth()->user()->name) }}" placeholder="Name" autocomplete="name" required>

                    <label class="field-label" for="settingsStudy">Institution</label>
                    <input type="text" id="settingsStudy" name="institution" class="field-input" value="{{ old('institution', auth()->user()->institution) }}" placeholder="Enter institution" autocomplete="organization">

                    <label class="field-label" for="settingsCourse">Course</label>
                    <input type="text" id="settingsCourse" name="course" class="field-input" value="{{ old('course', auth()->user()->course) }}" placeholder="Enter course">

                    <label class="field-label" for="settingsPassword">New password</label>
                    <input type="password" id="settingsPassword" name="password" class="field-input" autocomplete="new-password" minlength="8" aria-describedby="passwordHint">
                    <small id="passwordHint">Leave blank to keep your current password. To change it, use at least 8 characters with a letter and a number.</small>

                    <label class="field-label" for="settingsPasswordConfirmation">Confirm new password</label>
                    <input type="password" id="settingsPasswordConfirmation" name="password_confirmation" class="field-input" autocomplete="new-password">

                    <button type="submit" class="btn-save-profile">Save profile</button>
                </form>
            </div>

            <div class="profile-picture-block">
                <p class="field-label">Profile Picture</p>
                @if (auth()->user()->profile_photo_path)
                    <img src="{{ \App\Support\UploadUrl::publicFile(auth()->user()->profile_photo_path) }}" alt="Profile photo" class="profile-picture" id="profilePicturePreview">
                @else
                    <svg viewBox="0 0 100 100" class="profile-picture" id="profilePicturePlaceholder" aria-hidden="true">
                        <circle cx="50" cy="50" r="50" fill="#dcdcdc"></circle>
                        <circle cx="50" cy="38" r="18" fill="#9e9e9e"></circle>
                            <path d="M50 60c-22 0-38 14-38 30v10h76v-10c0-16-16-30-38-30z" fill="#9e9e9e"></path>
                    </svg>
                @endif
                <button type="button" class="btn-edit-picture" id="editProfilePicture">Edit</button>
                @if (auth()->user()->profile_photo_path)
                    <form method="POST" action="{{ route('settings.profile-photo.destroy') }}" onsubmit="return confirm('Remove your profile photo?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-remove-picture">Remove photo</button>
                    </form>
                @endif
            </div>
        </div>
    </section>

    <div class="photo-crop-modal" id="photoCropModal" hidden>
        <div class="photo-crop-dialog" role="dialog" aria-modal="true" aria-labelledby="photoCropTitle">
            <h2 id="photoCropTitle">Adjust profile photo</h2>
            <p>Drag the image to position it inside the circle.</p>
            <canvas id="photoCropCanvas" width="320" height="320"></canvas>
            <div class="photo-crop-actions">
                <button type="button" class="btn-cancel-photo" id="cancelPhotoCrop">Cancel</button>
                <button type="button" class="btn-save-photo" id="savePhotoCrop">Use Photo</button>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('settings.profile-photo.update') }}" enctype="multipart/form-data" id="profilePhotoForm" hidden>
        @csrf
        <input type="file" name="profile_photo" id="profilePhotoInput" accept="image/jpeg,image/png,image/webp">
    </form>

    <section class="card" id="notifications">
        <h2 class="card__title">Notifications</h2>
        <p class="sa-intro">Choose which alerts appear in your History. Changes save as soon as you switch them.</p>

        @php
            $alertSettings = [
                'notify_deadlines' => ['Assignment deadline alerts', 'Every day for the 3 days before a task is due, and when a task becomes overdue.'],
                'notify_plagiarism' => ['Plagiarism alerts', 'When a similarity check finds a match with another group.'],
                'notify_contribution' => ['Contribution alerts', 'When your work is approved or sent back. Team leaders also hear when someone submits work.'],
                'notify_academic_risk' => ['Academic risk warnings', 'When you become At Risk or Need Attention (checked once a day).'],
            ];
        @endphp

        <form method="POST" action="{{ route('settings.alerts.update') }}" id="alertsForm">
            @csrf
            @method('PUT')

            @foreach ($alertSettings as $field => [$label, $help])
                <div class="toggle-row">
                    <span class="toggle-label">{{ $label }}<small class="sa-help">{{ $help }}</small></span>
                    <label class="toggle-switch">
                        {{-- The hidden 0 is sent when the switch is off; a checked switch sends 1 instead. --}}
                        <input type="hidden" name="{{ $field }}" value="0">
                        <input type="checkbox" name="{{ $field }}" value="1" @checked(auth()->user()->{$field}) aria-label="{{ $label }}">
                        <span class="toggle-slider"></span>
                    </label>
                </div>
                <hr class="toggle-divider">
            @endforeach

            <div class="toggle-row">
                <span class="toggle-label">Email notifications<small class="sa-help">Also send your deadline alerts to {{ auth()->user()->email }}. Needs assignment deadline alerts switched on.</small></span>
                <label class="toggle-switch">
                    <input type="hidden" name="email_alerts" value="0">
                    <input type="checkbox" name="email_alerts" value="1" @checked(auth()->user()->email_alerts) aria-label="Email notifications">
                    <span class="toggle-slider"></span>
                </label>
            </div>

            <noscript><button type="submit" class="sa-save">Save notifications</button></noscript>
        </form>
    </section>

    <section class="card">
        <h2 class="card__title">Privacy &amp; Security</h2>

        <details class="privacy-row sp-details" id="loginActivity">
            <summary class="privacy-label">Login activity<small class="sa-help">Where and when your account signed in. If you see something you don't recognise, change your password.</small></summary>
            <div class="sp-body">
                @if (! empty($signedInDevices))
                    <p class="sp-heading">Signed in now</p>
                    <ul class="sp-list">
                        @foreach ($signedInDevices as $device)
                            <li>
                                <span>{{ $device['device'] }} @if ($device['current'])<span class="sp-tag">This device</span>@endif</span>
                                <small>Last active {{ $device['last_active']->format('d M Y, h:i A') }}</small>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <p class="sp-heading">Recent sign-ins (last 14 days)</p>
                @if (empty($loginActivity))
                    <p class="sp-empty">No sign-ins recorded in the last 14 days.</p>
                @else
                    <ul class="sp-list">
                        @foreach ($loginActivity as $entry)
                            <li class="{{ $entry['failed'] ? 'sp-warn' : '' }}">
                                <span>{{ $entry['failed'] ? 'Failed sign-in (wrong password)' : 'Signed in' }}</span>
                                <small>{{ $entry['time']->format('d M Y, h:i A') }}</small>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </details>
        <hr class="toggle-divider">

        <details class="privacy-row sp-details" id="dataSharing">
            <summary class="privacy-label">Data sharing consent<small class="sa-help">Who can see your information in EduTrack.</small></summary>
            <div class="sp-body">
                <ul class="sp-list sp-list--plain">
                    @if (auth()->user()->role === 'lecturer')
                        <li><span><strong>Students in your groups</strong> see your name and the tasks you assign.</span></li>
                        <li><span><strong>The admin</strong> manages your account, subjects and classes, and makes system backups.</span></li>
                        <li><span><strong>Other lecturers</strong> cannot see your workgroups, reports or trends.</span></li>
                    @else
                        <li><span><strong>Your lecturer</strong> sees your tasks, submissions, contribution % and academic status (On Track / Needs Attention / At Risk, which uses your CGPA trend).</span></li>
                        <li><span><strong>Your team leader</strong> sees your tasks, submissions and contribution % in that group, but <strong>not</strong> your CGPA or academic status.</span></li>
                        <li><span><strong>The admin</strong> manages your account, classes and groups, and makes system backups.</span></li>
                        <li><span><strong>Other students and groups</strong> cannot see your data.</span></li>
                    @endif
                </ul>
                <p class="sp-empty">By using EduTrack you agree that this information is used only to monitor group work in your subjects.</p>
            </div>
        </details>
        <hr class="toggle-divider">

        <div class="privacy-row">
                <a class="privacy-label" href="#settingsPassword">Change Password</a>
        </div>
    </section>
    </div>

<script>
    // Notification switches save straight away; the page reloads with a confirmation.
    document.getElementById('alertsForm').addEventListener('change', function () {
        this.submit();
    });

    const editProfilePicture = document.getElementById('editProfilePicture');
    const profilePhotoInput = document.getElementById('profilePhotoInput');
    const photoCropModal = document.getElementById('photoCropModal');
    const photoCropCanvas = document.getElementById('photoCropCanvas');
    const cropContext = photoCropCanvas.getContext('2d');
    const profilePhotoForm = document.getElementById('profilePhotoForm');
    let cropImage;
    let cropScale = 1;
    let cropX = 0;
    let cropY = 0;
    let dragStart;

    editProfilePicture.addEventListener('click', () => profilePhotoInput.click());

    profilePhotoInput.addEventListener('change', function () {
        const file = this.files[0];
        if (!file) return;

        const reader = new window.FileReader();
        reader.onload = event => {
            cropImage = new window.Image();
            cropImage.onload = () => {
                cropScale = Math.max(320 / cropImage.width, 320 / cropImage.height);
                cropX = (320 - cropImage.width * cropScale) / 2;
                cropY = (320 - cropImage.height * cropScale) / 2;
                drawCropImage();
                photoCropModal.hidden = false;
            };
            cropImage.src = event.target.result;
        };
        reader.readAsDataURL(file);
    });

    function drawCropImage() {
        cropContext.clearRect(0, 0, 320, 320);
        cropContext.fillStyle = '#111';
        cropContext.fillRect(0, 0, 320, 320);
        cropContext.drawImage(cropImage, cropX, cropY, cropImage.width * cropScale, cropImage.height * cropScale);
        cropContext.strokeStyle = '#fff';
        cropContext.lineWidth = 3;
        cropContext.beginPath();
        cropContext.arc(160, 160, 157, 0, Math.PI * 2);
        cropContext.stroke();
    }

    photoCropCanvas.addEventListener('pointerdown', event => {
        photoCropCanvas.setPointerCapture(event.pointerId);
        dragStart = { x: event.clientX - cropX, y: event.clientY - cropY };
    });

    photoCropCanvas.addEventListener('pointermove', event => {
        if (!dragStart) return;
        cropX = event.clientX - dragStart.x;
        cropY = event.clientY - dragStart.y;
        drawCropImage();
    });

    photoCropCanvas.addEventListener('pointerup', () => { dragStart = null; });
    document.getElementById('cancelPhotoCrop').addEventListener('click', () => {
        photoCropModal.hidden = true;
        profilePhotoInput.value = '';
    });
    document.getElementById('savePhotoCrop').addEventListener('click', () => {
        photoCropCanvas.toBlob(blob => {
            const croppedFile = new window.File([blob], 'profile-photo.jpg', { type: 'image/jpeg' });
            const transfer = new window.DataTransfer();
            transfer.items.add(croppedFile);
            profilePhotoInput.files = transfer.files;
            photoCropModal.hidden = true;
            profilePhotoForm.hidden = false;
            profilePhotoForm.submit();
        }, 'image/jpeg', 0.9);
    });
</script>

@endsection
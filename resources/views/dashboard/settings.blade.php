@extends(auth()->user()->role === 'lecturer' ? 'layouts.lecturer-settings' : 'layouts.app')

@section('title', 'Settings - EduTrack')

@section('page-css')
    <link rel="stylesheet" href="{{ asset('css/settings.css') }}">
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
                    <small id="passwordHint">Leave blank to keep your current password. Use at least 8 characters to change it.</small>

                    <label class="field-label" for="settingsPasswordConfirmation">Confirm new password</label>
                    <input type="password" id="settingsPasswordConfirmation" name="password_confirmation" class="field-input" autocomplete="new-password">

                    <button type="submit" class="btn-save-profile">Save profile</button>
                </form>
            </div>

            <div class="profile-picture-block">
                <p class="field-label">Profile Picture</p>
                @if (auth()->user()->profile_photo_path)
                    <img src="{{ Storage::disk(config('filesystems.uploads_public'))->url(auth()->user()->profile_photo_path) }}" alt="Profile photo" class="profile-picture" id="profilePicturePreview">
                @else
                    <svg viewBox="0 0 100 100" class="profile-picture" id="profilePicturePlaceholder" aria-hidden="true">
                        <circle cx="50" cy="50" r="50" fill="#dcdcdc"></circle>
                        <circle cx="50" cy="38" r="18" fill="#9e9e9e"></circle>
                            <path d="M50 60c-22 0-38 14-38 30v10h76v-10c0-16-16-30-38-30z" fill="#9e9e9e"></path>
                    </svg>
                @endif
                <button type="button" class="btn-edit-picture" id="editProfilePicture">Edit</button>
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
                <a class="privacy-label" href="#settingsPassword">Change Password</a>
        </div>
    </section>
    </div>

<script>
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
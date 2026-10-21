{{-- Lecturer top bar: the photo uploaded in Settings, or the first letter of the name when there is none. --}}
@if (auth()->user()?->profile_photo_path)
    <img src="{{ \App\Support\UploadUrl::publicFile(auth()->user()->profile_photo_path) }}" alt="" class="user-avatar" style="object-fit: cover;">
@else
    <span class="user-avatar" aria-hidden="true">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
@endif

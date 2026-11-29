{{-- Profile photo, or the first letter of the name when there is no photo. --}}
@php
    $avatarSize = $size ?? 'md';
    $avatarName = data_get($user, 'name') ?? '?';
    $avatarPhoto = data_get($user, 'profile_photo_path');
    $avatarId = data_get($user, 'id') ?? 0;
@endphp
@if ($avatarPhoto)
    <img src="{{ \App\Support\UploadUrl::publicFile($avatarPhoto) }}" alt="" class="admin-avatar admin-avatar--{{ $avatarSize }}" loading="lazy">
@else
    <span class="admin-avatar admin-avatar--{{ $avatarSize }} admin-avatar--c{{ $avatarId % 6 }}" aria-hidden="true">{{ mb_strtoupper(mb_substr($avatarName, 0, 1)) }}</span>
@endif

{{-- Profile photo, or the first letter of the name when there is no photo. --}}
@php
    $avatarSize = $size ?? 'md';
    $avatarName = $user?->name ?? '?';
@endphp
@if ($user?->profile_photo_path)
    <img src="{{ \App\Support\UploadUrl::publicFile($user->profile_photo_path) }}" alt="" class="admin-avatar admin-avatar--{{ $avatarSize }}" loading="lazy">
@else
    <span class="admin-avatar admin-avatar--{{ $avatarSize }} admin-avatar--c{{ ($user?->id ?? 0) % 6 }}" aria-hidden="true">{{ mb_strtoupper(mb_substr($avatarName, 0, 1)) }}</span>
@endif

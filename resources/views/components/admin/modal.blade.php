@props(['id', 'title', 'wide' => false])

{{-- Pop-up used by the admin pages; same look as the lecturer's Add Task modal. --}}
<div class="admin-modal" id="{{ $id }}" hidden>
    <div class="admin-modal__dialog {{ $wide ? 'admin-modal__dialog--wide' : '' }}" role="dialog" aria-modal="true" aria-labelledby="{{ $id }}-title">
        <button type="button" class="admin-modal__close" data-modal-close aria-label="Close">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
        </button>
        <h2 class="admin-modal__title" id="{{ $id }}-title">{{ $title }}</h2>
        {{ $slot }}
    </div>
</div>

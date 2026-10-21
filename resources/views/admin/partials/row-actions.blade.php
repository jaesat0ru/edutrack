{{-- Round edit / delete buttons, same as the dashboard's user table. --}}
<div class="admin-icon-actions">
    <button type="button" class="admin-icon-btn admin-icon-btn--edit" data-modal-open="{{ $editModal }}" aria-label="Edit {{ $label }}" title="Edit">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 19h3.5L18 9.5 14.5 6 5 15.5V19ZM13 7.5l3.5 3.5"/></svg>
    </button>
    <form method="POST" action="{{ $deleteUrl }}" onsubmit="return confirm(@js($confirm))">
        @csrf @method('DELETE')
        <button type="submit" class="admin-icon-btn admin-icon-btn--delete" aria-label="Delete {{ $label }}" title="Delete">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 8l8 8M16 8l-8 8"/></svg>
        </button>
    </form>
</div>

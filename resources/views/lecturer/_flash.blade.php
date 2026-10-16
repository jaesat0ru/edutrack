{{-- Success, warning and validation messages for lecturer pages. --}}
@if (session('status'))
    <p class="lc-alert lc-alert--success" role="status">{{ session('status') }}</p>
@endif

@if (session('warning'))
    <p class="lc-alert lc-alert--info" role="status">{{ session('warning') }}</p>
@endif

@if ($errors->any())
    <div class="lc-alert lc-alert--error" role="alert">
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

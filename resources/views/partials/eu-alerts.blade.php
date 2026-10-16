@if (session('success') || session('status'))
    <div class="eu-alert eu-alert--success" role="status">{{ session('success') ?? session('status') }}</div>
@endif

@if (session('warning'))
    <div class="eu-alert eu-alert--info" role="status">{{ session('warning') }}</div>
@endif

@if ($errors->any())
    <div class="eu-alert eu-alert--error" role="alert">
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

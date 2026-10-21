@extends('layouts.admin')

@section('title', 'Manage System Data')

@section('content')
    @php
        $disk = \Illuminate\Support\Facades\Storage::disk(config('filesystems.uploads'));
        $lastBackup = collect($disk->files('backups'))->map(fn ($file) => $disk->lastModified($file))->max();
        $reportFiles = count($disk->allFiles('reports'));

        $sessionsAvailable = true;
        $activeSessions = app(\App\Session\SessionRepository::class)->countActive(now()->subMinutes((int) config('session.lifetime'))->timestamp);

        $securityLog = \App\Http\Controllers\Admin\SystemDataController::securityLogFile(now()->format('Y-m-d'));
        $lastLogLine = is_file($securityLog) ? collect(file($securityLog, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES))->last() : null;
        $lastLogTime = $lastLogLine && preg_match('/^\[([^\]]+)\]/', $lastLogLine, $match) ? $match[1] : null;
    @endphp

    <div class="admin-page-heading">
        <div><p class="admin-eyebrow">MAINTENANCE</p><h1>Manage System Data</h1></div>
        <form method="POST" action="{{ route('admin.system-data.clear-logs') }}" onsubmit="return confirm('Clear all security log files? This cannot be undone.')">
            @csrf
            <button type="submit" class="admin-btn admin-btn--danger">Clear Logs</button>
        </form>
    </div>

    @if (session('status'))<div class="admin-feedback admin-feedback--success">{{ session('status') }}</div>@endif
    @if (session('error'))<div class="admin-feedback admin-feedback--error">{{ session('error') }}</div>@endif

    <div class="system-data-grid">
        <div class="system-data-card">
            <div>
                <h2>System Backup</h2>
                <p>Downloads a JSON copy of users (without passwords), subjects, workgroups, tasks and records.</p>
                <p class="admin-sys-status">{{ $lastBackup ? 'Last backup: '.\Illuminate\Support\Carbon::createFromTimestamp($lastBackup)->timezone(config('app.timezone'))->format('d M Y, h:i A') : 'No backup yet' }}</p>
            </div>
            <a href="{{ route('admin.system-data.backup') }}" class="admin-btn">Backup Records</a>
        </div>
        <div class="system-data-card">
            <div>
                <h2>Report Archive</h2>
                <p>Downloads every uploaded report file as one ZIP.</p>
                <p class="admin-sys-status">{{ $reportFiles > 0 ? $reportFiles.' report '.\Illuminate\Support\Str::plural('file', $reportFiles) : 'No report files yet' }}</p>
            </div>
            @if ($reportFiles > 0)
                <a href="{{ route('admin.system-data.archive') }}" class="admin-btn">Archive Reports</a>
            @else
                <button type="button" class="admin-btn" disabled>Archive Reports</button>
            @endif
        </div>
        <div class="system-data-card">
            <div>
                <h2>Active Sessions</h2>
                <p>People signed in during the last {{ (int) config('session.lifetime') }} minutes.</p>
                <p class="admin-sys-status">{{ $sessionsAvailable ? 'Active now: '.$activeSessions : 'Not available (sessions are not stored in the database)' }}</p>
            </div>
            <button type="button" class="admin-btn" data-sys-sessions="{{ route('admin.system-data.sessions') }}">View Sessions</button>
        </div>
        <div class="system-data-card">
            <div>
                <h2>Security Log</h2>
                <p>Today's log-ins, failed log-ins and log-outs.</p>
                <p class="admin-sys-status">{{ $lastLogTime ? 'Last entry: '.$lastLogTime : 'No security events today' }}</p>
            </div>
            <button type="button" class="admin-btn" data-sys-logs="{{ route('admin.system-data.logs') }}">View Logs</button>
        </div>
    </div>

    <x-admin.modal id="sessions-modal" title="Active sessions" wide>
        <div class="admin-modal__body" data-sys-output>Loading…</div>
    </x-admin.modal>

    <x-admin.modal id="logs-modal" title="Security log" wide>
        <div class="admin-modal__body">
            <label class="admin-modal__label admin-log-date">Day
                <select class="admin-modal__input" data-log-date aria-label="Choose a day"></select>
            </label>
            <div data-sys-output>Loading…</div>
        </div>
    </x-admin.modal>
@endsection

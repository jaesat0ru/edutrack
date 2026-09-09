@extends('layouts.admin')

@section('title', 'Manage System Data')

@section('content')

    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
        <h1 style="margin:0;">Manage System Data</h1>
        <button class="admin-btn">Clear Logs</button>
    </div>

    <div class="system-data-grid">

        <div class="system-data-card">
            <div>
                <div class="system-data-card__header">📥 System Backup</div>
                {{-- TODO: replace with real status, e.g. {{ $backupStatus }} --}}
                <div class="system-data-card__status">Status: Successful</div>
            </div>
            <button class="admin-btn">Backup Records</button>
        </div>

        <div class="system-data-card">
            <div>
                <div class="system-data-card__header">📧 System Backup</div>
                <div class="system-data-card__status">Status: Queued</div>
            </div>
            <button class="admin-btn">Archive Reports</button>
        </div>

        <div class="system-data-card">
            <div>
                <div class="system-data-card__header">⏳ Active Sessions</div>
                <div class="system-data-card__status">Number: 0</div>
            </div>
            <button class="admin-btn">Active Sessions</button>
        </div>

        <div class="system-data-card">
            <div>
                <div class="system-data-card__header">ℹ️ Security Log</div>
                <div class="system-data-card__status">Last Entry: —</div>
            </div>
            <button class="admin-btn">Clean Logs</button>
        </div>

    </div>

@endsection
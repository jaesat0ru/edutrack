@extends('layouts.admin')

@section('title', 'Manage System Data')

@section('content')
    <div class="admin-page-heading"><h1>Manage System Data</h1><button type="button" class="admin-btn">Clear Logs</button></div>
    <div class="system-data-grid">
        <div class="system-data-card"><div><h2>System Backup</h2><p>Status: Ready</p></div><button type="button" class="admin-btn">Backup Records</button></div>
        <div class="system-data-card"><div><h2>Report Archive</h2><p>Status: Available</p></div><button type="button" class="admin-btn">Archive Reports</button></div>
        <div class="system-data-card"><div><h2>Active Sessions</h2><p>Number: —</p></div><button type="button" class="admin-btn">View Sessions</button></div>
        <div class="system-data-card"><div><h2>Security Log</h2><p>Last entry: —</p></div><button type="button" class="admin-btn">View Logs</button></div>
    </div>
@endsection

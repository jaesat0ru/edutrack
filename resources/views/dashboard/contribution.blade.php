@extends('layouts.app')

@section('title', 'Project Contribution - EduTrack')

@section('page-css')
    <link rel="stylesheet" href="{{ asset('css/contribution.css') }}">
    <link rel="stylesheet" href="{{ asset('css/edutrack-ui.css') }}">
@endsection

@section('content')

    <div class="contribution-header">
        <h1 class="page-title">Project Contribution</h1>

        <form method="GET" class="subject-select-form">
            <select name="workgroup" class="subject-select" aria-label="Choose a workgroup" onchange="this.form.submit()">
                <option value="" @selected($selectedWorkgroupId === null)>All my workgroups</option>
                @foreach ($workgroups as $workgroup)
                    <option value="{{ $workgroup->id }}" @selected($selectedWorkgroupId === $workgroup->id)>
                        {{ $workgroup->subject?->code ? $workgroup->subject->code.' · ' : '' }}{{ $workgroup->name }}
                    </option>
                @endforeach
            </select>
        </form>
    </div>

    <section class="card contribution-card">

        <div class="contribution-section">
            <h2 class="card__title">Task Completion Heatmap</h2>
            <p class="card__subtitle">Each bar is a member's share of the group's work.</p>
            <p class="card__subtitle">Contribution = 50% approved task completion + 50% activity (progress updates and uploaded proof). Work only counts once the team leader approves it.</p>

            @forelse ($heatmap as $group)
                @php
                    $count = max(1, $group['members']->count());
                    $fairShare = round(100 / $count, 1);
                @endphp

                <h3 class="eu-card-title" style="margin-top:20px">{{ $group['workgroup'] }} <small>fair share is {{ $fairShare }}% each</small></h3>

                @if ($group['members']->isEmpty())
                    <p class="eu-empty">No members in this workgroup yet.</p>
                @else
                    <div class="eu-bars">
                        @foreach ($group['members'] as $member)
                            @php
                                $value = (float) $member['contribution'];
                                $barClass = $value <= 0 ? 'eu-bar__fill--zero' : ($value < $fairShare * 0.5 ? 'eu-bar__fill--low' : '');
                            @endphp
                            <div>
                                <div class="eu-bar__head">
                                    <strong>{{ $member['id'] === auth()->id() ? $member['name'].' (you)' : $member['name'] }}</strong>
                                    <span>{{ number_format($value, 1) }}%</span>
                                </div>
                                <div class="eu-bar" role="img" aria-label="{{ $member['name'] }} contributed {{ number_format($value, 1) }} percent">
                                    <div class="eu-bar__fill {{ $barClass }}" style="width: {{ min(100, max(0, $value)) }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            @empty
                <p class="not-ready">You are not in a workgroup yet.</p>
            @endforelse
        </div>

        <hr class="contribution-divider">

        <div class="contribution-section">
            <h2 class="card__title">Group Members Participation</h2>

            <div class="eu-table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Group Members</th>
                            <th>Workgroup</th>
                            <th>Parts approved</th>
                            <th>Hours</th>
                            <th>Participation %</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $rows = 0; @endphp
                        @foreach ($heatmap as $group)
                            @foreach ($group['members'] as $member)
                                @php
                                    $rows++;
                                    $mine = $summary[$group['workgroup_id']][$member['id']] ?? ['total' => 0, 'approved' => 0, 'hours' => 0];
                                    $value = (float) $member['contribution'];
                                    $label = $value <= 0 ? 'No contribution yet' : ($member['status'] === 'Active' ? 'Active' : 'Inactive');
                                    $badge = $value <= 0 ? 'rejected' : ($member['status'] === 'Active' ? 'approved' : 'waiting');
                                @endphp
                                <tr>
                                    <td>{{ $member['id'] === auth()->id() ? 'You ('.$member['name'].')' : $member['name'] }}</td>
                                    <td>{{ $group['workgroup'] }}</td>
                                    <td>{{ $mine['approved'] }} of {{ $mine['total'] }}</td>
                                    <td>{{ rtrim(rtrim(number_format($mine['hours'], 2), '0'), '.') ?: '0' }}</td>
                                    <td>{{ number_format($value, 1) }}%</td>
                                    <td><span class="eu-badge eu-badge--{{ $badge }}">{{ $label }}</span></td>
                                </tr>
                            @endforeach
                        @endforeach

                        @if ($rows === 0)
                            <tr>
                                <td colspan="6" class="not-ready">No participation data is available.</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>

    </section>

@endsection

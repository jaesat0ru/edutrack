@extends('layouts.app')

@section('title', 'Student Dashboard - EduTrack')

@section('page-css')
    <link rel="stylesheet" href="{{ asset('css/edutrack-ui.css') }}">
@endsection

@section('content')
    @include('dashboard.partials.my-overview')
@endsection

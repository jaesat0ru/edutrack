<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>@yield('title', 'EduTrack')</title>
	<link rel="stylesheet" href="{{ asset('css/app.css') }}">
	@yield('page-css')
</head>
<body>
	<header class="topbar">
		<a href="{{ route('student-dashboard') }}" class="topbar__logo" aria-label="EduTrack dashboard">
			<img src="{{ asset('images/logo(3).png') }}" alt="" class="topbar__logo-img">
			<img src="{{ asset('images/EduTrack.png') }}" alt="EduTrack" class="topbar__brand-img">
		</a>

		<div class="topbar__user">
			<div class="topbar__user-text">
				<span class="topbar__username">{{ auth()->user()->name ?? 'Student' }}</span>
				<span class="topbar__program">{{ auth()->user()->course ?? 'EduTrack student' }}</span>
			</div>
			<a href="{{ url('/settings') }}" class="topbar__avatar-link" aria-label="Open settings">
				@if (auth()->user()->profile_photo_path)
					<img src="{{ Storage::url(auth()->user()->profile_photo_path) }}" alt="" class="topbar__avatar">
				@else
				<svg viewBox="0 0 100 100" class="topbar__avatar" aria-hidden="true">
					<circle cx="50" cy="50" r="50" fill="#dcdcdc"></circle>
					<circle cx="50" cy="38" r="18" fill="#9e9e9e"></circle>
					<path d="M50 60c-22 0-38 14-38 30v10h76v-10c0-16-16-30-38-30z" fill="#9e9e9e"></path>
				</svg>
				@endif
			</a>
		</div>
	</header>

	<div class="layout">
		<aside class="sidebar">
			<nav class="sidebar__nav" aria-label="Student navigation">
				<a href="{{ route('student-dashboard') }}" class="sidebar__link {{ request()->routeIs('student-dashboard') ? 'sidebar__link--active' : '' }}">
					<img src="{{ asset('icons/clipboard-text.png') }}" alt="" class="sidebar__link-icon">
					<span>Dashboard</span>
				</a>
				<a href="{{ route('contribution.index') }}" class="sidebar__link {{ request()->routeIs('contribution.index') ? 'sidebar__link--active' : '' }}">
					<img src="{{ asset('icons/people.png') }}" alt="" class="sidebar__link-icon">
					<span>Contribution</span>
				</a>
				<a href="{{ url('/cgpa-planner') }}" class="sidebar__link {{ request()->is('cgpa-planner') ? 'sidebar__link--active' : '' }}">
					<img src="{{ asset('icons/book.png') }}" alt="" class="sidebar__link-icon">
					<span>CGPA Planner</span>
				</a>
				<a href="{{ url('/history') }}" class="sidebar__link {{ request()->is('history') ? 'sidebar__link--active' : '' }}">
					<img src="{{ asset('icons/gift.png') }}" alt="" class="sidebar__link-icon">
					<span>History</span>
				</a>
				<a href="{{ url('/settings') }}" class="sidebar__link {{ request()->is('settings') ? 'sidebar__link--active' : '' }}">
					<img src="{{ asset('icons/setting-2.png') }}" alt="" class="sidebar__link-icon">
					<span>Settings</span>
				</a>
			</nav>

			<div class="sidebar__bottom">
				<form method="POST" action="{{ route('logout') }}" class="sidebar__logout-form">
					@csrf
					<button type="submit" class="sidebar__link sidebar__link--logout">
						<span aria-hidden="true">&#8594;</span>
						<span>Log Out</span>
					</button>
				</form>
			</div>
		</aside>

		<main class="main">
			@yield('content')
		</main>
	</div>
</body>
</html>

@extends('layouts.app')

@section('title', 'Admin management · ShowcaseHub')

@section('content')
<div class="admin-layout">
    <aside class="admin-sidebar"><span class="admin-sidebar-label">ADMIN MENU</span><a class="admin-nav-link active" href="#overview">Overview</a><a class="admin-nav-link" href="#users">Users</a><a class="admin-nav-link" href="#projects">Projects</a><a class="admin-nav-link" href="#reports">Reports</a></aside>
    <div class="admin-main">
        <section class="admin-overview" id="overview"><div class="admin-page-heading"><div><div class="eyebrow"><span class="eyebrow-line"></span> SITE ADMINISTRATION</div><h1>Overview<span class="accent-text">.</span></h1></div></div>
            <div class="admin-stats">
                <article class="admin-stat-card"><span class="admin-stat-label">Total projects</span><strong class="admin-stat-value">{{ App\Models\Project::count() }}</strong></article>
                <article class="admin-stat-card"><span class="admin-stat-label">Creator accounts</span><strong class="admin-stat-value">{{ App\Models\User::where('role','creator')->count() }}</strong></article>
                <article class="admin-stat-card"><span class="admin-stat-label">Admin accounts</span><strong class="admin-stat-value">{{ App\Models\User::where('role','admin')->count() }}</strong></article>
            </div>
        </section>
        <section class="admin-section" id="users">
            <h2>User management<span class="accent-text">.</span></h2>
            <div id="admin-accounts">@include('admin.partials.accounts', ['selectedUserId' => request('user_id')])</div>
        </section>
        <section class="admin-section" id="projects">
            <h2>{{ $selectedUser ? 'Projects by '.$selectedUser->username : 'Select a user' }}<span class="accent-text">.</span></h2>
            <div id="admin-projects">@include('admin.partials.projects', compact('selectedUser', 'projects'))</div>
        </section>
        <section class="admin-section" id="reports">
            <h2>Comment reports<span class="accent-text">.</span></h2>
            @include('admin.partials.reports')
        </section>
    </div>
</div>
<div id="live-update-config" data-admin-endpoint="{{ route('api.admin-dashboard') }}" data-refresh-interval="5000" data-selected-user-id="{{ $selectedUser?->id }}" data-user-page="{{ $users->currentPage() }}" hidden></div>
@endsection

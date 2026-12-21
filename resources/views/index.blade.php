@extends('layouts.app')

@section('title', 'Discover creative work · ShowcaseHub')

@section('content')
<section class="hero">
    <div class="hero-copy">
        <div class="eyebrow"><span class="eyebrow-line"></span> THE CREATIVE COMMUNITY</div>
        <h1>Good work<br>deserves to <span class="accent-text">be seen.</span></h1>
        <p class="hero-description">A place for the next generation of designers, developers, and makers to share what they’re creating.</p>
        <div class="hero-actions">
            <a class="button button-primary button-large" href="{{ Auth::check() ? route('projects.create') : route('register') }}">Share your work <span aria-hidden="true">↗</span></a>
            <a class="text-link" href="#projects">Explore projects <span aria-hidden="true">↓</span></a>
        </div>
    </div>
</section>

<section class="projects-section" id="projects">
    <div class="section-heading">
        <div><div class="eyebrow"><span class="eyebrow-line"></span> THE COMMUNITY GALLERY</div><h2>Made with <span class="accent-text">intention.</span></h2></div>
        <span class="result-count" id="gallery-count">{{ $projects->count() }} {{ Str::plural('project', $projects->count()) }} to explore</span>
    </div>
    <form class="filter-bar" id="gallery-filter" action="{{ route('home') }}" method="get">
        <label class="search-field"><span aria-hidden="true">⌕</span><input name="q" type="search" value="{{ $query }}" placeholder="Search projects, people, or skills..."></label>
        <label class="category-select">
            <span class="sr-only">Filter by category</span>
            <select name="category">
                <option value="">All categories</option>
                @foreach(['Web Dev', 'UI/UX', 'Graphic Design'] as $option)
                    <option value="{{ $option }}" @selected($category === $option)>{{ $option }}</option>
                @endforeach
            </select>
        </label>
        @if($tag !== '')<input type="hidden" name="tag" value="{{ $tag }}">@endif
        <button class="button button-quiet filter-button" type="submit">Find work <span aria-hidden="true">↗</span></button>
    </form>
    <p class="live-update-status" id="gallery-status" role="status" aria-live="polite">Gallery updates every 5 seconds.</p>
    <div id="gallery-results" aria-live="polite">@include('partials.gallery')</div>
</section>
<div id="live-update-config" data-gallery-endpoint="{{ route('api.gallery') }}" data-refresh-interval="5000" hidden></div>
@endsection

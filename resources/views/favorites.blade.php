@extends('layouts.app')

@section('title', 'Your favorites · ShowcaseHub')

@section('content')
<section class="workspace-heading"><div><div class="eyebrow"><span class="eyebrow-line"></span> YOUR COLLECTION</div><h1>Saved work<span class="accent-text">.</span></h1><p>Projects you’ve kept close for inspiration.</p></div></section>
<section class="workspace-projects favorites-projects">
    @if($projects->isNotEmpty())
        @include('partials.gallery', ['query' => '', 'category' => '', 'tag' => ''])
    @else
        <div class="empty-state"><h3>Your favorites will live here.</h3><a class="button button-primary" href="{{ route('home') }}">Explore projects</a></div>
    @endif
</section>
@endsection

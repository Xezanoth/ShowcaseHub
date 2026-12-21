@extends('layouts.app')

@section('title', 'My workspace · ShowcaseHub')

@section('content')
<section class="workspace-heading">
    <div><div class="eyebrow"><span class="eyebrow-line"></span> YOUR CREATIVE SPACE</div><h1>Hey, {{ Auth::user()->username }}<span class="accent-text">.</span></h1><p>Your work, all in one place.</p></div>
    <a class="button button-primary button-large" href="{{ route('projects.create') }}">Add a project <span aria-hidden="true">＋</span></a>
</section>
<section class="workspace-stats">
    <div class="stat-card"><span class="stat-number">{{ $projects->count() }}</span><span class="stat-label">Projects shared</span></div>
    <div class="stat-card"><span class="stat-number">{{ $projects->pluck('category')->unique()->count() }}</span><span class="stat-label">Creative disciplines</span></div>
    <div class="stat-card"><span class="stat-number">{{ $projects->sum(fn ($project) => $project->tags->count()) }}</span><span class="stat-label">Skills in your toolkit</span></div>
</section>
<section class="workspace-projects">
    <div class="section-heading"><div><div class="eyebrow"><span class="eyebrow-line"></span> THE COLLECTION</div><h2>Your projects<span class="accent-text">.</span></h2></div></div>
    @if($projects->isNotEmpty())
        <div class="project-grid workspace-grid">
            @foreach($projects as $project)
                <article class="project-card">
                    <a class="project-image" href="{{ route('projects.show', $project) }}"><img src="{{ asset('uploads/'.$project->image_path) }}" alt="{{ $project->title }} project thumbnail" loading="lazy"></a>
                    <div class="project-details">
                        <div class="project-topline"><span class="category-label">{{ $project->category }}</span><span class="project-author">Updated {{ $project->updated_at->format('M j, Y') }}</span></div>
                        <h3>{{ $project->title }}</h3>
                        <p>{{ Str::limit($project->description, 120) }}</p>
                        <div class="project-manage">
                            <a href="{{ route('projects.edit', $project) }}">Edit project ↗</a>
                            <form action="{{ route('projects.destroy', $project) }}" method="post" class="inline-form delete-form" data-delete-confirm="DELETE" data-delete-title="Delete project?" data-delete-description="the project &quot;{{ $project->title }}&quot;">
                                @csrf @method('DELETE')
                                <input type="hidden" name="delete_confirmation" value="">
                                <button type="submit">Delete</button>
                            </form>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @else
        <div class="empty-state"><h3>Your first project starts here.</h3><a class="button button-primary" href="{{ route('projects.create') }}">Add your first project</a></div>
    @endif
</section>
@endsection

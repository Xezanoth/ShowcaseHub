@if($tag !== '')
    <div class="active-filter">Showing skill: <strong>{{ $tag }}</strong> <a href="{{ route('home') }}" aria-label="Clear skill filter">×</a></div>
@endif
@if($projects->isNotEmpty())
    <div class="project-grid">
        @foreach($projects as $index => $project)
            <article class="project-card">
                <a class="project-image" href="{{ $project->live_url ?: route('projects.show', $project) }}" @if($project->live_url) target="_blank" rel="noopener noreferrer" @endif>
                    <img src="{{ asset('uploads/'.$project->image_path) }}" alt="{{ $project->title }} project thumbnail" loading="lazy">
                    <span class="image-number">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }} / {{ str_pad((string) $projects->count(), 2, '0', STR_PAD_LEFT) }}</span>
                </a>
                <div class="project-details">
                    <div class="project-topline"><span class="category-label">{{ $project->category }}</span><span class="project-author">by {{ $project->owner->username }}</span></div>
                    <h3><a href="{{ route('projects.show', $project) }}">{{ $project->title }}</a></h3>
                    <p>{{ Str::limit($project->description, 132) }}</p>
                    @if($project->tags->isNotEmpty())
                        <div class="tag-list">@foreach($project->tags as $projectTag)<a class="tag" href="{{ route('home', ['tag' => $projectTag->tag]) }}">{{ $projectTag->tag }}</a>@endforeach</div>
                    @endif
                    <div class="gallery-social"><span>♥ {{ $project->likes_count }}</span><span>Comments {{ $project->comments_count }}</span><a href="{{ route('projects.show', $project) }}">View &amp; join discussion ↗</a></div>
                </div>
            </article>
        @endforeach
    </div>
@else
    <div class="empty-state"><span class="empty-icon">✳</span><h3>{{ $query || $category || $tag ? 'No projects found just yet.' : 'The gallery is ready for its first project.' }}</h3><p>Try a different search or category.</p></div>
@endif

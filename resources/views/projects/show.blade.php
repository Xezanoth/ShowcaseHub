@extends('layouts.app')

@section('title', $project->title.' · ShowcaseHub')

@section('content')
<section class="project-detail-layout">
    <a class="back-link" href="{{ route('home') }}">← Back to discover</a>
    <div class="project-detail-grid">
        <div class="project-detail-main">
            <img class="project-detail-image" src="{{ asset('uploads/'.$project->image_path) }}" alt="{{ $project->title }} project thumbnail">
            <div class="project-detail-topline"><span class="category-label">{{ $project->category }}</span><span class="project-author">by {{ $project->owner->username }}</span></div>
            <h1>{{ $project->title }}</h1>
            <p class="project-detail-description">{{ $project->description }}</p>
            @if($project->tags->isNotEmpty())
                <div class="tag-list">@foreach($project->tags as $tag)<a class="tag" href="{{ route('home', ['tag' => $tag->tag]) }}">{{ $tag->tag }}</a>@endforeach</div>
            @endif
            @if($project->live_url)<a class="button button-primary" href="{{ $project->live_url }}" target="_blank" rel="noopener noreferrer">Visit project ↗</a>@endif
            @auth
                <div class="project-social-actions">
                    <form action="{{ route('projects.like', $project) }}" method="post">@csrf<button class="social-action {{ $project->liked_by_viewer ? 'is-active' : '' }}" type="submit">♥ Like <span class="social-count">{{ $project->likes_count }}</span></button></form>
                    <form action="{{ route('projects.favorite', $project) }}" method="post">@csrf<button class="social-action {{ $project->favorited_by_viewer ? 'is-active' : '' }}" type="submit">✦ Save to favorites</button></form>
                </div>
            @endauth
        </div>
        <aside class="project-comments">
            <h2>Comments <span class="social-count">{{ $project->comments_count }}</span></h2>
            @auth
                <form action="{{ route('projects.comment', $project) }}" method="post" class="comment-form">@csrf<textarea name="body" maxlength="1000" required></textarea><button class="button button-primary button-small" type="submit">Post comment</button></form>
            @else
                <p><a href="{{ route('login') }}">Log in</a> to join the conversation.</p>
            @endauth
            @foreach($comments as $comment)
                <article class="comment-card">
                    <div class="comment-meta"><strong>{{ $comment->author->username }}</strong><time>{{ $comment->created_at->format('M j, Y') }}</time></div>
                    <p>{{ $comment->body }}</p>
                    @auth
                        @if(Auth::user()->isAdmin() || (int) $comment->user_id === (int) Auth::id())
                            <form action="{{ route('comments.destroy', $comment) }}" method="post" class="delete-form" data-delete-confirm="DELETE" data-delete-title="Delete comment?" data-delete-description="this comment">@csrf @method('DELETE')<input type="hidden" name="delete_confirmation" value=""><button type="submit">Delete comment</button></form>
                        @elseif((int) $comment->user_id !== (int) Auth::id())
                            <form action="{{ route('comments.report', $comment) }}" method="post" class="report-form">@csrf<textarea name="reason" maxlength="1000" required></textarea><button type="submit">Report comment</button></form>
                        @endif
                    @endauth
                </article>
            @endforeach
        </aside>
    </div>
</section>
@endsection

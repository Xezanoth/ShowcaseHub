@extends('layouts.app')

@section('title', isset($project) ? 'Edit project · ShowcaseHub' : 'Add a project · ShowcaseHub')

@section('content')
<section class="editor-layout">
    <div class="editor-card">
        <h2>{{ isset($project) ? 'Edit your project' : 'Project details' }}</h2>
        <form method="post" action="{{ isset($project) ? route('projects.update', $project) : route('projects.store') }}" enctype="multipart/form-data" class="form-stack">
            @csrf
            @if(isset($project)) @method('PUT') @endif
            <label class="form-label">Project title<input name="title" type="text" value="{{ old('title', $project->title ?? '') }}" maxlength="120" required></label>
            <label class="form-label">Category
                <select name="category" required>
                    @foreach(['Web Dev', 'UI/UX', 'Graphic Design'] as $category)
                        <option value="{{ $category }}" @selected(old('category', $project->category ?? 'Web Dev') === $category)>{{ $category }}</option>
                    @endforeach
                </select>
            </label>
            <label class="form-label">About this project<textarea name="description" rows="5" maxlength="3000" required>{{ old('description', $project->description ?? '') }}</textarea></label>
            <label class="form-label">Live project link<input name="live_url" type="url" value="{{ old('live_url', $project->live_url ?? '') }}"></label>
            <label class="form-label">Skills & tags<input name="tags" type="text" value="{{ old('tags', isset($project) ? $project->tags->pluck('tag')->implode(', ') : '') }}" maxlength="300"></label>
            <label class="form-label">Project thumbnail<input class="file-input" name="image" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" @unless(isset($project)) required @endunless></label>
            <div class="form-actions"><a class="button button-quiet" href="{{ route('dashboard') }}">Cancel</a><button class="button button-primary button-large" type="submit">{{ isset($project) ? 'Save changes' : 'Publish project' }}</button></div>
        </form>
    </div>
</section>
@endsection

@if(!$selectedUser)
    <div class="empty-state"><h3>Select a user to view their projects.</h3></div>
@elseif($projects->isNotEmpty())
    <div class="project-grid workspace-grid">
        @foreach($projects as $project)
            <article class="project-card">
                <a class="project-image" href="{{ route('projects.show', $project) }}"><img src="{{ asset('uploads/'.$project->image_path) }}" alt="{{ $project->title }} project thumbnail"></a>
                <div class="project-details"><span class="category-label">{{ $project->category }}</span><h3>{{ $project->title }}</h3><p>{{ Str::limit($project->description, 120) }}</p>
                    <div class="project-manage">
                        <a href="{{ route('projects.edit', $project) }}">Edit project</a>
                        <form action="{{ route('projects.destroy', $project) }}" method="post" class="delete-form" data-delete-confirm="DELETE" data-delete-description="this project">@csrf @method('DELETE')<input type="hidden" name="delete_confirmation" value=""><button type="submit">Delete</button></form>
                    </div>
                </div>
            </article>
        @endforeach
    </div>
@else
    <div class="empty-state"><h3>{{ $selectedUser->username }} has no projects yet.</h3></div>
@endif

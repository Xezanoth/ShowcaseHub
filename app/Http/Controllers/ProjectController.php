<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\ProjectComment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function dashboard(): View
    {
        $projects = Auth::user()->projects()->with('tags')->latest('updated_at')->get();

        return view('dashboard', compact('projects'));
    }

    public function favorites(): View
    {
        $viewerId = Auth::id();
        $projects = Project::query()
            ->with(['owner', 'tags'])
            ->withCount(['likes', 'comments'])
            ->whereHas('favorites', fn ($favorites) => $favorites->where('users.id', $viewerId))
            ->orderByDesc(DB::raw(
                "(SELECT created_at FROM project_favorites WHERE project_favorites.project_id = projects.id AND project_favorites.user_id = ".$viewerId.")"
            ))
            ->get();

        return view('favorites', compact('projects'));
    }

    public function show(Project $project): View
    {
        $project->load(['owner', 'tags'])->loadCount(['likes', 'comments']);
        $viewerId = Auth::id() ?? 0;
        $project->liked_by_viewer = $project->likes()->where('users.id', $viewerId)->exists();
        $project->favorited_by_viewer = $project->favorites()->where('users.id', $viewerId)->exists();

        $comments = ProjectComment::query()
            ->with('author')
            ->where('project_id', $project->id)
            ->withExists([
                'reports as reported_by_viewer' => fn ($reports) => $reports->where('reporter_id', $viewerId),
            ])
            ->latest('created_at')
            ->limit(100)
            ->get();

        return view('projects.show', compact('project', 'comments'));
    }

    public function create(): View
    {
        return view('projects.form', ['project' => null]);
    }

    public function edit(Project $project): View
    {
        $this->authorizeProject($project);
        $project->load('tags');

        return view('projects.form', compact('project'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedProject($request, true);
        $image = $this->storeImage($request);

        try {
            DB::transaction(function () use ($data, $image) {
                $project = Project::create([
                    'user_id' => Auth::id(),
                    'title' => $data['title'],
                    'category' => $data['category'],
                    'description' => $data['description'],
                    'live_url' => $data['live_url'] ?: null,
                    'image_path' => $image,
                ]);
                $this->storeTags($project, $data['tags']);
            });
        } catch (\Throwable $exception) {
            $this->removeImage($image);
            throw $exception;
        }

        return redirect()->route('dashboard')->with('success', 'Your project is live in the gallery.');
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        $this->authorizeProject($project);
        $data = $this->validatedProject($request, false);
        $image = $request->hasFile('image') ? $this->storeImage($request) : null;
        $oldImage = $project->image_path;

        try {
            DB::transaction(function () use ($project, $data, $image) {
                $project->update([
                    'title' => $data['title'],
                    'category' => $data['category'],
                    'description' => $data['description'],
                    'live_url' => $data['live_url'] ?: null,
                    ...($image ? ['image_path' => $image] : []),
                ]);
                $this->storeTags($project, $data['tags']);
            });
        } catch (\Throwable $exception) {
            $this->removeImage($image);
            throw $exception;
        }

        if ($image) {
            $this->removeImage($oldImage);
        }

        return redirect()->route(Auth::user()->isAdmin() ? 'admin.index' : 'dashboard')
            ->with('success', 'The project has been updated.');
    }

    public function destroy(Request $request, Project $project): RedirectResponse
    {
        $this->authorizeProject($project);
        $request->validate(['delete_confirmation' => ['required', 'in:DELETE']]);

        $image = $project->image_path;
        DB::transaction(fn () => $project->delete());
        $this->removeImage($image);

        return redirect()->route(Auth::user()->isAdmin() ? 'admin.index' : 'dashboard')
            ->with('success', 'Your project has been deleted.');
    }

    private function validatedProject(Request $request, bool $creating): array
    {
        $rules = [
            'title' => ['required', 'string', 'max:120'],
            'category' => ['required', 'in:Web Dev,UI/UX,Graphic Design'],
            'description' => ['required', 'string', 'max:3000'],
            'live_url' => ['nullable', 'url'],
            'tags' => ['nullable', 'string', 'max:300'],
        ];
        if ($creating) {
            $rules['image'] = ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=8000,max_height=8000'];
        } elseif ($request->hasFile('image')) {
            $rules['image'] = ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=8000,max_height=8000'];
        }

        $validator = Validator::make($request->all(), $rules);
        $validator->after(function ($validator) use ($request) {
            $liveUrl = trim((string) $request->input('live_url'));
            if ($liveUrl !== '') {
                $scheme = strtolower((string) parse_url($liveUrl, PHP_URL_SCHEME));
                if (!in_array($scheme, ['http', 'https'], true)) {
                    $validator->errors()->add('live_url', 'Enter a valid link beginning with https:// or http://.');
                }
            }
            $tags = $this->normalizeTags((string) $request->input('tags'));
            if (count($tags) > 8) {
                $validator->errors()->add('tags', 'Choose up to 8 skill tags.');
            }
        });
        $data = $validator->validate();
        $data['live_url'] = trim((string) ($data['live_url'] ?? ''));
        $data['tags'] = $this->normalizeTags((string) ($data['tags'] ?? ''));

        return $data;
    }

    private function normalizeTags(string $input): array
    {
        $tags = [];
        foreach (explode(',', $input) as $value) {
            $tag = mb_substr(trim(preg_replace('/\s+/', ' ', $value) ?? ''), 0, 32);
            $key = mb_strtolower($tag);
            if ($tag !== '' && !array_key_exists($key, $tags)) {
                $tags[$key] = $tag;
            }
        }

        return array_values($tags);
    }

    private function storeTags(Project $project, array $tags): void
    {
        $project->tags()->delete();
        foreach ($tags as $tag) {
            $project->tags()->create(['tag' => $tag]);
        }
    }

    private function storeImage(Request $request): string
    {
        $file = $request->file('image');
        $filename = bin2hex(random_bytes(16)).'.'.strtolower($file->getClientOriginalExtension());
        $file->move(public_path('uploads'), $filename);

        return $filename;
    }

    private function removeImage(?string $filename): void
    {
        if ($filename && preg_match('/\A[a-f0-9]{32}\.(jpg|jpeg|png|webp)\z/', $filename)) {
            $path = public_path('uploads/'.$filename);
            if (is_file($path) && !unlink($path)) {
                report(new \RuntimeException('Could not remove project image: '.$filename));
            }
        }
    }

    private function authorizeProject(Project $project): void
    {
        if (!Auth::user()->isAdmin() && (int) $project->user_id !== (int) Auth::id()) {
            abort(404);
        }
    }
}

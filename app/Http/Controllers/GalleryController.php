<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class GalleryController extends Controller
{
    public function index(Request $request): View
    {
        $query = trim((string) $request->input('q', ''));
        $category = trim((string) $request->input('category', ''));
        $tag = trim((string) $request->input('tag', ''));
        $projects = $this->projects($query, $category, $tag);

        return view('index', compact('projects', 'query', 'category', 'tag'));
    }

    public function api(Request $request): JsonResponse
    {
        $query = mb_substr(trim((string) $request->input('q', '')), 0, 120);
        $category = trim((string) $request->input('category', ''));
        $tag = trim((string) $request->input('tag', ''));
        $projects = $this->projects($query, $category, $tag);
        $html = view('partials.gallery', compact('projects', 'query', 'category', 'tag'))->render();

        return response()->json([
            'html' => $html,
            'count' => $projects->count(),
        ]);
    }

    private function projects(string $query, string $category, string $tag)
    {
        $categories = ['Web Dev', 'UI/UX', 'Graphic Design'];
        $viewerId = Auth::id() ?? 0;

        $projects = Project::query()
            ->with(['owner', 'tags'])
            ->withCount(['likes', 'comments'])
            ->withExists([
                'likes as liked_by_viewer' => fn ($relation) => $relation->where('users.id', $viewerId),
                'favorites as favorited_by_viewer' => fn ($relation) => $relation->where('users.id', $viewerId),
            ]);

        if ($query !== '') {
            $projects->where(function ($builder) use ($query) {
                $builder->where('title', 'like', '%'.$query.'%')
                    ->orWhere('description', 'like', '%'.$query.'%')
                    ->orWhereHas('owner', fn ($owner) => $owner->where('username', 'like', '%'.$query.'%'))
                    ->orWhereHas('tags', fn ($tags) => $tags->where('tag', 'like', '%'.$query.'%'));
            });
        }
        if (in_array($category, $categories, true)) {
            $projects->where('category', $category);
        }
        if ($tag !== '') {
            $projects->whereHas('tags', fn ($tags) => $tags->where('tag', $tag));
        }

        return $projects->latest('created_at')->limit(60)->get();
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\CommentReport;
use App\Models\Project;
use App\Models\ProjectComment;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function index(Request $request): View
    {
        $selectedUserId = $request->integer('user_id') ?: null;
        $users = User::query()->withCount('projects')->latest('created_at')->paginate(20)->withQueryString();
        $selectedUser = $selectedUserId ? User::find($selectedUserId) : null;
        $projects = $selectedUser
            ? Project::where('user_id', $selectedUser->id)->with('tags')->latest('updated_at')->get()
            : collect();
        $reports = CommentReport::query()
            ->with(['comment.project', 'comment.author', 'reporter'])
            ->orderByRaw("status = 'pending' DESC")
            ->latest('created_at')
            ->limit(50)
            ->get();

        return view('admin.index', compact('users', 'selectedUser', 'projects', 'reports'));
    }

    public function api(Request $request): JsonResponse
    {
        $selectedUserId = $request->integer('user_id') ?: null;
        $users = User::query()->withCount('projects')->latest('created_at')->paginate(20)->withQueryString();
        $selectedUser = $selectedUserId ? User::find($selectedUserId) : null;
        $projects = $selectedUser
            ? Project::where('user_id', $selectedUser->id)->with('tags')->latest('updated_at')->get()
            : collect();

        return response()->json([
            'accountsHtml' => view('admin.partials.accounts', compact('users', 'selectedUserId'))->render(),
            'projectsHtml' => view('admin.partials.projects', compact('selectedUser', 'projects'))->render(),
            'accountCount' => User::count(),
            'projectCount' => Project::count(),
            'selectedProjectCount' => $projects->count(),
            'creatorCount' => User::where('role', 'creator')->count(),
            'adminCount' => User::where('role', 'admin')->count(),
            'selectedUserId' => $selectedUser?->id,
            'selectedUsername' => $selectedUser?->username,
            'userPage' => $users->currentPage(),
            'userPageCount' => $users->lastPage(),
        ]);
    }

    public function destroyUser(Request $request, User $user): RedirectResponse
    {
        $request->validate(['delete_confirmation' => ['required', 'in:DELETE']]);
        if ((int) $user->id === (int) Auth::id() || $user->role !== 'creator') {
            return back()->withErrors(['delete_confirmation' => 'That account cannot be deleted.']);
        }

        $projectIds = Project::where('user_id', $user->id)->pluck('id');
        $imagePaths = Project::where('user_id', $user->id)->pluck('image_path');

        try {
            DB::transaction(function () use ($user, $projectIds) {
                DB::table('project_tags')->whereIn('project_id', $projectIds)->delete();
                Project::where('user_id', $user->id)->delete();
                $deleted = User::whereKey($user->id)->where('role', 'creator')->delete();
                if ($deleted !== 1) {
                    throw new \RuntimeException('The creator account could not be deleted.');
                }
            });
        } catch (\Throwable $exception) {
            report($exception);

            return back()->withErrors(['delete_confirmation' => 'The account could not be deleted. No data was removed.']);
        }

        foreach ($imagePaths as $imagePath) {
            $this->removeImage($imagePath);
        }

        return redirect()->route('admin.index')->with('success', 'The creator account and its projects have been deleted.');
    }

    public function reportAction(Request $request, CommentReport $report): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:reviewed,dismissed,remove_comment'],
        ]);

        if ($data['status'] === 'remove_comment') {
            $request->validate(['delete_confirmation' => ['required', 'in:DELETE']]);
            if ($report->status !== 'pending') {
                return back()->withErrors(['status' => 'That pending report could not be found.']);
            }
            DB::transaction(function () use ($report) {
                ProjectComment::whereKey($report->comment_id)->delete();
            });

            return redirect()->route('admin.index')->with('success', 'The reported comment and its report were removed.');
        }

        $updated = CommentReport::whereKey($report->id)
            ->where('status', 'pending')
            ->update([
                'status' => $data['status'],
                'reviewed_at' => now(),
            ]);

        return redirect()->route('admin.index')->with(
            $updated === 1 ? 'success' : 'error',
            $updated === 1 ? 'The comment report was '.$data['status'].'.' : 'That pending report could not be found.'
        );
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
}

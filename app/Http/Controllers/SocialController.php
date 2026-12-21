<?php

namespace App\Http\Controllers;

use App\Models\CommentReport;
use App\Models\Project;
use App\Models\ProjectComment;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SocialController extends Controller
{
    public function like(Project $project): RedirectResponse
    {
        return $this->toggle($project, 'project_likes', 'You liked this project.', 'Your like was removed.');
    }

    public function favorite(Project $project): RedirectResponse
    {
        return $this->toggle($project, 'project_favorites', 'Project added to your favorites.', 'Project removed from your favorites.');
    }

    public function comment(Request $request, Project $project): RedirectResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:1000']]);
        ProjectComment::create([
            'project_id' => $project->id,
            'user_id' => Auth::id(),
            'body' => trim($data['body']),
        ]);

        return redirect()->route('projects.show', $project)->with('success', 'Your comment was posted.');
    }

    public function destroyComment(Request $request, ProjectComment $comment): RedirectResponse
    {
        $request->validate(['delete_confirmation' => ['required', 'in:DELETE']]);
        $user = Auth::user();
        if (!$user->isAdmin() && (int) $comment->user_id !== (int) $user->id) {
            abort(403);
        }

        $comment->delete();

        return redirect()->route('projects.show', $comment->project_id)->with('success', 'Your comment was deleted.');
    }

    public function report(Request $request, ProjectComment $comment): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']]);
        if ((int) $comment->user_id === (int) Auth::id()) {
            return back()->withErrors(['reason' => 'That comment cannot be reported.']);
        }

        try {
            CommentReport::create([
                'comment_id' => $comment->id,
                'reporter_id' => Auth::id(),
                'reason' => trim($data['reason']),
                'status' => 'pending',
            ]);
        } catch (QueryException $exception) {
            if ($exception->getCode() !== '23000') {
                throw $exception;
            }

            return back()->withErrors(['reason' => 'You have already reported this comment.']);
        }

        return redirect()->route('projects.show', $comment->project_id)->with('success', 'Your report was sent to the admin for review.');
    }

    private function toggle(Project $project, string $table, string $insertedMessage, string $removedMessage): RedirectResponse
    {
        $inserted = DB::table($table)->insertOrIgnore([
            'user_id' => Auth::id(),
            'project_id' => $project->id,
            'created_at' => now(),
        ]);

        if ($inserted === 0) {
            DB::table($table)
                ->where('user_id', Auth::id())
                ->where('project_id', $project->id)
                ->delete();
        }

        return back()->with('success', $inserted === 1 ? $insertedMessage : $removedMessage);
    }
}

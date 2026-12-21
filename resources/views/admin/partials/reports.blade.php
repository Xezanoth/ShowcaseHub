@if($reports->isNotEmpty())
    <div class="report-list">
        @foreach($reports as $report)
            <article class="report-card report-{{ $report->status }}">
                <div class="report-heading"><h3>{{ $report->comment->project->title }}</h3><span>{{ ucfirst($report->status) }}</span></div>
                <p>Comment by <strong>{{ $report->comment->author->username }}</strong> · Reported by <strong>{{ $report->reporter->username }}</strong></p>
                <blockquote>{{ $report->comment->body }}</blockquote>
                <p><strong>Reason:</strong> {{ $report->reason }}</p>
                @if($report->status === 'pending')
                    <div class="report-actions">
                        <form action="{{ route('admin.reports.action', $report) }}" method="post">@csrf<input type="hidden" name="status" value="reviewed"><button type="submit">Mark reviewed</button></form>
                        <form action="{{ route('admin.reports.action', $report) }}" method="post">@csrf<input type="hidden" name="status" value="dismissed"><button type="submit">Dismiss</button></form>
                        <form action="{{ route('admin.reports.action', $report) }}" method="post" class="delete-form" data-delete-confirm="DELETE" data-delete-description="this reported comment">@csrf<input type="hidden" name="status" value="remove_comment"><input type="hidden" name="delete_confirmation" value=""><button type="submit">Remove comment</button></form>
                    </div>
                @endif
            </article>
        @endforeach
    </div>
@else
    <div class="empty-state"><h3>No comment reports yet.</h3></div>
@endif

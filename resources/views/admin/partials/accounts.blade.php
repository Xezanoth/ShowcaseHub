@if($users->isNotEmpty())
    <div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>User</th><th>Email</th><th>Role</th><th>Projects</th><th>Joined</th><th>Actions</th></tr></thead><tbody>
        @foreach($users as $account)
            <tr>
                <td><a href="{{ route('admin.index', ['user_id' => $account->id]) }}" data-admin-user-id="{{ $account->id }}">{{ $account->username }}</a></td>
                <td>{{ $account->email }}</td><td>{{ ucfirst($account->role) }}</td><td>{{ $account->projects_count }}</td><td>{{ $account->created_at->format('M j, Y') }}</td>
                <td>
                    @if((int) $account->id !== (int) Auth::id() && $account->role !== 'admin')
                        <form action="{{ route('admin.users.destroy', $account) }}" method="post" class="delete-form" data-delete-confirm="DELETE" data-delete-title="Delete creator account?" data-delete-description="the account @{{ $account->username }}">
                            @csrf<input type="hidden" name="delete_confirmation" value=""><button type="submit">Delete</button>
                        </form>
                    @else
                        <span>{{ (int) $account->id === (int) Auth::id() ? 'Current account' : 'Protected admin' }}</span>
                    @endif
                </td>
            </tr>
        @endforeach
    </tbody></table></div>
    @if($users->hasPages())
        <nav class="admin-pagination">
            @if($users->onFirstPage() === false)<a href="{{ $users->previousPageUrl() }}" data-admin-page="{{ $users->currentPage() - 1 }}">Previous</a>@endif
            @if($users->hasMorePages())<a href="{{ $users->nextPageUrl() }}" data-admin-page="{{ $users->currentPage() + 1 }}">Next</a>@endif
        </nav>
    @endif
@else
    <div class="empty-state"><h3>No accounts found.</h3></div>
@endif

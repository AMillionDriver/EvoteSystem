@extends('layouts.app')

@section('title', 'User')

@section('content')
    <div class="row">

        @can('user-create')
            <div class="col-md-12">
                <a href="{{ route('app.user.create') }}" class="btn btn-primary mb-3">Add User</a>
            </div>
        @endcan

        <div class="col-md-12">
            @include('includes.alert')
        </div>

        <div class="col-md-12">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">User</h6>
                    @can('user-delete')
                        <div id="bulkActionBar" class="d-none align-items-center">
                            <span class="badge badge-primary mr-2 py-1 px-2">
                                <span id="selectedCount">0</span> selected
                            </span>
                            <button type="button" id="bulkClearBtn" class="btn btn-outline-secondary btn-sm mr-2">
                                Clear
                            </button>
                            <button type="button" id="bulkDeleteTrigger" class="btn btn-danger btn-sm"
                                data-toggle="modal" data-target="#bulkDeleteModal">
                                <i class="fas fa-trash-alt mr-1"></i> Delete Selected
                            </button>
                        </div>
                    @endcan
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                            <thead>
                                <tr>
                                    @can('user-delete')
                                        <th class="text-center bulk-select-col" width="40">
                                            <input type="checkbox" id="selectAll" aria-label="Select all users">
                                        </th>
                                    @endcan
                                    <th>Name</th>
                                    <th>Role</th>
                                    <th>Action</th>
                                </tr>
                            </thead>

                            <tbody>
                                @foreach ($users as $user)
                                    <tr>
                                        @can('user-delete')
                                            <td class="text-center align-middle">
                                                <input type="checkbox" class="row-checkbox" value="{{ $user->id }}"
                                                    aria-label="Select user {{ $user->email }}"
                                                    {{ $user->id === Auth::id() ? 'disabled' : '' }}>
                                            </td>
                                        @endcan
                                        <td>{{ $user->email }}</td>
                                        <td>{{ $user->roles->first()?->name ?? '-' }}</td>
                                        <td>

                                            @can('user-update')
                                                <a href="{{ route('app.user.edit', $user->id) }}"
                                                    class="btn btn-warning">Edit</a>
                                            @endcan

                                            <a href="{{ route('app.user.show', $user->id) }}" class="btn btn-info">Show</a>

                                            @can('user-delete')
                                                <form action="{{ route('app.user.destroy', $user->id) }}" method="POST"
                                                    class="d-inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-danger">Delete</button>
                                                </form>
                                            @endcan
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @can('user-delete')
        @include('includes.bulk-delete-modal', [
            'action' => route('app.user.bulk-destroy'),
            'entityLabel' => 'user(s)',
        ])
    @endcan
@endsection

@section('scripts')
    @include('includes.bulk-delete-script')
    <script nonce="{{ $cspNonce ?? '' }}">
        $(document).ready(function() {
            initBulkSelectDataTable('#dataTable');
        });
    </script>
@endsection

@extends('layouts.app')

@section('title', 'Voter')

@section('content')
    <div class="row">

        @can('voter-create')
            <div class="col-md-12">
                <a href="{{ route('app.voter.create') }}" class="btn btn-primary mb-3">Add Voter</a>
            </div>
        @endcan

        <div class="col-md-12">
            @include('includes.alert')
        </div>

        <div class="col-md-12">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">Voter</h6>
                    @can('voter-delete')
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
                                    @can('voter-delete')
                                        <th class="text-center bulk-select-col" width="40">
                                            <input type="checkbox" id="selectAll" aria-label="Select all voters">
                                        </th>
                                    @endcan
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Action</th>
                                </tr>
                            </thead>

                            <tbody>
                                @foreach ($voters as $voter)
                                    <tr>
                                        @can('voter-delete')
                                            <td class="text-center align-middle">
                                                <input type="checkbox" class="row-checkbox" value="{{ $voter->id }}"
                                                    aria-label="Select voter {{ $voter->name }}">
                                            </td>
                                        @endcan
                                        <td>{{ $voter->name }}</td>
                                        <td>{{ $voter->user->email }}</td>
                                        <td>
                                            @can('voter-update')
                                                <a href="{{ route('app.voter.edit', $voter->id) }}"
                                                    class="btn btn-warning">Edit</a>
                                            @endcan

                                            <a href="{{ route('app.voter.show', $voter->id) }}"
                                                class="btn btn-info">Show</a>

                                            @can('voter-delete')
                                                <form action="{{ route('app.voter.destroy', $voter->id) }}" method="POST"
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
    @can('voter-delete')
        @include('includes.bulk-delete-modal', [
            'action' => route('app.voter.bulk-destroy'),
            'entityLabel' => 'voter(s)',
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

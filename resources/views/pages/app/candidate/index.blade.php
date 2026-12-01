@extends('layouts.app')

@section('title', __('app.candidate.title'))

@section('content')
    <div class="row">
        @can('candidate-create')
            <div class="col-md-12">
                <a href="{{ route('app.candidate.create') }}" class="btn btn-primary mb-3">{{ __('app.candidate.add') }}</a>
            </div>
        @endcan

        <div class="col-md-12">
            @include('includes.alert')
        </div>

        <div class="col-md-12">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('app.candidate.title') }}</h6>
                    @can('candidate-delete')
                        <div id="bulkActionBar" class="d-none align-items-center">
                            <span class="badge badge-primary mr-2 py-1 px-2">
                                <span id="selectedCount">0</span> {{ __('app.actions.selected') }}
                            </span>
                            <button type="button" id="bulkClearBtn" class="btn btn-outline-secondary btn-sm mr-2">
                                {{ __('app.actions.clear') }}
                            </button>
                            <button type="button" id="bulkDeleteTrigger" class="btn btn-danger btn-sm"
                                data-toggle="modal" data-target="#bulkDeleteModal">
                                <i class="fas fa-trash-alt mr-1"></i> {{ __('app.actions.delete_selected') }}
                            </button>
                        </div>
                    @endcan
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                            <thead>
                                <tr>
                                    @can('candidate-delete')
                                        <th class="text-center bulk-select-col" width="40">
                                            <input type="checkbox" id="selectAll" aria-label="Select all candidates">
                                        </th>
                                    @endcan
                                    <th>{{ __('app.candidate.col_name') }}</th>
                                    <th>{{ __('app.candidate.col_image') }}</th>
                                    <th>{{ __('app.candidate.col_chairman') }}</th>
                                    <th>{{ __('app.candidate.col_vice_chairman') }}</th>
                                    <th>{{ __('app.candidate.col_vision') }}</th>
                                    <th>{{ __('app.candidate.col_mission') }}</th>
                                    <th>{{ __('app.candidate.col_sort_order') }}</th>
                                    <th>{{ __('app.candidate.col_action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($candidates as $candidate)
                                    <tr>
                                        @can('candidate-delete')
                                            <td class="text-center align-middle">
                                                <input type="checkbox" class="row-checkbox" value="{{ $candidate->id }}"
                                                    aria-label="Select candidate {{ $candidate->name }}">
                                            </td>
                                        @endcan
                                        <td>{{ $candidate->name }}</td>
                                        <td>
                                            @if ($candidate->image)
                                                <img src="{{ asset('storage/' . $candidate->image) }}"
                                                    alt="{{ $candidate->name }}" class="img-thumbnail" width="100">
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td>{{ $candidate->chairman ?? '-' }}</td>
                                        <td>{{ $candidate->vice_chairman ?? '-' }}</td>
                                        <td>{{ $candidate->vision ?? '-' }}</td>
                                        <td>{{ $candidate->mission ?? '-' }}</td>
                                        <td>{{ $candidate->sort_order }}</td>
                                        <td class="text-nowrap">
                                            @can('candidate-update')
                                                <a href="{{ route('app.candidate.edit', $candidate->id) }}"
                                                    class="btn btn-warning">{{ __('app.actions.edit') }}</a>
                                            @endcan

                                            <a href="{{ route('app.candidate.show', $candidate->id) }}"
                                                class="btn btn-info">{{ __('app.actions.show') }}</a>

                                            @can('candidate-delete')
                                                <form action="{{ route('app.candidate.destroy', $candidate->id) }}"
                                                    method="POST" class="d-inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-danger">{{ __('app.actions.delete') }}</button>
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

    @can('candidate-delete')
        @include('includes.bulk-delete-modal', [
            'action' => route('app.candidate.bulk-destroy'),
            'entityLabel' => __('app.entities.candidates'),
        ])
    @endcan
@endsection

@section('scripts')
    @include('includes.bulk-delete-script')
    <script nonce="{{ $cspNonce ?? '' }}">
        $(document).ready(function() {
            const sortOrderColIndex = $('#dataTable thead th.bulk-select-col').length > 0 ? 7 : 6;
            initBulkSelectDataTable('#dataTable', {
                order: [[sortOrderColIndex, 'asc']]
            });
        });
    </script>
@endsection

@extends('layouts.app')

@section('title', __('app.role.title'))

@section('content')
    <div class="row">

        @can('role-create')
            <div class="col-md-12">
                <a href="{{ route('app.role.create') }}" class="btn btn-primary mb-3">{{ __('app.role.add') }}</a>
            </div>
        @endcan

        <div class="col-md-12">
            @include('includes.alert')
        </div>

        <div class="col-md-12">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('app.role.title') }}</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                            <thead>
                                <tr>
                                    <th>{{ __('app.role.col_name') }}</th>
                                    <th>{{ __('app.role.col_permission') }}</th>
                                    <th>{{ __('app.role.col_action') }}</th>
                                </tr>
                            </thead>

                            <tbody>
                                @foreach ($roles as $role)
                                    <tr>
                                        <td>{{ $role->name }}</td>
                                        <td>{{ $role->permissions->count() }} {{ __('app.role.permission_suffix') }}</td>
                                        <td>

                                            @can('role-update')
                                                <a href="{{ route('app.role.edit', $role->id) }}"
                                                    class="btn btn-warning">{{ __('app.actions.edit') }}</a>
                                            @endcan

                                            <a href="{{ route('app.role.show', $role->id) }}" class="btn btn-info">{{ __('app.actions.show') }}</a>

                                            @can('role-delete')
                                                <form action="{{ route('app.role.destroy', $role->id) }}" method="POST"
                                                    class="d-inline">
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
@endsection

@section('scripts')
    <script nonce="{{ $cspNonce ?? '' }}">
        $(document).ready(function() {
            $('#dataTable').DataTable();
        });
    </script>
@endsection

@extends('layouts.app')

@section('title', $user->email)

@section('content')
    <div class="row">
        <div class="col-md-12">
            <a href="{{ route('app.user.index') }}" class="btn btn-danger mb-3">Back</a>
        </div>

        <div class="col-md-12">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ $user->email }}</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <tr>
                                <th>Email</th>
                                <td>{{ $user->email }}</td>
                            </tr>

                            <tr>
                                <th>Role</th>
                                <td>
                                    @forelse ($user->roles as $role)
                                        <span class="badge badge-primary">{{ $role->name }}</span>
                                    @empty
                                        -
                                    @endforelse
                                </td>
                            </tr>

                            @if ($user->voter)
                                <tr>
                                    <th>Voter Name</th>
                                    <td>{{ $user->voter->name }}</td>
                                </tr>
                            @endif
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

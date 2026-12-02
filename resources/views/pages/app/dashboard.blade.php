@extends('layouts.app')

@section('title', __('app.dashboard.title'))

@section('content')
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">{{ __('app.dashboard.title') }}</h1>
    </div>

    <!-- KPI Cards -->
    <div class="row">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                {{ __('app.dashboard.total_candidates') }}
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ number_format($totalCandidates) }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-user-tie fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                {{ __('app.dashboard.registered_voters') }}
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ number_format($totalVoters) }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-users fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                {{ __('app.dashboard.voted_participation') }}
                            </div>
                            <div class="row no-gutters align-items-center">
                                <div class="col-auto">
                                    <div class="h5 mb-0 mr-3 font-weight-bold text-gray-800">
                                        {{ number_format($votedCount) }} ({{ $participationRate }}%)
                                    </div>
                                </div>
                                <div class="col">
                                    <div class="progress progress-sm mr-2">
                                        <div class="progress-bar bg-success" role="progressbar"
                                            style="width: {{ min(100, $participationRate) }}%"
                                            aria-valuenow="{{ $participationRate }}" aria-valuemin="0" aria-valuemax="100">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-vote-yea fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @if ($isAdmin)
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card border-left-warning shadow h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                    {{ __('app.dashboard.admins_online') }}
                                </div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800" id="adminsOnlineCounter">
                                    {{ $adminsOnlineCount }}
                                </div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-user-shield fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @else
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card border-left-{{ $voterRecord?->has_voted ? 'success' : 'warning' }} shadow h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-uppercase mb-1">
                                    {{ __('app.dashboard.voter_status_title') }}
                                </div>
                                <div class="small font-weight-bold text-gray-800">
                                    {{ $voterRecord?->has_voted ? __('app.dashboard.voter_status_voted') : __('app.dashboard.voter_status_pending') }}
                                </div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <!-- Charts Row -->
    <div class="row">
        <div class="col-xl-5 col-lg-5 mb-4">
            <div class="card shadow h-100">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('app.dashboard.chart_participation') }}</h6>
                </div>
                <div class="card-body">
                    <div class="chart-pie pt-2">
                        <canvas id="participationChart"></canvas>
                    </div>
                    <div class="mt-3 text-center small">
                        <span class="mr-3">
                            <i class="fas fa-circle text-success"></i> {{ __('app.dashboard.voted') }}:
                            <strong>{{ number_format($votedCount) }}</strong>
                        </span>
                        <span>
                            <i class="fas fa-circle text-secondary"></i> {{ __('app.dashboard.not_voted') }}:
                            <strong>{{ number_format($notVotedCount) }}</strong>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-7 col-lg-7 mb-4">
            <div class="card shadow h-100">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('app.dashboard.chart_votes_per_candidate') }}</h6>
                </div>
                <div class="card-body">
                    <div class="chart-bar">
                        <canvas id="candidateVotesChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if ($isAdmin)
        <!-- Live Admin Presence & Activity -->
        <div class="row">
            <div class="col-12 mb-4">
                <div class="card shadow">
                    <div class="card-header py-3 d-flex justify-content-between align-items-center">
                        <h6 class="m-0 font-weight-bold text-primary">
                            {{ __('app.dashboard.admin_presence_title') }}
                        </h6>
                        <span class="badge badge-light border text-muted">
                            <i class="fas fa-sync-alt mr-1"></i> {{ __('app.dashboard.auto_refresh_note') }}
                        </span>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm mb-0" id="adminPresenceTable">
                                <thead>
                                    <tr>
                                        <th>{{ __('app.dashboard.col_admin') }}</th>
                                        <th>{{ __('app.dashboard.col_status') }}</th>
                                        <th>{{ __('app.dashboard.col_current_page') }}</th>
                                        <th>{{ __('app.dashboard.col_last_action') }}</th>
                                        <th>{{ __('app.dashboard.col_last_seen') }}</th>
                                        <th>{{ __('app.user.col_action') }}</th>
                                    </tr>
                                </thead>
                                <tbody id="adminPresenceBody">
                                    @foreach ($adminPresenceList as $admin)
                                        <tr>
                                            <td>{{ $admin['email'] }}</td>
                                            <td>
                                                @php
                                                    $badgeClass = match ($admin['status']) {
                                                        'online' => 'badge-success',
                                                        'idle' => 'badge-warning',
                                                        default => 'badge-secondary',
                                                    };
                                                @endphp
                                                <span class="badge {{ $badgeClass }}">
                                                    {{ __('app.dashboard.status_' . $admin['status']) }}
                                                </span>
                                            </td>
                                            <td><code>{{ $admin['current_path'] }}</code></td>
                                            <td>{{ $admin['last_action'] }}</td>
                                            <td>{{ $admin['last_seen_human'] }}</td>
                                            <td>
                                                <button type="button"
                                                    class="btn btn-info btn-sm view-admin-log-btn"
                                                    data-user-id="{{ $admin['id'] }}"
                                                    data-user-email="{{ $admin['email'] }}"
                                                    data-toggle="modal" data-target="#adminLogModal">
                                                    <i class="fas fa-history mr-1"></i> {{ __('app.dashboard.view_log') }}
                                                </button>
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

        <!-- Voting Audit Log & Fingerprinting -->
        <div class="row">
            <div class="col-12 mb-4">
                <div class="card shadow">
                    <div class="card-header py-3 d-flex justify-content-between align-items-center">
                        <h6 class="m-0 font-weight-bold text-primary">
                            {{ __('app.dashboard.vote_logs_title') }}
                        </h6>
                        <span class="badge badge-success">
                            <i class="fas fa-user-secret mr-1"></i> {{ __('app.dashboard.secret_ballot_badge') }}
                        </span>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered" id="voteLogsTable" width="100%" cellspacing="0">
                                <thead>
                                    <tr>
                                        <th>{{ __('app.dashboard.col_voter_id') }}</th>
                                        <th>{{ __('app.dashboard.col_user_id') }}</th>
                                        <th>{{ __('app.dashboard.col_email') }}</th>
                                        <th>{{ __('app.dashboard.col_attempts') }}</th>
                                        <th>{{ __('app.dashboard.col_status') }}</th>
                                        <th>{{ __('app.dashboard.col_ip') }}</th>
                                        <th>{{ __('app.dashboard.col_device') }}</th>
                                        <th>{{ __('app.dashboard.col_fingerprint') }}</th>
                                        <th>{{ __('app.dashboard.col_voted_at') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($voteLogs as $log)
                                        <tr>
                                            <td>#{{ $log->voter_id }}</td>
                                            <td>#{{ $log->user_id }}</td>
                                            <td>{{ $log->email }}</td>
                                            <td>
                                                <span class="badge {{ $log->attempt_count > 1 ? 'badge-warning' : 'badge-light border' }}">
                                                    {{ $log->attempt_count }}x
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge {{ $log->status === 'voted' ? 'badge-success' : 'badge-danger' }}">
                                                    {{ $log->status }}
                                                </span>
                                            </td>
                                            <td><code>{{ $log->ip_address }}</code></td>
                                            <td>{{ $log->device_summary ?? '-' }}</td>
                                            <td>
                                                <button type="button"
                                                    class="btn btn-outline-primary btn-sm view-fingerprint-btn"
                                                    data-hash="{{ $log->fingerprint_hash }}"
                                                    data-ua="{{ $log->user_agent }}"
                                                    data-meta="{{ json_encode($log->fingerprint_meta ?? []) }}"
                                                    data-toggle="modal" data-target="#fingerprintModal">
                                                    <code>{{ \Illuminate\Support\Str::limit($log->fingerprint_hash, 12, '...') }}</code>
                                                </button>
                                            </td>
                                            <td>{{ $log->voted_at?->format('Y-m-d H:i:s') ?? '-' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- System Activity Monitor (Observability Panel) -->
        <div class="row">
            <div class="col-12 mb-4">
                <div class="card shadow" id="systemActivityCard">
                    <div class="card-header py-3 d-flex flex-wrap justify-content-between align-items-center">
                        <div class="d-flex align-items-center mb-2 mb-md-0">
                            <h6 class="m-0 font-weight-bold text-primary mr-2">
                                {{ __('app.dashboard.sysmon_title') }}
                            </h6>
                            <span class="badge badge-danger mr-2">{{ __('app.dashboard.sysmon_live') }}</span>
                            <span class="badge badge-light border text-muted">
                                {{ __('app.dashboard.sysmon_total_requests') }}:
                                <strong id="sysmonTotalCount">{{ number_format($systemLogPayload['stats']['total_requests'] ?? 0) }}</strong>
                            </span>
                        </div>
                        <div class="btn-group btn-group-sm flex-wrap" role="group" aria-label="System log filter">
                            <button type="button" class="btn btn-primary sysmon-filter-btn" data-filter="all">
                                {{ __('app.dashboard.sysmon_filter_all') }}
                            </button>
                            <button type="button" class="btn btn-outline-secondary sysmon-filter-btn" data-filter="redirect">
                                {{ __('app.dashboard.sysmon_filter_redirect') }}
                            </button>
                            <button type="button" class="btn btn-outline-secondary sysmon-filter-btn" data-filter="client_error">
                                {{ __('app.dashboard.sysmon_filter_client_error') }}
                            </button>
                            <button type="button" class="btn btn-outline-secondary sysmon-filter-btn" data-filter="security">
                                {{ __('app.dashboard.sysmon_filter_security') }}
                            </button>
                            <button type="button" class="btn btn-outline-secondary sysmon-filter-btn" data-filter="server_error">
                                {{ __('app.dashboard.sysmon_filter_error') }}
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                                <div class="border rounded p-3 d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="text-xs font-weight-bold text-uppercase text-info">
                                            {{ __('app.dashboard.sysmon_redirects') }}
                                        </div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800" id="sysmonRedirectCount">
                                            {{ number_format($systemLogPayload['stats']['redirects'] ?? 0) }}
                                        </div>
                                    </div>
                                    <i class="fas fa-directions fa-lg text-gray-300"></i>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                                <div class="border rounded p-3 d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="text-xs font-weight-bold text-uppercase text-secondary">
                                            {{ __('app.dashboard.sysmon_client_errors') }}
                                        </div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800" id="sysmonClientErrorCount">
                                            {{ number_format($systemLogPayload['stats']['client_errors'] ?? 0) }}
                                        </div>
                                    </div>
                                    <i class="fas fa-ban fa-lg text-gray-300"></i>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                                <div class="border rounded p-3 d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="text-xs font-weight-bold text-uppercase text-warning">
                                            {{ __('app.dashboard.sysmon_blocked') }}
                                        </div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800" id="sysmonBlockedCount">
                                            {{ number_format($systemLogPayload['stats']['blocked'] ?? 0) }}
                                        </div>
                                    </div>
                                    <i class="fas fa-shield-alt fa-lg text-gray-300"></i>
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6">
                                <div class="border rounded p-3 d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="text-xs font-weight-bold text-uppercase text-danger">
                                            {{ __('app.dashboard.sysmon_errors') }}
                                        </div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800" id="sysmonErrorCount">
                                            {{ number_format($systemLogPayload['stats']['errors'] ?? 0) }}
                                        </div>
                                    </div>
                                    <i class="fas fa-exclamation-triangle fa-lg text-gray-300"></i>
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered table-sm mb-0" id="systemLogsTable">
                                <thead>
                                    <tr>
                                        <th>{{ __('app.dashboard.sysmon_col_time') }}</th>
                                        <th>{{ __('app.dashboard.sysmon_col_event') }}</th>
                                        <th>{{ __('app.dashboard.sysmon_col_actor') }}</th>
                                        <th>{{ __('app.dashboard.sysmon_col_cf') }}</th>
                                        <th>{{ __('app.dashboard.sysmon_col_category') }}</th>
                                        <th>{{ __('app.dashboard.sysmon_col_status') }}</th>
                                        <th>{{ __('app.dashboard.sysmon_col_reason') }}</th>
                                    </tr>
                                </thead>
                                <tbody id="systemLogsBody">
                                    @foreach ($systemLogPayload['logs'] ?? [] as $sysLog)
                                        @php
                                            $statusBadge = match (true) {
                                                $sysLog['status_code'] >= 500 => 'badge-danger',
                                                in_array($sysLog['status_code'], [401, 403, 419, 429], true) => 'badge-warning',
                                                $sysLog['status_code'] >= 400 => 'badge-secondary',
                                                $sysLog['status_code'] >= 300 => 'badge-info',
                                                default => 'badge-success',
                                            };
                                            $cfBadge = str_contains($sysLog['cf_status'], 'Blocked') ? 'badge-danger' : (str_contains($sysLog['cf_status'], 'Verified') || str_contains($sysLog['cf_status'], 'Proxied') ? 'badge-info' : 'badge-light border');
                                        @endphp
                                        <tr>
                                            <td class="text-nowrap" title="{{ $sysLog['date_full'] }}">{{ $sysLog['time'] }}</td>
                                            <td>
                                                <span class="badge badge-dark mr-1">{{ $sysLog['method'] }}</span>
                                                <code>{{ $sysLog['path'] }}</code>
                                            </td>
                                            <td>
                                                <div class="small">{{ $sysLog['user_email'] }}</div>
                                                <code class="small">{{ $sysLog['ip_address'] }}</code>
                                            </td>
                                            <td class="text-nowrap">
                                                <span class="badge {{ $cfBadge }}">{{ $sysLog['cf_status'] }}</span>
                                                @if ($sysLog['cf_country'] !== '-')
                                                    <span class="badge badge-light border">{{ $sysLog['cf_country'] }}</span>
                                                @endif
                                            </td>
                                            <td><span class="badge badge-light border">{{ $sysLog['category'] }}</span></td>
                                            <td class="text-nowrap">
                                                <span class="badge {{ $statusBadge }}">{{ $sysLog['status_code'] }}</span>
                                                <span class="small text-muted ml-1">{{ $sysLog['duration_ms'] }}ms</span>
                                            </td>
                                            <td class="small">{{ $sysLog['reason'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Admin Activity Log Modal -->
        <div class="modal fade" id="adminLogModal" tabindex="-1" role="dialog" aria-labelledby="adminLogModalLabel"
            aria-hidden="true">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="adminLogModalLabel">
                            {{ __('app.dashboard.admin_log_modal_title') }} — <span id="adminLogModalEmail"></span>
                        </h5>
                        <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div id="adminLogModalStatus" class="text-muted small mb-2"></div>
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>Method</th>
                                        <th>Path</th>
                                        <th>Action</th>
                                        <th>IP</th>
                                        <th>Time</th>
                                    </tr>
                                </thead>
                                <tbody id="adminLogModalBody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Fingerprint Detail Modal -->
        <div class="modal fade" id="fingerprintModal" tabindex="-1" role="dialog" aria-labelledby="fingerprintModalLabel"
            aria-hidden="true">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="fingerprintModalLabel">{{ __('app.dashboard.fingerprint_modal_title') }}</h5>
                        <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-2 small"><strong>Hash:</strong> <code id="fpHash"></code></p>
                        <p class="mb-2 small"><strong>User-Agent:</strong> <span id="fpUa" class="text-break"></span></p>
                        <pre id="fpMeta" class="bg-light p-2 rounded small mb-0"></pre>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection

@section('scripts')
    <script nonce="{{ $cspNonce ?? '' }}">
        $(document).ready(function() {
            const participationCanvas = document.getElementById('participationChart');
            if (participationCanvas) {
                new Chart(participationCanvas, {
                    type: 'doughnut',
                    data: {
                        labels: [@json(__('app.dashboard.voted')), @json(__('app.dashboard.not_voted'))],
                        datasets: [{
                            data: [{{ $votedCount }}, {{ $notVotedCount }}],
                            backgroundColor: ['#1cc88a', '#858796'],
                            hoverBackgroundColor: ['#17a673', '#60616f'],
                            hoverBorderColor: 'rgba(234, 236, 244, 1)',
                        }],
                    },
                    options: {
                        maintainAspectRatio: false,
                        cutoutPercentage: 68,
                        legend: { display: false },
                    },
                });
            }

            const candidateCanvas = document.getElementById('candidateVotesChart');
            if (candidateCanvas) {
                new Chart(candidateCanvas, {
                    type: 'bar',
                    data: {
                        labels: @json($candidateVotes->pluck('name')->values()),
                        datasets: [{
                            label: @json(__('app.dashboard.votes_label')),
                            backgroundColor: '#4e73df',
                            hoverBackgroundColor: '#2e59d9',
                            borderColor: '#4e73df',
                            data: @json($candidateVotes->pluck('votes_count')->values()),
                        }],
                    },
                    options: {
                        maintainAspectRatio: false,
                        legend: { display: false },
                        scales: {
                            yAxes: [{
                                ticks: { beginAtZero: true, precision: 0 }
                            }]
                        }
                    },
                });
            }

            @if ($isAdmin)
                $('#voteLogsTable').DataTable({
                    order: [[8, 'desc']]
                });

                const statusLabels = {
                    online: @json(__('app.dashboard.status_online')),
                    idle: @json(__('app.dashboard.status_idle')),
                    offline: @json(__('app.dashboard.status_offline')),
                };
                const statusBadgeClasses = {
                    online: 'badge-success',
                    idle: 'badge-warning',
                    offline: 'badge-secondary',
                };
                const viewLogLabel = @json(__('app.dashboard.view_log'));
                const loadingLogsText = @json(__('app.dashboard.loading_logs'));
                const noLogsText = @json(__('app.dashboard.no_logs'));
                const logsUrlTemplate = @json(route('app.dashboard.admin-logs', ['user' => '__ID__']));

                $(document).on('click', '.view-admin-log-btn', function() {
                    const userId = $(this).data('user-id');
                    const email = $(this).data('user-email');
                    $('#adminLogModalEmail').text(email);
                    $('#adminLogModalStatus').text(loadingLogsText);
                    $('#adminLogModalBody').empty();

                    $.getJSON(logsUrlTemplate.replace('__ID__', userId), function(res) {
                        $('#adminLogModalStatus').text('');
                        const $tbody = $('#adminLogModalBody');
                        if (!res.logs || res.logs.length === 0) {
                            $('#adminLogModalStatus').text(noLogsText);
                            return;
                        }
                        res.logs.forEach(function(item) {
                            const $tr = $('<tr>');
                            $tr.append($('<td>').append($('<span>', { class: 'badge badge-primary', text: item.method })));
                            $tr.append($('<td>').append($('<code>', { text: item.path })));
                            $tr.append($('<td>', { text: item.action_label }));
                            $tr.append($('<td>').append($('<code>', { text: item.ip_address })));
                            $tr.append($('<td>', { text: item.created_at + ' (' + item.created_human + ')' }));
                            $tbody.append($tr);
                        });
                    });
                });

                $(document).on('click', '.view-fingerprint-btn', function() {
                    $('#fpHash').text($(this).data('hash'));
                    $('#fpUa').text($(this).data('ua') || '-');
                    const meta = $(this).data('meta');
                    $('#fpMeta').text(JSON.stringify(meta || {}, null, 2));
                });

                setInterval(function() {
                    $.getJSON(@json(route('app.dashboard.presence')), function(res) {
                        $('#adminsOnlineCounter').text(res.online_count);
                        const $tbody = $('#adminPresenceBody').empty();
                        (res.admins || []).forEach(function(admin) {
                            const $tr = $('<tr>');
                            $tr.append($('<td>', { text: admin.email }));
                            $tr.append($('<td>').append($('<span>', {
                                class: 'badge ' + (statusBadgeClasses[admin.status] || 'badge-secondary'),
                                text: statusLabels[admin.status] || admin.status
                            })));
                            $tr.append($('<td>').append($('<code>', { text: admin.current_path })));
                            $tr.append($('<td>', { text: admin.last_action }));
                            $tr.append($('<td>', { text: admin.last_seen_human }));
                            const $btn = $('<button>', {
                                type: 'button',
                                class: 'btn btn-info btn-sm view-admin-log-btn',
                                'data-user-id': admin.id,
                                'data-user-email': admin.email,
                                'data-toggle': 'modal',
                                'data-target': '#adminLogModal'
                            }).append($('<i>', { class: 'fas fa-history mr-1' })).append(document.createTextNode(viewLogLabel));
                            $tr.append($('<td>').append($btn));
                            $tbody.append($tr);
                        });
                    });
                    refreshSystemLogs();
                }, 20000);

                let activeSysmonFilter = 'all';
                const sysmonUrl = @json(route('app.dashboard.system-logs'));

                function statusBadgeClass(code) {
                    if (code >= 500) return 'badge-danger';
                    if ([401, 403, 419, 429].includes(code)) return 'badge-warning';
                    if (code >= 400) return 'badge-secondary';
                    if (code >= 300) return 'badge-info';
                    return 'badge-success';
                }

                function cfBadgeClass(cfStatus) {
                    if (String(cfStatus).includes('Blocked')) return 'badge-danger';
                    if (String(cfStatus).includes('Verified') || String(cfStatus).includes('Proxied')) return 'badge-info';
                    return 'badge-light border';
                }

                function refreshSystemLogs() {
                    $.getJSON(sysmonUrl + '?filter=' + encodeURIComponent(activeSysmonFilter), function(res) {
                        if (res.stats) {
                            $('#sysmonTotalCount').text(Number(res.stats.total_requests || 0).toLocaleString());
                            $('#sysmonRedirectCount').text(Number(res.stats.redirects || 0).toLocaleString());
                            $('#sysmonClientErrorCount').text(Number(res.stats.client_errors || 0).toLocaleString());
                            $('#sysmonBlockedCount').text(Number(res.stats.blocked || 0).toLocaleString());
                            $('#sysmonErrorCount').text(Number(res.stats.errors || 0).toLocaleString());
                        }
                        const $tbody = $('#systemLogsBody').empty();
                        (res.logs || []).forEach(function(item) {
                            const $tr = $('<tr>');
                            $tr.append($('<td>', { class: 'text-nowrap', title: item.date_full, text: item.time }));
                            $tr.append($('<td>')
                                .append($('<span>', { class: 'badge badge-dark mr-1', text: item.method }))
                                .append($('<code>', { text: item.path })));
                            $tr.append($('<td>')
                                .append($('<div>', { class: 'small', text: item.user_email }))
                                .append($('<code>', { class: 'small', text: item.ip_address })));
                            const $cfCell = $('<td>', { class: 'text-nowrap' })
                                .append($('<span>', { class: 'badge ' + cfBadgeClass(item.cf_status), text: item.cf_status }));
                            if (item.cf_country && item.cf_country !== '-') {
                                $cfCell.append(' ').append($('<span>', { class: 'badge badge-light border', text: item.cf_country }));
                            }
                            $tr.append($cfCell);
                            $tr.append($('<td>').append($('<span>', { class: 'badge badge-light border', text: item.category })));
                            $tr.append($('<td>', { class: 'text-nowrap' })
                                .append($('<span>', { class: 'badge ' + statusBadgeClass(item.status_code), text: item.status_code }))
                                .append($('<span>', { class: 'small text-muted ml-1', text: item.duration_ms + 'ms' })));
                            $tr.append($('<td>', { class: 'small', text: item.reason }));
                            $tbody.append($tr);
                        });
                    });
                }

                $(document).on('click', '.sysmon-filter-btn', function() {
                    activeSysmonFilter = $(this).data('filter');
                    $('.sysmon-filter-btn').removeClass('btn-primary').addClass('btn-outline-secondary');
                    $(this).removeClass('btn-outline-secondary').addClass('btn-primary');
                    refreshSystemLogs();
                });
            @endif
        });
    </script>
@endsection

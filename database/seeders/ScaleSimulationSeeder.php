<?php

namespace Database\Seeders;

use App\Models\AdminActivityLog;
use App\Models\Candidate;
use App\Models\User;
use App\Models\Vote;
use App\Models\VoteLog;
use App\Models\Voter;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class ScaleSimulationSeeder extends Seeder
{
    /**
     * Seed high-volume simulation data:
     * - 50 admins (with presence/activity logs)
     * - 10 candidates
     * - 5000 voters (plus 500+ standalone users)
     * - ~2500 secret-ballot votes + fingerprint vote_logs
     */
    public function run(): void
    {
        $now = now();
        $hashedPassword = Hash::make('password');

        $adminRole = Role::findOrCreate('admin', 'web');
        $voterRole = Role::findOrCreate('voter', 'web');

        // 1. Ensure 50 admins total
        $existingAdmins = User::whereHas('roles', fn ($q) => $q->where('name', 'admin'))->count();
        $adminsToCreate = max(0, 50 - $existingAdmins);
        if ($adminsToCreate > 0) {
            $adminRows = [];
            for ($i = 1; $i <= $adminsToCreate; $i++) {
                $adminRows[] = [
                    'email' => "sim_admin_{$i}_" . Str::random(5) . '@app.com',
                    'password' => $hashedPassword,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            DB::table('users')->insert($adminRows);

            $newAdminIds = User::where('email', 'like', 'sim_admin_%@app.com')
                ->whereDoesntHave('roles')
                ->pluck('id');

            $rolePivot = [];
            $activityRows = [];
            $paths = ['/app/dashboard', '/app/candidate', '/app/voter', '/app/user', '/app/role'];
            $actions = ['Viewed Dashboard', 'Viewed Candidate List', 'Viewed Voter List', 'Viewed User List', 'Viewed Role List'];

            foreach ($newAdminIds as $idx => $adminId) {
                $rolePivot[] = [
                    'role_id' => $adminRole->id,
                    'model_type' => User::class,
                    'model_id' => $adminId,
                ];

                // Simulate online / idle / offline spread
                $minutesAgo = match ($idx % 3) {
                    0 => 0,     // online
                    1 => 5,     // idle
                    default => 25, // offline
                };
                $seenAt = $now->copy()->subMinutes($minutesAgo);
                $pIdx = $idx % count($paths);

                $activityRows[] = [
                    'user_id' => $adminId,
                    'method' => 'GET',
                    'route_name' => 'sim.route',
                    'path' => $paths[$pIdx],
                    'action_label' => $actions[$pIdx],
                    'ip_address' => '103.18.1.' . (($idx % 200) + 10),
                    'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/131.0',
                    'created_at' => $seenAt,
                ];
            }

            foreach (array_chunk($rolePivot, 500) as $chunk) {
                DB::table('model_has_roles')->insertOrIgnore($chunk);
            }
            foreach (array_chunk($activityRows, 500) as $chunk) {
                DB::table('admin_activity_logs')->insert($chunk);
            }
        }

        // 2. Ensure 10 candidates total
        $existingCandidates = Candidate::count();
        $candidatesToCreate = max(0, 10 - $existingCandidates);
        if ($candidatesToCreate > 0) {
            $candRows = [];
            for ($i = 1; $i <= $candidatesToCreate; $i++) {
                $order = $existingCandidates + $i;
                $candRows[] = [
                    'name' => "Kandidat Simulasi {$order}",
                    'chairman' => "Ketua {$order}",
                    'vice_chairman' => "Wakil {$order}",
                    'vision' => "Visi unggulan pasangan {$order} untuk transparansi kampus.",
                    'mission' => "Misi terukur pasangan {$order} berbasis digitalisasi.",
                    'sort_order' => $order,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            DB::table('candidates')->insert($candRows);
        }
        $candidateIds = Candidate::pluck('id')->all();

        // 3. Ensure 5000 voters total (each linked to a user)
        $existingVoters = Voter::count();
        $votersToCreate = max(0, 5000 - $existingVoters);
        if ($votersToCreate > 0) {
            $batchTag = Str::random(5);
            foreach (array_chunk(range(1, $votersToCreate), 500) as $chunkIndex => $rangeChunk) {
                $userRows = [];
                $emails = [];
                foreach ($rangeChunk as $num) {
                    $email = "sim_voter_{$batchTag}_{$num}@example.com";
                    $emails[] = $email;
                    $userRows[] = [
                        'email' => $email,
                        'password' => $hashedPassword,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
                DB::table('users')->insert($userRows);

                $createdUsers = User::whereIn('email', $emails)->orderBy('id')->get(['id', 'email']);
                $voterRows = [];
                $rolePivot = [];
                foreach ($createdUsers as $uIdx => $u) {
                    $rolePivot[] = [
                        'role_id' => $voterRole->id,
                        'model_type' => User::class,
                        'model_id' => $u->id,
                    ];
                    $voterRows[] = [
                        'user_id' => $u->id,
                        'name' => "Pemilih Simulasi {$chunkIndex}-" . ($uIdx + 1),
                        'has_voted' => false,
                        'voted_at' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
                DB::table('model_has_roles')->insertOrIgnore($rolePivot);
                DB::table('voters')->insert($voterRows);
            }
        }

        // 4. Simulate ~50% participation (~2500 votes & vote_logs total)
        $targetVoted = 2500;
        $currentVoted = Voter::where('has_voted', true)->count();
        $votesNeeded = max(0, $targetVoted - $currentVoted);

        if ($votesNeeded > 0 && ! empty($candidateIds)) {
            $devices = [
                ['summary' => 'Chrome 131 / Windows 11', 'ua' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/131.0', 'platform' => 'Win32', 'screen' => '1920x1080'],
                ['summary' => 'Safari 18 / macOS', 'ua' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_7) Safari/605.1.15', 'platform' => 'MacIntel', 'screen' => '1440x900'],
                ['summary' => 'Chrome Mobile / Android 14', 'ua' => 'Mozilla/5.0 (Linux; Android 14) Chrome/131.0 Mobile', 'platform' => 'Linux armv8l', 'screen' => '412x915'],
                ['summary' => 'Firefox 133 / Ubuntu', 'ua' => 'Mozilla/5.0 (X11; Ubuntu; Linux x86_64) Firefox/133.0', 'platform' => 'Linux x86_64', 'screen' => '1366x768'],
            ];

            Voter::with('user:id,email')
                ->where('has_voted', false)
                ->orderBy('id')
                ->limit($votesNeeded)
                ->chunkById(500, function ($votersChunk) use ($candidateIds, $devices, $now) {
                    $voteRows = [];
                    $logRows = [];
                    $voterIds = [];

                    foreach ($votersChunk as $idx => $voter) {
                        $voterIds[] = $voter->id;
                        $votedAt = $now->copy()->subMinutes(random_int(1, 720));
                        $device = $devices[$idx % count($devices)];
                        $ip = '103.' . random_int(10, 220) . '.' . random_int(1, 254) . '.' . random_int(2, 254);
                        $meta = [
                            'screen' => $device['screen'],
                            'timezone' => 'Asia/Jakarta',
                            'platform' => $device['platform'],
                            'language' => $idx % 2 === 0 ? 'id-ID' : 'en-US',
                            'canvas_sig' => substr(hash('sha256', "sim-{$voter->id}"), 0, 16),
                        ];

                        $voteRows[] = [
                            'candidate_id' => $candidateIds[array_rand($candidateIds)],
                            'created_at' => $votedAt,
                            'updated_at' => $votedAt,
                        ];

                        $logRows[] = [
                            'voter_id' => $voter->id,
                            'user_id' => $voter->user_id,
                            'email' => $voter->user?->email ?? "voter{$voter->id}@example.com",
                            'attempt_count' => $idx % 20 === 0 ? 2 : 1,
                            'status' => 'voted',
                            'ip_address' => $ip,
                            'user_agent' => $device['ua'],
                            'device_summary' => $device['summary'],
                            'fingerprint_hash' => hash('sha256', json_encode($meta) . "|{$ip}|{$voter->id}"),
                            'fingerprint_meta' => json_encode($meta),
                            'voted_at' => $votedAt,
                            'created_at' => $votedAt,
                            'updated_at' => $votedAt,
                        ];
                    }

                    DB::table('voters')->whereIn('id', $voterIds)->update([
                        'has_voted' => true,
                        'voted_at' => $now,
                        'updated_at' => $now,
                    ]);
                    DB::table('votes')->insert($voteRows);
                    DB::table('vote_logs')->insert($logRows);
                });
        }

        Cache::forget('users.all');
        Cache::forget('voters.all');
        Cache::forget('candidates.all');
    }
}

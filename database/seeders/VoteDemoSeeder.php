<?php

namespace Database\Seeders;

use App\Models\Candidate;
use App\Models\Vote;
use App\Models\VoteLog;
use App\Models\Voter;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class VoteDemoSeeder extends Seeder
{
    /**
     * Seed sample secret-ballot votes and device fingerprint audit logs.
     */
    public function run(): void
    {
        if (VoteLog::exists()) {
            return;
        }

        $candidates = Candidate::pluck('id')->all();
        $voters = Voter::with('user')->where('has_voted', false)->orderBy('id')->limit(175)->get();

        if (empty($candidates) || $voters->isEmpty()) {
            return;
        }

        $devices = [
            ['summary' => 'Chrome 131 / Windows 11', 'ua' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/131.0.0.0 Safari/537.36', 'platform' => 'Win32', 'screen' => '1920x1080'],
            ['summary' => 'Safari 18 / macOS', 'ua' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_7) AppleWebKit/605.1.15 Version/18.0 Safari/605.1.15', 'platform' => 'MacIntel', 'screen' => '1440x900'],
            ['summary' => 'Chrome Mobile / Android 14', 'ua' => 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 Chrome/131.0.0.0 Mobile Safari/537.36', 'platform' => 'Linux armv8l', 'screen' => '412x915'],
            ['summary' => 'Firefox 133 / Ubuntu', 'ua' => 'Mozilla/5.0 (X11; Ubuntu; Linux x86_64; rv:133.0) Gecko/20100101 Firefox/133.0', 'platform' => 'Linux x86_64', 'screen' => '1366x768'],
        ];

        DB::transaction(function () use ($candidates, $voters, $devices) {
            foreach ($voters as $index => $voter) {
                $votedAt = now()->subMinutes(random_int(1, 360));
                $device = $devices[$index % count($devices)];
                $ip = '103.18.' . random_int(10, 250) . '.' . random_int(2, 254);
                $meta = [
                    'screen' => $device['screen'],
                    'timezone' => 'Asia/Jakarta',
                    'platform' => $device['platform'],
                    'language' => $index % 3 === 0 ? 'en-US' : 'id-ID',
                    'canvas_sig' => substr(hash('sha256', "canvas-{$voter->id}-{$device['platform']}"), 0, 16),
                ];

                $voter->update([
                    'has_voted' => true,
                    'voted_at' => $votedAt,
                ]);

                Vote::create([
                    'candidate_id' => $candidates[array_rand($candidates)],
                ]);

                VoteLog::create([
                    'voter_id' => $voter->id,
                    'user_id' => $voter->user_id,
                    'email' => $voter->user?->email ?? "voter{$voter->id}@example.com",
                    'attempt_count' => $index % 15 === 0 ? 2 : 1,
                    'status' => 'voted',
                    'ip_address' => $ip,
                    'user_agent' => $device['ua'],
                    'device_summary' => $device['summary'],
                    'fingerprint_hash' => hash('sha256', json_encode($meta) . "|{$ip}|{$voter->id}"),
                    'fingerprint_meta' => $meta,
                    'voted_at' => $votedAt,
                ]);
            }
        });
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VoteLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'voter_id',
        'user_id',
        'email',
        'attempt_count',
        'status',
        'ip_address',
        'user_agent',
        'device_summary',
        'fingerprint_hash',
        'fingerprint_meta',
        'voted_at',
    ];

    protected function casts(): array
    {
        return [
            'attempt_count' => 'integer',
            'fingerprint_meta' => 'array',
            'voted_at' => 'datetime',
        ];
    }

    public function voter()
    {
        return $this->belongsTo(Voter::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

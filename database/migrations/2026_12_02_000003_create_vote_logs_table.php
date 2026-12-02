<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vote_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('voter_id')->constrained('voters')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('email');
            $table->unsignedInteger('attempt_count')->default(1);
            $table->string('status', 32)->default('voted');
            $table->string('ip_address', 45);
            $table->text('user_agent')->nullable();
            $table->string('device_summary')->nullable();
            $table->string('fingerprint_hash', 64)->index();
            $table->json('fingerprint_meta')->nullable();
            $table->timestamp('voted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vote_logs');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('voters', function (Blueprint $table) {
            $table->boolean('has_voted')->default(false)->index()->after('name');
            $table->timestamp('voted_at')->nullable()->after('has_voted');
        });
    }

    public function down(): void
    {
        Schema::table('voters', function (Blueprint $table) {
            $table->dropColumn(['has_voted', 'voted_at']);
        });
    }
};

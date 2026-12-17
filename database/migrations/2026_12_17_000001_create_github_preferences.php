<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('github_preferences', function (Blueprint $table) {
            $table->unsignedBigInteger('github_id')->primary();
            $table->boolean('show_activity')->default(true);
            $table->timestampTz('seen_at')->nullable();
        });
        Schema::create('github_favorites', function (Blueprint $table) {
            $table->unsignedBigInteger('github_id');
            $table->string('repository_id');
            $table->primary(['github_id', 'repository_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('github_favorites');
        Schema::dropIfExists('github_preferences');
    }
};

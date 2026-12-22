<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('repository_links', function (Blueprint $table) {
            $table->unsignedBigInteger('github_id');
            $table->string('repository_id');
            $table->json('links');
            $table->primary(['github_id', 'repository_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('repository_links');
    }
};

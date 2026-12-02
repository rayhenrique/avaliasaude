<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_release_reads', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->bigIncrements('id');
            $table->unique(['user_id', 'system_release_id'], 'uq_user_release');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('system_release_id')->constrained()->cascadeOnDelete();
            $table->timestamp('read_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_release_reads');
    }
};

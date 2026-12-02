<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('help_articles', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->bigIncrements('id');
            $table->string('title', 160);
            $table->string('slug', 180)->unique();
            $table->string('category', 80)->index();
            $table->string('target_role', 20)->default('all')->index();
            $table->longText('content');
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->boolean('is_published')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('help_articles');
    }
};

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evaluation_answers', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->bigIncrements('id');
            $table->foreignId('evaluation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('template_question_id')->nullable()->constrained()->nullOnDelete();
            $table->text('question_text_snapshot');
            $table->unsignedTinyInteger('score');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluation_answers');
    }
};

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $hasDuplicates = DB::table('evaluation_templates')->where('is_active', true)->whereNull('deleted_at')
            ->groupBy('job_title_id', 'department_id')->havingRaw('COUNT(*) > 1')->exists();
        if ($hasDuplicates) {
            throw new RuntimeException('Regularize os questionários ativos com escopo duplicado antes de aplicar a Fase 10B.');
        }

        Schema::table('evaluation_templates', function (Blueprint $table): void {
            $table->foreignId('job_title_id')->nullable()->change();
            $table->unsignedBigInteger('active_job_scope')
                ->virtualAs('CASE WHEN is_active = 1 AND deleted_at IS NULL THEN COALESCE(job_title_id, 0) END');
            $table->unsignedBigInteger('active_department_scope')
                ->virtualAs('CASE WHEN is_active = 1 AND deleted_at IS NULL THEN COALESCE(department_id, 0) END');
            $table->unique(['active_job_scope', 'active_department_scope'], 'uq_active_template_scope');
        });

        Schema::create('evaluation_configuration', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->unsignedTinyInteger('id')->primary();
        });
        DB::table('evaluation_configuration')->insert(['id' => 1]);

        Schema::create('evaluation_questionnaires', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->id();
            $table->foreignId('evaluation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('evaluation_template_id')->constrained()->restrictOnDelete();
            $table->unique(['evaluation_id', 'evaluation_template_id'], 'uq_evaluation_questionnaire');
            $table->string('title_snapshot', 160);
            $table->string('type', 20);
            $table->unsignedTinyInteger('position');
            $table->decimal('average_score', 4, 2)->nullable();
        });

        Schema::table('evaluation_answers', function (Blueprint $table): void {
            $table->foreignId('evaluation_questionnaire_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('question_order_snapshot')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('evaluation_questionnaires')->exists() || DB::table('evaluation_templates')->whereNull('job_title_id')->exists()) {
            throw new RuntimeException('A reversão descartaria modelos ou histórico da Fase 10B.');
        }

        Schema::table('evaluation_answers', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('evaluation_questionnaire_id');
            $table->dropColumn('question_order_snapshot');
        });
        Schema::dropIfExists('evaluation_questionnaires');
        Schema::dropIfExists('evaluation_configuration');
        Schema::table('evaluation_templates', function (Blueprint $table): void {
            $table->dropUnique('uq_active_template_scope');
            $table->dropColumn(['active_job_scope', 'active_department_scope']);
            $table->foreignId('job_title_id')->change();
        });
    }
};

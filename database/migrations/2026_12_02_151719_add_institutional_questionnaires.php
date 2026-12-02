<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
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
        $this->assertNoActiveScopeDuplicates();

        $jobTitleNullable = (bool) (collect(Schema::getColumns('evaluation_templates'))
            ->firstWhere('name', 'job_title_id')['nullable'] ?? false);
        $hasActiveJobScope = Schema::hasColumn('evaluation_templates', 'active_job_scope');
        $hasActiveDepartmentScope = Schema::hasColumn('evaluation_templates', 'active_department_scope');
        $hasActiveScopeIndex = Schema::hasIndex('evaluation_templates', 'uq_active_template_scope');

        if (! $jobTitleNullable || ! $hasActiveJobScope || ! $hasActiveDepartmentScope || ! $hasActiveScopeIndex) {
            Schema::table('evaluation_templates', function (Blueprint $table) use (
                $jobTitleNullable,
                $hasActiveJobScope,
                $hasActiveDepartmentScope,
                $hasActiveScopeIndex,
            ): void {
                if (! $jobTitleNullable) {
                    $table->foreignId('job_title_id')->nullable()->change();
                }

                if (! $hasActiveJobScope) {
                    $table->unsignedBigInteger('active_job_scope')
                        ->virtualAs('CASE WHEN is_active = 1 AND deleted_at IS NULL THEN COALESCE(job_title_id, 0) END');
                }

                if (! $hasActiveDepartmentScope) {
                    $table->unsignedBigInteger('active_department_scope')
                        ->virtualAs('CASE WHEN is_active = 1 AND deleted_at IS NULL THEN COALESCE(department_id, 0) END');
                }

                if (! $hasActiveScopeIndex) {
                    $table->unique(['active_job_scope', 'active_department_scope'], 'uq_active_template_scope');
                }
            });
        }

        if (! Schema::hasTable('evaluation_configuration')) {
            Schema::create('evaluation_configuration', function (Blueprint $table): void {
                $table->engine('InnoDB');
                $table->unsignedTinyInteger('id')->primary();
            });
        }
        DB::table('evaluation_configuration')->insertOrIgnore(['id' => 1]);

        if (! Schema::hasTable('evaluation_questionnaires')) {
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
        } else {
            $questionnaireForeignKeys = array_column(Schema::getForeignKeys('evaluation_questionnaires'), 'name');
            $hasQuestionnaireUnique = Schema::hasIndex('evaluation_questionnaires', 'uq_evaluation_questionnaire');

            if (
                ! in_array('evaluation_questionnaires_evaluation_id_foreign', $questionnaireForeignKeys, true)
                || ! in_array('evaluation_questionnaires_evaluation_template_id_foreign', $questionnaireForeignKeys, true)
                || ! $hasQuestionnaireUnique
            ) {
                Schema::table('evaluation_questionnaires', function (Blueprint $table) use (
                    $questionnaireForeignKeys,
                    $hasQuestionnaireUnique,
                ): void {
                    if (! in_array('evaluation_questionnaires_evaluation_id_foreign', $questionnaireForeignKeys, true)) {
                        $table->foreign('evaluation_id')->references('id')->on('evaluations')->cascadeOnDelete();
                    }

                    if (! in_array('evaluation_questionnaires_evaluation_template_id_foreign', $questionnaireForeignKeys, true)) {
                        $table->foreign('evaluation_template_id')->references('id')->on('evaluation_templates')->restrictOnDelete();
                    }

                    if (! $hasQuestionnaireUnique) {
                        $table->unique(['evaluation_id', 'evaluation_template_id'], 'uq_evaluation_questionnaire');
                    }
                });
            }
        }

        $hasQuestionnaireColumn = Schema::hasColumn('evaluation_answers', 'evaluation_questionnaire_id');
        $hasOrderSnapshotColumn = Schema::hasColumn('evaluation_answers', 'question_order_snapshot');
        $answerForeignKeys = array_column(Schema::getForeignKeys('evaluation_answers'), 'name');
        $hasQuestionnaireForeign = in_array('evaluation_answers_evaluation_questionnaire_id_foreign', $answerForeignKeys, true);

        if (! $hasQuestionnaireColumn || ! $hasQuestionnaireForeign || ! $hasOrderSnapshotColumn) {
            Schema::table('evaluation_answers', function (Blueprint $table) use (
                $hasQuestionnaireColumn,
                $hasQuestionnaireForeign,
                $hasOrderSnapshotColumn,
            ): void {
                if (! $hasQuestionnaireColumn) {
                    $table->foreignId('evaluation_questionnaire_id')->nullable()->constrained()->cascadeOnDelete();
                } elseif (! $hasQuestionnaireForeign) {
                    $table->foreign('evaluation_questionnaire_id')
                        ->references('id')
                        ->on('evaluation_questionnaires')
                        ->cascadeOnDelete();
                }

                if (! $hasOrderSnapshotColumn) {
                    $table->unsignedSmallInteger('question_order_snapshot')->nullable();
                }
            });
        }
    }

    public function assertNoActiveScopeDuplicates(?Builder $query = null): void
    {
        $hasDuplicates = ($query ?? DB::table('evaluation_templates'))
            ->selectRaw('1')
            ->where('is_active', true)
            ->whereNull('deleted_at')
            ->groupBy('job_title_id', 'department_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasDuplicates) {
            throw new RuntimeException('Regularize os questionários ativos com escopo duplicado antes de aplicar a Fase 10B.');
        }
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

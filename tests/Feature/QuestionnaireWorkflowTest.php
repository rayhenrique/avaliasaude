<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EvaluationTemplate;
use App\Models\JobTitle;
use App\Models\TemplateQuestion;
use App\Models\User;
use App\Services\TemplateResolverService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class QuestionnaireWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    public function test_only_one_active_template_is_allowed_per_pair_and_questions_are_scoped_and_ordered(): void
    {
        $department = Department::factory()->create();
        $job = JobTitle::factory()->create();
        $this->actingAs(User::factory()->create(['role' => UserRole::Secretario]));
        $general = ['title' => 'Padrão do cargo', 'job_title_id' => $job->id];
        $generalId = $this->postJson(route('templates.store'), $general)->assertCreated()->json('id');
        $this->postJson(route('templates.store'), $general)->assertUnprocessable()->assertJsonValidationErrors('job_title_id');
        $specificId = $this->postJson(route('templates.store'), [...$general, 'department_id' => $department->id])
            ->assertCreated()->json('id');
        $draftId = $this->postJson(route('templates.store'), [...$general, 'is_active' => false])->assertCreated()->json('id');
        $this->patchJson(route('templates.update', $draftId), ['is_active' => true])->assertUnprocessable();
        $this->patchJson(route('templates.update', $generalId), ['is_active' => false])->assertOk();
        $this->patchJson(route('templates.update', $draftId), ['is_active' => true, 'title' => 'Revisado'])
            ->assertOk()->assertJsonPath('title', 'Revisado');

        $this->postJson(route('templates.questions.store', $specificId), ['question_text' => 'Última', 'sort_order' => 8])->assertCreated();
        $question = $this->postJson(route('templates.questions.store', $specificId), ['question_text' => 'Primeira', 'sort_order' => 1])
            ->assertCreated()->json('id');
        $this->patchJson(route('templates.questions.update', [$specificId, $question]), ['is_active' => false, 'helper_text' => 'Ajuda'])
            ->assertOk()->assertJsonPath('is_active', false);
        $this->patchJson(route('templates.questions.update', [$draftId, $question]), ['is_active' => true])->assertNotFound();
        $this->postJson(route('templates.questions.store', $specificId), ['question_text' => 'Inválida', 'sort_order' => 0])
            ->assertUnprocessable()->assertJsonValidationErrors('sort_order');
        $this->getJson(route('templates.questions.index', $specificId))->assertOk()
            ->assertJsonPath('data.0.question_text', 'Primeira')->assertJsonPath('data.1.question_text', 'Última');
    }

    public function test_duplication_copies_active_and_inactive_questions_and_preserves_the_source(): void
    {
        $author = User::factory()->create(['role' => UserRole::Subsecretario]);
        $source = EvaluationTemplate::factory()->create();
        $first = TemplateQuestion::factory()->for($source)->create(['sort_order' => 1, 'is_active' => false, 'helper_text' => 'Ajuda']);
        $second = TemplateQuestion::factory()->for($source)->create(['sort_order' => 2]);
        $job = JobTitle::factory()->create();
        $department = Department::factory()->create();
        $data = ['job_title_id' => $job->id, 'department_id' => $department->id];

        $this->actingAs($author)->postJson(route('templates.duplicate', $source), $data)
            ->assertCreated()->assertJsonPath('title', $source->title)
            ->assertJsonPath('created_by', $author->id)
            ->assertJsonPath('questions.0.question_text', $first->question_text)
            ->assertJsonPath('questions.0.helper_text', 'Ajuda')
            ->assertJsonPath('questions.0.is_active', false)
            ->assertJsonPath('questions.1.question_text', $second->question_text);
        $this->postJson(route('templates.duplicate', $source), $data)->assertUnprocessable()->assertJsonValidationErrors('job_title_id');

        $this->assertSame(2, $source->questions()->count());
        $this->assertDatabaseCount('evaluation_templates', 2);
        $this->assertDatabaseCount('template_questions', 4);
        $this->actingAs(User::factory()->create(['role' => UserRole::Coordenador]))
            ->postJson(route('templates.duplicate', $source), $data)->assertForbidden();
    }

    public function test_resolver_always_includes_standard_and_prefers_the_exact_match_over_combining_individual_scopes(): void
    {
        $employee = Employee::factory()->create();
        $resolver = app(TemplateResolverService::class);
        $standard = EvaluationTemplate::factory()->standard()->has(TemplateQuestion::factory(), 'questions')->create();
        EvaluationTemplate::factory()->for(Department::factory())->for($employee->jobTitle)->create();
        $this->assertSame([$standard->id], $resolver->resolve($employee)->modelKeys());

        $bySector = EvaluationTemplate::factory()->for($employee->department)->create(['job_title_id' => null]);
        $this->assertSame([$standard->id, $bySector->id], $resolver->resolve($employee)->modelKeys());
        $bySector->update(['is_active' => false]);

        $byJob = EvaluationTemplate::factory()->for($employee->jobTitle)->create();
        $this->assertSame([$standard->id, $byJob->id], $resolver->resolve($employee)->modelKeys());
        $bySector->update(['is_active' => true]);
        $this->assertSame([$standard->id, $bySector->id, $byJob->id], $resolver->resolve($employee)->modelKeys());

        $exact = EvaluationTemplate::factory()->for($employee->jobTitle)->for($employee->department)->create();
        $this->assertSame([$standard->id, $exact->id], $resolver->resolve($employee)->modelKeys());
        $exact->delete();
        $this->assertSame([$standard->id, $bySector->id, $byJob->id], $resolver->resolve($employee)->modelKeys());
    }
}

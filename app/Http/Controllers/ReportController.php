<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ReportRequest;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Evaluation;
use App\Models\EvaluationCycle;
use App\Models\JobTitle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(ReportRequest $request): JsonResponse
    {
        return $this->page($request, $this->filtered($request));
    }

    public function history(ReportRequest $request, Employee $employee): JsonResponse
    {
        Gate::authorize('view', $employee);

        return $this->page($request, $this->filtered($request)->whereBelongsTo($employee));
    }

    public function options(ReportRequest $request): JsonResponse
    {
        $visible = $this->filtered($request);
        $dimensions = [
            'cycles' => [EvaluationCycle::query(), 'evaluation_cycle_id'],
            'departments' => [Department::withTrashed(), 'department_id'],
            'jobs' => [JobTitle::withTrashed(), 'job_title_id'],
        ];
        $options = [];

        foreach ($dimensions as $key => [$query, $column]) {
            $options[$key] = $query->whereIn('id', (clone $visible)->select($column)->distinct())
                ->orderBy('name')->orderBy('id')->get(['id', 'name']);
        }

        return response()->json($options);
    }

    public function export(ReportRequest $request): StreamedResponse
    {
        $query = $this->filtered($request);

        return response()->streamDownload(function () use ($query): void {
            $stream = fopen('php://output', 'wb');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['Funcionário', 'CPF', 'Setor', 'Cargo', 'Ciclo', 'Classificação', 'Média', 'Enviada em'], ';', '"', '', "\r\n");

            foreach ($query->lazyById(500) as $evaluation) {
                $row = [
                    $evaluation->employee->name,
                    $evaluation->employee->formatted_cpf,
                    $evaluation->department->name,
                    $evaluation->jobTitle->name,
                    $evaluation->evaluationCycle->name,
                    $evaluation->classification->value,
                    str_replace('.', ',', $evaluation->average_score),
                    $evaluation->submitted_at->format('d/m/Y H:i'),
                ];
                fputcsv($stream, array_map($this->csvValue(...), $row), ';', '"', '', "\r\n");
            }

            fclose($stream);
        }, 'avaliacoes.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @param Builder<Evaluation> $query */
    private function page(ReportRequest $request, Builder $query): JsonResponse
    {
        return response()->json($query->orderByDesc('submitted_at')->orderByDesc('id')
            ->paginate((int) $request->validated('per_page', 15))->withQueryString());
    }

    /** @return Builder<Evaluation> */
    private function filtered(ReportRequest $request): Builder
    {
        $filters = $request->validated();
        $department = $request->departmentScope();
        if ($department !== null && isset($filters['department_id'])) {
            abort_unless((int) $filters['department_id'] === $department, 403);
        }

        $query = Evaluation::query()->with([
            'employee' => fn ($query) => $query->select(['id', 'name', 'cpf']),
            'department:id,name',
            'jobTitle:id,name',
            'evaluationCycle:id,name',
        ]);
        if ($department !== null) {
            $query->where('department_id', $department);
        }

        if (isset($filters['employee_id'])) {
            Gate::authorize('view', Employee::withTrashed()->findOrFail($filters['employee_id']));
        }

        foreach (['evaluation_cycle_id', 'employee_id', 'department_id', 'job_title_id', 'classification'] as $filter) {
            if (isset($filters[$filter])) {
                $query->where($filter, $filters[$filter]);
            }
        }

        if (filled($search = $filters['search'] ?? null)) {
            $cpf = preg_match('/\A[0-9.\- ]+\z/', $search) === 1 ? preg_replace('/[^0-9]/', '', $search) : '';

            $query->whereHas('employee', static function (Builder $query) use ($search, $cpf): void {
                $query->whereLike('name', '%'.$search.'%');
                if ($cpf !== '') {
                    $query->orWhereLike('cpf', '%'.$cpf.'%');
                }
            });
        }

        return $query;
    }

    private function csvValue(?string $value): string
    {
        $value ??= '';

        return preg_match('/\A(?:[\t\r\n]|[\p{Z}\x{FEFF}\x{200B}\x00-\x20]*[=+@\-＝＋＠－])/u', $value) === 1
            ? "'".$value
            : $value;
    }
}

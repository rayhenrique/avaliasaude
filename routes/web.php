<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\ApprovalStatusController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredCoordinatorController;
use App\Http\Controllers\CoordinatorApprovalController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EvaluationController;
use App\Http\Controllers\EvaluationCycleController;
use App\Http\Controllers\EvaluationTemplateController;
use App\Http\Controllers\HelpArticleController;
use App\Http\Controllers\JobTitleController;
use App\Http\Controllers\PanelPageController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SystemReleaseController;
use App\Http\Controllers\TemplateQuestionController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\EnsureUserIsApproved;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::view('/', 'landing')->name('landing');

Route::middleware('guest')->group(function (): void {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');

    Route::get('/cadastro', [RegisteredCoordinatorController::class, 'create'])->name('register');
    Route::post('/cadastro', [RegisteredCoordinatorController::class, 'store'])
        ->middleware('throttle:coordinator-registration')
        ->name('register.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::can('viewAny', User::class)->group(function (): void {
        Route::get('/painel/usuarios', PanelPageController::class)->defaults('section', 'usuarios');

        Route::get('/coordinator-approvals', [CoordinatorApprovalController::class, 'index'])->name('coordinator-approvals.index');
        Route::post('/coordinator-approvals/{coordinator}/approve', [CoordinatorApprovalController::class, 'approve'])->name('coordinator-approvals.approve');
        Route::post('/coordinator-approvals/{coordinator}/reject', [CoordinatorApprovalController::class, 'reject'])->name('coordinator-approvals.reject');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::match(['PUT', 'PATCH'], '/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::post('/users/{user}/activate', [UserController::class, 'activate'])->name('users.activate');
        Route::post('/users/{user}/deactivate', [UserController::class, 'deactivate'])->name('users.deactivate');
        Route::post('/users/{user}/approve', [UserController::class, 'approve'])->name('users.approve');
        Route::post('/users/{user}/reject', [UserController::class, 'reject'])->name('users.reject');
        Route::post('/users/{user}/password', [UserController::class, 'resetPassword'])->name('users.password');
    });

    Route::middleware(EnsureUserIsActive::class)->group(function (): void {
        Route::get('/status-cadastro', ApprovalStatusController::class)->name('approval.status');
        Route::middleware(EnsureUserIsApproved::class)->group(function (): void {
            Route::get('/dashboard', DashboardController::class)->name('dashboard');
            Route::get('/painel/{section}', PanelPageController::class)
                ->whereIn('section', ['aprovacoes', 'usuarios', 'setores', 'cargos', 'funcionarios', 'questionarios', 'ciclos', 'avaliacoes', 'relatorios', 'ajuda', 'versoes'])
                ->name('panel.module');

            Route::apiResource('departments', DepartmentController::class);
            Route::apiResource('job-titles', JobTitleController::class);
            Route::apiResource('employees', EmployeeController::class);
            Route::get('/employees/{employee}/edit', [EmployeeController::class, 'edit'])->name('employees.edit');

            Route::apiResource('templates', EvaluationTemplateController::class)->except('destroy');
            Route::post('/templates/{template}/duplicate', [EvaluationTemplateController::class, 'duplicate'])->name('templates.duplicate');
            Route::scopeBindings()->group(function (): void {
                Route::patch('/templates/{template}/questions/order', [TemplateQuestionController::class, 'reorder'])->name('templates.questions.reorder');
                Route::apiResource('templates.questions', TemplateQuestionController::class)->except('destroy');
            });

            Route::apiResource('cycles', EvaluationCycleController::class)->except('destroy');
            Route::post('/cycles/{cycle}/open', [EvaluationCycleController::class, 'open'])->name('cycles.open');
            Route::post('/cycles/{cycle}/close', [EvaluationCycleController::class, 'close'])->name('cycles.close');
            Route::get('/cycles/{cycle}/eligible-employees', [EvaluationController::class, 'eligible'])->name('evaluations.eligible');
            Route::get('/cycles/{cycle}/employees/{employee}/questionnaire', [EvaluationController::class, 'questionnaire'])->name('evaluations.questionnaire');
            Route::post('/cycles/{cycle}/employees/{employee}/evaluations', [EvaluationController::class, 'store'])->name('evaluations.store');
            Route::apiResource('evaluations', EvaluationController::class)->only(['index', 'show']);

            Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
            Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
            Route::get('/reports/options', [ReportController::class, 'options'])->name('reports.options');
            Route::get('/reports/employees/{employee}', [ReportController::class, 'history'])->withTrashed()->name('reports.history');

            Route::get('/help-articles', [HelpArticleController::class, 'index'])->name('help-articles.index');
            Route::get('/help-articles/{article:slug}', [HelpArticleController::class, 'show'])->name('help-articles.show');

            Route::get('/releases', [SystemReleaseController::class, 'index'])->name('releases.index');
            Route::get('/releases/{release}', [SystemReleaseController::class, 'show'])->name('releases.show');
            Route::post('/releases/{release}/mark-read', [SystemReleaseController::class, 'markRead'])->name('releases.mark-read');

            Route::prefix('manage')->name('manage.')->group(function (): void {
                Route::get('/help-articles', [HelpArticleController::class, 'manage'])->name('help-articles.index');
                Route::get('/help-articles/{article}', [HelpArticleController::class, 'manageShow'])->name('help-articles.show');
                Route::post('/help-articles', [HelpArticleController::class, 'store'])->name('help-articles.store');
                Route::match(['PUT', 'PATCH'], '/help-articles/{article}', [HelpArticleController::class, 'update'])->name('help-articles.update');
                Route::get('/releases', [SystemReleaseController::class, 'manage'])->name('releases.index');
                Route::post('/releases', [SystemReleaseController::class, 'store'])->name('releases.store');
                Route::match(['PUT', 'PATCH'], '/releases/{release}', [SystemReleaseController::class, 'update'])->name('releases.update');
                Route::post('/releases/{release}/publish', [SystemReleaseController::class, 'publish'])->name('releases.publish');
            });
        });
    });
});

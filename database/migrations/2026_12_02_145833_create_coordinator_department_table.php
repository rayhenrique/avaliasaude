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
        Schema::create('coordinator_department', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('department_id')->constrained('departments')->restrictOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->primary(['user_id', 'department_id']);
            $table->timestamps();
        });

        $this->backfill();
    }

    public function backfill(): void
    {
        $timestamp = now();

        DB::table('coordinator_department')->insertUsing(
            ['user_id', 'department_id', 'created_at', 'updated_at'],
            DB::table('users')->select('users.id', 'users.department_id')
                ->selectRaw('?, ?', [$timestamp, $timestamp])
                ->leftJoin('coordinator_department', fn ($join) => $join
                    ->on('coordinator_department.user_id', '=', 'users.id')
                    ->on('coordinator_department.department_id', '=', 'users.department_id'))
                ->where('users.role', 'coordenador')
                ->whereNotNull('users.department_id')
                ->whereNull('coordinator_department.user_id'),
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('coordinator_department');
    }
};

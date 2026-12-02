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
        $titleType = (string) (collect(Schema::getColumns('system_releases'))
            ->firstWhere('name', 'title')['type_name'] ?? '');
        $hasSourceNotes = Schema::hasColumn('system_releases', 'source_notes');

        if ($titleType !== 'text' || ! $hasSourceNotes) {
            Schema::table('system_releases', function (Blueprint $table) use ($titleType, $hasSourceNotes): void {
                if ($titleType !== 'text') {
                    $table->text('title')->change();
                }

                if (! $hasSourceNotes) {
                    $table->longText('source_notes')->nullable();
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('system_releases')->whereRaw('CHAR_LENGTH(title) > 160')->exists()) {
            throw new RuntimeException('A reversão reduziria títulos de versões já sincronizadas.');
        }

        Schema::table('system_releases', function (Blueprint $table): void {
            $table->string('title', 160)->change();
            $table->dropColumn('source_notes');
        });
    }
};

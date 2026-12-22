<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('students')
            ->where(function (Builder $query): void {
                $query->whereNull('name')
                    ->orWhereRaw('TRIM(name) = ?', ['']);
            })
            ->chunkById(100, function (Collection $students): void {
                foreach ($students as $student) {
                    DB::table('students')
                        ->where('id', $student->id)
                        ->update([
                            'name' => trim("{$student->first_name} {$student->last_name}"),
                        ]);
                }
            });

        Schema::table('students', function (Blueprint $table): void {
            $table->string('name')->nullable(false)->change();
        });

        Schema::table('students', function (Blueprint $table): void {
            $table->dropColumn(['first_name', 'last_name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        throw new LogicException('The original student name parts cannot be recovered after they are dropped.');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('employee_tenures', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id')->index();
            $table->date('doj')->nullable();
            $table->date('doe')->nullable();
            $table->string('pf', 100)->nullable();
            $table->string('uan', 100)->nullable();
            $table->string('esic', 100)->nullable();
            $table->string('exit_reason')->nullable();
            $table->string('rejoin_note')->nullable();
            $table->timestamps();
        });

        // Backfill existing employees so every current and exited employee has their initial tenure history
        $now = now();
        $employees = DB::table('employees')->get(['id', 'doj', 'doe', 'pf', 'uan', 'esic']);
        $rows = [];
        foreach ($employees as $emp) {
            $rows[] = [
                'employee_id' => $emp->id,
                'doj' => $emp->doj,
                'doe' => $emp->doe,
                'pf' => $emp->pf,
                'uan' => $emp->uan,
                'esic' => $emp->esic,
                'exit_reason' => null,
                'rejoin_note' => 'Initial employment record',
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if (!empty($rows)) {
            DB::table('employee_tenures')->insert($rows);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_tenures');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('priorities', function (Blueprint $table) {
            // Legacy values remain untouched; manual decisions do not invent scores.
            $table->decimal('k_score', 3, 2)->nullable()->change();
            $table->decimal('d_score', 3, 2)->nullable()->change();
            $table->decimal('f_score', 3, 2)->nullable()->change();
            $table->decimal('u_score', 3, 2)->nullable()->change();
            $table->decimal('score', 5, 3)->nullable()->change();
            $table->string('level', 20)->nullable()->change();
            $table->timestamp('calculated_at')->nullable()->change();
            $table->enum('priority_level', ['tinggi', 'sedang', 'rendah'])->nullable();
            $table->text('priority_reason')->nullable();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->index('priority_level');
        });

        Schema::create('priority_change_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('priority_id')->constrained('priorities')->restrictOnDelete();
            $table->foreignId('changed_by')->constrained('users')->restrictOnDelete();
            $table->enum('old_level', ['tinggi', 'sedang', 'rendah'])->nullable();
            $table->enum('new_level', ['tinggi', 'sedang', 'rendah']);
            $table->text('reason');
            $table->timestamp('changed_at');
            $table->timestamps();
        });

        // SQLite does not compile enum columns to constrained types.
        if (DB::connection()->getDriverName() === 'sqlite') {
            DB::unprepared("CREATE TRIGGER priority_change_logs_level_insert BEFORE INSERT ON priority_change_logs
                WHEN (NEW.old_level IS NOT NULL AND NEW.old_level NOT IN ('tinggi', 'sedang', 'rendah'))
                  OR NEW.new_level NOT IN ('tinggi', 'sedang', 'rendah')
                BEGIN SELECT RAISE(ABORT, 'Invalid priority level'); END");
            DB::unprepared("CREATE TRIGGER priority_change_logs_level_update BEFORE UPDATE OF old_level, new_level ON priority_change_logs
                WHEN (NEW.old_level IS NOT NULL AND NEW.old_level NOT IN ('tinggi', 'sedang', 'rendah'))
                  OR NEW.new_level NOT IN ('tinggi', 'sedang', 'rendah')
                BEGIN SELECT RAISE(ABORT, 'Invalid priority level'); END");
        } elseif (DB::connection()->getDriverName() === 'mysql') {
            // MariaDB 10.4 enforces CHECK constraints; retain defense without lax SQL modes.
            DB::statement("ALTER TABLE priority_change_logs ADD CONSTRAINT priority_change_logs_old_level_check CHECK (old_level IS NULL OR old_level IN ('tinggi', 'sedang', 'rendah'))");
            DB::statement("ALTER TABLE priority_change_logs ADD CONSTRAINT priority_change_logs_new_level_check CHECK (new_level IN ('tinggi', 'sedang', 'rendah'))");
        }
    }

    public function down(): void
    {
        // A rollback must not discard manual decisions, audit history, or legacy values.
        if (Schema::hasTable('priority_change_logs') && DB::table('priority_change_logs')->exists()) {
            throw new RuntimeException(
                'Cannot roll back manual priorities while audit history exists. Preserve the data and use a forward migration.'
            );
        }

        if (DB::table('priorities')->whereNotNull('priority_level')->exists()) {
            throw new RuntimeException(
                'Cannot roll back while manual priority records exist. Preserve the data and use a forward migration.'
            );
        }

        foreach (['k_score', 'd_score', 'f_score', 'u_score', 'score', 'level', 'calculated_at'] as $column) {
            if (DB::table('priorities')->whereNull($column)->exists()) {
                throw new RuntimeException(
                    "Cannot restore priorities.{$column} to NOT NULL because legacy rows contain NULL; no replacement score will be fabricated."
                );
            }
        }

        Schema::table('priorities', function (Blueprint $table) {
            $table->decimal('k_score', 3, 2)->nullable(false)->change();
            $table->decimal('d_score', 3, 2)->nullable(false)->change();
            $table->decimal('f_score', 3, 2)->nullable(false)->change();
            $table->decimal('u_score', 3, 2)->nullable(false)->change();
            $table->decimal('score', 5, 3)->nullable(false)->change();
            $table->string('level', 20)->nullable(false)->change();
            $table->timestamp('calculated_at')->nullable(false)->change();
        });

        // Drop new columns only after restoring legacy constraints. Drop audit table last.
        Schema::table('priorities', function (Blueprint $table) {
            $table->dropForeign(['assigned_by']);
            $table->dropIndex(['priority_level']);
            $table->dropColumn(['priority_level', 'priority_reason', 'assigned_by']);
        });

        if (DB::connection()->getDriverName() === 'sqlite') {
            DB::unprepared('DROP TRIGGER IF EXISTS priority_change_logs_level_insert');
            DB::unprepared('DROP TRIGGER IF EXISTS priority_change_logs_level_update');
        }
        Schema::dropIfExists('priority_change_logs');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('account_status')
                ->default('approved')
                ->index();
            $table->text('account_rejection_reason')->nullable();
            $table->timestamp('account_reviewed_at')->nullable();
            $table->foreignId('account_reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('account_reviewed_by');
            $table->dropColumn([
                'account_status',
                'account_rejection_reason',
                'account_reviewed_at',
            ]);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'kapal_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->foreignId('kapal_id')
                    ->nullable()
                    ->after('role')
                    ->constrained('kapals')
                    ->nullOnDelete();
            });
        }

        if (Schema::hasTable('pengeluarans') && ! Schema::hasColumn('pengeluarans', 'kapal_id')) {
            Schema::table('pengeluarans', function (Blueprint $table) {
                $table->foreignId('kapal_id')
                    ->nullable()
                    ->after('user_id')
                    ->constrained('kapals')
                    ->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'kapal_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropConstrainedForeignId('kapal_id');
            });
        }

        if (Schema::hasTable('pengeluarans') && Schema::hasColumn('pengeluarans', 'kapal_id')) {
            Schema::table('pengeluarans', function (Blueprint $table) {
                $table->dropConstrainedForeignId('kapal_id');
            });
        }
    }
};

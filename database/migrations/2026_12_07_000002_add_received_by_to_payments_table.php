<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('ALTER TABLE payments ADD COLUMN received_by INTEGER REFERENCES users(id) ON DELETE SET NULL');

            return;
        }

        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            Schema::table('payments', function (Blueprint $table) {
                $table->dropColumn('received_by');
            });

            return;
        }

        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('received_by');
        });
    }
};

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
        Schema::table('reminder_deliveries', function (Blueprint $table) {
            $table->timestampTz('read_at')->nullable()->after('sent_at');
            $table->index(['schedule_id', 'read_at', 'sent_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reminder_deliveries', function (Blueprint $table) {
            $table->dropIndex(['schedule_id', 'read_at', 'sent_at']);
            $table->dropColumn('read_at');
        });
    }
};

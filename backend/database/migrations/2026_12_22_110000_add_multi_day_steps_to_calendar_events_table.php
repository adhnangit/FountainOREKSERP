<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Multi-day tasks: the event runs from start_at's date to end_date, with an
     * optional step for each day — [{ date: 'Y-m-d', title }].
     */
    public function up(): void
    {
        Schema::table('calendar_events', function (Blueprint $table) {
            if (!Schema::hasColumn('calendar_events', 'end_date')) {
                $table->date('end_date')->nullable()->after('end_at');
            }
            if (!Schema::hasColumn('calendar_events', 'steps')) {
                $table->json('steps')->nullable()->after('end_date');
            }
        });
    }

    public function down(): void
    {
        Schema::table('calendar_events', function (Blueprint $table) {
            foreach (['steps', 'end_date'] as $col) {
                if (Schema::hasColumn('calendar_events', $col)) $table->dropColumn($col);
            }
        });
    }
};

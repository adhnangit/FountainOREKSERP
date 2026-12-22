<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * INR charges paid after the PO (transport in India, port charge) convert at
 * the rate of the day they were paid, not the PO rate. Null = use the PO rate.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('import_orders', function (Blueprint $table) {
            if (! Schema::hasColumn('import_orders', 'transport_rate')) {
                $table->decimal('transport_rate', 12, 6)->nullable()->after('transport_amount_inr');
            }
            if (! Schema::hasColumn('import_orders', 'port_rate')) {
                $table->decimal('port_rate', 12, 6)->nullable()->after('port_charge_inr');
            }
        });
    }

    public function down(): void
    {
        Schema::table('import_orders', function (Blueprint $table) {
            $table->dropColumn(['transport_rate', 'port_rate']);
        });
    }
};

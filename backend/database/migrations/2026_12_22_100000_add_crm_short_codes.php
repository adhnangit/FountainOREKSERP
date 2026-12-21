<?php

use App\Support\CrmShortCode;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Short codes for customer links (oreksglobal.com/q/K7P2QXMA) instead of the
 * 40-character tokens. The tokens stay valid, so links already sent keep working.
 */
return new class extends Migration
{
    private const TABLES = ['crm_quotations', 'crm_brochures'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            if (!Schema::hasColumn($table, 'short_code')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->string('short_code', 12)->nullable()->unique()->after('share_token');
                });
            }

            $used = DB::table($table)->whereNotNull('short_code')->pluck('short_code')->flip();
            foreach (DB::table($table)->whereNull('short_code')->pluck('id') as $id) {
                do {
                    $code = CrmShortCode::generate();
                } while (isset($used[$code]));
                $used[$code] = true;
                DB::table($table)->where('id', $id)->update(['short_code' => $code]);
            }
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            if (Schema::hasColumn($table, 'short_code')) {
                Schema::table($table, function (Blueprint $t) use ($table) {
                    $t->dropUnique("{$table}_short_code_unique");
                    $t->dropColumn('short_code');
                });
            }
        }
    }
};

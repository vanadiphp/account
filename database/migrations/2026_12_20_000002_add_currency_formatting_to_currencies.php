<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $table = config('vanadi-account.table_prefix', 'vanadi_').'currencies';

        if (! Schema::hasTable($table)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($table): void {
            if (! Schema::hasColumn($table, 'symbol')) {
                $blueprint->string('symbol', 16)->nullable()->after('numeric_code');
            }

            if (! Schema::hasColumn($table, 'symbol_position')) {
                $blueprint->string('symbol_position', 6)->default('before')->after('symbol');
            }
        });
    }

    public function down(): void
    {
        $table = config('vanadi-account.table_prefix', 'vanadi_').'currencies';

        if (! Schema::hasTable($table)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($table): void {
            if (Schema::hasColumn($table, 'symbol_position')) {
                $blueprint->dropColumn('symbol_position');
            }

            if (Schema::hasColumn($table, 'symbol')) {
                $blueprint->dropColumn('symbol');
            }
        });
    }
};

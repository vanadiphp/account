<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $table = config('vanadi-account.table_prefix', 'vanadi_').'companies';

        if (! Schema::hasColumn($table, 'primary_color') || ! Schema::hasColumn($table, 'secondary_color')) {
            return;
        }

        DB::table($table)->where('primary_color', '#714B67')->update(['primary_color' => '#F1511B']);
        DB::table($table)->where('secondary_color', '#017E84')->update(['secondary_color' => '#286291']);
    }

    public function down(): void
    {
        $table = config('vanadi-account.table_prefix', 'vanadi_').'companies';

        if (! Schema::hasColumn($table, 'primary_color') || ! Schema::hasColumn($table, 'secondary_color')) {
            return;
        }

        DB::table($table)->where('primary_color', '#F1511B')->update(['primary_color' => '#714B67']);
        DB::table($table)->where('secondary_color', '#286291')->update(['secondary_color' => '#017E84']);
    }
};

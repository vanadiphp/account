<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $p = config('vanadi-account.table_prefix', 'vanadi_');

        Schema::table($p.'companies', function (Blueprint $table): void {
            $table->boolean('prices_include_tax')->default(false)->after('default_purchase_tax_id');
        });
    }

    public function down(): void
    {
        $p = config('vanadi-account.table_prefix', 'vanadi_');

        if (! Schema::hasColumn($p.'companies', 'prices_include_tax')) {
            return;
        }

        Schema::table($p.'companies', function (Blueprint $table): void {
            $table->dropColumn('prices_include_tax');
        });
    }
};

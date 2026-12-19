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
            $table->string('invoice_layout', 32)->default('light')->after('chart_template');
        });
    }

    public function down(): void
    {
        $p = config('vanadi-account.table_prefix', 'vanadi_');

        Schema::table($p.'companies', function (Blueprint $table): void {
            $table->dropColumn('invoice_layout');
        });
    }
};

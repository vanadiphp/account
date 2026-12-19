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
            $table->unsignedSmallInteger('logo_width')->default(160)->after('logo_path');
            $table->unsignedSmallInteger('logo_height')->default(80)->after('logo_width');
        });
    }

    public function down(): void
    {
        $p = config('vanadi-account.table_prefix', 'vanadi_');

        Schema::table($p.'companies', function (Blueprint $table): void {
            $table->dropColumn(['logo_width', 'logo_height']);
        });
    }
};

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
            $table->string('primary_color', 16)->default('#F1511B')->after('invoice_layout');
            $table->string('secondary_color', 16)->default('#286291')->after('primary_color');
            $table->string('report_font', 32)->default('Lato')->after('secondary_color');
            $table->string('report_header')->nullable()->after('report_font');
            $table->text('report_footer')->nullable()->after('report_header');
            $table->text('company_details')->nullable()->after('report_footer');
            $table->string('logo_path')->nullable()->after('company_details');
            $table->string('layout_background', 16)->default('blank')->after('logo_path');
            $table->string('layout_background_image')->nullable()->after('layout_background');
        });
    }

    public function down(): void
    {
        $p = config('vanadi-account.table_prefix', 'vanadi_');

        Schema::table($p.'companies', function (Blueprint $table): void {
            $table->dropColumn([
                'primary_color',
                'secondary_color',
                'report_font',
                'report_header',
                'report_footer',
                'company_details',
                'logo_path',
                'layout_background',
                'layout_background_image',
            ]);
        });
    }
};

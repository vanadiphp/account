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

        if (! Schema::hasTable($p.'countries')) {
            Schema::create($p.'countries', function (Blueprint $table): void {
                $table->id();
                $table->string('iso2', 2)->unique();
                $table->string('iso3', 3)->unique();
                $table->string('name');
                $table->string('numeric_code', 3)->nullable();
                $table->string('region')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable($p.'currencies')) {
            Schema::create($p.'currencies', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 3)->unique();
                $table->string('name');
                $table->string('numeric_code', 3)->nullable();
                $table->string('symbol', 16)->nullable();
                $table->string('symbol_position', 6)->default('before');
                $table->unsignedTinyInteger('decimal_places')->default(2);
                $table->boolean('active')->default(false);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable($p.'cities')) {
            Schema::create($p.'cities', function (Blueprint $table) use ($p): void {
                $table->id();
                $table->foreignId('country_id')->constrained($p.'countries')->cascadeOnDelete();
                $table->unsignedBigInteger('geoname_id')->unique();
                $table->string('name');
                $table->string('ascii_name')->nullable();
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();
                $table->unsignedInteger('population')->default(0);
                $table->string('timezone')->nullable();
                $table->timestamps();
                $table->index(['country_id', 'name']);
            });
        }
    }

    public function down(): void
    {
        $p = config('vanadi-account.table_prefix', 'vanadi_');

        Schema::dropIfExists($p.'cities');
        Schema::dropIfExists($p.'currencies');
        Schema::dropIfExists($p.'countries');
    }
};

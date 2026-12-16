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

        Schema::create($p.'companies', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('currency', 3)->default('KES');
            $table->string('country_code', 2)->nullable();
            $table->string('chart_template', 32)->nullable();
            $table->foreignId('default_sale_tax_id')->nullable();
            $table->foreignId('default_purchase_tax_id')->nullable();
            $table->foreignId('account_receivable_id')->nullable();
            $table->foreignId('account_payable_id')->nullable();
            $table->foreignId('income_account_id')->nullable();
            $table->foreignId('expense_account_id')->nullable();
            $table->timestamps();
        });

        Schema::create($p.'account_groups', function (Blueprint $table) use ($p): void {
            $table->id();
            $table->foreignId('company_id')->constrained($p.'companies')->cascadeOnDelete();
            $table->string('code')->nullable();
            $table->string('name');
            $table->timestamps();
            $table->unique(['company_id', 'code']);
        });

        Schema::create($p.'accounts', function (Blueprint $table) use ($p): void {
            $table->id();
            $table->foreignId('company_id')->constrained($p.'companies')->cascadeOnDelete();
            $table->foreignId('group_id')->nullable()->constrained($p.'account_groups')->nullOnDelete();
            $table->string('code');
            $table->string('name');
            $table->string('account_type', 32);
            $table->boolean('reconcile')->default(false);
            $table->boolean('deprecated')->default(false);
            $table->timestamps();
            $table->unique(['company_id', 'code']);
        });

        Schema::create($p.'journals', function (Blueprint $table) use ($p): void {
            $table->id();
            $table->foreignId('company_id')->constrained($p.'companies')->cascadeOnDelete();
            $table->string('code', 16);
            $table->string('name');
            $table->string('type', 16);
            $table->foreignId('default_account_id')->nullable()->constrained($p.'accounts')->nullOnDelete();
            $table->unsignedBigInteger('sequence_next')->default(1);
            $table->string('sequence_prefix')->nullable();
            $table->timestamps();
            $table->unique(['company_id', 'code']);
        });

        Schema::create($p.'tax_groups', function (Blueprint $table) use ($p): void {
            $table->id();
            $table->foreignId('company_id')->constrained($p.'companies')->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create($p.'taxes', function (Blueprint $table) use ($p): void {
            $table->id();
            $table->foreignId('company_id')->constrained($p.'companies')->cascadeOnDelete();
            $table->foreignId('tax_group_id')->nullable()->constrained($p.'tax_groups')->nullOnDelete();
            $table->string('name');
            $table->string('amount_type', 16)->default('percent');
            $table->decimal('amount', 16, 6)->default(0);
            $table->boolean('price_include')->default(false);
            $table->string('type_tax_use', 16)->default('sale'); // sale|purchase|none
            $table->foreignId('invoice_account_id')->nullable()->constrained($p.'accounts')->nullOnDelete();
            $table->foreignId('refund_account_id')->nullable()->constrained($p.'accounts')->nullOnDelete();
            $table->boolean('active')->default(true);
            $table->string('external_code', 32)->nullable(); // e.g. eTIMS taxTyCd A–E
            $table->timestamps();
        });

        Schema::create($p.'partners', function (Blueprint $table) use ($p): void {
            $table->id();
            $table->foreignId('company_id')->constrained($p.'companies')->cascadeOnDelete();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('vat')->nullable();
            $table->boolean('is_customer')->default(true);
            $table->boolean('is_supplier')->default(false);
            $table->foreignId('property_account_receivable_id')->nullable()->constrained($p.'accounts')->nullOnDelete();
            $table->foreignId('property_account_payable_id')->nullable()->constrained($p.'accounts')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create($p.'products', function (Blueprint $table) use ($p): void {
            $table->id();
            $table->foreignId('company_id')->constrained($p.'companies')->cascadeOnDelete();
            $table->string('name');
            $table->string('default_code')->nullable();
            $table->decimal('list_price', 20, 6)->default(0);
            $table->decimal('standard_price', 20, 6)->default(0);
            $table->foreignId('income_account_id')->nullable()->constrained($p.'accounts')->nullOnDelete();
            $table->foreignId('expense_account_id')->nullable()->constrained($p.'accounts')->nullOnDelete();
            $table->foreignId('sale_tax_id')->nullable()->constrained($p.'taxes')->nullOnDelete();
            $table->foreignId('purchase_tax_id')->nullable()->constrained($p.'taxes')->nullOnDelete();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create($p.'moves', function (Blueprint $table) use ($p): void {
            $table->id();
            $table->foreignId('company_id')->constrained($p.'companies')->cascadeOnDelete();
            $table->foreignId('journal_id')->constrained($p.'journals')->restrictOnDelete();
            $table->foreignId('partner_id')->nullable()->constrained($p.'partners')->nullOnDelete();
            $table->string('move_type', 16)->default('entry');
            $table->string('state', 16)->default('draft');
            $table->string('name')->nullable();
            $table->string('ref')->nullable();
            $table->date('date');
            $table->date('invoice_date')->nullable();
            $table->date('invoice_date_due')->nullable();
            $table->string('currency', 3);
            $table->decimal('amount_untaxed', 20, 6)->default(0);
            $table->decimal('amount_tax', 20, 6)->default(0);
            $table->decimal('amount_total', 20, 6)->default(0);
            $table->decimal('amount_residual', 20, 6)->default(0);
            $table->foreignId('reversed_entry_id')->nullable()->constrained($p.'moves')->nullOnDelete();
            $table->timestamp('posted_at')->nullable();
            $table->timestamps();
            $table->index(['company_id', 'move_type', 'state']);
        });

        Schema::create($p.'move_lines', function (Blueprint $table) use ($p): void {
            $table->id();
            $table->foreignId('move_id')->constrained($p.'moves')->cascadeOnDelete();
            $table->foreignId('company_id')->constrained($p.'companies')->cascadeOnDelete();
            $table->foreignId('account_id')->nullable()->constrained($p.'accounts')->nullOnDelete();
            $table->foreignId('partner_id')->nullable()->constrained($p.'partners')->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained($p.'products')->nullOnDelete();
            $table->foreignId('tax_id')->nullable()->constrained($p.'taxes')->nullOnDelete();
            $table->string('display_type', 16)->nullable();
            $table->string('name')->nullable();
            $table->decimal('quantity', 20, 6)->default(1);
            $table->decimal('price_unit', 20, 6)->default(0);
            $table->decimal('discount', 8, 4)->default(0);
            $table->decimal('price_subtotal', 20, 6)->default(0);
            $table->decimal('price_total', 20, 6)->default(0);
            $table->decimal('debit', 20, 6)->default(0);
            $table->decimal('credit', 20, 6)->default(0);
            $table->decimal('balance', 20, 6)->default(0);
            $table->unsignedInteger('sequence')->default(10);
            $table->timestamps();
            $table->index(['move_id', 'display_type']);
        });

        Schema::create($p.'move_line_taxes', function (Blueprint $table) use ($p): void {
            $table->id();
            $table->foreignId('move_line_id')->constrained($p.'move_lines')->cascadeOnDelete();
            $table->foreignId('tax_id')->constrained($p.'taxes')->cascadeOnDelete();
            $table->unique(['move_line_id', 'tax_id']);
        });

        Schema::create($p.'payments', function (Blueprint $table) use ($p): void {
            $table->id();
            $table->foreignId('company_id')->constrained($p.'companies')->cascadeOnDelete();
            $table->foreignId('partner_id')->constrained($p.'partners')->restrictOnDelete();
            $table->foreignId('journal_id')->constrained($p.'journals')->restrictOnDelete();
            $table->foreignId('move_id')->nullable()->constrained($p.'moves')->nullOnDelete();
            $table->date('date');
            $table->decimal('amount', 20, 6);
            $table->string('currency', 3);
            $table->string('payment_type', 16)->default('inbound'); // inbound|outbound
            $table->string('state', 16)->default('draft');
            $table->string('memo')->nullable();
            $table->timestamps();
        });

        Schema::create($p.'payment_move', function (Blueprint $table) use ($p): void {
            $table->id();
            $table->foreignId('payment_id')->constrained($p.'payments')->cascadeOnDelete();
            $table->foreignId('move_id')->constrained($p.'moves')->cascadeOnDelete();
            $table->decimal('amount', 20, 6);
            $table->unique(['payment_id', 'move_id']);
        });
    }

    public function down(): void
    {
        $p = config('vanadi-account.table_prefix', 'vanadi_');

        Schema::dropIfExists($p.'payment_move');
        Schema::dropIfExists($p.'payments');
        Schema::dropIfExists($p.'move_line_taxes');
        Schema::dropIfExists($p.'move_lines');
        Schema::dropIfExists($p.'moves');
        Schema::dropIfExists($p.'products');
        Schema::dropIfExists($p.'partners');
        Schema::dropIfExists($p.'taxes');
        Schema::dropIfExists($p.'tax_groups');
        Schema::dropIfExists($p.'journals');
        Schema::dropIfExists($p.'accounts');
        Schema::dropIfExists($p.'account_groups');
        Schema::dropIfExists($p.'companies');
    }
};

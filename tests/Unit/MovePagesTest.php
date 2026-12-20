<?php

declare(strict_types=1);

use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Filament\Resources\Moves\CreditNoteResource;
use Vanadi\Account\Filament\Resources\Moves\CustomerInvoiceResource;
use Vanadi\Account\Filament\Resources\Moves\MovePages;
use Vanadi\Account\Filament\Resources\Moves\MoveResource;
use Vanadi\Account\Filament\Resources\Moves\Pages\CreateMove;
use Vanadi\Account\Filament\Resources\Moves\Pages\EditMove;
use Vanadi\Account\Filament\Resources\Moves\VendorBillResource;
use Vanadi\Account\Filament\Resources\Moves\VendorRefundResource;

it('loads the move resource without optional chatter or alternative-shell plugins', function (): void {
    expect(class_exists(MoveResource::class))->toBeTrue()
        ->and(MovePages::usesChatter())->toBeFalse()
        ->and(MovePages::usesAlternativeShell())->toBeFalse()
        ->and(MovePages::resource())->toBe(MoveResource::class)
        ->and(MovePages::editPage())->toBe(EditMove::class)
        ->and(MovePages::createPage())->toBe(CreateMove::class)
        ->and(array_keys(MoveResource::getPages()))->toBe(['index', 'create', 'edit', 'print']);
});

it('gives invoices, credit notes, bills, and refunds their own resource slugs', function (): void {
    expect(MovePages::resourceFor(MoveType::OutInvoice))->toBe(CustomerInvoiceResource::class)
        ->and(MovePages::resourceFor(MoveType::OutRefund))->toBe(CreditNoteResource::class)
        ->and(MovePages::resourceFor(MoveType::InInvoice))->toBe(VendorBillResource::class)
        ->and(MovePages::resourceFor(MoveType::InRefund))->toBe(VendorRefundResource::class)
        ->and(CustomerInvoiceResource::documentType())->toBe(MoveType::OutInvoice)
        ->and(CreditNoteResource::documentType())->toBe(MoveType::OutRefund)
        ->and(VendorBillResource::documentType())->toBe(MoveType::InInvoice)
        ->and(VendorRefundResource::documentType())->toBe(MoveType::InRefund)
        ->and(CustomerInvoiceResource::getDefaultSlug())->toBe('invoices')
        ->and(CreditNoteResource::getDefaultSlug())->toBe('credit-notes')
        ->and(VendorBillResource::getDefaultSlug())->toBe('bills')
        ->and(VendorRefundResource::getDefaultSlug())->toBe('refunds')
        ->and(array_keys(CustomerInvoiceResource::getPages()))->toBe(['index', 'create', 'edit', 'print'])
        ->and(array_keys(VendorBillResource::getPages()))->toBe(['index', 'create', 'edit', 'print'])
        ->and(MovePages::resources())->toBe([
            MoveResource::class,
            CustomerInvoiceResource::class,
            CreditNoteResource::class,
            VendorBillResource::class,
            VendorRefundResource::class,
        ]);
});

it('redirects nested move list urls to the document resources', function (): void {
    $this->get('/accounting/nairobi-demo-traders/moves/bills')
        ->assertRedirect('/accounting/nairobi-demo-traders/bills');

    $this->get('/accounting/nairobi-demo-traders/moves/invoices')
        ->assertRedirect('/accounting/nairobi-demo-traders/invoices');
});

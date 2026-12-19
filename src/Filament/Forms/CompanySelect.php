<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Forms;

use Coolsam\ExtendedSelect\Forms\Components\AdvancedSelect;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TableSelect;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Vanadi\Account\Enums\AccountType;
use Vanadi\Account\Enums\JournalType;
use Vanadi\Account\Enums\MoveType;
use Vanadi\Account\Enums\TaxAmountType;
use Vanadi\Account\Filament\Tables\CompanyRecordsTable;
use Vanadi\Account\Models\Company;
use Vanadi\Account\Models\Partner;
use Vanadi\Account\Support\CurrentCompany;
use Vanadi\Account\Support\SchemaColumns;

/**
 * Relationship select scoped to the record's company, with Odoo create actions.
 */
class CompanySelect extends AdvancedSelect
{
    /**
     * @var list<string>
     */
    protected array $companySearchColumns = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->tableConfiguration(CompanyRecordsTable::class);
        $this->tableSelect(fn (TableSelect $select): TableSelect => $select->relationshipName(null));
    }

    public function companyRelationship(string $relationship, string $title = 'name'): static
    {
        return $this
            ->relationship($relationship, $title, function (Builder $query, CompanySelect $component): Builder {
                $companyId = $component->ownerCompanyId();

                if ($companyId !== null) {
                    $query->where($query->qualifyColumn('company_id'), $companyId);
                }

                return $query;
            })
            ->tableArguments(function (CompanySelect $component): array {
                return [
                    'model' => $component->newRelatedModel()::class,
                    'companyId' => $component->ownerCompanyId(),
                    'columns' => $component->companySearchColumns === []
                        ? [$component->getRelationshipTitleAttribute()]
                        : $component->companySearchColumns,
                ];
            })
            ->quickCreate(false)
            ->createOptionUsing(function (CompanySelect $component, array $data, Schema $schema): int|string {
                $record = $component->newRelatedModel()->newInstance();
                $record->fill([
                    ...$data,
                    'company_id' => $component->ownerCompanyId(),
                ]);
                $record->save();

                $schema->model($record)->saveRelationships();

                return $record->getKey();
            });
    }

    /**
     * @param  list<string>  $columns
     */
    public function searchColumns(array $columns): static
    {
        $this->companySearchColumns = $columns;

        return $this;
    }

    public static function partner(string $name = 'partner_id'): static
    {
        return static::make($name)
            ->companyRelationship('partner')
            ->searchColumns(['name', 'email', 'vat'])
            ->createOptionForm(fn (): array => static::partnerForm())
            ->editOptionForm(fn (): array => static::partnerForm())
            ->quickCreate()
            ->quickCreateUsing(function (CompanySelect $component, string $name): Partner {
                $supplier = static::selectingVendor($component);

                return Partner::query()->create([
                    'company_id' => $component->ownerCompanyId(),
                    'name' => $name,
                    'is_customer' => ! $supplier,
                    'is_supplier' => $supplier,
                ]);
            });
    }

    public static function account(string $name, string $relationship): static
    {
        return static::make($name)
            ->companyRelationship($relationship)
            ->searchColumns(['code', 'name'])
            ->createOptionForm(fn (): array => static::accountForm())
            ->editOptionForm(fn (): array => static::accountForm());
    }

    public static function journal(string $name = 'journal_id'): static
    {
        return static::make($name)
            ->companyRelationship('journal')
            ->searchColumns(['code', 'name', 'type'])
            ->createOptionForm(fn (): array => static::journalForm())
            ->editOptionForm(fn (): array => static::journalForm());
    }

    public static function tax(string $name, string $relationship): static
    {
        return static::make($name)
            ->companyRelationship($relationship)
            ->searchColumns(['name', 'amount', 'type_tax_use'])
            ->createOptionForm(fn (): array => static::taxForm())
            ->editOptionForm(fn (): array => static::taxForm());
    }

    public function ownerCompanyId(): ?int
    {
        $record = $this->getRecord();

        if ($record instanceof Company) {
            $key = $record->getKey();

            return filled($key) ? (int) $key : null;
        }

        if ($record instanceof Model && filled($record->getAttribute('company_id'))) {
            return (int) $record->getAttribute('company_id');
        }

        return CurrentCompany::id();
    }

    /**
     * @return list<TextInput|Toggle>
     */
    protected static function partnerForm(): array
    {
        $fields = [
            TextInput::make('name')->required()->maxLength(255),
            TextInput::make('email')->email()->maxLength(255),
            TextInput::make('vat')->label('VAT')->maxLength(64),
            Toggle::make('is_customer')->default(true),
            Toggle::make('is_supplier')->default(false),
        ];

        if (SchemaColumns::has(Partner::class, 'kra_pin')) {
            $fields[] = TextInput::make('kra_pin')->label('KRA PIN')->maxLength(20);
        }

        return $fields;
    }

    /**
     * @return list<TextInput|Select|Toggle>
     */
    protected static function accountForm(): array
    {
        return [
            TextInput::make('code')->required()->maxLength(32),
            TextInput::make('name')->required()->maxLength(255),
            Select::make('account_type')
                ->options(self::enumOptions(AccountType::cases()))
                ->required(),
            Toggle::make('reconcile')->default(false),
        ];
    }

    /**
     * @return list<TextInput|Select>
     */
    protected static function journalForm(): array
    {
        return [
            TextInput::make('code')->required()->maxLength(16),
            TextInput::make('name')->required()->maxLength(255),
            Select::make('type')
                ->options(self::enumOptions(JournalType::cases()))
                ->required(),
        ];
    }

    /**
     * @return list<TextInput|Select>
     */
    protected static function taxForm(): array
    {
        return [
            TextInput::make('name')->required()->maxLength(255),
            Select::make('amount_type')
                ->options(self::enumOptions(TaxAmountType::cases()))
                ->required()
                ->default(TaxAmountType::Percent->value),
            TextInput::make('amount')->numeric()->required()->default(0),
            Select::make('type_tax_use')
                ->options([
                    'sale' => 'Sale',
                    'purchase' => 'Purchase',
                    'none' => 'None',
                ])
                ->required()
                ->default('sale'),
        ];
    }

    /**
     * @param  list<AccountType|JournalType|TaxAmountType>  $cases
     * @return array<string, string>
     */
    protected static function enumOptions(array $cases): array
    {
        $options = [];

        foreach ($cases as $case) {
            $options[$case->value] = (string) str($case->name)->headline();
        }

        return $options;
    }

    protected static function selectingVendor(CompanySelect $component): bool
    {
        $type = data_get($component->getLivewire(), 'data.move_type');

        return in_array(MoveType::tryFrom(is_string($type) ? $type : ''), [MoveType::InInvoice, MoveType::InRefund], true);
    }
}

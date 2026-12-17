<?php

declare(strict_types=1);

namespace Vanadi\Account\Filament\Resources\Companies\Pages;

use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Vanadi\Account\Filament\Resources\Companies\CompanyResource;
use Vanadi\Account\Models\Company;

class CreateCompany extends CreateRecord
{
    protected static string $resource = CompanyResource::class;

    protected function afterCreate(): void
    {
        $record = $this->getRecord();
        $user = auth()->user();

        if ($record instanceof Company && $user !== null && method_exists($user, 'companies')) {
            $user->companies()->syncWithoutDetaching([$record->getKey()]);
        }
    }

    protected function handleRecordCreation(array $data): Model
    {
        /** @var Company $company */
        $company = parent::handleRecordCreation($data);

        return $company;
    }
}

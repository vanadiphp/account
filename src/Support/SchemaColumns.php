<?php

declare(strict_types=1);

namespace Vanadi\Account\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

final class SchemaColumns
{
    public static function has(Model|string $model, string $column): bool
    {
        $table = $model instanceof Model ? $model->getTable() : (new $model)->getTable();

        return Schema::hasColumn($table, $column);
    }
}

<?php

declare(strict_types=1);

namespace Vanadi\Account\Models\Concerns;

trait HasVanadiTable
{
    abstract protected static function vanadiTableBase(): string;

    public function getTable(): string
    {
        return config('vanadi-account.table_prefix', 'vanadi_').static::vanadiTableBase();
    }
}

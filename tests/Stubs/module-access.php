<?php

declare(strict_types=1);

namespace Vanadi\Filament\Support;

use Illuminate\Database\Eloquent\Model;

if (! class_exists(ModuleAccess::class, false)) {
    class ModuleAccess
    {
        public static bool $installed = true;

        public static function isInstalled(?Model $company, string $moduleId): bool
        {
            return $moduleId !== 'etims' || self::$installed;
        }
    }
}

if (! class_exists(NavigationGate::class, false)) {
    class NavigationGate
    {
        public static bool $allow = true;

        public static function allows(string $moduleId): bool
        {
            return $moduleId !== 'etims' || self::$allow;
        }
    }
}

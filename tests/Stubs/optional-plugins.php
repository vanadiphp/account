<?php

declare(strict_types=1);

namespace Coolsam\Chatter {
    use Filament\Contracts\Plugin;
    use Filament\Panel;

    if (! class_exists(ChatterPlugin::class, false)) {
        class ChatterPlugin implements Plugin
        {
            public static function make(): static
            {
                return new self;
            }

            public function getId(): string
            {
                return 'chatter';
            }

            public function register(Panel $panel): void {}

            public function boot(Panel $panel): void {}
        }
    }
}

namespace Coolsam\AlternativeShell {
    use Filament\Contracts\Plugin;
    use Filament\Panel;

    if (! class_exists(AlternativeShellPlugin::class, false)) {
        class AlternativeShellPlugin implements Plugin
        {
            public static function make(): static
            {
                return new self;
            }

            public function getId(): string
            {
                return 'alternative-shell';
            }

            public function register(Panel $panel): void {}

            public function boot(Panel $panel): void {}
        }
    }
}

namespace Coolsam\FlexibleModal {
    use Filament\Contracts\Plugin;
    use Filament\Panel;

    if (! class_exists(FlexibleModalPlugin::class, false)) {
        class FlexibleModalPlugin implements Plugin
        {
            public static function make(): static
            {
                return new self;
            }

            public function getId(): string
            {
                return 'flexible-modal';
            }

            public function register(Panel $panel): void {}

            public function boot(Panel $panel): void {}
        }
    }
}

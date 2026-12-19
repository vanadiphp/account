<?php

declare(strict_types=1);

namespace Coolsam\Chatter\Services;

if (! class_exists(ChatterService::class, false)) {
    class ChatterService
    {
        /** @var list<array{0: string, 1: int|string|null}> */
        public array $events = [];

        public function handleCreated(object $move): void
        {
            $this->events[] = ['created', $move->id ?? null];
        }

        public function handleUpdated(object $move): void
        {
            $this->events[] = ['updated', $move->id ?? null];
        }
    }
}

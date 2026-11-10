<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\Config\Storage;

interface ConfigStoreInterface
{
    /** @return array<string|int, mixed> */
    public function read(): array;

    /** @param array<string|int, mixed> $values */
    public function write(array $values): void;
}

<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\Config\Storage;

final class MemoryConfigStore implements ConfigStoreInterface
{
    public function __construct(private array $values = [])
    {
    }

    public function read(): array
    {
        return $this->values;
    }

    public function write(array $values): void
    {
        $this->values = $values;
    }
}

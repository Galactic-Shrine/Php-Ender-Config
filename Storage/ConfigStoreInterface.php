<?php declare(strict_types=1);
/*
 * This file is part of Ender\Config.
 *
 * Copyright (c) Galactic-Shrine <support@galactic-shrine.com> and Contributors
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 *
 */
namespace GalacticShrine\Ender\Config\Storage;

interface ConfigStoreInterface {
    
    /** @return array<string|int, mixed> */
    public function read(): array;

    /** @param array<string|int, mixed> $values */
    public function write(array $values): void;
}

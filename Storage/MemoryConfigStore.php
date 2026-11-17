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

final class MemoryConfigStore implements ConfigStoreInterface {

    public function __construct(private array $values = []){

    }

    public function read(): array {

        return $this->values;
    }

    public function write(array $values): void {
        
        $this->values = $values;
    }
}

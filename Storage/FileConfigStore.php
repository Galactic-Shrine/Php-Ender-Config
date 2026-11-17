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

use GalacticShrine\Ender\Config\Exception\ConfigException;

final class FileConfigStore implements ConfigStoreInterface {

    public function __construct(private readonly string $path) {

        if ($path === '') {

            throw new ConfigException('Configuration file path cannot be empty.');
        }
    }

    public function read(): array {

        if (!file_exists($this->path)) {

            return [];
        }

        if (!is_file($this->path) || !is_readable($this->path)) {

            throw new ConfigException(sprintf('Configuration file not readable: %s', $this->path));
        }

        $content = @file_get_contents($this->path);

        if ($content === false) {

            throw new ConfigException(sprintf('Unable to read configuration: %s', $this->path));
        }

        return ConfigFileCodec::decode($this->path, $content);
    }

    public function write(array $values): void {

        $directory = dirname($this->path);

        if (!is_dir($directory) || !is_writable($directory)) {

            throw new ConfigException(sprintf('Configuration directory not writable: %s', $directory));
        }

        $content = ConfigFileCodec::encode($this->path, $values);
        $temporary = tempnam($directory, '.ender-config-');

        if ($temporary === false) {

            throw new ConfigException('Unable to allocate temporary configuration file.');
        }

        try {

            if (file_put_contents($temporary, $content, LOCK_EX) !== strlen($content)) {

                throw new ConfigException('Unable to write temporary configuration file.');
            }

            if (is_file($this->path)) {

                @chmod($temporary, fileperms($this->path) & 0777);
            }

            if (!@rename($temporary, $this->path)) {

                throw new ConfigException(sprintf('Unable to replace configuration file: %s', $this->path));
            }
        } finally {

            if (file_exists($temporary)) {

                @unlink($temporary);
            }
        }
    }
}

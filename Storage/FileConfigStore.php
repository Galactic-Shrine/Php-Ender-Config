<?php declare(strict_types=1);
/*
 * This file is part of Ender\Config.
 *
 * Copyright (c) Galactic-Shrine <support@galactic-shrine.com> and Contributors
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
namespace GalacticShrine\Ender\Config\Storage;

use GalacticShrine\Ender\Config\Exception\ConfigException;

final class FileConfigStore implements ConfigStoreInterface {

    public function __construct(private readonly string $path) {

        if ($path === '') {

            throw ConfigException::ForPublicMessage('ender.config.file_path_missing', 'A configuration file path is required.', 'Configuration file path cannot be empty.');
        }
    }

    public function read(): array {

        if (!file_exists($this->path)) {

            return [];
        }

        if (!is_file($this->path) || !is_readable($this->path)) {

            throw ConfigException::ForPublicMessage('ender.config.file_unreadable', 'The configuration file cannot be read.', sprintf('Configuration file not readable: %s', $this->path));
        }

        $content = @file_get_contents($this->path);

        if ($content === false) {

            throw ConfigException::ForPublicMessage('ender.config.read_failed', 'The configuration could not be read.', sprintf('Unable to read configuration: %s', $this->path));
        }

        return ConfigFileCodec::decode($this->path, $content);
    }

    public function write(array $values): void {

        $directory = dirname($this->path);

        if (!is_dir($directory) || !is_writable($directory)) {

            throw ConfigException::ForPublicMessage('ender.config.directory_unwritable', 'The configuration directory is not writable.', sprintf('Configuration directory not writable: %s', $directory));
        }

        $content = ConfigFileCodec::encode($this->path, $values);
        $temporary = tempnam($directory, '.ender-config-');

        if ($temporary === false) {

            throw ConfigException::ForPublicMessage('ender.config.temporary_create_failed', 'The temporary configuration file could not be created.', 'Unable to allocate temporary configuration file.');
        }

        try {

            if (file_put_contents($temporary, $content, LOCK_EX) !== strlen($content)) {

                throw ConfigException::ForPublicMessage('ender.config.temporary_write_failed', 'The temporary configuration file could not be written.', 'Unable to write temporary configuration file.');
            }

            if (is_file($this->path)) {

                @chmod($temporary, fileperms($this->path) & 0777);
            }

            if (!@rename($temporary, $this->path)) {

                throw ConfigException::ForPublicMessage('ender.config.replace_failed', 'The configuration file could not be replaced.', sprintf('Unable to replace configuration file: %s', $this->path));
            }
        } finally {

            if (file_exists($temporary)) {

                @unlink($temporary);
            }
        }
    }
}

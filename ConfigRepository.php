<?php declare(strict_types=1);
/*
 * This file is part of Ender\Config.
 *
 * Copyright (c) Galactic-Shrine <support@galactic-shrine.com> and Contributors
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
namespace GalacticShrine\Ender\Config;

use GalacticShrine\Ender\Config\Exception\ConfigException;
use GalacticShrine\Ender\Config\Storage\ConfigStoreInterface;

/** 
 * Handles nested configuration with a pluggable persistence backend.
 * 
 * Gère les configurations imbriquées grâce à un moteur de persistance modulable.
 */
final class ConfigRepository {

    private array $values = [];

    public function __construct(array $values = []) {

        $this->replace($values);
    }

    public function get(string $path, mixed $default = null): mixed {

        $node = $this->values;

        foreach ($this->splitPath($path) as $segment) {

            if (!is_array($node) || !array_key_exists($segment, $node)) {

                return $default;
            }

            $node = $node[$segment];
        }

        return $node;
    }

    public function has(string $path): bool {

        $node = $this->values;

        foreach ($this->splitPath($path) as $segment) {

            if (!is_array($node) || !array_key_exists($segment, $node)) {

                return false;
            }

            $node = $node[$segment];
        }

        return true;
    }

    public function set(string $path, mixed $value): void {

        self::assertSafeValue($value);
        $segments = $this->splitPath($path);
        $node = &$this->values;

        foreach ($segments as $segment) {

            if (!isset($node[$segment]) || !is_array($node[$segment])) {

                $node[$segment] = [];
            }

            $node = &$node[$segment];
        }

        $node = $value;

        unset($node);
    }

    public function remove(string $path): void {

        $segments = $this->splitPath($path);
        $node = &$this->values;

        foreach (array_slice($segments, 0, -1) as $segment) {

            if (!isset($node[$segment]) || !is_array($node[$segment])) {

                return;
            }

            $node = &$node[$segment];
        }

        unset($node[end($segments)]);
    }

    /** @return array<string|int, mixed> */
    public function all(): array {

        return $this->values;
    }

    public function replace(array $values): void {

        self::assertSafeValue($values);
        $this->values = $values;
    }

    public function merge(array $values): void {

        self::assertSafeValue($values);
        $this->values = self::mergeRecursive($this->values, $values);
    }

    public function load(ConfigStoreInterface $store): void {

        $this->replace($store->read());
    }

    public function save(ConfigStoreInterface $store): void {

        $store->write($this->values);
    }

    /** @return list<string> */
    private function splitPath(string $path): array {

        if ($path === '' || preg_match('/\A[A-Za-z0-9_-]+(?:\.[A-Za-z0-9_-]+)*\z/D', $path) !== 1) {

            throw ConfigException::ForPublicMessage('ender.config.path_invalid', 'The configuration path is invalid.', sprintf('Invalid dotted configuration path: %s', $path));
        }

        return explode('.', $path);
    }

    private static function assertSafeValue(mixed $value): void {

        if (is_array($value)) {

            foreach ($value as $nested) {

                self::assertSafeValue($nested);
            }
        } elseif ($value !== null && !is_scalar($value)) {

            throw ConfigException::ForPublicMessage('ender.config.values_invalid', 'The configuration contains an unsupported value type.', 'Configuration must contain only arrays, scalars and null.');
        }
    }

    private static function mergeRecursive(array $original, array $additional): array {

        foreach ($additional as $key => $value) {

            if (isset($original[$key]) && is_array($original[$key]) && is_array($value)
                && !array_is_list($original[$key]) && !array_is_list($value)) {

                $original[$key] = self::mergeRecursive($original[$key], $value);
            } else {

                $original[$key] = $value;
            }
        }

        return $original;
    }
}

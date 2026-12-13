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

use DOMDocument;
use DOMElement;
use GalacticShrine\Ender\Config\Exception\ConfigException;
use JsonException;

/** 
 * Internal serialization for data-only configurations.
 * 
 * Sérialisation interne pour les configurations de données uniquement.
 */
final class ConfigFileCodec {

    public static function decode(string $path, string $content): array {

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        try {

            $values = match ($extension) {

                'json' => json_decode($content, true, 512, JSON_THROW_ON_ERROR),
                'php' => self::readPhp($path),
                'yaml', 'yml' => self::readYaml($content),
                'xml' => self::readXml($content, $path),
                default => throw ConfigException::ForPublicMessage('ender.config.format_unsupported', 'This configuration format is unsupported.', sprintf('Unsupported configuration format: %s', $extension)),
            };
        } catch (JsonException $exception) {

            throw ConfigException::ForPublicMessage('ender.config.json_invalid', 'The JSON configuration is invalid.', sprintf('Invalid JSON configuration: %s', $path), 0, $exception);
        }

        if (!is_array($values)) {

            throw ConfigException::ForPublicMessage('ender.config.root_invalid', 'The configuration must contain a mapping at its root.', 'Configuration root must be an associative array.');
        }

        return $values;
    }

    public static function encode(string $path, array $values): string {

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        try {

            return match ($extension) {

                'json' => json_encode($values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n",
                'php' => "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export($values, true) . ";\n",
                'yaml', 'yml' => self::writeYaml($values),
                'xml' => self::writeXml($values),
                default => throw ConfigException::ForPublicMessage('ender.config.format_unsupported', 'This configuration format is unsupported.', sprintf('Unsupported configuration format: %s', $extension)),
            };
        } catch (JsonException $exception) {

            throw ConfigException::ForPublicMessage('ender.config.json_encode_failed', 'The configuration could not be encoded as JSON.', 'Unable to serialize configuration as JSON.', 0, $exception);
        }
    }

    private static function readPhp(string $path): mixed {

        // PHP configuration is executable: only load files controlled by the operator.
        // La configuration PHP est exécutable : ne chargez que les fichiers contrôlés par l'opérateur.
        return (static fn (): mixed => require $path)();
    }

    private static function readYaml(string $content): mixed {

        if (!function_exists('yaml_parse')) {

            throw ConfigException::ForPublicMessage('ender.config.yaml_extension_missing', 'YAML configuration requires the PHP YAML extension.', 'YAML requires the optional ext-yaml PHP extension.');
        }

        $data = yaml_parse($content);

        if ($data === false) {

            throw ConfigException::ForPublicMessage('ender.config.yaml_invalid', 'The YAML configuration is invalid.', 'Invalid YAML configuration.');
        }

        return $data;
    }

    private static function writeYaml(array $values): string {

        if (!function_exists('yaml_emit')) {

            throw ConfigException::ForPublicMessage('ender.config.yaml_extension_missing', 'YAML configuration requires the PHP YAML extension.', 'YAML requires the optional ext-yaml PHP extension.');
        }

        $yaml = yaml_emit($values, YAML_UTF8_ENCODING);

        if (!is_string($yaml)) {

            throw ConfigException::ForPublicMessage('ender.config.yaml_encode_failed', 'The configuration could not be encoded as YAML.', 'Failed to serialize YAML configuration.');
        }

        return $yaml;
    }

    private static function readXml(string $content, string $path): array {

        $document = self::readDocument($content, $path);
        $root = $document->documentElement;

        if ($root === null || $root->tagName !== 'configuration') {

            throw ConfigException::ForPublicMessage('ender.config.xml_root_invalid', 'The XML configuration has an invalid root element.', sprintf('Expected <configuration> XML root in %s', $path));
        }

        return self::readEntries($root);
    }

    private static function readDocument(string $content, string $path): DOMDocument {

        if (!class_exists(DOMDocument::class)) {

            throw ConfigException::ForPublicMessage('ender.config.xml_extension_missing', 'XML configuration requires the PHP DOM extension.', 'XML configuration requires the optional ext-dom PHP extension.');
        }

        $previous = libxml_use_internal_errors(true);

        try {

            $document = new DOMDocument('1.0', 'UTF-8');

            if (!$document->loadXML($content, LIBXML_NONET | LIBXML_NOBLANKS) || $document->doctype !== null) {

                throw ConfigException::ForPublicMessage('ender.config.xml_invalid', 'The XML configuration is invalid or unsafe.', sprintf('Malformed or unsafe XML configuration: %s', $path));
            }

            return $document;
        } finally {

            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    private static function readEntries(DOMElement $parent): array {

        $values = [];
        foreach ($parent->childNodes as $child) {

            if (!$child instanceof DOMElement) {

                continue;
            }

            if ($child->tagName !== 'entry' || !$child->hasAttribute('key') || !$child->hasAttribute('type')) {

                throw ConfigException::ForPublicMessage('ender.config.xml_attributes_missing', 'An XML configuration entry is missing required attributes.', 'XML configuration entries require key and type attributes.');
            }

            $key = $child->getAttribute('key');

            if (array_key_exists($key, $values)) {

                throw ConfigException::ForPublicMessage('ender.config.xml_duplicate', 'The XML configuration contains a duplicate key.', sprintf('Duplicate XML configuration key: %s', $key));
            }

            $type = $child->getAttribute('type');
            $string = $child->textContent;
            $values[$key] = match ($type) {

                'array' => self::readEntries($child),
                'string' => $string,
                'integer' => filter_var($string, FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE) ?? throw ConfigException::ForPublicMessage('ender.config.xml_integer_invalid', 'An XML configuration integer is invalid.', 'Invalid XML integer value.'),
                'float' => is_numeric($string) ? (float) $string : throw ConfigException::ForPublicMessage('ender.config.xml_float_invalid', 'An XML configuration decimal is invalid.', 'Invalid XML float value.'),
                'boolean' => match ($string) {
                    'true' => true, 'false' => false,
                    default => throw ConfigException::ForPublicMessage('ender.config.xml_boolean_invalid', 'An XML configuration boolean is invalid.', 'Invalid XML boolean value.'),
                },
                'null' => null,
                default => throw ConfigException::ForPublicMessage('ender.config.xml_type_unsupported', 'An XML configuration type is unsupported.', sprintf('Unsupported XML configuration value type: %s', $type)),
            };
        }

        return $values;
    }

    private static function writeXml(array $values): string {

        if (!class_exists(DOMDocument::class)) {

            throw ConfigException::ForPublicMessage('ender.config.xml_extension_missing', 'XML configuration requires the PHP DOM extension.', 'XML configuration requires the optional ext-dom PHP extension.');
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $document->formatOutput = true;
        $root = $document->createElement('configuration');
        $document->appendChild($root);
        self::appendEntries($document, $root, $values);

        return $document->saveXML() ?: throw ConfigException::ForPublicMessage('ender.config.xml_encode_failed', 'The configuration could not be encoded as XML.', 'Unable to serialize XML configuration.');
    }

    private static function appendEntries(DOMDocument $document, DOMElement $parent, array $values): void {

        foreach ($values as $key => $value) {

            $element = $document->createElement('entry');
            $element->setAttribute('key', (string) $key);
            $type = match (true) {

                is_array($value) => 'array',
                is_string($value) => 'string',
                is_int($value) => 'integer',
                is_float($value) => 'float',
                is_bool($value) => 'boolean',
                $value === null => 'null',
                default => throw ConfigException::ForPublicMessage('ender.config.value_unsupported', 'A configuration value is unsupported.', 'Unsupported configuration value.'),
            };

            $element->setAttribute('type', $type);

            if (is_array($value)) {

                self::appendEntries($document, $element, $value);
            } elseif ($value !== null) {

                $element->appendChild($document->createTextNode(is_bool($value) ? ($value ? 'true' : 'false') : (string) $value));
            }
            
            $parent->appendChild($element);
        }
    }
}

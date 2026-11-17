# Ender Config

Composer name: `ender/config`. Namespace: `GalacticShrine\Ender\Config\`.
Requires PHP 8.4+. No Symfony or Twig dependency.

Provides a typed-in-practice `ConfigRepository` with nested dot-path access,
`get`, `has`, `set`, `remove`, `merge`, `load` and `save`, backed by a
`ConfigStoreInterface`.

- `MemoryConfigStore`: tests, bootstrapping and ephemeral settings.
- `FileConfigStore`: JSON, PHP; XML when `ext-dom` is installed; YAML when
  `ext-yaml` is installed. Writes use a temporary file plus rename.
- `ConfigRepository::merge()` recursively merges associative maps, but
  **replaces lists** instead of merging list indices.

```php
$repository = new \GalacticShrine\Ender\Config\ConfigRepository();
$store = new \GalacticShrine\Ender\Config\Storage\FileConfigStore(__DIR__ . '/config.json');
$repository->load($store);
$repository->set('app.debug', true);
$repository->save($store);
```

The XML schema is a `<configuration>` element containing nested `<entry
key="..." type="array|string|integer|float|boolean|null">` elements.
YAML has no implicit fallback to Symfony YAML. You must install `ext-yaml` or
implement an external adapter using `ConfigStoreInterface`.

### Security

PHP config files run PHP code during loading and must be trusted. Do not accept
configuration file paths or plugin-provided PHP config from untrusted users.
File storage does not provide cross-process locking for database-like concurrent
writes; consider a transactional backend for that use case.

Doctrine DBAL and its document store are available in the independent ender/doctrine-dbal package. The ender/storage-config bridge connects versioned stores to this configuration contract; neither is a required dependency of this component.

### Alpha.11 optional versioned storage

The independent `ender/storage-config` bridge now adapts `ender/storage` (SQLite, JSON, MySQL, YAML) to this configuration contract, with stale-write rejection. Existing file/memory stores remain supported. This does not add an ORM or a required storage dependency to `ender/config`.

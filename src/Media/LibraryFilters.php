<?php

declare(strict_types=1);

namespace CloakWP\Core\Media;

use CloakWP\Core\Media\Admin\FilterControls;
use WP_Query;

/**
 * Registry + WordPress hooks for LibraryFilter instances.
 *
 * Boot with CloakWP\Core\Features\MediaLibraryFilters so the Clear control
 * and toolbar layout load even when no custom filters exist.
 */
final class LibraryFilters
{
  public const SCRIPT_HANDLE = 'cloakwp-media-library-filters';

  public const STYLE_HANDLE = 'cloakwp-media-library-filters';

  public const FILTER_CLASS = 'cloakwp-media-library-filter';

  public const TRACK_CLASS = 'cloakwp-media-library-filter-track';

  public const CLEAR_CLASS = 'cloakwp-media-library-filters-clear';

  /** @var array<string, LibraryFilter> */
  private static array $filters = [];

  public static function add(LibraryFilter $filter, bool $withAdmin = true): void
  {
    self::$filters[$filter->id()] = $filter;
    if ($withAdmin && class_exists(FilterControls::class)) {
      self::boot();
    }
  }

  /**
   * @return array<string, LibraryFilter>
   */
  public static function all(): array
  {
    return self::$filters;
  }

  public static function get(string $id): ?LibraryFilter
  {
    return self::$filters[$id] ?? null;
  }

  public static function byQueryVar(string $queryVar): ?LibraryFilter
  {
    foreach (self::$filters as $filter) {
      if ($filter->getQueryVar() === $queryVar || $filter->id() === $queryVar) {
        return $filter;
      }
    }

    return null;
  }

  /**
   * Apply a map of queryVar/id => value without reading $_REQUEST.
   *
   * Call twice (include, then `not:…` exclude values) to AND both clauses.
   *
   * @param array<string, mixed> $args
   * @param array<string, string> $values
   * @return array<string, mixed>
   */
  public static function applyValues(array $args, array $values): array
  {
    if ($values === []) {
      return $args;
    }

    foreach (self::$filters as $filter) {
      $value = $values[$filter->getQueryVar()] ?? $values[$filter->id()] ?? '';
      if ($value === '' || $value === null) {
        continue;
      }
      $args = $filter->applyToArgs($args, (string) $value);
    }

    return $args;
  }

  /**
   * @return list<array<string, mixed>>
   */
  public static function publicSchema(): array
  {
    $payload = [];
    foreach (self::$filters as $filter) {
      $payload[] = $filter->toPublicSchema();
    }

    return $payload;
  }

  /**
   * Reset static state (unit tests).
   */
  public static function reset(): void
  {
    self::$filters = [];
    if (class_exists(FilterControls::class, false)) {
      FilterControls::reset();
    }
  }

  // Preserve the public entry points used by existing editor plugins.
  public static function boot(): void
  {
    FilterControls::boot();
  }

  public static function renderListFilters(string $postType, string $which): void
  {
    FilterControls::renderListFilters($postType, $which);
  }

  public static function renderClearControl(): void
  {
    FilterControls::renderClearControl();
  }

  public static function listFiltersAreActive(): bool
  {
    return FilterControls::listFiltersAreActive();
  }

  public static function filterListQuery(WP_Query $query): void
  {
    FilterControls::filterListQuery($query);
  }

  public static function filterAjaxQuery(array $args): array
  {
    return FilterControls::filterAjaxQuery($args);
  }

  public static function registerAssets(): void
  {
    FilterControls::registerAssets();
  }

  public static function enqueueOnUploadScreen(string $hookSuffix): void
  {
    FilterControls::enqueueOnUploadScreen($hookSuffix);
  }

  public static function enqueueForAcf(): void
  {
    FilterControls::enqueueForAcf();
  }

  public static function enqueue(): void
  {
    FilterControls::enqueue();
  }
}

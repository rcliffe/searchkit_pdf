<?php
declare(strict_types = 1);

use CRM_SearchkitPdf_ExtensionUtil as E;

final class CRM_SearchkitPdf_BAO_SearchPdfLayout extends CRM_SearchkitPdf_DAO_SearchPdfLayout {

  public static function paperSizes(): array {
    return [
      'a4' => E::ts('A4'),
      'a3' => E::ts('A3'),
      'letter' => E::ts('US Letter'),
      'legal' => E::ts('US Legal'),
    ];
  }

  public static function orientations(): array {
    return [
      'portrait' => E::ts('Portrait'),
      'landscape' => E::ts('Landscape'),
    ];
  }

  public static function alignments(): array {
    return [
      '' => E::ts('Auto'),
      'left' => E::ts('Left'),
      'center' => E::ts('Centre'),
      'right' => E::ts('Right'),
    ];
  }

  /**
   * Printable columns of a display, as the download action will see them.
   *
   * @return array
   *   [displayColumnIndex => ['key' => ..., 'label' => ...]]
   */
  public static function getDisplayColumns(int $displayId): array {
    $display = \Civi\Api4\SearchDisplay::get(FALSE)
      ->addSelect('settings', 'type', 'saved_search_id.*')
      ->addWhere('id', '=', $displayId)
      ->execute()->first();
    if (!$display) {
      return [];
    }
    $columns = $display['settings']['columns'] ?? [];
    if (($display['settings']['columnMode'] ?? NULL) === 'auto') {
      $savedSearch = [];
      foreach ($display as $field => $value) {
        if (str_starts_with($field, 'saved_search_id.')) {
          $savedSearch[substr($field, 16)] = $value;
        }
      }
      $columns = \Civi\Api4\SearchDisplay::getDefault(FALSE)
        ->setSavedSearch($savedSearch)
        ->setType($display['type'])
        ->execute()->single()['settings']['columns'] ?? [];
    }
    $result = [];
    foreach ($columns as $index => $column) {
      // Buttons, menus etc. have no key and are never printed.
      if (empty($column['key'])) {
        continue;
      }
      $result[$index] = [
        'key' => $column['key'],
        'label' => ($column['label'] ?? '') !== '' ? $column['label'] : $column['key'],
      ];
    }
    return $result;
  }

  /**
   * Line saved column settings up with the display's current columns.
   *
   * Settings are matched by column key (in order, so a key used twice
   * matches twice), which survives columns being reordered in SearchKit.
   *
   * @param array $displayColumns
   *   [index => ['key', 'label']] from getDisplayColumns() or the run action.
   * @param array|null $saved
   *   Stored column_settings list.
   *
   * @return array
   *   [index => ['key', 'label', 'width' => ?float, 'align' => string, 'include' => bool]]
   */
  public static function matchColumns(array $displayColumns, ?array $saved): array {
    $pool = array_values($saved ?? []);
    $result = [];
    foreach ($displayColumns as $index => $column) {
      $setting = NULL;
      foreach ($pool as $i => $candidate) {
        if (($candidate['key'] ?? NULL) === $column['key']) {
          $setting = $candidate;
          unset($pool[$i]);
          break;
        }
      }
      $width = $setting['width'] ?? NULL;
      $result[$index] = [
        'key' => $column['key'],
        'label' => $column['label'],
        'width' => is_numeric($width) && $width > 0 ? (float) $width : NULL,
        'align' => in_array($setting['align'] ?? '', ['left', 'center', 'right'], TRUE) ? $setting['align'] : '',
        'include' => !isset($setting['include']) || !empty($setting['include']),
      ];
    }
    return $result;
  }

  /**
   * Final percentage widths for the included columns.
   *
   * Columns with a width keep it; the remainder of 100% is shared equally
   * between columns without one. If the set widths exceed 100% (or there is
   * nothing left for the others), everything is scaled to fit.
   *
   * @param array $columns
   *   Output of matchColumns(), already filtered to included columns.
   * @return array
   *   [index => percentage]
   */
  public static function resolveWidths(array $columns): array {
    if (!$columns) {
      return [];
    }
    $fixed = array_filter(array_column($columns, 'width', NULL), fn($w) => $w !== NULL);
    $fixedTotal = array_sum(array_map(fn($c) => (float) ($c['width'] ?? 0), $columns));
    $autoCount = count($columns) - count($fixed);
    // Minimum share for an auto column, in %.
    $minAuto = 4.0;

    $widths = [];
    $remaining = 100 - $fixedTotal;
    if ($autoCount && $remaining < $minAuto * $autoCount) {
      // Not enough room: give auto columns the minimum and squeeze the rest.
      $scale = (100 - $minAuto * $autoCount) / max($fixedTotal, 0.0001);
      foreach ($columns as $index => $column) {
        $widths[$index] = $column['width'] !== NULL ? $column['width'] * $scale : $minAuto;
      }
    }
    else {
      $autoWidth = $autoCount ? $remaining / $autoCount : 0;
      foreach ($columns as $index => $column) {
        $widths[$index] = $column['width'] ?? $autoWidth;
      }
      $total = array_sum($widths);
      if ($total > 0 && abs($total - 100) > 0.01) {
        foreach ($widths as &$width) {
          $width = $width * 100 / $total;
        }
      }
    }
    return array_map(fn($w) => round($w, 3), $widths);
  }

}

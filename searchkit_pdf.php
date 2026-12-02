<?php
declare(strict_types = 1);

// phpcs:disable PSR1.Files.SideEffects
require_once 'searchkit_pdf.civix.php';
// phpcs:enable

use CRM_SearchkitPdf_ExtensionUtil as E;

/**
 * Implements hook_civicrm_config().
 *
 * @link https://docs.civicrm.org/dev/en/latest/hooks/hook_civicrm_config/
 */
function searchkit_pdf_civicrm_config(\CRM_Core_Config $config): void {
  _searchkit_pdf_civix_civicrm_config($config);
}

/**
 * Implements hook_civicrm_install().
 *
 * @link https://docs.civicrm.org/dev/en/latest/hooks/hook_civicrm_install
 */
function searchkit_pdf_civicrm_install(): void {
  _searchkit_pdf_civix_civicrm_install();
}

/**
 * Implements hook_civicrm_enable().
 *
 * @link https://docs.civicrm.org/dev/en/latest/hooks/hook_civicrm_enable
 */
function searchkit_pdf_civicrm_enable(): void {
  _searchkit_pdf_civix_civicrm_enable();
}

/**
 * Implements hook_civicrm_searchKitTasks().
 *
 * Adds "Download PDF Report" to the actions menu of any display that has a
 * PDF layout.
 */
function searchkit_pdf_civicrm_searchKitTasks(array &$tasks, bool $checkPermissions, ?int $userID, ?array $search = NULL, ?array $display = NULL): void {
  $task = [
    'module' => 'searchkitPdf',
    'title' => E::ts('Download PDF Report'),
    'icon' => 'fa-file-pdf',
    'uiDialog' => ['templateUrl' => '~/searchkitPdf/searchkitPdfTask.html'],
    // Works on selected rows, or all rows if none are selected.
    'number' => '>= 0',
  ];

  // Called without a display when SearchKit collects Angular modules.
  if ($display === NULL) {
    $tasks['*']['searchkit_pdf'] = $task;
    return;
  }
  if (empty($display['id']) || empty($search['api_entity'])) {
    return;
  }
  $hasLayout = \Civi\Api4\SearchPdfLayout::get(FALSE)
    ->addWhere('search_display_id', '=', $display['id'])
    ->selectRowCount()
    ->execute()->countMatched();
  if (!$hasLayout) {
    return;
  }
  $entity = $search['api_entity'];
  // Contact searches list tasks under the specific contact type too.
  $tasks[$entity]['searchkit_pdf'] = $task;
}

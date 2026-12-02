<?php
declare(strict_types = 1);

use Civi\Api4\SearchPdfLayout;
use CRM_SearchkitPdf_BAO_SearchPdfLayout as Layout;
use CRM_SearchkitPdf_ExtensionUtil as E;

/**
 * Administer > Customize Data and Screens > SearchKit PDF Reports.
 */
class CRM_SearchkitPdf_Page_Admin extends CRM_Core_Page {

  public function run() {
    CRM_Utils_System::setTitle(E::ts('SearchKit PDF Reports'));

    $layouts = SearchPdfLayout::get(FALSE)
      ->addSelect('*', 'search_display_id.label', 'search_display_id.name', 'search_display_id.saved_search_id.label', 'search_display_id.saved_search_id.name', 'search_display_id.saved_search_id')
      ->addOrderBy('search_display_id.saved_search_id.label')
      ->execute();

    $paperSizes = Layout::paperSizes();
    $orientations = Layout::orientations();
    $rows = [];
    foreach ($layouts as $layout) {
      $id = $layout['id'];
      $included = array_filter($layout['column_settings'] ?? [], fn($c) => !isset($c['include']) || !empty($c['include']));
      $sized = array_filter($included, fn($c) => !empty($c['width']));
      $rows[] = [
        'title' => $layout['title'] ?: $layout['search_display_id.label'],
        'search' => $layout['search_display_id.saved_search_id.label'],
        'display' => $layout['search_display_id.label'],
        'page' => ($paperSizes[$layout['paper_size']] ?? $layout['paper_size']) . ', ' . ($orientations[$layout['orientation']] ?? $layout['orientation']),
        'columns' => E::ts('%1 columns, %2 with set widths', [1 => count($included), 2 => count($sized)]),
        'search_url' => CRM_Utils_System::url('civicrm/admin/search', NULL, FALSE, '/edit/' . $layout['search_display_id.saved_search_id']),
        'edit_url' => CRM_Utils_System::url('civicrm/admin/searchpdf/edit', ['reset' => 1, 'action' => 'update', 'id' => $id]),
        'delete_url' => CRM_Utils_System::url('civicrm/admin/searchpdf/edit', ['reset' => 1, 'action' => 'delete', 'id' => $id]),
        'download_url' => CRM_Utils_System::url('civicrm/searchpdf/download', ['id' => $id]),
        'download_path' => 'civicrm/searchpdf/download?id=' . $id,
      ];
    }
    $this->assign('rows', $rows);
    $this->assign('addUrl', CRM_Utils_System::url('civicrm/admin/searchpdf/edit', 'reset=1&action=add'));

    parent::run();
  }

}

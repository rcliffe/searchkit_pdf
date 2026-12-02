<?php
declare(strict_types = 1);

use Civi\Api4\SearchPdfLayout;
use CRM_SearchkitPdf_ExtensionUtil as E;

/**
 * civicrm/searchpdf/download?id=N – download a report for the whole display.
 *
 * Useful as a menu item or dashboard link. Search access and ACLs are
 * checked as for any SearchKit download.
 */
class CRM_SearchkitPdf_Page_Download extends CRM_Core_Page {

  public function run() {
    $id = (int) CRM_Utils_Request::retrieveValue('id', 'Positive', NULL, TRUE);
    $layout = SearchPdfLayout::get(FALSE)
      ->addSelect('search_display_id.name', 'search_display_id.saved_search_id.name')
      ->addWhere('id', '=', $id)
      ->execute()->first();
    if (!$layout) {
      CRM_Core_Error::statusBounce(E::ts('PDF report not found.'));
    }
    try {
      SearchPdfLayout::download()
        ->setSavedSearch($layout['search_display_id.saved_search_id.name'])
        ->setDisplay($layout['search_display_id.name'])
        ->execute();
    }
    catch (\Civi\API\Exception\UnauthorizedException $e) {
      CRM_Utils_System::permissionDenied();
    }
    catch (CRM_Core_Exception $e) {
      CRM_Core_Error::statusBounce($e->getMessage());
    }
  }

}

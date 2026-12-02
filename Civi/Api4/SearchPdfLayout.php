<?php
declare(strict_types = 1);

namespace Civi\Api4;

/**
 * PDF report layouts for SearchKit displays.
 *
 * @searchable secondary
 * @package Civi\Api4
 */
class SearchPdfLayout extends Generic\DAOEntity {

  /**
   * Download a search display's results as a PDF report.
   *
   * @param bool $checkPermissions
   * @return Action\SearchPdfLayout\Download
   */
  public static function download($checkPermissions = TRUE) {
    return (new Action\SearchPdfLayout\Download('SearchPdfLayout', __FUNCTION__))
      ->setCheckPermissions($checkPermissions);
  }

  public static function permissions(): array {
    return [
      'meta' => ['access CiviCRM'],
      'get' => ['access CiviCRM'],
      // Access to the search results is checked by the action itself, as
      // for SearchDisplay.download.
      'download' => ['access CiviCRM'],
      'default' => ['administer search_kit'],
    ];
  }

}

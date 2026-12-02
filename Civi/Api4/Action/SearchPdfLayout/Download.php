<?php
declare(strict_types = 1);

namespace Civi\Api4\Action\SearchPdfLayout;

use Civi\Api4\SearchPdfLayout;
use CRM_SearchkitPdf_BAO_SearchPdfLayout as Layout;
use CRM_SearchkitPdf_ExtensionUtil as E;

/**
 * Download the results of a SearchKit display as a PDF report, using the
 * display's PDF layout (page set-up and column widths).
 *
 * Takes the same parameters as SearchDisplay.download (savedSearch, display,
 * filters, sort, toggleColumns...). Search access, ACLs and filters are
 * handled exactly as for SearchKit's own downloads.
 *
 * @method $this setStream(bool $stream)
 * @method bool getStream()
 */
class Download extends \Civi\Api4\Action\SearchDisplay\Download {

  /**
   * TRUE: send the PDF to the browser and exit (default).
   * FALSE: return ['fileName', 'mimeType', 'content' (base64)] instead.
   *
   * @var bool
   */
  protected $stream = TRUE;

  /**
   * @param \Civi\Api4\Result\SearchDisplayRunResult $result
   * @throws \CRM_Core_Exception
   */
  protected function processResult(\Civi\Api4\Result\SearchDisplayRunResult $result) {
    $layout = $this->getLayout();

    // Values formatted for display (dates, money, option labels).
    $this->format = 'array';

    $entityName = $this->savedSearch['api_entity'];
    $apiParams =& $this->_apiParams;
    $settings =& $this->display['settings'];

    $this->filterPrintableColumns($settings);
    $this->preprocessLinks();
    // Force limit if the display has no pager (same as SearchKit downloads).
    if (!isset($settings['pager']) && !empty($settings['limit'])) {
      $apiParams['limit'] = $settings['limit'];
    }
    $apiParams['orderBy'] = $this->getOrderByFromSort();
    $this->augmentSelectClause($apiParams);
    $this->applyFilters();

    $apiResult = civicrm_api4($entityName, 'get', $apiParams);
    $formatted = $this->formatResult($apiResult);

    // Columns: printable, enabled, and included in the layout.
    $displayColumns = [];
    foreach ($settings['columns'] as $index => $column) {
      if (!empty($column['key']) && $this->isColumnEnabled($index)) {
        $displayColumns[$index] = [
          'key' => $column['key'],
          'label' => $column['label'] ?? '',
          'type' => $column['type'] ?? NULL,
        ];
      }
    }
    $columns = array_filter(
      Layout::matchColumns($displayColumns, $layout['column_settings'] ?? []),
      fn($c) => $c['include']
    );
    foreach ($columns as $index => &$column) {
      // Keep the display's own label (matchColumns falls back to key).
      $column['label'] = $displayColumns[$index]['label'];
      $column['type'] = $displayColumns[$index]['type'];
    }
    unset($column);
    $widths = Layout::resolveWidths($columns);

    $rows = [];
    foreach ($formatted as $data) {
      $row = [];
      foreach ($columns as $index => $column) {
        $row[$index] = $this->cellText($data['columns'][$index]['val'] ?? '', $column['type']);
      }
      $rows[] = $row;
    }

    $title = trim((string) ($layout['title'] ?? '')) ?: (string) $this->display['label'];
    $fileName = \CRM_Utils_File::makeFilenameWithUnicode($title ?: 'report') . '.pdf';
    $html = \CRM_SearchkitPdf_Renderer::html($layout, $title, $columns, $widths, $rows);
    $pdf = \CRM_SearchkitPdf_Renderer::pdf($html, $layout, $fileName);

    if (!$this->stream) {
      $result[] = [
        'fileName' => $fileName,
        'mimeType' => 'application/pdf',
        'rowCount' => count($rows),
        'content' => base64_encode($pdf),
      ];
      return;
    }

    if (!headers_sent()) {
      header('Content-Type: application/pdf');
      header('Content-Transfer-Encoding: binary');
      header('Content-Description: File Transfer');
      header('Content-Length: ' . strlen($pdf));
      header('Content-Disposition: ' . $this->getContentDisposition($fileName));
    }
    echo $pdf;
    \CRM_Utils_System::civiExit();
  }

  /**
   * The PDF layout for the current display, with defaults filled in.
   *
   * @throws \CRM_Core_Exception
   */
  private function getLayout(): array {
    $displayId = $this->display['id'] ?? NULL;
    $layout = $displayId ? SearchPdfLayout::get(FALSE)
      ->addWhere('search_display_id', '=', $displayId)
      ->execute()->first() : NULL;
    if (!$layout) {
      throw new \CRM_Core_Exception(E::ts('No PDF layout has been set up for this search display.'));
    }
    return $layout;
  }

  /**
   * Plain text for a cell.
   */
  private function cellText($value, ?string $type): string {
    if (is_array($value)) {
      $value = implode(', ', array_map(fn($v) => is_scalar($v) ? (string) $v : '', $value));
    }
    $value = (string) $value;
    if ($type === 'html' || str_contains($value, '<')) {
      $value = preg_replace('#<br\s*/?>#i', "\n", $value);
      $value = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
    return trim($value);
  }

}

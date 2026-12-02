<?php
declare(strict_types = 1);

use CRM_SearchkitPdf_ExtensionUtil as E;

/**
 * Builds report HTML and converts it to PDF with dompdf.
 */
class CRM_SearchkitPdf_Renderer {

  /**
   * @param array $layout
   *   SearchPdfLayout record (with defaults applied).
   * @param string $title
   * @param array $columns
   *   [index => ['label', 'align', ...]] included columns, in order.
   * @param array $widths
   *   [index => percentage]
   * @param array $rows
   *   Each row: [index => string value].
   */
  public static function html(array $layout, string $title, array $columns, array $widths, array $rows): string {
    $e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $font = max(5, min(24, (int) ($layout['font_size'] ?? 9)));
    $margin = max(0, min(50, (int) ($layout['margin'] ?? 12)));
    $footerSpace = 8;
    $bottom = $margin + $footerSpace;

    $css = <<<CSS
      @page { margin: {$margin}mm {$margin}mm {$bottom}mm {$margin}mm; }
      body { font-family: "DejaVu Sans", sans-serif; font-size: {$font}pt; color: #222; }
      h1 { font-size: 1.6em; margin: 0 0 1mm; }
      .meta { color: #555; margin: 0 0 3mm; }
      .header-text { margin: 0 0 3mm; }
      table.report { width: 100%; border-collapse: collapse; table-layout: fixed; }
      table.report th, table.report td {
        padding: 1.2mm 1.5mm; vertical-align: top; text-align: left;
        border-bottom: 0.2mm solid #ccc; word-wrap: break-word; overflow-wrap: break-word;
      }
      table.report thead th { background: #e8ecf0; border-bottom: 0.4mm solid #888; font-weight: bold; }
      table.report tbody tr.odd td { background: #f6f7f9; }
      .a-left { text-align: left !important; }
      .a-center { text-align: center !important; }
      .a-right { text-align: right !important; }
      .empty { color: #777; font-style: italic; margin-top: 4mm; }
      #footer { position: fixed; left: 0; right: 0; bottom: -{$footerSpace}mm; height: {$footerSpace}mm; font-size: 0.85em; color: #666; }
      CSS;

    $out = [];
    $out[] = '<!DOCTYPE html><html><head><meta charset="utf-8"><title>' . $e($title) . '</title><style>' . $css . '</style></head><body>';

    // Footer first so dompdf repeats it on every page. Page numbers are
    // stamped on afterwards (see pdf()) because dompdf can't do counter(pages).
    $footerLeft = $e($layout['footer_text'] ?? '');
    if ($footerLeft !== '') {
      $out[] = '<div id="footer"><span class="left">' . $footerLeft . '</span></div>';
    }

    if ($title !== '') {
      $out[] = '<h1>' . $e($title) . '</h1>';
    }
    $meta = [];
    if (!empty($layout['show_date'])) {
      $meta[] = $e(E::ts('Generated %1', [1 => CRM_Utils_Date::customFormat(date('Y-m-d H:i:s'))]));
    }
    if (!empty($layout['show_row_count'])) {
      $meta[] = $e(E::ts('%1 rows', [1 => count($rows), 'count' => count($rows), 'plural' => '%count rows']));
    }
    if ($meta) {
      $out[] = '<p class="meta">' . implode(' &middot; ', $meta) . '</p>';
    }
    if (!empty($layout['header_text'])) {
      $out[] = '<div class="header-text">' . nl2br($e($layout['header_text'])) . '</div>';
    }

    if (!$columns) {
      $out[] = '<p class="empty">' . $e(E::ts('No columns are included in this report.')) . '</p>';
    }
    else {
      $out[] = '<table class="report"><colgroup>';
      foreach ($columns as $index => $column) {
        $out[] = '<col style="width:' . $widths[$index] . '%">';
      }
      $out[] = '</colgroup><thead><tr>';
      foreach ($columns as $index => $column) {
        $out[] = '<th style="width:' . $widths[$index] . '%"' . self::alignClass($column) . '>' . $e($column['label']) . '</th>';
      }
      $out[] = '</tr></thead><tbody>';
      foreach (array_values($rows) as $r => $row) {
        $out[] = '<tr' . ($r % 2 && !empty($layout['stripe_rows']) ? ' class="odd"' : '') . '>';
        foreach ($columns as $index => $column) {
          $out[] = '<td' . self::alignClass($column) . '>' . nl2br($e($row[$index] ?? '')) . '</td>';
        }
        $out[] = '</tr>';
      }
      $out[] = '</tbody></table>';
      if (!$rows) {
        $out[] = '<p class="empty">' . $e(E::ts('No results.')) . '</p>';
      }
    }
    $out[] = '</body></html>';
    return implode("\n", $out);
  }

  /**
   * Render HTML to PDF bytes using CiviCRM's dompdf configuration.
   */
  public static function pdf(string $html, array $layout, string $fileName): string {
    $dompdf = new \Dompdf\Dompdf(self::dompdfOptions());
    $dompdf->setPaper($layout['paper_size'] ?? 'a4', $layout['orientation'] ?? 'landscape');
    $dompdf->loadHtml($html);
    $dompdf->render();

    if (!empty($layout['show_page_numbers'])) {
      $canvas = $dompdf->getCanvas();
      $metrics = $dompdf->getFontMetrics();
      $font = $metrics->getFont('DejaVu Sans');
      $size = max(5, min(24, (int) ($layout['font_size'] ?? 9))) * 0.85;
      $mmToPt = 72 / 25.4;
      $margin = max(0, min(50, (int) ($layout['margin'] ?? 12))) * $mmToPt;
      // {PAGE_NUM}/{PAGE_COUNT} are replaced by dompdf on each page.
      $text = E::ts('Page %1 of %2', [1 => '{PAGE_NUM}', 2 => '{PAGE_COUNT}']);
      // Right-align using the widest likely rendering.
      $sample = E::ts('Page %1 of %2', [1 => '999', 2 => '999']);
      $x = $canvas->get_width() - $margin - $metrics->getTextWidth($sample, $font, $size);
      // Top of the footer band, matching the HTML footer text.
      $y = $canvas->get_height() - $margin - 8 * $mmToPt;
      $canvas->page_text($x, $y, $text, $font, $size, [0.4, 0.4, 0.4]);
    }
    return (string) $dompdf->output();
  }

  /**
   * The same dompdf options CiviCRM uses for its own PDFs (font directory,
   * cache, remote-resource setting), falling back to safe defaults.
   */
  private static function dompdfOptions(): \Dompdf\Options {
    try {
      $method = new ReflectionMethod(CRM_Utils_PDF_Utils::class, 'getDompdfOptions');
      $options = $method->invoke(NULL);
      if ($options instanceof \Dompdf\Options) {
        return $options;
      }
    }
    catch (Throwable $e) {
      // Fall through to defaults.
    }
    return new \Dompdf\Options(['isRemoteEnabled' => FALSE]);
  }

  private static function alignClass(array $column): string {
    return !empty($column['align']) ? ' class="a-' . $column['align'] . '"' : '';
  }

}

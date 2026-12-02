<?php
declare(strict_types = 1);

use Civi\Api4\SearchDisplay;
use Civi\Api4\SearchPdfLayout;
use CRM_SearchkitPdf_BAO_SearchPdfLayout as Layout;
use CRM_SearchkitPdf_ExtensionUtil as E;

/**
 * Add / edit / delete a PDF layout for a SearchKit display.
 */
class CRM_SearchkitPdf_Form_Layout extends CRM_Core_Form {

  /**
   * @var int|null
   */
  protected $_id;

  protected array $record = [];

  protected ?int $displayId = NULL;

  /**
   * [index => ['key', 'label', 'width', 'align', 'include']]
   */
  protected array $columns = [];

  public function preProcess(): void {
    $action = CRM_Utils_Request::retrieve('action', 'String', $this, FALSE, 'add');
    $this->_action = is_numeric($action) ? (int) $action : CRM_Core_Action::resolve($action);
    $this->_id = CRM_Utils_Request::retrieve('id', 'Positive', $this);

    if ($this->_id) {
      $this->record = SearchPdfLayout::get(FALSE)
        ->addWhere('id', '=', $this->_id)
        ->addSelect('*', 'search_display_id.label', 'search_display_id.saved_search_id.label')
        ->execute()->first() ?? [];
      if (!$this->record) {
        CRM_Core_Error::statusBounce(E::ts('PDF layout not found.'), CRM_Utils_System::url('civicrm/admin/searchpdf', 'reset=1'));
      }
      $this->displayId = (int) $this->record['search_display_id'];
    }
    else {
      $this->displayId = CRM_Utils_Request::retrieve('display_id', 'Positive', $this) ?: NULL;
    }

    $this->assign('deleteMessage', NULL);
    $this->assign('isAdd', !$this->_id);
    if ($this->_action & CRM_Core_Action::DELETE) {
      $this->setTitle(E::ts('Delete PDF layout'));
      return;
    }
    $this->setTitle($this->_id ? E::ts('Edit PDF layout') : E::ts('Add PDF layout'));

    if ($this->displayId) {
      $this->columns = Layout::matchColumns(
        Layout::getDisplayColumns($this->displayId),
        $this->record['column_settings'] ?? []
      );
    }
    $this->assign('columns', $this->columns);
    $this->assign('displayChosen', (bool) $this->displayId);
    $this->assign('displayLabel', $this->record ? ($this->record['search_display_id.saved_search_id.label'] . ': ' . $this->record['search_display_id.label']) : NULL);
    Civi::resources()->addScriptFile(E::LONG_NAME, 'js/layout-form.js');
    Civi::resources()->addStyleFile(E::LONG_NAME, 'css/searchkit_pdf.css');
  }

  public function buildQuickForm(): void {
    if ($this->_action & CRM_Core_Action::DELETE) {
      $this->assign('deleteMessage', E::ts('Delete the PDF layout for this search display? The search itself is not affected.'));
      $this->addButtons([
        ['type' => 'submit', 'name' => E::ts('Delete'), 'icon' => 'fa-trash', 'isDefault' => TRUE],
        ['type' => 'cancel', 'name' => E::ts('Cancel')],
      ]);
      return;
    }

    if (!$this->_id) {
      $this->add('select', 'search_display_id', E::ts('Search display'), ['' => E::ts('- select -')] + $this->getDisplayOptions(), TRUE, ['class' => 'crm-select2 huge']);
    }
    $this->add('text', 'title', E::ts('Report title'), ['class' => 'huge', 'maxlength' => 255, 'placeholder' => E::ts('Display label')]);
    $this->add('select', 'paper_size', E::ts('Paper size'), Layout::paperSizes(), TRUE);
    $this->add('select', 'orientation', E::ts('Orientation'), Layout::orientations(), TRUE);
    $this->add('number', 'font_size', E::ts('Font size (pt)'), ['class' => 'four', 'min' => 5, 'max' => 24, 'step' => 1], TRUE);
    $this->add('number', 'margin', E::ts('Margins (mm)'), ['class' => 'four', 'min' => 0, 'max' => 50, 'step' => 1], TRUE);
    $this->add('textarea', 'header_text', E::ts('Text under title'), ['rows' => 2, 'cols' => 60]);
    $this->add('text', 'footer_text', E::ts('Footer text'), ['class' => 'huge', 'maxlength' => 255]);
    $this->add('advcheckbox', 'show_date', E::ts('Show date generated'));
    $this->add('advcheckbox', 'show_row_count', E::ts('Show row count'));
    $this->add('advcheckbox', 'show_page_numbers', E::ts('Show page numbers'));
    $this->add('advcheckbox', 'stripe_rows', E::ts('Shade alternate rows'));

    foreach ($this->columns as $index => $column) {
      $this->add('advcheckbox', "col_include[$index]", NULL);
      $this->add('number', "col_width[$index]", NULL, ['class' => 'four searchkit-pdf-width', 'min' => 0, 'max' => 100, 'step' => 'any', 'placeholder' => E::ts('auto')]);
      $this->add('select', "col_align[$index]", NULL, Layout::alignments());
    }

    $this->addFormRule([__CLASS__, 'formRule']);
    $this->addButtons([
      ['type' => 'upload', 'name' => $this->displayId ? E::ts('Save') : E::ts('Continue'), 'isDefault' => TRUE],
      ['type' => 'cancel', 'name' => E::ts('Cancel')],
    ]);
  }

  public static function formRule(array $values): array|bool {
    $errors = [];
    $total = 0;
    foreach ($values['col_width'] ?? [] as $index => $width) {
      if ($width === '' || $width === NULL || empty($values['col_include'][$index])) {
        continue;
      }
      if (!is_numeric($width) || $width < 0 || $width > 100) {
        $errors["col_width[$index]"] = E::ts('Enter a percentage between 0 and 100.');
      }
      $total += (float) $width;
    }
    if ($total > 100.001) {
      $errors['_qf_default'] = E::ts('The column widths add up to %1%. They must not exceed 100%.', [1 => round($total, 1)]);
    }
    return $errors ?: TRUE;
  }

  public function setDefaultValues(): array {
    $defaults = $this->record + [
      'paper_size' => 'a4',
      'orientation' => 'landscape',
      'font_size' => 9,
      'margin' => 12,
      'show_date' => 1,
      'show_row_count' => 1,
      'show_page_numbers' => 1,
      'stripe_rows' => 1,
    ];
    if ($this->displayId && !$this->_id) {
      $defaults['search_display_id'] = $this->displayId;
    }
    foreach ($this->columns as $index => $column) {
      $defaults['col_include'][$index] = $column['include'] ? 1 : 0;
      $defaults['col_width'][$index] = $column['width'] === NULL ? '' : rtrim(rtrim(number_format($column['width'], 2, '.', ''), '0'), '.');
      $defaults['col_align'][$index] = $column['align'];
    }
    return $defaults;
  }

  public function postProcess(): void {
    if ($this->_action & CRM_Core_Action::DELETE) {
      SearchPdfLayout::delete(FALSE)->addWhere('id', '=', $this->_id)->execute();
      CRM_Core_Session::setStatus(E::ts('PDF layout deleted.'), '', 'success');
      return;
    }
    $values = $this->getSubmittedValues();
    $save = [
      'title' => ($values['title'] ?? '') ?: NULL,
      'paper_size' => $values['paper_size'],
      'orientation' => $values['orientation'],
      'font_size' => (int) $values['font_size'],
      'margin' => (int) $values['margin'],
      'header_text' => ($values['header_text'] ?? '') ?: NULL,
      'footer_text' => ($values['footer_text'] ?? '') ?: NULL,
      'show_date' => !empty($values['show_date']),
      'show_row_count' => !empty($values['show_row_count']),
      'show_page_numbers' => !empty($values['show_page_numbers']),
      'stripe_rows' => !empty($values['stripe_rows']),
    ];
    if ($this->_id) {
      $save['id'] = $this->_id;
    }
    else {
      $save['search_display_id'] = (int) $values['search_display_id'];
    }

    // Column settings, in display order. Re-read columns for a newly
    // chosen display (the form had none to show yet).
    $displayId = (int) ($save['search_display_id'] ?? $this->displayId);
    $columns = $this->columns ?: Layout::matchColumns(Layout::getDisplayColumns($displayId), []);
    $settings = [];
    foreach ($columns as $index => $column) {
      $width = $values['col_width'][$index] ?? '';
      $settings[] = [
        'key' => $column['key'],
        'label' => $column['label'],
        'width' => is_numeric($width) && $width > 0 ? round((float) $width, 2) : NULL,
        'align' => $values['col_align'][$index] ?? '',
        'include' => isset($values['col_include'][$index]) ? !empty($values['col_include'][$index]) : TRUE,
      ];
    }
    $save['column_settings'] = $settings;

    $saved = SearchPdfLayout::save(FALSE)->addRecord($save)->execute()->first();
    CRM_Core_Session::setStatus(E::ts('PDF layout saved.'), '', 'success');

    // A new layout goes back to the form so the column widths can be set.
    $next = !$this->_id
      ? CRM_Utils_System::url('civicrm/admin/searchpdf/edit', ['reset' => 1, 'action' => 'update', 'id' => $saved['id']])
      : CRM_Utils_System::url('civicrm/admin/searchpdf', 'reset=1');
    CRM_Core_Session::singleton()->replaceUserContext($next);
  }

  /**
   * Table-type displays that don't have a layout yet.
   */
  private function getDisplayOptions(): array {
    $used = SearchPdfLayout::get(FALSE)->addSelect('search_display_id')->execute()->column('search_display_id');
    $displays = SearchDisplay::get(FALSE)
      ->addSelect('id', 'label', 'type:label', 'saved_search_id.label')
      ->addWhere('saved_search_id.is_template', '=', FALSE)
      ->addOrderBy('saved_search_id.label')
      ->addOrderBy('label')
      ->execute();
    $options = [];
    foreach ($displays as $display) {
      if (in_array($display['id'], $used)) {
        continue;
      }
      $options[$display['id']] = sprintf('%s: %s (%s)', $display['saved_search_id.label'], $display['label'], $display['type:label']);
    }
    return $options;
  }

}

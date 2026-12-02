<?php
use CRM_SearchkitPdf_ExtensionUtil as E;

return [
  'name' => 'SearchPdfLayout',
  'table' => 'civicrm_search_pdf_layout',
  'class' => 'CRM_SearchkitPdf_DAO_SearchPdfLayout',
  'getInfo' => fn() => [
    'title' => E::ts('Search PDF Layout'),
    'title_plural' => E::ts('Search PDF Layouts'),
    'description' => E::ts('PDF report layout (page set-up and column widths) for a SearchKit display.'),
    'log' => TRUE,
    'label_field' => 'title',
    'icon' => 'fa-file-pdf',
  ],
  'getPaths' => fn() => [
    'browse' => 'civicrm/admin/searchpdf',
    'add' => 'civicrm/admin/searchpdf/edit?reset=1&action=add',
    'update' => 'civicrm/admin/searchpdf/edit?reset=1&action=update&id=[id]',
    'delete' => 'civicrm/admin/searchpdf/edit?reset=1&action=delete&id=[id]',
  ],
  'getIndices' => fn() => [
    'UI_search_display_id' => [
      'fields' => ['search_display_id' => TRUE],
      'unique' => TRUE,
    ],
  ],
  'getFields' => fn() => [
    'id' => [
      'title' => E::ts('ID'),
      'sql_type' => 'int unsigned',
      'input_type' => 'Number',
      'required' => TRUE,
      'description' => E::ts('Unique SearchPdfLayout ID'),
      'primary_key' => TRUE,
      'auto_increment' => TRUE,
    ],
    'search_display_id' => [
      'title' => E::ts('Search Display'),
      'sql_type' => 'int unsigned',
      'input_type' => 'EntityRef',
      'required' => TRUE,
      'description' => E::ts('The SearchKit display this layout applies to.'),
      'entity_reference' => [
        'entity' => 'SearchDisplay',
        'key' => 'id',
        'on_delete' => 'CASCADE',
      ],
    ],
    'title' => [
      'title' => E::ts('Report Title'),
      'sql_type' => 'varchar(255)',
      'input_type' => 'Text',
      'description' => E::ts('Heading printed on the report. Defaults to the display label.'),
    ],
    'paper_size' => [
      'title' => E::ts('Paper Size'),
      'sql_type' => 'varchar(16)',
      'input_type' => 'Select',
      'required' => TRUE,
      'default' => 'a4',
      'pseudoconstant' => [
        'callback' => 'CRM_SearchkitPdf_BAO_SearchPdfLayout::paperSizes',
      ],
    ],
    'orientation' => [
      'title' => E::ts('Orientation'),
      'sql_type' => 'varchar(16)',
      'input_type' => 'Select',
      'required' => TRUE,
      'default' => 'landscape',
      'pseudoconstant' => [
        'callback' => 'CRM_SearchkitPdf_BAO_SearchPdfLayout::orientations',
      ],
    ],
    'font_size' => [
      'title' => E::ts('Font Size (pt)'),
      'sql_type' => 'int unsigned',
      'input_type' => 'Number',
      'required' => TRUE,
      'default' => 9,
    ],
    'margin' => [
      'title' => E::ts('Margin (mm)'),
      'sql_type' => 'int unsigned',
      'input_type' => 'Number',
      'required' => TRUE,
      'default' => 12,
    ],
    'header_text' => [
      'title' => E::ts('Header Text'),
      'sql_type' => 'text',
      'input_type' => 'TextArea',
      'description' => E::ts('Optional text printed under the title.'),
    ],
    'footer_text' => [
      'title' => E::ts('Footer Text'),
      'sql_type' => 'varchar(255)',
      'input_type' => 'Text',
      'description' => E::ts('Optional text printed at the bottom of every page.'),
    ],
    'show_date' => [
      'title' => E::ts('Show Date Generated'),
      'sql_type' => 'boolean',
      'input_type' => 'CheckBox',
      'required' => TRUE,
      'default' => TRUE,
    ],
    'show_page_numbers' => [
      'title' => E::ts('Show Page Numbers'),
      'sql_type' => 'boolean',
      'input_type' => 'CheckBox',
      'required' => TRUE,
      'default' => TRUE,
    ],
    'show_row_count' => [
      'title' => E::ts('Show Row Count'),
      'sql_type' => 'boolean',
      'input_type' => 'CheckBox',
      'required' => TRUE,
      'default' => TRUE,
    ],
    'stripe_rows' => [
      'title' => E::ts('Shade Alternate Rows'),
      'sql_type' => 'boolean',
      'input_type' => 'CheckBox',
      'required' => TRUE,
      'default' => TRUE,
    ],
    'column_settings' => [
      'title' => E::ts('Column Settings'),
      'sql_type' => 'text',
      'input_type' => 'TextArea',
      'description' => E::ts('Per-column width (% of page width), alignment and inclusion, matched to display columns by key.'),
      'serialize' => constant('CRM_Core_DAO::SERIALIZE_JSON'),
    ],
  ],
];

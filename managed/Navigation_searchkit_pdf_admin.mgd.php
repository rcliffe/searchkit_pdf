<?php
declare(strict_types = 1);

use CRM_SearchkitPdf_ExtensionUtil as E;

return [
  [
    'name' => 'Navigation_searchkit_pdf_admin',
    'entity' => 'Navigation',
    'cleanup' => 'always',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'label' => E::ts('SearchKit PDF Reports'),
        'name' => 'searchkit_pdf_admin',
        'url' => 'civicrm/admin/searchpdf?reset=1',
        'icon' => 'crm-i fa-file-pdf',
        'permission' => ['administer search_kit'],
        'permission_operator' => '',
        'parent_id.name' => 'Customize Data and Screens',
        'is_active' => TRUE,
        'domain_id' => 'current_domain',
      ],
      'match' => ['domain_id', 'name'],
    ],
  ],
];

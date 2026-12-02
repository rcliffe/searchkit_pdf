<?php
// Angular module providing the "Download PDF report" SearchKit task.
return [
  'js' => [
    'ang/searchkitPdf.module.js',
    'ang/searchkitPdf/*.js',
  ],
  'partials' => [
    'ang/searchkitPdf',
  ],
  // crmSearchTasks requires this module (via hook_civicrm_searchKitTasks), so
  // its services (searchTaskBaseTrait) are available without a circular require.
  'requires' => ['crmUi', 'crmUtil'],
  'basePages' => [],
  'exports' => [],
];

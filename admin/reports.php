<?php
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/reports_view.php';
$me = require_role('admin');
if (get('export') === 'csv') { render_reports($me, null); exit; }
page_start('Reports');
render_reports($me, null);
page_end();

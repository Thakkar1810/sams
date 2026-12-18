<?php
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/reports_view.php';
$me = require_role('teacher');
if (get('export') === 'csv') { render_reports($me, $me['pid']); exit; }
page_start('Reports');
render_reports($me, $me['pid']);
page_end();

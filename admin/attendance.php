<?php
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/records_view.php';
$me = require_role('admin');
page_start('Attendance records');
render_records($me, null);
page_end();

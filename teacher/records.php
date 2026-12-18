<?php
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/records_view.php';
$me = require_role('teacher');
page_start('Attendance records');
render_records($me, $me['pid']);
page_end();

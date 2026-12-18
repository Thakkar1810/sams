<?php
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/profile_view.php';
$me = require_role('teacher');
page_start('My profile');
render_profile($me);
page_end();

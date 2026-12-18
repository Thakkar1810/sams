<?php
require_once __DIR__ . '/includes/auth.php';
logout_user();
session_start();
flash('success', 'You have been signed out.');
redirect('index.php');

<?php
require_once __DIR__ . '/includes/auth.php';
redirect(current_user() ? '/admin/dashboard.php' : '/login.php');

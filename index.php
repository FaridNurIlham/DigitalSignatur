<?php
require __DIR__ . '/includes/auth.php';
redirect(current_user() ? 'pages/dashboard.php' : 'auth/login.php');

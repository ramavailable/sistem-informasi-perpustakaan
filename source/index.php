<?php

require __DIR__ . '/config/database.php';
require __DIR__ . '/includes/auth.php';

if (currentUser()) {
    redirect('/dashboard.php');
}
redirect('/login.php');

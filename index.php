<?php
/* WHAT THIS FILE DOES: Front door. Sends you to home if logged in, otherwise to the login page. */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

if (!installed()) redirect('install.php');
redirect(current_user() ? 'home.php' : 'login.php');

<?php
/**
 * Logout Handler - Edubook AI
 */
require_once __DIR__ . '/confiq.php';

session_destroy();
header('Location: login.php');
exit;

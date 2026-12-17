<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Auth.php';

$auth = new Auth(Database::getConnection());
$auth->logout();

header('Location: ' . BASE_PATH . '/index.php');
exit;

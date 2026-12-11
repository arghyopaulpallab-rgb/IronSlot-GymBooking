<?php
require_once __DIR__ . '/config/Database.php';
require_once __DIR__ . '/classes/Auth.php';

$auth = new Auth((new Database())->getConnection());
$auth->logout();
header('Location: login.php');
exit;
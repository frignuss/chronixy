<?php
require_once 'config.php';
require_once 'includes/ChronixySecurity.php';

$security = new ChronixySecurity($pdo);

// Güvenli çıkış
$security->logout();

// Ana sayfaya yönlendir
header('Location: index.php');
exit;
?>


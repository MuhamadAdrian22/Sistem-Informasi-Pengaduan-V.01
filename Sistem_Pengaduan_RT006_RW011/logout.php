<?php
require_once __DIR__ . '/config/auth.php';
destroyAdminSession();
header('Location: index.php');
exit;

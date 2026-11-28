<?php
require_once '../lib/app.php';
$_SESSION = [];
session_destroy();
header('Location: ../views/login.php');
exit();

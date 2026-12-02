<?php
require_once 'config/db.php';

session_destroy();   // remove all login data
header('Location: login.php');
exit;

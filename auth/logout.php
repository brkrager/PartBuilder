<?php
require_once $_SERVER['DOCUMENT_ROOT'].'/includes/config_session.inc.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/includes/databaseHandler.inc.php';


session_destroy();
header("Location: ../index.php");
die();

<?php
    require_once $_SERVER['DOCUMENT_ROOT'].'/includes/config_session.inc.php';
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../index.php");
        exit;
    }
    require $_SERVER['DOCUMENT_ROOT'].'/includes/databaseHandler.inc.php';
    require_once $_SERVER['DOCUMENT_ROOT'].'/auth/login_model.php';
    $userID = intVal($_SESSION['user_id']);
    $userType = get_user_type($pdo, $userID);
    if ($userType != 'super') {
        header("Location: ../index.php");
        exit;
    }

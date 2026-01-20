<?php
require_once $_SERVER['DOCUMENT_ROOT'].'/includes/config_session.inc.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/includes/databaseHandler.inc.php';
require_once $_SERVER['DOCUMENT_ROOT']."/auth/login_contr.php"; 

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = $_POST["email"] ?? "";
    $redirect = "Location: .." . ($_POST["redirect_forgot"] ?? "/index.php");
    $user = get_email($pdo, $email);

    if ($user) {
        $token = bin2hex(random_bytes(32));           // raw token (64 chars hex)
        $hashed = hash('sha256', $token);             // stored in DB
        $expires = date("Y-m-d H:i:s", time() + 3600);

        preparePasswordReset($pdo, $user['id'], $hashed, $expires);

        $resetLink = "https://cogchamp.org/auth/reset-password.php?token=$token";

        sendPasswordReset($email, $resetLink);
    }

    $_SESSION["forgot_password_response"]["sentLink"] = "If an account exists, a reset link has been sent.";
    header($redirect);
    die();
}

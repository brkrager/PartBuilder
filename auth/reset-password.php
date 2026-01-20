<?php
require_once $_SERVER['DOCUMENT_ROOT'].'/includes/config_session.inc.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/includes/databaseHandler.inc.php';
require_once $_SERVER['DOCUMENT_ROOT']."/auth/login_model.php"; 
require_once $_SERVER['DOCUMENT_ROOT']."/auth/login_contr.php"; 

$passwordSubmitted = false;
$submittedText = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $passwordSubmitted = true;
    $token = $_POST["token"] ?? "";
    $hashed = hash('sha256', $token);
    $password = $_POST["password"] ?? "";
    $user = get_userByToken($pdo, $hashed);

    if ($user && strtotime($user["reset_expires"]) > time()) {

        if(strtotime($user["reset_expires"]) > time()) {
            change_password($pdo, $user['id'], $password);
            $submittedText = "Password reset successful.";
        } else {
            $submittedText = "Password reset time expired.";
        }
        
    } else {
        $submittedText = "Invalid user";
    }
}


$token = trim($_GET["token"]) ?? "";
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <?php include $_SERVER['DOCUMENT_ROOT']."/headContent.php" ?>
    <link rel="stylesheet" href="/CSS/part_builder.css">
    <link rel="stylesheet" href="/CSS/toggleSwitch.css">
    <script src="JS/partBuilder.js"></script>
</head>
<body>

    <!-- Common Header -->
    <?php 
    include_once $_SERVER['DOCUMENT_ROOT']."/header.php";
    ?>
    

    <main>
        <?php if ($passwordSubmitted): ?>
            <br><p><?php echo $submittedText ?></p>
        <?php else: ?>
            <form method="POST">
                <br>
                <h2>Password Reset</h2>
                <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                <div id="passwordField">
                    <input type="password" name="password" id="password_reset" placeholder="New Password" autocomplete="new-password"required>
                    <button type="button" onclick="showHidePassword('password_reset');"><img src="/resources/symbols/eye-low-vision-solid-full.svg" alt="show"></button>
                    </div> 
                <button type="submit">Reset Password</button>
            </form>
        <?php endif; ?>


    </main>
    



</body>
</html>




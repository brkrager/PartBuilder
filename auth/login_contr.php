<?php

declare(strict_types=1);
require_once $_SERVER['DOCUMENT_ROOT']."/auth/login_model.php"; 
require_once $_SERVER['DOCUMENT_ROOT']."/includes/email.inc.php"; 

//returns 1 if the password is strong enough
function isGoodPassword(string $password) {
    // Has minimum 8 characters in length. Adjust it by modifying {8,}
    //At least one uppercase English letter. You can remove this condition by removing (?=.*?[A-Z])
    //At least one lowercase English letter.  You can remove this condition by removing (?=.*?[a-z])
    //At least one digit. You can remove this condition by removing (?=.*?[0-9])
    //At least one special character,  You can remove this condition by removing (?=.*?[#?!@$%^&*-])
    $password_regex = "/^(?=.*?[A-Z])(?=.*?[a-z])(?=.*?[0-9]).{8,}$/"; 
    return preg_match($password_regex, $password); // returns 1
}

function sendPasswordReset(string $toEmail, string $resetLink) {
    return sendEmail($toEmail, 
        "no-reply@cogchamp.org", 
        "CogChamp", 
        "Password Reset Request", 
        "Click here to reset your password: <a href='$resetLink'>$resetLink</a>");
}
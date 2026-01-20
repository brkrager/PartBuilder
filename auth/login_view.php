<?php

declare(strict_types=1);

function display_login_errors() {
    if(isset($_SESSION["errors_login"])) {
        $errors = $_SESSION["errors_login"];

        echo "<br>";
        foreach ($errors as $error) {
            echo '<p>' . $error . '</p>';
        }
    } 
}



function display_signup_errors() {
    if(isset($_SESSION["errors_signup"])) {
        $errors = $_SESSION["errors_signup"];

        echo "<br";
        foreach ($errors as $error) {
            echo '<p>' . $error . '</p>';
        }
    }
}



function display_forgot_password_response() {
    if(isset($_SESSION["forgot_password_response"])) {
        $errors = $_SESSION["forgot_password_response"];

        echo "<br";
        foreach ($errors as $error) {
            echo '<p>' . $error . '</p>';
        }
    }
}
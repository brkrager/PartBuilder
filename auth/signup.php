<?php
require_once $_SERVER['DOCUMENT_ROOT'].'/includes/config_session.inc.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/includes/databaseHandler.inc.php';
require_once $_SERVER['DOCUMENT_ROOT']."/auth/login_model.php"; 
require_once $_SERVER['DOCUMENT_ROOT']."/auth/login_contr.php"; 

if($_SERVER["REQUEST_METHOD"] == "POST") {      //make sure that this page is accessed via legitimate request, not by url

    // don't sanitize data for putting into database
    $email = $_POST["email"] ?? "";
    $password = $_POST["password"] ?? "";
    $redirect = "Location: .." . ($_POST["redirect_signup"] ?? "/index.php");

    try {

        //check for empty
        $errors = [];
        if(($email == "") || ($password == "")) {
            $errors["empty_input"] = "Email and password are required";
        }

        //valid email
        if(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors["invalid_email"] = "Email not valid";
        }

        //email already in use
        if(get_email($pdo, $email)) {
            $errors["email_registered"] = "This email is already registered";
        }

        //weak password
        if(!isGoodPassword($password)) {
            $errors["weakPassword"] = "Password must contain:<br> Minimum 8 characters<br> Minimum 1 lowercase letter<br> Minimum 1 uppercase letter<br> Minimum 1 digit 0-9";
        } 

        //terms not checked
        if(!isset($_POST['termsCheckbox'])) {
            $errors["termsNotChecked"] = "You must agree to the Terms and Privacy Policy to create an account.";
        }

        if($errors) {
            $_SESSION["errors_signup"] = $errors;

            //retain email if there are errors so user doesn't need to re-type it
            //$signupData = [ "email" => $email ];
            //$_SESSION["signup_data"] = $signupData;

            header($redirect);
            die();
        }

        //create account
        set_user($pdo, $email, $password);
        //log the new user in
        $user = get_account($pdo, $email);
        $_SESSION["user_id"] = $user["id"];
        $_SESSION["user_email"] = htmlspecialchars($user["email"]);
        $_SESSION["last_regeneration"] = time();
        header($redirect);
        die();

        
    } catch (PDOException $e) {
        die("Query failed: " . $e->getMessage());
    }

} else {
    //if the user tries to access this page by url, send them back
    header("Location: ../index.php");
    die();
}
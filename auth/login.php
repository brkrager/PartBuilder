<?php
require_once $_SERVER['DOCUMENT_ROOT'].'/includes/config_session.inc.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/includes/databaseHandler.inc.php';
require_once $_SERVER['DOCUMENT_ROOT']."/auth/login_model.php"; 
require_once $_SERVER['DOCUMENT_ROOT']."/auth/login_contr.php"; 
require_once $_SERVER['DOCUMENT_ROOT'].'/customer/customer_contr.php';


if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = $_POST["email"] ?? "";
    $password = $_POST["password"] ?? "";
    $redirect = "Location: .." . ($_POST["redirect_login"] ?? "/index.php");

    try {

        //check for empty
        $errors = [];
        if(($email == "") || ($password == "")) {
            $errors["empty_input"] = "email and password are required";
        }

        //check for correct password
        $user = get_account($pdo, $email);
        if (!($user && password_verify($password, $user["passwrd"])))  {
            $errors["login_incorrect"] = "email or password is incorrect";
        }

        if($errors) {
            $_SESSION["errors_login"] = $errors;

            //retain email if there are errors so user doesn't need to re-type it
            //$loginData = [ "email" => $email ];
            //$_SESSION["login_data"] = $loginData;

            header($redirect);
            die();
        }

        /*//associate user's ID with their session id
        $newSessionID = session_create_id();
        $sessionID = $newSessionID . "_" . $result["id"];
        session_id($sessionID);*/
        $_SESSION["user_id"] = intval($user["id"]);
        $_SESSION["user_email"] = htmlspecialchars($user["email"]);
        $_SESSION["last_regeneration"] = time();
        copyDBcartToSession();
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




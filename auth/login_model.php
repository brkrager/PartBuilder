<?php

declare(strict_types=1);

function get_account(object $pdo, string $email) {

    $query = "SELECT id, email, passwrd FROM users WHERE email = :email;";      //prepare SQL code
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(":email", $email);
    $stmt->execute();

    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result;
    
}

//returns email if in database, else false
function get_email(object $pdo, string $email) {

    $query = "SELECT email, id FROM users WHERE email = :email;";      //prepare SQL code
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(":email", $email);
    $stmt->execute();

    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result;

}

function get_user_type(object $pdo, int $user_id) {

    $query = "SELECT user_type FROM users WHERE id = :id;";      //prepare SQL code
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(":id", $user_id);
    $stmt->execute();

    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['user_type'];
}

//create new user
function set_user(object $pdo, string $email, string $passwrd) {
    $query = "INSERT INTO users (email, passwrd) VALUES (:email, :passwrd);";      //prepare SQL code
    $stmt = $pdo->prepare($query);

    $hashOptions = ['cost' => 12 ];
    $hashedPassword = password_hash($passwrd, PASSWORD_BCRYPT, $hashOptions);

    $stmt->bindParam(":email", $email);
    $stmt->bindParam(":passwrd", $hashedPassword);
    $stmt->execute();
}

function change_password(object $pdo, int $user_id, string $password) {

    $query = "UPDATE users SET passwrd=:passwrd, reset_token=NULL, reset_expires=NULL WHERE id=:id";
    $stmt = $pdo->prepare($query);

    $hashOptions = ['cost' => 12 ];
    $hashedPassword = password_hash($password, PASSWORD_BCRYPT, $hashOptions);

    $stmt->bindParam(":id", $user_id);
    $stmt->bindParam(":passwrd", $hashedPassword);
    $stmt->execute();
}

function get_userByToken(object $pdo, string $token) {
    $query = "SELECT id, reset_expires FROM users WHERE reset_token=:token";      //prepare SQL code
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(":token", $token);
    $stmt->execute();

    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result;

}

function preparePasswordReset(object $pdo, int $user_id, string $reset_token, string $reset_expires) {
    $query = "UPDATE users SET reset_token=:reset_token, reset_expires=:reset_expires WHERE id=:id";      //prepare SQL code
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(":reset_token", $reset_token);
    $stmt->bindParam(":reset_expires", $reset_expires);
    $stmt->bindParam(":id", $user_id);
    $stmt->execute();
}



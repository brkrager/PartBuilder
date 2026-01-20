<?php

//legally requied gobbledigook
ini_set('session.use_only_cookies', 1);
ini_set('session.use_strict_mode', 1);

// Define inactivity limit (in seconds)
$inactivityLimit = 4 * 60 * 60; // 4 hours

session_set_cookie_params([
    'lifetime' => $inactivityLimit, 
    'domain' => '',
    'path' => '/',      //any path inside this domain is valid
    'secure' => true,   //only allows this cookie to be used inside https connections
    'httponly' => true,  //stops users from changing this cookie with a script
    'samesite' => 'Lax'
]);


// Always start the session before output
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if last activity is set
if (isset($_SESSION['last_activity'])) {
    $elapsed = time() - $_SESSION['last_activity'];

    if ($elapsed > $inactivityLimit) {
        // Session expired due to inactivity
        session_unset();     // Clear session variables
        session_destroy();   // Destroy the session
        session_start();     // Start a fresh session
    }
}

// Update last activity timestamp
$_SESSION['last_activity'] = time();

// Refresh the session cookie to push its expiry forward
setcookie(session_name(), session_id(), [
    'expires' => time() + $inactivityLimit,
    'domain' => '',
    'path' => '/',      //any path inside this domain is valid
    'secure' => true,   //only allows this cookie to be used inside https connections
    'httponly' => true,  //stops users from changing this cookie with a script
    'samesite' => 'Lax'
]);
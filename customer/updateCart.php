<?php
require_once $_SERVER['DOCUMENT_ROOT'].'/includes/config_session.inc.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/customer/customer_contr.php';


if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if(!isset($_SESSION['user_id'])) { 
        header("Location: ../index.php");
        die();
    }

    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

       
    try {
        
        require $_SERVER['DOCUMENT_ROOT'].'/includes/databaseHandler.inc.php';

        foreach ($_POST as $key => $value) {
            // Update quantity
            if (strpos($key, "cartQty_") === 0) {
                $partID = str_replace("cartQty_", "", $key);
                $newQty = max(0, (int)$value);
                alterCartQty($pdo, $partID, $newQty);            
            }

            // Remove button clicked
            if (strpos($key, "cartDelete_") === 0) {
                $partID = str_replace("cartDelete_", "", $key);
                removeFromCart($pdo, $partID);
            }

            // apply coupon clicked
            if (strpos($key, "applyCouponCode") === 0) {
                $couponCode = $_POST['couponCode'];
                $_SESSION['couponError'] = getCouponError($couponCode);
                if ($_SESSION['couponError'] == 'Coupon Code Applied!') {
                    $coupon = get_coupon_code($pdo, $couponCode);
                    addToCart($pdo, 'CC'.$coupon['id'], 1);
                }
            }

            //Secure checkout clicked
            if (strpos($key, "checkoutButton") === 0) {
                if(isset($_SESSION['cart'])) {
                    if(sizeof($_SESSION['cart']) >= 1) {
                        $_SESSION['orderName'] = $_POST['orderName'];
                        header("Location: cart.php");   //orders disabled if uncommented
                        //header("Location: create_checkout_session.php");  //orders enabled if uncommented
                        die();
                    }
                }
            }

        }


        header("Location: cart.php");
        die();


    } catch (PDOException $e) {
        die("Query failed: " . $e->getMessage());
    }
    
} else {
    //if the user tries to access this page by url, send them back
    header("Location: ../index.php");
    die();
}




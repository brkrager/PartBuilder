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
            
            //addToCart button
            if (strpos($key, "addToCart_") === 0) {
                $partID = str_replace("addToCart_", "", $key);
                $qtyInput = "cartQty_" . $partID;
                $qty = isset($_POST[$qtyInput]) ? max(0, (int)$_POST[$qtyInput]) : 0;
                addToCart($pdo, $partID, $qty);
                $_SESSION['requestAddedToCartModal'] = 1;
            }

            //edit button
            if (strpos($key, "editPart_") === 0) {
                $partID = str_replace("editPart_", "", $key);
                require_once $_SERVER['DOCUMENT_ROOT'].'/includes/partBuilder_contr.inc.php';
                loadPartToPartBuilder($pdo, itemID($partID));
                header("Location: ../part_builder.php");
                die();
            }

            //delete button (in modal)
            if (strpos($key, "deletePart") === 0) {
                $partID = $_POST['deleteModalPartID'];
                removeFromCart($pdo, $partID);
                //check if part belongs to user 
                $part = get_part($pdo, itemID($partID));
                if($part['users_id'] == intval($_SESSION['user_id'])) {
                    delete_part($pdo, itemID($partID));
                }
            }
        }

        header("Location: account.php?show=parts");
        die();


    } catch (PDOException $e) {
        die("Query failed: " . $e->getMessage());
    }
    
} else {
    //if the user tries to access this page by url, send them back
    header("Location: ../index.php");
    die();
}




<?php

declare(strict_types=1);
require_once $_SERVER['DOCUMENT_ROOT'].'/includes/config_session.inc.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/customer/customer_view.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/vendor/autoload.php';

if(!isset($_SESSION['user_id'])) { 
    //user not logged in - this page doesn't make much sense
    header("Location: ../index.php");
    die();
}

$orderID = intval($_GET['invoiceID']) ?? 0;
require $_SERVER['DOCUMENT_ROOT'].'/includes/databaseHandler.inc.php';
$order = get_orderByOrderID($pdo, $orderID);
if(!$order) { 
    //order does not exist - send to account page
    header("Location: ../customer/account.php?show=orders");
    die();
}

require_once $_SERVER['DOCUMENT_ROOT'].'/auth/login_model.php';
$userID = intval($_SESSION['user_id']);
$userType = get_user_type($pdo, $userID);
if ($userType != 'super') {
    //allow super users to view all invoices
    if(intval($order['user_id']) != $userID) { 
        //normal users cannot view other accounts' orders
        header("Location: ../customer/account.php?show=orders");
        die();
    }
}


//savePDF
if (isset($_POST["saveInvoicePDF"])) { 
    $filePath = generateInvoicePDF($pdo, $order);
    if($filePath) { giveInvoiceFileToUser($filePath); } else { die("unable to save invoice file"); }
}
if (isset($_POST["backToOrders"])) { 
    header("Location: ../customer/account.php?show=orders");
    die();
}
if (isset($_POST["resendEmail"])) { 
    $filePath = generateInvoicePDF($pdo, $order);
    sendConfirmationEmail($pdo, $order, $filePath);
    header("Location: ../customer/invoice.php?invoiceID=".$orderID);
    die();
}

echo generateInvoiceHTML($pdo, $order);




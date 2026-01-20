<?php
require_once $_SERVER['DOCUMENT_ROOT'].'/includes/config_session.inc.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/customer/customer_contr.php';
require_once $_SERVER['DOCUMENT_ROOT']."/vendor/autoload.php";
require $_SERVER['DOCUMENT_ROOT'].'/includes/databaseHandler.inc.php';
$env = require dirname(dirname(__DIR__))."/config/env.php";
\Stripe\Stripe::setApiKey($env['STRIPE_SECRET_KEY']);

//the user is redirected here after a Stripe payment is completed. The webhook should have also been triggered.

if (!isset($_GET['session_id'])) {
    $_SESSION['confirmationErrors']['noSessionID'] = "We are sorry, but we could not complete your order. Missing session ID.";
    header("Location: confirmation.php");
    die();
} else {

    $session_id = trim($_GET['session_id']);

    if($session_id == 0) {
        //this happens on free orders - we bypass stripe with a session id of 0
        if(isset($_SESSION['orderID'])) {
            $order = get_orderByOrderID($pdo, $_SESSION['orderID']);
            if(!$order) {
                //user set session_id to 0 without creating a free order
                $_SESSION['confirmationErrors']['orderNoExist'] = "We are sorry, but we could not complete your order. Order not found.";
            } else if ($order['merchandiseTotal'] - $order['discountTotal'] >= 0.01) {
                //user set session_id to 0 without creating a free order
                $_SESSION['confirmationErrors']['cheatedFreeOrder'] = "We are sorry, but we could not complete your order. Session ID does not match.";
            }
        } else {
            if(!isset($_SESSION['user_id'])) { 
                //user not logged in
                $_SESSION['confirmationErrors']['notLoggedIn'] = "Log in to view order.";
            }
            //user set session_id to 0 without creating a free order
            $_SESSION['confirmationErrors']['cheatedFreeOrder'] = "We are sorry, but we could not complete your order. Session ID does not match.";
        }
        
        //no payment needed - go to confirmation
        header("Location: confirmation.php");
        die();
    }


    try {
        // same as webhook
        $id = trim($session_id);
        // Retrieve full session with expanded shipping details
        $full = \Stripe\Checkout\Session::retrieve($id, [
            'expand' => ['customer_details', 'shipping', 'payment_intent', 'customer']
        ]);
    } catch (Exception $e) {
        echo "Error retrieving session: " . htmlspecialchars($e->getMessage());
        exit;
    }

    $orderID = intval($full->metadata->internal_order_ref);
    $_SESSION['orderID'] = $orderID;
    $paymentStatus = $full->payment_status;

    //if database has not already been updated, update it
    $order = get_orderByOrderID($pdo, $orderID);
    if(!$order) {
        //user gave a session_id that works for Stripe but not for our database
        $_SESSION['confirmationErrors']['orderNoExist'] = "We are sorry, but we could not complete your order. Order does not exist in our database.";
    } else {
        if($order['production_status'] === "awaiting payment") {
            if($paymentStatus === "paid") {
                //order paid but not updated in database
                
                //php really sucks with objects, so we have to dissect the response now.
                $stripeDetails = [];
                $stripeDetails['email'] = $full->customer_email;
                $stripeDetails['businessName'] = $full->collected_information->business_name;
                $stripeDetails['individualName'] = $full->collected_information->individual_name;
                $stripeDetails['shippingName'] = $full->collected_information->shipping_details->name;
                $stripeDetails['address']['city'] = $full->collected_information->shipping_details->address->city;
                $stripeDetails['address']['line1'] = $full->collected_information->shipping_details->address->line1;
                $stripeDetails['address']['line2'] = $full->collected_information->shipping_details->address->line2;
                $stripeDetails['address']['state'] = $full->collected_information->shipping_details->address->state;
                $stripeDetails['address']['country'] = $full->collected_information->shipping_details->address->country;
                $stripeDetails['address']['postal_code'] = $full->collected_information->shipping_details->address->postal_code;

                $stripeDetails['billingName'] = $full->customer_details->name;
                $stripeDetails['billingAddress']['city'] = $full->customer_details->address->city;
                $stripeDetails['billingAddress']['line1'] = $full->customer_details->address->line1;
                $stripeDetails['billingAddress']['line2'] = $full->customer_details->address->line2;
                $stripeDetails['billingAddress']['state'] = $full->customer_details->address->state;
                $stripeDetails['billingAddress']['country'] = $full->customer_details->address->country;
                $stripeDetails['billingAddress']['postal_code'] = $full->customer_details->address->postal_code;

                $paymentIntentId = $full->payment_intent;
                $pi = \Stripe\PaymentIntent::retrieve($paymentIntentId, ['expand' => ['payment_method']]);
                $paymentMethodId = $pi->payment_method;
                $pm = \Stripe\PaymentMethod::retrieve($paymentMethodId, []);
                $stripeDetails['cardBrand'] = $pm->card->brand;
                $stripeDetails['last4'] = $pm->card->last4;

                $stripe_details = json_encode($stripeDetails);
                modifyOrderPostStripe($pdo, $orderID, $paymentStatus, $stripe_details);
            } else {
                //payment unsuccessful but stripe still redirected to the success page
                $_SESSION['confirmationErrors']['failedPayment'] = "We are sorry, but we could not complete your order. Payment failed.";
            }
        }
    }
}

header("Location: confirmation.php");
die();



    






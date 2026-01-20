<?php
require_once $_SERVER['DOCUMENT_ROOT']."/customer/customer_contr.php";
require_once $_SERVER['DOCUMENT_ROOT'].'/includes/config_session.inc.php';
require_once $_SERVER['DOCUMENT_ROOT']."/vendor/autoload.php";
$env = require dirname(dirname(__DIR__))."/config/env.php";
\Stripe\Stripe::setApiKey($env['STRIPE_SECRET_KEY']);


if(!isset($_SESSION['user_id'])) { 
    //user not logged in - this page doesn't make much sense
    header("Location: ../index.php");
    die();
}

if(!isset($_SESSION['totalMerchandise'])) { 
    //cart not processed - this page doesn't make much sense
    header("Location: ../index.php");
    die();
}

$totalMerchandise = intval(100.0 * ($_SESSION['totalMerchandise'] - $_SESSION['totalDiscounts']));
$totalTax = intval(100.0 * $_SESSION['estimatedTax']);
$totalShipping = intval(100.0 * $_SESSION['estimatedShipping']);

//save order to orders database with "awaiting payment" status
require $_SERVER['DOCUMENT_ROOT'].'/includes/databaseHandler.inc.php';
$orderID = saveOrderPending($pdo);
$order = get_orderByOrderID($pdo, $orderID);
$orderContents = json_decode($order['order_contents'], true);

if($totalMerchandise < 1) {
    //free order: skip stripe payment
    //get shipping address manually
    $_SESSION['allow_shipping_form'] = true;
    $_SESSION['orderID'] = $orderID;
    header('Location: ../customer/collect_shipping.php');
    exit;   
}

// Create Stripe Checkout Session
$lineItems = [];

if(sizeof($orderContents) >= 1) {
    foreach ($orderContents as $item) {

        //part description
        $description = "Custom Machined Part";
        if(itemType($item['partID']) == 'UC') {
            $part = get_orderedPart($pdo, $item['ordered_partID']);
            $material = explode(';', $part["PB_material"])[0];
            $partName = $part["part_name"];
            $description = "Custom Machined Part, ".$material;
            if(!empty($partName)) {
                $description = $partName.", ".$material;
            }
        } else if (itemType($item['partID']) == 'CC') {
            $description = "Coupon Code";
        }
        
        $lineItems[] = [
            'price_data' => [
                'currency' => 'usd',
                'product_data' => [
                    'name' => $item['partID'],
                    'description' => $description,
                ],
                'unit_amount' => intval(100.0 * $item['unitPrice']),
            ],
            'quantity' => intval($item['qty']),
        ];
    }
} else {
    //somehow the cart is empty but they still want to give us money???
    $lineItems[] = [
        'price_data' => [
            'currency' => 'usd',
            'product_data' => [
                'name' => 'Custom Machined Parts Order',
                'description' => 'ORD' . $orderID,
            ],
            'unit_amount' => $totalMerchandise,
        ],
        'quantity' => 1,
    ];
}

//shipping and tax as line items
$lineItems[] = [
    'price_data' => [
        'currency' => 'usd',
        'product_data' => [
            'name' => 'Sales Tax',
        ],
        'unit_amount' => $totalTax,
    ],
    'quantity' => 1,
];
$lineItems[] = [
    'price_data' => [
        'currency' => 'usd',
        'product_data' => [
            'name' => 'Shipping and Handling',
        ],
        'unit_amount' => $totalShipping,
    ],
    'quantity' => 1,
];


try {
    
    $session = \Stripe\Checkout\Session::create([
        'mode' => 'payment',
        'payment_method_types' => ['card'],
        'customer_email' => $_SESSION['user_email'],
        'shipping_address_collection' => [
            'allowed_countries' => ['US'], 
        ],
        'line_items' => $lineItems,
        'success_url' => 'https://cogchamp.org/customer/placeOrder.php?session_id={CHECKOUT_SESSION_ID}',
        'cancel_url' => 'https://cogchamp.org/customer/cart.php',
        'metadata' => [
            'internal_order_ref' => $orderID,
        ],
    ]);

    header('Location: ' . $session->url);
    exit;
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

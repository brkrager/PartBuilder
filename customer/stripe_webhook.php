<?php
require_once $_SERVER['DOCUMENT_ROOT']."/vendor/autoload.php";
require_once $_SERVER['DOCUMENT_ROOT']."/customer/customer_contr.php";

$env = require dirname(dirname(__DIR__))."/config/env.php";
\Stripe\Stripe::setApiKey($env['STRIPE_SECRET_KEY']);
$endpoint_secret = $env['STRIPE_WEBHOOK_SECRET']; 

$payload = @file_get_contents('php://input');
$sig_header = $_SERVER['HTTP_STRIPE_SIGNATURE'];
$event = null;

try {
  $event = \Stripe\Webhook::constructEvent($payload, $sig_header, $endpoint_secret);
} catch(\UnexpectedValueException $e) {
  http_response_code(400); exit();
} catch(\Stripe\Exception\SignatureVerificationException $e) {
  http_response_code(400); exit();
}

// handle event
if ($event->type === 'checkout.session.completed') {
    $session = $event->data->object;
    $id = isset($session->id) ? trim($session->id) : null;

    // Retrieve full session with expanded shipping details
    $full = \Stripe\Checkout\Session::retrieve($id, [
      'expand' => ['customer_details', 'shipping', 'payment_intent', 'customer']
    ]);

    //php really sucks with objects, so we have to dissect the response now.
    $orderID = intval($full->metadata->internal_order_ref);
    $paymentStatus = $full->payment_status;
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

    require $_SERVER['DOCUMENT_ROOT'].'/includes/databaseHandler.inc.php';
    modifyOrderPostStripe($pdo, $orderID, $paymentStatus, $stripe_details);

}

http_response_code(200);

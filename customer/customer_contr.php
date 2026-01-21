<?php

declare(strict_types=1);
require_once $_SERVER['DOCUMENT_ROOT'].'/includes/config_session.inc.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/customer/customer_model.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/includes/partBuilder_contr.inc.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/customer/thumbnail.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/includes/email.inc.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/customer/fedex.php';



//copy cart to session variables (they should be identical, but just in case)
function copyDBcartToSession() {

    if(!isset($_SESSION['user_id'])) { return; }

    require $_SERVER['DOCUMENT_ROOT'].'/includes/databaseHandler.inc.php';
    $flatCart = get_cart($pdo, intval($_SESSION['user_id']));
    if(!$flatCart) {
        $_SESSION['cart'] = [];
    } else {
        $cart = json_decode($flatCart, true);
        $_SESSION['cart'] = $cart;
    }
    
}

function addToCart(object $pdo, string $itemID, int $qty) {

    if(!isset($_SESSION['user_id'])) { return; }
    $found = false;

    if(itemType($itemID) == 'UC') {
        //user custom parts

        //check if part belongs to user
        $part = get_part($pdo, itemID($itemID));
        if($part['users_id'] != intval($_SESSION['user_id'])) {
            return;
        }

        if ($qty > 0) {
            
            // Check if item already exists in cart
            foreach ($_SESSION['cart'] as &$item) {
                if ($item['partID'] == $itemID) {
                    $item['qty'] += $qty;
                    $found = true;
                    break;
                }
            }

            // If not found, add as new entry
            if (!$found) {
                $_SESSION['cart'][] = [
                    "partID" => $itemID,
                    "qty"    => $qty
                ];
            }
        }

    } else if(itemType($itemID) == 'CC') {
        //coupon codes

        // Check if item already exists in cart
        foreach ($_SESSION['cart'] as &$item) {
            if ($item['partID'] == $itemID) {
                $item['qty'] = 1;
                $found = true;
                break;
            }
        }

        // If not found, add as new entry
        if (!$found) {
            $_SESSION['cart'][] = [
                "partID" => $itemID,
                "qty"    => 1
            ];
        }
    }

    //record to database
    set_cart($pdo, intval($_SESSION['user_id']), $_SESSION['cart']);

}

function removeFromCart(object $pdo, string $itemID) {

    if(!isset($_SESSION['user_id'])) { return; }
    if(!isset($_SESSION['cart'])) { return; }

    foreach ($_SESSION['cart'] as $index => $item) {
        if ($item['partID'] == $itemID) {
            unset($_SESSION['cart'][$index]);
            break;
        }
    }
    // Re-index array after removals
    $_SESSION['cart'] = array_values($_SESSION['cart']);

    //record to database
    set_cart($pdo, intval($_SESSION['user_id']), $_SESSION['cart']);

}

function alterCartQty(object $pdo, string $partID, int $newQty) {

    if(!isset($_SESSION['user_id'])) { return; }
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    foreach ($_SESSION['cart'] as $index => $item) {
        if ($item['partID'] == $partID) {
            if ($newQty > 0) {
                $_SESSION['cart'][$index]['qty'] = $newQty;
            } else {
                // If qty is 0, remove item
                removeFromCart($pdo, $partID);
            }
            break;
        }
    }

    //record to database
    set_cart($pdo, intval($_SESSION['user_id']), $_SESSION['cart']);
}

function getCouponError(string $couponCode) {

    //check if couponCode exists
    require $_SERVER['DOCUMENT_ROOT'].'/includes/databaseHandler.inc.php';
    $coupon = get_coupon_code($pdo, $couponCode);
    if(!$coupon) {
        return 'This coupon code does not exist';
    }

    //check status
    if($coupon['coupon_status'] == 'inactive') {
        return 'This coupon code is not active';
    }
    if($coupon['coupon_status'] == 'expired') {
        return 'This coupon code is expired';
    }

    //check date range
    $today = new DateTime('now');
    $endDate = new DateTime($coupon['end_date']);
    if($endDate < $today) {
        set_coupon_status($pdo, $coupon['id'], 'expired');
        return 'This coupon code is expired';
    }
    $startDate = new DateTime($coupon['start_date']);
    if($startDate > $today) {
        return 'This coupon code is not active';
    }

    // Global usage limit
    if (!is_null($coupon['usage_limit_total']) && $coupon['times_redeemed'] >= $coupon['usage_limit_total']) {
        set_coupon_status($pdo, $coupon['id'], 'inactive');
        return "Coupon usage limit has been reached.";
    }

    //check user type
    if(!isset($_SESSION['user_id'])) { 
        return 'Must be logged in to use coupon codes';
    }
    require_once $_SERVER['DOCUMENT_ROOT'].'/auth/login_model.php';
    $userID = intval($_SESSION['user_id']);
    $userType = get_user_type($pdo, $userID);
    if($coupon['applies_to_users'] == 'super') {
        if($userType != 'super') {
            return 'This coupon code does not exist';
        }
    }
    if($coupon['applies_to_users'] == 'specific') {
        $allowedUsers = json_decode($coupon['allowed_user_ids'], true) ?? [];
        if (!in_array($userID, $allowedUsers)) {
            return "This coupon is not valid for your account";
        }
    }

    //per-user usage check
    if (!is_null($coupon['usage_limit_per_user'])) {
        $times_used = get_coupon_user_redeptions($pdo, $coupon['id'], $userID);
        if ($times_used >= $coupon['usage_limit_per_user']) {
            return "You have already used this coupon the maximum number of times";
        }
    }

    //minimum order value
    if (!is_null($coupon['min_order_value'])) {
        if($_SESSION['totalMerchandise'] < $coupon['min_order_value']) {
            return "This coupon is only valid for a merchandise total of $".$coupon['min_order_value']." or more";
        }
    }

    //stacking - this coupon isn't stackable and there are already coupons in the cart
    $cart = $_SESSION['cart'];
    if($coupon['is_stackable'] == 0) {
        for($i=0; $i<sizeof($cart); $i++) {
            if (itemType($cart[$i]['partID']) == 'CC') {
                return "This coupon cannot be combined with other coupons";
            }
        }
    } 
    
    //stacking - a coupon already in the cart is not stackable
    if($coupon['is_stackable'] != 0) {
        for($i=0; $i<sizeof($cart); $i++) {
            if (itemType($cart[$i]['partID']) == 'CC') {
                $otherCoupon = get_coupon_code_byID($pdo, itemID($cart[$i]['partID']));
                if($otherCoupon['is_stackable'] == 0) {
                    return "A coupon already in your cart cannot be combined with other coupons";
                }
            }
        }
    }

    return 'Coupon Code Applied!';
}

function getCouponDiscount(array $coupon, float $totalMerchanise) {
    
    //check if couponCode exists
    if(!$coupon) {
        return 0.0;
    }

    $discount = 0.0;

    if($coupon['discount_type'] == 'percent') {
        $discount = floatVal($coupon['discount_value']) * $totalMerchanise / 100.0;
    } else if($coupon['discount_type'] == 'fixed_amount') {
        $discount = floatVal($coupon['discount_value']);
    }

    if (isset($coupon['max_discount_amount'])) {
        if ($discount > $coupon['max_discount_amount']) {
            $discount = $coupon['max_discount_amount'];
        }
    }

    if ($discount > $totalMerchanise) {
        $discount = $totalMerchanise;
    }

    return number_format(($discount),2,'.','');
}

//returns the type (UC = user-custom, CC = coupon code) 
function itemType(string $itemID) {
    return substr($itemID,0,2);
}

//returns the idNumber
function itemID(string $itemID) {
    return intval(substr($itemID, 2));
}

function saveOrderPending(object $pdo) {

    //store snapshots of all ordered custom profiles and parts
    $cart = $_SESSION['orderArray'];
    $orderContent = [];
    for($i=0; $i<sizeof($cart); $i++) {

        $ordered_partID = 0;
        $status = 'received';
        //user custom parts
        if(itemType($cart[$i]['partID']) == 'UC') {
            $part = get_part($pdo, itemID($cart[$i]['partID']));
            $profile = get_profile($pdo, $part['profile_id']);
            $ordered_profileID = order_profile($pdo, $profile);
            $ordered_partID = order_part($pdo, $part, intval($ordered_profileID));
        }

        //redeem coupons
        if(itemType($cart[$i]['partID']) == 'CC') {
            use_coupon($pdo, intval(itemID($cart[$i]['partID'])), intval($_SESSION['user_id']));
            $status = 'complete';
        }
        
        //save info into stored array
        $orderContent[] = array('partID' => $cart[$i]['partID'],
                                'ordered_partID' => $ordered_partID,
                                'unitPrice' => $cart[$i]['unitPrice'],
                                'qty' => $cart[$i]['qty'],
                                'status' => $status);
        
    }

    //create the order database entry and return its id
    return create_order($pdo, json_encode($orderContent));
}

function modifyOrderPostStripe(object $pdo, int $orderID, string $paymentStatus, string $stripeDetails) {

    if(!$orderID) { return; }

    modify_order_addStripeDetailsAndStatus($pdo, $orderID, $paymentStatus, $stripeDetails);

    //get userID of the just-modified order
    $paidOrderID = intval($orderID);       //PHP keeps randomly recasting this into a string??
    $order = get_orderByOrderID($pdo, $paidOrderID);
    $userID = $order['user_id'];
    
    if($paymentStatus == "paid") {
        //delete any "awaiting payment" database entries for that user
        deleteUnpaidOrders($pdo, $userID, $paidOrderID);

        //empty cart
        emptyCart($pdo, intval($userID));

        //generate invoice
        $filePath = generateInvoicePDF($pdo, $order);

        //send invoice in email to customer
        sendConfirmationEmail($pdo, $order, $filePath);
    }

}



function generateInvoiceHTML(object $pdo, array $order, string $type='html') {

    $placedDate = new DateTime($order['date_placed'], new DateTimeZone('UTC'));
    $placedDate->setTimezone(new DateTimeZone('America/Los_Angeles'));
    $stripeDetails = []; if(isset($order['stripe_details'])) { $stripeDetails = json_decode($order['stripe_details'], true); }
    $cart = json_decode($order['order_contents'], true); 

    $globals = getGlobals($pdo);
    $cogchampAddress = json_decode($globals['mailing_address'], true);
    $cogchampEmail = $globals['billing_email'];

    $billingName = $stripeDetails['billingName'] ?? $stripeDetails['shippingName'] ?? "";
    $shippingName = $stripeDetails['shippingName'] ?? "";
    $email = $stripeDetails['email'] ?? get_user_email($pdo, intval($order['user_id']));
    
    $billingAddress = "";
    if(isset($stripeDetails['billingAddress'])) {
        $billingAddress = formatHTMLaddress($stripeDetails['billingAddress']);
    }
    $shippingAddress = "";
    if(isset($stripeDetails['address'])) {
        $shippingAddress = formatHTMLaddress($stripeDetails['address']);
    }

    $subtotal = $order['merchandise_total'] - $order['discount_total'];
    $total = $subtotal + $order['shipping_total'] + $order['tax_total'];
    $totalPaid = number_format($total, 2);
    if($order['production_status'] == "awaiting payment") {
        $totalPaid .= ' DUE';
    } else {
        $totalPaid .= ' PAID';
    }

    $paymentMethod = "";
    if(isset($stripeDetails['cardBrand']) && isset($stripeDetails['last4'])) {
        if (($stripeDetails['cardBrand'] != null) && ($stripeDetails['last4'] != null)) {
            $paymentMethod = strtoupper($stripeDetails['cardBrand']) . " (x" . $stripeDetails['last4'] . ")";
        }
    }

    $logoSrc = "/resources/logos/CogChampLogoBlack.png";
    if($type == 'pdf') { 
        $logoData = base64_encode(file_get_contents($_SERVER['DOCUMENT_ROOT'].$logoSrc));
        $extension = strtolower(pathinfo($logoSrc, PATHINFO_EXTENSION));
        $mimeTypes = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml'
        ];
        $mimeType = isset($mimeTypes[$extension]) ? $mimeTypes[$extension] : 'image/png';
        $logoSrc = 'data:' . $mimeType . ';base64,' . $logoData;
    }

    $html = '<!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>CogChamp Invoice #INV' . $order['id'] . '</title>
        <style>'.getInvoiceStyles().'</style>
        <link rel="icon" type="image/x-icon" href="/resources/logos/logo32.png">
    </head>
    <body>
        <div class="invoice-container">';
        if($type == 'html') {
            $html .= '<form method="POST" class="invoice-button-bar">
                <button name="backToOrders">Back To Orders</button>
                <button name="resendEmail">Resend Email</button>
                <button name="saveInvoicePDF">Save PDF</button>
            </form>';
        }
            $html .= '<table class="invoice-header">
                <tr><td><img src="'.$logoSrc.'" alt="logo"></td>
                <td><h1 class="text-right">INVOICE</h1></td></tr>
            </table>
            <p>Invoice# INV' . $order['id'] . '</p>
            <p>Invoice Date ' . $placedDate->format('M d, Y g:iA') . '</p>
            <p>Terms: Credit Card</p>
            <table class="invoice-address-bar"><tr>
                <td class="invoice-address">
                    <span><b>BILL TO</b></span>
                    <p>'.$billingName.'</p>
                    '.$billingAddress.'
                    <p>'.$email.'</p>
                </td>
                <td class="invoice-address">
                    <span><b>SHIP TO</b></span>
                    <p>'.$shippingName.'</p>
                    '.$shippingAddress.'
                </td>
                <td class="invoice-address">
                    <span><b>PAY TO</b></span>
                    <p>CogChamp, LLC</p>
                    '.formatHTMLaddress($cogchampAddress).'
                    <p>'.$cogchampEmail.'</p>
                </td>
            </tr></table>

            <table class="invoice-table">
                <tr>
                    <th>Line</th>
                    <th>Thumbnail</th>
                    <th>CogChamp <br>Part Number</th>
                    <th>Description</th>
                    <th>Qty</th>
                    <th>Price Ea</th>
                    <th>Price Total</th>
                </tr>';
                    
        for($j=0; $j<sizeof($cart); $j++) {
            $html .= '<tr>
                        <td>'.($j+1).'</td>';

            //user custom parts
            if (preg_match('/UC/i', $cart[$j]['partID'])) {
                $part = get_orderedPart($pdo, intval($cart[$j]['ordered_partID']));
                $html .= display_customerOrderedPartCard($pdo, $part, $cart[$j], ($type == 'html') ? 'invoice' : 'invoicePDF');
            }

            //market items
            //coupon codes
            else if (preg_match('/CC/i', $cart[$j]['partID'])) {
                $coupon = get_coupon_code_byID($pdo, itemID($cart[$j]['partID']));
                $html .= display_customerOrderedCouponCard($coupon, floatVal($cart[$j]['unitPrice']), 'invoice');
            }

            $html .= '</tr>';
        }
            $html .= '</table>

            <table class="invoice-totals">
                <tr>
                    <td>Subtotal:</td>
                    <td class="text-right">$' . number_format($subtotal, 2) . '</td>
                </tr>
                <tr>
                    <td>Shipping:</td>
                    <td class="text-right">$' . number_format(floatval($order['shipping_total']), 2) . '</td>
                </tr>
                <tr>
                    <td>Tax:</td>
                    <td class="text-right">$' . number_format(floatval($order['tax_total']), 2) . '</td>
                </tr>
                <tr>
                    <td>Total:</td>
                    <td class="text-right"><h2>$' . $totalPaid . '</h2></td>
                </tr>
                <tr>
                    <td></td>
                    <td class="text-right">' . $paymentMethod . '</td>
                </tr>
            </table>

            <div class="invoice-footer">
                <p>Thank you for your business!</p>
                <p>Payment processed via Stripe</p>
            </div>

        </div>
    </body>
    </html>';

        
    return $html;
}

function formatHTMLaddress(array $address) {

    $html = '';
    if($address['line1']) { $html .= '<p>'.$address['line1'].'</p>'; }
    if($address['line2']) { $html .= '<p>'.$address['line2'].'</p>'; }
    if($address['city'] && $address['state']) {
        $html .= '<p>'.$address['city'].', '.$address['state'];
        if($address['postal_code']) { 
            $html .= ' '.$address['postal_code'].'</p>';
        } else {
            $html .= '</p>';
        }
    } else {
        if($address['postal_code']) { 
            $html .= '<p>'.$address['postal_code'].'</p>';
        }
    }
    return $html;
}

function svgToPNG($svgString, $width = 150, $height = 150) {
        // Check if Inkscape is available
        $inkscapePath = findExecutable('inkscape');
        if (!$inkscapePath) {
            error_log("could not find executable" . phpinfo());
            return null;
        }
        
        try {
            // Create temporary files
            $tempSvg = tempnam(sys_get_temp_dir(), 'svg_') . '.svg';
            $tempPng = tempnam(sys_get_temp_dir(), 'png_') . '.png';
            
            file_put_contents($tempSvg, $svgString);
            
            // Run Inkscape command
            $command = sprintf(
                '%s %s --export-filename=%s --export-width=%d --export-height=%d',
                escapeshellarg($inkscapePath),
                escapeshellarg($tempSvg),
                escapeshellarg($tempPng),
                $width,
                $height
            );
            
            exec($command . ' 2>&1', $output, $returnCode);
            
            if ($returnCode === 0 && file_exists($tempPng)) {
                $imageData = base64_encode(file_get_contents($tempPng));
                unlink($tempSvg);
                unlink($tempPng);
                return 'data:image/png;base64,' . $imageData;
            }
            
            // Cleanup on failure
            if (file_exists($tempSvg)) unlink($tempSvg);
            if (file_exists($tempPng)) unlink($tempPng);
            
        } catch (Exception $e) {
            error_log("Inkscape conversion failed: " . $e->getMessage());
        }
        
        return null;
    }

    function findExecutable($name) {
        $isWindows = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN';
        
        // Common installation paths
        $commonPaths = [];
        if ($isWindows) {
            $commonPaths = [
                'C:\\Program Files\\Inkscape\\bin\\inkscape.exe',
                'C:\\Program Files (x86)\\Inkscape\\bin\\inkscape.exe',
            ];
        } else {
            $commonPaths = [
                '/usr/bin/' . $name,
                '/usr/local/bin/' . $name,
                '/opt/local/bin/' . $name,
            ];
        }
        
        // Check common paths first
        foreach ($commonPaths as $path) {
            if (file_exists($path)) {
                return $path;
            }
        }
        
        // Try 'which' or 'where' command
        $command = $isWindows ? 'where' : 'which';
        $fullCommand = sprintf('%s %s 2>&1', $command, escapeshellarg($name));
        
        exec($fullCommand, $output, $returnCode);
        
        if ($returnCode === 0 && !empty($output[0])) {
            $path = trim($output[0]);
            if (file_exists($path)) {
                return $path;
            }
        }
        
        return null;
    }

function getInvoiceStyles() {
    return "

    * { margin: 0; 
        padding: 0; 
        box-sizing: border-box; 
    }
    table {
        border-collapse: collapse;
    }
    body {
        margin: 20;
        font-family:'Lucida Sans', 'Lucida Sans Regular', 'Lucida Grande', 'Lucida Sans Unicode', 'Geneva', 'Verdana', 'sans-serif';
        text-align: left;
        font-size: 14px;
    }

    button {
        background-color: #EEE;
        padding: 5px;
        margin: 10px;
        border-radius: 10px;
        border: none;
        box-shadow: 0px 0px 10px #000;
        font-size: 1em;
        text-align: center;
        color:#000;
    }
    button:hover {
        cursor:pointer;
        background-color: #CCC;
    }

    .invoice-container { 
        max-width: 800px; 
        margin: 0 auto; 
    }

    .invoice-header {
        padding: 10px;
        padding-bottom: 20px;
        width: 100%;
    }

    .invoice-header img {
        height: 3em;
    }

    .invoice-address-bar {
        padding: 10px;
        width: 100%;
    }
    .invoice-address-bar td{
        vertical-align: top;
    }


    .thumbnail {
        display: block;
        width: 150px;
        height: 150px;
        background-color: #FFF;
    }

    .invoice-table {
        width: 100%;
    }
    .invoice-table th, td {
        padding: 10px;
    }
    .invoice-table td:nth-child(3) { 
        max-width: 150px;
        word-wrap: break-word;
        word-break: break-word;
    }
    .invoice-table tr {
        border-bottom: 1px solid #777; 
    }

    .invoice-totals {
        margin-left: auto;
    }
    .invoice-footer {
        text-align: center;

    }
    .text-right {
        text-align: right;
        margin: 0 auto;
    }
    ";
}

use Dompdf\Dompdf;
use Dompdf\Options;

function generateInvoicePDF(object $pdo, array $order) {

    //check if file already exists
    $isWindows = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN';
    $folderPath = $isWindows ? 'C:\\xampp\\htdocs\\invoices' : '/var/www/invoices';
    $fileName = "CogChamp_Invoice_INV" . $order['id'] . ".pdf";
    $filePath = $folderPath . "/" . $fileName;
    if(file_exists($filePath) && is_file($filePath)) {
        return $filePath;
    }

    // Test if Inkscape is accessible from PHP
    exec('where inkscape 2>&1', $output, $returnCode);

    $html = generateInvoiceHTML($pdo, $order, 'pdf');

    $options = new Options();
    $options->set('isHtml5ParserEnabled', true);
    $options->set('isRemoteEnabled', true);

    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();

    //save the file to the server and let the user download it.
    if (file_put_contents($filePath, $dompdf->output())) {
        return $filePath;
    } 

    error_log("attempted to write file, failed");
    return false;
}


function giveInvoiceFileToUser(string $filePath) {
    // Set appropriate headers for file download
    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream'); // Generic binary file type
    header('Content-Disposition: attachment; filename="' . basename($filePath) . '"'); // Force download with original filename
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Content-Length: ' . filesize($filePath)); // Set the file size

    // Clear output buffer and flush system output buffer
    ob_clean();
    flush();

    // Read the file and output its content to the browser
    readfile($filePath);
    exit;
}


//displays a partCard for a user-custom part 
function display_customerOrderedPartCard(object $pdo, array $part, array $cartDetails, string $type='web') {

    $qty = intval($cartDetails['qty']);
    $unitPrice = floatval($cartDetails['unitPrice']);
    $status = $cartDetails['status'];

    //get the part details
    $part_id = 'OC'.$part['id'];
    $profileID = $part['ordered_profile_id'];
    $profileDB = get_orderedProfile($pdo, $profileID);
    $profile = createProfile($profileDB['originalSVGstring'], $profileDB['vectorizedSVGstring'], $profileDB['axisString'], $profileDB['originalUnits']);
    $materialDetails = explode(';', $part["PB_material"]);
    $material = $materialDetails[0];
    $units = htmlspecialchars($profileDB['originalUnits']);
    $partName = $part['part_name'];
    $gearDetails = explode(';', $part["PB_gearDetails"]);
    $numGears = sizeof($gearDetails) -1;

    $sf = 1; if($units == "mm") { $sf = 25.4; }
    $OD = (float)number_format(($profile["OD"] * $sf),3,'.',''); 
    $length = (float)number_format(($profile["length"] * $sf),3,'.','');            
    
    //assemble part paragraph
    $partP = htmlspecialchars($material) . '<br>' . $OD . $units . ' OD × ' . $length . $units . ' Length';
    if ($numGears > 0) { 
        $partP = $partP . '<br>' . $numGears . ' Gear';
        if($numGears != 1) { $partP = $partP . 's'; }
    }
    //prop65 warning
    $stockMaterial = pickMaterial($pdo, $material, 0.9);
    $materialLimits = getMaterialLimitsByID($pdo, $stockMaterial['materialLimits_id']);
    if ($materialLimits['prop65'] !== null) {
        $partP .= '<br><a class="blueLink" href="https://www.p65warnings.ca.gov/" target="_blank">Prop 65 Warning - '.$materialLimits['prop65abbreviated'].'</a>';
    }

    $totalPrice = number_format(($qty * $unitPrice),2,'.','');

    //display it as a card
    $html = '<div class="partCard">
            <div class="thumbnail">
                <svg id="partThumbnailSVG_'.$part_id.'" xmlns="http://www.w3.org/2000/svg">
                    <path d="' . htmlspecialchars($profile['originalSVGstring']) . '" fill="#BBB" stroke="#000" transform="scale(1, -1)"/>
                    <path d="' . htmlspecialchars($profile['originalSVGstring']) . '" fill="#BBB" stroke="#000" transform="scale(-1, -1)"/>
                </svg>
                <p id="partGearDetails_'.$part_id.'" style="display:none">' . htmlspecialchars($part["PB_gearDetails"]) . '</p>
                <p id="partProfileUnits_'.$part_id.'" style="display:none">' . $units . '</p>
            </div>
            <script>addGearsToThumbnail("'.$part_id.'");</script>
        

            <div>
                <h4>' . htmlspecialchars($partName) . '</h4>
                <p class="reviewInfo">Part number UC' . $part['parts_id'] . '-' . $part_id . '</p>
                <p class="reviewInfo">' . $partP . '</p>
            </div>


            <div class="addToCart">
                <p>Qty: '.$qty.'</p>
                <p>Each: $'.$unitPrice.'</p>
                <p>Total: $'.$totalPrice.'</p>
                <p>Status: '.$status.'</p>
            </div>
        </div>';

    if(($type == 'invoice') || ($type == 'invoicePDF')) {

        $generator = new GearSVGGenerator();
        $thumbnailSVG = '<svg class="thumbnail" id="partThumbnailSVG_'.$part_id.'" xmlns="http://www.w3.org/2000/svg">
                    <path d="' . htmlspecialchars($profile['originalSVGstring']) . '" fill="#BBB" stroke="#000" transform="scale(1, -1)"/>
                    <path d="' . htmlspecialchars($profile['originalSVGstring']) . '" fill="#BBB" stroke="#000" transform="scale(-1, -1)"/>
                </svg>';
        $modifiedSVG = $generator->addGearsToThumbnail($thumbnailSVG, $part["PB_gearDetails"], $profileDB['originalUnits']);
        $thumbnailLine = $modifiedSVG;
        if($type == 'invoicePDF') { $thumbnailLine = '<img src="'.svgToPNG($modifiedSVG).'" alt="part thumbnail" style="width: 150px; height: 150px;">'; }

        $html = '<td>'.$thumbnailLine.'</td>
            <td><p class="reviewInfo">UC' . $part['parts_id'] . '-' . $part_id . '</p></td>
            <td><h4>' . htmlspecialchars($partName) . '</h4>
                <p class="reviewInfo">' . $partP . '</p></td>
            <td>'.$qty.'</td>
            <td class="text-right">$'.number_format($unitPrice,2,'.','').'</td>
            <td class="text-right"><b>$'.$totalPrice.'</b></td>';
    }

    return $html;
}

function display_customerOrderedCouponCard(array $coupon, float $couponDiscount, string $type='web') {

    if(!$coupon) { return; }
    
    //display it as a card
    $html = '<div class="partCard">
            <div>
                <h4>Coupon Code</h4>
                <p class="reviewInfo">' . $coupon['coupon_code'] . '</p>
            </div>
            <div class="addToCart">
                <p>Total: $'.number_format(($couponDiscount),2,'.','').'</p>
            </div>
        </div>';

    if($type == 'invoice') {
        $html = '<td></td>
            <td><p class="reviewInfo">' . $coupon['coupon_code'] . '</p></td>
            <td>Coupon Code</td>
            <td><p>1</p></td>
            <td class="text-right">$'.number_format(($couponDiscount),2,'.','').'</td>
            <td class="text-right"><b>$'.number_format(($couponDiscount),2,'.','').'</b></td>';
    }

    return $html;
}

function sendConfirmationEmail(object $pdo, array $order, string $invoiceFilePath) {
    $stripeInfo = json_decode($order['stripe_details'], true);
    $toEmail = $stripeInfo['email'] ?? get_user_email($pdo, intval($order['user_id']));
    $attachments = array($invoiceFilePath);

    $content = $html = '<!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>CogChamp Invoice #INV' . $order['id'] . '</title>
        <style>'.getInvoiceStyles().'</style>
    </head>
    <body>
        <div class="invoice-container">
            <div class="invoice-header">
                <a href="cogchamp.org" target="_blank"><img src="https://cogchamp.org/resources/logos/CogChampLogoBlack.png" alt="logo"></a>
            </div>
            <h1>Thank you for your order!</h1>
            <p>Order# INV' . $order['id'] . '</p>
            <p><br>We received your order and our machines are gearing up to make it! We\'ll reach out if we have any questions about your parts.</p>
            <p><br>Thank you!</p>
            <p><br>CogChamp<br><a href="mailto:support@cogchamp.org" target="_blank">support@cogchamp.org</a></p>
        </div>
    </body>
    </html>';


    sendEmail($toEmail, 
        "no-reply@cogchamp.org", 
        "CogChamp",  
        "Your CogChamp Order Confirmation", 
        $content, 
        $attachments);
}


function calcShipping() {

    if ($_SESSION['totalMerchandise']-$_SESSION['totalDiscounts'] < 0.001) {
        return 0.0;
    } 

    //using fedexAPI - this is pretty slow and unreliable. 
    //$packages = packages($_SESSION['totalShippingWeight'], $_SESSION['totalShippingVolume']);
    //$estimatedShipping = getFedexRates($packages)['total_charge'];
    //return $estimatedShipping;

    //using easier model of $25 for orders under $50, else free shipping
    if ($_SESSION['totalMerchandise']-$_SESSION['totalDiscounts'] >= 50.0) {
        return 0.0;
    } else {
        return 25.0;
    }
    
}

function packages(float $weight, float $volume) {

    //boxes - keep these ordered from smallest volume to largest
    $boxes = [['L'=>4.0, 'W'=>4.0, 'H'=>4.0, 'volume'=>64.0, 'weight'=>0.12],
              ['L'=>10.0, 'W'=>6.0, 'H'=>4.0, 'volume'=>240.0, 'weight'=>0.32],
              ['L'=>12.0, 'W'=>8.0, 'H'=>8.0, 'volume'=>768.0, 'weight'=>0.6]];

    $totalVolumeLeftToPack = $volume;
    $density = $weight / $volume;       //a more sophisticated function would pack each item, but it's a little simpler to assume the whole order is homogenous and divisible
    $packages = [];

    while ($totalVolumeLeftToPack > 0) {
        foreach($boxes as $box) {
            if ($box['volume'] > $totalVolumeLeftToPack) {
                $packages[] = [
                    'weight' => $box['weight'] + $totalVolumeLeftToPack * $density,
                    'weight_unit' => 'LB',
                    'length' => $box['L'],
                    'width' => $box['W'],
                    'height' => $box['H'],
                    'dimension_unit' => 'IN'
                ];
                $totalVolumeLeftToPack -= $box['volume'];
                break;
            }
        }
        if($totalVolumeLeftToPack > 0) {
            //fill up the biggest box and go again
            $box = $boxes[sizeof($boxes)-1];
            $packages[] = [
                'weight' => $box['weight'] + $box['volume'] * $density,
                'weight_unit' => 'LB',
                'length' => $box['L'],
                'width' => $box['W'],
                'height' => $box['H'],
                'dimension_unit' => 'IN'
            ];
            $totalVolumeLeftToPack -= $box['volume'];
        }
    }
    return $packages;
}

function getFedexRates(array $packages) {
    $env = require dirname(dirname(__DIR__))."/config/env.php";
    
    // Initialize FedEx API
    $fedex = new FedExAPI(
        $env['FEDEX_API_KEY'],
        $env['FEDEX_SECRET_KEY'],
        $env['FEDEX_ACCOUNT_NUMBER'],
        false // Set to true for production
    );
    $cache = new FedExRateCache();


    $shipment = [
        'origin_zip' => '92029',
        'origin_country' => 'US',
        'dest_zip' => '10019',
        'dest_country' => 'US',
        'is_residential' => true,
        'packages' => $packages
    ];

    $cacheKey = $cache->generateCacheKey($shipment);
    // Try to get from cache first
    $cache->clearExpired();
    $rates = $cache->get($cacheKey);

    if($rates == null) {
        //get fresh estimate from fedex if not cached
        try {
            $ratesResponse = $fedex->getRates($shipment);
            $rates = $fedex->parseRates($ratesResponse);
            $cache->set($cacheKey, $rates);            
        } catch (Exception $e) {
            echo "Error: " . $e->getMessage();
        }
    }

    $minCost = 10000.0;     //for 10Gs I'll deliver it personally
    $cheapestRate = null;
    foreach($rates as $rate) {
        if($rate['total_charge'] < $minCost) {
            $minCost = $rate['total_charge'];
            $cheapestRate = $rate;
        }
    }
    return $cheapestRate;

}
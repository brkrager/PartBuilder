<?php

declare(strict_types=1);
require_once $_SERVER['DOCUMENT_ROOT'].'/includes/config_session.inc.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/customer/customer_contr.php';


function display_cart() {
    
    if(!isset($_SESSION['user_id'])) { return; }
    require $_SERVER['DOCUMENT_ROOT'].'/includes/databaseHandler.inc.php';

    $totalMerchandise = 0;
    $totalShippingWeight = 0;   //lbs
    $totalShippingVolume = 0;   //cuin
    $shipDate = new Datetime('today');
    $cartArray = [];        //this array will freeze the prices when the user clicks CHECKOUT. does not get saved in user database like 'cart' does
    $couponIndices = [];
    copyDBcartToSession();
    $cart = $_SESSION['cart'];

    for($i=0; $i<sizeof($cart); $i++) {

        //user custom parts
        if (preg_match('/UC/i', $cart[$i]['partID'])) {
            $CA = display_partCard($pdo, get_part($pdo, itemID($cart[$i]['partID'])), 'cart', intVal($cart[$i]['qty']));
            echo $CA['html'];
            $cartArray[] = $CA['cartArray'];
            $totalMerchandise += $CA['cartArray']['unitPrice'] * $CA['cartArray']['qty'];
            $totalShippingWeight += $CA['cartArray']['shipWeight'] * $CA['cartArray']['qty'];
            $totalShippingVolume += $CA['cartArray']['shipVolume'] * $CA['cartArray']['qty'];
            if($CA['cartArray']['shipDate'] > $shipDate) { $shipDate = $CA['cartArray']['shipDate']; }
        }

        //market items
        //coupon codes
        else if (preg_match('/CC/i', $cart[$i]['partID'])) {
            $couponIndices[] = $i;
        }
    }


    //calculate coupon discount
    $discount = 0.0;
    for($j=0; $j<sizeof($couponIndices); $j++) {
        $couponID = $cart[$couponIndices[$j]]['partID'];
        $coupon = get_coupon_code_byID($pdo, itemID($couponID));
        $couponDiscount = getCouponDiscount($coupon, $totalMerchandise);
        if ($totalMerchandise - $discount - $couponDiscount < 0.0 ) {
            $couponDiscount = $totalMerchandise - $discount;
        } 
        $discount += $couponDiscount;
        $cartArray[] = display_couponCard($coupon, floatVal(-$couponDiscount));
    }
    
    if (sizeof($cart) < 1) {
        echo '<br><br><h3>Your cart is empty</h3>';
    }

    $_SESSION['totalMerchandise'] = $totalMerchandise;
    $_SESSION['totalShippingWeight'] = $totalShippingWeight;
    $_SESSION['totalShippingVolume'] = $totalShippingVolume;
    $_SESSION['totalDiscounts'] = $discount;
    $_SESSION['orderArray'] = $cartArray;
    $_SESSION['estimatedShipDate'] = $shipDate;

}

function display_parts() {
    
    if(!isset($_SESSION['user_id'])) { return; }
    require $_SERVER['DOCUMENT_ROOT'].'/includes/databaseHandler.inc.php';
    $parts = get_allParts($pdo, intVal($_SESSION['user_id']));

    echo '<h1>My Parts</h1>';

    for($i=0; $i<sizeof($parts); $i++) {
        echo display_partCard($pdo, $parts[$i], 'partsList', 1)['html'];
    }

    //delete part modal
    echo '<div id="partDeleteModal" class="modal">
        <div class="modalContent">
            <form method="POST" action="/customer/updateParts.php">
                <p>Are you sure you want to permanently delete this part from your account?<br>This will also remove any matching items from your cart.</p>
                <input type="hidden" id="deleteModalPartID" name="deleteModalPartID">
                <div>
                    <button type="button" onclick="hidePartDeleteModal();">Cancel</button>
                    <button type="submit" name="deletePart">Delete</button>
                </div>
            </form>
        </div>
    </div>';

    //added to cart modal
    include $_SERVER['DOCUMENT_ROOT']."/addedToCartModal.php";

}

function display_orders() {

    if(!isset($_SESSION['user_id'])) { return; }
    require $_SERVER['DOCUMENT_ROOT'].'/includes/databaseHandler.inc.php';
    $orders = get_ordersByUserID($pdo, intVal($_SESSION['user_id']));

    echo '<h1>Order History</h1>
            <div class="accordion">';

    for($i=0; $i<sizeof($orders); $i++) {
        display_order($pdo, $orders[$i]);
    }

    echo '</div>';
}

function display_order(object $pdo, array $order) {
    $cart = json_decode($order['order_contents'], true); 
    $placedDate = new DateTime($order['date_placed'], new DateTimeZone('UTC'));
    $placedDate->setTimezone(new DateTimeZone('America/Los_Angeles'));
    $orderTotal = $order['merchandise_total'] + $order['shipping_total'] + $order['tax_total'] - $order['discount_total'];
            
    echo '<div class="accordionExpansion" style="background-color:#DDD">
            <div>
                <div class="expandingSpans">
                    <span>Order ORD'.$order['id'].' <b>'.htmlspecialchars($order['user_order_number']).'</b></span>
                    <span>Status: '.$order['production_status'].'</span>
                </div>
                <div class="expandingSpans">
                    <span>Placed on <b>'.$placedDate->format('M d, Y g:iA').'</b></span>
                    <span>Order Total: <b>$'.number_format(($orderTotal),2,'.','').'</b></span>
                </div>
                <div class="rightSpans">
                    <a type="submit" class="blueLinkButton" href="/customer/invoice.php?invoiceID='.$order['id'].'"><b>INVOICE</b></a>
                    <span><b> | </b></span>
                    <button type="submit" class="blueLinkButton" name="trackOrder_'.$order['id'].'"><b>TRACK</b></button>
                </div>
            </div>
            <div>';

    for($j=0; $j<sizeof($cart); $j++) {

        //user custom parts
        if (preg_match('/UC/i', $cart[$j]['partID'])) {
            $part = get_orderedPart($pdo, intval($cart[$j]['ordered_partID']));
            echo display_customerOrderedPartCard($pdo, $part, $cart[$j]);
        }

        //market items
        //coupon codes
        else if (preg_match('/CC/i', $cart[$j]['partID'])) {
            $coupon = get_coupon_code_byID($pdo, itemID($cart[$j]['partID']));
            echo display_customerOrderedCouponCard($coupon, floatVal($cart[$j]['unitPrice']));
        }
    }
            
    echo '</div></div>';
}

//displays a partCard for a user-custom part 
//can be used in the cart section or the part section (they look similar)
//returns a cart array containing the partID, qty, unitPrice (at that qty), and lead time
function display_partCard(object $pdo, array $part, string $groupName, int $qty) {

    //get the part details
    $part_id = 'UC'.$part['id'];
    $profileID = $part['profile_id'];
    $profileDB = get_profile($pdo, $profileID);
    $profile = createProfile($profileDB['originalSVGstring'], $profileDB['vectorizedSVGstring'], $profileDB['axisString'], $profileDB['originalUnits']);
    $materialDetails = explode(';', $part["PB_material"]);
    $material = $materialDetails[0];
    $units = htmlspecialchars($profile["originalUnits"]);
    $partName = $part['part_name'];
    $gearDetails = explode(';', $part["PB_gearDetails"]);
    $numGears = sizeof($gearDetails) -1;

    $sf = 1; if($units == "mm") { $sf = 25.4; }
    $OD = (float)number_format(($profile["OD"] * $sf),3,'.',''); 
    $length = (float)number_format(($profile["length"] * $sf),3,'.','');            
    
    //assemble part paragraph
    $partP = htmlspecialchars($material) . '<br>' . $OD . $units . ' OD &times ' . $length . $units . ' Length';
    if ($numGears > 0) { 
        $partP = $partP . '<br>' . $numGears . ' Gear';
        if($numGears != 1) { $partP = $partP . 's'; }
    }

    $action = "/customer/updateCart.php";
    $deleteAction = 'type="submit"';
    if($groupName == "partsList") {
        $action = "/customer/updateParts.php";
        $deleteAction = 'type="button" onclick="showPartDeleteModal(\''.$part_id.'\')"';
    }

    //get pricing information
    $globals = getGlobals($pdo);
    $stockMaterial = pickMaterial($pdo, $material, $profile["OD"]);
    $materialLimits = getMaterialLimitsByID($pdo, $stockMaterial['materialLimits_id']);
    $machine = getBestMachineForMaterial($pdo, $stockMaterial['materialType']);
    $pricingConstants = pricingConstants($globals, $profile, $part, $stockMaterial, $materialLimits, $machine, $part["PB_gearDetails"]);
    $price = priceAndShipDate($pricingConstants, intval($qty));
    $unitPrice = number_format($price['priceEach'],2,'.','');
    $totalPrice = number_format($price['priceTotal'],2,'.','');
    $shipDate = $price['shipDate'];
    $cartArray = array('partID'=> $part_id, 'qty' => $qty, 'unitPrice' => $unitPrice, 'shipDate'=>$shipDate, 'shipWeight'=>$pricingConstants['shippingWeight'], 'shipVolume'=>$pricingConstants['shippingVolume']);

    //add prop65 link to part paragraph
    if ($materialLimits['prop65'] !== null) {
        $partP .= '<br><a class="blueLink" href="https://www.p65warnings.ca.gov/" target="_blank">Prop 65 Warning - '.$materialLimits['prop65abbreviated'].'</a>';
    }

    //display it as a card
    $html = '';
    $html .= '<div class="partCard">
         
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
                <p class="reviewInfo">' . $partP . '</p>
                <div class="spacedCenteredDiv">
                    <form method="POST" action="'.$action.'">';
            if($groupName == "partsList") {
                $html .= '<button type="submit" class="blueLinkButton" name="editPart_'.$part_id.'">EDIT</button>';        //edit button only in partslist
            }
                $html .= '<button '.$deleteAction.' class="redLinkButton" name="cartDelete_'.$part_id.'">DELETE</button>
                    </form>
                </div>
            </div>


            <div class="addToCart">';
        if($groupName == "partsList") { 
            $html .= '<p id="partsA_'.$part_id.'" style="display:none">'.$price['perPart'].'</p>
                    <p id="partsB_'.$part_id.'" style="display:none">'.$price['oneTime'].'</p>
                    <label for="partQty_'.$part_id.'">Quantity</label>
                    <input type="number" class="qtyInput" id="partQty_'.$part_id.'" min="1" step="1" value="'.$qty.'" onchange="updatePricingQty(\''.$part_id.'\');">
                    <p id="unitPrice_'.$part_id.'">Each: $'.$unitPrice.'</p>
                    <p id="totalPrice_'.$part_id.'">Total: $'.$totalPrice.'</p>
                    <form method="POST" action="'.$action.'">
                        <input type="hidden" class="qtyInput" id="cartQty_'.$part_id.'" name="cartQty_'.$part_id.'" min="1" step="1" value="'.$qty.'">
                        <button name="addToCart_'.$part_id.'">ADD TO CART</button>
                    </form>';
        }  else if($groupName == "cart") {
            $html .= '<form method="POST" action="'.$action.'">
                        <p id="partsA_'.$part_id.'" style="display:none">'.$price['perPart'].'</p>
                        <p id="partsB_'.$part_id.'" style="display:none">'.$price['oneTime'].'</p>
                        <label for="cartQty_'.$part_id.'">Quantity</label>
                        <input type="number" class="qtyInput" id="cartQty_'.$part_id.'" name="cartQty_'.$part_id.'" min="1" step="1" value="'.$qty.'">
                        <p id="unitPrice_'.$part_id.'">Each: $'.$unitPrice.'</p>
                        <p id="totalPrice_'.$part_id.'">Total: $'.$totalPrice.'</p>
                        <button type="submit" class="blueLinkButton">UPDATE</button>
                    </form>';
        }   
        $html .= '</div>
        </div>';
    
    return array('cartArray' => $cartArray, 'html'=> $html);
}

//displays a Card for a coupon code 
//can be used in the cart section
//returns a cart array containing the partID, qty (will be 1), discountAmount(will be negative), and lead time (will be 0)
function display_couponCard(array $coupon, float $couponDiscount) {

    if(!$coupon) { return []; }
    $couponID = 'CC'.$coupon['id'];
    $shipDate = new Datetime('today');
    $cartArray = array('partID'=> $couponID, 'qty' => 1, 'unitPrice' => $couponDiscount, 'shipDate' => $shipDate, 'shipWeight'=>0.0, 'shipVolume'=>0.0);
    
    //display it as a card
    echo '<div class="partCard">
         
            <div>
                <h4>Coupon Code</h4>
                <p class="reviewInfo">' . $coupon['coupon_code'] . '</p>
            </div>

            <div>
                <form method="POST" action="/customer/updateCart.php">
                    <button class="redLinkButton" name="cartDelete_'.$couponID.'">DELETE</button>
                </form>
            </div>

            <div class="addToCart">
                <p>Total: $'.number_format(($couponDiscount),2,'.','').'</p>
            </div>


        </div>';

    return $cartArray;
}

function cart_getQtyFromId(string $partID) {
    if (!isset($_SESSION['cart'])) { return 0; }
    $cart = $_SESSION['cart'];
    for($i=0; $i<sizeof($cart); $i++) {
        if ($cart[$i]['partID'] == $partID) {
            return $cart[$i]['qty'];
        }
    }
    return 0;
}

function cartSummary() {
    
    $emptyCart = false;
    if(!isset($_SESSION['cart'])) { $emptyCart = true; }
    else if(sizeof($_SESSION['cart']) < 1) { $emptyCart = true; }
    if ($emptyCart) { return; }

    /********************* Price Calculation *********************************/
    $totalMerchDisc = $_SESSION['totalMerchandise']-$_SESSION['totalDiscounts'];

    $estimatedShipping = calcShipping();

    $estimatedTax = round(($totalMerchDisc+$estimatedShipping) * 0.0775, 2);

    $total = $totalMerchDisc + $estimatedShipping + $estimatedTax;
    /********************* Price Calculation *********************************/

    $estimatedShipDate = $_SESSION['estimatedShipDate']->format('Y M d');
    $_SESSION['estimatedShipping'] = $estimatedShipping;
    $_SESSION['estimatedTax'] = $estimatedTax;

    $orderName = ""; if(isset($_SESSION['orderName'])) { $orderName = $_SESSION['orderName']; }

    echo '<div class="partCard">
            <div class="cartSummary">
            <h3>Summary</h3>
                <div class="priceDisplay">
                    <span>Merchandise</span>
                    <span>$'.number_format(($_SESSION['totalMerchandise']),2,'.','').'</span>
                </div>';
    if ($_SESSION['totalDiscounts'] > 0.001) {
        echo   '<div class="priceDisplay">
                    <span>Discounts</span>
                    <span>$'.number_format((-$_SESSION['totalDiscounts']),2,'.','').'</span>
                </div>';
    }
        echo   '<div class="priceDisplay">
                    <span>Shipping</span>
                    <span>$'.number_format(($estimatedShipping),2,'.','').'</span>
                </div>
                <div class="priceDisplay">
                    <span>Tax</span>
                    <span>$'.number_format(($estimatedTax),2,'.','').'</span>
                </div>
                <div class="priceDisplay">
                    <span><b>Total</b></span>
                    <span><b>$'.number_format(($total),2,'.','').'</b></span>
                </div>
                <hr>
                <div class="priceDisplay">
                    <span><b>Est. Ship Date</b></span>
                    <span><b>'.$estimatedShipDate.'</b></span>
                </div>
                <hr>
                <form method="POST" action="/customer/updateCart.php">
                    <label for="couponCode">Coupon Code</label>
                    <input type="text" id="couponCode" name="couponCode">
                    <button type="submit" class="blueLinkButton" name="applyCouponCode">APPLY</button>
                </form>
                <hr>
                <form method="POST" action="/customer/updateCart.php">
                    <label for="orderName">Order Name (Optional)</label>
                    <input type="text" id="orderName" name="orderName" value="'.$orderName.'">
                    <button type="submit" name="checkoutButton">SECURE CHECKOUT<br>(Coming Soon)</button>
                </form>
            </div>
        </div>';

        //display modal when a coupon code is entered
    if (isset($_SESSION['couponError'])) {

        echo '<div id="couponModal" class="modal" style="display:flex">
                <div class="modalContent">
                    <div>
                        <p>'.$_SESSION['couponError'].'</p>
                        <button onclick="hideCouponModal();">Dismiss</button>
                    </div>
                </div>
            </div>
            <script>
                function hideCouponModal() {
                    document.getElementById("couponModal").style = "display:none";
                }
            </script>';
        unset($_SESSION['couponError']);
    }
}



function display_checkoutErrors() {
    if (isset($_SESSION['checkoutErrors'])) {

        $errors = $_SESSION['checkoutErrors'];
        $html = '<div class="redErrors">';
        foreach ($errors as $error) {
            $html .= '<p>' . $error . '</p>';
        }
        $html .= '</div>';

        echo $html;
        unset($_SESSION['checkoutErrors']);
    }
}

function display_orderConfirmation() {

    if (isset($_SESSION['confirmationErrors'])) {

        $errors = $_SESSION['confirmationErrors'];
        $html = '<div class="redErrors">';
        foreach ($errors as $error) {
            $html .= '<p>' . $error . '</p>';
        }
        $html .= '</div>';

        echo $html;
        unset($_SESSION['confirmationErrors']);
    } else {

        require $_SERVER['DOCUMENT_ROOT'].'/includes/databaseHandler.inc.php';
        $orderID = intval($_SESSION['orderID']);
        $order = get_orderByOrderID($pdo, $orderID);
        
        if($order['production_status'] != "awaiting payment") {
            echo '<h1> Thank you for your order!</h1>
                    <p>Your payment has been processed successfully.</p>
                <h3> ORDER DETAILS </h3>';
            display_order($pdo, $order);
        } else {
            echo '<p>Waiting on payment gateway to confirm payment. Please refresh this page.</p>';
        }
    }
}

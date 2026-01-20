<?php

declare(strict_types=1);

function get_cart(object $pdo, int $user_id) {

    $query = "SELECT cart FROM users WHERE id = :id;";      //prepare SQL code
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(":id", $user_id);
    $stmt->execute();

    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['cart'];
}

function set_cart(object $pdo, int $user_id, array $cart) {
    $query = "UPDATE users SET cart=:cart WHERE id=:id;";      //prepare SQL code
    $stmt = $pdo->prepare($query);
    $flatCart = json_encode($cart);
    $stmt->bindParam(":cart", $flatCart);
    $stmt->bindParam(":id", $user_id);
    $stmt->execute();
}

function get_user_email(object $pdo, int $user_id) {

    $query = "SELECT email FROM users WHERE id = :id;";      //prepare SQL code
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(":id", $user_id);
    $stmt->execute();

    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['email'];
}

function get_profile(object $pdo, int $profile_id) {
    $query = "SELECT * FROM PB_profiles WHERE id = :id;";      //prepare SQL code
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(":id", $profile_id);
    $stmt->execute();

    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result;
}

function get_part(object $pdo, int $part_id) {
    $query = "SELECT * FROM parts WHERE id = :id;";      //prepare SQL code
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(":id", $part_id);
    $stmt->execute();

    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result;
}

function get_allParts(object $pdo, int $user_id, int $qty=0) {

    if($qty == 0) {
        $query = "SELECT * FROM parts WHERE users_id = :id ORDER BY created_at DESC;";
        $stmt = $pdo->prepare($query);
    } else {
        $query = "SELECT * FROM parts WHERE users_id = :id ORDER BY created_at DESC LIMIT :qty;";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(":qty", $qty, PDO::PARAM_INT);
    }
    
    $stmt->bindParam(":id", $user_id);
    $stmt->execute();

    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    return $result;
}

function delete_part(object $pdo, int $part_id) {
    $query = "DELETE FROM parts WHERE id = :id;";      //prepare SQL code
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(":id", $part_id);
    $stmt->execute();
}

function get_coupon_code(object $pdo, string $couponCode) {
    $query = "SELECT * FROM coupons WHERE coupon_code = :couponCode;";      //prepare SQL code
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(":couponCode", $couponCode);
    $stmt->execute();

    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result;
}
function get_coupon_code_byID(object $pdo, int $id) {
    $query = "SELECT * FROM coupons WHERE id = :id;";      //prepare SQL code
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(":id", $id);
    $stmt->execute();

    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result;
}

function get_coupon_user_redeptions(object $pdo, int $couponID, int $userID) {
    $query = "SELECT times_used FROM coupon_redemptions WHERE coupon_id = :couponID AND user_id = :userID LIMIT 1;";
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(":couponID", $couponID);
    $stmt->bindParam(":userID", $userID);
    $stmt->execute();

    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    if(!$result) { return 0; }
    return $result['times_used'];
}

function use_coupon(object $pdo, int $couponID, int $userID) {

    //update times_redeemed in coupon database
    $query = "UPDATE coupons SET times_redeemed=times_redeemed+1 WHERE id=:couponID;";      //prepare SQL code
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(":couponID", $couponID);
    $stmt->execute();

    //check if this user has used this coupon before in coupon_redemptions
    $timesRedeemed = get_coupon_user_redeptions($pdo, intval($couponID), $userID);
    if($timesRedeemed > 0) {
        //if so, update times_used
        $query = "UPDATE coupon_redemptions SET times_used=times_used+1 WHERE coupon_id=:couponID AND user_id = :userID LIMIT 1;";      //prepare SQL code
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(":couponID", $couponID);
        $stmt->bindParam(":userID", $userID);
        $stmt->execute();
    } else {
        //if not, create entry in coupon_redemptions
        $query = "INSERT INTO coupon_redemptions (coupon_id, user_id) VALUES (:couponID, :userID);";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(":couponID", $couponID);
        $stmt->bindParam(":userID", $userID);
        $stmt->execute();
    }
}

function set_coupon_status(object $pdo, int $couponID, string $status) {

    //update times_redeemed in coupon database
    $query = "UPDATE coupons SET coupon_status=:coupon_status WHERE id=:couponID;";      //prepare SQL code
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(":couponID", $couponID);
    $stmt->bindParam(":coupon_status", $status);
    $stmt->execute();


}

//copies the PB_profile entry and makes a new entry in ordered_profiles as an uneditable snapshot
//returns the id of the ordered profile
function order_profile(object $pdo, array $PB_profile) {
    $query = "INSERT INTO ordered_profiles (users_id, PB_profileType, templateValues, originalSVGstring, vectorizedSVGstring, originalUnits, axisString, PB_profile_id) 
                VALUES (:users_id, :PB_profileType, :templateValues, :originalSVGstring, :vectorizedSVGstring, :originalUnits, :axisString, :PB_profile_id);";
    $stmt = $pdo->prepare($query);

    $stmt->bindParam(":users_id", $PB_profile['users_id']);
    $stmt->bindParam(":PB_profileType", $PB_profile['PB_profileType']);
    $stmt->bindParam(":templateValues", $PB_profile['templateValues']);
    $stmt->bindParam(":originalSVGstring", $PB_profile['originalSVGstring']);
    $stmt->bindParam(":vectorizedSVGstring", $PB_profile['vectorizedSVGstring']);
    $stmt->bindParam(":originalUnits", $PB_profile['originalUnits']);
    $stmt->bindParam(":axisString", $PB_profile['axisString']);
    $stmt->bindParam(":PB_profile_id", $PB_profile['id']);
    $stmt->execute();
    $profileID = $pdo->lastInsertId();
    return $profileID;
}

//copies the part entry and makes a new entry in ordered_parts as an uneditable snapshot
//returns the id of the ordered part
function order_part(object $pdo, array $part, int $ordered_profileID) {
    $query = "INSERT INTO ordered_parts (users_id, part_name, ordered_profile_id, PB_material, PB_gearDetails, profileUnits, parts_id) 
                VALUES (:users_id, :part_name, :ordered_profile_id, :PB_material, :PB_gearDetails, :profileUnits, :parts_id);";
    $stmt = $pdo->prepare($query);

    $stmt->bindParam(":users_id", $part['users_id']);
    $stmt->bindParam(":part_name", $part['part_name']);
    $stmt->bindParam(":ordered_profile_id", $ordered_profileID);
    $stmt->bindParam(":PB_material", $part['PB_material']);
    $stmt->bindParam(":PB_gearDetails", $part['PB_gearDetails']);
    $stmt->bindParam(":profileUnits", $part['profileUnits']);
    $stmt->bindParam(":parts_id", $part['id']);
    $stmt->execute();
    $partID = $pdo->lastInsertId();
    return $partID;
}


function create_order(object $pdo, string $orderContent) {
    $query = "INSERT INTO orders (user_id, 
                                    estimated_ship_date, 
                                    user_order_number, 
                                    order_contents, 
                                    merchandise_total, 
                                    discount_total, 
                                    tax_total, 
                                    shipping_total) 
                            VALUES (:user_id, 
                                    :estimated_ship_date, 
                                    :user_order_number, 
                                    :order_contents, 
                                    :merchandise_total, 
                                    :discount_total, 
                                    :tax_total, 
                                    :shipping_total);";
    $stmt = $pdo->prepare($query);
    $shipDate = $_SESSION['estimatedShipDate']->format('Y-m-d');

    $stmt->bindParam(":user_id", $_SESSION['user_id']);
    $stmt->bindParam(":estimated_ship_date", $shipDate);
    $stmt->bindParam(":user_order_number", $_SESSION['orderName']);
    $stmt->bindParam(":order_contents", $orderContent);
    $stmt->bindParam(":merchandise_total", $_SESSION['totalMerchandise']);
    $stmt->bindParam(":discount_total", $_SESSION['totalDiscounts']);
    $stmt->bindParam(":tax_total", $_SESSION['estimatedTax']);
    $stmt->bindParam(":shipping_total", $_SESSION['estimatedShipping']);
    
    $stmt->execute();
    $orderID = $pdo->lastInsertId();
    return $orderID;
}

function modify_order_addStripeDetailsAndStatus(object $pdo, int $orderID, string $paymentStatus, string $stripeDetails) {

    if($paymentStatus == "paid") {
        $query = "UPDATE orders SET production_status='received', stripe_details=:stripe_details WHERE id=:id;";
    } else {
        $query = "UPDATE orders SET stripe_details=:stripe_details WHERE id=:id;";
    }

    $stmt = $pdo->prepare($query);
    $stmt->bindParam(":stripe_details", $stripeDetails);
    $stmt->bindParam(":id", $orderID);
    $stmt->execute();
}

function emptyCart(object $pdo, int $userID) {
    $_SESSION['cart'] = [];
    set_cart($pdo, $userID, $_SESSION['cart']);
}

function deleteUnpaidOrders(object $pdo, int $userID, int $paidOrderID) {
    $query = "DELETE FROM orders WHERE user_id = :user_id AND production_status = 'awaiting payment' AND id != :paid_order_id;";
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(":user_id", $userID);
    $stmt->bindParam(":paid_order_id", $paidOrderID);
    $stmt->execute();
}



function get_ordersByUserID(object $pdo, int $userID) {
    $query = "SELECT * FROM orders WHERE user_id = :user_id AND production_status != 'awaiting payment' ORDER BY date_placed DESC;";      //prepare SQL code
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(":user_id", $userID);
    $stmt->execute();

    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    return $result;
}

function get_orderByOrderID(object $pdo, int $orderID) {
    $query = "SELECT * FROM orders WHERE id = :id;";      //prepare SQL code
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(":id", $orderID);
    $stmt->execute();

    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result;
}

function get_orderedPart(object $pdo, int $orderedPartID) {
    $query = "SELECT * FROM ordered_parts WHERE id = :id;";      //prepare SQL code
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(":id", $orderedPartID);
    $stmt->execute();

    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result;
}

function get_orderedProfile(object $pdo, int $orderedProfileID) {
    $query = "SELECT * FROM ordered_profiles WHERE id = :id;";      //prepare SQL code
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(":id", $orderedProfileID);
    $stmt->execute();

    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result;
}
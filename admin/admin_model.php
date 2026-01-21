<?php

declare(strict_types=1);



function get_openOrders(object $pdo) {

    $query = "SELECT * FROM orders WHERE production_status != 'shipped' AND production_status != 'cancelled' AND production_status != 'awaiting payment' ORDER BY estimated_ship_date ASC;";      //prepare SQL code
    $stmt = $pdo->prepare($query);
    $stmt->execute();

    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    return $result;
}

function get_closedOrders(object $pdo, int $qty) {

    $query = "SELECT * FROM orders WHERE production_status = 'shipped' OR production_status = 'cancelled' ORDER BY shipped_date DESC LIMIT :qty;";      //prepare SQL code
    $stmt = $pdo->prepare($query);
    $stmt->bindValue(":qty", $qty, PDO::PARAM_INT);
    $stmt->execute();

    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    return $result;
}

function get_order(object $pdo, int $orderID) {
    $query = "SELECT * FROM orders WHERE id = :id;";      //prepare SQL code
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(":id", $orderID);
    $stmt->execute();

    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result;
}

function set_orderContents(object $pdo, int $orderID, string $orderContents) {
    $query = "UPDATE orders SET order_contents=:order_contents WHERE id=:id";
    $stmt = $pdo->prepare($query);

    $stmt->bindParam(":id", $orderID);
    $stmt->bindParam(":order_contents", $orderContents);
    $stmt->execute();
}

function set_orderStatus(object $pdo, int $orderID, string $status, string $addToHistory='') {
    // Build the history entry
    $historyEntry = date('Y-m-d H:i:s') . " status changed to " . $status . " " . $addToHistory . "\n";
    
    if($status == 'shipped') {
        $query = "UPDATE orders SET shipped_date=NOW(), production_status=:production_status, order_history=CONCAT(COALESCE(order_history, ''), :history_entry) WHERE id=:id;";
        //the CONCAT(COALESCE(order_history, '')) makes it append - MySQL devs skill issue
        $stmt = $pdo->prepare($query);
    } else {
        $query = "UPDATE orders SET production_status=:production_status, order_history=CONCAT(COALESCE(order_history, ''), :history_entry) WHERE id=:id;";
        $stmt = $pdo->prepare($query);
    }
    
    $stmt->bindParam(":id", $orderID);
    $stmt->bindParam(":production_status", $status);
    $stmt->bindParam(":history_entry", $historyEntry);
    $stmt->execute();
}

function set_machineBaxisXoffset(object $pdo, int $machineID, float $newBaxisXoffset) {
    $query = "UPDATE machines SET BaxisXoffset=:BaxisXoffset WHERE id=:id";
    $stmt = $pdo->prepare($query);

    $stmt->bindParam(":BaxisXoffset", $newBaxisXoffset);
    $stmt->bindParam(":id", $machineID);
    $stmt->execute();
}

function set_toolOffset(object $pdo, int $id, string $axis, float $newOffset) {

    switch($axis) {
        case "A": $query = "UPDATE tools SET offsetA=:newOffset WHERE id=:id"; break;
        case "B": $query = "UPDATE tools SET offsetB=:newOffset WHERE id=:id"; break;
        case "C": $query = "UPDATE tools SET offsetC=:newOffset WHERE id=:id"; break;
        case "X": $query = "UPDATE tools SET offsetX=:newOffset WHERE id=:id"; break;
        case "Y": $query = "UPDATE tools SET offsetY=:newOffset WHERE id=:id"; break;
        case "Z": $query = "UPDATE tools SET offsetZ=:newOffset WHERE id=:id"; break;
        default: return;
    }
    $stmt = $pdo->prepare($query);

    $stmt->bindParam(":newOffset", $newOffset);
    $stmt->bindParam(":id", $id);
    $stmt->execute();

}

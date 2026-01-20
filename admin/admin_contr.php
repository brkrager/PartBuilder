<?php

declare(strict_types=1);
require_once $_SERVER['DOCUMENT_ROOT'].'/admin/admin_model.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/customer/customer_contr.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/includes/partBuilder_contr.inc.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/includes/machineCal.inc.php';

function updateOrderPartStatus(object $pdo, int $orderID, string $orderedPartID, string $newStatus) {

    $order = get_order($pdo, $orderID);
    $cart = json_decode($order['order_contents'], true); 
    $orderedPartIDint = itemID($orderedPartID);
    $orderStarted = false;
    $orderComplete = true;
    
    for($i=0; $i<sizeof($cart); $i++) {
        //search for specific part status to change
        if($cart[$i]['ordered_partID'] == $orderedPartIDint) {
            $cart[$i]['status'] = $newStatus;
        }

        //track whole order status
        if($cart[$i]['status'] != 'received') {
            $orderStarted = true;       //if any parts are beyond received, the order will be 'in progress'
        }
        if($cart[$i]['status'] != 'complete') {
            $orderComplete = false;       //if any parts are incomplete, the order will be 'in progress'
        }

    }

    set_orderContents($pdo, $orderID, json_encode($cart));

    //update whole order status
    if($orderComplete) {
        set_orderStatus($pdo, $orderID, 'ready to ship');
    } else if ($orderStarted) {
        set_orderStatus($pdo, $orderID, 'in progress');
    } else {
        set_orderStatus($pdo, $orderID, 'received');
    }
}

function loadOrderedPartToPartBuilder(object $pdo, int $orderedPartID) {

    $part = get_orderedPart($pdo, $orderedPartID);
    $profile = get_orderedProfile($pdo, $part['ordered_profile_id']);

    //load details into session variables
    $_SESSION["PB_profileType"] = $profile['PB_profileType'];
    $_SESSION["PB_templateValues"] = $profile['templateValues'];
    $_SESSION["PB_material"] = $part['PB_material'];
    $_SESSION['PB_quantity'] = 1;
    $_SESSION["PB_gearDetails"] = $part['PB_gearDetails'];
    $_SESSION["PB_partName"] = $part['part_name'];
    $_SESSION["PB_mfgDetails"] = array('acetalMachineTime'=>0.0, 'requiredStickout'=>1.0, 'usedLength'=>1.0, 'toolChanges'=>4);
    $_SESSION["PB_currentTab"] = 3;             //TODO: change to last tab if more steps are ever created

    $templateValues = [];
    if(isset($_SESSION["PB_templateValues"])) { $templateValues = explode(';', $profile['templateValues']); }
    if(sizeof($templateValues) > 0) { $_SESSION["PB_templateName"] = $templateValues[0]; }

    //recalculate profile array
    $_SESSION['PB_profile'] = createProfile($profile['originalSVGstring'], $profile['vectorizedSVGstring'], $profile['axisString'], $profile['originalUnits']);

    //remake liveCenterDrill
    $materialDetails = explode(';', $part["PB_material"]);
    $material = $materialDetails[0];
    $stockMaterial = get_stockMaterialByNameAndDiameter($pdo, $material, $_SESSION['PB_profile']["OD"]);
    $machine = getBestMachineForMaterial($pdo, $stockMaterial['materialType']);
    $centerDrills = get_toolsByType($pdo, 'center drill', $machine['id']);
    $_SESSION['PB_liveCenterDrill'] = liveCenterDrillJSON($_SESSION['PB_profile'], $machine, $centerDrills);


}

function createCAMfile(object $pdo, string $orderedPartID, array $errors=[], string $overrideMaterial="none") {

    $part = [];
    $partID = '';
    if (itemType($orderedPartID) == 'OC') {
        $part = get_orderedPart($pdo, itemID($orderedPartID));
        if(!$part) { return; }
        $partID = 'UC'.$part['parts_id'];
    } else {
        return;
    }    

    $currentDate = new DateTime("now");
    $fileName = $partID . "-" . $orderedPartID . "_" . $currentDate->format('Y-m-d_H-i-s') . ".nc";
    if ($overrideMaterial != "none") {
        $fileName = strtoupper($overrideMaterial) . "_" . $fileName;
    }
    $folderPath = $_SERVER['DOCUMENT_ROOT']."/CAM_files";
    $filePath = $folderPath . "/" . $fileName;

    $profile = get_orderedProfile($pdo, $part['ordered_profile_id']);
    $fullProfile = createProfile($profile['originalSVGstring'], $profile['vectorizedSVGstring'], $profile['axisString'], $profile['originalUnits']);
    $fileContent = generateGcode($pdo, $part, $fullProfile, $partID . "-" . $orderedPartID, $errors, $overrideMaterial);


    //save the file to the server and let the user download it.
    if (file_put_contents($filePath, $fileContent)) {
        return $filePath;
    } 

    return false;

}

function createCALfile(object $pdo, string $calType, array $settings=[]) {

    $currentDate = new DateTime("now");
    $fileName = "CAL_" . $calType . "_" . $currentDate->format('Y-m-d_H-i-s') . ".nc";
    $folderPath = $_SERVER['DOCUMENT_ROOT']."/CAM_files";
    $filePath = $folderPath . "/" . $fileName;

    $fileContent = generateCalibrationGcode($pdo, $calType, $settings);

    //save the file to the server and let the user download it.
    if (file_put_contents($filePath, $fileContent)) {
        return $filePath;
    } 

    return false;
}

function giveFileToUser(string $filePath) {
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

function createCleanupFile(object $pdo, string $materialType, float $OD, float $distance) {

    $currentDate = new DateTime("now");
    $fileName = "Cleanup_" . $currentDate->format('Y-m-d_H-i-s') . ".nc";
    $folderPath = $_SERVER['DOCUMENT_ROOT']."/CAM_files";
    $filePath = $folderPath . "/" . $fileName;

    $fileContent = cleanup($pdo, $OD, $materialType, $distance);

    //save the file to the server and let the user download it.
    if (file_put_contents($filePath, $fileContent)) {
        return $filePath;
    } 

    return false;
}

function createTestFile(object $pdo, string $type) {

    $currentDate = new DateTime("now");
    $fileName = "Test_" . $currentDate->format('Y-m-d_H-i-s') . ".nc";
    $folderPath = $_SERVER['DOCUMENT_ROOT']."/CAM_files";
    $filePath = $folderPath . "/" . $fileName;

    $fileContent = Test($pdo, $type);

    //save the file to the server and let the user download it.
    if (file_put_contents($filePath, $fileContent)) {
        return $filePath;
    } 

    return false;
}
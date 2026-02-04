<?php

declare(strict_types=1);
require_once $_SERVER['DOCUMENT_ROOT'].'/includes/config_session.inc.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/customer/customer_contr.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/includes/partBuilder_contr.inc.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/admin/admin_contr.php';



function displayOpenOrders() {

    $viewType = $_GET['view'] ?? "";
    if($viewType == 'closedOrders') { 
        echo'<a href="index.php" class="aButton">Back to Dashboard</a>';
        return; 
    }

    require $_SERVER['DOCUMENT_ROOT'].'/includes/databaseHandler.inc.php';
    $orders = get_openOrders($pdo);

    echo '<h4>OPEN ORDERS</h4>
        <table class="dataTable" style="table-layout: auto">
            <tr>
                <th>Status</th>
                <th>ID</th>
                <th>User Order Name</th>
                <th>Ship By Date</th>
                <th>Total</th>
                <th></th>
            </tr>';

    for ($i=0; $i<sizeof($orders); $i++) {
        $shipDate = new DateTime($orders[$i]['estimated_ship_date']);
        echo '<tr>
                <td>'.$orders[$i]['production_status'].'</td>
                <td>'.$orders[$i]['id'].'</td>
                <td>'.$orders[$i]['user_order_number'].'</td>
                <td>'.$shipDate->format('Y-m-d').'</td>
                <td>$'.number_format(($orders[$i]['merchandise_total'] - $orders[$i]['discount_total']),2,'.','') .'</td>
                <td><a href="viewOrder.php?id='.$orders[$i]['id'].'" class="blueLink"><b>VIEW</b></a></td>
            </tr>';
    }
 
    echo '</table>';
}

function displayOrder() {

    if(isset($_GET['id'])) {

        $orderID = $_GET['id'];
        $_SESSION['viewingOrderID'] = $orderID;
        require $_SERVER['DOCUMENT_ROOT'].'/includes/databaseHandler.inc.php';
        $order = get_order($pdo, intval($orderID));
        if (!$order) {
            echo '<p>This order cannot be found.</p>';
        }
        $cart = json_decode($order['order_contents'], true); 

        //order details
        echo '<h1>ORDER '.$orderID.'</h1>';
        echo '<p>status: '.$order['production_status'].'
                <br>date placed: '.$order['date_placed'].'
                <br>estimated ship date: '.$order['estimated_ship_date'].'
                <br>user order number: '.$order['user_order_number'].'
                <br>merchandise total: $'.$order['merchandise_total'].'
                <br>discount total: $'.$order['discount_total'].'
            </p>';

        //mark as shipped button
        if($order['production_status'] == 'ready to ship') {
            echo '<form method="POST" action="/admin/adminFormHandler.php">
                    <button name="markShipped_'.$orderID.'">Mark as Shipped</button>
                </form>';
        }
        

        //reopen closed order button
        if(($order['production_status'] == 'shipped') || ($order['production_status'] == 'cancelled')) {
            echo '<form method="POST" action="/admin/adminFormHandler.php">
                    <button name="reopenOrder_'.$orderID.'">Reopen Order</button>
                </form>';
        } else {
            //cancel order button
            echo '<form method="POST" action="/admin/adminFormHandler.php">
                    <button name="cancelOrder_'.$orderID.'">Cancel Order</button>
                </form>';
        }

        for($i=0; $i<sizeof($cart); $i++) {

            //user custom parts
            if (preg_match('/UC/i', $cart[$i]['partID'])) {
                $part = get_orderedPart($pdo, intval($cart[$i]['ordered_partID']));
                display_orderedPartCard($pdo, $part, intVal($cart[$i]['qty']), floatVal($cart[$i]['unitPrice']), $cart[$i]['status']);
            }

            //market items
            //coupon codes
            else if (preg_match('/CC/i', $cart[$i]['partID'])) {
                $coupon = get_coupon_code_byID($pdo, itemID($cart[$i]['partID']));
                display_orderedCouponCard($coupon, floatVal($cart[$i]['unitPrice']));
            }
        }

        //history
        if ($order['order_history'] !== null) {
            echo '<p>History:<br>'.nl2br(htmlspecialchars($order['order_history'])).'</p>';
        }
        

        if(isset($_GET['cancel'])) {
            //cancel confirmation modal
            echo '<div class="modal" style="display:flex">
                <div class="modalContent">
                    <div class="centeredDiv">
                        <p>Are you sure you want to cancel order '.$_SESSION['viewingOrderID'].'?</p>
                        <form method="post" action="/admin/adminFormHandler.php">
                                <label>Cancellation Reason: </label>
                                <input type="text" name="cancelOrderReason">
                                <a class="aButton" href="/admin/viewOrder.php?id='.$_SESSION["viewingOrderID"].'">No, Keep Order</a>
                                <button name="cancelOrderConfirmed">Yes, Cancel Order</button>
                        </form>
                    </div>
                </div>
            </div>';
        }

        //modal for CAM generation
        $generateCAMpart = $_GET['partToCAM'] ?? "";
        if($generateCAMpart !== "") {
            echo '<div class="modal" style="display:flex">
                    <div class="modalContent">
                        <form method="post" action="/admin/adminFormHandler.php">
                            <button type="submit" name="generateDefaultCAM_'.$generateCAMpart.'">Default CAM Settings</button>
                            <button type="submit" name="editCAMsettings_'.$generateCAMpart.'">Edit Settings</button>
                            <input type="hidden" id="overrideMaterial_'.$generateCAMpart.'" name="overrideMaterial_'.$generateCAMpart.'" value="none">
                        </form>
                        <a class="aButton" href="/admin/viewOrder.php?id='.$_SESSION["viewingOrderID"].'">Back</a>
                        <select id="overrideMaterialSelect_'.$generateCAMpart.'" class="dropdown" onchange="overrideMaterial(\''.$generateCAMpart.'\')">
                            <option value="none" selected>override material (none)</option>
                            <option value="plastic">PLASTIC</option>
                            <option value="aluminum">ALUMINUM</option>
                            <option value="brass">BRASS</option>
                            <option value="mildSteel">MILD STEEL</option>
                        </select>
                    </div>
                </div>';
        }


    } else if (isset($_GET['partid'])) {

        //display pricing details
        $partID = $_GET['partid'];
        $quantity = $_GET['qty'];
        require $_SERVER['DOCUMENT_ROOT'].'/includes/databaseHandler.inc.php';
        $part = get_orderedPart($pdo, itemID($partID));
        if (!$part) {
            echo '<p>'.$partID.'This part cannot be found.</p>';
            return;
        } 

        //get pricing information
        $profileID = $part['ordered_profile_id'];
        $profileDB = get_orderedProfile($pdo, $profileID);
        $profile = createProfile($profileDB['originalSVGstring'], $profileDB['vectorizedSVGstring'], $profileDB['axisString'], $profileDB['originalUnits']);
        //run CAM with acetal just to get machining time (can be scaled to other materials), used length, and stickout
        $acetalPart = array('profile_id'=>0, 'PB_material'=>'Acetal Black;noLC', 'PB_gearDetails'=>'', 'profileUnits'=>$profile['originalUnits']);
        $acetalGcode = generateGcode($pdo, $acetalPart, $profile, "");
        $PB_mfgDetails = readStatComments($acetalGcode);
        require_once $_SERVER['DOCUMENT_ROOT']."/includes/materialDB_model.php";
        $globals = getGlobals($pdo);
        $materialDetails = explode(';', $part["PB_material"]);
        $material = $materialDetails[0];
        $stockMaterial = pickMaterial($pdo, $material, $profile["OD"]);
        $materialLimits = getMaterialLimitsByID($pdo, $stockMaterial['materialLimits_id']);
        $machine = getBestMachineForMaterial($pdo, $stockMaterial['materialType']);
        $pc = pricingConstants($globals, $profile, $PB_mfgDetails, $stockMaterial, $materialLimits, $machine, $part['PB_gearDetails']);
        $price = priceAndShipDate($pc, intval($quantity));


        foreach($pc as $key => $val) {
            echo '<p>'.$key.': '.$val.'</p>';
        }
        foreach($price as $key => $val) {
            if(gettype($val) != "object") {
                echo '<p>'.$key.': '.$val.'</p>';
            }
            
        }

        $costs['perPartMaterialCost'] = $pc['barCost'] * $pc['barLength'] / 12 / $pc['partsPerBar']              //cost of material
                + $pc['perPartPackagingCost'];                                          //cost of packaging
        $costs['perPartMaterialCostnoPM'] = $pc['handleCost'] * $pc['barLength'] / 12 / $pc['partsPerBar']              //cost of material
                + $pc['perPartPackagingCost'];                                          //cost of packaging
        $costs['perPartTimeCost'] = $pc['acetalMachineTime'] * $pc['machineTimeAcetalMultiplier'] * $pc['machineCostPerMinute'] / 60  //cost of machining time
                + $pc['toolChanges'] * $pc['machineCostPerToolChange'];                  //cost of tool changes
        $costs['oneTimeMaterialCost'] = $pc['handleCost'] * ($pc['handleLength'] + $pc['chuckClearance']) / 12   //cost of unused stock material
                + $pc['oneTimePackagingCost'];                                          //cost of box

        $costs['totalProfit'] = $price['priceTotal'] - $costs['perPartMaterialCostnoPM'] * $quantity - $costs['oneTimeMaterialCost'];
        $costs['profitPerMinute'] = $costs['totalProfit'] / ($pc['acetalMachineTime'] * $pc['machineTimeAcetalMultiplier'] / 60);

        foreach($costs as $key => $val) {
            echo '<p>'.$key.': '.$val.'</p>';
        }



    }
}


//displays a partCard for a user-custom part 
function display_orderedPartCard(object $pdo, array $part, int $qty, float $unitPrice, string $status) {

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
    $partP = htmlspecialchars($material) . '<br>' . $OD . $units . ' OD &times ' . $length . $units . ' Length';
    if ($numGears > 0) { 
        $partP = $partP . '<br>' . $numGears . ' Gear';
        if($numGears != 1) { $partP = $partP . 's'; }
    }

    $totalPrice = number_format(($qty * $unitPrice),2,'.','');

    //display it as a card
    echo '<div class="partCard" id="partCard_'.$part_id.'">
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
                
                <div class="spacedCenteredDiv">
                    <form method="POST" action="/admin/adminFormHandler.php">
                        
                        <button type="submit" class="redLinkButton" name="loadPartToPB_'.$part_id.'">Load to Part Builder</button>
                        <button type="submit" class="blueLinkButton" name="generateCAM_'.$part_id.'">Generate CAM Files</button>
                    </form>
                </div>
            </div>

            <div class="addToCart">
                <a class="blueLinkButton" href="/admin/viewOrder.php?partid='.$part_id.'&qty='.$qty.'">Pricing Details</a>
                <p>Qty: '.$qty.'</p>
                <p>Each: $'.$unitPrice.'</p>
                <p>Total: $'.$totalPrice.'</p>
                <select id="partStatus_'.$part_id.'" class="dropdown" onchange="changePartStatus(\''.$part_id.'\')">
                    <option value="received"'.($status=="received" ? " selected" : "").'>received</option>
                    <option value="programmed"'.($status=="programmed" ? " selected" : "").'>programmed</option>
                    <option value="cutting"'.($status=="cutting" ? " selected" : "").'>cutting</option>
                    <option value="cut"'.($status=="cut" ? " selected" : "").'>cut</option>
                    <option value="inspected"'.($status=="inspected" ? " selected" : "").'>inspected</option>
                    <option value="complete"'.($status=="complete" ? " selected" : "").'>complete</option>
                </select>
                <form method="POST" action="/admin/adminFormHandler.php">
                    <input type="hidden" id="newPartStatus_'.$part_id.'" name="newPartStatus_'.$part_id.'" value="'.$status.'">
                    <button type="submit" class="blueLinkButton" name="updatePartStatus_'.$part_id.'">UPDATE</button>
                </form>
            </div>
        </div>';



}

function display_orderedCouponCard(array $coupon, float $couponDiscount) {

    if(!$coupon) { return; }
    
    //display it as a card
    echo '<div class="partCard">
         
            <div>
                <h4>Coupon Code</h4>
                <p class="reviewInfo">' . $coupon['coupon_code'] . '</p>
            </div>

            <div class="addToCart">
                <p>Total: $'.number_format(($couponDiscount),2,'.','').'</p>
            </div>

        </div>';


}

function display_machineUtils() {
    
    $utilType = $_GET['utilType'] ?? "";
    $changeModal = $_GET['submit'] ?? "";

    //STOP ADDING CALIBRATIONS AND JUST SET UP THE TOOL PROBE ALREADY

    switch($utilType) {
        case "":
            echo '<div class="accordion">
                    <a class="aButton" href="/admin/machineUtils.php?utilType=stockCleanup">Stock Cleanup</a>
                    <a class="aButton" href="/admin/machineUtils.php?utilType=workStop">Work Stop and Set Work Offset</a>
                    <a class="aButton" href="/admin/machineUtils.php?utilType=yzBoreProbe">Y Z Bore Probe</a>
                    <a class="aButton" href="/admin/machineUtils.php?utilType=multiToolOffset_1">Multi-tool Offset 1</a>
                    <a class="aButton" href="/admin/machineUtils.php?utilType=toolOffset">Single Tool Offset</a>
                    <a class="aButton" href="/admin/machineUtils.php?utilType=BaxisXoffsetCalibration">B axis X offset</a>
                    <a class="aButton" href="/admin/machineUtils.php?utilType=Test">Test</a>
                </div>';
            break;
        case "BaxisXoffsetCalibration":
            if (isset($_SESSION['BaxisXoffset_results'])) {
                $values = $_SESSION['BaxisXoffset_results'];
            } else {
                $values = array('depth'=>array('value'=>0.125, 'nominal'=>0.125),
                                'flats'=>array('value'=>0.75, 'nominal'=>0.75));
            }
            echo '<h4>B axis X offset</h4>
                <form method="POST" action="/admin/adminFormHandler.php">
                    <button type="submit" name="generate_BaxisXoffsetCalibration">Generate G-code</button>
                    <table  class="dataTable" style="table-layout: auto">
                        <tr><td>Distance Across Flats (in): </td>
                            <td><input type="text" name="BaxisXoffsetCalibration_flats" value="'.$values['flats']['value'].'"></td></tr>
                        <tr><td>Depth of Central Bore (in): </td>
                            <td><input type="text" name="BaxisXoffsetCalibration_depth" value="'.$values['depth']['value'].'"></td></tr>
                    </table>
                    <button type="submit" name="BaxisXoffsetCalibration_submit">Submit</button>
                    <button type="submit" name="generate_BaxisXoffsetTest">Generate Test G-code (after B-axis offset is found)</button>
                    <button type="submit" name="generate_dynamicPointerGcode">Generate Dynamic Pointer G-code</button>
                </form>';
            break;
        case "multiToolOffset_1":
            $values = [];
            if (isset($_SESSION['multiToolOffset_1_results'])) {
                $values = $_SESSION['multiToolOffset_1_results'];
            } else {
                $nominals = array('OD1'=>0.8,'OD2'=>0.95,'OD3'=>1.1,'OD4'=>1.25,'OD5'=>1.4,
                            'FL1'=>0.65,'FL2'=>0.8,'FL3'=>0.95,'FL4'=>1.1,'FL5'=>1.25,
                            'ID1'=>0.2,'ID2'=>0.3,'ID3'=>0.4,'ID4'=>0.5,'ID5'=>0.6);
                foreach($nominals as $key => $value) { $values[$key] = array('value'=>$value); }   //format the "nominal" array similar to how a saved array would look
            }
            echo '<h4>Multi-Tool Offset 1</h4>
                <form method="POST" action="/admin/adminFormHandler.php">
                    <button type="submit" name="generate_multiToolOffset_1">Generate G-code</button>
                    <table class="dataTable" style="table-layout: auto">';
                    
            foreach ($values as $key => $value) {
                $hint = "";
                $type = substr($key,0,2);
                $num = intval(substr($key, 2));
                if($num == 1) { $hint = ', smallest'; } else if($num == 5) { $hint = ', largest'; }
                echo '<tr>
                        <td>'.$key.' (in'.$hint.'):</td>
                        <td><input type="text" name="multiToolOffset_1_'.$key.'" value="'.$value['value'].'"></td>
                    </tr>';
            }
            echo '</table>
                <button type="submit" name="multiToolOffset_1_submit">Submit</button>
                </form>';
            break;
        case "toolOffset":
            $toolNum = intval($_SESSION['toolOffset_settings']['toolNum'] ?? "0");
            $values = [];
            if (isset($_SESSION['toolOffset_results'])) {
                $values = $_SESSION['toolOffset_results'];
            } else {
                $values = array(array('value'=>0.95));
            }
            echo '<h4>Tool Offset</h4>
                <form method="POST" action="/admin/adminFormHandler.php">
                    <label style="color:white">Tool Number:</label>
                    <input type="number" name="toolOffset_toolNum" value="'.$toolNum.'" min="1">
                    <button type="submit" name="toolNumber_submit">Select Tool</button>';
            if($toolNum > 0) {
                require $_SERVER['DOCUMENT_ROOT'].'/includes/databaseHandler.inc.php';
                $tool = get_toolByNum($pdo, $toolNum, 1, true);
                if(!$tool) {
                    echo '<p>Tool '.$toolNum.' does not exist</p>';
                } else {
                    echo '<p>Tool '.$toolNum.': '.$tool['toolName'].'</p>';
                    if(($tool['toolType'] == "grooving tool") || ($tool['toolType'] == "profiling tool") || ($tool['toolType'] == "facing tool")) {
                        $targetDiameter = $_SESSION['toolOffset_settings']['targetDiameter'] ?? "0.95";
                        $length = $_SESSION['toolOffset_settings']['length'] ?? "0.175";
                        $cuttingType = $_SESSION['toolOffset_settings']['cuttingType'] ?? "finish";
                        $material = $_SESSION['toolOffset_settings']['material'] ?? "plastic";
                        $measuredDiameter = $values[0]['value'];
                        echo '<table class="dataTable" style="table-layout: auto">
                                    <tr><td>Target Work Diameter (in)</td>
                                        <td><input type="text" name="toolOffset_targetDiameter" value="'.$targetDiameter.'"></td></tr>
                                    <tr><td>Axial Length (in)</td>
                                        <td><input type="text" name="toolOffset_length" value="'.$length.'"></td></tr>
                                    <tr><td>Cutting Type</td>
                                        <td><select name="toolOffset_cuttingType">
                                            <option value="finish"'.($cuttingType=="finish" ? " selected" : "").'>finish</option>
                                            <option value="rough"'.($cuttingType=="rough" ? " selected" : "").'>rough</option>
                                        </select></td></tr>
                                    <tr><td>Material</td>
                                        <td><select name="toolOffset_material">
                                            <option value="plastic"'.($material=="plastic" ? " selected" : "").'>plastic</option>
                                            <option value="aluminum"'.($material=="aluminum" ? " selected" : "").'>aluminum</option>
                                            <option value="brass"'.($material=="brass" ? " selected" : "").'>brass</option>
                                            <option value="mildSteel"'.($material=="mildSteel" ? " selected" : "").'>mild steel</option>
                                        </select></td></tr>
                                </table>
                                
                                <button type="submit" name="generate_toolOffset">Generate G-code</button>
                                <label style="color:white">Measured Diameter (in):</label>
                                <input type="text" name="toolOffset_measuredDiameter" value="'.$measuredDiameter.'">
                                <button type="submit" name="toolOffset_submit">Submit</button>';
                    } else if ($tool['toolType'] == "endmill") {
                        $targetDiameter = $_SESSION['toolOffset_settings']['targetDiameter'] ?? "0.95";
                        $length = $_SESSION['toolOffset_settings']['length'] ?? "0.175";
                        $cuttingType = $_SESSION['toolOffset_settings']['cuttingType'] ?? "finish";
                        $material = $_SESSION['toolOffset_settings']['material'] ?? "plastic";
                        $measuredDiameter = $values[0]['value'];
                        echo '<table class="dataTable" style="table-layout: auto">
                                    <tr><td>Target Flats Distance (in)</td>
                                        <td><input type="text" name="toolOffset_targetDiameter" value="'.$targetDiameter.'"></td></tr>
                                    <tr><td>Axial Length (in)</td>
                                        <td><input type="text" name="toolOffset_length" value="'.$length.'"></td></tr>
                                    <tr><td>Cutting Type</td>
                                        <td><select name="toolOffset_cuttingType">
                                            <option value="finish"'.($cuttingType=="finish" ? " selected" : "").'>finish</option>
                                            <option value="rough"'.($cuttingType=="rough" ? " selected" : "").'>rough</option>
                                        </select></td></tr>
                                    <tr><td>Material</td>
                                        <td><select name="toolOffset_material">
                                            <option value="plastic"'.($material=="plastic" ? " selected" : "").'>plastic</option>
                                            <option value="aluminum"'.($material=="aluminum" ? " selected" : "").'>aluminum</option>
                                            <option value="brass"'.($material=="brass" ? " selected" : "").'>brass</option>
                                            <option value="mildSteel"'.($material=="mildSteel" ? " selected" : "").'>mild steel</option>
                                        </select></td></tr>
                                </table>
                                
                                <button type="submit" name="generate_toolOffset">Generate G-code</button>
                                <label style="color:white">Measured Flats Distance (in):</label>
                                <input type="text" name="toolOffset_measuredDiameter" value="'.$measuredDiameter.'">
                                <button type="submit" name="toolOffset_submit">Submit</button>';
                    } else if ($tool['toolType'] == "boring bar") {
                        $targetDiameter = $_SESSION['toolOffset_settings']['targetDiameter'] ?? "0.42";
                        $length = $_SESSION['toolOffset_settings']['length'] ?? "0.25";
                        $cuttingType = $_SESSION['toolOffset_settings']['cuttingType'] ?? "finish";
                        $material = $_SESSION['toolOffset_settings']['material'] ?? "plastic";
                        $measuredDiameter = $values[0]['value'];
                        echo '<table class="dataTable" style="table-layout: auto">
                                    <tr><td>Target Bore Diameter (in)</td>
                                        <td><input type="text" name="toolOffset_targetDiameter" value="'.$targetDiameter.'"></td></tr>
                                    <tr><td>Axial Length (in)</td>
                                        <td><input type="text" name="toolOffset_length" value="'.$length.'"></td></tr>
                                    <tr><td>Cutting Type</td>
                                        <td><select name="toolOffset_cuttingType">
                                            <option value="finish"'.($cuttingType=="finish" ? " selected" : "").'>finish</option>
                                            <option value="rough"'.($cuttingType=="rough" ? " selected" : "").'>rough</option>
                                        </select></td></tr>
                                    <tr><td>Material</td>
                                        <td><select name="toolOffset_material">
                                            <option value="plastic"'.($material=="plastic" ? " selected" : "").'>plastic</option>
                                            <option value="aluminum"'.($material=="aluminum" ? " selected" : "").'>aluminum</option>
                                            <option value="brass"'.($material=="brass" ? " selected" : "").'>brass</option>
                                            <option value="mildSteel"'.($material=="mildSteel" ? " selected" : "").'>mild steel</option>
                                        </select></td></tr>
                                </table>
                                
                                <button type="submit" name="generate_toolOffset">Generate G-code</button>
                                <label style="color:white">Measured Bore Diameter (in):</label>
                                <input type="text" name="toolOffset_measuredDiameter" value="'.$measuredDiameter.'">
                                <button type="submit" name="toolOffset_submit_X">Submit</button>';
                    }
                }
            }
            echo '</form>';
            break;
        case "stockCleanup":
            echo '<h4>Stock Cleanup</h4>
                <form method="POST" action="/admin/adminFormHandler.php">
                    <label style="color:white">Stock Material:</label>
                    <select name="stockCleanupMaterial">
                        <option value="plastic">plastic</option>
                        <option value="aluminum">aluminum</option>
                        <option value="brass">brass</option>
                        <option value="mildSteel" selected>mild steel</option>
                    </select>
                    <label style="color:white">Stock Diameter (in):</label>
                    <input type="text" name="stockCleanupOD" value="3.0">
                    <label style="color:white">Cleanup Distance (in):</label>
                    <input type="text" name="stockCleanupL" value="0.05">
                    <button type="submit" name="generate_cleanup">Generate G-code</button>
                </form>';
            break;
        case "workStop":

            echo '<h4>Work Stop and Set Work Offset</h4>
                <form method="POST" action="/admin/adminFormHandler.php">
                    <label style="color:white">Desired Stickout (in):</label>
                    <input type="text" name="workStopStickout" value="1.5">
                    <button type="submit" name="generate_workStop">Generate G-code</button>
                </form>';
            break;
        case "yzBoreProbe":
            $targetDiameter = $_SESSION['yzBoreProbe_settings']['targetDiameter'] ?? "0.4";
            $length = $_SESSION['yzBoreProbe_settings']['length'] ?? "0.25";
            $cuttingType = $_SESSION['yzBoreProbe_settings']['cuttingType'] ?? "finish";
            $material = $_SESSION['yzBoreProbe_settings']['material'] ?? "plastic";
            echo '<h4>Work Stop and Set Work Offset</h4>
                <form method="POST" action="/admin/adminFormHandler.php">
                    <table class="dataTable" style="table-layout: auto">
                        <tr><td>Target Bore Diameter (in)</td>
                            <td><input type="text" name="yzBoreProbe_targetDiameter" value="'.$targetDiameter.'"></td></tr>
                        <tr><td>Axial Length (in)</td>
                            <td><input type="text" name="yzBoreProbe_length" value="'.$length.'"></td></tr>
                        <tr><td>Cutting Type</td>
                            <td><select name="yzBoreProbe_cuttingType">
                                <option value="finish"'.($cuttingType=="finish" ? " selected" : "").'>finish</option>
                                <option value="rough"'.($cuttingType=="rough" ? " selected" : "").'>rough</option>
                            </select></td></tr>
                        <tr><td>Material</td>
                            <td><select name="yzBoreProbe_material">
                                <option value="plastic"'.($material=="plastic" ? " selected" : "").'>plastic</option>
                                <option value="aluminum"'.($material=="aluminum" ? " selected" : "").'>aluminum</option>
                                <option value="brass"'.($material=="brass" ? " selected" : "").'>brass</option>
                                <option value="mildSteel"'.($material=="mildSteel" ? " selected" : "").'>mild steel</option>
                            </select></td></tr>
                    </table>
                    <button type="submit" name="generate_yzBoreProbe">Generate G-code</button>
                </form>';
            break;
        case "Test":
            echo '<h4>Test</h4>
                <form method="POST" action="/admin/adminFormHandler.php">
                    <select name="testType">
                        <option value="gearKing" selected>Gear King</option>
                        <option value="gearQueen">Gear Queen</option>
                        <option value="gearBishop">Gear Bishop</option>
                        <option value="gearKnight">Gear Knight</option>
                        <option value="gearRook">Gear Rook</option>
                    </select>
                    <button type="submit" name="generate_Test">Generate G-code</button>
                </form>';
            break;
    }

    //confirmation modal
    if($changeModal == '1') {
        $results = [];
        $BaxisOffsetResults = [];
        switch($utilType) {
            case "BaxisXoffsetCalibration":
                $changeType = "Tool offset";
                $BaxisOffsetResults = $_SESSION['BaxisXoffset_results'];
                break;
            case "multiToolOffset_1":
                $changeType = "Tool offset";
                $results = $_SESSION['multiToolOffset_1_results'];
                break;
            case "toolOffset":
                $changeType = "Tool offset";
                $results = $_SESSION['toolOffset_results'];
        }

        if ($BaxisOffsetResults) { 
            require $_SERVER['DOCUMENT_ROOT'].'/includes/databaseHandler.inc.php';
            $machine = get_machineByID($pdo, 1);
            $BaxisXoffset = $BaxisOffsetResults['depth']['nominal'] - $BaxisOffsetResults['depth']['value'] + ($BaxisOffsetResults['flats']['nominal'] - $BaxisOffsetResults['flats']['value']) / 2.0;
            echo '<div class="modal" style="display:flex">
                        <div class="modalContent">
                            <div>
                                <p>Are you sure you want to change the B-axis offset?
                                <br>Old Value: '.$machine['BaxisXoffset'].'<br>New Value: '.$BaxisXoffset.'</p>
                            <form method="post" action="/admin/adminFormHandler.php">
                                <a class="aButton" href="/admin/machineUtils.php?utilType='.$utilType.'">Cancel</a>
                                <button name="submitChanges_BaxisXoffsetCalibration">Yes, change this value</button>
                            </form>
                            </div>
                        </div>
                        </div>';
        }

        else if ($results) { 
            require $_SERVER['DOCUMENT_ROOT'].'/includes/databaseHandler.inc.php';
            echo '<div class="modal" style="display:flex">
                        <div class="modalContent">
                            <div>
                                <p>Are you sure you want to change the following values?';
            foreach ($results as $key => $result) {
                $error = ($result['nominal'] - $result['value'])/2;
                if(abs($error) > 0.0001) {
                    if($result['tool'] > 0) {
                        $tool = get_toolByNum($pdo, intval($result['tool']), 1);
                        $offsetName = 'offset' . $result['axis'];

                        //ID X offset - invert error
                        if(($result['axis'] == 'X') && ($tool['toolType'] == 'boring bar')) {
                            $error = -$error;
                        }
                        echo '<br>'.$changeType . " T" . $result['tool']. " " . $result['axis']. " by " . number_format($error,4,'.','') . " (" . $tool[$offsetName] . " -> " . number_format($tool[$offsetName] + $error,4,'.','') . ")";
                        
                    }
                }
            }
            echo           '</p>
                            <form method="post" action="/admin/adminFormHandler.php">
                                <a class="aButton" href="/admin/machineUtils.php?utilType='.$utilType.'">Cancel</a>
                                <button name="submitChanges_'.$utilType.'">Yes, change all these values</button>
                            </form>
                            </div>
                        </div>
                        </div>';
        }
    }
    //success
    else if ($changeModal == '2') {
        echo '<div class="modal" style="display:flex">
                    <div class="modalContent">
                        <div>
                            <p>Success!</p>
                            <a class="aButton" href="/admin/machineUtils.php?utilType='.$utilType.'">OK</a>
                        </div>
                    </div>
                </div>';
    }
}

function displayClosedOrders() {

    $viewQty = 10;
    $viewType = $_GET['view'] ?? "";
    if($viewType == 'closedOrders') { $viewQty = 1000; }

    require $_SERVER['DOCUMENT_ROOT'].'/includes/databaseHandler.inc.php';
    $orders = get_closedOrders($pdo, $viewQty);

    echo '<h4>CLOSED ORDERS ';
    if ($viewType != 'closedOrders') { echo '<a class="blueLink" href="/admin/index.php?view=closedOrders">view all</a>'; }
    echo '</h4>
        <table class="dataTable" style="table-layout: auto">
            <tr>
                <th>Status</th>
                <th>ID</th>
                <th>User Order Name</th>
                <th>Shipped Date</th>
                <th>Total</th>
                <th></th>
            </tr>';

    for ($i=0; $i<sizeof($orders); $i++) {
        $formattedShipDate = '';
        if( $orders[$i]['shipped_date'] !== null) {
            $shippedDate = new DateTime($orders[$i]['shipped_date']);
            $formattedShipDate = $shippedDate->format('Y-m-d');
        }
        
        echo '<tr>
                <td>'.$orders[$i]['production_status'].'</td>
                <td>'.$orders[$i]['id'].'</td>
                <td>'.$orders[$i]['user_order_number'].'</td>
                <td>'.$formattedShipDate.'</td>
                <td>$'.number_format(($orders[$i]['merchandise_total'] - $orders[$i]['discount_total']),2,'.','') .'</td>
                <td><a href="viewOrder.php?id='.$orders[$i]['id'].'" class="blueLink">VIEW</a</td>
            </tr>';
    }
 
    echo '</table>';
}
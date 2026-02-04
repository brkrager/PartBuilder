<?php

declare(strict_types=1);
require_once $_SERVER['DOCUMENT_ROOT'].'/includes/config_session.inc.php';




function defaultProfileVertexString() {
    if (!isset($_SESSION['PB_profile']['originalSVGstring'])) {
        $_SESSION['PB_profile']['originalSVGstring'] = "M 0 0L 5.5 0L 6 .5L 6 1.5L 5.5 1.5L 5.5 3.01L 6 3.01L 6 5L 10 5A 1 1 0 0 1 11 6L 11 9A 1 1 0 0 1 10 10L 7 10L 7 12L 8 12L 8 17L 6 17L 6 13.5A 1 1 0 0 0 5 12.5L 5 7.5L 4.5 7.5L 3.5 5L 3.5 3L 0 3Z";

        //simple gear with hub
        //M 3.175 1L 4.175 0L 12 0L 12 6L 9 6L 9 12L 3.175 12Z

        //same, but in clockwise direction
        //M 3.175 1L 3.175 12L 9 12L 9 6L 12 6L 12 0L 4.175 0Z

        //simple gear with hub and rounded corners
        //M 3.175 1L 4.175 0L 11 0A 1 1 0 0 1 12 1L 12 5A 1 1 0 0 1 11 6L 10 6A 1 1 0 0 0 9 7L 9 12L 3.175 12Z

        //complex part
        //M 0 0L 5.5 0L 6 .5L 6 1.5L 5.5 1.5L 5.5 3L 6 3L 6 5L 10 5A 1 1 0 0 1 11 6L 11 9A 1 1 0 0 1 10 10L 7 10L 7 12L 8 12L 8 17L 6 17L 6 13.5A 1 1 0 0 0 5 12.5L 5 7.5L 4 7.5L 3.5 7L 3.5 3L 0 3Z

        //complex part with cone sharper than 135 drill
        //M 0 0L 5.5 0L 6 .5L 6 1.5L 5.5 1.5L 5.5 3.01L 6 3.01L 6 5L 10 5A 1 1 0 0 1 11 6L 11 9A 1 1 0 0 1 10 10L 7 10L 7 12L 8 12L 8 17L 6 17L 6 13.5A 1 1 0 0 0 5 12.5L 5 7.5L 4.5 7.5L 3.5 5L 3.5 3L 0 3Z

        //complex part with cone for live center
        //M 0 0L 5.5 0L 6 .5L 6 1.5L 5.5 1.5L 5.5 3.01L 6 3.01L 6 5L 10 5A 1 1 0 0 1 11 6L 11 9A 1 1 0 0 1 10 10L 7 10L 7 12L 8 12L 8 17L 6 17L 6 13.5A 2 2 0 0 0 5.2 12.5L 4.5 10.5L 4.5 7.5L 3.5 5L 3.5 3L 0 3Z

        //complex part with redundant point at the bottom of the bore
        //M 0 0L 5.5 0L 6 .5L 6 1.5L 5.5 1.5L 5.5 3.01L 6 3.01L 6 5L 10 5A 1 1 0 0 1 11 6L 11 9A 1 1 0 0 1 10 10L 7 10L 7 12L 8 12L 8 17L 6 17L 6 13.5A 1 1 0 0 0 5 12.5L 5 7.5L 4.5 7.5L 3.5 5L 3.5 3L 1 3L 0 3Z

        //tapered cup
        //M 14.7 0L 12.7 16L 0 16L 0 14L 10.7 14L 12.7 0Z
        
        //wick burner cup
        //M 12.7 0L 12.7 16L 0 16L 0 14L 10.7 14L 10.7 0Z

        //wick burner lid
        //M 12.2 0L 12.7 .5L 12.7 1.5L 12.2 2L 10.7 2L 10.7 3.5L 10.2 4L 9.2 4L 8.7 3.5L 8.7 2.5L 8.2 2L 2.5 2L 2 1.5L 2 -4L 4.5 -4L 5 -3.5L 5 -0.5L 5.5 0Z

        //washer
        //M 8 0L 8 2L 16 2L 16 0Z

        //pawn
        //M 0 0L 10 0L 10 1.15A 1.92 1.92 0 0 0 10 4.6L 10 5.75A 20.15 20.15 0 0 0 5.4 31.15A .308 .308 0 0 1 5.1 31.54L 4.6 31.54L 4.6 33.1A 5.75 5.75 0 0 1 0 42.32Z
        
        //3D printer heatsink
        //M 2.5 0L 11 0L 11 1L 6 1L 6 2.51L 11 2.51L 11 3.5L 5.8 3.5L 5.8 5.01L 11 5.01L 11 6L 5.6 6L 5.6 7.51L 11 7.51L 11 8.5L 5.4 8.5L 5.4 10.01L 11 10.01L 11 11L 5.2 11L 5.2 12.51L 11 12.51L 11 13.5L 5 13.5L 5 15.01L 11 15.01L 11 16L 4.8 16L 4.8 17.51L 11 17.51L 11 18.5L 4.6 18.5L 4.6 20.01L 11 20.01L 11 21L 4.4 21L 4.4 22.51L 11 22.51L 11 23.5L 4.2 23.5L 4.2 25.01L 11 25.01L 11 26L 4 26L 4 27.51L 8 27.51L 8 28.5L 3.8 28.5L 3.8 30.01L 8 30.01L 8 33L 6 33L 6 39L 8 39L 8 42.5L 2 42.5L 2 16.75L 2.5 16.5Z

        //illegal only 2 points
        //M 0 0L 5.5 1Z

        //illegal self-intersection
        //M 3.175 1L 4.175 0L 12 0L 12 6L 1 9L 9 12L 3.175 12Z

        //illegal face groove
        //M 3.175 1L 4.175 0L 6 0L 6 1L 8 1L 8 0L 12 0L 12 6L 9 6L 9 12L 3.175 12Z

        //very illegal ID groove
        //M 3.175 1L 4.175 0L 12 0L 12 6L 9 6L 9 12L 3.175 12L 3.175 7L 5 7L 5 9L 8 9L 8 5L 3.175 5Z
    }
}

function display_SVG_errors() {
    if(isset($_SESSION["PB_profileErrors"])) {
        display_errors($_SESSION["PB_profileErrors"]);
        //remove session variable from memory
        unset($_SESSION["PB_profileErrors"]);
    } 
}

function display_material_errors() {
    if(isset($_SESSION["PB_materialErrors"])) {
        display_errors($_SESSION["PB_materialErrors"]);
        //remove session variable from memory
        unset($_SESSION["PB_materialErrors"]);
    } 
}

function display_gear_errors() {
    if(isset($_SESSION["PB_gearErrors"])) {
        display_errors($_SESSION["PB_gearErrors"]);
        //remove session variable from memory
        unset($_SESSION["PB_gearErrors"]);
    } 
}

function display_errors(array $errors) {

    $html = '<div class="modal" id="errorsModal" style="display:block">
                <div class="modalContent">';
    $numWarnings = 0;
    $numErrors = 0;
    foreach ($errors as $error) {

        $html = $html . '<p>' . $error . '</p>';

        //errors
        if (preg_match("/ERROR: /", $error)) {
            $numErrors++;
        }

        //warnings
        else if (preg_match("/WARNING: /", $error)) {
            $numWarnings++;
        }
    }

    //ignore warnings checkbox
    if($numWarnings > 0) {
        $html = $html . '<label> <input type="checkbox" id="warningsCheckbox" class="classicCheckbox" onchange="enableWarnings();"> Ignore Warning(s) </label>';
    }
    $html = $html . '<button onclick="document.getElementById(`errorsModal`).remove()">OK</button>
            </div>
        </div>';

    if($numErrors > 0) {
        echo $html;
    } else if (!isset($_SESSION['PB_ignoreWarnings'])) {
        if($numWarnings > 0) {
            echo $html;
        }
    }

    //reset ignore warnings tracker
    unset($_SESSION['PB_ignoreWarnings']);
    
}

function fill_material_table() {

    //connect to database
    require "databaseHandler.inc.php"; 
    require_once "partBuilder_model.inc.php";
    require_once "partBuilder_contr.inc.php";
    require_once "materialDB_model.php";

    
    //turns out its a lot faster to dump all the data from these databases and filter arrays here than it is to select data for each material  
    $globals = getGlobals($pdo);  
    $stockMaterials = get_stockMaterials($pdo);
    $machines = get_allMachines($pdo);
    $materialLimits = get_allMaterialLimits($pdo);
    $groovingTools = get_toolsByType($pdo, 'grooving tool');
    $finishingTools = array_merge(get_toolsByType($pdo, 'profiling tool'), $groovingTools);
    $endmillTools = get_toolsByType($pdo, 'endmill');
    $centerDrills = get_toolsByType($pdo, 'center drill');

    $profileArray = $_SESSION['PB_profile'];
    $partOD = $profileArray['OD'];
    $clearanceFactor = 0.97;

    //if there are multiple stockMaterials with the same name, only use the one with the most suitable diameter (or largest if none exist)
    $uniqueNames = [];  //this will be an associate array of pairs 'commonName' => 'bestIDnumber'
    for($i = 0; $i<sizeof($stockMaterials); $i++) {
        $a = array($stockMaterials[$i]['commonName'] => $stockMaterials[$i]['id']);

        if(!array_key_exists($stockMaterials[$i]['commonName'], $uniqueNames)) {
            //if the material name has not been added yet
            $uniqueNames = array_merge($uniqueNames, $a);
        } else  {
            $oldIndex = $uniqueNames[$stockMaterials[$i]['commonName']]-1;
            $oldDiameter = $stockMaterials[$oldIndex]['diameter_in'];
            $newDiameter = $stockMaterials[$i]['diameter_in'];

            if ($partOD > $oldDiameter * $clearanceFactor) {
                //if old diameter too small for part
                if($newDiameter > $oldDiameter){
                    //if new diameter > old diameter
                    $uniqueNames = array_merge($uniqueNames, $a);
                }
            } else {
                //if old diameter larger than part
                if(($newDiameter * $clearanceFactor > $partOD) && ($newDiameter < $oldDiameter)) {
                    //if new diameter is larger than part AND smaller than old diameter
                    $uniqueNames = array_merge($uniqueNames, $a);
                }
            }
        }
    }

    //check machine compatibility once for each machine (many materials might share the same machine)
    $machineErrors = [];
    $LCDjson = [];
    foreach ($machines as $machine) {
        //filter out only the tools that match the current machine
        $finishingToolsForMachine = [];
        foreach($finishingTools as $tool) {
            if($tool['machine_id'] == $machine['id']) {
                $finishingToolsForMachine[] = $tool;
            }
        }
        $endmillToolsForMachine = [];
        foreach($endmillTools as $tool) {
            if($tool['machine_id'] == $machine['id']) {
                $endmillToolsForMachine[] = $tool;
            }
        }
        $machineErrors[$machine['id']] = checkMachineProfileCompatibility($profileArray, $machine, $finishingToolsForMachine, $endmillToolsForMachine);

        //also get live center depth for each machine
        $centerDrillsForMachine = [];
        foreach($centerDrills as $tool) {
            if($tool['machine_id'] == $machine['id']) {
                $centerDrillsForMachine[] = $tool;
            }
        }
        $LCDjson[$machine['id']] = liveCenterDrillJSON($profileArray, $machine, $centerDrillsForMachine);
    }    

    $headerRow = '<tr>
                    <th>Material</th>
                    <th>Price Each</th>
                    <th>Total Price</th>
                    <th>A</th>
                    <th>B</th>
                    <th>Live Center Drill</th>
                </tr>';
    $tableHTML_LC =  '<table class="dataTable" id="PB_materialTable_LC">' . $headerRow;
    $tableHTML_noLC = '<table class="dataTable" id="PB_materialTable_noLC">' . $headerRow;
    
    //display all unique materials and colors, disable the ones that don't meet design requirements
    foreach($uniqueNames as $uniqueName) {
        $i = $uniqueName-1;
        $MLindex = $stockMaterials[$i]['materialLimits_id']-1;

        //find the best machine for the material (largest workDiameter and registered for the material type)
        $materialType = $stockMaterials[$i]['materialType'];
        $machineID = selectMachineIDforMaterial($machines, $materialType);
        $machineIndex = indexOfID($machines, $machineID);

        //find errors
        if ($machineID > 0) {
            //only display material if a machine is available for it

            //check if live center is recommended
            $LCdepth = floatVal(explode(',', explode('LCdepth`: ', $LCDjson[$machineID])[1])[0]);
            $LCenabled = true;
            if($LCdepth < 0) {
                //negative live center depth - not recommended
                $LCenabled = false;
            }

            //pricing details
            $pricingConstants = pricingConstants($globals, $profileArray, $_SESSION['PB_mfgDetails'], $stockMaterials[$i], $materialLimits[$MLindex], $machines[$machineIndex]);
            $price = priceAndShipDate($pricingConstants, 1);

            //with live center
            $errors = checkMaterialProfileCompatibility($profileArray, $stockMaterials[$i], $materialLimits[$MLindex], $LCenabled);
            $errors = array_merge($errors, $machineErrors[$machineID]);
            $tags = ' onclick="materialSelectRow(this)" disabled="false"';
            $reasonToolTip = '';
            if($errors) {
                $tags = ' disabled="true"';
                $reasonToolTip = '<div class="tooltip-text">';
                foreach ($errors as $error) {
                    $reasonToolTip = $reasonToolTip . '<p>' . preg_replace("/ERROR: /", "", $error) . '</p>';
                }
                $materialURLname = preg_replace("/ /", "", $materialLimits[$MLindex]['commonName']);  //remove spaces
                $reasonToolTip = $reasonToolTip . '<a href="/materials/'.$materialURLname.'.php" target="_blank">More info</a></div>';
            }
            $tableHTML_LC = $tableHTML_LC . '<tr'.$tags.'>
                                <td>' . $reasonToolTip . $stockMaterials[$i]["commonName"] . '</td>
                                <td></td>
                                <td></td>
                                <td>' . $price['perPart'] . '</td>
                                <td>' . $price['oneTime'] . '</td>
                                <td>' . $LCDjson[$machineID] . '</td>
                            </tr>';


            //without live center
            $errors = checkMaterialProfileCompatibility($profileArray, $stockMaterials[$i], $materialLimits[$MLindex], false);
            $errors = array_merge($errors, $machineErrors[$machineID]);
            $tags = ' onclick="materialSelectRow(this)" disabled="false"';
            $reasonToolTip = '';
            if($errors) {
                $tags = ' disabled="true"';
                $reasonToolTip = '<div class="tooltip-text">';
                foreach ($errors as $error) {
                    $reasonToolTip = $reasonToolTip . '<p>' . preg_replace("/ERROR: /", "", $error) . '</p>';
                }
                $materialURLname = preg_replace("/ /", "", $materialLimits[$MLindex]['commonName']);  //remove spaces
                $reasonToolTip = $reasonToolTip . '<a href="/materials/'.$materialURLname.'.php" target="_blank">More info</a></div>';
            }
            $tableHTML_noLC = $tableHTML_noLC . '<tr'.$tags.'>
                                <td>' . $reasonToolTip . $stockMaterials[$i]["commonName"] . '</td>
                                <td></td>
                                <td></td>
                                <td>' . $price['perPart'] . '</td>
                                <td>' . $price['oneTime'] . '</td>
                            </tr>';
        }
    }

    echo $tableHTML_noLC . '</table>';
    echo $tableHTML_LC . '</table>';

}

function fill_hob_table() {

    //connect to database
    require "databaseHandler.inc.php"; 
    require_once "partBuilder_model.inc.php";

    echo '<table class="dataTable" id="PB_hobTable" style="display:none;">
                            <tr>
                                <th>hob unit</th>
                                <th>module/DP</th>
                                <th>hob diameter</th>
                                <th>pressure angle</th>
                                <th>fluteLength</th>
                                <th>leadAngle</th>
                            </tr>';

    $hobTable = get_toolsByType($pdo, "hob");
    $numHobs = sizeof($hobTable);
    $hobName = "";
    $hobUnit = "";
    $hobValue = 0;
    $rawModValue = "";
    $rawDPValue = "";

    for($i = 0; $i<$numHobs; $i++) {
        $hobName = $hobTable[$i]["toolName"];
        $rawModValue = stristr($hobName, "mod", true);
        $rawDPValue = stristr($hobName, "DP", true);
        if($rawModValue != false) {
            $hobUnit = "mm";
            $hobValue = floatVal($rawModValue);
        } else if ($rawDPValue != false) {
            $hobUnit = "in";
            $hobValue = floatVal($rawDPValue);
        } else {
            $hobUnit = "error";
            $hobValue = 0;
        }
        echo ('<tr><td>' . $hobUnit . '</td><td>' . $hobValue . '</td><td>' . $hobTable[$i]["toolDiameter"] . '</td><td>' . $hobTable[$i]["pressureAngle"] . '</td><td>' . $hobTable[$i]["fluteLength"] . '</td><td>' . $hobTable[$i]["offsetB"] . '</td></tr>');
    }
    echo '</table>';
}

function priceBox() {

    $config = require $_SERVER['DOCUMENT_ROOT'].'/includes/config.inc.php';

    $quantity = 1;
    if (isset($_SESSION['PB_quantity'])) {
        $quantity = $_SESSION['PB_quantity'];
    }

    //only include preceeding steps (ex: don't include threads on the gear page)
    $currentTab = 0; if (isset($_SESSION['PB_currentTab'])) { $currentTab = $_SESSION['PB_currentTab']; }
    $gearDetails = '';
    if ($currentTab > $config['PB_GEAR_PAGE']) {
        if (isset($_SESSION['PB_gearDetails'])) { $gearDetails = $_SESSION['PB_gearDetails']; }
    }

    //get pricing information
    require_once "partBuilder_model.inc.php"; 
    require_once "partBuilder_contr.inc.php"; 
    require_once "materialDB_model.php";
    require "databaseHandler.inc.php";
    $globals = getGlobals($pdo);
    $materialDetails = explode(';', $_SESSION["PB_material"]);
    $material = $materialDetails[0];
    $stockMaterial = pickMaterial($pdo, $material, $_SESSION['PB_profile']["OD"]);
    $materialLimits = getMaterialLimitsByID($pdo, $stockMaterial['materialLimits_id']);
    $machine = getBestMachineForMaterial($pdo, $stockMaterial['materialType']);
    $pricingConstants = pricingConstants($globals, $_SESSION['PB_profile'], $_SESSION['PB_mfgDetails'], $stockMaterial, $materialLimits, $machine, $gearDetails);
    $price = priceAndShipDate($pricingConstants, intval($quantity));
    
    echo    '<div class="accordionExpansion">
                <p id="PB_pricingJSON" style="display:none">'.json_encode($pricingConstants).'</p>
                <label for="PB_pricingQty">Quantity</label>
                <input type="number" class="qtyInput" id="PB_pricingQty" min="1" step="1" value="'.$quantity.'" onchange="changeQuantity_priceBox();">
                <p id="PB_pricingUnit">Each: $'.number_format($price['priceEach'],2,'.','').'</p>
                <p id="PB_pricingTotal">Total: $'.number_format($price['priceTotal'],2,'.','').'</p>
                <p id="PB_leadTime">Est Ship: '.$price['shipDate']->format("Y-M-d").'</p>
                
            </div>';


    //prop65 warning
    if($currentTab == $config['PB_REVIEW_PAGE']) {
        if($materialLimits['prop65'] !== null) {
                echo    '<div class="accordionExpansion">
                            <p class="p250" id="prop65warning">'.htmlspecialchars($materialLimits['prop65']).' For more information go to <a class="blueLink" href="https://www.p65warnings.ca.gov/" target="_blank">www.P65Warnings.ca.gov</a></p>                           
                        </div>';
        }
    }
}

function PB_currentTabView() {
    require_once "config_session.inc.php";
    
    $showInputs = ' style="display:none" ';
    //$showInputs = ' ';

    //default session variables
    defaultProfileVertexString();
    if (!isset($_SESSION['PB_currentTab'])) {
        $_SESSION['PB_currentTab'] = 0;
    }
    if (!isset($_SESSION['PB_profileType'])) {
        $_SESSION['PB_profileType'] = 0;
    }
    $material = "";
    if (isset($_SESSION["PB_material"])) {
        $material = ($_SESSION["PB_material"]);
    }
    $templateName = "";
    if (isset($_SESSION["PB_templateName"])) {
        $templateName = $_SESSION["PB_templateName"];
    }
    $templateValues = "";
    if (isset($_SESSION["PB_templateValues"])) {
        $templateValues = $_SESSION["PB_templateValues"];
    }
    $gearDetails = "";
    if (isset($_SESSION["PB_gearDetails"])) {
        $gearDetails = $_SESSION["PB_gearDetails"];
    }
    $profileUnits = "mm";
    if (isset($_SESSION['PB_profile']["originalUnits"])) {
        $profileUnits = $_SESSION['PB_profile']["originalUnits"];
    }
    $liveCenterDrill = "";
    if (isset($_SESSION['PB_liveCenterDrill'])) {
        $liveCenterDrill = $_SESSION['PB_liveCenterDrill'];
    }
    $quantity = 1;
    if (isset($_SESSION['PB_quantity'])) {
        $quantity = $_SESSION['PB_quantity'];
    }
    $partName = "";
    if (isset($_SESSION['PB_partName'])) {
        $partName = $_SESSION['PB_partName'];
    }

    

    //invisible session variables
    echo '<input type="text" id="PB_liveCenterDrill"' . $showInputs . 'name="PB_liveCenterDrill" value="' . $liveCenterDrill . '">';
    
    echo '<input type="text" id="PB_Create_SVGstring" name="PB_Create_SVGstring"' . $showInputs . 'value="' . htmlspecialchars($_SESSION['PB_profile']['originalSVGstring']) . '">';
    echo '<input type="text" id="PB_Create_SVGvectorizedString" name="PB_Create_SVGvectorizedString"' . $showInputs . '>';
    echo '<input type="text" id="PB_Create_units_"' . $showInputs . 'name="PB_Create_units_" value="' . htmlspecialchars($profileUnits) . '">';

    echo '<input type="text" id="PB_material"' . $showInputs . 'name="PB_material" value="' . htmlspecialchars($material) . '">';
    echo '<input type="text" id="PB_gearDetails"' . $showInputs . 'name="PB_gearDetails" value="' . htmlspecialchars($gearDetails) . '">';
    echo '<input type="text" id="PB_partName"' . $showInputs . 'name="PB_partName" value="' . htmlspecialchars($partName) . '">';
    
    
    echo '<input type="text" id="PB_templateName"' . $showInputs . 'name="PB_templateName" value="' . htmlspecialchars($templateName) . '">';
    echo '<input type="text" id="PB_templateValues"' . $showInputs . 'name="PB_templateValues" value="' . htmlspecialchars($templateValues) . '">';

    echo '<input type="number" id="PB_stepNumber"' . $showInputs . 'value="' . htmlspecialchars((string)$_SESSION['PB_currentTab']) . '">';
    echo '<input type="number" id="PB_profile"' . $showInputs . 'value="' . htmlspecialchars((string)$_SESSION['PB_profileType']) . '">';
    echo '<input type="number" id="PB_quantity" name="PB_quantity"' . $showInputs . 'value="' . htmlspecialchars((string)$quantity) . '">';
    echo '<input type="checkbox" id="PB_ignoreWarnings" class="classicCheckbox"' . $showInputs . 'name="PB_ignoreWarnings" value="">';  //not persistent

    //initializations
    if(($_SESSION['PB_currentTab'] == 0) && ($_SESSION['PB_profileType'] == 2)) {
        echo '<script> defaultTable(); </script>';
    } else if(($_SESSION['PB_currentTab'] == 0) && ($_SESSION['PB_profileType'] == 3)) {
        echo '<script> onloadTemplate(); </script>';
    } else if ($_SESSION['PB_currentTab'] == 1) {
        echo '<script> onloadMaterialPage(); </script>';
    }
    echo '<script> updateSVGviewer(); </script>';
    if($_SESSION['PB_currentTab'] > 1) {
        echo '<script>changeQuantity_priceBox();</script>';
    }

    

    //prev/next buttons
    if (($_SESSION['PB_currentTab'] != 0) || ($_SESSION['PB_profileType'] != 0)) {
        $nextText = "NEXT";
        if($_SESSION['PB_currentTab'] == 3) { $nextText = "ADD TO CART"; }
        echo '<footer class="PB_footer">';
        echo '<button class="navButton" name="PB_prevButton">BACK</button>';
        echo '<button class="navButton" name="PB_nextButton">'.$nextText.'</button>';
        echo '</footer>';
    }


}

function PB_review() {

    require_once "profile.inc.php"; 

    $materialDetails = explode(';', $_SESSION["PB_material"]);
    $material = $materialDetails[0];
    $units = $_SESSION["PB_profile"]["originalUnits"];
    $sf = 1; if($units == "mm") { $sf = 25.4; }
    $OD = (float)number_format(($_SESSION["PB_profile"]["OD"] * $sf),3,'.','');
    $length = (float)number_format(($_SESSION["PB_profile"]["length"] * $sf),3,'.','');
    $partName = ''; if(isset($_SESSION['PB_partName'])) { $partName = $_SESSION['PB_partName']; }

    $htmlString = '<div class="accordionExpansion">
                        <label for="PB_review_partName">Part Name (optional)</label>
                        <input id="PB_review_partName" type="text" onchange="changePartName();" value="' . $partName . '">
                        <p class="reviewInfo">' . $material . '<br>' . $OD . $units . ' OD<br>' . $length . $units . ' Length</p>';

    //gears
    $gears = explode(';', $_SESSION["PB_gearDetails"]);
    for($i=0; $i<sizeof($gears)-1; $i++) {
        $gear = [];
        parse_string($gears[$i], $gear);
        $gearString = '<tr><td colspan="2">' . $gear['gearType'] . '</td></tr>';
        if($gear['unitSystem'] == 'mm') { 
            $gearString = $gearString . '<tr><td>module</td><td>' . $gear['module'] . 'mm</td></tr>';
        } else {
            $gearString = $gearString . '<tr><td>diametral pitch</td><td>' . $gear['module'] . 'DP</td></tr>';
        }
        $gearString = $gearString . '<tr><td>teeth</td><td>' . $gear['numTeeth'] . '</td></tr>';
        if($gear['gearType'] == "Helical Gear") {
            $gearString =  $gearString . '<tr><td>helix angle</td><td>' . $gear['helixAngle'] . '° ' . $gear['helixDirection'] . '</td></tr>';
        }
        $gearString = $gearString . '<tr><td>Y-position</td><td>' . $gear['startPos'] . ' to ' . $gear['endPos'] . ' ' . $units . '</td></tr>';
        if(abs(floatVal($gear['profileShift'])) > 0.0001 ) {
            $gearString = $gearString . '<tr><td>profile shift</td><td>'. $gear['profileShift'] . '</td></tr>';
        }
        $gearString = $gearString . '<tr><td>pressure angle</td><td>'. $gear['pressureAngle'] . '°</td></tr>';
        
        $htmlString = $htmlString . '<div class="accordionExpansion">
                            <table class="reviewTable">
                                <colgroup>
                                    <col>
                                    <col>
                                </colgroup>' . $gearString . '
                            </table>
                        </div>';
    }

    $htmlString = $htmlString . '</div>';

    //if the user is finished editing an existing part, they will end up here with $_SESSION['requestNewOrOverwriteModal'] = 1;
    if (isset($_SESSION['requestNewOrOverwriteModal'])) {
        //create a modal with "Cancel", "Save New", or "Overwrite" options
        $htmlString = $htmlString . '<div class="modal" style="display:flex">
                    <div class="modalContent">
                        <form method="POST" action="/includes/PB_Submit_FormHandler.inc.php">
                            <p>Would you like to save this as a New Part or Overwrite the existing one?</p>
                            <div>
                                <button type="submit" name="editCancel">Cancel</button>
                                <button type="submit" name="editSaveNew">Save New</button>
                                <button type="submit" name="editOverwrite">Overwrite</button>
                            </div>
                        </form>
                    </div>
                </div>';
    }

    echo $htmlString;
}

function PB_generatePage() {
    require_once "config_session.inc.php";
    
    if (!isset($_SESSION['PB_currentTab'])) {
        $_SESSION['PB_currentTab'] = 0;
    }
    if (!isset($_SESSION['PB_profileType'])) {
        $_SESSION['PB_profileType'] = 0;
    }
    $currentTab = $_SESSION['PB_currentTab'];
    $profileType = $_SESSION['PB_profileType'];

    switch ($currentTab) {
        case 0:     //profile page
            echo '<div class="wizardStep" id="profileStep">';
            switch ($profileType) {
                case 0:     //choose type
                    echo '  <form class="profileType" id="chooseProfileStep" action="includes/PB_Submit_FormHandler.inc.php" method="post">
                                <button class="button" id="PB_Upload_Button" name="PB_Upload_Button" >Upload (coming soon)</button>
                                <p>Upload a .DXF of the revolved profile<br><br></p>
                                <button class="button" id="PB_Create_Button" name="PB_Create_Button" >Create</button>
                                <p>Create a list of arcs and lines to define the revolved profile<br><br></p>
                                <button class="button" id="PB_Template_Button" name="PB_Template_Button" >Templates</button>
                                <p>Choose from a list of templates for common items like bushings, couplers, and more<br><br></p>
                            </form>';
                    break;

                case 1:     //upload
                    echo '<div id="PB_Upload_SVG_Viewer" class="vectorViewer"></div>
                            <script>updateUploadSVGviewer()</script>
                            <div class="accordion">
                                <div class="accordionExpansion">

                                    <!-- file selector -->
                                    <div class="centeredDiv">
                                        <label for="PB_fileInput">Select DXF File:</label>
                                        <input type="file" id="PB_fileInput" accept=".dxf" onchange="uploadDXF();">
                                    </div>

                                    <!-- vertex unit selection -->
                                    <div class="centeredDiv">
                                        <label for="PB_Create_units">Units: </label>
                                        <label class="unitToggler">
                                            <input type="checkbox" class="unit-toggle" id="PB_Create_units" onchange="PB_Create_change_units();">
                                            <div class="switch-container">
                                                <div class="switch-labels">
                                                <span>in</span>
                                                <span>mm</span>
                                                </div>
                                                <div class="switch-slider"></div>
                                            </div>
                                        </label>
                                    </div>

                                    <!-- size confirmation -->
                                    <div class="centeredDiv"><p id="PB_Upload_sizeParagraph"></p></div>

                                    <!-- select Revolved Profile -->
                                    <div class="centeredDiv"><button id="PB_Upload_selectProfile">Select Revolved Profile</button></div>
                                    <div class="centeredDiv"><p>None Selected</pn></div>

                                    <!-- select Revolution Axis -->
                                    <div class="centeredDiv"><button id="PB_Upload_selectAxis">Select Revolution Axis</button></div>
                                    <div class="centeredDiv"><p>None Selected</pn></div>

                                </div>';    
                                display_SVG_errors();
                    echo '</div>';
                    break;
                case 2:     //create
                    echo '<div id="PB_Create_SVG_Viewer" class="vectorViewer"></div>
                            <div>
                                <!-- vertex unit selection -->
                                <div class="centeredDiv">
                                    <label for="PB_Create_units" style="color:white">Units: </label>
                                    <label class="unitToggler">
                                        <input type="checkbox" class="unit-toggle" id="PB_Create_units" onchange="PB_Create_change_units();">
                                        <div class="switch-container">
                                            <div class="switch-labels">
                                            <span>in</span>
                                            <span>mm</span>
                                            </div>
                                            <div class="switch-slider"></div>
                                        </div>
                                    </label>
                                </div>

                                <!-- table -->
                                <div class="centeredDiv">
                                <button id="PB_Create_addVertexRow" onclick="addRow();" >ADD After Selected</button>
                                <button id="PB_Create_deleteVertexRow" onclick="deleteRow();" >DELETE Selected</button>
                                </div>
                                <table class="dataTable" id="createProfileTable">
                                    <tr>
                                        <th>Line Type</th>
                                        <th>X (radius)</th>
                                        <th>Y (height)</th>
                                        <th>Arc Radius</th>
                                        <th>Arc Direction</th>
                                    </tr>
                                </table>
                                <div class="centeredDiv">
                                <button id="PB_Create_clearTable" onclick="clearVertexTable();" >CLEAR TABLE</button>
                                </div>';
                                display_SVG_errors();
                    echo '</div>';
                    break;
                case 3:     //template
                    echo '<div id="PB_Create_SVG_Viewer" class="vectorViewer"></div>';
                    echo '<div id="templatePanel"></div>';
                    display_SVG_errors();
                    break;
            }
            echo '</div>';
            break;
        case 1:     //material
            echo '<div class="wizardStep" id="materialStep">
                    <div id="PB_Create_SVG_Viewer" class="vectorViewer"></div>
                    <div>
                        <div class="centeredDiv">
                            <label for="PB_liveCenter" style="color:white">Enable Live Center 
                                <span class="tooltip">ⓘ
                                    <div class="tooltip-text">Enabling this will allow both sides of the part to be supported during OD cutting, allowing for longer L:D ratios and better accuracy. This will require a center drill to be added to some parts.
                                        <a href="/learn_more/helicalGears.php" target="_blank">More info</a>
                                    </div>
                                </span>
                            </label>
                            <label class="unitToggler">
                                <input type="checkbox" class="unit-toggle" id="PB_liveCenter" onchange="updateMaterial();">
                                <div class="switch-container">
                                    <div class="switch-labels">
                                    <span></span>
                                    <span></span>
                                    </div>
                                    <div class="switch-slider"></div>
                                </div>
                            </label>
                        </div>
                        <div class="centeredDiv">
                            <label for="PB_materialQuantity" style="color:white">Quantity </label>
                            <input type="number" class="integerInput" id="PB_materialQuantity" min="1" step="1" value="1" onchange="changeQuantity_materialPage();">
                        </div>';
                        fill_material_table();
                        display_material_errors();
                echo '</div>
                </div>';
            break;
        case 2:     //gears 
            echo '<div class="wizardStep" id="materialStep">
                    <div id="PB_Create_SVG_Viewer" class="vectorViewer" ></div>
                    <div>';
            priceBox();
            gearAccordion();
            fill_hob_table();
            display_gear_errors();
            echo   '</div>
                </div>';
            break;
        /*case 3:     //Threads & Holes
            echo '<div class="wizardStep" id="holesStep">
                        Threads & Holes
                    </div>';
            break;
        case 4:     //Keyways & Flats
            echo '<div class="wizardStep" id="flatsStep">
                        Keyways & Flats
                    </div>';
            break;*/
        case 3:     //review
            echo '<div class="wizardStep" id="reviewStep">
                    <div id="PB_Create_SVG_Viewer" class="vectorViewer"></div>
                    <div>';
                    priceBox();
            echo        '<div class="centeredDiv">';
                        PB_review();
            echo       '</div>
                    </div>
                 </div>';
            break;

    }
    include $_SERVER['DOCUMENT_ROOT']."/addedToCartModal.php";
}

function gearAccordion() {
    require_once "config_session.inc.php";
    
    if (!isset($_SESSION['PB_gearDetails'])) {
        $_SESSION['PB_gearDetails'] = "";
    }

    echo '<div id="PB_gearAccordion" class="accordion"></div>'; 
    
    

}


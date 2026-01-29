<?php

declare(strict_types=1);

function getAllMaterialInfo(int $materialLimitsID) {

    //connect to database
    require $_SERVER['DOCUMENT_ROOT']."/includes/databaseHandler.inc.php"; 
    require_once "materialDB_model.php";
    require_once "partBuilder_model.inc.php";

    $materialLimits = getMaterialLimitsByID($pdo, $materialLimitsID);
    $machine = getBestMachineForMaterial($pdo, $materialLimits['materialType']);
    $materialVariants = getStockMaterialsByLimitsID($pdo, $materialLimits['id']);
    $materialProperties = getMaterialPropertiesByID($pdo, $materialLimits['materials_id']);

    $colors = [];
    $maxDiameter = 0;
    //search through variants to find max diameter and all unique colors
    for($i=0; $i<sizeof($materialVariants); $i++) {
        if ($materialVariants[$i]['color'] != null) {
            $colors[] = $materialVariants[$i]['color'];
        }
        if($maxDiameter < $materialVariants[$i]['diameter_in']) {
            $maxDiameter = $materialVariants[$i]['diameter_in'];
        }
    }
    $colors = array_unique($colors);

    //give some margin for stock diameter/roundness tolerances
    $maxDiameter = $maxDiameter * 0.97;

    $materialLimitArray = [];
    //copy important databases into one big mega-array
    $materialLimitArray['materialLimits'] = $materialLimits;
    $materialLimitArray['materialProperties'] = $materialProperties;
    $materialLimitArray['machineID'] = $machine['id'];

    //add calculated values
    $materialLimitArray['materialMaxOD_in'] = $maxDiameter;
    $materialLimitArray['colors'] = $colors;

    return $materialLimitArray;

}

function getMachineLimitArray(int $machineID) {

    //connect to database
    require $_SERVER['DOCUMENT_ROOT']."/includes/databaseHandler.inc.php"; 
    require_once "partBuilder_model.inc.php";

    $machine = get_machineByID($pdo, $machineID);
    $maxDiameter = $machine['maxWorkDiameter_in'];

    //tool groups
    $groovingTools = get_toolsByType($pdo, 'grooving tool', $machine['id']);
    $endmillTools = get_toolsByType($pdo, 'endmill', $machine['id']);
    $boringTools = get_toolsByType($pdo, 'boring bar', $machine['id']);
    $hobbingTools = get_toolsByType($pdo, 'hob', $machine['id']);

    $machineLimitArray = [];
    //copy important databases into one big mega-array
    $machineLimitArray['machine'] = $machine;
    $machineLimitArray['groovingTools'] = $groovingTools;
    $machineLimitArray['endmillTools'] = $endmillTools;
    $machineLimitArray['boringTools'] = $boringTools;
    $machineLimitArray['hobbingTools'] = $hobbingTools;

    //add calculated values
    $machineLimitArray['machineMaxOD_in'] = $maxDiameter;

    return $machineLimitArray;

}

function getMaterialLimitArray(int $materialLimitsID) {

    $material = getAllMaterialInfo($materialLimitsID);
    $machine = getMachineLimitArray($material['machineID']);
    $maxDiameter = min($material['materialMaxOD_in'], $machine['machineMaxOD_in']);
    $result = array_merge($material, $machine);
    $result['maxOD_in'] = $maxDiameter;
    return $result;
}
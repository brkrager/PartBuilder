<?php

declare(strict_types=1);
require_once $_SERVER['DOCUMENT_ROOT'].'/includes/config_session.inc.php';


function getMaterials(object $pdo) {

    $query = "SELECT * FROM materials;";      //prepare SQL code
    $stmt = $pdo->prepare($query);
    $stmt->execute();

    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $pdo = null;
    $stmt = null;
    return $result;

}

function getShaftTorqueMaterials(object $pdo) {

    $query = "SELECT * FROM materials WHERE (ultimateStrength_MPa IS NOT NULL OR shearStrength_MPa IS NOT NULL) AND ((elasticModulus_GPa IS NOT NULL AND poissonRatio IS NOT NULL) OR (shearModulus_GPa IS NOT NULL));";      //prepare SQL code
    $stmt = $pdo->prepare($query);
    $stmt->execute();

    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $pdo = null;
    $stmt = null;
    return $result;

}

//get an array that contains all the "materialLimits" entries for materials that are carried in "stockMaterials"
function getStockMaterialforCards(object $pdo) {

    $query = "SELECT DISTINCT materialLimits_id FROM stockmaterials;";      //prepare SQL code
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $materials = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $result = [];
    for($i = 0; $i < sizeof($materials); $i++) {

        $matID = $materials[$i]['materialLimits_id'];
        $query = "SELECT * FROM materialLimits WHERE id = :matID;";      //prepare SQL code
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(":matID", $matID);
        $stmt->execute();
        $materialLimits = $stmt->fetch(PDO::FETCH_ASSOC);

        $result[$i] = $materialLimits;
    }

    $pdo = null;
    $stmt = null;
    return $result;

}

function getMaterialLimitsByName(object $pdo, string $name) {
    $query = "SELECT * FROM materialLimits WHERE commonName = :materialName;";      //prepare SQL code
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(":materialName", $name);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    $pdo = null;
    $stmt = null;
    return $result;
}

function getMaterialLimitsByID(object $pdo, int $id) {
    $query = "SELECT * FROM materialLimits WHERE id = :id;";      //prepare SQL code
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(":id", $id);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    $pdo = null;
    $stmt = null;
    return $result;
}

function get_allMaterialLimits(object $pdo) {
    $query = "SELECT * FROM materialLimits;";      //prepare SQL code
    $stmt = $pdo->prepare($query);
    $stmt->execute();

    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $pdo = null;
    $stmt = null;
    return $result;
}


//returns the machine with the largest maxWorkDiameter that is registered for the materialType
function getBestMachineForMaterial(object $pdo, string $materialType) {
    $query = "SELECT * FROM machines;";      //prepare SQL code
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $machines = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $machineID = selectMachineIDforMaterial($machines, $materialType);
    $machineIndex = indexOfID($machines, $machineID);

    $pdo = null;
    $stmt = null;
    if($machineIndex < 0) { return null; }
    return $machines[$machineIndex];
}

function getStockMaterialsByLimitsID($pdo, $materialLimits_id) {
    $query = "SELECT * FROM stockmaterials WHERE materialLimits_id = :id;";      //prepare SQL code
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(":id", $materialLimits_id);
    $stmt->execute();
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $pdo = null;
    $stmt = null;
    return $result;
}

function getMaterialPropertiesByID($pdo, $id) {
    $query = "SELECT * FROM materials WHERE id = :id;";      //prepare SQL code
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(":id", $id);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    $pdo = null;
    $stmt = null;
    return $result;
}

function selectMachineIDforMaterial(array $machines, string $materialType) {
    $maxDiameter = 0.0;
    $maxDiameterID = -1;
    for($i = 0; $i < sizeof($machines); $i++) {
        if(str_contains($machines[$i]['materials'], $materialType)) {
            if($machines[$i]['maxWorkDiameter_in'] > $maxDiameter) {
                $maxDiameter = $machines[$i]['maxWorkDiameter_in'];
                $maxDiameterID = $machines[$i]['id'];
            }
        }
    }
    return $maxDiameterID;
}

function indexOfID(array $array, int $ID) {
    for ($i=0; $i<sizeof($array); $i++) {
        if ($array[$i]['id'] == $ID) {
            return $i;
        }
    }
    return -1;
}
<?php

declare(strict_types=1);
require_once 'config_session.inc.php';


function get_stockMaterials(object $pdo, bool $showDisabled=true) {

    $query = "SELECT * FROM stockmaterials WHERE en=1;";      //prepare SQL code
    if ($showDisabled) { $query = "SELECT * FROM stockmaterials;"; }
    $stmt = $pdo->prepare($query);
    $stmt->execute();

    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $pdo = null;
    $stmt = null;
    return $result;

}


function get_validStockMaterials(object $pdo, float $OD, bool $showDisabled=true) {

    $query = "SELECT DISTINCT commonName FROM stockmaterials WHERE diameter_in > :od AND en=1;";      //prepare SQL code
    if ($showDisabled) { $query = "SELECT DISTINCT commonName FROM stockmaterials WHERE diameter_in > :od;"; }
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(":od", $OD);
    $stmt->execute();

    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $validArray = [];
    foreach($result as $material) {
        $query = "SELECT * FROM stockmaterials WHERE commonName = :material AND diameter_in >= :od AND en=1;";      //prepare SQL code
        if ($showDisabled) { $query = "SELECT * FROM stockmaterials WHERE commonName = :material AND diameter_in >= :od;"; }
 
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(":material", $material['commonName']);
        $stmt->bindParam(":od", $OD);
        $stmt->execute();

        $sizelist = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $minSize = $sizelist[0]['diameter_in'];
        $minSizeObj = $sizelist[0];
        foreach($sizelist as $size) {
            if($size['diameter_in'] < $minSize) {
                $minSize = $size['diameter_in'];
                $minSizeObj = $size;
            }
        }

        array_push($validArray, $minSizeObj);
    }
    $pdo = null;
    $stmt = null;
    return $validArray;

}

function get_uniqueStockMaterials(object $pdo, bool $showDisabled=true) {

    $query = "SELECT DISTINCT commonName FROM stockmaterials AND en=1;";      //prepare SQL code
    if ($showDisabled) { $query = "SELECT DISTINCT commonName FROM stockmaterials;"; }
    $stmt = $pdo->prepare($query);
    $stmt->execute();

    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $fullMaterials = [];
    foreach($result as $material) {
        $query = "SELECT * FROM stockmaterials WHERE commonName = :material AND en=1;";      //prepare SQL code
        if($showDisabled) { $query = "SELECT * FROM stockmaterials WHERE commonName = :material;"; }
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(":material", $material['commonName']);
        $stmt->execute();

        $fullMaterial = $stmt->fetch(PDO::FETCH_ASSOC);
        array_push($fullMaterials, $fullMaterial);
    }
    $pdo = null;
    $stmt = null;
    return $fullMaterials;
}


function get_stockMaterialByID(object $pdo, int $materialID) {

    $query = "SELECT * FROM stockmaterials WHERE id = :material;";      //prepare SQL code
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(":material", $materialID);
    $stmt->execute();

    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $pdo = null;
    $stmt = null;
    return $result;

    //returns the database object for the material if it is in the database
    //returns false if it is not 

}

function get_stockMaterialByName(object $pdo, string $materialName, bool $showDisabled=true) {

    $query = "SELECT * FROM stockmaterials WHERE (commonName = :material) AND en=1;";      //prepare SQL code
    if($showDisabled) { $query = "SELECT * FROM stockmaterials WHERE (commonName = :material);"; }
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(":material", $materialName);
    $stmt->execute();

    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $pdo = null;
    $stmt = null;
    return $result;

    //returns the database object for the material if it is in the database
    //returns false if it is not 

}


function get_stockMaterialByNameAndDiameter(object $pdo, string $materialName, float $diameter) {

    $query = "SELECT * FROM stockmaterials WHERE (commonName = :material) AND (diameter_in >= :od) AND (en = 1) ORDER BY diameter_in ASC;";      //prepare SQL code
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(":material", $materialName);
    $stmt->bindParam(":od", $diameter);
    $stmt->execute();

    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if($result) { return $result[0]; }
    $pdo = null;
    $stmt = null;
    return $result;

    //returns the database object for the material if it is in the database
    //returns false if it is not 

}

function get_stockMaterialByTypeAndDiameter(object $pdo, string $materialType, float $diameter) {

    $query = "SELECT * FROM stockmaterials WHERE (materialType = :material) AND (diameter_in >= :od) AND (en = 1) ORDER BY diameter_in ASC;";      //prepare SQL code
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(":material", $materialType);
    $stmt->bindParam(":od", $diameter);
    $stmt->execute();

    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if($result) { return $result[0]; }
    $pdo = null;
    $stmt = null;
    return $result;

    //returns the database object for the material if it is in the database
    //returns false if it is not 

}



function get_allMachines(object $pdo) {
    $query = "SELECT * FROM machines;";      //prepare SQL code
    $stmt = $pdo->prepare($query);
    $stmt->execute();

    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $pdo = null;
    $stmt = null;
    return $result;
}

function get_machineByID(object $pdo, int $ID) {
    $query = "SELECT * FROM machines WHERE id = :id;";      //prepare SQL code
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(":id", $ID);
    $stmt->execute();

    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $pdo = null;
    $stmt = null;
    return $result;
}

function get_toolsByType(object $pdo, string $toolType, int $machine_id=0, bool $allowDisabled=false) {

    $query = "";
    $enableReq = " AND (en = 1)";
    if($allowDisabled) { $enableReq = ""; }
    //if machine_id = 0, returns all tools across all machines
    if ($machine_id == 0) {
        $query = "SELECT DISTINCT * FROM tools WHERE (toolType = :toolType)".$enableReq.";";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(":toolType", $toolType);
    } else {
        $query = "SELECT DISTINCT * FROM tools WHERE (toolType = :toolType) AND (machine_id = :machine_id) ".$enableReq." ORDER BY toolNum ASC;";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(":toolType", $toolType);
        $stmt->bindParam(":machine_id", $machine_id);
    }
    $stmt->execute();

    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    return $result;

}

/* I don't think this is used
function get_tool(object $pdo, string $toolName, bool $allowDisabled=false) {

    $enableReq = " AND (en = 1)";
    if($allowDisabled) { $enableReq = ""; }
    $query = "SELECT * FROM tools WHERE toolName = :toolName".$enableReq.";";      //prepare SQL code
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(":toolName", $toolName);
    $stmt->execute();

    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result;

    //returns the database object for the material if it is in the database
    //returns false if it is not 
}*/

function get_toolByNum(object $pdo, int $toolNum, int $machine_id, bool $allowDisabled=false) {

    $enableReq = " AND (en = 1)";
    if($allowDisabled) { $enableReq = ""; }
    $query = "SELECT * FROM tools WHERE (toolNum = :toolNum) AND (machine_id = :machine_id)".$enableReq.";";
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(":toolNum", $toolNum);
    $stmt->bindParam(":machine_id", $machine_id);
    $stmt->execute();

    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result;

    //returns the database object for the material if it is in the database
    //returns false if it is not 
}

//returns the largest tool that can fit inside the diameter given
function get_largest_tool(object $pdo, string $tooltype, float $diameter, int $machine_id, bool $allowDisabled=false) {

    $enableReq = " AND (en = 1)";
    if($allowDisabled) { $enableReq = ""; }
    $query = "SELECT * FROM tools WHERE (toolType = :toolType) AND (machine_id = :machine_id)".$enableReq.";";      //prepare SQL code
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(":toolType", $tooltype);
    $stmt->bindParam(":machine_id", $machine_id);
    $stmt->execute();

    $tools = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if(!$tools) { return false; }
    $result = null;
    $resultDiameter = 0.0;
    foreach($tools as $tool) {
        if(($tool["toolDiameter"] <= $diameter) && ($tool["toolDiameter"] > $resultDiameter)) {
            $result = $tool;
            $resultDiameter = $tool["toolDiameter"];
        }
    }
    return $result;
}

//returns the smallest tool in the database
function get_smallest_tool(object $pdo, string $tooltype, int $machine_id, bool $allowDisabled=false) {

    $enableReq = " AND (en = 1)";
    if($allowDisabled) { $enableReq = ""; }
    $query = "SELECT * FROM tools WHERE (toolType = :toolType) AND (machine_id = :machine_id)".$enableReq.";";      //prepare SQL code
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(":toolType", $tooltype);
    $stmt->bindParam(":machine_id", $machine_id);
    $stmt->execute();

    $tools = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if(!$tools) { return false; }
    $result = $tools[0];
    foreach($tools as $tool) {
        if($tool["toolDiameter"] < $result["toolDiameter"]) {
            $result = $tool;
        }
    }
    return $result;
}

function get_hobbing_tool(object $pdo, string $toolName, float $pressureAngle, int $machine_id, bool $allowDisabled=false) {

    $enableReq = " AND (en = 1)";
    if($allowDisabled) { $enableReq = ""; }
    $query = "SELECT * FROM tools WHERE (toolType = 'hob') AND (toolName = :toolName) AND ABS(pressureAngle - :pressureAngle) < 0.001 AND (machine_id = :machine_id)".$enableReq.";";      //prepare SQL code
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(":toolName", $toolName);
    $stmt->bindParam(":pressureAngle", $pressureAngle);
    $stmt->bindParam(":machine_id", $machine_id);
    $stmt->execute();

    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result;
}


//returns the next largest drill (larger than $diameter)
/* I dont think this is used
function get_next_largest_drill(object $pdo, float $diameter, bool $allowDisabled=false) {

    $enableReq = " AND (en = 1)";
    if($allowDisabled) { $enableReq = ""; }
    $query = "SELECT * FROM tools WHERE toolType = :toolType AND toolDiameter > :diameter".$enableReq.";";      //prepare SQL code
    $stmt = $pdo->prepare($query);
    $tooltype = "drill";
    $stmt->bindParam(":toolType", $tooltype);
    $stmt->bindParam(":diameter", $diameter);
    $stmt->execute();

    $tools = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if(!$tools) { return false; }
    $result = $tools[0];
    foreach($tools as $tool) {
        if($tool["toolDiameter"] < $result["toolDiameter"]) {
            $result = $tool;
        }
    }
    return $result;
}*/

//saves the existing profile in session variables to a new entry in the PB_profiles database
function saveProfile(object $pdo) {
    $query = "INSERT INTO PB_profiles (users_id, PB_profileType, templateValues, originalSVGstring, vectorizedSVGstring, originalUnits, axisString) 
                VALUES (:user_id, :PB_profileType, :templateValues, :originalSVGstring, :vectorizedSVGstring, :originalUnits, :axisString);";
    $stmt = $pdo->prepare($query);

    $templateValues = null;
    if(isset($_SESSION['PB_templateValues'])) { $templateValues = $_SESSION['PB_templateValues']; }
    $stmt->bindParam(":user_id", $_SESSION['user_id']);
    $stmt->bindParam(":PB_profileType", $_SESSION['PB_profileType']);
    $stmt->bindParam(":templateValues", $templateValues);
    $stmt->bindParam(":originalSVGstring", $_SESSION['PB_profile']['originalSVGstring']);
    $stmt->bindParam(":vectorizedSVGstring", $_SESSION['PB_profile']['vectorizedSVGstring']);
    $stmt->bindParam(":originalUnits", $_SESSION['PB_profile']['originalUnits']);
    $stmt->bindParam(":axisString", $_SESSION['PB_profile']['axisString']);
    $stmt->execute();
    $partID = $pdo->lastInsertId();
    return $partID;
}

//saves the existing part in session variables to a new entry in the parts database
function savePart(object $pdo, int $profile_id) {
    $query = "INSERT INTO parts (users_id, part_name, profile_id, PB_material, PB_gearDetails, profileUnits, acetalMachineTime, requiredStickout, usedLength, toolChanges) 
                VALUES (:user_id, :part_name, :profile_id, :PB_material, :PB_gearDetails, :profileUnits, :acetalMachineTime, :requiredStickout, :usedLength, :toolChanges);";
    $stmt = $pdo->prepare($query);

    $stmt->bindParam(":user_id", $_SESSION['user_id']);
    $stmt->bindParam(":part_name", $_SESSION['PB_partName']);
    $stmt->bindParam(":profile_id", $profile_id);
    $stmt->bindParam(":PB_material", $_SESSION['PB_material']);
    $stmt->bindParam(":PB_gearDetails", $_SESSION['PB_gearDetails']);
    $stmt->bindParam(":profileUnits", $_SESSION['PB_profile']['originalUnits']);
    $stmt->bindParam(":acetalMachineTime", $_SESSION['PB_mfgDetails']['acetalMachineTime']);
    $stmt->bindParam(":requiredStickout", $_SESSION['PB_mfgDetails']['requiredStickout']);
    $stmt->bindParam(":usedLength", $_SESSION['PB_mfgDetails']['usedLength']);
    $stmt->bindParam(":toolChanges", $_SESSION['PB_mfgDetails']['toolChanges']);
    $stmt->execute();
    $partID = $pdo->lastInsertId();
    return $partID;
}

function getGlobals(object $pdo) {
    $query = "SELECT * FROM cogchamp_global WHERE id = 1;";      //prepare SQL code
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result;
}
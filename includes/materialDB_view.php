<?php

declare(strict_types=1);
require_once $_SERVER['DOCUMENT_ROOT'].'/includes/config_session.inc.php';


function fillMechCalcsMaterialsTable() {

    //connect to database
    require_once $_SERVER['DOCUMENT_ROOT']."/includes/databaseHandler.inc.php"; 
    require_once "materialDB_model.php";

    $materialTable = getMaterials($pdo);
    $numMaterials = sizeof($materialTable);

    for($i = 0; $i<$numMaterials; $i++) {
        echo ('<tr><td>' . $materialTable[$i]["commonName"] . '</td>
                <td>' . $materialTable[$i]["density_gpcc"] . '</td>
                <td>' . $materialTable[$i]["yieldStrength_MPa"] . '</td>
                <td>' . $materialTable[$i]["ultimateStrength_MPa"] . '</td>
                <td>' . $materialTable[$i]["shearStrength_MPa"] . '</td>
                <td>' . $materialTable[$i]["flexuralStrength_MPa"] . '</td>
                <td>' . $materialTable[$i]["elasticModulus_GPa"] . '</td>
                <td>' . $materialTable[$i]["shearModulus_GPa"] . '</td>
                <td>' . $materialTable[$i]["flexuralModulus_GPa"] . '</td>
                <td>' . $materialTable[$i]["poissonRatio"] . '</td>
                <td>' . $materialTable[$i]["hardness"] . '</td>
                <td>' . $materialTable[$i]["elongationAtBreak"] . '</td>
                <td>' . $materialTable[$i]["elongationAtYield"] . '</td>
                </tr>');
    }

}


function fillShaftTorqueMaterialsTable() {

    //connect to database
    require_once $_SERVER['DOCUMENT_ROOT']."/includes/databaseHandler.inc.php"; 
    require_once "materialDB_model.php";

    $materialTable = getShaftTorqueMaterials($pdo);
    $numMaterials = sizeof($materialTable);

    for($i = 0; $i<$numMaterials; $i++) {
        $shearStrength = $materialTable[$i]["shearStrength_MPa"];
        $shearModulus = $materialTable[$i]["shearModulus_GPa"];

        if(is_null($shearStrength)) {
            $materialClass = $materialTable[$i]["materialClass"];
            if($materialClass == "thermoplastic") {
                $shearStrength = 0.75 * $materialTable[$i]["ultimateStrength_MPa"];
            } else if($materialClass == "aluminum_alloy") {
                $shearStrength = 0.65 * $materialTable[$i]["ultimateStrength_MPa"];
            } else if($materialClass == "carbon_steel") {
                $shearStrength = 0.75 * $materialTable[$i]["ultimateStrength_MPa"];
            } else if($materialClass == "alloy_steel") {
                $shearStrength = 0.75 * $materialTable[$i]["ultimateStrength_MPa"];
            } else if($materialClass == "stainless_steel") {
                $shearStrength = 0.75 * $materialTable[$i]["ultimateStrength_MPa"];
            } else if($materialClass == "tool_steel") {
                $shearStrength = 0.75 * $materialTable[$i]["ultimateStrength_MPa"];
            } else if($materialClass == "cast_iron") {
                $shearStrength = 1.3 * $materialTable[$i]["ultimateStrength_MPa"];
            } else {
                $shearStrength = 0.6 * $materialTable[$i]["ultimateStrength_MPa"];
            }
        }

        if(is_null($shearModulus)) {
            $shearModulus = $materialTable[$i]["elasticModulus_GPa"] / (2 * (1 + $materialTable[$i]["poissonRatio"]));
        }

        echo ('<tr><td>' . $materialTable[$i]["id"] . '</td>
                <td>' . $materialTable[$i]["commonName"] . '</td>
                <td>' . (float)number_format(($shearStrength),3,'.','') . '</td>
                <td>' . (float)number_format(($shearModulus),3,'.','') . '</td>
                </tr>');
    }

}

function listStockMaterialCards() {

    //connect to database
    require_once $_SERVER['DOCUMENT_ROOT']."/includes/databaseHandler.inc.php"; 
    require_once "materialDB_model.php";
    

    $materials = getStockMaterialforCards($pdo);
    $numMaterials = sizeof($materials);
    //print_r( $materialLimits);

    for($i = 0; $i<$numMaterials; $i++) {
        $name = $materials[$i]['commonName'];
        echo '<a href="/materials/'.preg_replace('/\s+/', '', $name).'.php" class="materialCard" > 
                <img src="/resources/materials/'.$name.'.jpg">
                <div>
                    <h4>'. $name . '</h4>
                    <h5></h5>
                </div>
            </a>';
    }

}

function createMaterialLimitsTable($materialLimitsID) {

    require_once "materialDB_contr.php";

    $mat = getMaterialLimitArray($materialLimitsID);

    echo '<p>'.$mat['materialProperties']['description'].'</p>
    
    
        <table class="infoTable">
            <colgroup>
                <col style="width: 40%;">
                <col style="width: 20%;">
                <col style="width: 40%;">
            </colgroup>
            <tr>
                <th colspan="3">Overall Sizes</th>
            </tr>
            <tr>
                <td>Largest Outside Diameter (OD<sub>max</sub>)</td>
                <td>'.$mat['maxOD_in'].' in</td>
                <td> </td>
            </tr>
            <tr>
                <td>Max Length (L), no bored features</td>
                <td>'.$mat['machine']['maxWorkLength_noBore_in'].' in</td>
                <td>Limited by machine clearance.</td>
            </tr>
            <tr>
                <td>Max Length (L), with bored features</td>
                <td>'.$mat['machine']['maxWorkLength_bore_in'].' in</td>
                <td>Features cut into the face of the part require more room for the tool to move into the part, subtracting from available room in the machine.</td>
            </tr>
            <tr>
                <td>Minimum Wall Thickness</td>
                <td>'.$mat['materialLimits']['minWallThickness_in'].' in</td>
                <td> </td>
            </tr>
            <tr>
                <td>Max L:D ratio with no Live Center</td>
                <td>'.$mat['materialLimits']['maxLDratio_noTailstock'].'</td>
                <td>If the part is too long compared to its diameter, the cutting forces will push the part away, causing inaccurate dimensions. Allowing for a Live Center can help exceed this limit.</td>
            </tr>
            <tr>
                <td>Max L:D ratio with Live Center</td>
                <td>'.$mat['materialLimits']['maxLDratio_Tailstock'].'</td>
                <td>Even with a Live Center supporting the end of the part, cutting forces near the middle of a long part can cause deflection and inaccurate dimensions.</td>
            </tr>
        </table>
        <table class="infoTable">
            <colgroup>
                <col style="width: 40%;">
                <col style="width: 20%;">
                <col style="width: 40%;">
            </colgroup>
            <tr>
                <th colspan="3">Feature Sizes</th>
            </tr>
            <tr>
                <td rowspan="'.sizeof($mat['groovingTools']).'">Maximum Radial Step</td>';
                //radial step (dependent on grooving tools)
    for ($i=0; $i<sizeof($mat['groovingTools']); $i++) {
        echo   '<td>'.number_format(($mat['groovingTools'][$i]['fluteLength']),3,'.','').' in</td>
                <td>'.number_format(($mat['groovingTools'][$i]['toolDiameter'] + 0.001),3,'.','').' in minimum groove width</td>
            </tr>
            <tr>';
    }
    echo       '<td rowspan="'.sizeof($mat['endmillTools']).'">Maximum Boring Depth</td>';
    //boring depth (dependent on boring bars)
    for ($i=0; $i<sizeof($mat['boringTools']); $i++) {
        echo   '<td>'.number_format(($mat['boringTools'][$i]['lengthBelowHolder'] - 0.01),3,'.','').' in</td>
                <td>For hole diameters '.number_format(($mat['boringTools'][$i]['toolDiameter'] + 0.008),3,'.','').' in and larger</td>
            </tr>
            <tr>';
    }
    echo       '<td rowspan="'.sizeof($mat['groovingTools']).'">Minimum Groove Width</td>';
                //groove width
    for ($i=0; $i<sizeof($mat['groovingTools']); $i++) {
        echo   '<td>'.number_format(($mat['groovingTools'][$i]['toolDiameter'] + 0.001),3,'.','').' in</td>
                <td>'.number_format(($mat['groovingTools'][$i]['fluteLength']),3,'.','').' in maximum depth</td>
            </tr>
            <tr>';
    }
    echo       /*'<td>Internal Threads</td>
                <td> </td>
                <td> </td>
            </tr>
            <tr>
                <td>External Threads</td>
                <td> </td>
                <td> </td>
            </tr>
            </tr>
            <tr>*/
        '</table>
        <table class="infoTable">
            <colgroup>
                <col style="width: 40%;">
                <col style="width: 20%;">
                <col style="width: 40%;">
            </colgroup>
            <tr>
                <th colspan="3">Gears</th>
            </tr>
            <tr>
                <td>Minimum Number of Teeth</td>
                <td>12</td>
                <td>Our gears are made by hobbing or single-tooth cutting, both of which have limitations under a tooth count of 12.</td>
            </tr>
            <tr>
                <td>Maximum Helix Angle, Helical Gears</td>
                <td>'.$mat['machine']['maxBaxisHobbingAngle_deg'].'°</td>
                <td>Limited by machine clearance.</td>
            </tr>
            <tr>
                <td rowspan="'.sizeof($mat['hobbingTools']).'">Available Tooth Sizes</td>';
                //modules/DPs (dependent on hobs and gearcutters)
    for ($i=0; $i<sizeof($mat['hobbingTools']); $i++) {
        echo   '<td>'.$mat['hobbingTools'][$i]['toolName'].'</td>
                <td>'.$mat['hobbingTools'][$i]['pressureAngle'].'° pressure angle</td>
            </tr>
            <tr>';
    }
    echo       '<td>Maximum Gouge</td>
                <td>3 times module</td>
                <td>The maximum allowable distance for the gear cutting tool to enter the part. Features nearby to the gear surface will get gouged if they are too close.</td>
            </tr>
            <tr>
                <td>Maximum Number of Gears per Part</td>
                <td>4</td>
                <td>Be aware of gouging when combining gears in one part. See: How to Make Stacked Compound Gears and Herringbone Gears</td>
            </tr>

        </table>
        <table class="infoTable">
            <colgroup>
                <col style="width: 40%;">
                <col style="width: 20%;">
                <col style="width: 40%;">
            </colgroup>
            <tr>
                <th colspan="3">Tolerances</th>
            </tr>
            <tr>
                <td>Diameter Tolerance</td>
                <td>±0.005 in</td>
                <td> </td>
            </tr>
            <tr>
                <td>Length Tolerance</td>
                <td>±0.005 in</td>
                <td> </td>
            </tr>
            
            <tr>
                <td>Gear Class</td>
                <td> </td>
                <td> </td>
            </tr>
        </table>
        <table class="infoTable">
            <colgroup>
                <col style="width: 40%;">
                <col style="width: 20%;">
                <col style="width: 40%;">
            </colgroup>
            <tr>
                <th colspan="3">Material Properties</th>
            </tr>
            <tr>
                <td colspan="3">Not tested or guaranteed. Use appropriate safety factors in design.</td>
            </tr>';
            /*<tr>
                <td>Thread Tolerance</td>
                <td> </td>
                <td> </td>
            </tr>*/
    if ($mat['materialProperties']['unsName'] != null) {
        echo '<tr>
                <td>UNS name</td>
                <td>'.$mat['materialProperties']['unsName'].'</td>
                <td> </td>
            </tr>';
    }
    echo   '<tr>
                <td>Density</td>
                <td>'.$mat['materialProperties']['density_gpcc'].' g/cc</td>
                <td> </td>
            </tr>
            <tr>
                <td>Yield Strength</td>
                <td>'.$mat['materialProperties']['yieldStrength_MPa'].' MPa</td>
                <td> </td>
            </tr>
            <tr>
                <td>Ultimate Strength</td>
                <td>'.$mat['materialProperties']['ultimateStrength_MPa'].' MPa</td>
                <td> </td>
            </tr>
            <tr>
                <td>Elastic Modulus</td>
                <td>'.$mat['materialProperties']['elasticModulus_GPa'].' GPa</td>
                <td> </td>
            </tr>
            <tr>
                <td>Hardness</td>
                <td>'.$mat['materialProperties']['hardness'].'</td>
                <td> </td>
            </tr>

        </table>';
}
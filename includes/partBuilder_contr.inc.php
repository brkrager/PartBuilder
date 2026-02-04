<?php

declare(strict_types=1);
require_once 'partBuilder_model.inc.php';
require_once 'profile.inc.php';
require_once 'SVGchecker.inc.php';
require_once 'cam.inc.php';


//determines if the user can continue to the next page based on errors/warnings
//returns false if the user must stop and fix errors, or warnings exist without ignoring them
//returns true if the user can continue
function canContinue(array $errors) {
    $numWarnings = 0;
    $numErrors = 0;
    foreach ($errors as $error) {
        if (preg_match("/ERROR: /", $error)) {
            $numErrors++;
        } else if (preg_match("/WARNING: /", $error)) {
            $numWarnings++;
        }
    }
    if($numErrors > 0) {
        return false;
    } else if (!isset($_SESSION['PB_ignoreWarnings'])) {
        if($numWarnings > 0) {
            return false;
        }
    }
    return true;
}

function getTemplateErrors() {
    $errors = [];

    //check that templateName is not empty
    if($_SESSION['PB_templateName'] == "") {
        $errors['emptyTemplateName'] = "ERROR: Select a Template";
        return $errors;
    }

    //check that templateValues is not empty
    if($_SESSION['PB_templateValues'] == "") {
        $errors['emptyTemplateValues'] = "ERROR: Template has no values";
    }

    return $errors;
}

function getProfileErrors() {

    $errors = [];

    //user input
    $profileArray = $_SESSION['PB_profile'];

    //check for at least 3 points 
    if($profileArray['numVertices'] < 3) {
        $errors["minVertices"] = "ERROR: Not enough vertices; this part has no volume";
        return $errors;
    }

    //check for self-intersection
    if (detectSelfIntersection($profileArray['vertexArray'])) {
        $errors["selfIntersection"] = "ERROR: The profile intersects itself";
    }

    //check for radius crossing the axis
    $minR = $profileArray['minMax']['minY'];
    $maxR = $profileArray['minMax']['maxY'];
    if(($minR < -0.00001) && ($maxR > 0.00001)) {
        $errors["negativeRadius"] = "ERROR: The profile crosses through the axis of revolution";
    } 

    //check for only line elements
    /*if(preg_match("/[A-DF-KN-Y]/i", $profileArray['vectorizedSVGstring'])) {
        $errors["curvedLineType"] = "ERROR: The profile contains unknown line types, please vectorize them";
    }*/

    //check for double-crossing in X and Y from corner 0 to 1 (no ID grooves or undercuts)
    $direction = 0; if($profileArray['area'] < -0.00001) { $direction = 1; }
    $IDcrossings = checkCrossings($profileArray['vertexArray'], $profileArray['corners'][0], $profileArray['corners'][1], $direction);
        if(($IDcrossings[0] > 1) || ($IDcrossings[1] > 1)) {
            $errors["IDgrooves"] = "ERROR: The profile contains unreachable internal elements such as ID grooves or backside chamfers";
        }
    
    //check for single-crossing in X from corner 1 to 2 (no face grooves)
    $faceCrossings = checkCrossings($profileArray['vertexArray'], $profileArray['corners'][1], $profileArray['corners'][2], $direction); 
    if($faceCrossings[0] > 1) {
        $errors["FaceGrooves"] = "ERROR: The profile contains a face groove";
    }

    //check for double-crossing in X from corner 2 to 3 (no face grooves on outer surface)
    $ODcrossings = checkCrossings($profileArray['vertexArray'], $profileArray['corners'][2], $profileArray['corners'][3], $direction); 
    if($ODcrossings[0] > 1) {
        $errors["ODfaceGrooves"] = "ERROR: The profile contains an unreachable overhang on the outer surface";
    }

    //check for single-crossing in X from corner 3 to 0 (no features on parting face)
    $partCrossings = checkCrossings($profileArray['vertexArray'], $profileArray['corners'][3], $profileArray['corners'][0], $direction); 
    if($partCrossings[0] > 1) {
        $errors["PartGrooves"] = "ERROR: The profile contains a groove on the parting face";
    }

    //check for cone point at the bottom of a blind bore (would need a specialized tool)
    $IDvertexArray = $profileArray['IDvertexArray'];
    $n = sizeof($IDvertexArray);
    if(($IDvertexArray[$n-1]['y'] > 0.0001) && ($IDvertexArray[0]['y'] < 0.0001)) {
        //has a blind bore
        $i=1;
        while (($IDvertexArray[$i]['y'] < 0.0001) && ($i < $n-1)) {
            //find the deepest non-zero diameter
            $i++;
        }
        if(abs($IDvertexArray[$i]['x'] - $IDvertexArray[$i-1]['x']) > 0.0001) {
            $errors["ConeBlindBore"] = "ERROR: The profile contains a blind bore cone-point that would require custom tooling.";
        }
    }

    //$errors['wallThickness'] = $profileArray['LDratio'];

    
    //check for parting face holding stiffness

    return $errors;
}

function getMaterialErrors(object $pdo) {

    require_once "materialDB_model.php";
    require_once "partBuilder_model.inc.php";

    $errors = [];

    //user input
    $profileArray =  $_SESSION["PB_profile"];
    $materialDetails = explode(';', $_SESSION["PB_material"]);
    $partOD = $profileArray['OD'];

    //check that materialDetails has 2 arguments
    if (sizeof($materialDetails) < 2) {
        $errors["materialInput"] = "ERROR: Material was not recorded correctly";
        return $errors;
    }
    $materialName = htmlspecialchars($materialDetails[0]);
    $liveCenter = htmlspecialchars($materialDetails[1]);

    //check if material exists
    $matObj = pickMaterial($pdo, $materialName, $partOD);
    if(!$matObj) {
        $errors["noMaterial"] = "ERROR: Select a valid material";
        return $errors;
    }

    //check material design rules (this was already done for every material when the table was generated, but this stops people from editing the html to bypass the table)
    $machine = getBestMachineForMaterial($pdo, $matObj['materialType']);
    $materialLimits = getMaterialLimitsByID($pdo, $matObj['materialLimits_id']);
    $finishingTools = array_merge(get_toolsByType($pdo, 'profiling tool', $machine['id']), get_toolsByType($pdo, 'grooving tool', $machine['id']));
    $endmillTools = get_toolsByType($pdo, 'endmill', $machine['id']);
    $centerDrills = get_toolsByType($pdo, 'center drill', $machine['id']);

    $errors = array_merge(checkMachineProfileCompatibility($profileArray, $machine, $finishingTools, $endmillTools), 
                            checkMaterialProfileCompatibility($profileArray, $matObj, $materialLimits, ($liveCenter == 'LC')));

    //warning if a center drill was added to the part
    if (($liveCenter == 'LC') && (liveCenterDepth($profileArray['IDvertexArray'], $machine, $centerDrills)[0] > 0)) {
        $errors["centerDrillWarning"] = "WARNING: a center drill was added to the part to allow a Live Center to support it. This may affect the shape and function of the part.";
    }

    //$errors['wall'] = $profileArray['wallThickness'];
    return $errors;
}

function getGearErrors(object $pdo) {

    require_once "materialDB_model.php";
    require_once "partBuilder_model.inc.php";

    $errors = [];

    //user input
    $profileArray = $_SESSION['PB_profile'];
    $profileUnits = $profileArray["originalUnits"];
    $gearDetails = $_SESSION["PB_gearDetails"];
    $gears = array_filter(preg_split("/;/",$gearDetails));
    [$materialName, $liveCenter] = explode(';', $_SESSION["PB_material"]);
    $materialName = htmlspecialchars($materialName);

    //machines, tools, material limits from databases
    $material = get_stockMaterialByName($pdo, $materialName);
    $materialLimits = getMaterialLimitsByID($pdo, $material['materialLimits_id']);
    $machine = getBestMachineForMaterial($pdo, $materialLimits['materialType']);
    $hobbingTools = get_toolsByType($pdo, 'hob', $machine['id']);

    //limits
    $minTeeth = 12;
    $maxHelixAngle = $machine['maxBaxisHobbingAngle_deg'];
    $maxGears = 4;
    
    //check that the number of gears is 4 or less
    if (sizeof($gears) > $maxGears) {
        $errors["numGears"] = 'ERROR: Only 4 gears are allowed per part.';
        return $errors;
    }

    for($i=0; $i<sizeof($gears); $i++) {
        $G = gearMathInches($i, array('PB_gearDetails'=>$gearDetails), $profileArray);
        
        //check for numTeeth
        if ($G['numTeeth'] < $minTeeth) {
            $errors["numTeeth_".$i] = 'ERROR: Gear '.$i.' must have 12 or more teeth.';
        }

        //check for helixAngle
        if ($G['helixAngle'] > $maxHelixAngle) {
            $errors["helixAngle_".$i] = 'ERROR: Gear '.$i.' must have a Helix Angle less than '.$maxHelixAngle.'°.';
        }

        //check that the module/DP and pressureAngle exists
        $gearIsInch = ($G['unitSystem'] == "in");
        $runLoop = true;
        $toolFound = false;
        $j = 0;
        while ($runLoop) {
            $toolName = $hobbingTools[$j]['toolName'];
            $toolModuleDP = floatVal(preg_split("/[-\s:]/", $toolName)[0]);
            $toolIsInch = preg_match("/ DP /", $toolName);
            $toolPressureAngle = $hobbingTools[$j]['pressureAngle'];

            if((abs($toolModuleDP - $G['moduleDP']) < 0.001) && ($toolIsInch == $gearIsInch) && (abs($toolPressureAngle - $G['pressureAngle']) < 0.001)) {
                $runLoop = false;
                $toolFound = true;
            } else {
                $j++;
                if ($j >= sizeof($hobbingTools)) {
                    $runLoop = false;
                }
            }
        }
        if (!$toolFound) {
            $errors["module_".$i] = 'ERROR: Gear '.$i.' has an invalid module / DP / pressure angle configuration.';
            return $errors; //hob gouge checks require that a tool exists
        }

        //check that profileShift is between -1 and 1
        if (($G['profileShift'] > 1.0) || ($G['profileShift'] < -1.0)) {
            $errors["profileShift_".$i] = 'ERROR: Gear '.$i.' must have a Profile Shift between -1 and 1.';
        }

        //calculate the minimum distance from the profile array to the dedendum path of the hobbing tool
        //generate a vertex array for the dedendum path
        $hob = $hobbingTools[$j];
        $hobDetails = hobbingDetails($hob, $G);
        $hobCL = $G['pitchRadius'] + $hobDetails['minorR'] - $G['dedendum']; 
        $divisions = 32;
        $stepAngle = pi() / 2 / $divisions;
        $dedendumPath = [];
        $dedendumPath[] = array('x'=>$G['startPos']+$hobDetails['majorR'], 'y'=>$hobCL+$hob['toolDiameter']/2);
        for($k=0; $k<=$divisions; $k++) {
            $dedendumPath[] = array('x'=>($G['startPos']+$hobDetails['majorR']*cos($k*$stepAngle)), 'y'=>($hobCL-$hobDetails['minorR']*sin($k*$stepAngle)));
        }
        for($k=0; $k<=$divisions; $k++) {
            $dedendumPath[] = array('x'=>($G['endPos']-$hobDetails['majorR']*sin($k*$stepAngle)), 'y'=>($hobCL-$hobDetails['minorR']*cos($k*$stepAngle)));
        }
        $dedendumPath[] = array('x'=>$G['endPos']-$hobDetails['majorR'], 'y'=>$hobCL+$hob['toolDiameter']/2);
        
        //find centerline of hobbing operation
        $gouge = -minimumRadialDistance($profileArray['ODvertexArray'], $dedendumPath);
        //gouge is the maximum penetration of the hobbing tool anywhere into the part. If this number is negative, the tool does not touch the part
        //check for excess gouge
        if ($gouge > 3/$G['DP']) {
            $errors["gouge_".$i] = 'ERROR: Gear '.$i.' has excess gouging into the part. Reduce the profile diameter or increase the gear size.';
        }
        //check for no cutting at all
        else if ($gouge < 0.0) {
            $errors["noIntersect_".$i] = 'ERROR: Gear '.$i.' does not intersect the part. Increase the profile diameter or decrease the gear size.';
        }
        //check for not enough gouge
        else if ($gouge < 1.8/$G['DP']) {
            $errors["gouge_".$i] = 'WARNING: Gear '.$i.' intersects the part less than a typical amount. It is not expected to behave like a normal gear. Consider increasing the profile diameter or decreasing the gear size.';
        }

        //check for gear break-through into the ID
        $IDgouge = -minimumRadialDistance($profileArray['IDvertexArray'], $dedendumPath);
        if ($IDgouge > 0.0) {
            $errors["IDbreakThru_".$i] = 'ERROR: Gear '.$i.' penetrates into the ID surface of the part.';
        }
        else if ($IDgouge > -$materialLimits['minWallThickness_in']) {
            $errors["IDbreakThru_".$i] = 'WARNING: Gear '.$i.' leaves less than the recommended wall thickness at the gear root. It is likely to be damaged during shipping.';
        }

        //check if the cutter path intersects the live center
        if(isset($_SESSION['PB_liveCenterDrill'])) {
            if(!empty($_SESSION['PB_liveCenterDrill'])) {
                $LCDjson = preg_replace('/`/', '"', $_SESSION['PB_liveCenterDrill']);
                $LCDarray = json_decode($LCDjson, true);
                $LCarray = profile_makeVertexArray($machine['liveCenter'], "in");
                $sf = 1; if ($profileUnits == "mm") { $sf = 25.4; }
                for($k=0; $k<sizeof($LCarray); $k++) {
                    $LCarray[$k]['x'] -= $LCDarray['LCdepth'] / $sf;
                }
                $LCgouge = -minimumRadialDistance($LCarray, $dedendumPath);
                if ($LCgouge > 0.0) {
                    $errors["liveCenterInterference_".$i] = 'ERROR: Gear '.$i.' cuts into the live center. Change the start and end positions of the gear or disable the live center.';
                }
                else if ($LCgouge > -0.1) {
                    $errors["liveCenterInterference_".$i] = 'ERROR: Gear '.$i.' comes too close to the live center. Change the start and end positions of the gear or disable the live center.';
                }
            }
        }
    }
    
    return $errors;
}

function getAllErrors(object $pdo) {
    return array_merge(getProfileErrors(), getMaterialErrors($pdo), getGearErrors($pdo));
}


//returns an array of {numX, numY} where numX is the maximum number of times the XYpath changes from left to right and vice-versa
//For example, a stairstep would give {1,1}, but a boxy "C" shape would give {2,1}. A perfectly horizontal line would give {1,0}. A curved "C" would be {2,3}
//only checks lines between startIndex and endIndex, including both vertices. If direction=0, it goes in descending order through the array, wrapping around to the last element after element 0
function checkCrossings(array $vertexArray, int $startIndex, int $endIndex, int $direction) {
    $xDir = 0;
    $yDir = 0;
    $numX = 0;
    $numY = 0;

    //if start and end are the same point, return no crossings
    if($startIndex == $endIndex) {
        return [$numX, $numY];
    }
    $numVertices = sizeof($vertexArray);

    if(($endIndex < 0) || ($endIndex >= $numVertices)) { return [0,0]; }
    if(($startIndex < 0) || ($startIndex >= $numVertices)) { return [0,0]; }
    
    $inc = -1; if($direction) { $inc = 1; }
    $i = $startIndex;
    $inext = $startIndex + $inc;
    $complete = 0;
    while (!$complete) {
        //wrap inext
        if($direction) {
            if ($inext >= $numVertices) { $inext = 0; }
        } else {
            if ($inext < 0) { $inext = $numVertices-1; }
        }

        $xa = $vertexArray[$i]['x'];
        $xb = $vertexArray[$inext]['x'];
        $ya = $vertexArray[$i]['y'];
        $yb = $vertexArray[$inext]['y'];

        if (($xb-$xa) > 0.00001) {
            if ($xDir != 1) {
                $numX++;
                $xDir = 1;
            }
        } else if (($xb-$xa) < -0.00001) {
            if ($xDir != -1) {
                $numX++;
                $xDir = -1;
            }
        }
        if (($yb-$ya) > 0.00001) {
            if ($yDir != 1) {
                $numY++;
                $yDir = 1;
            }
        } else if (($yb-$ya) < -0.00001) {
            if ($yDir != -1) {
                $numY++;
                $yDir = -1;
            }
        }

        //exit condition
        if($inext == $endIndex) { $complete = 1; }

        //increment
        $i = $inext;
        $inext += $inc;
    }
    return [$numX, $numY];

}


function checkMaterialProfileCompatibility(array $profileArray, array $stockMaterial, array $materialLimit, bool $liveCenter) {

    $errors = [];

    //check OD
    $OD = $profileArray['OD'];
    $maxOD = $stockMaterial['diameter_in'] * 0.97;
    if ($OD > $maxOD) {
        $errors["OD"] = "ERROR: Part outer diameter (".number_format(($OD),3,'.','')." in) is too large for this material.";
    }

    //check L:D ratio
    $LDratio = $profileArray['LDratio'];
    if($liveCenter) {
        $maxLD = $materialLimit['maxLDratio_Tailstock'];
        if ($LDratio > $maxLD) {
            $errors["LDratio"] = "ERROR: Part length:diameter ratio (".number_format(($LDratio),3,'.','').") is too large for this material.";
        }
    } else {
        $maxLD = $materialLimit['maxLDratio_noTailstock'];
        if ($LDratio > $maxLD) {
            $errors["LDratio"] = "ERROR: Part length:diameter ratio (".number_format(($LDratio),3,'.','').") is too large for this material. Consider allowing for a Live Center.";
        }
    }
    

    //check wallthickness
    $wallThickness = $profileArray['wallThickness'];
    $minWallThickness = $materialLimit['minWallThickness_in'];
    if ($wallThickness < $minWallThickness) {
        $errors["wallThickness"] = "ERROR: Part wall thickness (".number_format(($wallThickness),3,'.',''). " in) is too small for this material.";
    }

    return $errors;
}

function checkMachineProfileCompatibility(array $profileArray, array $machine, array $finishingTools, array $endmillTools) {

    $errors = [];

    //check OD
    $OD = $profileArray['OD'];
    $maxOD = $machine['maxWorkDiameter_in'];
    if ($OD > $maxOD) {
        $errors["OD"] = "ERROR: Part outer diameter (".number_format(($OD),3,'.','')." in) is too large for this material.";
    }

    //check length
    $length = $profileArray['length'];
    $boreIR = $profileArray['vertexArray'][$profileArray['corners'][1]]['y'];
    $maxLength = 0;
    if($boreIR > 0.001) {
        $maxLength = $machine['maxWorkLength_bore_in'];
    } else {
        $maxLength = $machine['maxWorkLength_noBore_in'];
    }
    if ($length > $maxLength) {
        $errors["Length"] = "ERROR: Part length (".number_format(($length),3,'.','')." in) is too large for this material.";
    }

    //check bore reachability
    $i = 0;
    $complete = 0;
    $reachable = true;
    $maxX = $profileArray['minMax']['maxX'];
    $vertexArray = $profileArray['IDvertexArray'];
    while (!$complete) {
        
        $depth = $maxX - $vertexArray[$i]['x'];
        $diameter = 2.0 * $vertexArray[$i]['y'];

        //check ID points that are not on centerline
        if ($diameter > 0.0001) {

            $pointReachable = false;
            $j = 0;
            $jcomplete = false;
            while (!$jcomplete) {

                //check if tool can reach point 
                if(($diameter >= $endmillTools[$j]['toolDiameter'] + 0.008) && ($depth <= $endmillTools[$j]['lengthBelowHolder'] - 0.01)) {
                    $pointReachable = true;
                    $jcomplete = true;
                }

                $j++;
                //exit condition
                if ($j >= sizeof($endmillTools)) { $jcomplete = true; }
            }
            if(!$pointReachable) {
                $reachable = false;
                $complete = 1;
            }
        }

        //exit condition
        $i++;
        if($i >= sizeof($vertexArray)) { $complete = 1; }
    }

    if (!$reachable) {
        $errors["boreReachability"] = "ERROR: Part contains inner bore depths and/or diameters that are not reachable by our current tools.";
    }


    //check radial step / groovewidths    
    $ODvertexArray = $profileArray['ODvertexArray'];
    $grooveErrors = [];
    if (sizeof($finishingTools) < 1) { 
        $grooveErrors['noTool'] = "ERROR: No tools have been assigned to this material yet. My bad.";
    }
    $i=0;
    while (($i<sizeof($ODvertexArray)) && (!$grooveErrors)) {
        $complete = false;
        $j=0;
        while(($j < sizeof($finishingTools)) && (!$complete)) {
            
            $grooveErrors = checkToolAccessAtODvertex($ODvertexArray,  $finishingTools[$j],  $i);
            if(!$grooveErrors) {
                //no errors - tool can access
                $complete = true;
            } else {
                $j++;       //next tool
            }
        }
        $i++;       //next tool location
    }
    $errors = array_merge($errors, $grooveErrors);

    return $errors;
}

function liveCenterDrillJSON(array $profileArray, array $machine, array $centerDrills) {
    
    $LCDdepth = liveCenterDepth($profileArray['IDvertexArray'], $machine, $centerDrills);

    //construct SVG (in original units) for center drilled feature if there is one
    $centerDrillSVG = '';
    $sf = 1; if($profileArray['originalUnits'] == "mm") { $sf = 25.4; }
    if(sizeof($LCDdepth) > 2) {
        $CD = $LCDdepth[2];  //tool object
        $rTip = ($CD['toolDiameter']/2) * $sf;
        $rBulk = ($CD['bulkDiameter']/2) * $sf;
        $hTip = $rTip / tan(deg2rad(67.5));
        $hFlute = $CD['fluteLength'] * $sf;
        $hBulk = $hFlute + (($rBulk - $rTip) / tan(deg2rad(30)));
        $centerDrillSVG = 'M'.-$rBulk.' '.$hBulk.'L'.-$rTip.' '.$hFlute.'L'.-$rTip.' '.$hTip.'L0 0'.'L'.$rTip.' '.$hTip.'L'.$rTip.' '.$hFlute.'L'.$rBulk.' '.$hBulk;
    }

    //construct SVG (in original units) for live center
    $liveCenterArray = profile_makeVertexArray ($machine['liveCenter'], "in");
    $n = sizeof($liveCenterArray);
    $newLiveCenterArray = array_fill(0, 2*$n-1, null);
    for ($i=0; $i<$n; $i++) {
        //liveCenterArray only has half the SVG points, so we'll add each point twice
        $newLiveCenterArray[$n-1-$i] = array('x'=>$liveCenterArray[$i]['x'] * $sf, 'y'=>$liveCenterArray[$i]['y'] * -$sf);
        $newLiveCenterArray[$n-1+$i] = array('x'=>$liveCenterArray[$i]['x'] * $sf, 'y'=>$liveCenterArray[$i]['y'] * $sf);
    }
    $LCstring = 'M';
    foreach($newLiveCenterArray as $liveCenterPoint) {
        $LCstring = $LCstring . $liveCenterPoint['x'] . ' ' . $liveCenterPoint['y'] . 'L';
    }
    $liveCenterSVG = substr($LCstring, 0, -1);      //removes last 'L'

    //construct JSON string that contains all of this
    $LCDjsonString = '{`CDsvg`: `'. $centerDrillSVG
                . '`, `LCsvg`: `'. $liveCenterSVG 
                . '`, `CDdepth`: '. $LCDdepth[0] * $sf
                . ', `LCdepth`: '. $LCDdepth[1] * $sf
                . ', `xShift`: '. $sf*$profileArray['xShift'] 
                . ', `orientation`: '. $profileArray['orientation'] .'}';

    return $LCDjsonString;
}

//returns an array of information necessary to determine price and lead time
//THIS FUNCTION MUST WORK IDENTICALLY TO gearPricingConstants IN JAVASCRIPT
function pricingConstants(array $globals, array $profile, array $mfgDetails, array $material, array $materialLimits, array $machine, string $gearDetails = '') {
    
    $PM = 0.0; // profit margin baked into database constants

    //lead time values
    $stdLeadTime = $globals['standardLeadTime_days'];
    $extraLeadTimeQuantity = $globals['extraLeadTimeQuantity'];
    $holidays = $globals['holidays'];
    $weekend_days = $globals['weekend_days'];

    //costs with margin
    $barCost = $material['price_per_foot'] / (1-$PM);
    $handleCost = $material['price_per_foot'];          //I don't think I want to charge margin on unused handle material. We can sell this as scraps or something else creative
    $costPerMinute = []; parse_str($machine['costPerMinute'], $costPerMinute);
    $machineCostPerMinute = $costPerMinute[$material['materialType']] / (1-$PM);
    $machineCostPerToolChange = $machine['costPerToolChange'] / (1-$PM);
    $oneTimePackagingCost = 0.68;
    $perPartPackagingCost = 0.11;

    //material / machine constants
    $handleLength = $machine['minimumHandleLength_in'];
    $thruSpindle = $machine['throughSpindleBore_in'];
    $machineTimeAcetalMultiplier = $materialLimits['machineTimeAcetalMultiplier'];
    $maxLDratio = $materialLimits['maxLDratio_noTailstock'];
    $stockOD = $material['diameter_in'];
    $barsInStock = $material['qtyInStock'];
    
    //part details
    $requiredStickout = $mfgDetails['requiredStickout'];
    $usedLength = $mfgDetails['usedLength'];
    $toolChanges = $mfgDetails['toolChanges'];
    $acetalMachineTime = $mfgDetails['acetalMachineTime'];
    $chuckClearance = $requiredStickout-$usedLength;
    $orientation = $profile['orientation'];
    $xShift = $profile['xShift'];
    $shippingWeight = $materialLimits['density_lbspcuin'] * ($profile['ODvolume'] - $profile['IDvolume']);
    $shippingVolume = $profile['length'] * pi() * pow($profile['OD']/2, 2);
    if (($profile['length'] < 5.0) && ($profile['OD'] < 1.5)) {
        $shippingVolume += 9;   //volume of a 4x6 bubble bag
    } else {
        $shippingVolume += 27;   //volume of a 6x12 bubble bag
    }


    //modify by gear details
    $gears = array_filter(preg_split("/;/",$gearDetails));
    if (sizeof($gears) > 0) {
        require "databaseHandler.inc.php";  
        $hobbingTools = get_toolsByType($pdo, 'hob', $machine['id']);
        for($i=0; $i<sizeof($gears); $i++) {
            $G = gearMathInches($i, array('PB_gearDetails'=>$gearDetails), $profile);
            $hob = selectHobbingTool($G, $hobbingTools);
            $hobRadius = 1.0; if($hob) { $hobRadius = $hob['toolDiameter'] * 0.5; }
            $hobCLz = $G['pitchRadius']+$hobRadius+$G['addendum'];
            $hobCLx = $G['endPos'];
            $hobbingDetails = hobbingDetails($hob, $G);
            $gearUsedLength = abs($hobCLx) + min(abs($hobbingDetails['majorR']), abs($hobbingDetails['d']));        //the amount of stock that is affected by the hobbing tool. Could be longer or shorter than the "usedLength" arleady defined.
            if($hobCLz > $stockOD/2) {
                $gearUsedLength = abs($hobCLx) + $hobbingDetails['majorR']*sqrt(1 - pow(($stockOD/2 - $hobCLz)/$hobbingDetails['minorR'],2));
                $gearUsedLength = min($gearUsedLength, abs($hobCLx) + abs($hobbingDetails['d']));
            }
            $gearUsedLength += 0.01;    //cleanup facing operation at the beginning of every program
            $gearSA = 2.0*pi() * $G['pitchRadius'] * abs($G['startPos'] - $G['endPos']);
            $toolChanges += 1;
            $acetalMachineTime += $gearSA * 70;    //it takes roughly 70 seconds to machine 1 sq in of gear in acetal
            $usedLength = max($usedLength, $gearUsedLength);
            $requiredStickout = $chuckClearance + $usedLength;
        }
    }

    //modify by other features

    //parts per bar calculation
    $barLength = 12;
    if ($stockOD >= $thruSpindle) {
        $bigBarLength = max($stockOD * $maxLDratio + $handleLength        //if multiple parts fit in a big bar that can't fit through the spindle, determine a safe stickout length and cut to that length
                        , $requiredStickout + $handleLength);             //if only one part can safely fit in the stickout length, cut to that length
        $barLength = min($bigBarLength, $barLength);
    }
    $partsPerBar = floor(($barLength-$handleLength-$chuckClearance) / $usedLength);
    if($partsPerBar <= 0) { $partsPerBar = 1; }

    //lead time restocking penalty
    $LTthreshold = intval($barsInStock * $partsPerBar * 12 / $barLength);
    $LTpenalty = $material['restockTime_days'];

    return array('stdLeadTime'=>$stdLeadTime,
    'extraLeadTimeQuantity'=>$extraLeadTimeQuantity,
    'holidays'=>$holidays,
    'weekend_days'=>$weekend_days,
    'barCost'=>$barCost,
    'handleCost'=>$handleCost,
    'machineCostPerMinute'=>$machineCostPerMinute,
    'machineCostPerToolChange'=>$machineCostPerToolChange,
    'oneTimePackagingCost'=>$oneTimePackagingCost,
    'perPartPackagingCost'=>$perPartPackagingCost,
    'handleLength'=>$handleLength,
    'thruSpindle'=>$thruSpindle,
    'machineTimeAcetalMultiplier'=>$machineTimeAcetalMultiplier,
    'maxLDratio'=>$maxLDratio,
    'stockOD'=>$stockOD,
    'barsInStock'=>$barsInStock,
    'requiredStickout'=>$requiredStickout,
    'usedLength'=>$usedLength,
    'toolChanges'=>$toolChanges,
    'acetalMachineTime'=>$acetalMachineTime,
    'chuckClearance'=>$chuckClearance,
    'orientation'=>$orientation,
    'xShift'=>$xShift,
    'shippingWeight'=>$shippingWeight,
    'shippingVolume'=>$shippingVolume,
    'barLength'=>$barLength,
    'partsPerBar'=>$partsPerBar,
    'LTthreshold'=>$LTthreshold,
    'LTpenalty'=>$LTpenalty);   

}

//calculates price information from the output of pricingConstants array ($pc)
function priceAndShipDate(array $pc, int $qty) {

    $oneTime = $pc['handleCost'] * ($pc['handleLength'] + $pc['chuckClearance']) / 12   //cost of unused stock material
                + $pc['oneTimePackagingCost'];                                          //cost of box

    $perPart = $pc['barCost'] * $pc['barLength'] / 12 / $pc['partsPerBar']              //cost of material
                + $pc['acetalMachineTime'] * $pc['machineTimeAcetalMultiplier'] * $pc['machineCostPerMinute'] / 60  //cost of machining time
                + $pc['toolChanges'] * $pc['machineCostPerToolChange']                  //cost of tool changes
                + $pc['perPartPackagingCost'];                                          //cost of packaging

    $priceEach = round( $oneTime / $qty + $perPart, 2);
    $priceTotal = $priceEach * $qty;
    
    $leadTime = $pc['stdLeadTime'];
    if($qty > $pc['LTthreshold']) {
        $leadTime += $pc['LTpenalty'];              //restocking time (if qty in stock is too low)
    }
    $leadTime += floor($qty / $pc['extraLeadTimeQuantity']);              //high quantity penalty
    $leadTime = min($leadTime, 30);                                     //cap at 30 working days
    $startDate = new DateTime("today");
    $shipDate = estimateFinishDate($startDate, intval($leadTime), json_decode($pc['holidays'], false), json_decode($pc['weekend_days']));

    return array('priceEach'=>$priceEach, 
                'priceTotal'=>$priceTotal, 
                'shipDate'=>$shipDate, 
                'oneTime'=>$oneTime, 
                'perPart'=>$perPart, 
                'leadTime'=>$leadTime);
}

function selectHobbingTool(array $gear, array $hobbingTools) {
    //find hobbing tool
    $gearIsInch = ($gear['unitSystem'] == "in");
    $runLoop = true;
    $toolFound = false;
    $j = 0;
    while ($runLoop) {
        $toolName = $hobbingTools[$j]['toolName'];
        $toolModuleDP = floatVal(preg_split("/[-\s:]/", $toolName)[0]);
        $toolIsInch = preg_match("/ DP /", $toolName);
        $toolPressureAngle = $hobbingTools[$j]['pressureAngle'];
        if((abs($toolModuleDP - $gear['moduleDP']) < 0.001) && ($toolIsInch == $gearIsInch) && (abs($toolPressureAngle - $gear['pressureAngle']) < 0.001)) {
            $runLoop = false;
            $toolFound = true;
        } else {
            $j++;
            if ($j >= sizeof($hobbingTools)) {
                $runLoop = false;
            }
        }
    }
    if($toolFound) { return $hobbingTools[$j]; }
    return [];
}

/**
 * Estimate finish date of a task, skipping weekends and holidays.
 *
 * @param string|DateTime $startDate  The task start date.
 * @param int             $duration   Number of working days.
 * @param array           $holidays   Array of holiday dates (Y-m-d strings).
 * @param array           $weekendDays Array of weekend days (0=Sun ... 6=Sat).
 *
 * @return DateTime
 */
function estimateFinishDate($startDate, int $duration, array $holidays = [], array $weekendDays = [0, 6]): DateTime {
    // Normalize inputs
    if (!$startDate instanceof DateTime) {
        $date = new DateTime($startDate);
    } else {
        $date = clone $startDate; // avoid mutating caller’s object
    }

    // Put holidays in a fast-lookup set
    $holidaySet = array_flip($holidays);

    $daysAdded = 0;
    while ($daysAdded < $duration) {
        $date->modify('+1 day');

        $dayOfWeek = (int)$date->format('w'); // 0=Sun, 6=Sat
        $isWeekend = in_array($dayOfWeek, $weekendDays, true);
        $isHoliday = isset($holidaySet[$date->format('Y-m-d')]);

        if (!$isWeekend && !$isHoliday) {
            $daysAdded++;
        }
    }

    return $date;
}


function clearPartBuilder() {
    unset($_SESSION["PB_profile"]);
    unset($_SESSION["PB_material"]);
    unset($_SESSION["PB_liveCenterDrill"]);
    unset($_SESSION["PB_quantity"]);
    unset($_SESSION["PB_gearDetails"]);
    unset($_SESSION["PB_partName"]);
    unset($_SESSION["PB_currentTab"]);
    unset($_SESSION["PB_profileType"]);
    unset($_SESSION["PB_templateName"]);
    unset($_SESSION["PB_templateValues"]);
    unset($_SESSION['requestNewOrOverwriteModal']);
    unset($_SESSION['PB_editProfileID']);
    unset($_SESSION['PB_mfgDetails']);
    unset($_SESSION['PB_editPartID']);
    
    

}

function loadPartToPartBuilder(object $pdo, int $partID) {

    unset($_SESSION["PB_profileErrors"]);
    unset($_SESSION["PB_materialErrors"]);
    unset($_SESSION["PB_gearErrors"]);
    unset($_SESSION["PB_reviewErrors"]);

    $part = get_part($pdo, $partID);
    $profile = get_profile($pdo, $part['profile_id']);

    //load details into session variables
    $_SESSION["PB_profileType"] = $profile['PB_profileType'];
    $_SESSION["PB_templateValues"] = $profile['templateValues'];
    $_SESSION["PB_material"] = $part['PB_material'];
    $_SESSION['PB_quantity'] = 1;
    $_SESSION["PB_gearDetails"] = $part['PB_gearDetails'];
    $_SESSION["PB_partName"] = $part['part_name'];
    $_SESSION["PB_mfgDetails"] = array('acetalMachineTime'=>$part['acetalMachineTime'], 'requiredStickout'=>$part['requiredStickout'], 'usedLength'=>$part['usedLength'], 'toolChanges'=>$part['toolChanges']);
    $_SESSION["PB_currentTab"] = 0;             //TODO: change to last tab if more steps are ever created

    $templateValues = [];
    if(isset($_SESSION["PB_templateValues"])) { $templateValues = explode(';', $profile['templateValues']); }
    if(sizeof($templateValues) > 0) { $_SESSION["PB_templateName"] = $templateValues[0]; }

    $_SESSION['PB_editProfileID'] = $part['profile_id'];
    $_SESSION['PB_editPartID'] = $partID;

    //recalculate profile array
    $_SESSION['PB_profile'] = createProfile($profile['originalSVGstring'], $profile['vectorizedSVGstring'], $profile['axisString'], $profile['originalUnits']);

    //remake liveCenterDrill
    $materialDetails = explode(';', $part["PB_material"]);
    $material = $materialDetails[0];
    $stockMaterial = pickMaterial($pdo, $material, $_SESSION['PB_profile']["OD"]);
    $machine = getBestMachineForMaterial($pdo, $stockMaterial['materialType']);
    $centerDrills = get_toolsByType($pdo, 'center drill', $machine['id']);
    $_SESSION['PB_liveCenterDrill'] = liveCenterDrillJSON($_SESSION['PB_profile'], $machine, $centerDrills);


}
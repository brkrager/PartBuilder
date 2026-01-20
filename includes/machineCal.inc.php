<?php

declare(strict_types=1);
require_once 'cam.inc.php';

function generateCalibrationGcode(object $pdo, string $calType, array $settings) {

    switch ($calType) {
        case "BaxisXoffsetCalibration":
            return BaxisXoffsetGcode($pdo, $settings);
            break;
        case "multiToolOffset_1":
            return MultiToolOffset_1Gcode($pdo);
            break;
        case "toolOffset":
            return toolOffsetGcode($pdo, $settings);
            break;
        case "workStop":
            return workStopGcode($pdo, $settings);
            break;
        case "dynamicPointerGcode":
            return dynamicPointerGcode($pdo, $settings);
        case "yzBoreProbe":
            return yzBoreProbeGcode($pdo, $settings);
    }

}

function yzBoreProbeGcode(object $pdo, array $settings) {
    
    $targetDiameter = floatval($settings['targetDiameter'] ?? "0.4");
    $length = floatval($settings['length'] ?? "0.4");
    $cuttingType = $settings['cuttingType'] ?? "finish";
    $materialType = $settings['material'] ?? "plastic";

    $radius = $targetDiameter/2;

    $machine = get_machineByID($pdo, 1);
    $stock = get_stockMaterialByNameAndDiameter($pdo, 'Acetal Black', $targetDiameter); 
    $stock['materialType'] = $materialType;
    $stock['coolant'] = chooseCoolant($stock['materialType'], "auto");
    $profileSVGstring = "M 0 -".dec4($length)."L ".dec4($radius)." -".dec4($length)."L ".dec4($radius)." 0L ".dec4($radius+0.1)." 0L ".dec4($radius+0.1)." -".dec4($length+0.1)."L 0 -".dec4($length+0.1)."Z";
    $profile = createProfile($profileSVGstring, $profileSVGstring, "M0 0 L0 1 Z", "in");

    $gCode = "(Stock Material: ".$materialType.")\n(Machine: ".$machine['commonName'].")\n";
    $gCode .= gCodePreamble();

    //set g54 to machine x=0
    $gCode .= "G10 L2 P1 X0.0\n";
    
    //3/8 em bore
    $tool = get_largest_tool($pdo, 'endmill', 0.385, $machine['id']);
    $gCode .= "G00 X" . dec4($tool['offsetZ']+0.1) . "\n";
    $gCode .= lathe_em_finish_boring($profile, $tool, $machine, $stock);

    //change to probe tool
    $tool = get_largest_tool($pdo, 'probe', 0.125, $machine['id']);
    $toolOffset = array('A'=>$tool["offsetA"], 'B'=>$tool["offsetB"], 'C'=>$tool["offsetC"], 
                        'X'=>$tool["offsetX"], 'Y'=>$tool["offsetY"], 'Z'=>$tool["offsetZ"]);
    $toolOffset = BaxisOffsets(90.0, $toolOffset, $machine);
    $startSettings = ['comment'=>"\n(Internal Bore Probing T" . $tool['toolNum'] . " " . $tool['toolName'] . ")\n",
			'toolNum'=>$tool['toolNum'],
            'rapids'=>['X'=>$toolOffset['X'] + 0.1,
                        'B'=>$toolOffset['B'],
                        'Y_'=>$toolOffset['Y'],
                        'Z'=>$toolOffset['Z']]];
    $gCode .= sectionStart($startSettings);

    //probe in y and z
    $gCode .= "G01 X" . dec4($toolOffset['X']-$length/2) . " F10.0\n";
    //$gCodeString = $gCodeString . "G91\n";     //incremental


    //find averages

    //move to center

    //set g54 offset

    //end Program
    $gCode .= gCodePostamble();

    return $gCode;
}

function BaxisXoffsetGcode(object $pdo, array $settings) {

    $useMachineCorrection = ($settings['useMachineCorrection'] ?? false);

    $gCode = "(Stock Material: Acetal, Diameter: 1 in)
(Machine: Bugs)
(Tool: 1/4\" endmill)

(INSTRUCTIONS)
(1. Put stock in the spindle with 1.5 inches of stickout)
(2. Zero X roughly at the end of the stock)
(3. Run this program)
(4. Enter Measurements into the Machine Calibration Form)
(5. Click Submit - this will modify all future G-code files to use the new BaxisXoffset)
(6. Record the value after '&val=' in the URL)
(7. Use an edgefider at B90 to center the milling spindle axis with the lathe chuck)
(8. Move up in Z by the recorded amount)
(9. In Mach4 config -> Homing/SoftLimits tab, Adjust the Z Home Offset value until the machine Z-coordinate reads 0)
(10. All tools should have their Z offsets re-calibrated)\n";

    $gCode .= gCodePreamble();

    $machine = get_machineByID($pdo, 1);
    $stock = get_stockMaterialByNameAndDiameter($pdo, 'Acetal Black', 0.96);
    $stock['coolant'] = "off";
    $tool = get_largest_tool($pdo, 'endmill', 0.26, $machine['id']);


    //Flats
    $gCode .= CAL_em_flats($tool, $machine, $stock, 2, 0.75, 0, -0.225, $useMachineCorrection);
    //Face
    $gCode .= CAL_em_face($tool, $machine, $stock, $useMachineCorrection);
    //Bore
    $gCode .= CAL_em_bore($tool, $machine, $stock, $useMachineCorrection);

    $gCode .= "M11\n";    //unlock A axis
    $gCode .= "G00 A90.0\n";     //position first flat toward front of machine to make measuring easier
    
    //part off
    $tool = get_smallest_tool($pdo, 'grooving tool', $machine['id']);
    $gCode .= CAL_parting($tool, $machine, $stock);

    return $gCode . gCodePostamble();
}

function MultiToolOffset_1Gcode(object $pdo) {

    $gCode = "(Stock Material: Acetal, Diameter: 1.5 in)
(Machine: Bugs)

(INSTRUCTIONS)
(1. Run this program)
(2. Enter Measurements into the Machine Calibration Form)
(3. Click Submit - this will modify all future G-code files to use the new tool offsets)\n";

    $gCode .= gCodePreamble();
    $machine = get_machineByID($pdo, 1);
    $stock = get_stockMaterialByNameAndDiameter($pdo, 'Acetal Black', 1.4);
    $stock['coolant'] = "off";
    $profileSVGstring = "M 0.0 0.0L 0.0 0.125L 0.1 0.125L 0.1 .275L .15 .275L .15 .425L .2 .425L .2 .575L .25 .575L .25 .725L .3 .725L .3 .875L .4 .875L .4 .7L .475 .7L .475 .525L .55 .525L .55 .35L .625 .35L .625 .175L .7 .175L .7 0Z";
    $profile = createProfile($profileSVGstring, $profileSVGstring, "M0 0 L0 1 Z", "in");

    //add work stop at beginning
    $tool = get_largest_tool($pdo, "facing tool", 100.0, $machine['id']);
    $gCode .= work_stop($tool, $machine, $stock, 2.25);
    //face
    $gCode .= lathe_facing($tool, $machine, $stock, array('endPostion'=>-0.050));
    //rough OD - 3mm grooving tool
    $tool = get_largest_tool($pdo, 'grooving tool', 0.125, $machine['id']);
    $gCode .= lathe_gt_rough_OD($profile, $profile['ODvertexArray'], $tool, $machine, $stock, "", -1, -1, 0.015);
    $profilingTool = get_smallest_tool($pdo, 'profiling tool', $machine['id']);
    $profilingToolstrategy = "(profiling tool OD finish;" . $profilingTool['toolNum'] . ";" . $profilingTool['toolName'] . ")\n";
    $backsideClearance = ODfinishingClearance($pdo, $profile['ODvertexArray'], $profilingToolstrategy, $machine, $stock);
    $gCode .= lathe_gt_rough_OD($profile, $backsideClearance, $tool, $machine, $stock, "\n(Backside Clearance)\n");

    //3mm grooving tool finish      -OD2
    $gCode .= lathe_gt_finish_OD($profile, $tool, $machine, $stock, array('numSpringPasses'=>1, 'startXposition'=>-0.125, 'endXposition'=>-0.35));
    //1.5mm grooving tool finish    -OD1 and OD4
    $tool = get_smallest_tool($pdo, 'grooving tool', $machine['id']);
    $gCode .= lathe_gt_finish_OD($profile, $tool, $machine, $stock, array('numSpringPasses'=>1, 'startXposition'=>0.05, 'endXposition'=>-0.175));
    $gCode .= lathe_gt_finish_OD($profile, $tool, $machine, $stock, array('numSpringPasses'=>1, 'startXposition'=>-0.475, 'endXposition'=>-0.7));
    //facing tool finish            -OD3
    $tool = get_largest_tool($pdo, "facing tool", 100.0, $machine['id']);
    $gCode .= lathe_turning_finish_OD($profile, $tool, $machine, $stock, array('numSpringPasses'=>1, 'startIndex'=>4, 'endIndex'=>5));
    //profiling tool finish         -OD5
    $gCode .= lathe_pt_finish_OD($profile, $profilingTool, $machine, $stock, array('numSpringPasses'=>1, 'startIndex'=>8, 'endIndex'=>9));

    //1/2 em flats                  -FL5
    //3/8 em flats                  -FL4
    $tool = get_largest_tool($pdo, 'endmill', 0.385, $machine['id']);
    $gCode .= CAL_em_flats($tool, $machine, $stock, 2, 1.1, -0.525, -0.7);
    //1/4 em flats                  -FL3
    $tool = get_largest_tool($pdo, 'endmill', 0.26, $machine['id']);
    $gCode .= CAL_em_flats($tool, $machine, $stock, 2, 0.95, -0.35, -0.525);
    //3/16 em flats                 -FL2
    $tool = get_largest_tool($pdo, 'endmill', 0.2, $machine['id']);
    $gCode .= CAL_em_flats($tool, $machine, $stock, 2, 0.8, -0.175, -0.35);
    //1/8 em flats                  -FL1 
    $tool = get_largest_tool($pdo, 'endmill', 0.15, $machine['id']);
    $gCode .= CAL_em_flats($tool, $machine, $stock, 2, 0.65, 0.0, -0.175);

    //rough ID - 1/8 em 
    $gCode .= "G00 Z" . dec4(14.5) . "\n";
    $gCode .= "G00 X" . dec4($tool['offsetZ']) . "\n";
    $gCode .= lathe_em_rough_boring($profile, $tool, $machine, $stock, 11, 1, 0.015);

    //1/8 bb finish                 -ID1
    $tool = get_largest_tool($pdo, 'boring bar', 0.15, $machine['id']);
    $gCode .= lathe_bar_finish_boring($profile, $tool, $machine, $stock, 1, 3, 2);
    //3/16 bb finish                -ID2
    $tool = get_largest_tool($pdo, 'boring bar', 0.2, $machine['id']);
    $gCode .= lathe_bar_finish_boring($profile, $tool, $machine, $stock, 1, 5, 4);
    //1/4 bb finish                 -ID3
    $tool = get_largest_tool($pdo, 'boring bar', 0.26, $machine['id']);
    $gCode .= lathe_bar_finish_boring($profile, $tool, $machine, $stock, 1, 7, 6);
    //3/8 bb finish                 -ID4
    $tool = get_largest_tool($pdo, 'boring bar', 0.385, $machine['id']);
    $gCode .= lathe_bar_finish_boring($profile, $tool, $machine, $stock, 1, 9, 8);
    //1/2 bb finish                 -ID5

    //part off
    $tool = get_largest_tool($pdo, 'grooving tool', 2.0, $machine['id']);
    $gCode .= lathe_parting($profile, $tool, $machine, $stock);

    return $gCode . gCodePostamble();

}

function toolOffsetGcode(object $pdo, array $settings) {
    
    $toolNum = intval($settings['toolNum'] ?? "1");
    $diameter = floatval($settings['targetDiameter'] ?? "0.95");
    $h = floatval($settings['length'] ?? "0.175");
    $cuttingType = $settings['cuttingType'] ?? "finish";
    $materialType = $settings['material'] ?? "plastic";
    
    $gCode = "(Stock Material: ".$materialType.", Target Diameter: ".$diameter." in)
(Machine: Bugs)

(INSTRUCTIONS)
(1. Run this program - work should already be zeroed)
(2. Enter Measurements into the Tool Offset Form)
(3. Click Submit - this will modify all future G-code files to use the new tool offset)\n";

    $gCode .= gCodePreamble();
    $machine = get_machineByID($pdo, 1);
    $stock = get_stockMaterialByNameAndDiameter($pdo, 'Acetal Black', $diameter);
    $stock['materialType'] = $materialType;
    $stock['coolant'] = chooseCoolant($stock['materialType'], "auto");
    
    $profileSVGstring = "M0 0L".($diameter/2)." 0L".($diameter/2)." ".$h."L0 ".$h."Z";
    $profile = createProfile($profileSVGstring, $profileSVGstring, "M0 0 L0 1 Z", "in");

    //add work stop at beginning
    //$tool = get_largest_tool($pdo, "facing tool", 100.0, $machine['id']);
    //$gCode .= work_stop($tool, $machine, $stock, 1.5);

    $tool = get_toolByNum($pdo, $toolNum, $machine['id'], true);
    $CAMsettings = array('numSpringPasses' => 3, 'cuttingType'=>$settings['cuttingType'], 'endIndex'=>1);
    switch($tool['toolType']) {
        case "grooving tool":
            $gCode .= lathe_gt_finish_OD($profile, $tool, $machine, $stock, $CAMsettings);
            break;
        case "profiling tool":
            $gCode .= lathe_pt_finish_OD($profile, $tool, $machine, $stock, $CAMsettings);
            break;
        case "facing tool":
            $gCode .= lathe_turning_finish_OD($profile, $tool, $machine, $stock, $CAMsettings);
            break;
        case "endmill":
            $gCode .= CAL_em_flats($tool, $machine, $stock, 2, $diameter, 0.0, -$h);
            break;
        case "boring bar":
            $length = $h;
            $radius = $diameter/2;
            $profileSVGstring = "M 0 -".dec4($length)."L ".dec4($radius)." -".dec4($length)."L ".dec4($radius)." 0L ".dec4($radius+0.1)." 0L ".dec4($radius+0.1)." -".dec4($length+0.1)."L 0 -".dec4($length+0.1)."Z";
            $profile = createProfile($profileSVGstring, $profileSVGstring, "M0 0 L0 1 Z", "in");
            $gCode .= lathe_bar_finish_boring($profile, $tool, $machine, $stock, 1);
            break;
    }

    return $gCode . gCodePostamble();
}

function workStopGcode(object $pdo, array $settings) {
    
    $stickout = floatval($settings['stickout'] ?? "1.5");
    
    $gCode = "(Work Stop setting stickout to: ".$stickout." in)\n(Machine: Bugs)\n";
    $gCode .= gCodePreamble();
    $machine = get_machineByID($pdo, 1);
    $stock = get_stockMaterialByNameAndDiameter($pdo, 'Acetal Black', 0.95);
    $stock['coolant'] = "off";

    $tool = get_largest_tool($pdo, "facing tool", 100.0, $machine['id']);
    $gCode .= work_stop($tool, $machine, $stock, $stickout);

    return $gCode . "\nM25\nM35\nM30\n%";
}

function CAL_em_flats(array $tool, array $machine, array $stock, int $numFlats, float $acrossFlats, float $startPosition, float $endPosition, bool $useBaxisXoffset=true) {
    //stock properties
    $materialType = $stock["materialType"];
    $stockDiameter = $stock["diameter_in"];

    //material/tool properties
    $stepovers = []; parse_str($tool['stepover'], $stepovers); $stepover = $stepovers[$materialType];
    $IPTs = []; parse_str($tool['IPT'], $IPTs); $IPT = $IPTs[$materialType];
    $SFMs = []; parse_str($tool['SFM'], $SFMs); $millSFM = $SFMs[$materialType];
    $numFlutes = $tool['numFlutes'];
    $feedRate = $IPT * $numFlutes;
    $toolOffset = array('A'=>$tool["offsetA"], 'B'=>$tool["offsetB"], 'C'=>$tool["offsetC"], 
                        'X'=>$tool["offsetX"], 'Y'=>$tool["offsetY"], 'Z'=>$tool["offsetZ"]);
    $toolDiameter = $tool['toolDiameter'];
    $toolRadius = $toolDiameter/2;
    $LOC = $tool['fluteLength'];

    //machine properties
    $maxLatheSpindleRPM = $machine["maxLatheSpindleRPM"];
    $maxMillSpindleRPM = $machine["maxMillSpindleRPM"];
    $maxFeedRate = $machine["maxFeedRate_IPM"];
    if($useBaxisXoffset) {
        $toolOffset = BaxisOffsets(0.0, $toolOffset, $machine);
    }

    //other settings
    $enteringCutClearance = 0.1;
    $exitingCutClearance = 0.01; //in (distance from stock that the tool will retract tool from)

    //calculate machine-capable feeds and speeds
    $millRPM = $millSFM * 12 / pi() / $toolDiameter; if($millRPM > $maxMillSpindleRPM) { $millRPM = $maxMillSpindleRPM; }
    $millIPM = $millRPM * $feedRate; if($millIPM > $maxFeedRate) { $millIPM = $maxFeedRate; }

    
    $gCodeString = "";
    for ($i=0; $i<$numFlats; $i++) {
        $gCodeString .= "G00 X" . dec4($toolOffset['X'] + $startPosition + $toolRadius + $enteringCutClearance) . "\n";     //rapid in X
        $gCodeString .= "G00 Y" . dec4($toolOffset['Y'] + $stockDiameter/2) . " Z" . dec4($toolOffset['Z'] + $acrossFlats/2) . "\n";     //rapid in Y and Z
        $gCodeString .= "M11\n";    //unlock A axis
        $gCodeString .= "G00 A" . dec4($toolOffset['A'] + 360.0*$i/$numFlats) . "\n";     //rapid in A 
        $gCodeString .= "M10\n";    //lock A axis

        $complete = false;
        $Xcut = $startPosition + $stepover;
        while(!$complete) {
            $Xcut -= 2*$stepover;
            if($Xcut <= $endPosition) {
                $Xcut = $endPosition;
                $complete = true;
            }
            $gCodeString .= "G01 X" . dec4($toolOffset['X'] + $Xcut + $stepover + $toolRadius) . " F" . dec1($millIPM) . "\n";
            $gCodeString .= "G01 Y" . dec4($toolOffset['Y'] - $stockDiameter/2) . "\n";
            $gCodeString .= "G01 X" . dec4($toolOffset['X'] + $Xcut + $toolRadius) . "\n";
            $gCodeString .= "G01 Y" . dec4($toolOffset['Y'] + $stockDiameter/2) . "\n";
        }
        $gCodeString .= "G01 Y" . dec4($toolOffset['Y'] - $stockDiameter/2) . "\n";  //spring pass
        $gCodeString .= "G00 Z" . dec4($toolOffset['Z'] + $stockDiameter/2 + $enteringCutClearance) . "\n";  //exit
    }
    $gCodeString .= "G00 X" . dec4($toolOffset['X'] + $startPosition + $toolRadius + $enteringCutClearance) . "\n";     //rapid in X
    
    $gCodeStart = "\n(Flats T" . $tool['toolNum'] . " " . $tool['toolName'] . ")\n";    //comment
    $gCodeStart .= "M25\n";    //stop lathe spindle
    $gCodeStart .= "M13\n";    //unlock C axis
    $gCodeStart .= "M06 T" . $tool['toolNum'] . "\n";    //tool change
    $gCodeStart .= "M33 S" . dec1($millRPM) . "\n";    //change spindle speed
    $gCodeStart .= "G00 B" . dec4($toolOffset['B']) . "\n";     //rapid in B

    return $gCodeStart . $gCodeString;

}

function CAL_em_face(array $tool, array $machine, array $stock, bool $useBaxisXoffset=true) {
    //stock properties
    $materialType = $stock["materialType"];
    $stockDiameter = $stock["diameter_in"];

    //material/tool properties
    $stepovers = []; parse_str($tool['stepover'], $stepovers); $stepover = $stepovers[$materialType];
    $IPTs = []; parse_str($tool['IPT'], $IPTs); $IPT = $IPTs[$materialType];
    $SFMs = []; parse_str($tool['SFM'], $SFMs); $millSFM = $SFMs[$materialType];
    $numFlutes = $tool['numFlutes'];
    $feedRate = $IPT * $numFlutes;
    $toolOffset = array('A'=>$tool["offsetA"], 'B'=>$tool["offsetB"], 'C'=>$tool["offsetC"], 
                        'X'=>$tool["offsetX"], 'Y'=>$tool["offsetY"], 'Z'=>$tool["offsetZ"]);
    $toolDiameter = $tool['toolDiameter'];
    $toolRadius = $toolDiameter/2;
    $LOC = $tool['fluteLength'];

    //machine properties
    $maxLatheSpindleRPM = $machine["maxLatheSpindleRPM"];
    $maxMillSpindleRPM = $machine["maxMillSpindleRPM"];
    $maxFeedRate = $machine["maxFeedRate_IPM"];
    if($useBaxisXoffset) {
        $toolOffset = BaxisOffsets(0.0, $toolOffset, $machine);
    }

    //other settings
    $enteringCutClearance = 0.1;
    $exitingCutClearance = 0.01; //in (distance from stock that the tool will retract tool from)
    $startPosition = 0.0;
    $endPosition = -0.05;

    //calculate machine-capable feeds and speeds
    $millRPM = $millSFM * 12 / pi() / $toolDiameter; if($millRPM > $maxMillSpindleRPM) { $millRPM = $maxMillSpindleRPM; }
    $millIPM = $millRPM * $feedRate; if($millIPM > $maxFeedRate) { $millIPM = $maxFeedRate; }

    
    $gCodeString = "";

    $gCodeString .= "G01 X" . dec4($toolOffset['X'] + $startPosition + $toolRadius + $stepover) . " F" . dec4($millIPM) . "\n";     //position in X
    $gCodeString .= "G91\n";    //incremental mode
    $gCodeString .= "G93\n";    //inverse time mode
    $Xcut = $endPosition - ($startPosition + $stepover);
    $numTurns = $Xcut / $stepover;
    $Acut = 360.0 * $numTurns;
    $cutDist = pi() * $stockDiameter * $numTurns;
    $invTime = abs($millIPM / $cutDist);
    $gCodeString .= "G01 X" . dec4($Xcut) . " A" . dec4($Acut) . " F" . dec4($invTime) . "\n";     //cut spiral in X and A
    //planar circle to cleanup 
    $numTurns = -2;
    $cutDist = pi() * $stockDiameter * $numTurns;
    $invTime = abs($millIPM / $cutDist);
    $gCodeString .= "G01 A" . dec4(360.0 * $numTurns) . " F" . dec4($invTime) . "\n";     //cut circle in A

    $gCodeString .= "G01 X" . dec4($exitingCutClearance) . " F" . dec4(abs($millIPM / $exitingCutClearance)) . "\n";     //exit X
    $gCodeString .= "G90\n";    //absolute mode
    $gCodeString .= "G94\n";    //units/min mode
    $gCodeString .= "G00 Z" . dec4($toolOffset['Z'] + $stockDiameter/2 + $enteringCutClearance) . "\n";  //exit Z

    $gCodeStart = "\n(Face T" . $tool['toolNum'] . " " . $tool['toolName'] . ")\n";    //comment
    $gCodeStart .= "M25\n";    //stop lathe spindle
    $gCodeStart .= "M13\n";    //unlock C axis
    $gCodeStart .= "M06 T" . $tool['toolNum'] . "\n";    //tool change
    $gCodeStart .= "M33 S" . dec1($millRPM) . "\n";    //change spindle speed
    $gCodeStart .= "G00 B" . dec4($toolOffset['B']) . "\n";     //rapid in B
    $gCodeStart .= "G00 X" . dec4($toolOffset['X'] + $startPosition + $toolRadius + $enteringCutClearance) . "\n";     //rapid in X
    $gCodeStart .= "G00 Y" . dec4($toolOffset['Y']) . " Z" . dec4($toolOffset['Z'] - 0.01) . "\n";     //rapid in Y and Z
    $gCodeStart .= "M11\n";    //unlock A axis
    $gCodeStart .= "G00 A" . dec4($toolOffset['A']) . "\n";     //rapid in A 

    return $gCodeStart . $gCodeString;

}

function CAL_em_bore(array $tool, array $machine, array $stock, bool $useBaxisXoffset=true) {
    //stock properties
    $materialType = $stock["materialType"];
    $stockDiameter = $stock["diameter_in"];

    //material/tool properties
    $stepovers = []; parse_str($tool['stepover'], $stepovers); $stepover = $stepovers[$materialType];
    $IPTs = []; parse_str($tool['IPT'], $IPTs); $IPT = $IPTs[$materialType];
    $SFMs = []; parse_str($tool['SFM'], $SFMs); $millSFM = $SFMs[$materialType];
    $numFlutes = $tool['numFlutes'];
    $feedRate = $IPT * $numFlutes;
    $toolOffset = array('A'=>$tool["offsetA"], 'B'=>$tool["offsetB"], 'C'=>$tool["offsetC"], 
                        'X'=>$tool["offsetX"], 'Y'=>$tool["offsetY"], 'Z'=>$tool["offsetZ"]);
    $toolDiameter = $tool['toolDiameter'];
    $toolRadius = $toolDiameter/2;
    $LOC = $tool['fluteLength'];

    //machine properties
    $maxLatheSpindleRPM = $machine["maxLatheSpindleRPM"];
    $maxMillSpindleRPM = $machine["maxMillSpindleRPM"];
    $maxFeedRate = $machine["maxFeedRate_IPM"];
    if($useBaxisXoffset) {
        $toolOffset = BaxisOffsets(90.0, $toolOffset, $machine);
    } else {
        $toolOffset['X'] = $tool['offsetZ'];
        $toolOffset['Z'] = -$tool['offsetX'];
        $toolOffset['B'] = 90.0;
    }

    //other settings
    $enteringCutClearance = 0.1;
    $exitingCutClearance = 0.01; //in (distance from stock that the tool will retract tool from)
    $startPosition = -0.05;
    $endPosition = $startPosition - 0.125;
    $boreRadius = 0.1875;
    $helixAngle = deg2rad(2.0);

    //calculate machine-capable feeds and speeds
    $millRPM = $millSFM * 12 / pi() / $toolDiameter; if($millRPM > $maxMillSpindleRPM) { $millRPM = $maxMillSpindleRPM; }
    $millIPM = $millRPM * $feedRate; if($millIPM > $maxFeedRate) { $millIPM = $maxFeedRate; }

    
    $gCodeString = "";

    $gCodeString .= "G91\n";    //incremental mode
    $gCodeString .= "G93\n";    //inverse time mode

    $Xcut = $endPosition - ($startPosition + $enteringCutClearance);
    $Acut = rad2deg($Xcut / (tan($helixAngle) * $boreRadius));
    $cutDist = ($Xcut) / sin($helixAngle);
    $invTime = abs($millIPM / $cutDist);
    $gCodeString .= "G01 X" . dec4($Xcut) . " A" . dec4($Acut) . " F" . dec4($invTime) . "\n";     //cut spiral in X and A
    //planar circle to cleanup 
    $numTurns = -1;
    $cutDist = 2 * pi() * $boreRadius * $numTurns;
    $invTime = abs($millIPM / $cutDist);
    $gCodeString .= "G01 A" . dec4(360.0 * $numTurns) . " F" . dec4($invTime) . "\n";     //cut circle in A

    $gCodeString .= "G90\n";    //absolute mode
    $gCodeString .= "G94\n";    //units/min mode
    $gCodeString .= "G01 X" . dec4($toolOffset['X'] + $endPosition + $exitingCutClearance) . " Z" . dec4($toolOffset['Z']) . " F" . dec4($millIPM) . "\n";     //exit X and Z
    $gCodeString .= "G00 X" . dec4($toolOffset['X'] + $startPosition + $enteringCutClearance) . "\n";  //exit X

    $gCodeStart = "\n(Bore T" . $tool['toolNum'] . " " . $tool['toolName'] . ")\n";    //comment
    $gCodeStart .= "M25\n";    //stop lathe spindle
    $gCodeStart .= "M13\n";    //unlock C axis
    $gCodeStart .= "M06 T" . $tool['toolNum'] . "\n";    //tool change
    $gCodeStart .= "M33 S" . dec1($millRPM) . "\n";    //change spindle speed
    $gCodeStart .= "G00 Z14.5\n";     //rapid in Z to machine max to rotate B axis
    $gCodeStart .= "G00 X" . dec4($toolOffset['X'] + $startPosition + $enteringCutClearance) . "\n";     //rapid in X
    $gCodeStart .= "G00 B" . dec4($toolOffset['B']) . "\n";     //rapid in B
    $gCodeStart .= "G00 Y" . dec4($toolOffset['Y']) . " Z" . dec4($toolOffset['Z'] + $boreRadius - $toolRadius) . "\n";     //rapid in Y and Z
    $gCodeStart .= "M11\n";    //unlock A axis
    $gCodeStart .= "G00 A" . dec4($toolOffset['A']) . "\n";     //rapid in A 

    return $gCodeStart . $gCodeString;

}

function CAL_parting(array $tool, array $machine, array $stock) {

    //stock properties
    $stockDiameter = $stock["diameter_in"];
    $materialType = $stock["materialType"];
    //material/tool properties
    $IPTs = []; parse_str($tool['IPT'], $IPTs); $IPT = $IPTs[$materialType];
    $SFMs = []; parse_str($tool['SFM'], $SFMs); $latheSFM = $SFMs[$materialType];
    $numFlutes = $tool['numFlutes'];
    $feedRate = $IPT * $numFlutes;
    $toolOffset = array('A'=>$tool["offsetA"], 'B'=>$tool["offsetB"], 'C'=>$tool["offsetC"], 
                        'X'=>$tool["offsetX"], 'Y'=>$tool["offsetY"], 'Z'=>$tool["offsetZ"]);
    $toolWidth = $tool['toolDiameter'];
    $toolHolderWidth = 2.0 * $tool['offsetX'];
    $toolLength = $tool['fluteLength'];
    $stepover = $toolWidth - 0.015;
    $peckDistances = []; parse_str($tool['stepover'], $peckDistances); $peckDistance = floatval($peckDistances[$materialType]);

    //machine properties
    $maxLatheSpindleRPM = $machine["maxLatheSpindleRPM"];
    $maxFeedRate = $machine["maxFeedRate_IPM"];
    $CaxisMultiplier = $machine["cAxisMultiplier"];

    //other settings
    $leaveOnRadius = -0.01;
    $enteringCutClearance = 0.1; //in (distance from stock that the tool will initiate cutting from)
    $Xcut = -0.250;
        
    //calculate machine-capable feeds and speeds
    $avgDiameter = $stockDiameter;
    $latheRPM = $latheSFM * 12 / pi() / $avgDiameter; if($latheRPM > $maxLatheSpindleRPM) { $latheRPM = $maxLatheSpindleRPM; }
    $latheIPM = $latheRPM * $feedRate; if($latheIPM > $maxFeedRate) { $latheIPM = $maxFeedRate; }

    $gCodeString = "";

    //plunge to leaveOnRadius
    $gCodeString .= "G01 Z" . dec4($toolOffset['Z'] + $leaveOnRadius) . " F" . dec4($latheIPM) . "\n";               //cut in Z

    //retract Z to above stock
    $gCodeString .= "G00 Z" . dec4($toolOffset['Z'] + $stockDiameter/2 + $enteringCutClearance) . "\n";                  //retract in Z

    $gCodeStart = "\n(Lathe Parting T" . $tool['toolNum'] . " " . $tool['toolName'] . ")\n";    //comment
    $gCodeStart .= "M35\n";    //turn off milling spindle
    $gCodeStart .= "M11\n";    //unlock A axis
    $gCodeStart .= "M13\n";    //unlock C axis
    $gCodeStart .= "M06 T" . $tool['toolNum'] . "\n";    //tool change
    $gCodeStart .= "M23 S" . dec1($latheRPM) . "\n"; 
    $gCodeStart .= "G00 B" . dec4($toolOffset['B']) . " C" . dec4($toolOffset['C']) . "\n";     //rapid in B and C
    $gCodeStart .= "M12\n";      //lock C axis
    $gCodeStart .= "G00 X" . dec4($toolOffset['X'] + $Xcut) . "\n";     //position in X
    $gCodeStart .= "G00 Y" . dec4($toolOffset['Y']) . " Z" . dec4($toolOffset['Z'] + $stockDiameter/2 + $enteringCutClearance) . "\n";     //rapid in Y and Z

    return $gCodeStart . $gCodeString;
}

function cleanup(object $pdo, float $OD, string $materialType, float $distance) {
    $gCode = "(Stock Material: ".$materialType.", Diameter: ".$OD." in)\n(Machine: Bugs)\n";
    $gCode .= gCodePreamble();
    $machine = get_machineByID($pdo, 1);
    $tool = get_largest_tool($pdo, "facing tool", 100.0, $machine['id']);
    $stock = array('id'=>0, 'commonName'=>$materialType, 'diameter_in'=>$OD, 
        'price_per_foot'=>0, 'qtyInStock'=>0, 'materialType'=>$materialType, 
        'materialLimits_id'=>1, 'machinability_1112'=>1, 'restockTime_days'=>0);
    $stock['coolant'] = chooseCoolant($stock['materialType']);
    
    $cleanup = lathe_facing($tool, $machine, $stock, array('endPosition'=>-abs($distance), 'numSpringPasses'=>1));
    $stats = analyzeGcode($tool, $machine, $stock, $cleanup);

    $gCode .= work_stop($tool, $machine, $stock, $stats['requiredStickout']+0.11);
    $gCode .= $cleanup;

    return $gCode . gCodePostamble();
}

function Test(object $pdo, string $type) {


    $stock = array('id'=>0, 'commonName'=>'Acetal Black', 'diameter_in'=>1.0, 
        'price_per_foot'=>0, 'qtyInStock'=>0, 'materialType'=>'plastic', 
        'materialLimits_id'=>1, 'machinability_1112'=>1, 'restockTime_days'=>0);
    $stock['coolant'] = "off";
    $machine = get_machineByID($pdo, 1);
    $part = array('part_name'=>"", 'PB_material'=>"Acetal Black;noLC", 'profileUnits'=>"mm", 'PB_gearDetails'=>"");

    switch ($type) {
        case "gearKing":
            $SVGstring = "M 0 0L 10 0L 10 1.15L9.9113 1.1962L9.8252 1.2470L9.7418 1.3022L9.6614 1.3616L9.5842 1.4252L9.5105 1.4927L9.4403 1.5639L9.3740 1.6388L9.3116 1.7169L9.2534 1.7982L9.1995 1.8824L9.1501 1.9693L9.1052 2.0587L9.0651 2.1503L9.0297 2.2438L8.9993 2.3391L8.9739 2.4358L8.9536 2.5337L8.9384 2.6325L8.9284 2.7320L8.9236 2.8319L8.9239 2.9319L8.9295 3.0317L8.9402 3.1311L8.9561 3.2298L8.9771 3.3276L9.0032 3.4241L9.0343 3.5191L9.0703 3.6124L9.1111 3.7037L9.1566 3.7927L9.2067 3.8793L9.2612 3.9631L9.3200 4.0440L9.3829 4.1217L9.4497 4.1960L9.5204 4.2668L9.5946 4.3338L9.6723 4.3968L9.7531 4.4557L9.8369 4.5102L9.9234 4.5604L10 4.600000381469727L 10 5.75L9.9425 5.8318L9.8852 5.9138L9.8281 5.9959L9.7713 6.0781L9.7147 6.1606L9.6583 6.2432L9.6022 6.3260L9.5463 6.4089L9.4906 6.4920L9.4352 6.5752L9.3800 6.6586L9.3251 6.7422L9.2704 6.8259L9.2159 6.9097L9.1617 6.9937L9.1077 7.0779L9.0540 7.1623L9.0005 7.2467L8.9472 7.3314L8.8942 7.4162L8.8414 7.5011L8.7889 7.5862L8.7366 7.6714L8.6846 7.7568L8.6328 7.8424L8.5812 7.9281L8.5299 8.0139L8.4788 8.0999L8.4280 8.1860L8.3775 8.2723L8.3271 8.3587L8.2771 8.4452L8.2272 8.5319L8.1776 8.6188L8.1283 8.7058L8.0792 8.7929L8.0304 8.8802L7.9818 8.9675L7.9335 9.0551L7.8854 9.1428L7.8375 9.2306L7.7900 9.3185L7.7426 9.4066L7.6955 9.4949L7.6487 9.5832L7.6021 9.6717L7.5558 9.7603L7.5097 9.8491L7.4639 9.9380L7.4184 10.0270L7.3731 10.1161L7.3280 10.2054L7.2832 10.2948L7.2387 10.3844L7.1944 10.4740L7.1503 10.5638L7.1066 10.6537L7.0631 10.7437L7.0198 10.8339L6.9768 10.9242L6.9341 11.0146L6.8916 11.1051L6.8494 11.1958L6.8074 11.2865L6.7657 11.3774L6.7242 11.4684L6.6831 11.5596L6.6421 11.6508L6.6015 11.7422L6.5611 11.8336L6.5209 11.9252L6.4811 12.0169L6.4414 12.1087L6.4021 12.2007L6.3630 12.2927L6.3242 12.3849L6.2856 12.4771L6.2473 12.5695L6.2092 12.6620L6.1715 12.7546L6.1340 12.8473L6.0967 12.9401L6.0597 13.0330L6.0230 13.1260L5.9866 13.2191L5.9504 13.3124L5.9145 13.4057L5.8788 13.4991L5.8435 13.5926L5.8084 13.6863L5.7735 13.7800L5.7389 13.8738L5.7046 13.9678L5.6706 14.0618L5.6368 14.1559L5.6033 14.2502L5.5701 14.3445L5.5371 14.4389L5.5044 14.5334L5.4720 14.6280L5.4398 14.7227L5.4079 14.8174L5.3763 14.9123L5.3450 15.0073L5.3139 15.1023L5.2831 15.1975L5.2526 15.2927L5.2224 15.3880L5.1924 15.4834L5.1627 15.5789L5.1332 15.6745L5.1041 15.7701L5.0752 15.8659L5.0466 15.9617L5.0182 16.0576L4.9901 16.1536L4.9624 16.2496L4.9348 16.3458L4.9076 16.4420L4.8806 16.5383L4.8539 16.6346L4.8275 16.7311L4.8014 16.8276L4.7755 16.9242L4.7499 17.0209L4.7246 17.1176L4.6996 17.2144L4.6748 17.3113L4.6503 17.4083L4.6261 17.5053L4.6022 17.6024L4.5785 17.6996L4.5551 17.7968L4.5320 17.8941L4.5092 17.9914L4.4867 18.0889L4.4644 18.1864L4.4424 18.2839L4.4207 18.3815L4.3993 18.4792L4.3782 18.5769L4.3573 18.6747L4.3367 18.7726L4.3164 18.8705L4.2964 18.9685L4.2766 19.0665L4.2572 19.1646L4.2380 19.2627L4.2191 19.3609L4.2004 19.4592L4.1821 19.5575L4.1640 19.6558L4.1462 19.7543L4.1287 19.8527L4.1115 19.9512L4.0946 20.0498L4.0779 20.1484L4.0615 20.2470L4.0455 20.3457L4.0296 20.4445L4.0141 20.5432L3.9989 20.6421L3.9839 20.7409L3.9692 20.8399L3.9548 20.9388L3.9407 21.0378L3.9269 21.1369L3.9133 21.2359L3.9001 21.3351L3.8871 21.4342L3.8744 21.5334L3.8619 21.6326L3.8498 21.7319L3.8380 21.8312L3.8264 21.9305L3.8151 22.0299L3.8041 22.1293L3.7934 22.2287L3.7830 22.3281L3.7728 22.4276L3.7630 22.5271L3.7534 22.6267L3.7441 22.7262L3.7351 22.8258L3.7264 22.9255L3.7179 23.0251L3.7098 23.1248L3.7019 23.2245L3.6943 23.3242L3.6870 23.4239L3.6800 23.5237L3.6733 23.6234L3.6668 23.7232L3.6607 23.8230L3.6548 23.9229L3.6492 24.0227L3.6439 24.1226L3.6389 24.2224L3.6342 24.3223L3.6297 24.4222L3.6256 24.5221L3.6217 24.6221L3.6181 24.7220L3.6148 24.8219L3.6118 24.9219L3.6090 25.0219L3.6066 25.1218L3.6044 25.2218L3.6025 25.3218L3.6009 25.4218L3.600001096725464 25.48999786376953L 3.6 27L 9.9 27L9.9998 27.0049L10.0987 27.0197L10.1956 27.0444L10.2895 27.0787L10.3794 27.1222L10.4646 27.1745L10.5441 27.2351L10.6173 27.3032L10.6833 27.3783L10.7415 27.4595L10.7913 27.5462L10.8322 27.6374L10.8638 27.7322L10.8856 27.8298L10.8975 27.9290L10.899999618530273 28L 10.9 34L10.8951 34.0998L10.8802 34.1987L10.8556 34.2956L10.8213 34.3895L10.7778 34.4794L10.7255 34.5646L10.6649 34.6441L10.5968 34.7173L10.5217 34.7833L10.4405 34.8415L10.3538 34.8913L10.2626 34.9322L10.1677 34.9637L10.0702 34.9856L9.9710 34.9975L9.899999618530273 35L 4.6 35L 4.6 36.51L4.6006 36.6100L4.6032 36.7100L4.6078 36.8099L4.6144 36.9096L4.6230 37.0093L4.6336 37.1087L4.6461 37.2079L4.6607 37.3068L4.6772 37.4055L4.6957 37.5037L4.7161 37.6016L4.7385 37.6991L4.7629 37.7961L4.7892 37.8925L4.8174 37.9885L4.8475 38.0838L4.8795 38.1786L4.9134 38.2726L4.9492 38.3660L4.9869 38.4586L5.0264 38.5505L5.0677 38.6416L5.1108 38.7318L5.1557 38.8211L5.2024 38.9096L5.2509 38.9970L5.3011 39.0835L5.3530 39.1690L5.4067 39.2534L5.4620 39.3367L5.5189 39.4189L5.5775 39.4999L5.6377 39.5798L5.6995 39.6584L5.7628 39.7358L5.8277 39.8119L5.8941 39.8867L5.9620 39.9601L6 40L6.0783 40.0620L6.1453 40.1360L6.1991 40.2202L6.2382 40.3121L6.2614 40.4093L6.2683 40.5089L6.2585 40.6083L6.2323 40.7047L6.1905 40.7954L6.1343 40.8780L6.0651 40.9501L6.000001430511475 41L 2 41L 2 43L 4 43L 4 46L 2 46L 2 48.5L 0 48.5Z";
            $part['part_name'] = "gear king";
            $part['PB_gearDetails'] = "gearType=Helical Gear,unitSystem=mm,module=1,numTeeth=14,helixAngle=45,helixDirection=LH,startPos=35,endPos=27,profileShift=0,pressureAngle=20;";
            break;
        case "gearQueen":
            $SVGstring = "M 0 0L 10 0L 10 1.15L9.9113 1.1962L9.8252 1.2470L9.7418 1.3022L9.6614 1.3616L9.5842 1.4252L9.5105 1.4927L9.4403 1.5639L9.3740 1.6388L9.3116 1.7169L9.2534 1.7982L9.1995 1.8824L9.1501 1.9693L9.1052 2.0587L9.0651 2.1503L9.0297 2.2438L8.9993 2.3391L8.9739 2.4358L8.9536 2.5337L8.9384 2.6325L8.9284 2.7320L8.9236 2.8319L8.9239 2.9319L8.9295 3.0317L8.9402 3.1311L8.9561 3.2298L8.9771 3.3276L9.0032 3.4241L9.0343 3.5191L9.0703 3.6124L9.1111 3.7037L9.1566 3.7927L9.2067 3.8793L9.2612 3.9631L9.3200 4.0440L9.3829 4.1217L9.4497 4.1960L9.5204 4.2668L9.5946 4.3338L9.6723 4.3968L9.7531 4.4557L9.8369 4.5102L9.9234 4.5604L10 4.600000381469727L 10 5.75L9.9425 5.8318L9.8852 5.9138L9.8281 5.9959L9.7713 6.0781L9.7147 6.1606L9.6583 6.2432L9.6022 6.3260L9.5463 6.4089L9.4906 6.4920L9.4352 6.5752L9.3800 6.6586L9.3251 6.7422L9.2704 6.8259L9.2159 6.9097L9.1617 6.9937L9.1077 7.0779L9.0540 7.1623L9.0005 7.2467L8.9472 7.3314L8.8942 7.4162L8.8414 7.5011L8.7889 7.5862L8.7366 7.6714L8.6846 7.7568L8.6328 7.8424L8.5812 7.9281L8.5299 8.0139L8.4788 8.0999L8.4280 8.1860L8.3775 8.2723L8.3271 8.3587L8.2771 8.4452L8.2272 8.5319L8.1776 8.6188L8.1283 8.7058L8.0792 8.7929L8.0304 8.8802L7.9818 8.9675L7.9335 9.0551L7.8854 9.1428L7.8375 9.2306L7.7900 9.3185L7.7426 9.4066L7.6955 9.4949L7.6487 9.5832L7.6021 9.6717L7.5558 9.7603L7.5097 9.8491L7.4639 9.9380L7.4184 10.0270L7.3731 10.1161L7.3280 10.2054L7.2832 10.2948L7.2387 10.3844L7.1944 10.4740L7.1503 10.5638L7.1066 10.6537L7.0631 10.7437L7.0198 10.8339L6.9768 10.9242L6.9341 11.0146L6.8916 11.1051L6.8494 11.1958L6.8074 11.2865L6.7657 11.3774L6.7242 11.4684L6.6831 11.5596L6.6421 11.6508L6.6015 11.7422L6.5611 11.8336L6.5209 11.9252L6.4811 12.0169L6.4414 12.1087L6.4021 12.2007L6.3630 12.2927L6.3242 12.3849L6.2856 12.4771L6.2473 12.5695L6.2092 12.6620L6.1715 12.7546L6.1340 12.8473L6.0967 12.9401L6.0597 13.0330L6.0230 13.1260L5.9866 13.2191L5.9504 13.3124L5.9145 13.4057L5.8788 13.4991L5.8435 13.5926L5.8084 13.6863L5.7735 13.7800L5.7389 13.8738L5.7046 13.9678L5.6706 14.0618L5.6368 14.1559L5.6033 14.2502L5.5701 14.3445L5.5371 14.4389L5.5044 14.5334L5.4720 14.6280L5.4398 14.7227L5.4079 14.8174L5.3763 14.9123L5.3450 15.0073L5.3139 15.1023L5.2831 15.1975L5.2526 15.2927L5.2224 15.3880L5.1924 15.4834L5.1627 15.5789L5.1332 15.6745L5.1041 15.7701L5.0752 15.8659L5.0466 15.9617L5.0182 16.0576L4.9901 16.1536L4.9624 16.2496L4.9348 16.3458L4.9076 16.4420L4.8806 16.5383L4.8539 16.6346L4.8275 16.7311L4.8014 16.8276L4.7755 16.9242L4.7499 17.0209L4.7246 17.1176L4.6996 17.2144L4.6748 17.3113L4.6503 17.4083L4.6261 17.5053L4.6022 17.6024L4.5785 17.6996L4.5551 17.7968L4.5320 17.8941L4.5092 17.9914L4.4867 18.0889L4.4644 18.1864L4.4424 18.2839L4.4207 18.3815L4.3993 18.4792L4.3782 18.5769L4.3573 18.6747L4.3367 18.7726L4.3164 18.8705L4.2964 18.9685L4.2766 19.0665L4.2572 19.1646L4.2380 19.2627L4.2191 19.3609L4.2004 19.4592L4.1821 19.5575L4.1640 19.6558L4.1462 19.7543L4.1287 19.8527L4.1115 19.9512L4.0946 20.0498L4.0779 20.1484L4.0615 20.2470L4.0455 20.3457L4.0296 20.4445L4.0141 20.5432L3.9989 20.6421L3.9839 20.7409L3.9692 20.8399L3.9548 20.9388L3.9407 21.0378L3.9269 21.1369L3.9133 21.2359L3.9001 21.3351L3.8871 21.4342L3.8744 21.5334L3.8619 21.6326L3.8498 21.7319L3.8380 21.8312L3.8264 21.9305L3.8151 22.0299L3.8041 22.1293L3.7934 22.2287L3.7830 22.3281L3.7728 22.4276L3.7630 22.5271L3.7534 22.6267L3.7441 22.7262L3.7351 22.8258L3.7264 22.9255L3.7179 23.0251L3.7098 23.1248L3.7019 23.2245L3.6943 23.3242L3.6870 23.4239L3.6800 23.5237L3.6733 23.6234L3.6668 23.7232L3.6607 23.8230L3.6548 23.9229L3.6492 24.0227L3.6439 24.1226L3.6389 24.2224L3.6342 24.3223L3.6297 24.4222L3.6256 24.5221L3.6217 24.6221L3.6181 24.7220L3.6148 24.8219L3.6118 24.9219L3.6090 25.0219L3.6066 25.1218L3.6044 25.2218L3.6025 25.3218L3.6009 25.4218L3.600001096725464 25.48999786376953L 3.6 27L 10 27L10.0998 27.0049L10.1987 27.0197L10.2956 27.0444L10.3895 27.0787L10.4794 27.1222L10.5646 27.1745L10.6441 27.2351L10.7173 27.3032L10.7833 27.3783L10.8415 27.4595L10.8913 27.5462L10.9322 27.6374L10.9638 27.7322L10.9856 27.8298L10.9975 27.9290L11 28L 11 29.1L10.9799 29.1980L10.9608 29.2961L10.9428 29.3945L10.9259 29.4931L10.9101 29.5918L10.8953 29.6907L10.8816 29.7897L10.8690 29.8889L10.8575 29.9883L10.8470 30.0877L10.8376 30.1873L10.8293 30.2869L10.8221 30.3867L10.8160 30.4865L10.8110 30.5864L10.8070 30.6863L10.8042 30.7862L10.8024 30.8862L10.8017 30.9862L10.8021 31.0862L10.8036 31.1862L10.8061 31.2862L10.8098 31.3861L10.8145 31.4860L10.8203 31.5858L10.8272 31.6856L10.8353 31.7853L10.8443 31.8849L10.8545 31.9843L10.8657 32.0837L10.8780 32.1829L10.8914 32.2820L10.9059 32.3810L10.9215 32.4798L10.9381 32.5784L10.9558 32.6768L10.9745 32.7750L10.9944 32.8730L11 32.90000534057617L 11 34L10.9951 34.0998L10.9802 34.1987L10.9556 34.2956L10.9213 34.3895L10.8778 34.4794L10.8255 34.5646L10.7649 34.6441L10.6968 34.7173L10.6217 34.7833L10.5405 34.8415L10.4538 34.8913L10.3626 34.9322L10.2677 34.9637L10.1702 34.9856L10.0710 34.9975L10 35L 4.6 35L 4.6 36.51L4.6006 36.6100L4.6032 36.7100L4.6078 36.8099L4.6144 36.9096L4.6230 37.0093L4.6336 37.1087L4.6461 37.2079L4.6607 37.3068L4.6772 37.4055L4.6957 37.5037L4.7161 37.6016L4.7385 37.6991L4.7629 37.7961L4.7892 37.8925L4.8174 37.9885L4.8475 38.0838L4.8795 38.1786L4.9134 38.2726L4.9492 38.3660L4.9869 38.4586L5.0264 38.5505L5.0677 38.6416L5.1108 38.7318L5.1557 38.8211L5.2024 38.9096L5.2509 38.9970L5.3011 39.0835L5.3530 39.1690L5.4067 39.2534L5.4620 39.3367L5.5189 39.4189L5.5775 39.4999L5.6377 39.5798L5.6995 39.6584L5.7628 39.7358L5.8277 39.8119L5.8941 39.8867L5.9620 39.9601L6 40L6.0783 40.0620L6.1453 40.1360L6.1991 40.2202L6.2382 40.3121L6.2614 40.4093L6.2683 40.5089L6.2585 40.6083L6.2323 40.7047L6.1905 40.7954L6.1343 40.8780L6.0651 40.9501L6.000001430511475 41L 2 41L 2 42.6L2.0592 42.6806L2.1152 42.7634L2.1680 42.8484L2.2173 42.9353L2.2632 43.0241L2.3057 43.1147L2.3444 43.2069L2.3796 43.3005L2.4110 43.3954L2.4387 43.4915L2.4627 43.5886L2.4827 43.6865L2.4990 43.7852L2.5113 43.8844L2.5198 43.9840L2.5244 44.0839L2.5250 44.1839L2.5218 44.2839L2.5146 44.3836L2.5035 44.4830L2.4885 44.5818L2.4697 44.6800L2.4470 44.7774L2.4205 44.8738L2.3902 44.9691L2.3562 45.0632L2.3185 45.1558L2.2773 45.2469L2.2325 45.3363L2.1843 45.4239L2.1327 45.5095L2.0778 45.5931L2.0196 45.6744L1.9583 45.7534L1.8939 45.8299L1.8266 45.9038L1.7564 45.9750L1.6834 46.0435L1.6079 46.1090L1.5298 46.1715L1.4494 46.2308L1.3667 46.2870L1.2818 46.3399L1.1950 46.3895L1.1062 46.4356L1.0158 46.4782L0.9237 46.5172L0.8302 46.5526L0.7353 46.5843L0.6393 46.6122L0.5423 46.6363L0.4444 46.6567L0.3458 46.6731L0.2466 46.6857L0.1469 46.6943L0.0471 46.6991L1.0686926543712616e-7 46.70000076293945Z";
            $part['part_name'] = "gear queen";
            $part['PB_gearDetails'] = "gearType=Helical Gear,unitSystem=mm,module=1,numTeeth=20,helixAngle=2.8624,helixDirection=LH,startPos=31.05,endPos=30.95,profileShift=-0.0125,pressureAngle=20;";
            break;
        case "gearBishop":
            $SVGstring = "M 0 0L 10 0L 10 1.15L9.9113 1.1962L9.8252 1.2470L9.7418 1.3022L9.6614 1.3616L9.5842 1.4252L9.5105 1.4927L9.4403 1.5639L9.3740 1.6388L9.3116 1.7169L9.2534 1.7982L9.1995 1.8824L9.1501 1.9693L9.1052 2.0587L9.0651 2.1503L9.0297 2.2438L8.9993 2.3391L8.9739 2.4358L8.9536 2.5337L8.9384 2.6325L8.9284 2.7320L8.9236 2.8319L8.9239 2.9319L8.9295 3.0317L8.9402 3.1311L8.9561 3.2298L8.9771 3.3276L9.0032 3.4241L9.0343 3.5191L9.0703 3.6124L9.1111 3.7037L9.1566 3.7927L9.2067 3.8793L9.2612 3.9631L9.3200 4.0440L9.3829 4.1217L9.4497 4.1960L9.5204 4.2668L9.5946 4.3338L9.6723 4.3968L9.7531 4.4557L9.8369 4.5102L9.9234 4.5604L10 4.600000381469727L 10 5.75L9.9424 5.8317L9.8849 5.9136L9.8278 5.9956L9.7708 6.0778L9.7141 6.1602L9.6576 6.2427L9.6014 6.3254L9.5454 6.4082L9.4896 6.4912L9.4341 6.5744L9.3788 6.6577L9.3237 6.7412L9.2689 6.8249L9.2143 6.9086L9.1600 6.9926L9.1059 7.0767L9.0520 7.1610L8.9984 7.2454L8.9450 7.3299L8.8919 7.4146L8.8390 7.4995L8.7864 7.5845L8.7340 7.6697L8.6818 7.7550L8.6299 7.8405L8.5782 7.9261L8.5268 8.0119L8.4756 8.0978L8.4246 8.1838L8.3739 8.2700L8.3235 8.3564L8.2733 8.4428L8.2234 8.5295L8.1737 8.6162L8.1242 8.7032L8.0750 8.7902L8.0260 8.8774L7.9773 8.9648L7.9289 9.0522L7.8807 9.1398L7.8327 9.2276L7.7850 9.3155L7.7376 9.4035L7.6903 9.4917L7.6434 9.5799L7.5967 9.6684L7.5502 9.7569L7.5040 9.8456L7.4581 9.9344L7.4124 10.0234L7.3670 10.1125L7.3218 10.2017L7.2769 10.2910L7.2322 10.3805L7.1878 10.4701L7.1437 10.5598L7.0998 10.6497L7.0561 10.7397L7.0127 10.8298L6.9696 10.9200L6.9268 11.0103L6.8841 11.1008L6.8418 11.1914L6.7997 11.2821L6.7579 11.3729L6.7163 11.4639L6.6750 11.5549L6.6339 11.6461L6.5931 11.7374L6.5526 11.8288L6.5124 11.9204L6.4723 12.0120L6.4326 12.1038L6.3931 12.1957L6.3539 12.2877L6.3149 12.3798L6.2762 12.4720L6.2378 12.5643L6.1997 12.6567L6.1617 12.7493L6.1241 12.8419L6.0867 12.9347L6.0496 13.0275L6.0128 13.1205L5.9762 13.2136L5.9399 13.3067L5.9039 13.4000L5.8681 13.4934L5.8326 13.5869L5.7973 13.6805L5.7623 13.7741L5.7276 13.8679L5.6932 13.9618L5.6590 14.0558L5.6251 14.1499L5.5915 14.2440L5.5581 14.3383L5.5250 14.4327L5.4922 14.5271L5.4597 14.6217L5.4274 14.7163L5.3953 14.8111L5.3636 14.9059L5.3321 15.0008L5.3009 15.0958L5.2700 15.1909L5.2393 15.2861L5.2090 15.3814L5.1788 15.4767L5.1490 15.5722L5.1194 15.6677L5.0901 15.7633L5.0611 15.8590L5.0324 15.9548L5.0039 16.0506L4.9757 16.1466L4.9478 16.2426L4.9201 16.3387L4.8927 16.4349L4.8656 16.5311L4.8388 16.6275L4.8123 16.7239L4.7860 16.8204L4.7600 16.9169L4.7342 17.0136L4.7088 17.1103L4.6836 17.2070L4.6587 17.3039L4.6341 17.4008L4.6098 17.4978L4.5857 17.5949L4.5619 17.6920L4.5384 17.7892L4.5152 17.8865L4.4922 17.9838L4.4695 18.0812L4.4471 18.1787L4.4250 18.2762L4.4032 18.3738L4.3816 18.4714L4.3603 18.5691L4.3393 18.6669L4.3186 18.7647L4.2982 18.8626L4.2780 18.9605L4.2581 19.0586L4.2385 19.1566L4.2192 19.2547L4.2001 19.3529L4.1814 19.4511L4.1629 19.5494L4.1447 19.6477L4.1268 19.7461L4.1092 19.8445L4.0918 19.9430L4.0747 20.0416L4.0579 20.1401L4.0414 20.2388L4.0252 20.3374L4.0092 20.4362L3.9936 20.5349L3.9782 20.6337L3.9631 20.7326L3.9483 20.8315L3.9337 20.9304L3.9195 21.0294L3.9055 21.1284L3.8918 21.2275L3.8784 21.3266L3.8653 21.4257L3.8524 21.5249L3.8399 21.6241L3.8276 21.7233L3.8156 21.8226L3.8039 21.9219L3.7925 22.0213L3.7814 22.1206L3.7705 22.2201L3.7599 22.3195L3.7497 22.4190L3.7397 22.5185L3.7299 22.6180L3.7205 22.7175L3.7114 22.8171L3.7025 22.9167L3.6939 23.0164L3.6856 23.1160L3.6776 23.2157L3.6699 23.3154L3.6625 23.4151L3.6553 23.5149L3.6484 23.6146L3.6418 23.7144L3.6356 23.8142L3.6296 23.9140L3.6238 24.0139L3.6184 24.1137L3.6132 24.2136L3.6084 24.3135L3.6038 24.4134L3.600001096725464 24.500001907348633L 3.6 26.13L 9.931 29.082L10.0193 29.1288L10.1026 29.1841L10.1799 29.2475L10.2505 29.3183L10.3136 29.3957L10.3688 29.4791L10.4153 29.5676L10.4527 29.6603L10.4807 29.7562L10.4990 29.8545L10.5074 29.9541L10.5058 30.0540L10.4943 30.1533L10.4729 30.2509L10.4418 30.3460L10.4014 30.4374L10.395999908447266 30.447999954223633L 5.865 39.2L 2 39.2L 2 40.768L2.0605 40.8476L2.1178 40.9296L2.1719 41.0137L2.2226 41.0998L2.2700 41.1879L2.3138 41.2778L2.3540 41.3693L2.3906 41.4624L2.4236 41.5568L2.4528 41.6524L2.4783 41.7491L2.4999 41.8467L2.5177 41.9451L2.5316 42.0441L2.5417 42.1436L2.5478 42.2434L2.5500 42.3434L2.5484 42.4434L2.5428 42.5432L2.5333 42.6428L2.5198 42.7418L2.5026 42.8403L2.4814 42.9381L2.4564 43.0349L2.4277 43.1306L2.3952 43.2252L2.3590 43.3184L2.3192 43.4102L2.2759 43.5003L2.2290 43.5886L2.1788 43.6751L2.1252 43.7595L2.0683 43.8417L2.0082 43.9217L1.9451 43.9992L1.8789 44.0742L1.8099 44.1465L1.7380 44.2161L1.6635 44.2827L1.5865 44.3465L1.5070 44.4071L1.4252 44.4646L1.3411 44.5188L1.2551 44.5698L1.1671 44.6173L1.0773 44.6613L0.9859 44.7018L0.8929 44.7386L0.7986 44.7718L0.7031 44.8012L0.6064 44.8269L0.5088 44.8488L0.4105 44.8668L0.3115 44.8809L0.2120 44.8912L0.1122 44.8975L0.0123 44.8999L-3.5470019810190934e-8 44.900001525878906Z";
            $part['part_name'] = "gear bishop";
            break;
        case "gearKnight":
            $SVGstring = "M 0 0L 10 0L 10 1.15L9.9113 1.1962L9.8252 1.2470L9.7418 1.3022L9.6614 1.3616L9.5842 1.4252L9.5105 1.4927L9.4403 1.5639L9.3740 1.6388L9.3116 1.7169L9.2534 1.7982L9.1995 1.8824L9.1501 1.9693L9.1052 2.0587L9.0651 2.1503L9.0297 2.2438L8.9993 2.3391L8.9739 2.4358L8.9536 2.5337L8.9384 2.6325L8.9284 2.7320L8.9236 2.8319L8.9239 2.9319L8.9295 3.0317L8.9402 3.1311L8.9561 3.2298L8.9771 3.3276L9.0032 3.4241L9.0343 3.5191L9.0703 3.6124L9.1111 3.7037L9.1566 3.7927L9.2067 3.8793L9.2612 3.9631L9.3200 4.0440L9.3829 4.1217L9.4497 4.1960L9.5204 4.2668L9.5946 4.3338L9.6723 4.3968L9.7531 4.4557L9.8369 4.5102L9.9234 4.5604L10 4.600000381469727L 10 5.75L9.9325 5.8238L9.8652 5.8978L9.7983 5.9721L9.7317 6.0467L9.6654 6.1215L9.5994 6.1966L9.5337 6.2720L9.4683 6.3477L9.4032 6.4236L9.3385 6.4998L9.2740 6.5763L9.2099 6.6530L9.1461 6.7300L9.0826 6.8073L9.0194 6.8848L8.9566 6.9626L8.8940 7.0406L8.8319 7.1189L8.7700 7.1975L8.7084 7.2763L8.6472 7.3553L8.5862 7.4346L8.5257 7.5142L8.4654 7.5940L8.4055 7.6741L8.3459 7.7544L8.2866 7.8349L8.2277 7.9157L8.1691 7.9968L8.1109 8.0780L8.0530 8.1596L7.9954 8.2413L7.9381 8.3233L7.8812 8.4055L7.8247 8.4880L7.7684 8.5707L7.7125 8.6536L7.6570 8.7368L7.6018 8.8201L7.5469 8.9038L7.4924 8.9876L7.4383 9.0717L7.3844 9.1559L7.3310 9.2404L7.2779 9.3252L7.2251 9.4101L7.1727 9.4953L7.1206 9.5806L7.0689 9.6662L7.0175 9.7520L6.9665 9.8380L6.9159 9.9243L6.8655 10.0107L6.8156 10.0973L6.7660 10.1842L6.7168 10.2712L6.6680 10.3585L6.6194 10.4459L6.5713 10.5336L6.5235 10.6214L6.4761 10.7095L6.4291 10.7977L6.3824 10.8861L6.3361 10.9748L6.2901 11.0636L6.2445 11.1526L6.1993 11.2418L6.1544 11.3311L6.1099 11.4207L6.0658 11.5104L6.0221 11.6004L5.9787 11.6905L5.9357 11.7807L5.8930 11.8712L5.8508 11.9618L5.8089 12.0526L5.7674 12.1436L5.7263 12.2348L5.6855 12.3261L5.6451 12.4176L5.6051 12.5092L5.5655 12.6010L5.5262 12.6930L5.4874 12.7851L5.4489 12.8774L5.4108 12.9699L5.3731 13.0625L5.3357 13.1553L5.2988 13.2482L5.2622 13.3413L5.2260 13.4345L5.1902 13.5278L5.1547 13.6214L5.1197 13.7150L5.0851 13.8088L5.0508 13.9028L5.0169 13.9969L4.9834 14.0911L4.9503 14.1855L4.9176 14.2799L4.8853 14.3746L4.8534 14.4693L4.8218 14.5642L4.7907 14.6593L4.7599 14.7544L4.7296 14.8497L4.6996 14.9451L4.6700 15.0406L4.6408 15.1363L4.6121 15.2320L4.5837 15.3279L4.5557 15.4239L4.5281 15.5200L4.5008 15.6163L4.4741 15.7126L4.4476 15.8091L4.4216 15.9056L4.3960 16.0023L4.3708 16.0990L4.3460 16.1959L4.3216 16.2929L4.2976 16.3900L4.2739 16.4871L4.2507 16.5844L4.2279 16.6818L4.2055 16.7792L4.1835 16.8768L4.1619 16.9744L4.1407 17.0721L4.1199 17.1700L4.0995 17.2679L4.0795 17.3658L4.0599 17.4639L4.0407 17.5620L4.0219 17.6603L4.0036 17.7586L3.9856 17.8569L3.9680 17.9554L3.9509 18.0539L3.9341 18.1525L3.9178 18.2511L3.9019 18.3499L3.8863 18.4486L3.8712 18.5475L3.8565 18.6464L3.8422 18.7454L3.8283 18.8444L3.8148 18.9435L3.8018 19.0426L3.7891 19.1418L3.7768 19.2411L3.7650 19.3404L3.7535 19.4397L3.7425 19.5391L3.7319 19.6385L3.7217 19.7380L3.7119 19.8375L3.7025 19.9371L3.6935 20.0367L3.6849 20.1363L3.6768 20.2360L3.6690 20.3357L3.6617 20.4354L3.6548 20.5352L3.6483 20.6350L3.6422 20.7348L3.6365 20.8346L3.6312 20.9345L3.6263 21.0344L3.6219 21.1343L3.6179 21.2342L3.6142 21.3341L3.6110 21.4341L3.6082 21.5340L3.6058 21.6340L3.6038 21.7340L3.6023 21.8340L3.6011 21.9340L3.6004 22.0339L3.6000 22.1339L3.5999996662139893 22.170000076293945L 3.6 23.77L 4.011 23.94L 10 23.94L10.1000 23.9425L10.1997 23.9500L10.2989 23.9625L10.3973 23.9799L10.4948 24.0023L10.5910 24.0295L10.6858 24.0614L10.7788 24.0981L10.8699 24.1394L10.9588 24.1851L11.0453 24.2353L11.1292 24.2896L11.2103 24.3482L11.2883 24.4107L11.3631 24.4770L11.4346 24.5470L11.5024 24.6204L11.5664 24.6972L11.6266 24.7771L11.6827 24.8599L11.7345 24.9453L11.7821 25.0333L11.8252 25.1235L11.8637 25.2158L11.8976 25.3099L11.9267 25.4055L11.9510 25.5025L11.9704 25.6006L11.9849 25.6995L11.9944 25.7991L11.9990 25.8989L11.9986 25.9989L11.9931 26.0988L11.9827 26.1982L11.9673 26.2970L11.9470 26.3949L11.9219 26.4917L11.8919 26.5871L11.8572 26.6808L11.8178 26.7728L11.788000106811523 26.834999084472656L 9.754 30.895L9.7756 30.9926L9.7961 31.0905L9.8157 31.1886L9.8344 31.2868L9.8520 31.3852L9.8687 31.4838L9.8844 31.5826L9.8990 31.6815L9.9127 31.7806L9.9255 31.8798L9.9372 31.9791L9.9479 32.0785L9.9576 32.1780L9.9663 32.2776L9.9741 32.3773L9.9808 32.4771L9.9865 32.5770L9.9913 32.6768L9.9950 32.7768L9.9977 32.8767L9.9994 32.9767L10.0002 33.0767L9.9999 33.1767L9.9986 33.2767L9.9964 33.3767L9.9931 33.4766L9.9888 33.5765L9.9836 33.6764L9.9773 33.7762L9.9700 33.8759L9.9618 33.9756L9.9525 34.0752L9.9423 34.1746L9.9310 34.2740L9.9188 34.3732L9.9055 34.4724L9.8913 34.5713L9.8761 34.6702L9.8599 34.7689L9.8427 34.8674L9.8245 34.9657L9.8054 35.0639L9.7853 35.1618L9.7641 35.2596L9.7421 35.3571L9.7190 35.4544L9.6950 35.5515L9.6700 35.6483L9.6440 35.7449L9.6171 35.8412L9.5892 35.9372L9.5604 36.0329L9.5305 36.1284L9.4998 36.2235L9.4681 36.3184L9.4354 36.4129L9.4019 36.5071L9.3673 36.6009L9.3318 36.6944L9.2954 36.7876L9.2581 36.8803L9.2198 36.9727L9.1807 37.0647L9.1406 37.1563L9.0995 37.2476L9.0576 37.3383L9.0148 37.4287L8.9710 37.5186L8.9264 37.6081L8.8809 37.6971L8.8345 37.7857L8.7872 37.8738L8.7390 37.9615L8.6899 38.0486L8.6400 38.1352L8.5892 38.2214L8.5376 38.3070L8.4851 38.3921L8.4317 38.4767L8.3775 38.5607L8.3225 38.6442L8.2666 38.7272L8.2100 38.8096L8.1525 38.8914L8.0941 38.9726L8.0350 39.0532L7.9750 39.1333L7.9143 39.2127L7.8528 39.2916L7.7905 39.3698L7.7274 39.4474L7.6635 39.5243L7.5989 39.6006L7.5335 39.6763L7.4674 39.7513L7.4005 39.8257L7.3329 39.8993L7.2646 39.9723L7.1955 40.0446L7.1257 40.1162L7.0552 40.1871L6.9840 40.2573L6.9120 40.3268L6.8394 40.3956L6.7661 40.4636L6.6922 40.5309L6.6175 40.5975L6.5422 40.6633L6.4663 40.7283L6.3897 40.7926L6.3124 40.8561L6.2345 40.9188L6.1560 40.9808L6.0769 41.0419L5.9972 41.1023L5.9169 41.1619L5.8360 41.2206L5.7545 41.2786L5.6724 41.3357L5.5897 41.3920L5.5065 41.4475L5.4228 41.5021L5.3385 41.5559L5.2537 41.6089L5.1683 41.6610L5.0824 41.7122L4.9961 41.7626L4.9092 41.8121L4.8218 41.8608L4.7340 41.9086L4.6457 41.9555L4.5569 42.0015L4.4676 42.0466L4.3779 42.0908L4.2878 42.1341L4.1973 42.1766L4.1063 42.2181L4.0149 42.2587L3.9231 42.2984L3.8309 42.3371L3.7384 42.3750L3.6454 42.4119L3.5522 42.4479L3.4585 42.4830L3.3645 42.5171L3.2702 42.5503L3.1755 42.5825L3.0805 42.6138L2.9852 42.6441L2.8896 42.6735L2.7938 42.7019L2.6976 42.7294L2.6012 42.7559L2.5045 42.7814L2.4076 42.8060L2.3104 42.8296L2.2130 42.8522L2.1154 42.8738L2.0175 42.8945L1.9195 42.9142L1.8212 42.9329L1.7228 42.9506L1.6242 42.9673L1.5255 42.9831L1.4266 42.9978L1.3275 43.0116L1.2284 43.0244L1.1290 43.0361L1.0296 43.0469L0.9301 43.0567L0.8305 43.0655L0.7308 43.0733L0.6310 43.0801L0.5312 43.0859L0.4313 43.0907L0.3314 43.0945L0.2314 43.0973L0.1315 43.0991L0.0315 43.0999L1.589341991348192e-7 43.099998474121094Z";
            $part['part_name'] = "gear knight";
            $part['PB_gearDetails'] = "gearType=Spur Gear,unitSystem=mm,module=1,numTeeth=18,startPos=-0.5,endPos=0.5,profileShift=0,pressureAngle=20;";
            break;
        case "gearRook":
            $SVGstring = "M 0 0L 10 0L 10 1.15L9.9113 1.1962L9.8252 1.2470L9.7418 1.3022L9.6614 1.3616L9.5842 1.4252L9.5105 1.4927L9.4403 1.5639L9.3740 1.6388L9.3116 1.7169L9.2534 1.7982L9.1995 1.8824L9.1501 1.9693L9.1052 2.0587L9.0651 2.1503L9.0297 2.2438L8.9993 2.3391L8.9739 2.4358L8.9536 2.5337L8.9384 2.6325L8.9284 2.7320L8.9236 2.8319L8.9239 2.9319L8.9295 3.0317L8.9402 3.1311L8.9561 3.2298L8.9771 3.3276L9.0032 3.4241L9.0343 3.5191L9.0703 3.6124L9.1111 3.7037L9.1566 3.7927L9.2067 3.8793L9.2612 3.9631L9.3200 4.0440L9.3829 4.1217L9.4497 4.1960L9.5204 4.2668L9.5946 4.3338L9.6723 4.3968L9.7531 4.4557L9.8369 4.5102L9.9234 4.5604L10 4.600000381469727L 10 5.75L9.9385 5.8289L9.8773 5.9080L9.8165 5.9873L9.7559 6.0669L9.6957 6.1467L9.6358 6.2268L9.5761 6.3071L9.5168 6.3876L9.4579 6.4683L9.3992 6.5493L9.3409 6.6305L9.2828 6.7120L9.2251 6.7936L9.1677 6.8755L9.1107 6.9576L9.0539 7.0400L8.9975 7.1225L8.9414 7.2053L8.8856 7.2883L8.8302 7.3716L8.7751 7.4550L8.7203 7.5386L8.6658 7.6225L8.6117 7.7066L8.5579 7.7909L8.5044 7.8754L8.4513 7.9601L8.3984 8.0450L8.3460 8.1301L8.2938 8.2155L8.2420 8.3010L8.1906 8.3868L8.1394 8.4727L8.0886 8.5588L8.0382 8.6452L7.9880 8.7317L7.9383 8.8184L7.8888 8.9054L7.8398 8.9925L7.7910 9.0798L7.7426 9.1673L7.6945 9.2550L7.6468 9.3428L7.5994 9.4309L7.5524 9.5192L7.5057 9.6076L7.4594 9.6962L7.4134 9.7850L7.3677 9.8740L7.3224 9.9631L7.2775 10.0525L7.2329 10.1420L7.1887 10.2317L7.1448 10.3215L7.1012 10.4115L7.0581 10.5017L7.0152 10.5921L6.9728 10.6826L6.9306 10.7733L6.8889 10.8642L6.8475 10.9552L6.8064 11.0464L6.7658 11.1378L6.7254 11.2293L6.6855 11.3209L6.6458 11.4128L6.6066 11.5047L6.5677 11.5969L6.5292 11.6891L6.4910 11.7816L6.4532 11.8741L6.4158 11.9669L6.3787 12.0597L6.3420 12.1528L6.3056 12.2459L6.2696 12.3392L6.2340 12.4327L6.1988 12.5262L6.1639 12.6200L6.1294 12.7138L6.0952 12.8078L6.0614 12.9019L6.0280 12.9962L5.9950 13.0906L5.9623 13.1851L5.9300 13.2797L5.8981 13.3745L5.8666 13.4694L5.8354 13.5644L5.8046 13.6595L5.7741 13.7548L5.7441 13.8502L5.7144 13.9457L5.6851 14.0413L5.6561 14.1370L5.6276 14.2328L5.5994 14.3288L5.5716 14.4248L5.5441 14.5210L5.5171 14.6173L5.4904 14.7136L5.4641 14.8101L5.4382 14.9067L5.4126 15.0034L5.3875 15.1002L5.3627 15.1970L5.3383 15.2940L5.3143 15.3911L5.2906 15.4882L5.2673 15.5855L5.2445 15.6829L5.2220 15.7803L5.1999 15.8778L5.1781 15.9754L5.1568 16.0731L5.1358 16.1709L5.1152 16.2687L5.0950 16.3667L5.0752 16.4647L5.0558 16.5628L5.0367 16.6610L5.0181 16.7592L4.9998 16.8575L4.9819 16.9559L4.9644 17.0544L4.9473 17.1529L4.9306 17.2515L4.9142 17.3501L4.8982 17.4489L4.8827 17.5476L4.8675 17.6465L4.8527 17.7454L4.8383 17.8443L4.8243 17.9433L4.8107 18.0424L4.7974 18.1415L4.7846 18.2407L4.7721 18.3399L4.7600 18.4392L4.7483 18.5385L4.7370 18.6379L4.7261 18.7373L4.7156 18.8367L4.7055 18.9362L4.6958 19.0357L4.6864 19.1353L4.6775 19.2349L4.6689 19.3345L4.6607 19.4342L4.6529 19.5339L4.6456 19.6336L4.6386 19.7334L4.6320 19.8331L4.6258 19.9329L4.6199 20.0328L4.6145 20.1326L4.6094 20.2325L4.6048 20.3324L4.6005 20.4323L4.5967 20.5322L4.5932 20.6322L4.5901 20.7321L4.5875 20.8321L4.5851 20.9321L4.5833 21.0320L4.5817 21.1320L4.5806 21.2320L4.5799 21.3320L4.5795 21.4320L4.5796 21.5320L4.5800 21.6320L4.5809 21.7320L4.5821 21.8320L4.5837 21.9320L4.5858 22.0320L4.5882 22.1319L4.5910 22.2319L4.5942 22.3319L4.5977 22.4318L4.599999904632568 22.4899959564209L 4.6 24L 10 24L10.0998 24.0049L10.1987 24.0197L10.2956 24.0444L10.3895 24.0787L10.4794 24.1222L10.5646 24.1745L10.6441 24.2351L10.7173 24.3032L10.7833 24.3783L10.8415 24.4595L10.8913 24.5462L10.9322 24.6374L10.9638 24.7323L10.9856 24.8298L10.9975 24.9290L11 25L 11 37L10.9951 37.0998L10.9802 37.1987L10.9556 37.2956L10.9213 37.3895L10.8778 37.4794L10.8255 37.5646L10.7649 37.6441L10.6968 37.7173L10.6217 37.7833L10.5405 37.8415L10.4538 37.8913L10.3626 37.9322L10.2677 37.9637L10.1702 37.9856L10.0710 37.9975L10 38L 8.5 38L 8.5 41.3L 3.5 41.3L 3.5 38L 0 38Z";
            $part['part_name'] = "gear rook";
            break;
            
    }
    
    $gCode = "(".$part['part_name'].")\n";
    //normal profile generation
    $profile = createProfile($SVGstring, $SVGstring, "M0 0 L0 1 Z", "mm");
    $faceStrategy = strategizeFace($pdo, $stock, $machine);
    $IDstrategy = strategizeID($pdo, $profile, $machine);
    $LCDstrategy = strategizeLiveCenter($pdo, $part, $profile, $machine);
    $ODstrategy = strategizeOD($pdo, $profile, $machine);
    $strategy = $faceStrategy . $IDstrategy . $LCDstrategy . $ODstrategy/* . $gearStrategy*/;
    $settings  = array('includeCleanup'=>false, 'includePostamble'=>false);
    $gCode .= parseStrategy($pdo, $strategy, $part, $profile, $machine, $stock, $settings);


    switch ($type) {
        case "gearKing":
            //add gear
            $gearStrategy = strategizeGearCut($pdo, $part, $machine);
            $settings  = array('includeCleanup'=>false, 'includePostamble'=>false, 'includeWorkStop'=>false, 'includePreamble'=>false);
            $gCode .= parseStrategy($pdo, $gearStrategy, $part, $profile, $machine, $stock, $settings);

            //add flats
            $tool = get_largest_tool($pdo, 'endmill', 0.135, $machine['id']);
            $gCode .= CAL_em_flats($tool, $machine, $stock, 2, 0.157, 0, -0.2953);
            break;

        case "gearQueen":
            //add gear
            //$tool = get_toolByNum($pdo, 24, $machine['id'], true);
            //$gCode .= gear_wormwheel_cut_hob(0, $part, $profile, $tool, $machine, $stock);
            $gearStrategy = strategizeGearCut($pdo, $part, $machine);
            $settings  = array('includeCleanup'=>false, 'includePostamble'=>false, 'includeWorkStop'=>false, 'includePreamble'=>false);
            $gCode .= parseStrategy($pdo, $gearStrategy, $part, $profile, $machine, $stock, $settings);
            break;

        case "gearBishop":
            //add gear
            $tool = get_toolByNum($pdo, 51, $machine['id'], true);
            $gCode .= gear_bevel_cut_stc(0, $part, $profile, $tool, $machine, $stock);
            break;

        case "gearKnight":
            //add flats
            $tool = get_largest_tool($pdo, 'endmill', 0.26, $machine['id']);
            $gCode .= CAL_em_flats($tool, $machine, $stock, 2, 0.283, 0, -0.7543);

            //add contouring for knight
            $tool = get_largest_tool($pdo, 'endmill', 0.135, $machine['id']);
            $contour = "G00 Z0.5
G00 X-0.9606 Y0.3022
G01 Z-0.15 F6.0
G03 X-0.7610 Y0.2042 I0.1996 J0.1545
G03 X-0.7467 Y0.2282 I0 J.0162
G01 X-0.7999 Y0.3266
G02 X-0.6123 Y0.5200 I0.1243 J0.0671
G01 X-0.2954 Y0.3612
G03 X-0.2793 Y0.3620 I0.0073 J0.0145
G01 X-0.2003 Y0.4132
G02 X-0.7946 Y-0.2176 I-0.1934 J-0.4132
G03 X-0.8122 Y-0.2095 I-0.0143 J-0.0077
G03 X-0.9606 Y-0.3022 I0.0512 J-0.2472
G00 Z0.5\n";
            $gCode .= radialContour($tool, $machine, $stock, $contour);

            //add gear
            $tool = get_toolByNum($pdo, 51, $machine['id'], true);
            $gCode .= gear_spur_cut_stc_Baxis(0, $part, $profile, $tool, $machine, $stock);
            break;

        case "gearRook":
            //add slots
            $tool = get_largest_tool($pdo, 'endmill', 0.135, $machine['id']);
            $contour = "G00 Z0.6 A0.0
G01 X-0.125 F6.0
G01 Z0.0
G00 A60.0
G01 Z0.6
G00 A120.0
G01 Z0.0
G00 A180.0
G01 Z0.6
G00 A240.0
G01 Z0.0
G00 A300.0
G01 Z0.6
G00 X0.05\n";
            $gCode .= axialContour($tool, $machine, $stock, $contour);

            //add worm gear
            $tool = get_toolByNum($pdo, 51, $machine['id'], true);
            $gCode .= gear_worm_cut_stc_ZK(0, $part, $profile, $tool, $machine, $stock);
            break;

    }
    
    //add partoff
    $POstrategy = strategizePartOff($pdo, $profile, $machine);
    $settings  = array('includeWorkStop'=>false, 'includePreamble'=>false);
    $gCode .= parseStrategy($pdo, $POstrategy, $part, $profile, $machine, $stock, $settings);


    return $gCode;
}

function dynamicPointerGcode($pdo, $settings) {

    $gCode = gCodePreamble();
    $machine = get_machineByID($pdo, 1);
    $tool = get_toolByNum($pdo, $settings['toolNum'], $machine['id'], true);

    $toolOffset = array('A'=>$tool["offsetA"], 'B'=>$tool["offsetB"], 'C'=>$tool["offsetC"], 
                        'X'=>$tool["offsetX"], 'Y'=>$tool["offsetY"], 'Z'=>$tool["offsetZ"]);
    $adjustedToolOffset = BaxisOffsets(0.0, $toolOffset, $machine);

    $startSettings = ['comment'=>"\n(Dynamic Pointer Test T" . $tool['toolNum'] . " " . $tool['toolName'] . ")\n",
			'toolNum'=>$tool['toolNum'],
            'lockC'=>true,
            'rapids'=>['B'=>$adjustedToolOffset['B'],
                        'C'=>$adjustedToolOffset['C'],
                        'X'=>$adjustedToolOffset['X'],
                        'Y_'=>$adjustedToolOffset['Y'],
                        'Z'=>$adjustedToolOffset['Z']]];
    $gCode .= sectionStart($startSettings);

    for($i=0; $i<=90; $i++) {
        $adjustedToolOffset = BaxisOffsets(floatval($i), $toolOffset, $machine);
        $gCode .= "G01 B" . dec4($adjustedToolOffset['B']) . " X" . dec4($adjustedToolOffset['X']) . " Z" . dec4($adjustedToolOffset['Z']) . " F200\n";
    }

    $gCode .= "M01\n"; //option stop at B90

    for($i=89; $i>=0; $i--) {
        $adjustedToolOffset = BaxisOffsets(floatval($i), $toolOffset, $machine);
        $gCode .= "G01 B" . dec4($adjustedToolOffset['B']) . " X" . dec4($adjustedToolOffset['X']) . " Z" . dec4($adjustedToolOffset['Z']) . " F200\n";
    }

    return $gCode . gCodePostamble();
}


function adjustGcode(string $gCode, array $toolOffsets) {
    // Ensure offsets exist and are numeric
    $offsets = [
        'X' => isset($toolOffsets['X']) ? (float)$toolOffsets['X'] : 0.0,
        'Y' => isset($toolOffsets['Y']) ? (float)$toolOffsets['Y'] : 0.0,
        'Z' => isset($toolOffsets['Z']) ? (float)$toolOffsets['Z'] : 0.0,
    ];

    // Regex:
    //  - Capture axis letter X/Y/Z (case-insensitive)
    //  - Capture signed float (supports -.5, .5, -1.23, 2, etc.)
    $pattern = '/\b([XYZ])\s*([-+]?(?:\d+(?:\.\d*)?|\.\d+))/i';

    $adjusted = preg_replace_callback(
        $pattern,
        function ($matches) use ($offsets) {
            $axis  = strtoupper($matches[1]);
            $value = (float)$matches[2];

            $newValue = $value + $offsets[$axis];

            // Format with minimal trailing zeros, same style as G-code
            $formatted = rtrim(rtrim(sprintf('%.6f', $newValue), '0'), '.');

            return $axis . $formatted;
        },
        $gCode
    );

    return $adjusted;
}

function radialContour(array $tool, array $machine, array $stock, string $unOffsetgCode) {
    
    $toolOffset = array('A'=>$tool["offsetA"], 'B'=>$tool["offsetB"], 'C'=>$tool["offsetC"], 
                        'X'=>$tool["offsetX"], 'Y'=>$tool["offsetY"], 'Z'=>$tool["offsetZ"]);
    //modify tool offset for B axis angle
    $toolOffset = BaxisOffsets(0.0, $toolOffset, $machine);


    $startSettings = ['comment'=>"\n(Endmill Radial Contouring T" . $tool['toolNum'] . " " . $tool['toolName'] . ")\n",
        'toolNum'=>$tool['toolNum'],
        'millLathe'=>"mill",
        'RPM'=>4800,
        'lockA'=>true,
        'coolant'=>$stock['coolant'],
        'rapids'=>['B'=>$toolOffset['B'],
                    'A'=>$toolOffset['A'],
                    'X'=>$toolOffset['X'],
                    'Y_'=>$toolOffset['Y'],
                    'Z'=>$toolOffset['Z'] + 0.5]];
    $gCode = sectionStart($startSettings);
    $gCode .= adjustGcode($unOffsetgCode, $toolOffset);

    return $gCode;
}

//cuts a partial spur gear using a single-tooth cutter rotating around the B-axis (for making chess knights)
//recommended tool: single-tooth gear cutter
//all dimensions are in inches
function gear_spur_cut_stc_Baxis(int $gearNumber, array $part, array $profile, array $tool, array $machine, array $stock) {

    $gear = gearMathInches($gearNumber, $part, $profile);
    if(!$gear) { return ""; }

    //stock properties
    $stockDiameter = $stock["diameter_in"];
    $materialType = $stock["materialType"];
    //material/tool properties
    $toolDiameter = $tool['toolDiameter'];
    $toolRadius = $toolDiameter/2;
    $toolOffset_og = array('A'=>$tool["offsetA"], 'B'=>$tool["offsetB"], 'C'=>$tool["offsetC"], 
                        'X'=>$tool["offsetX"], 'Y'=>$tool["offsetY"], 'Z'=>$tool["offsetZ"]);
    $toolOffset_left = $toolOffset_og; $toolOffset_left['X'] = $tool["offsetX"] - $gear['dedendumRadius'] - $toolRadius;
    $toolOffset_right = $toolOffset_og; $toolOffset_right['X'] = $tool["offsetX"] + $gear['dedendumRadius'] + $toolRadius;
    $toolOffset = BaxisOffsets(0.0, $toolOffset_right, $machine);

    //other settings
    $enteringCutClearance = 0.1; 
    $toothAngles = [60, 40, 20, 0, -20, -40, -60, -80, -100, -120, -140];
    $speedFeed = speedsAndFeeds($toolDiameter, $materialType, $tool, $machine, false);

    $startSettings = ['comment'=>"\n(Spur Gear Single-tooth B-axis Cutting T" . $tool['toolNum'] . " " . $tool['toolName'] . ")\n",
			'toolNum'=>$tool['toolNum'],
            'millLathe'=>"mill",
            'RPM'=>$speedFeed['RPM'],
            'coolant'=>$stock['coolant'],
            'rapids'=>['B'=>$toolOffset['B'],
                        'A'=>$toolOffset['A'],
                        'Y'=>$toolOffset['Y'] + $toolRadius + $stockDiameter/2 + $enteringCutClearance,
                        'Z'=>$toolOffset['Z'],
                        'X'=>$toolOffset['Z']]];
    $gCodeString = sectionStart($startSettings);


    for($i = 0; $i < sizeof($toothAngles); $i++) {

        if(($toothAngles[$i] < 1) && ($toothAngles[$i] > -91)) {
            //machine with head up, cutter to the right
            $toolOffset = BaxisOffsets(-$toothAngles[$i], $toolOffset_right, $machine);
            $gCodeString .= "G00 A" . dec4($toolOffset['A'] + 90.0) . "\n";
            

        } else if (($toothAngles[$i] > 0) && ($toothAngles[$i] < 91)) {
            //machine with head down, cutter to the right
            $toolOffset = BaxisOffsets($toothAngles[$i], $toolOffset_right, $machine);
            $gCodeString .= "G00 A" . dec4($toolOffset['A'] + 270.0) . "\n";

        } else if (($toothAngles[$i] < -90) && ($toothAngles[$i] > -181)) {
            //machine with head down, cutter to the left
            $toolOffset = BaxisOffsets(180.0 + $toothAngles[$i], $toolOffset_left, $machine);
            $gCodeString .= "G00 A" . dec4($toolOffset['A'] + 270.0) . "\n";

        } else {
            //machine with head up, cutter to the left (not used)
            $toolOffset = BaxisOffsets(180.0 - $toothAngles[$i], $toolOffset_left, $machine);
            $gCodeString .= "G00 A" . dec4($toolOffset['A'] + 90.0) . "\n";

        }

        $gCodeString .= "G00 X" . dec4($toolOffset['X'] - 0.3937) . " Z" . dec4($toolOffset['Z']) . " B" . dec4($toolOffset['B']) . "\n";
        $gCodeString .= "G00 Y" . dec4($toolOffset['Y'] + 0.5) . "\n";
        $gCodeString .= "G01 Y" . dec4($toolOffset['Y'] - 0.5) ." F" . dec1($speedFeed['IPM']) . "\n";
        $gCodeString .= "G00 Y" . dec4($toolOffset['Y'] + $toolRadius + $stockDiameter/2 + $enteringCutClearance) . "\n";

    }


    return $gCodeString;
}

function axialContour(array $tool, array $machine, array $stock, string $unOffsetgCode) {
    $toolOffset = array('A'=>$tool["offsetA"], 'B'=>$tool["offsetB"], 'C'=>$tool["offsetC"], 
                        'X'=>$tool["offsetX"], 'Y'=>$tool["offsetY"], 'Z'=>$tool["offsetZ"]);
    //modify tool offset for B axis angle
    $toolOffset = BaxisOffsets(90.0, $toolOffset, $machine);


    $startSettings = ['comment'=>"\n(Endmill Axial Contouring T" . $tool['toolNum'] . " " . $tool['toolName'] . ")\n",
        'toolNum'=>$tool['toolNum'],
        'millLathe'=>"mill",
        'RPM'=>4800,
        'coolant'=>$stock['coolant'],
        'rapids'=>['B'=>$toolOffset['B'],
                    'A'=>$toolOffset['A'],
                    'X'=>$toolOffset['X']+0.1,
                    'Y_'=>$toolOffset['Y'],
                    'Z'=>$toolOffset['Z']]];
    $gCode = sectionStart($startSettings);
    $gCode .= adjustGcode($unOffsetgCode, $toolOffset);

    return $gCode;
}

//1-start
//I think this is ZK (the cutter is angled in-line with the lead angle)
function gear_worm_cut_stc_ZK(int $gearNumber, array $part, array $profile, array $tool, array $machine, array $stock) {

    $gear = array('wormDirection' => "LH",
                    'leadAngle' => 2.8624,
                    'leadAngleRadians' => deg2rad(2.8624),
                    'axialPitch' => pi()*1*cos(deg2rad(2.8624))/25.4,
                    'startPos' => 0,
                    'endPos' => -0.787,
                    'dedendumRadius' => 0.3445); 

    //stock properties
    $stockDiameter = $stock["diameter_in"];
    $materialType = $stock["materialType"];
    //material/tool properties
    $toolDiameter = $tool['toolDiameter'];
    $toolRadius = $toolDiameter/2;
    $toolOffset = array('A'=>$tool["offsetA"], 'B'=>$tool["offsetB"], 'C'=>$tool["offsetC"], 
                        'X'=>$tool["offsetX"], 'Y'=>$tool["offsetY"], 'Z'=>$tool["offsetZ"]);
    $toolOffset = BaxisOffsets(90.0-$gear['leadAngle'], $toolOffset, $machine);

    //other settings
    $enteringCutClearance = 0.1; 
    $speedFeed = speedsAndFeeds($toolDiameter, $materialType, $tool, $machine, false);
    $direction = 1;
    if($gear['wormDirection'] == "RH") {
        $direction = -1;
    }

    $startSettings = ['comment'=>"\n(Worm Gear Single-tooth Cutting T" . $tool['toolNum'] . " " . $tool['toolName'] . ")\n",
			'toolNum'=>$tool['toolNum'],
            'millLathe'=>"mill",
            'RPM'=>$speedFeed['RPM'],
            'coolant'=>$stock['coolant'],
            'rapids'=>['B'=>$toolOffset['B'],
                        'A'=>$toolOffset['A'],
                        'Y'=>$toolOffset['Y'] + $direction * ($toolRadius + $stockDiameter/2 + $enteringCutClearance),
                        'X'=>$toolOffset['X'],
                        'Z'=>$toolOffset['Z']]];
    $gCodeString = sectionStart($startSettings);

    $gCodeString .= "G01 Y" . dec4($toolOffset['Y'] + $direction * ($toolRadius + $gear['dedendumRadius'])) . " F" . dec1($speedFeed['IPM']) . "\n";
    $gCodeString .= "G91\n";     //incremental
    $gCodeString .= "G93\n";     //set feed to inverse time mode

    //cut in X
    $Xrel = $gear['endPos'] - $gear['startPos'];
    $Yrel = 0;
    $numAturns = $direction * $Xrel / $gear['axialPitch'];
    $len = abs($Xrel) / sin($gear['leadAngleRadians']);
    $invTime = $speedFeed['IPM'] / $len;
    $gCodeString = $gCodeString . "G01 X" . dec4($Xrel) . 
                                    " A" . dec4(360.0 * $numAturns) . 
                                    " F" . dec4($invTime) . "\n"; 

    $gCodeString .= "G90\n";     //absolute
    $gCodeString .= "G94\n";     //set feed to inches per minute
    $gCodeString .= "G00 Y" . dec4($toolOffset['Y'] + $direction * ($toolRadius + $stockDiameter/2 + $enteringCutClearance)) . "\n";

    return $gCodeString;
}


function gear_bevel_cut_stc(int $gearNumber, array $part, array $profile, array $tool, array $machine, array $stock) {

    $gear = array('startXPos' => -0.2244,   //these points follow the dedendum line
                    'endXPos' => -0.6423,
                    'startYPos' => 0.1802,
                    'endYPos' => 0.3491,
                    'numTeeth' => 20);       

    //stock properties
    $stockDiameter = $stock["diameter_in"];
    $materialType = $stock["materialType"];
    //material/tool properties
    $toolDiameter = $tool['toolDiameter'];
    $toolRadius = $toolDiameter/2;
    $toolOffset = array('A'=>$tool["offsetA"], 'B'=>$tool["offsetB"], 'C'=>$tool["offsetC"], 
                        'X'=>$tool["offsetX"], 'Y'=>$tool["offsetY"], 'Z'=>$tool["offsetZ"]);
    $toolOffset = BaxisOffsets(0.0, $toolOffset, $machine);

    //other settings
    $enteringCutClearance = 0.1; 
    $speedFeed = speedsAndFeeds($toolDiameter, $materialType, $tool, $machine, false);

    $startSettings = ['comment'=>"\n(Bevel Gear Single-tooth Cutting T" . $tool['toolNum'] . " " . $tool['toolName'] . ")\n",
			'toolNum'=>$tool['toolNum'],
            'millLathe'=>"mill",
            'RPM'=>$speedFeed['RPM'],
            'coolant'=>$stock['coolant'],
            'rapids'=>['B'=>$toolOffset['B'],
                        'A'=>$toolOffset['A'],
                        'Y'=>$toolOffset['Y'] + ($toolRadius + $stockDiameter/2 + $enteringCutClearance),
                        'X'=>$toolOffset['X'],
                        'Z'=>$toolOffset['Z']]];
    $gCodeString = sectionStart($startSettings);

    //tool radius x and y
    $bevelAngle = atan2($gear['endYPos'] - $gear['startYPos'], $gear['endXPos'] - $gear['startXPos']); 
    $toolRX = $toolRadius * cos($bevelAngle - deg2rad(90.0));
    $toolRY = $toolRadius * sin($bevelAngle - deg2rad(90.0));

    for($i=0; $i<$gear['numTeeth']; $i++) {

        //position A and X
        $gCodeString .= "G00 A" . dec4($toolOffset['A'] + $i * 360.0 / $gear['numTeeth']) . "\n";
        $gCodeString .= "G00 X" . dec4($toolOffset['X'] + $gear['startXPos'] + $toolRX) . "\n";

        //lead in
        $gCodeString .= "G01 X" . dec4($toolOffset['X'] + $gear['startXPos'] + $toolRX) . " Y" . dec4($toolOffset['Y'] + $gear['startYPos'] + $toolRY) . " F" . dec1($speedFeed['IPM']) . "\n";
        //cut
        $gCodeString .= "G01 X" . dec4($toolOffset['X'] + $gear['endXPos'] + $toolRX) . " Y" . dec4($toolOffset['Y'] + $gear['endYPos'] + $toolRY) . "\n";
        //lead out
        $gCodeString .= "G00 Y" . dec4($toolOffset['Y'] + $toolRadius + $stockDiameter/2 + $enteringCutClearance) . "\n";
    }

    

    return $gCodeString;
}

//Not sure why yet, but this has a problem exiting the cut.
function gear_wormwheel_cut_hob(int $gearNumber, array $part, array $profile, array $tool, array $machine, array $stock) {

    $gear = array('wormDirection' => "LH",
                    'leadAngle' => 2.8624,
                    'leadAngleRadians' => deg2rad(2.8624),
                    'axialPitch' => pi()*1*cos(deg2rad(2.8624))/25.4,
                    'midPos' => -0.6181,
                    'dedendumRadius' => 0.3445,
                    'addendumRadius' =>0.4331,
                    'numTeeth' => 20); 

    //stock properties
    $stockDiameter = $stock["diameter_in"];
    $materialType = $stock["materialType"];
    //material/tool properties
    $toolOffset = array('A'=>$tool["offsetA"], 'B'=>$tool["offsetB"], 'C'=>$tool["offsetC"], 
                        'X'=>$tool["offsetX"], 'Y'=>$tool["offsetY"], 'Z'=>$tool["offsetZ"]);
    $toolDiameter = $tool['toolDiameter'];
    $toolRadius = $toolDiameter/2;


    //other settings
    $enteringCutClearance = 0.05; //in (radial distance from blank that the tool will initiate cutting from)
    $wholeDepth = abs($gear['addendumRadius'] - $gear['dedendumRadius']);

    //calculate machine-capable feeds and speeds
    $speedFeed = speedsAndFeeds($toolDiameter, $materialType, $tool, $machine, false);

    //calculate B-axis angle and X/Z offsets
    $signedHelixAngle = $gear['leadAngle']; if($gear['wormDirection'] == "LH") { $signedHelixAngle *= -1; }
    $hobIsInPostiveY = ($signedHelixAngle <= $tool['offsetB']);     //all LH gears and RH gears with helix angle less than the hob angle should be made with the hob behind (+Y) the blank
    $BaxisAngle = 0.0;
    $direction = 0;
    if($hobIsInPostiveY) {
        $BaxisAngle = -$signedHelixAngle + $tool['offsetB'];
        $direction = 1;
    } else {
        $BaxisAngle = $signedHelixAngle - $tool['offsetB'];
        $direction = -1;
    }

    //modify tool offset for B axis angle
    $toolOffset = BaxisOffsets($BaxisAngle, $toolOffset, $machine);
    
    //write g code
    $startSettings = ['comment'=>"\n(Wormwheel Gear Hobbing T" . $tool['toolNum'] . " " . $tool['toolName'] . ")\n",
			'toolNum'=>$tool['toolNum'],
            'millLathe'=>"mill",
            'RPM'=>$speedFeed['RPM'],
            'coolant'=>$stock['coolant'],
            'rapids'=>['X'=>$toolOffset['X'] + $gear['midPos'],
                        'Y'=>$toolOffset['Y'] + $direction * ($gear['addendumRadius'] + $enteringCutClearance + $toolRadius),
                        'B'=>$toolOffset['B'],
                        'A'=>$toolOffset['A'],
                        'Z'=>$toolOffset['Z']]];
    $gCodeString = sectionStart($startSettings);
    $gCodeString .= "G91\n";     //incremental
    $gCodeString .= "G93\n";     //set feed to inverse time mode
    
    //linear lead-in in Y
    $Xrel = 0;
    $Yrel = -$direction * ($enteringCutClearance + $wholeDepth);
    $len = $enteringCutClearance + $wholeDepth;
    $numAturns = $len * $direction / $speedFeed['stepover'] * 3;        //feed is slowed down by a factor of 3 on lead-in because faster lead-ins cause tooth shock and misalignment
    $numCturns = abs($numAturns * $gear['numTeeth']);
    $invTime = $speedFeed['RPM'] / $numCturns;
    $gCodeString = $gCodeString . "G01 Y" . dec4($Yrel) . 
                                    " A" . dec4(360.0 * $numAturns) . 
                                    " F" . dec4($invTime) . "\n"; 

    //dwell for 1 A rotation
    /*$numAturns = $direction * 1;  
    $numCturns = abs($numAturns * $gear['numTeeth']);
    $invTime = $speedFeed['RPM'] / $numCturns;
    $gCodeString = $gCodeString . "G01 A" . dec4(360.0 * $numAturns) . 
                                    " F" . dec4($invTime) . "\n"; */

    //linear lead-out in Y
    $Xrel = 0;
    $Yrel = $direction * ($enteringCutClearance + $wholeDepth);
    $len = $enteringCutClearance + $wholeDepth;
    $numAturns = $len * $direction / $speedFeed['stepover'];
    $numCturns = abs($numAturns * $gear['numTeeth']);
    $invTime = $speedFeed['RPM'] / $numCturns;
    $gCodeString = $gCodeString . "G01 Y" . dec4($Yrel) . 
                                    " A" . dec4(360.0 * $numAturns) . 
                                    " F" . dec4($invTime) . "\n"; 


    $gCodeString = $gCodeString . "G90\n";     //absolute
    $gCodeString = $gCodeString . "G94\n";     //set feed to inches per minute
    $gCodeString = $gCodeString . "G00 X" . dec4($toolOffset['X'] + $gear['midPos']) . " A" . dec4($toolOffset['A']) . "\n";     //retract in X and reset in A
    $gCodeString = $gCodeString . "G00 Z14.5\n";     //go to machine Zmax to avoid knocking the part

    return $gCodeString;
}
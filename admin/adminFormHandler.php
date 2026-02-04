<?php
include_once $_SERVER['DOCUMENT_ROOT'].'/admin/header.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/includes/config_session.inc.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/admin/admin_contr.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/includes/cam.inc.php';


if ($_SERVER["REQUEST_METHOD"] === "POST") {

       
    try {
        
        require $_SERVER['DOCUMENT_ROOT'].'/includes/databaseHandler.inc.php';

        //machineUtils

        //Baxisoffset
        if (isset($_POST["generate_BaxisXoffsetCalibration"])) { 
            $filePath = createCALfile($pdo, "BaxisXoffsetCalibration");
            if($filePath) { giveFileToUser($filePath); } else { die("unable to save gCode file"); }
        }
        if (isset($_POST["BaxisXoffsetCalibration_submit"])) { 
            $_SESSION['BaxisXoffset_results'] = BaxisXoffset_record();
            header("Location: machineUtils.php?utilType=BaxisXoffsetCalibration&submit=1" . $BaxisXoffset); 
            die();
        }
        if (isset($_POST["submitChanges_BaxisXoffsetCalibration"])) { 
            changeBaxisXoffset($pdo, $_SESSION['BaxisXoffset_results']);
            unset($_SESSION['BaxisXoffset_results']);     
            header("Location: machineUtils.php?utilType=BaxisXoffsetCalibration&submit=2"); 
            die();
        }
        if (isset($_POST["generate_BaxisXoffsetTest"])) { 
            $settings = array('useMachineCorrection' => true);
            $filePath = createCALfile($pdo, "BaxisXoffsetCalibration", $settings);
            if($filePath) { giveFileToUser($filePath); } else { die("unable to save gCode file"); }
        }
        if (isset($_POST["generate_dynamicPointerGcode"])) { 
            $settings = array('toolNum' => 50);
            $filePath = createCALfile($pdo, "dynamicPointerGcode", $settings);
            if($filePath) { giveFileToUser($filePath); } else { die("unable to save gCode file"); }
        }
        

        //multi tool offset
        if (isset($_POST["generate_multiToolOffset_1"])) { 
            $filePath = createCALfile($pdo, "multiToolOffset_1");
            if($filePath) { giveFileToUser($filePath); } else { die("unable to save gCode file"); }
        }
        if (isset($_POST["multiToolOffset_1_submit"])) { 
            $_SESSION['multiToolOffset_1_results'] = multiToolOffset_1_record();
            header("Location: machineUtils.php?utilType=multiToolOffset_1&submit=1"); 
            die();
        }
        if (isset($_POST["submitChanges_multiToolOffset_1"])) { 
            changeOffsets($pdo, $_SESSION['multiToolOffset_1_results']);       
            unset($_SESSION['multiToolOffset_1_results']);     
            header("Location: machineUtils.php?utilType=multiToolOffset_1&submit=2"); 
            die();
        }

        //cleanup
        if (isset($_POST["generate_cleanup"])) { 
            $filePath = createCleanupFile($pdo, $_POST['stockCleanupMaterial'], $_POST['stockCleanupOD'], $_POST['stockCleanupL']);
            if($filePath) { giveFileToUser($filePath); } else { die("unable to save gCode file"); }
        }

        //workStop
        if (isset($_POST["generate_workStop"])) { 
            $settings = array('stickout' => $_POST["workStopStickout"]);
            $filePath = createCALfile($pdo, "workStop", $settings);
            if($filePath) { giveFileToUser($filePath); } else { die("unable to save gCode file"); }
        }

        //yzBoreProbe
        if (isset($_POST["generate_yzBoreProbe"])) { 
            $_SESSION['yzBoreProbe_settings'] = 
                array('targetDiameter' => $_POST["yzBoreProbe_targetDiameter"],
                    'length' => $_POST["yzBoreProbe_length"], 
                    'cuttingType' => $_POST["yzBoreProbe_cuttingType"],
                    'material' => $_POST["yzBoreProbe_material"]);
            $filePath = createCALfile($pdo, "yzBoreProbe", $_SESSION['yzBoreProbe_settings']);
            if($filePath) { giveFileToUser($filePath); } else { die("unable to save gCode file"); }
        }

        //test
        if (isset($_POST["generate_Test"])) { 
            $filePath = createTestFile($pdo, $_POST['testType']);
            if($filePath) { giveFileToUser($filePath); } else { die("unable to save gCode file"); }
        }

        //tool offset
        if (isset($_POST["toolNumber_submit"])) { 
            $_SESSION['toolOffset_settings']['toolNum'] = $_POST["toolOffset_toolNum"];
            header("Location: machineUtils.php?utilType=toolOffset"); 
            die();
        }
        if (isset($_POST["generate_toolOffset"])) { 
            $_SESSION['toolOffset_settings'] = array_merge($_SESSION['toolOffset_settings'], 
                array('targetDiameter' => $_POST["toolOffset_targetDiameter"],
                    'length' => $_POST["toolOffset_length"], 
                    'cuttingType' => $_POST["toolOffset_cuttingType"],
                    'material' => $_POST["toolOffset_material"]));
            $filePath = createCALfile($pdo, "toolOffset", $_SESSION['toolOffset_settings']);
            if($filePath) { giveFileToUser($filePath); } else { die("unable to save gCode file"); }
        }
        if (isset($_POST["toolOffset_submit"])) { 
            $_SESSION['toolOffset_results'] = array(array('value'=>floatval($_POST["toolOffset_measuredDiameter"]), 
                                                            'nominal'=>floatval($_SESSION['toolOffset_settings']['targetDiameter']), 
                                                            'tool'=>intval($_SESSION['toolOffset_settings']['toolNum']), 
                                                            'axis'=>'Z'));
            header("Location: machineUtils.php?utilType=toolOffset&submit=1"); 
            die();
        }
        if (isset($_POST["toolOffset_submit_X"])) { 
            $_SESSION['toolOffset_results'] = array(array('value'=>floatval($_POST["toolOffset_measuredDiameter"]), 
                                                            'nominal'=>floatval($_SESSION['toolOffset_settings']['targetDiameter']), 
                                                            'tool'=>intval($_SESSION['toolOffset_settings']['toolNum']), 
                                                            'axis'=>'X'));
            header("Location: machineUtils.php?utilType=toolOffset&submit=1"); 
            die();
        }
        if (isset($_POST["submitChanges_toolOffset"])) { 
            changeOffsets($pdo, $_SESSION['toolOffset_results']);       
            unset($_SESSION['toolOffset_results']); 
            header("Location: machineUtils.php?utilType=toolOffset&submit=2"); 
            die();
        }


        
        


        foreach ($_POST as $key => $value) {

            // load to part builder button
            if (strpos($key, "loadPartToPB_") === 0) {
                $partID = str_replace("loadPartToPB_", "", $key);
                loadOrderedPartToPartBuilder($pdo, itemID($partID));
                header("Location: ../part_builder.php");
                die();
            }

            // generate CAM files button
            if (strpos($key, "generateCAM_") === 0) {
                $partID = str_replace("generateCAM_", "", $key);
                header("Location: viewOrder.php?id=".$_SESSION['viewingOrderID']."&partToCAM=".$partID);
                die();
            }

            //generate default CAM
            if (strpos($key, "generateDefaultCAM_") === 0) {
                $partID = str_replace("generateDefaultCAM_", "", $key);
                if($partID !== "") {
                    //recheck design rules
                    loadOrderedPartToPartBuilder($pdo, itemID($partID));
                    $errors = getAllErrors($pdo);

                    //override material
                    $ORmaterial = $_POST['overrideMaterial_'.$partID];
                        
                    $filePath = createCAMfile($pdo, $partID, $errors, $ORmaterial);
                    if($filePath) {
                        //change status to "programmed"
                        updateOrderPartStatus($pdo, intval($_SESSION['viewingOrderID']), $partID, "programmed");
                        //give file
                        giveFileToUser($filePath);
                    } else {
                        die("unable to save gCode file");
                    }
                } else {
                    die("GET not working");
                }
            }

            // update status button
            if (strpos($key, "updatePartStatus_") === 0) {
                $partID = str_replace("updatePartStatus_", "", $key);
                $newStatus = $_POST['newPartStatus_'.$partID];
                updateOrderPartStatus($pdo, intval($_SESSION['viewingOrderID']), $partID, $newStatus);
            }

            // mark order as shipped
            if (strpos($key, "markShipped_") === 0) {
                $orderID = str_replace("markShipped_", "", $key);
                set_orderStatus($pdo, intval($orderID), 'shipped');
            }

            // cancel order
            if (strpos($key, "cancelOrder_") === 0) {
                $orderID = str_replace("cancelOrder_", "", $key);
                header("Location: viewOrder.php?id=".$_SESSION['viewingOrderID']."&cancel=1");
                die();
            }
            //confirm cancellation
            if (strpos($key, "cancelOrderConfirmed") === 0) {
                $cancelReason = "Reason: " . $_POST['cancelOrderReason'] ?? '';
                set_orderStatus($pdo, $_SESSION['viewingOrderID'], 'cancelled', $cancelReason);
                header("Location: index.php");
                die();
            }

            // reopen closed order
            if (strpos($key, "reopenOrder_") === 0) {
                $orderID = str_replace("reopenOrder_", "", $key);
                set_orderStatus($pdo, intval($orderID), 'in progress');
            }
        }


        header("Location: viewOrder.php?id=".$_SESSION['viewingOrderID']);
        die();


    } catch (PDOException $e) {
        die("Query failed: " . $e->getMessage());
    }
    
} else {
    //if the user tries to access this page by url, send them back
    header("Location: ../index.php");
    die();
}

function BaxisXoffset_record() {
    $results = [];
    $results['depth'] = array('value'=>floatval($_POST["BaxisXoffsetCalibration_depth"]), 'nominal'=>0.125);
    $results['flats'] = array('value'=>floatval($_POST["BaxisXoffsetCalibration_flats"]), 'nominal'=>0.75);
    return $results;
}

function multiToolOffset_1_record() {

    $results = [];
    $results['OD1'] = array('value'=>floatval($_POST["multiToolOffset_1_OD1"]), 'nominal'=>0.8, 'tool'=>15, 'axis'=>'Z');
    $results['OD2'] = array('value'=>floatval($_POST["multiToolOffset_1_OD2"]), 'nominal'=>0.95, 'tool'=>14, 'axis'=>'Z');
    $results['OD3'] = array('value'=>floatval($_POST["multiToolOffset_1_OD3"]), 'nominal'=>1.1, 'tool'=>1, 'axis'=>'Z');
    $results['OD4'] = array('value'=>floatval($_POST["multiToolOffset_1_OD4"]), 'nominal'=>1.25, 'tool'=>0, 'axis'=>'Z');
    $results['OD5'] = array('value'=>floatval($_POST["multiToolOffset_1_OD5"]), 'nominal'=>1.4, 'tool'=>16, 'axis'=>'Z');
    $results['FL1'] = array('value'=>floatval($_POST["multiToolOffset_1_FL1"]), 'nominal'=>0.65, 'tool'=>6, 'axis'=>'Z');
    $results['FL2'] = array('value'=>floatval($_POST["multiToolOffset_1_FL2"]), 'nominal'=>0.8, 'tool'=>5, 'axis'=>'Z');
    $results['FL3'] = array('value'=>floatval($_POST["multiToolOffset_1_FL3"]), 'nominal'=>0.95, 'tool'=>4, 'axis'=>'Z');
    $results['FL4'] = array('value'=>floatval($_POST["multiToolOffset_1_FL4"]), 'nominal'=>1.1, 'tool'=>3, 'axis'=>'Z');
    $results['FL5'] = array('value'=>floatval($_POST["multiToolOffset_1_FL5"]), 'nominal'=>1.25, 'tool'=>2, 'axis'=>'Z');
    $results['ID1'] = array('value'=>floatval($_POST["multiToolOffset_1_ID1"]), 'nominal'=>0.2, 'tool'=>11, 'axis'=>'X');
    $results['ID2'] = array('value'=>floatval($_POST["multiToolOffset_1_ID2"]), 'nominal'=>0.3, 'tool'=>10, 'axis'=>'X');
    $results['ID3'] = array('value'=>floatval($_POST["multiToolOffset_1_ID3"]), 'nominal'=>0.4, 'tool'=>9, 'axis'=>'X');
    $results['ID4'] = array('value'=>floatval($_POST["multiToolOffset_1_ID4"]), 'nominal'=>0.5, 'tool'=>8, 'axis'=>'X');
    $results['ID5'] = array('value'=>floatval($_POST["multiToolOffset_1_ID5"]), 'nominal'=>0.6, 'tool'=>7, 'axis'=>'X');

    return $results;
    
}

function changeOffsets(object $pdo, array $results) {

    if ($results) { 
        foreach ($results as $key => $result) {
            $error = ($result['nominal'] - $result['value'])/2;
            if(abs($error) > 0.0001) {
                if($result['tool'] > 0) {
                    $tool = get_toolByNum($pdo, intval($result['tool']), 1);

                    //ID X offset - invert error
                    if(($result['axis'] == 'X') && ($tool['toolType'] == 'boring bar')) {
                        $error = -$error;
                    }

                    $offsetName = 'offset' . $result['axis'];
                    $newOffset = $tool[$offsetName] + $error;
                    set_toolOffset($pdo, $tool['id'], $result['axis'], $newOffset);
                }
            }
        }
    }

}

function changeBaxisXoffset(object $pdo, array $results) {
    if ($results) { 
        $BaxisXoffset = $results['depth']['nominal'] - $results['depth']['value'] + ($results['flats']['nominal'] - $results['flats']['value']) / 2.0;
        set_machineBaxisXoffset($pdo, 1, $BaxisXoffset);
    }
}
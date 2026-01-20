<?php
require_once $_SERVER['DOCUMENT_ROOT'].'/includes/config_session.inc.php';

if($_SERVER["REQUEST_METHOD"] == "POST") {      //make sure that this page is accessed via legitimate request, not by url

    //MVC
    require_once "partBuilder_model.inc.php"; 
    require_once "partBuilder_view.inc.php"; 
    require_once "partBuilder_contr.inc.php"; 
    require_once $_SERVER['DOCUMENT_ROOT'].'/customer/customer_model.php';
    require_once $_SERVER['DOCUMENT_ROOT'].'/customer/customer_contr.php';

    require_once "databaseHandler.inc.php";

    //wizard step
    if (!isset($_SESSION['PB_currentTab'])) {
        $_SESSION['PB_currentTab'] = 0;
    }
    //profile type
    if (!isset($_SESSION['PB_profileType'])) {
        $_SESSION['PB_profileType'] = 0;
    }

    //ignore warnings setting
    if(isset($_POST['PB_ignoreWarnings'])) {
        $_SESSION['PB_ignoreWarnings'] = true;
    }
   
    //figure out what button was pressed

    //profile types
    if (isset($_POST['PB_Upload_Button'])) {
        //upload button
        $_SESSION['PB_profileType'] = 0;//1;        //change when upload is ready
    } else if (isset($_POST['PB_Create_Button'])) {
        //create button
        $_SESSION['PB_profileType'] = 2;
    } else if (isset($_POST['PB_Template_Button'])) {
        //template button
        $_SESSION['PB_profileType'] = 3;  
    } 

    
    
    else if (isset($_POST['PB_prevButton']) || isset($_POST['PB_nextButton'])) {
        //prev or next buttton

        //determine direction
        $inc = 1; if (isset($_POST['PB_prevButton'])) { $inc = -1; }

        //save everything to session, determine next page
        switch ($_SESSION["PB_currentTab"]) {
            case 0:     //profile page 

                //save to session variables
                $profileVertexString = $_POST["PB_Create_SVGstring"];
                $profileVertexVectorString = $_POST["PB_Create_SVGvectorizedString"];
                $profileUnits = $_POST["PB_Create_units_"];
                $_SESSION['PB_profile'] = createProfile($profileVertexString, $profileVertexVectorString, "M0 0 L0 1 Z", $profileUnits);

                if ($_SESSION['PB_profileType'] == 3) {
                    //template
                    $_SESSION['PB_templateName'] = $_POST["PB_templateName"];
                    $_SESSION['PB_templateValues'] = $_POST["PB_templateValues"];
                }

                //check for errors
                if($inc > 0) {
                    $_SESSION["PB_profileErrors"] = getProfileErrors();
                    if ($_SESSION['PB_profileType'] == 3) {
                        $_SESSION["PB_profileErrors"] = array_merge( $_SESSION["PB_profileErrors"], getTemplateErrors());
                    }
                    if(!canContinue($_SESSION["PB_profileErrors"])) {
                        $inc = 0;
                    } else {
                        //run CAM with acetal just to get machining time (can be scaled to other materials), used length, and stickout
                        $acetalPart = array('profile_id'=>0, 'PB_material'=>'Acetal Black;noLC', 'PB_gearDetails'=>'', 'profileUnits'=>$_SESSION['PB_profile']['originalUnits']);
                        $acetalGcode = generateGcode($pdo, $acetalPart, $_SESSION['PB_profile'], "");
                        $_SESSION['PB_mfgDetails'] = readStatComments($acetalGcode);
                    }
                }
            
                
                
                break;
                
            case 1:        //material page
                //save to session variables
                $_SESSION["PB_material"] = $_POST["PB_material"];
                $_SESSION['PB_quantity'] = $_POST['PB_quantity'];
                $_SESSION['PB_liveCenterDrill'] = $_POST['PB_liveCenterDrill'];

                //check for errors
                if($inc > 0) {
                    $_SESSION["PB_materialErrors"] = getMaterialErrors($pdo);
                    if(!canContinue($_SESSION["PB_materialErrors"])) {
                        $inc = 0;
                    }
                }

                break;

            case 2:     //gears
                //save to session variables
                $_SESSION["PB_gearDetails"] = $_POST["PB_gearDetails"];
                $_SESSION['PB_quantity'] = $_POST['PB_quantity'];

                //check for errors
                if($inc > 0) {
                    $_SESSION["PB_gearErrors"] = getGearErrors($pdo);
                    if(!canContinue($_SESSION["PB_gearErrors"])) {
                        $inc = 0;
                    }
                }

                break;

                //IMPORTANT!!! if more steps are created, make sure to change the "current tab" default in partBuiler_contr -> loadPartToPartBuilder
            case 3:     //review
                //save to session variables
                $_SESSION["PB_partName"] = $_POST["PB_partName"];
                $_SESSION['PB_quantity'] = $_POST['PB_quantity'];

                if($inc > 0) {
                    $inc = 0;      //nothing beyond this page
                    
                    //re-check for all errors
                    $_SESSION["PB_reviewErrors"] = getAllErrors($pdo);
                    $_SESSION['PB_ignoreWarnings'] = true;
                    if(canContinue($_SESSION["PB_reviewErrors"])) {
                        //check if user is logged in
                        if(isset($_SESSION['user_id'])) {

                            //check if the user is editing an existing part
                            if (isset($_SESSION['PB_editProfileID'])) {
                                //edited part - trigger a modal to ask the user if they want to Save New or Overwrite
                                $_SESSION['requestNewOrOverwriteModal'] = 1;

                            } else {
                                //completely new part

                                //save profile and part to parts database
                                $profileID = saveProfile($pdo);
                                $partID = savePart($pdo, $profileID);

                                //save to session cart
                                addToCart($pdo, 'UC'.$partID, $_SESSION["PB_quantity"]);
                                clearPartBuilder();
                                $_SESSION['requestAddedToCartModal'] = 1;
                            }
                        } else {
                            //pull up a login modal
                            $_SESSION['requestLogin'] = 1;
                        }
                    }
                }
                break;
            default:
                $_SESSION["PB_currentTab"] += $inc;
                break;
        }

        if (isset($_POST['PB_prevButton'])) {
            //previous special case
            if($_SESSION["PB_currentTab"] == 0) {
                //profile page - go back and change profile input type (upload/create/template)
                $_SESSION['PB_profileType'] = 0;
                $_SESSION['PB_templateName'] = "";
            }
        }

        $_SESSION["PB_currentTab"] += $inc;       
    }


    //editing existing part 
    else if (isset($_POST['editCancel'])) {
        //cancel
        unset($_SESSION['requestNewOrOverwriteModal']);
    } else if (isset($_POST['editSaveNew'])) {
        //save new
        //check if profile can be copied
        $oldProfile = get_profile($pdo, $_SESSION['PB_editProfileID']);
        $oldProfileSVG = $oldProfile['originalSVGstring'];
        $oldProfileUnits = $oldProfile['originalUnits'];
        if((strcmp($oldProfileSVG, $_SESSION['PB_profile']['originalSVGstring']) == 0) && (strcmp($oldProfileUnits, $_SESSION['PB_profile']['originalUnits']) == 0)){
            //no change to profile
            $profileID = $_SESSION['PB_editProfileID'];
        } else {
            //save new profile
            $profileID = saveProfile($pdo);
        }
        $partID = savePart($pdo, $profileID);
        //save to session cart
        addToCart($pdo, 'UC'.$partID, $_SESSION["PB_quantity"]);
        clearPartBuilder();
        $_SESSION['requestAddedToCartModal'] = 1;
    } else if (isset($_POST['editOverwrite'])) {
        //overwrite
        //check if profile can be copied
        $oldProfile = get_profile($pdo, $_SESSION['PB_editProfileID']);
        $oldProfileSVG = $oldProfile['originalSVGstring'];
        $oldProfileUnits = $oldProfile['originalUnits'];
        if((strcmp($oldProfileSVG, $_SESSION['PB_profile']['originalSVGstring']) == 0) && (strcmp($oldProfileUnits, $_SESSION['PB_profile']['originalUnits']) == 0)){
            //no change to profile
            $profileID = $_SESSION['PB_editProfileID'];
        } else {
            //save new profile
            $profileID = saveProfile($pdo);
        }
        //delete old part
        $oldPart = get_part($pdo, $_SESSION['PB_editPartID']);
        removeFromCart($pdo, 'UC'.$_SESSION['PB_editPartID']);
        if($oldPart['users_id'] == intval($_SESSION['user_id'])) {
            delete_part($pdo, $_SESSION['PB_editPartID']);
        }
        $partID = savePart($pdo, $profileID);
        //save to session cart
        addToCart($pdo, 'UC'.$partID, $_SESSION["PB_quantity"]);
        clearPartBuilder();
        $_SESSION['requestAddedToCartModal'] = 1;
    }
    
    
    else {
        header("Location: ../part_builder.php");
        die();
    }


    //limits
    if ($_SESSION["PB_currentTab"] < 0) { $_SESSION["PB_currentTab"] = 0;}
    if ($_SESSION["PB_currentTab"] > 5) { $_SESSION["PB_currentTab"] = 5;}

 


    //send back to profile builder
    header("Location: ../part_builder.php");
    die();
    
    
} else {
    //if the user tries to access this page by url, send them back
    header("Location: ../index.php");
    die();
}
    


/*
adding a variable this form :

    1. add an input element in PB_currentTabView() in partBuilder_view.inc.php - must have an id and a name
    2. add functionality for the user to influence this field in javascript
    3. in this file, save the value to a session variable when the user tries to navigate away from the current step
    4. when the page loads, make it so any current value of the session variable gets reflected in the page
    5. if it is to be saved in the parts database, change savePart() in partBuilder_model.inc.php

*/
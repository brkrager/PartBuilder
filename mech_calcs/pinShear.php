<?php
    require_once $_SERVER['DOCUMENT_ROOT'].'/includes/materialDB_view.php';
    require_once $_SERVER['DOCUMENT_ROOT'].'/includes/config_session.inc.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include $_SERVER['DOCUMENT_ROOT']."/headContent.php" ?>
    <link rel="stylesheet" href="/CSS/part_builder.css">
    <link rel="stylesheet" href="/CSS/toggleSwitch.css">
    <link rel="stylesheet" href="/CSS/mech_calcs.css">
    <link rel="stylesheet" href="/CSS/information.css">
    <script src="../JS/main.js"></script>
</head>
<body>

<!-- Common Header -->
<?php include $_SERVER['DOCUMENT_ROOT']."/header.php" ?>
<?php include $_SERVER['DOCUMENT_ROOT']."/mech_calcs/safetyFactorModal.php" ?>   

    <main>
        <h1>Pin Shear<br></h1>
        <p class="calcDescription">Use Cogchamp's Pin Shear Calculator to find out how much side-loading a pin or bolt can take before yielding.
            <br>This calculator does not consider cantilever bending; all forces are assumed in one plane perpendicular to the pin axis.</p>

        <table class="dataTable" id="PS_materialTable" style="display:none">
            <tr>
                <th>ID</th>
                <th>Common Name</th>
                <th>Shear Strength</th>
                <th>Shear Modulus</th>
            </tr>
            <?php fillShaftTorqueMaterialsTable(); ?>
        </table>

        <div class="mech-calcs-section2">

            <div class="calcbox" id="PS_container">

                <?php 
                    if(!isset($_SESSION['safetyFactor'])) { $_SESSION['safetyFactor'] = 2.0; }
                    echo '<p id="MC_safetyFactor" style="display:none">'.$_SESSION['safetyFactor'].'</p>';
                    echo '<p>Assuming a <a class="blueLink" onclick="showSFmodal();">Safety Factor</a> of '.$_SESSION['safetyFactor'].'</p>'
                ?>
                
                <script>
                    var container = document.getElementById("PS_container");
                    createDimensionedInputField('PS_OD', container, 'Pin Outer Diameter (OD): ','length', 5, "PS_calculate();");
                    createDimensionedInputField('PS_ID', container, 'Pin Inner Diameter (ID): ','length', 0, "PS_calculate();");
                    createDropdownFromTable('PS_material', container, 'Material: ', 'PS_materialTable', 1, "Stainless 440C, full hard", "PS_changeMaterial();");
                    createDimensionedInputField('PS_shearStrength', container, 'Material Shear Strength: ', 'strength', 0, "PS_calculate();");
                </script>
                <button onclick="PS_calculate();">CALCULATE</button>
                <script>
                    var container = document.getElementById("PS_container");
                    createDimensionedOutputField('PS_maxForce', container, 'Max Shear Force Before Yield: ','force', "PS_calculate();");
                    PS_changeMaterial();
                </script>
            </div>

            <div class="mech-calcs-section3">
                <div class="calcbox">
                    <img class="calcbox-img" src="/resources/diagrams/pin_shear_diagram.png" alt="pin shear diagram">
                </div>
                
            </div>

                    
                    


  
        
        </div>

    </main> 

    <!-- Common Footer -->
    <?php include_once $_SERVER['DOCUMENT_ROOT']."/footer.php" ?>

</body>

</html>
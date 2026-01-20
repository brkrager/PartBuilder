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
    <script src="../JS/main.js"></script>
</head>
<body>

<!-- Common Header -->
<?php include $_SERVER['DOCUMENT_ROOT']."/header.php" ?>
<?php include $_SERVER['DOCUMENT_ROOT']."/mech_calcs/safetyFactorModal.php" ?>   

    <main>
        <h1>Shaft Torque<br></h1>
        <p class="calcDescription">Use Cogchamp's Shaft Torque Calculator to find out how much torque a shaft can take before yielding.</p>

        <table class="dataTable" id="STC_materialTable" style="display:none">
            <tr>
                <th>ID</th>
                <th>Common Name</th>
                <th>Shear Strength</th>
                <th>Shear Modulus</th>
            </tr>
            <?php fillShaftTorqueMaterialsTable(); ?>
        </table>
        
        <div class="mech-calcs-section2">
            <div class="mech-calcs-section3">
                <div class="calcbox" id="STC_torque_container">
                    <h3>Torque<br></h3>

                    <?php 
                        if(!isset($_SESSION['safetyFactor'])) { $_SESSION['safetyFactor'] = 2.0; }
                        echo '<p id="MC_safetyFactor" style="display:none">'.$_SESSION['safetyFactor'].'</p>';
                        echo '<p>Assuming a <a class="blueLink" onclick="showSFmodal();">Safety Factor</a> of '.$_SESSION['safetyFactor'].'</p>'
                    ?>

                    <script>
                        var container = document.getElementById("STC_torque_container");
                        createDimensionedInputField('STC_OD', container, 'Shaft Outer Diameter (OD): ','length', 5, "STC_calculate();");
                        createDimensionedInputField('STC_ID', container, 'Shaft Inner Diameter (ID): ','length', 0, "STC_calculate();");
                        createDropdownFromTable('STC_material', container, 'Material: ', 'STC_materialTable', 1, "Stainless 440C, full hard", "STC_changeMaterial();");
                        createDimensionedInputField('STC_shearStrength', container, 'Material Shear Strength: ', 'strength', 0, "STC_calculate();");
                    </script>
                    <button onclick="STC_calculate();">CALCULATE</button>
                    <script>
                        var container = document.getElementById("STC_torque_container");
                        createDimensionedOutputField('STC_maxTorque', container, 'Max Torque Before Yield: ','torque', "STC_calculate();");
                    </script>
                </div>

                <div class="calcbox" id="STC_deflection_container">
                    <h3>Deflection<br></h3>
                    <p>Using inputs from "Torque" Calculator</p>
                    <script>
                        var container = document.getElementById("STC_deflection_container");
                        createDimensionedInputField('STC_Length', container, 'Shaft Length (L): ','length', 10, "STC_calculate();");
                        createDimensionedInputField('STC_appliedTorque', container, 'Applied Torque (τ): ','torque', 25, "STC_calculate();");
                        createDimensionedInputField('STC_shearModulus', container, 'Material Shear Modulus: ', 'modulus', 0, "STC_calculate();");
                    </script>
                    <button onclick="STC_calculate();">CALCULATE</button>
                    <script>
                        var container = document.getElementById("STC_deflection_container");
                        createDimensionedOutputField('STC_deflection', container, 'Rotational Deflection: ','angle', "STC_calculate();");
                        STC_changeMaterial();
                    </script>
                </div>
            </div>

            <div class="mech-calcs-section3">
                <div class="calcbox">
                    <img class="calcbox-img" src="/resources/diagrams/shaft_torque_diagram.png" alt="shaft torque diagram">
                </div>
            </div>
        </div>
    </main> 

    <!-- Common Footer -->
    <?php include_once $_SERVER['DOCUMENT_ROOT']."/footer.php" ?>

</body>
<script src=" ../JS/main.js"></script>
</html>
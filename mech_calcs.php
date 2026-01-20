<?php require_once $_SERVER['DOCUMENT_ROOT'].'/includes/config_session.inc.php'; ?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include $_SERVER['DOCUMENT_ROOT']."/headContent.php" ?>
    <link rel="stylesheet" href="/CSS/mech_calcs.css">
</head>
<body>

    <!-- Common Header -->
    <?php include $_SERVER['DOCUMENT_ROOT']."/header.php" ?>
    
    <main>
        <div class="calcPanel">
            <div class="calcList">
                <a class="calcCard" href="/mech_calcs/shaftTorque.php">
                    <img src="/resources/diagrams/shaft_torque.png" alt="Shaft Torque">
                    <span>SHAFT TORQUE</span>
                    <p>Solve for the max torque and deflection a shaft can handle before yield.</p>
                </a>
                <a class="calcCard" href="/mech_calcs/pinShear.php">
                    <img src="/resources/diagrams/pin_shear.png" alt="Pin Shear">
                    <span>PIN SHEAR</span>
                    <p>Find the maximum force a pin or bolt can take in side loading before breaking.</p>
                </a>
                <a class="calcCard" href="/mech_calcs/gearRatioSolver.php">
                    <img src="/resources/diagrams/ratio_solver.png" alt="Gear Ratio Solver">
                    <span>GEAR RATIO SOLVER</span>
                    <p>Get the tooth counts for a desired gear ratio on your choice of carrier-based geartrains.</p>
                </a>
            </div>
        </div>




    </main>

    <!-- Common Footer -->
    <?php include_once $_SERVER['DOCUMENT_ROOT']."/footer.php" ?>

</body>
</html>
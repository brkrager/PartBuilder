<?php
    require_once $_SERVER['DOCUMENT_ROOT'].'/includes/materialDB_view.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include $_SERVER['DOCUMENT_ROOT']."/headContent.php" ?>
    <link rel="stylesheet" href="/CSS/part_builder.css">
    <link rel="stylesheet" href="/CSS/toggleSwitch.css">
    <link rel="stylesheet" href="/CSS/mech_calcs.css">
    <script src="../JS/main.js"></script>
    <script id="MathJax-script" async src="https://cdn.jsdelivr.net/npm/mathjax@4/tex-mml-chtml.js"></script>
</head>
<body onload="GRS_onload();">

<!-- Common Header -->
<?php include $_SERVER['DOCUMENT_ROOT']."/header.php" ?>
    

    <main>
        <h1>Gear Ratio Solver<br></h1>
        <p class="calcDescription">Use Cogchamp's Gear Ratio Solver to find the optimized carrier-based gearset design for a given ratio(s).
            <br>Choose a gearset type, select the relevant equation(s), enter desired ratio(s) and tooth count restrictions, and click Solve.</p>

        <div id="GRS_section" class="mech-calcs-section2">

            

            <div class="calcbox">
                <div id="GRS_selectContainer" class="dimensioned-input-container">
                    <label for="GRS_select">Gearset Type</label>
                    <div class="dimensioned-input-wrapper">
                        <button id="GRS_select" class="lone-select" onclick="GRS_createDropdown(true);"> </button>
                    </div>
                </div>

                <div id="GRS_gearsetInfo" class="gearset-info"></div>


            </div>

            <div class="mech-calcs-section3">
                <div class="calcbox">
                    <div>
                        <button class="blueLinkButton" onclick="GRS_addEquation();">⊕ Add Equation</button>
                        <span class="tooltip">ⓘ<div class="tooltip-text">This solver can solve multiple ratios at once. Max 4.</div></span>
                    </div>
                    <div id="GRS_equationSection" class="GRS-grid">
                        <div class="grs-header">
                            <span></span>
                            <span></span>
                            <span>Equation</span>
                            <span></span>
                            <span>Desired Value</span>
                            <span></span>
                        </div>
                    </div>
                    
                    <hr>
                    <div id="GRS_variableSection" class="GRS-grid">
                        <div class="grs-header">
                            <span>Variable</span>
                            <span>Allowed Values</span>
                        </div>
                    </div>

                    <hr>
                    <div>
                        <button onclick="GRS_solve();">SOLVE</button>
                    </div>

                    <div id="GRS_resultsContainer">
                        <pre id="GRS_resultsField"></pre>
                    </div>

                </div> 
                
                <div class="calcbox">
                    <h3>How it Works</h3>
                    <p>Use this solver to get tooth counts on complex geartrains. The multi-equation feature can be useful for gearsets that use clutches to change operating mode, such as a fixed-ring to fixed-carrier planetary system. It can also be used to coordinate multiple speed ratios of different gears, like rotations & orbits in a solar system model.</p>
                    <p><u><strong>All variable names must start with 'Z'.</strong></u> Numbers, letters, and underscores may follow. This solver only looks for <u><strong>integer values</strong></u> of variables.</p>
                    <p>Select equations from the examples shown or type/modify your own equations. Only basic operators are supported.</p>
                    <p>Variable ranges can be defined with <u><strong>hyphens</strong></u> (ex. 12-50), <u><strong>commas</strong></u> (ex. 10,12,14,15), or both (ex. 17-30, 43-50).</p>
                    <p>If the number of possible combinations is small enough, this solver performs an exhaustive search (every combination is tried). Otherwise, it searches randomly over the variable space for a global minimum, then "hillclimbs" in that area for a local optima. For large variable spaces, clicking SOLVE multiple times may give more favorable results.</p>
                    <p>When this solver looks for a solution, it gives each combination of variables a "score" based on the relative error of each equation evaluated at that combination. When multiple equations are used, the total error is the mean sum of squares. If the desired value is 0, absolute error is used.</p>
                    <p>If there is a tie between 2 combinations, the lowest total tooth count is favored.</p>
                </div>
            </div>    
                    


  
        
        </div>

    </main> 

    

    <!-- Common Footer -->
    <?php include_once $_SERVER['DOCUMENT_ROOT']."/footer.php" ?>

</body>
</html>
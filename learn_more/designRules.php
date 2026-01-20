<!DOCTYPE html>
<html lang="en">
<head>
    <?php include $_SERVER['DOCUMENT_ROOT']."/headContent.php" ?>
    <link rel="stylesheet" href="/CSS/information.css">
</head>
<body>

    <!-- Common Header -->
    <?php include $_SERVER['DOCUMENT_ROOT']."/header.php" ?>
    
    <main>
        <div class="centeredDiv">
            <div class="textWall">
                <h2>Design Rules</h2>

                <p>In addition to the following rules, see the <a href="/materials.php">material-specific limits</a>.</p>

                <table class="infoTable">
                    <tr>
                        <td>Profile Cannot Intersect Itself</td>
                        <td class="redText"><b>BAD</b>
                            <svg class="exampleSVG" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid meet" viewBox="-12 -19 24 24">
                                <path d="M 4 0L 4 14L 8 14L 8 12L 3 12L 6 0Z" style="fill:#BBB;stroke:#000;stroke-width:0.08" transform="scale(1, -1)"></path>
                                <path d="M 4 0L 4 14L 8 14L 8 12L 3 12L 6 0Z" style="fill:#BBB;stroke:#000;stroke-width:0.08" transform="scale(-1, -1)"></path>
                                <path d="M 0 -19L 0 5" style="fill:none;stroke:#000;stroke-dasharray:0.16,0.16;stroke-width:0.08"></path>
                                <path d="M -12 0L 12 0" style="fill:none;stroke:#000;stroke-dasharray:0.16,0.16;stroke-width:0.08"></path>
                            </svg>
                        </td>
                        <td class="greenText"><b>GOOD</b>
                            <svg class="exampleSVG" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid meet" viewBox="-12 -19 24 24">
                                <path d="M 4 0L 4 14L 8 14L 8 12L 6 12L 6 0Z" style="fill:#BBB;stroke:#000;stroke-width:0.08" transform="scale(1, -1)"></path>
                                <path d="M 4 0L 4 14L 8 14L 8 12L 6 12L 6 0Z" style="fill:#BBB;stroke:#000;stroke-width:0.08" transform="scale(-1, -1)"></path>
                                <path d="M 0 -19L 0 5" style="fill:none;stroke:#000;stroke-dasharray:0.16,0.16;stroke-width:0.08"></path>
                                <path d="M -12 0L 12 0" style="fill:none;stroke:#000;stroke-dasharray:0.16,0.16;stroke-width:0.08"></path>
                            </svg>
                        </td>
                        <td>Reason: Unrealistic Geometry</td>
                    </tr>
                    <tr>
                        <td>Profile Cannot Have Hollow Sections</td>
                        <td class="redText"><b>BAD</b>
                            <svg class="exampleSVG" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid meet" viewBox="-18.75 -26.25 37.5 37.5">
                                <path d="M3.5 0L3.5 15L12.5 15L12.5 0Z" style="fill:#BBB;stroke:#000;stroke-width:0.125" transform="scale(1, -1)"></path>
                                <path d="M3.5 0L3.5 15L12.5 15L12.5 0Z" style="fill:#BBB;stroke:#000;stroke-width:0.125" transform="scale(-1, -1)"></path>
                                <path d="M6.5 6L6.5 9L9.5 9L9.5 6Z" style="fill:#FFF;stroke:#000;stroke-width:0.125" transform="scale(1, -1)"></path>
                                <path d="M6.5 6L6.5 9L9.5 9L9.5 6Z" style="fill:#FFF;stroke:#000;stroke-width:0.125" transform="scale(-1, -1)"></path>
                                <path d="M 0 -26.25L 0 11.25" style="fill:none;stroke:#000;stroke-dasharray:0.25,0.25;stroke-width:0.125"></path>
                                <path d="M -18.75 0L 18.75 0" style="fill:none;stroke:#000;stroke-dasharray:0.25,0.25;stroke-width:0.125"></path>
                            </svg></td>
                        <td class="greenText"><b>GOOD</b>
                            <svg class="exampleSVG" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid meet" viewBox="-18.75 -26.25 37.5 37.5">
                                <path d="M3.5 0L3.5 15L12.5 15L12.5 0Z" style="fill:#BBB;stroke:#000;stroke-width:0.125" transform="scale(1, -1)"></path>
                                <path d="M3.5 0L3.5 15L12.5 15L12.5 0Z" style="fill:#BBB;stroke:#000;stroke-width:0.125" transform="scale(-1, -1)"></path>
                                <path d="M 0 -26.25L 0 11.25" style="fill:none;stroke:#000;stroke-dasharray:0.25,0.25;stroke-width:0.125"></path>
                                <path d="M -18.75 0L 18.75 0" style="fill:none;stroke:#000;stroke-dasharray:0.25,0.25;stroke-width:0.125"></path>
                            </svg>
                        </td>
                        <td>Reason: Our manufacturing is subtractive only; we cannot machine areas with no access.</td>
                    </tr>
                    <tr>
                        <td>Profile Cannot Cross the Revolution Axis</td>
                        <td class="redText"><b>BAD</b>
                            <svg class="exampleSVG" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid meet" viewBox="-16.5 -24 33 33">
                                <path d="M 3.5 0L -3.5 10L 11 15L 11 0Z" style="fill:#BBB;stroke:#000;stroke-width:0.11" transform="scale(1, -1)"></path>
                                <path d="M 3.5 0L -3.5 10L 11 15L 11 0Z" style="fill:#BBB;stroke:#000;stroke-width:0.11" transform="scale(-1, -1)"></path>
                                <path d="M 0 -24L 0 9" style="fill:none;stroke:#000;stroke-dasharray:0.22,0.22;stroke-width:0.11"></path>
                                <path d="M -16.5 0L 16.5 0" style="fill:none;stroke:#000;stroke-dasharray:0.22,0.22;stroke-width:0.11"></path>
                            </svg>
                        </td>
                        <td class="greenText"><b>GOOD</b>
                            <svg class="exampleSVG" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid meet" viewBox="-18.75 -26.25 37.5 37.5">
                                <path d="M0 0L0 15L12.5 15L12.5 0Z" style="fill:#BBB;stroke:#000;stroke-width:0.125" transform="scale(1, -1)"></path>
                                <path d="M0 0L0 15L12.5 15L12.5 0Z" style="fill:#BBB;stroke:#000;stroke-width:0.125" transform="scale(-1, -1)"></path>
                                <path d="M 0 -26.25L 0 11.25" style="fill:none;stroke:#000;stroke-dasharray:0.25,0.25;stroke-width:0.125"></path>
                                <path d="M -18.75 0L 18.75 0" style="fill:none;stroke:#000;stroke-dasharray:0.25,0.25;stroke-width:0.125"></path>
                            </svg>
                        </td>
                        <td>Reason: Unrealistic Geometry</td>
                    </tr>
                    <tr>
                        <td>Profile Must Enclose an Area</td>
                        <td class="redText"><b>BAD</b>
                            <svg class="exampleSVG" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid meet" viewBox="-11.25 -18.75 22.5 22.5">
                                <path d="M 3.5 0L 5 15Z" style="fill:#BBB;stroke:#000;stroke-width:0.075" transform="scale(1, -1)"></path>
                                <path d="M 3.5 0L 5 15Z" style="fill:#BBB;stroke:#000;stroke-width:0.075" transform="scale(-1, -1)"></path>
                                <path d="M 0 -18.75L 0 3.75" style="fill:none;stroke:#000;stroke-dasharray:0.15,0.15;stroke-width:0.075"></path>
                                <path d="M -11.25 0L 11.25 0" style="fill:none;stroke:#000;stroke-dasharray:0.15,0.15;stroke-width:0.075"></path>
                            </svg>
                        </td>
                        <td class="greenText"><b>GOOD</b>
                            <svg class="exampleSVG" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid meet" viewBox="-18.75 -26.25 37.5 37.5">
                                <path d="M3.5 0L3.5 15L12.5 15L12.5 0Z" style="fill:#BBB;stroke:#000;stroke-width:0.125" transform="scale(1, -1)"></path>
                                <path d="M3.5 0L3.5 15L12.5 15L12.5 0Z" style="fill:#BBB;stroke:#000;stroke-width:0.125" transform="scale(-1, -1)"></path>
                                <path d="M 0 -26.25L 0 11.25" style="fill:none;stroke:#000;stroke-dasharray:0.25,0.25;stroke-width:0.125"></path>
                                <path d="M -18.75 0L 18.75 0" style="fill:none;stroke:#000;stroke-dasharray:0.25,0.25;stroke-width:0.125"></path>
                            </svg>
                        </td>
                        <td>Reason: Unrealistic Geometry</td>
                    </tr>
                    <tr>
                        <td>No Inner Diameter Grooves or Undercuts (this includes backside chamfers)</td>
                        <td class="redText"><b>BAD</b>
                            <svg class="exampleSVG" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid meet" viewBox="-22.5 -30.5 45 45">
                                <path d="M 15 0L 15 16L 0 16L 0 14L 10 14L 10 8L 12 8L 12 3L 10 3L 10 0Z" style="fill:#BBB;stroke:#000;stroke-width:0.15" transform="scale(1, -1)"></path>
                                <path d="M 15 0L 15 16L 0 16L 0 14L 10 14L 10 8L 12 8L 12 3L 10 3L 10 0Z" style="fill:#BBB;stroke:#000;stroke-width:0.15" transform="scale(-1, -1)"></path>
                                <path d="M 0 -30.5L 0 14.5" style="fill:none;stroke:#000;stroke-dasharray:0.3,0.3;stroke-width:0.15"></path>
                                <path d="M -22.5 0L 22.5 0" style="fill:none;stroke:#000;stroke-dasharray:0.3,0.3;stroke-width:0.15"></path>
                            </svg>
                        </td>
                        <td class="greenText"><b>GOOD</b>
                            <svg class="exampleSVG" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid meet" viewBox="-22.5 -30.5 45 45">
                                <path d="M 15 0L 15 16L 0 16L 0 14L 10 14L 10 0Z" style="fill:#BBB;stroke:#000;stroke-width:0.15" transform="scale(1, -1)"></path>
                                <path d="M 15 0L 15 16L 0 16L 0 14L 10 14L 10 0Z" style="fill:#BBB;stroke:#000;stroke-width:0.15" transform="scale(-1, -1)"></path>
                                <path d="M 0 -30.5L 0 14.5" style="fill:none;stroke:#000;stroke-dasharray:0.3,0.3;stroke-width:0.15"></path>
                                <path d="M -22.5 0L 22.5 0" style="fill:none;stroke:#000;stroke-dasharray:0.3,0.3;stroke-width:0.15"></path>
                            </svg>
                        </td>
                        <td>Reason: Requires specialized tooling and not yet automated.</td>
                    </tr>
                    <tr>
                        <td>No Face Grooves</td>
                        <td class="redText"><b>BAD</b>
                            <svg class="exampleSVG" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid meet" viewBox="-18 -24 36 36">
                                <path d="M 3.175 1L 4.175 0L 6 0L 6 2L 10 2L 10 0L 12 0L 12 6L 9 6L 9 12L 3.175 12Z" style="fill:#BBB;stroke:#000;stroke-width:0.12" transform="scale(1, -1)"></path>
                                <path d="M 3.175 1L 4.175 0L 6 0L 6 2L 10 2L 10 0L 12 0L 12 6L 9 6L 9 12L 3.175 12Z" style="fill:#BBB;stroke:#000;stroke-width:0.12" transform="scale(-1, -1)"></path>
                                <path d="M 0 -24L 0 12" style="fill:none;stroke:#000;stroke-dasharray:0.24,0.24;stroke-width:0.12"></path>
                                <path d="M -18 0L 18 0" style="fill:none;stroke:#000;stroke-dasharray:0.24,0.24;stroke-width:0.12"></path>
                            </svg>
                        </td>
                        <td class="greenText"><b>GOOD</b>
                            <svg class="exampleSVG" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid meet" viewBox="-18 -24 36 36">
                                <path d="M 3.175 1L 4.175 0L 12 0L 12 6L 9 6L 9 12L 3.175 12Z" style="fill:#BBB;stroke:#000;stroke-width:0.12" transform="scale(1, -1)"></path>
                                <path d="M 3.175 1L 4.175 0L 12 0L 12 6L 9 6L 9 12L 3.175 12Z" style="fill:#BBB;stroke:#000;stroke-width:0.12" transform="scale(-1, -1)"></path>
                                <path d="M 0 -24L 0 12" style="fill:none;stroke:#000;stroke-dasharray:0.24,0.24;stroke-width:0.12"></path>
                                <path d="M -18 0L 18 0" style="fill:none;stroke:#000;stroke-dasharray:0.24,0.24;stroke-width:0.12"></path>
                            </svg>
                        </td>
                        <td>Reason: Not yet automated.</td>
                    </tr>
                    <tr>
                        <td>No Overhangs on the Outer Surface</td>
                        <td class="redText"><b>BAD</b>
                            <svg class="exampleSVG" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid meet" viewBox="-26.25 -36.25 52.5 52.5">
                                <path d="M 4 0L 4 20L 8 20L 8 14L 10 14L 10 12L 15 12L 15 14L 17.5 14L 17.5 6L 8 6L 8 0Z" style="fill:#BBB;stroke:#000;stroke-width:0.175" transform="scale(1, -1)"></path>
                                <path d="M 4 0L 4 20L 8 20L 8 14L 10 14L 10 12L 15 12L 15 14L 17.5 14L 17.5 6L 8 6L 8 0Z" style="fill:#BBB;stroke:#000;stroke-width:0.175" transform="scale(-1, -1)"></path>
                                <path d="M 0 -36.25L 0 16.25" style="fill:none;stroke:#000;stroke-dasharray:0.35,0.35;stroke-width:0.175"></path>
                                <path d="M -26.25 0L 26.25 0" style="fill:none;stroke:#000;stroke-dasharray:0.35,0.35;stroke-width:0.175"></path>
                            </svg>
                        </td>
                        <td class="greenText"><b>GOOD</b>
                            <svg class="exampleSVG" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid meet" viewBox="-26.25 -36.25 52.5 52.5">
                                <path d="M 4 0L 4 20L 8 20L 8 14L 17.5 14L 17.5 6L 8 6L 8 0Z" style="fill:#BBB;stroke:#000;stroke-width:0.175" transform="scale(1, -1)"></path>
                                <path d="M 4 0L 4 20L 8 20L 8 14L 17.5 14L 17.5 6L 8 6L 8 0Z" style="fill:#BBB;stroke:#000;stroke-width:0.175" transform="scale(-1, -1)"></path>
                                <path d="M 0 -36.25L 0 16.25" style="fill:none;stroke:#000;stroke-dasharray:0.35,0.35;stroke-width:0.175"></path>
                                <path d="M -26.25 0L 26.25 0" style="fill:none;stroke:#000;stroke-dasharray:0.35,0.35;stroke-width:0.175"></path>
                            </svg>
                        </td>
                        <td>Reason: Not yet automated. Some overhang designs are impossible to reach.</td>
                    </tr>
                    <tr>
                        <td>No Blind Cone Points</td>
                        <td class="redText"><b>BAD</b>
                            <svg class="exampleSVG" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid meet" viewBox="-16.5 -24 33 33">
                                <path d="M 0 0L 0 5L 3.5 15L 11 15L 11 0Z" style="fill:#BBB;stroke:#000;stroke-width:0.11" transform="scale(1, -1)"></path>
                                <path d="M 0 0L 0 5L 3.5 15L 11 15L 11 0Z" style="fill:#BBB;stroke:#000;stroke-width:0.11" transform="scale(-1, -1)"></path>
                                <path d="M 0 -24L 0 9" style="fill:none;stroke:#000;stroke-dasharray:0.22,0.22;stroke-width:0.11"></path>
                                <path d="M -16.5 0L 16.5 0" style="fill:none;stroke:#000;stroke-dasharray:0.22,0.22;stroke-width:0.11"></path>
                            </svg>
                        </td>
                        <td class="greenText"><b>GOOD</b>
                            <svg class="exampleSVG" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid meet" viewBox="-16.5 -24 33 33">
                                <path d="M 2 0L 2 5L 5.5 15L 11 15L 11 0Z" style="fill:#BBB;stroke:#000;stroke-width:0.11" transform="scale(1, -1)"></path>
                                <path d="M 2 0L 2 5L 5.5 15L 11 15L 11 0Z" style="fill:#BBB;stroke:#000;stroke-width:0.11" transform="scale(-1, -1)"></path>
                                <path d="M 0 -24L 0 9" style="fill:none;stroke:#000;stroke-dasharray:0.22,0.22;stroke-width:0.11"></path>
                                <path d="M -16.5 0L 16.5 0" style="fill:none;stroke:#000;stroke-dasharray:0.22,0.22;stroke-width:0.11"></path>
                            </svg>
                        </td>
                        <td>Reason: Each unique cone angle would require a custom tool. </td>
                    </tr>
                </table>

            </div>
        </div>
    </main>

    <!-- Common Footer -->
    <?php include_once $_SERVER['DOCUMENT_ROOT']."/footer.php" ?>
    
</body>
</html>
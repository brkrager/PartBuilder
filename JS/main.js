


function fillShaftTorqueMaterialsDropdown() {

    var materialTable = document.getElementById("STC_materialTable");
    var materialSelect = document.getElementById("STC_Material");

    //clear existing options
    var i, L = materialSelect.options.length - 1;
    for(i = L; i >= 0; i--) {
      materialSelect.remove(i);
    }

    //fill in new options
    var rows = materialTable.getElementsByTagName("tr");
    for(i = 1; i < rows.length; i++) {
        var cells = rows[i].getElementsByTagName("td");
        var opt = document.createElement('option');
        opt.value = i;
        opt.innerHTML = cells[1].innerHTML;
        materialSelect.appendChild(opt);
    }

    materialSelect.value = 1;
    
}

function getRowFromTable(table, searchColumn, searchValue) {
    
    var rows = table.getElementsByTagName("tr");
    var done = false;
    var i = 1;
    while (!done) {
        var cells = rows[i].getElementsByTagName("td");
        if (cells[searchColumn].innerHTML == searchValue) {
            done = true;
        } else {
            i++;
            if(i >= rows.length) {
                return null;
            }
        }
    }
    return rows[i].getElementsByTagName("td");
}

/************************** Gear Ratio Solver ******************************/

const gearsetOptions = [
  { text: 'Planetary Gearset', imageSrc: '/resources/diagrams/planetary.png', userType: 'all' },
  { text: 'Planetary 3K', imageSrc: '/resources/diagrams/planetary3k.png', userType: 'all' },
  { text: '4-gear system with idler 1-2', imageSrc: '/resources/diagrams/4idler12.png', userType: 'all' },
  { text: '4-gear system with idler 3-4', imageSrc: '/resources/diagrams/4idler34.png', userType: 'all' },
  { text: '6-gear system', imageSrc: '', userType: 'super' }
];

function GRS_onload() {
    GRS_selectGearset('Planetary Gearset');
    GRS_useEquation("ωS / ωC","1 + (ZR / ZS)", 4);
}

function GRS_createDropdown(superuser=false) {
  var existing = document.getElementById('GRS_dropdown');
  if (existing) {
    existing.remove(); // Toggle dropdown
    return;
  }

  var container = document.getElementById('GRS_selectContainer');
  if (!container) { return; }
  var dropdown = document.createElement('ul');
  dropdown.className = 'image-dropdown';
  dropdown.id = 'GRS_dropdown';

  gearsetOptions.forEach(option => { 
    if(superuser || (option.userType == 'all')) {
        var li = document.createElement('li');
        li.setAttribute('onclick', 'GRS_selectGearset("'+option.text+'");');
        
        var img = document.createElement('img');
        img.src = option.imageSrc;
        img.alt = option.text;

        var span = document.createElement('span');
        span.textContent = option.text;

        li.appendChild(img);
        li.appendChild(span);
        dropdown.appendChild(li);
    }
  });

  container.appendChild(dropdown);

  // Close dropdown on outside click
  document.addEventListener('click', GRS_dropdown_handleOutsideClick);
}

function GRS_dropdown_handleOutsideClick(e) {
  var dropdown = document.getElementById('GRS_dropdown');
  var button = document.getElementById('GRS_select');
  if (dropdown && !dropdown.contains(e.target) && e.target !== button) {
    dropdown.remove();
    document.removeEventListener('click', GRS_dropdown_handleOutsideClick);
  }
}

function GRS_selectGearset(gearset) {
    //remove previous content
    var infoDiv = document.getElementById('GRS_gearsetInfo');
    while (infoDiv.firstChild) {
        infoDiv.removeChild(infoDiv.lastChild);
    }

    //put text in
    var select = document.getElementById('GRS_select');
    select.innerHTML = gearset;

    $toolTipText = "";

    switch(gearset) {
        case "Planetary Gearset":
            var img1 = document.createElement('img'); img1.src = "/resources/diagrams/planetary labelled.png"; img1.className="calcbox-img"; infoDiv.appendChild(img1);
            var p0 = document.createElement('p'); p0.innerHTML = "\\(\\omega\\) = angular velocity <br>\\(Z\\) = number of teeth<br>"; infoDiv.appendChild(p0);

            createEquationWithUseButton(infoDiv, "\\(\\omega_R = 0\\) (Ring Stationary)", "\\[{\\omega_S \\over \\omega_C} = 1+{Z_R \\over Z_S}\\]", $toolTipText, 'GRS_useEquation("ωS / ωC","1 + (ZR / ZS)", 4.0);');
            createEquationWithUseButton(infoDiv, "\\(\\omega_C = 0\\) (Carrier Stationary)", "\\[{\\omega_S \\over \\omega_R} = -{Z_R \\over Z_S}\\]", $toolTipText, 'GRS_useEquation("ωS / ωR","- ZR / ZS", -3.0);');
            createEquationWithUseButton(infoDiv, "\\(\\omega_S = 0\\) (Sun Stationary)", "\\[{\\omega_R \\over \\omega_C} = 1+{Z_S \\over Z_R}\\]", $toolTipText, 'GRS_useEquation("ωR / ωC","1 + (ZS / ZR)", 1.5);');
            createEquationWithUseButton(infoDiv, "Geometry Requirement", "\\[{Z_R - Z_S \\over 2} - Z_P = 0\\]", 
                "Planet gears often have 0.5 to 1 less teeth than this equation would recommend. This adds assembly clearance and backlash. To solve for this condition, enter 0.5 or 1 in 'Desired Value' when using this equation.", 
                'GRS_useEquation("clrnc_P","(ZR - ZS) / 2 - ZP", 0);');

            var img2 = document.createElement('img'); img2.src = "/resources/diagrams/planetary top.png"; img2.className="calcbox-img"; infoDiv.appendChild(img2);

            var intro = document.createElement('p'); 
            intro.innerHTML = "The planetary gearset is one of the most common carrier-based gearsets. It consists of a Sun (S) gear, 3 or more Planet (P) gears, an internal Ring (R) gear, and a planet Carrier (C). Its ratios are determined by the Willis Equation: \\[\\omega_P Z_P = \\omega_C (Z_P + Z_S) - \\omega_S Z_S\\]";
            intro.innerHTML += "Typically, the planet gears are treated as idlers, so we can rearrange the Willis Equation to show only the relationship between the Sun, Ring, and Carrier: \\[\\omega_R Z_R = \\omega_C (Z_R + Z_S) - \\omega_S Z_S\\]";
            intro.innerHTML += "This equation can be solved for the ratios above.";
            infoDiv.appendChild(intro);
            break;
        case "Planetary 3K":
            var img1 = document.createElement('img'); img1.src = "/resources/diagrams/planetary3k labelled.png"; img1.className="calcbox-img"; infoDiv.appendChild(img1);
            var p0 = document.createElement('p'); p0.innerHTML = "\\(\\omega\\) = angular velocity <br>\\(Z\\) = number of teeth<br>"; infoDiv.appendChild(p0);

            createEquationWithUseButton(infoDiv, "\\(\\omega_{R1} = 0\\) (R1 Stationary, S1=input, R2=output)", "\\[{\\omega_{S1} \\over \\omega_{R2}} = {Z_{R2} (Z_{S1} Z_{S1} - Z_{R1} Z_{R1}) \\over Z_{S1} (Z_{S1} Z_{R2} - Z_{R1} Z_{S2})}\\]",
                 "This configuration does not need a physical S2, but its theoretical tooth count is still relevant for the math.",
                  'GRS_useEquation("ωS1 / ωR2","(ZR2*(ZS1*ZS1-ZR1*ZR1))/(ZS1*(ZS1*ZR2-ZR1*ZS2))", 10.0);');
            createEquationWithUseButton(infoDiv, "\\(\\omega_{R1} = 0\\) (R1 Stationary, S1=input, S2=output)", "\\[{\\omega_{S1} \\over \\omega_{S2}} = {Z_{S2} (Z_{S1} Z_{S1} - Z_{R1} Z_{R1}) \\over Z_{S1} (Z_{S1} Z_{S2} - Z_{R1} Z_{R2})}\\]",
                 "This configuration does not need a physical R2, but its theoretical tooth count is still relevant for the math.",
                  'GRS_useEquation("ωS1 / ωS2","(ZS2*(ZS1*ZS1-ZR1*ZR1))/(ZS1*(ZS1*ZS2-ZR1*ZR2))", 10.0);');
            createEquationWithUseButton(infoDiv, "\\(\\omega_{R1} = 0\\) (R1 Stationary, Carrier=input, R2=output)", "\\[{\\omega_{C} \\over \\omega_{R2}} = {Z_{R1} Z_{R2} - Z_{S1} Z_{R2} \\over Z_{R1} Z_{S2} - Z_{S1} Z_{R2}}\\]",
                 "This configuration does not need a physical S1 or S2, but their theoretical tooth counts are still relevant for the math.",
                  'GRS_useEquation("ωC / ωR2","(ZR1*ZR2-ZS1*ZR2)/(ZR1*ZS2-ZS1*ZR2)", 10.0);');
            createEquationWithUseButton(infoDiv, "\\(\\omega_{R1} = 0\\) (R1 Stationary, Carrier=input, S2=output)", "\\[{\\omega_{C} \\over \\omega_{S2}} = { 2 Z_{S2} (Z_{R1} - Z_{S1}) \\over Z_{R1} Z_{R2} + Z_{R1} Z_{S2} - Z_{S1} Z_{R2} + Z_{S1} Z_{S2}}\\]",
                 "This configuration does not need a physical S1 or R2, but their theoretical tooth counts are still relevant for the math.",
                  'GRS_useEquation("ωC / ωS2","(2*ZS2*(ZR1-ZS1))/(ZR1*ZR2+ZR1*ZS2-ZS1*ZR2+ZS1*ZS2)", 0.5);');


            createEquationWithUseButton(infoDiv, "Geometry Requirements", "\\[{Z_{R1} - Z_{S1} \\over 2} - Z_{P1} = 0\\]", $toolTipText, 'GRS_useEquation("geo_P1","(ZR1 - ZS1) / 2 - ZP1", 0);');
            createEquationWithUseButton(infoDiv, "", "\\[{Z_{R2} - Z_{S2} \\over 2} - Z_{P2} = 0\\]", $toolTipText, 'GRS_useEquation("geo_P2","(ZR2 - ZS2) / 2 - ZP2", 0);');
            createEquationWithUseButton(infoDiv, "", "\\[Z_{S2} + Z_{P2} - Z_{S1} - Z_{P1} = 0\\]", 
                "This rule can be modified if the 2 layers are made with different modules/DP or helix angles. In that case, the pitch diameters must follow this rule, rather than the numbers of teeth.", 
                'GRS_useEquation("geo_carrier","ZS2 + ZP2 - ZS1 - ZP1", 0);');


            var img2 = document.createElement('img'); img2.src = "/resources/diagrams/planetary3k cross.png"; img2.className="calcbox-img"; infoDiv.appendChild(img2);

            var intro = document.createElement('p'); 
            intro.innerHTML = "The split-ring 2-stage epicyclic gearset, often called a '3K' planetary gearset, is one of the most compact speed reducers/increasers that does not use eccentric or flexible elements. It consists of 2 planetary gearsets, with the planet gears of both sets bound so they rotate together. This results in gear ratios that can go into the hundreds. <br><br>Its ratios are derived from the Willis Equation: \\[\\omega_P Z_P = \\omega_C (Z_P + Z_S) - \\omega_S Z_S\\]";
            intro.innerHTML += "Typically, the planet gears are treated as idlers, so we can rearrange the Willis Equation to show only the relationship between the Sun, Ring, and Carrier: \\[\\omega_R Z_R = \\omega_C (Z_R + Z_S) - \\omega_S Z_S\\]";
            intro.innerHTML += "Depending on the configuration, this gearset can still operate even without one of the ring gears or one or both of the sun gears. However, the design and assembly of these gearboxes is not trivial. Each of the compound planets will likely need a unique 'clocking' between the 1st and 2nd stage. Additionally, assembly orientation for the planets is critical. One misaligned tooth can cause friction, wear, and inefficiencies.";
            intro.innerHTML += "<br><br>Geometry requirements not covered in these equations: even planet distribution, interference between neighboring planet addendum circles, involute interference."
            infoDiv.appendChild(intro);
            break;
        case "4-gear system with idler 1-2":
            var img1 = document.createElement('img'); img1.src = "/resources/diagrams/4idler12 labelled.png"; img1.className="calcbox-img"; infoDiv.appendChild(img1);
            var p0 = document.createElement('p'); p0.innerHTML = "\\(\\omega\\) = angular velocity <br>\\(Z\\) = number of teeth<br>"; infoDiv.appendChild(p0);

            createEquationWithUseButton(infoDiv, "\\(\\omega_4 = 0\\) (Gear 4 Stationary)", "\\[{\\omega_1 \\over \\omega_C} = 1+{Z_2 Z_4 \\over Z_1 Z_3}\\]", $toolTipText, 'GRS_useEquation("ω1 / ωC","1+((Z2*Z4)/(Z1*Z3))", 3);');
            createEquationWithUseButton(infoDiv, "", "\\[{\\omega_2 \\over \\omega_C} = {\\omega_3 \\over \\omega_C} = 1+{Z_4 \\over Z_3}\\]", $toolTipText, 'GRS_useEquation("ω2 / ωC","1+(Z4/Z3)", 1.5);');
            createEquationWithUseButton(infoDiv, "\\(\\omega_1 = 0\\) (Gear 1 Stationary)", "\\[{\\omega_4 \\over \\omega_C} = 1+{Z_1 Z_3 \\over Z_2 Z_4}\\]", $toolTipText, 'GRS_useEquation("ω4 / ωC","1+((Z1*Z3)/(Z2*Z4))", 3);');
            createEquationWithUseButton(infoDiv, "", "\\[{\\omega_2 \\over \\omega_C} = {\\omega_3 \\over \\omega_C} = 1-{Z_1 \\over Z_2}\\]", $toolTipText, 'GRS_useEquation("ω2 / ωC","1-(Z1/Z2)", 0.5);');
            createEquationWithUseButton(infoDiv, "\\(\\omega_C = 0\\) (Carrier Stationary)", "\\[{\\omega_1 \\over \\omega_4} = -{Z_2 Z_4 \\over Z_1 Z_3}\\]", $toolTipText, 'GRS_useEquation("ω1 / ω4","-(Z2*Z4)/(Z1*Z3)", -2);');
            createEquationWithUseButton(infoDiv, "", "\\[{\\omega_2 \\over \\omega_4} = {\\omega_3 \\over \\omega_4} = -{Z_4 \\over Z_3}\\]", $toolTipText, 'GRS_useEquation("ω2 / ω4","-Z4/Z3", -1.5);');

            var img2 = document.createElement('img'); img2.src = "/resources/diagrams/4idler12 cross.png"; img2.className="calcbox-img"; infoDiv.appendChild(img2);

            var intro = document.createElement('p'); 
            intro.innerHTML = "This is one of the simplest carrier-based gear trains. It is useful for timing an object that must have a rotational motion around its own axis (gear 2&3) and orbital motion around a central axis (gear 1&4), such as in an orrery. For example, the motion of the planet Mercury can be modelled with Z1=22, Z2=85, Z3=76, and Z4=38.";
            intro.innerHTML += "<br><br>Gears 2 and 3 are connected to the same shaft and rotate the same. Gears 1 and 4 can rotate independently but are on the same axis. The behavior of this gearset can be described by: \\[\\omega_C = {\\omega_1 Z_1 Z_3 + \\omega_4 Z_2 Z_4 \\over Z_1 Z_3 + Z_2 Z_4}\\] \\[\\omega_2 = \\omega_3 = \\omega_C (1 - {Z_1 \\over Z_2}) + \\omega_1 ({Z_1 \\over Z_2})\\]";
            intro.innerHTML += "This equation can be solved for the ratios above. Note that the carrier velocity is always between the velocities of Gear 1 and Gear 4; the carrier can never move slower or faster than the range bound by these speeds.";
            intro.innerHTML += "<br><br>The idler is included to fix the spacing problem when Gears 1 and 2 are smaller than Gears 3 and 4. The idler can have any number of teeth that makes sense with the geometry. It does not need to be in-line with the rest of the gears.";
            intro.innerHTML += "<br><br>\\(\\omega_2\\) and \\(\\omega_3\\) are sidereal - they consider the number of turns as observed from a fixed reference point.";
            infoDiv.appendChild(intro);
            break;
        case "4-gear system with idler 3-4":
            var img1 = document.createElement('img'); img1.src = "/resources/diagrams/4idler34 labelled.png"; img1.className="calcbox-img"; infoDiv.appendChild(img1);
            var p0 = document.createElement('p'); p0.innerHTML = "\\(\\omega\\) = angular velocity <br>\\(Z\\) = number of teeth<br>"; infoDiv.appendChild(p0);

            createEquationWithUseButton(infoDiv, "\\(\\omega_4 = 0\\) (Gear 4 Stationary)", "\\[{\\omega_1 \\over \\omega_C} = 1+{Z_2 Z_4 \\over Z_1 Z_3}\\]", $toolTipText, 'GRS_useEquation("ω1 / ωC","1+((Z2*Z4)/(Z1*Z3))", 7.5);');
            createEquationWithUseButton(infoDiv, "", "\\[{\\omega_2 \\over \\omega_C} = {\\omega_3 \\over \\omega_C} = 1-{Z_4 \\over Z_3}\\]", $toolTipText, 'GRS_useEquation("ω2 / ωC","1-(Z4/Z3)", -0.9);');
            createEquationWithUseButton(infoDiv, "\\(\\omega_1 = 0\\) (Gear 1 Stationary)", "\\[{\\omega_4 \\over \\omega_C} = 1+{Z_1 Z_3 \\over Z_2 Z_4}\\]", $toolTipText, 'GRS_useEquation("ω4 / ωC","1+((Z1*Z3)/(Z2*Z4))", 7.5);');
            createEquationWithUseButton(infoDiv, "", "\\[{\\omega_2 \\over \\omega_C} = {\\omega_3 \\over \\omega_C} = 1+{Z_1 \\over Z_2}\\]", $toolTipText, 'GRS_useEquation("ω2 / ωC","1+(Z1/Z2)", 2);');
            createEquationWithUseButton(infoDiv, "\\(\\omega_C = 0\\) (Carrier Stationary)", "\\[{\\omega_1 \\over \\omega_4} = -{Z_2 Z_4 \\over Z_1 Z_3}\\]", $toolTipText, 'GRS_useEquation("ω1 / ω4","-(Z2*Z4)/(Z1*Z3)", -2);');
            createEquationWithUseButton(infoDiv, "", "\\[{\\omega_2 \\over \\omega_4} = {\\omega_3 \\over \\omega_4} = {Z_4 \\over Z_3}\\]", $toolTipText, 'GRS_useEquation("ω2 / ω4","Z4/Z3", 1.5);');

            var img2 = document.createElement('img'); img2.src = "/resources/diagrams/4idler34 cross.png"; img2.className="calcbox-img"; infoDiv.appendChild(img2);

            var intro = document.createElement('p'); 
            intro.innerHTML = "This geartrain is useful for timing an object that must have a rotational motion around its own axis (gear 2&3) and orbital motion around a central axis (gear 1&4), such as in an orrery. It is very similar to the '4-gear system with idler 1-2', but gear 2&3 can spin in the opposite direction. This is perfect for modelling the motion of the planet Venus since its rotation is in the opposite direction of its orbit. Venus can be modelled with Z1=44, Z2=35, Z3=22, and Z4=43.";
            intro.innerHTML += "<br><br>Gears 2 and 3 are connected to the same shaft and rotate the same. Gears 1 and 4 can rotate independently but are on the same axis. The behavior of this gearset can be described by: \\[\\omega_C = {\\omega_1 Z_1 Z_3 + \\omega_4 Z_2 Z_4 \\over Z_1 Z_3 + Z_2 Z_4}\\] \\[\\omega_2 = \\omega_3 = \\omega_C (1 + {Z_1 \\over Z_2}) - \\omega_1 ({Z_1 \\over Z_2})\\]";
            intro.innerHTML += "This equation can be solved for the ratios above. Note that the carrier velocity is always between the velocities of Gear 1 and Gear 4; the carrier can never move slower or faster than the range bound by these speeds.";
            intro.innerHTML += "<br><br>The idler is included to fix the spacing problem when Gears 3 and 4 are smaller than Gears 1 and 2. The idler can have any number of teeth that makes sense with the geometry. It does not need to be in-line with the rest of the gears.";
            intro.innerHTML += "<br><br>\\(\\omega_2\\) and \\(\\omega_3\\) are sidereal - they consider the number of turns as observed from a fixed reference point.";
            infoDiv.appendChild(intro);
            break;
        case "6-gear system":
            //var img1 = document.createElement('img'); img1.src = "/resources/diagrams/4idler34 labelled.png"; img1.className="calcbox-img"; infoDiv.appendChild(img1);
            var p0 = document.createElement('p'); p0.innerHTML = "\\(\\omega\\) = angular velocity <br>\\(Z\\) = number of teeth<br>"; infoDiv.appendChild(p0);

            createEquationWithUseButton(infoDiv, "\\(\\omega_6 = 0\\) (Gear 6 Stationary)", "\\[{\\omega_1 \\over \\omega_C} = 1+{Z_2 Z_4 Z_6 \\over Z_1 Z_3 Z_5}\\]", $toolTipText, 'GRS_useEquation("ω1 / ωC","1+((Z2*Z4*Z6)/(Z1*Z3*Z5))", 7.5);');
            createEquationWithUseButton(infoDiv, "", "\\[{\\omega_2 \\over \\omega_C} = {\\omega_3 \\over \\omega_C} = 1-{Z_4 Z_6 \\over Z_3 Z_5}\\]", $toolTipText, 'GRS_useEquation("ω2 / ωC","1-((Z4*Z6)/(Z3*Z5))", -0.9);');
            createEquationWithUseButton(infoDiv, "", "\\[{\\omega_4 \\over \\omega_C} = {\\omega_5 \\over \\omega_C} = 1+{Z_6 \\over Z_5}\\]", $toolTipText, 'GRS_useEquation("ω4 / ωC","1+(Z6/Z5)", 2);');

            createEquationWithUseButton(infoDiv, "\\(\\omega_1 = 0\\) (Gear 1 Stationary)", "\\[{\\omega_6 \\over \\omega_C} = 1+{Z_1 Z_3 Z_5 \\over Z_2 Z_4 Z_6}\\]", $toolTipText, 'GRS_useEquation("ω6 / ωC","1+((Z1*Z3*Z5)/(Z2*Z4*Z6))", 7.5);');
            createEquationWithUseButton(infoDiv, "", "\\[{\\omega_2 \\over \\omega_C} = {\\omega_3 \\over \\omega_C} = 1+{Z_1 \\over Z_2}\\]", $toolTipText, 'GRS_useEquation("ω2 / ωC","1+(Z1/Z2)", 2);');
            createEquationWithUseButton(infoDiv, "", "\\[{\\omega_4 \\over \\omega_C} = {\\omega_5 \\over \\omega_C} = 1-{Z_1 Z_3 \\over Z_2 Z_4}\\]", $toolTipText, 'GRS_useEquation("ω4 / ωC","1-((Z1*Z3)/(Z2*Z4))", -0.9);');

            createEquationWithUseButton(infoDiv, "\\(\\omega_C = 0\\) (Carrier Stationary)", "\\[{\\omega_1 \\over \\omega_6} = -{Z_2 Z_4 Z_6 \\over Z_1 Z_3 Z_5}\\]", $toolTipText, 'GRS_useEquation("ω1 / ω6","-(Z2*Z4*Z6)/(Z1*Z3*Z5)", -2);');
            createEquationWithUseButton(infoDiv, "", "\\[{\\omega_2 \\over \\omega_6} = {\\omega_3 \\over \\omega_6} = {Z_4 Z_6 \\over Z_3 Z_5}\\]", $toolTipText, 'GRS_useEquation("ω2 / ω6","(Z4*Z6)/(Z3*Z5)", 1.5);');
            createEquationWithUseButton(infoDiv, "", "\\[{\\omega_4 \\over \\omega_6} = {\\omega_5 \\over \\omega_6} = -{Z_6 \\over Z_5}\\]", $toolTipText, 'GRS_useEquation("ω4 / ω6","-Z6/Z5", -1.5);');

            //var img2 = document.createElement('img'); img2.src = "/resources/diagrams/4idler34 cross.png"; img2.className="calcbox-img"; infoDiv.appendChild(img2);

            var intro = document.createElement('p'); 
            intro.innerHTML = "This geartrain is similar to the 4-gear carrier systems, but with more ratio range and flexibility.";
            intro.innerHTML += "<br><br>Gears 2 and 3 are connected to the same shaft and rotate the same (compound gears). Gears 4 and 5 are also compound. Gears 1 and 6 can rotate independently but are on the same axis. The behavior of this gearset can be described by: \\[\\omega_C = {\\omega_1 Z_1 Z_3 Z_5 + \\omega_6 Z_2 Z_4 Z_6\\over Z_1 Z_3 Z_5 + Z_2 Z_4 Z_6}\\] \\[\\omega_2 = \\omega_3 = \\omega_C (1 + {Z_1 \\over Z_2}) - \\omega_1 ({Z_1 \\over Z_2})\\] \\[\\omega_4 = \\omega_5 = \\omega_C (1 + {Z_6 \\over Z_5}) - \\omega_6 ({Z_6 \\over Z_5})\\]";
            intro.innerHTML += "This equation can be solved for the ratios above. Note that the carrier velocity is always between the velocities of Gear 1 and Gear 6; the carrier can never move slower or faster than the range bound by these speeds.";
            intro.innerHTML += "<br><br>The 3 axes on which gear 1&6, 2&3, and 4&5 rotate do not need to be in-line.";
            intro.innerHTML += "<br><br>\\(\\omega_2\\) through \\(\\omega_5\\) are sidereal - they consider the number of turns as observed from a fixed reference point.";
            infoDiv.appendChild(intro);
            break;
    }

    //collapse dropdown
    var dropdown = document.getElementById('GRS_dropdown');
    if (dropdown) {
        dropdown.remove();
        document.removeEventListener('click', GRS_dropdown_handleOutsideClick);
    }

    MathJax.typeset();  //needed for displaying equations
}

function GRS_addEquation() {
    const container = document.getElementById('GRS_equationSection');
    const currentRows = container.querySelectorAll('.grs-row').length;

    if (currentRows >= 4) {
        return container.querySelectorAll('.grs-row')[3]; // Stop adding when max rows reached
    }

    const row = document.createElement('div');
    row.className = "grs-row";

    const label = document.createElement('input');
    label.type = 'text';
    label.placeholder = "ratio";
    row.appendChild(label);

    const eq1 = document.createElement('span'); eq1.innerHTML = '='; row.appendChild(eq1);

    const equation = document.createElement('input');
    equation.type = 'text';
    equation.placeholder = "Z1 / Z1";
    equation.setAttribute("onchange", "GRS_listVariables();");
    row.appendChild(equation);

    const eq2 = document.createElement('span'); eq2.innerHTML = '='; row.appendChild(eq2);

    const value = document.createElement('input');
    value.type = 'text';
    value.value = "1.0";
    row.appendChild(value);

    //if(currentRows > 0) {
        const del = document.createElement('button');
        del.type = "button";
        del.className = "trash-btn";
        const trash = document.createElement('img');
        trash.src = "/resources/symbols/trash-can.svg";
        trash.alt = "delete";
        trash.className = "trash-img";
        del.appendChild(trash);
        del.onclick = function(){ row.remove(); GRS_listVariables(); };
        row.appendChild(del);
    //} else {
    //    const ph = document.createElement('span'); row.appendChild(ph);
    //}

    container.appendChild(row);
    GRS_listVariables();
    return row;
}

function GRS_useEquation(labelString, equationString, desiredValue = 1.0) {

    //check for empty equations - use that first
    const container = document.getElementById('GRS_equationSection');
    const rows = container.querySelectorAll('.grs-row');
    var rowToWrite = null;
    rows.forEach((row) => {
        const fields = row.querySelectorAll('input');
        if(fields[1].value.trim() === "") {
            rowToWrite = row;
        }
    });
    
    if(rowToWrite === null) {
        //create a new row
        rowToWrite = GRS_addEquation();
    }

    const inputFields = rowToWrite.querySelectorAll('input');
    inputFields[0].value=labelString;
    inputFields[1].value=equationString;
    inputFields[2].value=desiredValue;
    GRS_listVariables();
}

function GRS_extractEquations() {
    const container = document.getElementById('GRS_equationSection');
    const rows = container.querySelectorAll('.grs-row');
    const equations = [];
    rows.forEach((row) => {
        const fields = row.querySelectorAll('input');
        equations.push(fields[1].value);
    });
    return equations;
}

function GRS_extractEquationRatios() {
    const container = document.getElementById('GRS_equationSection');
    const rows = container.querySelectorAll('.grs-row');
    const eqRatios = [];
    rows.forEach((row) => {
        const fields = row.querySelectorAll('input');
        if(fields[1].value.trim() != "") {
            eqRatios.push([fields[0].value, fields[1].value, fields[2].value]);
        }
    });
    return eqRatios;
}

function GRS_extractVariables(equations) {
  const varRegex = /\bZ[a-zA-Z0-9_]*\b/g;
  const vars = new Set();

  for (const eq of equations) {
    const matches = eq.match(varRegex);
    if (matches) {
      matches.forEach(m => vars.add(m));
    }
  }
  return vars;
}

function GRS_extractVariableRanges() {
    const container = document.getElementById('GRS_variableSection');
    const rows = container.querySelectorAll('.grs-row');
    const varRanges = [];
    rows.forEach((row) => {
        const spans = row.querySelectorAll('span');
        const fields = row.querySelectorAll('input');
        varRanges.push([spans[0].innerText.trim(), fields[0].value]);
    });
    return varRanges;
}

function GRS_listVariables() {
    const equations = GRS_extractEquations();
    const vars = GRS_extractVariables(equations);
    GRS_updateVariableRows(vars);
}

function GRS_updateVariableRows(vars) {
  const container = document.getElementById("GRS_variableSection");
  var varSet = vars;

  // --- STEP 2: Remove rows for variables no longer present ---
  [...container.querySelectorAll(".grs-row")].forEach(row => {
    const varName = row.dataset.var;   // stored variable name
    if (!varSet.has(varName)) {
      row.remove();
    }
  });

  // --- STEP 3: Add new rows for variables not yet displayed ---
  vars.forEach(varName => {
    if (!container.querySelector(`.grs-row[data-var="${varName}"]`)) {
      const row = document.createElement("div");
      row.className = "grs-row";
      row.dataset.var = varName;

      // Variable label
      const span = document.createElement("span");
      span.textContent = varName;

      // Input for restrictions
      const input = document.createElement("input");
      input.type = "text";
      input.value = "12-145";
      input.className = "grs-input-range";

      row.appendChild(span);
      row.appendChild(input);
      container.appendChild(row);
    }
  });
}

function integersFromRangeString(str) {
  const result = new Set();
  if (!str || typeof str !== "string") return result;

  const parts = str.split(",");

  for (let part of parts) {
    part = part.trim();
    if (!part) continue;

    // Range: e.g. "12-20"
    if (part.includes("-")) {
      const [startStr, endStr] = part.split("-").map(s => s.trim());
      const start = parseInt(startStr, 10);
      const end = parseInt(endStr, 10);

      if (Number.isInteger(start) && Number.isInteger(end) && end >= start) {
        for (let n = start; n <= end; n++) {
          result.add(n);
        }
      }
    }
    // Single integer
    else {
      const num = parseInt(part, 10);
      if (Number.isInteger(num)) {
        result.add(num);
      }
    }
  }

  return Array.from(result);
}

function GRS_solution(iterations = 500000) {

    const eqRatios = GRS_extractEquationRatios();
    if (eqRatios.length < 1) { return { success: false, error: "no equations" }; }
    const varRanges = GRS_extractVariableRanges();
    if (varRanges.length < 1) { return { success: false, error: "no variables" }; }

    const varNames = varRanges.map(row => row[0]);
    const desiredVals = eqRatios.map(row => parseFloat(row[2]));
    const nVars = varRanges.length;


    // Build a function dynamically from equation string
    // Example: "(Z1*Z3)/(Z2*Z4)+1"
    const equationFuncs = [];
    eqRatios.forEach((eqRatio) => {
        equationFuncs.push(new Function(...varNames, `return ${eqRatio[1]};`));
    });

    //get the set of valid integers in each variable range
    const ranges = [];
    const rangeSizes = [];
    varRanges.forEach((varRange, index) => {
        ranges.push(integersFromRangeString(varRange[1]));
        rangeSizes.push(ranges[index].length);
        if (ranges[index].length <= 0) { return { success: false, error: "empty variable range" }; }
    });

    //determine if number of combinations is small enough for brute-force
    var combos = 1;
    var canBruteForce = true;
    for (let range of ranges) {
        combos = Math.min(Number.MAX_SAFE_INTEGER, combos * range.length);
        if (combos > iterations) {
            canBruteForce = false;
            break;
        }
    }

    // Error calculation
    function evalError(values) {
        let ratios = evalEquations(values);
        let totalError = 0;
        let count = 0;
        ratios.forEach((ratio, index) => {

            if (!Number.isFinite(ratio) || Number.isNaN(ratio)) {
                return Number.POSITIVE_INFINITY; //just in case javascript decides to give 0 in these cases
            }

            let desiredVal = desiredVals[index];
            let error = Math.abs(ratio - desiredVal);
            if (Math.abs(desiredVal) > 1e-12) {     //avoid division by 0
                error /= desiredVal;
            } 

            totalError += error * error;
            count++;
        });

        //mean sum of squares
        return count > 0 ? totalError/count : Number.POSITIVE_INFINITY;
    }

    function sumGearTeeth(values) {
        let sum = 0;
        for (let i=0; i<nVars; i++) { sum += values[i]; }
        return sum;
    }

    //random indices generator
    function randomIndices() {
        const indices = [];
        for (let i = 0; i < nVars; i++) {
            indices.push(Math.floor(Math.random() * ranges[i].length));
        }
        return indices;
    }

    //indices -> toothcounts
    function indices2values(indices) {
        const values = [];
        for (let i=0; i<nVars; i++) { values.push(ranges[i][indices[i]]); }
        return values;
    }

    //  calculation
    function evalEquations(values) {
        let ratios = [];
        equationFuncs.forEach((equationFunc) => {
            ratios.push(equationFunc(...values));
        });
        return ratios;
    }

    

    var bestIndices = [];
    var bestError = Number.POSITIVE_INFINITY;
    var bestNumTeeth = Number.POSITIVE_INFINITY;

    //accept better solution
    function acceptBetter(Error, Indices, Values) {
        if (Error < bestError) {
            bestIndices = Indices.slice();      //slice makes a copy of the array so that bestIndices does not continue to update
            bestError = Error;
            bestNumTeeth = sumGearTeeth(Values);
        } else if(Math.abs(Error - bestError) < 1e-10) {
            //tiebreaker - prefer answers with smaller total tooth counts
            if(sumGearTeeth(Values) < bestNumTeeth) {
                bestIndices = Indices.slice();      //slice makes a copy of the array so that bestIndices does not continue to update
                bestError = Error;
                bestNumTeeth = sumGearTeeth(Values);
            }
        }
    }

    if (canBruteForce) {

        var complete = false;
        var currIndices = []; for (let i=0; i<nVars; i++) { currIndices.push(0); }
        while (!complete) { 
            var currValues = indices2values(currIndices);
            var currError = evalError(currValues);
            acceptBetter(currError, currIndices, currValues);
            incrementIndices();
        }

        //recursively increment indices (for brute forcing)
        function incrementIndices(depth = 0) {
            newIndex = currIndices[depth] + 1;
            if(newIndex >= rangeSizes[depth]) { 
                if (depth >= nVars-1) {
                    //reached max indices
                    complete = true;
                } else {
                    currIndices[depth] = 0;
                    incrementIndices(depth+1);
                }
            } else {
                currIndices[depth] = newIndex;
            }
        }


    } else {

        const maxSamples = Math.max(1, iterations | 0);
        const localImprovementSteps = Math.min(50000, Math.floor(maxSamples * 0.02)); // up to 2% of iterations for local hillclimb

        // Random sampling
        for (let i = 0; i < maxSamples; i++) {
            const currIndices = randomIndices();
            const currValues = indices2values(currIndices);
            const currError = evalError(currValues);
            acceptBetter(currError, currIndices, currValues);
        }

        //hill climbing
        for (let step = 0; step < localImprovementSteps; step++) {
            // pick var to modify
            const vi = Math.floor(Math.random() * nVars);
            const domain = ranges[vi];
            let curIdx = bestIndices[vi];

            // try a few neighbor indices near curIdx
            const tries = 5;
            for (let t = 0; t < tries; t++) {
                // pick neighbor offset from -r..r
                const r = Math.max(1, Math.floor(domain.length * 0.02)); // 2% of range
                const offset = Math.floor((Math.random() * (2 * r + 1))) - r;
                let newIdx = curIdx + offset;
                if (newIdx < 0) newIdx = 0;
                if (newIdx >= domain.length) newIdx = domain.length - 1;
                if (newIdx === curIdx) continue;

                const currIndices = bestIndices.slice(); currIndices[vi] = newIdx;
                const currValues = indices2values(currIndices);
                const currError = evalError(currValues);
                acceptBetter(currError, currIndices, currValues);
            }
        }
    }


    let bestValues = indices2values(bestIndices);
    return {
        success: true,
        method: (canBruteForce ? "exhaustive search" : "random search with hill climbing"),
        eqLabels: eqRatios.map(row => row[0]),
        eqStrings: eqRatios.map(row => row[1]),
        desiredVals: desiredVals,
        varNames: varNames,
        varRanges: varRanges.map(row => row[1]),
        bestValues: bestValues,
        bestRatios: evalEquations(bestValues),
        bestError: bestError
    };
}

function GRS_solve() {
    const solution = GRS_solution();
    const field = document.getElementById("GRS_resultsField");
    const container = document.getElementById("GRS_resultsContainer");

    var text = "\n";
    if(solution.success) {
        text += "Search method: " + solution.method + "\n";
        text += "Closest solution: \n";
        solution.bestValues.forEach((val, index)=> {
            text += "\t" + solution.varNames[index] + " = " + val + "\n";
        });
        text += "Equations: \n";
        solution.eqStrings.forEach((eq, index)=> {
            if(solution.eqLabels[index].trim() == "") {
                text += "\t" + eq + " = " + solution.bestRatios[index].toPrecision(6) + "\n";
            } else {
                text += "\t" + solution.eqLabels[index] + " = " + eq + " = " + solution.bestRatios[index].toPrecision(6) + "\n";
            }
        });
        text += "Total mean-squared error: \n\t" + solution.bestError + "\n";
    } else {
        text += "Error: " + solution.error + "\n";
    }

    // Append with newline
    field.textContent += text + "\n\n";

    // Auto-scroll to bottom
    container.scrollTop = container.scrollHeight;
    

}





/************************** Shaft Torque ******************************/

function STC_changeMaterial() {
    var materialSelect = document.getElementById("STC_material");
    var shearStrength = document.getElementById("STC_shearStrength");
    var shearStrengthContainer = shearStrength.parentElement.parentElement;
    var shearModulus = document.getElementById("STC_shearModulus");
    var shearModulusContainer = shearModulus.parentElement.parentElement;
    var option = materialSelect.getElementsByTagName("option")[materialSelect.value];

    if(option.textContent == "custom") {
        shearStrengthContainer.style.display = "inline-flex";
        shearModulusContainer.style.display = "inline-flex";
    } else {
        shearStrengthContainer.style.display = "none";
        shearModulusContainer.style.display = "none";
        var row = getRowFromTable(document.getElementById("STC_materialTable"), 1, option.textContent);
        shearStrength.value = row[2].innerHTML;
        shearModulus.value = row[3].innerHTML;
        document.getElementById("STC_shearStrength-unit").value = "MPa";
        document.getElementById("STC_shearModulus-unit").value = "GPa";
    }
    STC_calculate();
}

function STC_calculate() {
    var OD_m = convertToMetric("STC_OD");                            console.log("OD = "+OD_m+" m");
    var ID_m = convertToMetric("STC_ID");                            console.log("ID = "+ID_m+" m");
    var shearStrength_Pa = convertToMetric("STC_shearStrength");     console.log("shearStrength = "+shearStrength_Pa+" Pa");
    var SF = document.getElementById("MC_safetyFactor").innerHTML;   console.log("safetyFactor = "+SF);

    var length_m = convertToMetric("STC_Length");                    console.log("length = "+length_m+" m");
    var appliedTorque = convertToMetric("STC_appliedTorque");        console.log("appliedTorque = "+appliedTorque+" Nm");
    var shearModulus_Pa = convertToMetric("STC_shearModulus");       console.log("shearModulus = "+shearModulus_Pa+" Pa");

    var polarMomentOfInertia = Math.PI * (Math.pow(OD_m,4) - Math.pow(ID_m,4)) / 32;   console.log("J = "+polarMomentOfInertia+" m^4");
    var yieldTorque = shearStrength_Pa * polarMomentOfInertia / (OD_m/2) / SF;         console.log("yieldTorque = "+yieldTorque+" Nm");
    var appliedDeflection = length_m * appliedTorque / polarMomentOfInertia / shearModulus_Pa;  console.log("appliedDeflection = "+appliedDeflection+" rad");

    var maxTorqueOutput = document.getElementById("STC_maxTorque");
    var maxTorqueUnit = document.getElementById("STC_maxTorque-unit").value;
    var deflectionOutput = document.getElementById("STC_deflection");
    var deflectionUnit = document.getElementById("STC_deflection-unit").value;
    switch (maxTorqueUnit) {
        case "Nm": maxTorqueOutput.value = yieldTorque.toFixed(2); break;
        case "in-lbs": maxTorqueOutput.value = (yieldTorque/0.112985).toFixed(1); break;
        case "ft-lbs": maxTorqueOutput.value = (yieldTorque/1.355818).toFixed(2); break;
    }
    switch (deflectionUnit) {
        case "rad": deflectionOutput.value = appliedDeflection.toFixed(4); break;
        case "°": deflectionOutput.value = (appliedDeflection*180.0/Math.PI).toFixed(3); break;
    }
}

/************************** Pin Shear ******************************/

function PS_changeMaterial() {
    var materialSelect = document.getElementById("PS_material");
    var shearStrength = document.getElementById("PS_shearStrength");
    var shearStrengthContainer = shearStrength.parentElement.parentElement;
    var option = materialSelect.getElementsByTagName("option")[materialSelect.value];

    if(option.textContent == "custom") {
        shearStrengthContainer.style.display = "inline-flex";
    } else {
        shearStrengthContainer.style.display = "none";
        var row = getRowFromTable(document.getElementById("PS_materialTable"), 1, option.textContent);
        shearStrength.value = row[2].innerHTML;
        document.getElementById("PS_shearStrength-unit").value = "MPa";
    }
    PS_calculate();
}

function PS_calculate() {
    var OD_m = convertToMetric("PS_OD");                            console.log("OD = "+OD_m+" m");
    var ID_m = convertToMetric("PS_ID");                            console.log("ID = "+ID_m+" m");
    var shearStrength_Pa = convertToMetric("PS_shearStrength");     console.log("shearStrength = "+shearStrength_Pa+" Pa");
    var SF = document.getElementById("MC_safetyFactor").innerHTML;  console.log("safetyFactor = "+SF);

    var area_m2 = Math.PI * (Math.pow(OD_m/2, 2) - Math.pow(ID_m/2, 2));   console.log("area = "+area_m2+" m^2");
    var maxForce_N = shearStrength_Pa * area_m2 / SF;               console.log("maxForce = "+maxForce_N+" N");

    var maxForceOutput = document.getElementById("PS_maxForce");
    var maxForceUnit = document.getElementById("PS_maxForce-unit").value;
    switch (maxForceUnit) {
        case "N": maxForceOutput.value = maxForce_N.toFixed(3); break;
        case "kgf": maxForceOutput.value = (maxForce_N/9.80665).toFixed(2); break;
        case "lbs": maxForceOutput.value = (maxForce_N/4.448222).toFixed(2); break;
    }
}

/************************** HTML generators ******************************/

function createDimensionedInputField(id, parent, labelText, dimType, defaultVal, onchange) {
    // Create container for label, input and dropdown
    const container = document.createElement('div');
    container.className = 'dimensioned-input-container';
    
    // Create label
    const label = document.createElement('label');
    label.htmlFor = id;
    label.textContent = labelText;
    label.className = 'dimensioned-input-label';
    
    container.appendChild(label);
    
    // Create input wrapper for input and dropdown
    const inputWrapper = document.createElement('div');
    inputWrapper.className = 'dimensioned-input-wrapper';
    
    // Create text input
    const input = document.createElement('input');
    input.type = 'text';
    input.id = id;
    input.value = defaultVal;
    input.className = 'dimensioned-input-field';
    input.setAttribute('onchange', onchange);
    
    inputWrapper.appendChild(input);
    
    // Create dropdown if not unitless
    if (dimType !== "unitless") {
        const select = document.createElement('select');
        select.id = `${id}-unit`;
        select.className = 'dimensioned-input-select';
    
        // Define unit options based on dimension type
        let units = listUnits(dimType);
    
        // Create options
        units.forEach(unit => {
            const option = document.createElement('option');
            option.value = unit;
            option.textContent = unit;
            select.appendChild(option);
        });
        select.setAttribute('onchange', onchange);
        inputWrapper.appendChild(select);
    }
    
    container.appendChild(inputWrapper);
    
    // Append to parent
    parent.appendChild(container);
    
    // Return references to created elements
    return {
    container: container,
    label: label,
    input: input,
    select: dimType !== "unitless" ? document.getElementById(`${id}-unit`) : null
    };
}

function createDimensionedOutputField(id, parent, labelText, dimType, onchange) {
    // Create container for label, input and dropdown
    const container = document.createElement('div');
    container.className = 'dimensioned-input-container';
    
    // Create label
    const label = document.createElement('label');
    label.htmlFor = id;
    label.textContent = labelText;
    label.className = 'dimensioned-input-label';
    
    container.appendChild(label);
    
    // Create input wrapper for input and dropdown
    const inputWrapper = document.createElement('div');
    inputWrapper.className = 'dimensioned-input-wrapper';
    
    // Create text input
    const output = document.createElement('output');
    output.type = 'text';
    output.id = id;
    output.className = 'dimensioned-input-field';
    
    inputWrapper.appendChild(output);
    
    // Create dropdown if not unitless
    if (dimType !== "unitless") {
        const select = document.createElement('select');
        select.id = `${id}-unit`;
        select.className = 'dimensioned-input-select';
    
        // Define unit options based on dimension type
        let units = listUnits(dimType);
    
        // Create options
        units.forEach(unit => {
            const option = document.createElement('option');
            option.value = unit;
            option.textContent = unit;
            select.appendChild(option);
        });
        select.setAttribute('onchange', onchange);
        inputWrapper.appendChild(select);
    }
    
    container.appendChild(inputWrapper);
    parent.appendChild(container);
}

function createDropdownFromTable(id, parent, labelText, tableId, columnNum, defaultVal, onchange) {

    // Create container for label, input and dropdown
    const container = document.createElement('div');
    container.className = 'dimensioned-input-container';
    
    // Create label
    const label = document.createElement('label');
    label.htmlFor = id;
    label.textContent = labelText;
    label.className = 'dimensioned-input-label';
    
    container.appendChild(label);
    
    // Create input wrapper 
    const inputWrapper = document.createElement('div');
    inputWrapper.className = 'dimensioned-input-wrapper';

    const select = document.createElement('select');
    select.id = id;
    select.className = 'lone-select';
    
    // Create options
    var table = document.getElementById(tableId);
    var rows = table.getElementsByTagName("tr");
    const custom = document.createElement('option');
    custom.value = 0;
    custom.textContent = "custom";
    select.appendChild(custom);
    for(var i = 1; i < rows.length; i++) {
        var cells = rows[i].getElementsByTagName("td");
        const opt = document.createElement('option');
        opt.value = i;
        opt.textContent = cells[columnNum].innerHTML;
        if(opt.textContent == defaultVal) {
            opt.selected = true;
        }
        select.appendChild(opt);
    }
    select.setAttribute('onchange', onchange);
    
    inputWrapper.appendChild(select);
    container.appendChild(inputWrapper);
    parent.appendChild(container);
}

function createEquationWithUseButton(parent, conditionString, equationString, toolTipString, onclick="") {
    const container = document.createElement('div');
    container.className = "GRS-equation-div";
    
    var p = document.createElement('p'); 
    p.innerHTML = conditionString; 
    container.appendChild(p);

    var d = document.createElement('div'); 
    d.className = "use-equation-line";

    var eq = document.createElement('p'); 
    eq.innerHTML = equationString; 
    d.appendChild(eq);

    var button = document.createElement('button'); 
    button.innerHTML = "USE"; 
    button.setAttribute('onclick', onclick);
    d.appendChild(button);

    if(toolTipString != "") {
        var tt = document.createElement('span'); 
        tt.className = "tooltip";
        tt.innerHTML = `ⓘ<div class="tooltip-text">`+toolTipString+`</div>`;
        d.appendChild(tt);
    }
    
    container.appendChild(d);
    parent.appendChild(container);
}

function listUnits(dimType) {
    switch (dimType) {
        case "length":  return ["mm", "in"];
        case "strength": return ["MPa", "ksi"];
        case "force": return ["N", "kgf", "lbs"];
        case "torque": return ["Nm", "in-lbs", "ft-lbs"];
        case "modulus": return ["GPa", "ksi"];
        case "angle": return ["°", "rad"];
    }
}

//returns the metric base value of a dimensioned input (m, Pa, Nm)
function convertToMetric(inputId) {
    var input = document.getElementById(inputId).value;
    var unit = document.getElementById(inputId+"-unit").value;
    switch(unit) {
        case "mm": return input*0.001;
        case "in": return input*0.0254;
        case "MPa": return input*1000000;
        case "ksi": return input*6894757.2932;
        case "kgf": return input*9.80665;
        case "lbs": return input*4.448222;
        case "Nm": return input;
        case "in-lbs": return input*0.112985;
        case "ft-lbs": return input*1.355818;
        case "GPa": return input*1000000000;
        case "°": return input*Math.PI/180.0;
        case "rad": return input;
    }
}


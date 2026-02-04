var defaultGenerated = false;
var profileView = true;
var templateView = false;

/*********************** page load functions *********************/
function updateWizardStep() {
    var currentTab = document.getElementById("PB_stepNumber").value;
    var trackerArray = document.getElementsByClassName("stepIndicator");

    //clear all 
    for(var i=0; i < trackerArray.length; i++) {
        //step tracker at the top of the page
        trackerArray[i].className = trackerArray[i].className.replace(" active", "");
    }

    //highlight the step tracker at the top of the page
    trackerArray[currentTab].className += " active";

}

function loadPartBuilder() {
    updateWizardStep();
    generateGearAccordion();
    updateGearStep();
}

function enableWarnings() {
    document.getElementById("PB_ignoreWarnings").checked = document.getElementById("warningsCheckbox").checked;
}


/************************* Create Profile *********************/
function defaultTable() {
    if(defaultGenerated) {
        return;
    }

    //generate profile table
    var SVGstring = document.getElementById("PB_Create_SVGstring").value;
    var rowStrings = splitSVGlines(SVGstring);
    for(var i = 0; i<rowStrings.length; i++) {
        addRow(rowStrings[i]);
    }

    //select units
    var profileUnits = document.getElementById("PB_Create_units_");
    var unitsCB = document.getElementById("PB_Create_units");
    if (profileUnits.value === "in") { 
        unitsCB.checked = true;
    } else {
        unitsCB.checked = false;
    }

    defaultGenerated = true;
    updateSVGstring();
}

function PB_Create_change_units() {
    var unitCB = document.getElementById("PB_Create_units");
    var isInches = unitCB.checked;

    var profileUnits = document.getElementById("PB_Create_units_");
    if (isInches) { 
        profileUnits.value = "in";
    } else {
        profileUnits.value = "mm";
    }

}

function addRow(rowString = "L 0 0") {
    var table = document.getElementById("createProfileTable");
    var rowNum = -1;    //by default, -1 will insert row at the end
    //if a row is selected, add a row below it.
    if (table.hasAttribute("selectedRow")) {
        rowNum = parseInt(table.getAttribute("selectedRow")) + 1;
    }

    var lineType = rowString.charAt(0);

    //End loop - do not add to table
    if((lineType == "Z") || (lineType == "z")) {
        return;
    }

    var data = rowString.substring(1);
    var entries = data.split(" ").filter(function(k){return k});

    var row = table.insertRow(rowNum);
    row.setAttribute('onclick', 'selectRow(this);');
    var numRows = table.getElementsByTagName("tr").length;
    var cell1 = row.insertCell(-1);
    var cell2 = row.insertCell(-1);
    var cell3 = row.insertCell(-1);

    //determine line type
    if((numRows <= 2) || (lineType == "M") || (lineType == "m")) {
        //first row  always = start
        cell1.innerHTML = lineTypeSelector("M");
        cell2.innerHTML = '<input type="text" value="' + entries[0] + '" onchange="updateSVGstring();">';
        cell3.innerHTML = '<input type="text" value="' + entries[1] + '" onchange="updateSVGstring();">';
    } else if ((lineType == "L") || (lineType == "l")) {
        //line
        cell1.innerHTML = lineTypeSelector("L");
        cell2.innerHTML = '<input type="text" value="' + entries[0] + '" onchange="updateSVGstring();">';
        cell3.innerHTML = '<input type="text" value="' + entries[1] + '" onchange="updateSVGstring();">';
    } else if ((lineType == "A") || (lineType == "a")) {
        //arc
        var cell4 = row.insertCell(-1);
        var cell5 = row.insertCell(-1);
        cell1.innerHTML = lineTypeSelector("A");
        cell2.innerHTML = '<input type="text" value="' + entries[5] + '" onchange="updateSVGstring();">';   //x
        cell3.innerHTML = '<input type="text" value="' + entries[6] + '" onchange="updateSVGstring();">';   //y
        cell4.innerHTML = '<input type="text" value="' + entries[0] + '" onchange="updateSVGstring();">';   //r
        if (entries[4] == "0") {
            cell5.innerHTML = '<select onchange="updateSVGstring();"><option value=0 selected="selected">CW</option><option value=1>CCW</option></select>'; //CW
        } else {
            cell5.innerHTML = '<select onchange="updateSVGstring();"><option value=0>CW</option><option value=1 selected="selected">CCW</option></select>'; //CCW
        }
    } 
    
    updateSVGstring();
}

function selectRow(row) {
    var table = document.getElementById("createProfileTable");
    var rows = table.getElementsByTagName("tr");
    table.setAttribute("selectedRow", row.rowIndex);

    //deselect all rows
    for(var i = 0; i < rows.length; i++) {
        rows[i].setAttribute('selected','false');
    }
    //select only the clicked row
    row.setAttribute('selected','true');

    //update the SVG viewer
    updateSVGviewer();
    
}

function deleteRow() {
    var table = document.getElementById("createProfileTable");
    if(!table.hasAttribute("selectedRow")) {
        return;
    }

    //delete selected row
    table.deleteRow(table.getAttribute("selectedRow"));

    //remove selectedRow attribute (since no row is selected now)
    table.removeAttribute("selectedRow");

    updateSVGstring();

}

function clearVertexTable() {
    var table = document.getElementById("createProfileTable");
    if(!table) { return; }

    //delete all rows 
    var rows = table.getElementsByTagName("tr")
    for(var i = rows.length-1; i>0; i--) {
        table.deleteRow(i);
    }
    
    //remove selectedRow attribute (since no row is selected now)
    table.removeAttribute("selectedRow");

    //add a "start point"
    addRow("M 0 0");

    updateSVGstring();

}

//generates html for a dropdown menu with "line" and "arc" options. pre-selects "lineType". If lineType is "M" or "Z", no options will be given.
function lineTypeSelector(lineType) {

    if((lineType == "M") || (lineType == "m")) {
        return '<select><option value="M">Start</option></select>'; 
    }

    var htmlString = '<select onchange="changeLineType();"><option value="L" ';

    if((lineType == "L") || (lineType == "l")) {
        htmlString = htmlString + 'selected="selected" ';
    }

    htmlString = htmlString + '>Line</option><option value="A" ';

    if((lineType == "A") || (lineType == "a")) {
        htmlString = htmlString + 'selected="selected" ';
    }

    htmlString = htmlString + '>Arc</option></select>';

    return htmlString;
}

function changeLineType() {
    //get new lineType
    var table = document.getElementById("createProfileTable");
    if(!table.hasAttribute("selectedRow")) {
        return;
    }
    var rowNum = table.getAttribute("selectedRow")
    var rows = table.getElementsByTagName("tr");
    var row = rows[rowNum];
    var lineType = row.getElementsByTagName("select");
    var lineCode = lineType[0].value;   //'L', 'A', etc.

    //store previous values
    var data = row.getElementsByTagName("input");
    if(lineCode == "L") {
        //arc changing to line
        lineCode += " " + data[0].value + " " + data[1].value;
    } else if (lineCode == "A") {
        //line changing to arc
        lineCode += " 0 0 0 0 0 " + data[0].value + " " + data[1].value;   //rx, ry, xrotation, large, sweep, x, y
    }

    deleteRow();
    selectRow(rows[rowNum-1]);
    addRow(lineCode);
    updateSVGstring();
}

function rowToSVGstring(row) {
    var lineType = row.getElementsByTagName("select");
    var data = row.getElementsByTagName("input");

    //add linetype to buildString
    var buildString = lineType[0].value;

    if(lineType[0].value == "M") {
        //start point
        buildString += " " + data[0].value + " " + data[1].value;
    } else if (lineType[0].value == "L") {
        //line
        buildString += " " + data[0].value + " " + data[1].value;
    } else if (lineType[0].value == "A") {
        //arc
        buildString += " " + data[2].value + " " + data[2].value + " 0 0 " + lineType[1].value + " " + data[0].value + " " + data[1].value;   //rx, ry, xrotation, large, sweep, x, y
    }

    return buildString;
    
}

function updateSVGstring() {
    var SVGstring = document.getElementById("PB_Create_SVGstring");
    var table = document.getElementById("createProfileTable");
    var rows = table.getElementsByTagName("tr");
    var buildString = "";

    //iterate through rows
    for(var i = 1; i < rows.length; i++) {
        buildString += rowToSVGstring(rows[i]);
    }

    SVGstring.value = buildString + "Z";
    updateSVGviewer();
    
    document.getElementById("PB_Create_SVGvectorizedString").value = vectorizeCurvesOnly(SVGstring.value);

}


/************************* Templates ***************************/

const templateOptions = [
  { text: 'Plain Gear', imageSrc: 'resources/part renders/spur gear.png', dimdwgSrc: 'resources/diagrams/plain_gear_dimdwg.png' },
  { text: 'Gear with Hub(s)', imageSrc: 'resources/part renders/gear with hubs.png', dimdwgSrc: 'resources/diagrams/gear_with_hubs_dimdwg.png' },
  { text: 'Bushing', imageSrc: 'resources/part renders/bushing.png', dimdwgSrc: 'resources/diagrams/bushing_dimdwg.png' },
  { text: 'Spacer', imageSrc: 'resources/part renders/spacer.png', dimdwgSrc: 'resources/diagrams/spacer_dimdwg.png' },
  { text: 'Grooved Shaft', imageSrc: 'resources/part renders/grooved shaft.png', dimdwgSrc: 'resources/diagrams/grooved_shaft_dimdwg.png' },
];

function displayTemplateOptions() {
    
    var templatePanel = document.getElementById('templatePanel');
    while (templatePanel.firstChild) {
        templatePanel.removeChild(templatePanel.lastChild);
    }

    var TemplateDiv = document.createElement('div');
    var title = document.createElement('h3');
    title.innerText = "Select Template";
    var templateList = document.createElement('ul');
    templateList.id = "PB_templateList";

    templateOptions.forEach(option => {
        var li = document.createElement('li');
        li.setAttribute('onclick', 'selectTemplate("'+option.text+'");');
        li.className = "templateCard";
        
        var img = document.createElement('img');
        img.src = option.imageSrc;
        img.alt = option.text;

        var span = document.createElement('span');
        span.textContent = option.text;

        li.appendChild(img);
        li.appendChild(span);
        templateList.appendChild(li);
    });

    TemplateDiv.appendChild(title);
    TemplateDiv.appendChild(templateList);
    templatePanel.appendChild(TemplateDiv);
}

function onloadTemplate() {
    displayTemplate();
}

function selectTemplate(templateName) {
    document.getElementById("PB_templateName").value = templateName;
    displayTemplate();
    templateToSVGstring();
}

function displayTemplate() {
    var templateName = document.getElementById("PB_templateName").value;
    var profileUnits = document.getElementById("PB_Create_units_").value;

    var templatePanel = document.getElementById('templatePanel');
    while (templatePanel.firstChild) {
        templatePanel.removeChild(templatePanel.lastChild);
    }

    //diagram viewer
    var diagram = document.createElement('div');
    diagram.className = "diagram";
    var button = document.createElement('button');
    button.setAttribute('onclick', "toggleTemplateView();");
    button.innerText = "SHOW PROFILE";
    var img = document.createElement('img');
    img.alt = templateName + ' dimension drawing';
    templateOptions.forEach(option => {
        if(option.text == templateName) {
            img.src = option.dimdwgSrc;
        }
    });
    diagram.appendChild(button);
    diagram.appendChild(img);
    templatePanel.appendChild(diagram);

    //show/hide diagram viewer and svgviewer
    if(templateName == "") {
        templateView = true;
    }
    var svgViewer = document.getElementById("PB_Create_SVG_Viewer");
    if(templateView == true) {
        svgViewer.style = "display:none";
    } else {
        diagram.style = "display:none";
        svgViewer.style = "display:inline-block";
    }

    var rightContainer = document.createElement('div');
    rightContainer.className = 'accordion';
    var rightPanel = document.createElement('div');
    rightPanel.className = 'accordionExpansion';
    templatePanel.appendChild(rightContainer);
    rightContainer.appendChild(rightPanel);

    var valuesArray = document.getElementById('PB_templateValues').value.split(';');
    var numVals = valuesArray.length;
    if(numVals > 0) {
        if(valuesArray[0] != templateName) {
            numVals = 0;
        }
    }

    switch (templateName) {

        case "Plain Gear":
            //get values
            var OD = (numVals > 1) ? valuesArray[1] : 22;
            var ID = (numVals > 2) ? valuesArray[2] : 10;
            var FW = (numVals > 3) ? valuesArray[3] : 15;
            var c = (numVals > 4) ? valuesArray[4] : 0;
            var div = createCenteredDiv(rightPanel);
            createUnitToggler(div, 'PB_template_units', '', "in", "mm", "PB_Template_change_units()");
            document.getElementById('PB_template_units').checked = (profileUnits === "in");
            createNumberInput(rightPanel, "OD: Outer Diameter", OD, "PB_template_input", "_1", "", "Outermost diameter of the tooth tips. If you know the Pitch Diameter, standard OD is (Pitch Diameter + 2&times module)", "/learn_more/helicalGears.php", "templateToSVGstring()");
            createNumberInput(rightPanel, "ID: Bore Diameter", ID, "PB_template_input", "_2", "", "Diameter of the inner through-bore. For no inner bore, enter 0", "", "templateToSVGstring()");
            createNumberInput(rightPanel, "FW: Face Width", FW, "PB_template_input", "_3", "", "Width of the gear tooth, measured parallel to the rotation axis.", "", "templateToSVGstring()");
            createNumberInput(rightPanel, "c: Chamfer Depth", c, "PB_template_input", "_4", "", "Add chamfers to all edges (one ID edge will remain sharp). Enter a negative value for fillet.", "", "templateToSVGstring()");
            break;
        case "Gear with Hub(s)":
            //get values
            var OD = (numVals > 1) ? valuesArray[1] : 22;
            var ID = (numVals > 2) ? valuesArray[2] : 8;
            var FW = (numVals > 3) ? valuesArray[3] : 8;
            var c = (numVals > 4) ? valuesArray[4] : 0;
            var numHubs = (numVals > 5) ? valuesArray[5] : 1;
            var div = createCenteredDiv(rightPanel);
            createUnitToggler(div, 'PB_template_units', '', "in", "mm", "PB_Template_change_units()");
            document.getElementById('PB_template_units').checked = (profileUnits === "in");
            createNumberInput(rightPanel, "OD: Outer Diameter", OD, "PB_template_input", "_1", "", "Outermost diameter of the tooth tips. If you know the Pitch Diameter, standard OD is (Pitch Diameter + 2&times module)", "/learn_more/helicalGears.php", "templateToSVGstring()");
            createNumberInput(rightPanel, "ID: Bore Diameter", ID, "PB_template_input", "_2", "", "Diameter of the inner through-bore. For no inner bore, enter 0", "", "templateToSVGstring()");
            createNumberInput(rightPanel, "FW: Face Width", FW, "PB_template_input", "_3", "", "Width of the gear tooth, measured parallel to the rotation axis.", "", "templateToSVGstring()");
            createNumberInput(rightPanel, "c: Chamfer Depth", c, "PB_template_input", "_4", "", "Add chamfers to all edges (one ID edge will remain sharp). Enter a negative value for fillet.", "", "templateToSVGstring()");
            var select = createDropDown(rightPanel, "Number of Hubs", "PB_template_input", "_5", "", "", "", "PB_Template_change_dropdown('PB_template_input_5')");
            fillDropDown(select, [0,1,2], [0,1,2]);
            select.value = numHubs;
            for(var i=0; i<numHubs; i++) {
                createThematicBreak(rightPanel); 
                var j = Number(i)+Number(1);
                var input_d_id = Number(2*i) + Number(6);
                var input_l_id = Number(2*i) + Number(7);
                var HDText = "HD"+j+": Hub "+j+" Diameter";
                var HLText = "HL"+j+": Hub "+j+" Length";
                var HDval = (numVals > input_d_id) ? valuesArray[input_d_id] : 16;
                var HLval = (numVals > input_l_id) ? valuesArray[input_l_id] : 6;
                createNumberInput(rightPanel, HDText, HDval, "PB_template_input", "_"+input_d_id, "", "", "", "templateToSVGstring()");
                createNumberInput(rightPanel, HLText, HLval, "PB_template_input", "_"+input_l_id, "", "", "", "templateToSVGstring()");
            }
            break;
        case "Bushing":
            //get values
            var FD = (numVals > 1) ? valuesArray[1] : 16;
            var ID = (numVals > 2) ? valuesArray[2] : 8;
            var L = (numVals > 3) ? valuesArray[3] : 14;
            var HD = (numVals > 4) ? valuesArray[4] : 12;
            var FL = (numVals > 5) ? valuesArray[5] : 2;
            var c = (numVals > 6) ? valuesArray[6] : 0;
            var div = createCenteredDiv(rightPanel);
            createUnitToggler(div, 'PB_template_units', '', "in", "mm", "PB_Template_change_units()");
            document.getElementById('PB_template_units').checked = (profileUnits === "in");
            createNumberInput(rightPanel, "FD: Flange Diameter", FD, "PB_template_input", "_1", "", "", "", "templateToSVGstring()");
            createNumberInput(rightPanel, "ID: Inner Diameter", ID, "PB_template_input", "_2", "", "", "", "templateToSVGstring()");
            createNumberInput(rightPanel, "L: Length", L, "PB_template_input", "_3", "", "", "", "templateToSVGstring()");
            createNumberInput(rightPanel, "HD: Housing Diameter", HD, "PB_template_input", "_4", "", "", "", "templateToSVGstring()");
            createNumberInput(rightPanel, "FL: Flange Length", FL, "PB_template_input", "_5", "", "", "", "templateToSVGstring()");
            createNumberInput(rightPanel, "c: Chamfer Depth", c, "PB_template_input", "_6", "", "Add chamfers to all edges (one ID edge will remain sharp). Enter a negative value for fillet.", "", "templateToSVGstring()");
            break;
        case "Spacer":
            //get values
            var OD = (numVals > 1) ? valuesArray[1] : 22;
            var ID = (numVals > 2) ? valuesArray[2] : 7;
            var L = (numVals > 3) ? valuesArray[3] : 15;
            var c = (numVals > 4) ? valuesArray[4] : 0;
            var div = createCenteredDiv(rightPanel);
            createUnitToggler(div, 'PB_template_units', '', "in", "mm", "PB_Template_change_units()");
            document.getElementById('PB_template_units').checked = (profileUnits === "in");
            createNumberInput(rightPanel, "OD: Outer Diameter", OD, "PB_template_input", "_1", "", "", "", "templateToSVGstring()");
            createNumberInput(rightPanel, "ID: Inner Diameter", ID, "PB_template_input", "_2", "", "", "", "templateToSVGstring()");
            createNumberInput(rightPanel, "L: Length", L, "PB_template_input", "_3", "", "", "", "templateToSVGstring()");
            createNumberInput(rightPanel, "c: Chamfer Depth", c, "PB_template_input", "_4", "", "Add chamfers to all edges (one ID edge will remain sharp). Enter a negative value for fillet.", "", "templateToSVGstring()");
            break;
        case "Grooved Shaft":
            //get values
            var OD = (numVals > 1) ? valuesArray[1] : 8;
            var ID = (numVals > 2) ? valuesArray[2] : 0;
            var L = (numVals > 3) ? valuesArray[3] : 40;
            var c = (numVals > 4) ? valuesArray[4] : 0;
            var numGrooves = (numVals > 5) ? valuesArray[5] : 1;
            var div = createCenteredDiv(rightPanel);
            createUnitToggler(div, 'PB_template_units', '', "in", "mm", "PB_Template_change_units()");
            document.getElementById('PB_template_units').checked = (profileUnits === "in");
            createNumberInput(rightPanel, "OD: Outer Diameter", OD, "PB_template_input", "_1", "", "", "", "templateToSVGstring()");
            createNumberInput(rightPanel, "ID: Bore Diameter", ID, "PB_template_input", "_2", "", "Diameter of the inner through-bore. For no inner bore, enter 0", "", "templateToSVGstring()");
            createNumberInput(rightPanel, "L: Length", L, "PB_template_input", "_3", "", "", "", "templateToSVGstring()");
            createNumberInput(rightPanel, "c: End Chamfer Depth", c, "PB_template_input", "_4", "", "Add chamfers to end faces (one ID edge will remain sharp). Enter a negative value for fillet. Grooves are not affected.", "", "templateToSVGstring()");
            var select = createDropDown(rightPanel, "Number of Grooves", "PB_template_input", "_5", "", "", "", "PB_Template_change_dropdown('PB_template_input_5')");
            fillDropDown(select, [1,2,3,4,5,6,7,8,9,10], [1,2,3,4,5,6,7,8,9,10]);
            select.value = numGrooves;
            for(var i=0; i<numGrooves; i++) {
                createThematicBreak(rightPanel); 
                var j = Number(i)+Number(1);
                var input_d_id = Number(3*i) + Number(6);
                var input_w_id = Number(3*i) + Number(7);
                var input_l_id = Number(3*i) + Number(8);
                var GDText = "GD"+j+": Groove "+j+" Diameter";
                var GWText = "GW"+j+": Groove "+j+" Width";
                var GLText = "GL"+j+": Groove "+j+" Location";
                var GDval = (numVals > input_d_id) ? valuesArray[input_d_id] : 7;
                var GWval = (numVals > input_w_id) ? valuesArray[input_w_id] : 2;
                var GLval = (numVals > input_l_id) ? valuesArray[input_l_id] : i*3+3;
                createNumberInput(rightPanel, GDText, GDval, "PB_template_input", "_"+input_d_id, "", "", "", "templateToSVGstring()");
                createNumberInput(rightPanel, GWText, GWval, "PB_template_input", "_"+input_w_id, "", "", "", "templateToSVGstring()");
                createNumberInput(rightPanel, GLText, GLval, "PB_template_input", "_"+input_l_id, "", "", "", "templateToSVGstring()");
            }
            break;
        default:
            displayTemplateOptions();
            break;
    }
    templateToSVGstring();
    
}

function PB_Template_change_units() {
    var unitCB = document.getElementById("PB_template_units");
    var isInches = unitCB.checked;

    var profileUnits = document.getElementById("PB_Create_units_");
    if (isInches) { 
        profileUnits.value = "in";
    } else {
        profileUnits.value = "mm";
    }
    document.getElementById("PB_Create_SVGvectorizedString").value = vectorizeCurvesOnly(document.getElementById("PB_Create_SVGstring").value);
}

function PB_Template_change_dropdown() {
    templateToSVGstring();
    displayTemplate();
}

function toggleTemplateView() {
    templateView = !templateView;
    displayTemplate();
}

function templateToSVGstring() {

    var templateName = document.getElementById("PB_templateName").value;
    if (templateName != "") { PB_Template_change_units(); }
    var SVGstringInput = document.getElementById('PB_Create_SVGstring');
    var SVGvectorizedStringInput = document.getElementById('PB_Create_SVGvectorizedString');
    var valuesInput = document.getElementById('PB_templateValues');
    var SVGstring = SVGstringInput.value;
    var valuesString = valuesInput.value;

    switch (templateName) {
        
        case "Plain Gear":
            var OD = Math.abs(Number(document.getElementById('PB_template_input_1').value));
            var ID = Math.abs(Number(document.getElementById('PB_template_input_2').value));
            var FW = Math.abs(Number(document.getElementById('PB_template_input_3').value));
            var c = Number(document.getElementById('PB_template_input_4').value);
            SVGstring = spacerSVG(OD, ID, FW, c);
            valuesString = templateName + ';' + String(OD) + ';' + String(ID) + ';' + String(FW) + ';' + String(c);
            break;
        case "Gear with Hub(s)":
            var OD = Math.abs(Number(document.getElementById('PB_template_input_1').value));
            var ID = Math.abs(Number(document.getElementById('PB_template_input_2').value));
            var FW = Math.abs(Number(document.getElementById('PB_template_input_3').value));
            var c = Number(document.getElementById('PB_template_input_4').value);
            var numHubs = Number(document.getElementById('PB_template_input_5').value);
            if (numHubs == 1) {
                var HD1 = (document.getElementById('PB_template_input_6') == null) ? 16 : Math.abs(Number(document.getElementById('PB_template_input_6').value));
                var HL1 = (document.getElementById('PB_template_input_7') == null) ? 6 : Math.abs(Number(document.getElementById('PB_template_input_7').value)); 
                SVGstring = bushingSVG(OD, ID, (FW+HL1), HD1, FW, c);
                valuesString = templateName + ';' + String(OD) + ';' + String(ID) + ';' + String(FW) + ';' + String(c) + ';' + String(numHubs) + ';' + String(HD1) + ';' + String(HL1);
            } else if (numHubs == 2) {
                var HD1 = (document.getElementById('PB_template_input_6') == null) ? 16 : Math.abs(Number(document.getElementById('PB_template_input_6').value));
                var HL1 = (document.getElementById('PB_template_input_7') == null) ? 6 : Math.abs(Number(document.getElementById('PB_template_input_7').value)); 
                var HD2 = (document.getElementById('PB_template_input_8') == null) ? 16 : Math.abs(Number(document.getElementById('PB_template_input_8').value));
                var HL2 = (document.getElementById('PB_template_input_9') == null) ? 6 : Math.abs(Number(document.getElementById('PB_template_input_9').value)); 
                SVGstring = doubleBushingSVG(OD, ID, (FW+HL1+HL2), HD1, HL1, HD2, HL2, c);
                valuesString = templateName + ';' + String(OD) + ';' + String(ID) + ';' + String(FW) + ';' + String(c) + ';' + String(numHubs) + ';' + String(HD1) + ';' + String(HL1) + ';' + String(HD2) + ';' + String(HL2);
            } else {
                SVGstring = spacerSVG(OD, ID, FW, c);
                valuesString = templateName + ';' + String(OD) + ';' + String(ID) + ';' + String(FW) + ';' + String(c) + ';' + String(numHubs);
            }
            break;
        case "Bushing":
            var FD = Math.abs(Number(document.getElementById('PB_template_input_1').value));
            var ID = Math.abs(Number(document.getElementById('PB_template_input_2').value));
            var L = Math.abs(Number(document.getElementById('PB_template_input_3').value));
            var HD = Math.abs(Number(document.getElementById('PB_template_input_4').value));
            var FL = Math.abs(Number(document.getElementById('PB_template_input_5').value));
            var c = Number(document.getElementById('PB_template_input_6').value);
            SVGstring = bushingSVG(FD, ID, L, HD, FL, c);
            valuesString = templateName + ';' + String(FD) + ';' + String(ID) + ';' + String(L) + ';' + String(HD) + ';' + String(FL) + ';' + String(c);
            break;
        case "Spacer":
            var OD = Math.abs(Number(document.getElementById('PB_template_input_1').value));
            var ID = Math.abs(Number(document.getElementById('PB_template_input_2').value));
            var L = Math.abs(Number(document.getElementById('PB_template_input_3').value));
            var c = Number(document.getElementById('PB_template_input_4').value);
            SVGstring = spacerSVG(OD, ID, L, c);
            valuesString = templateName + ';' + String(OD) + ';' + String(ID) + ';' + String(L) + ';' + String(c);
            break;
        case "Grooved Shaft":
            var OD = Math.abs(Number(document.getElementById('PB_template_input_1').value));
            var ID = Math.abs(Number(document.getElementById('PB_template_input_2').value));
            var L = Math.abs(Number(document.getElementById('PB_template_input_3').value));
            var c = Number(document.getElementById('PB_template_input_4').value);
            var numGrooves = Number(document.getElementById('PB_template_input_5').value);
            valuesString = templateName + ';' + String(OD) + ';' + String(ID) + ';' + String(L) + ';' + String(c) + ';' + String(numGrooves);
            //put all grooves into a 2-dimensional array
            var grooveArray = [];
            for(var i=0; i<numGrooves; i++) {
                var input_gd_id = Number(3*i) + Number(6);
                var input_gw_id = Number(3*i) + Number(7);
                var input_gl_id = Number(3*i) + Number(8);
                var GD = (document.getElementById('PB_template_input_'+input_gd_id) == null) ? 7 : Math.abs(Number(document.getElementById('PB_template_input_'+input_gd_id).value));
                var GW = (document.getElementById('PB_template_input_'+input_gw_id) == null) ? 2 : Math.abs(Number(document.getElementById('PB_template_input_'+input_gw_id).value)); 
                var GL = (document.getElementById('PB_template_input_'+input_gl_id) == null) ? i*3+3 : (Number(document.getElementById('PB_template_input_'+input_gl_id).value)); 
                valuesString = valuesString + ';' + String(GD) + ';' + String(GW) + ';' + String(GL);
                grooveArray[i] = [GD, GW, GL];
            }
            SVGstring = groovedShaftSVG(OD, ID, L, grooveArray, c);
            break;
        default:
            break;
    }

    SVGstringInput.value = SVGstring;
    SVGvectorizedStringInput.value = vectorizeCurvesOnly(SVGstring);
    valuesInput.value = valuesString;
    updateSVGviewer();

}

function spacerSVG(OD, ID, L, c) {
    SVGstring = '';

    if (Math.abs(c) < 0.0001) {
        //no chamfer or fillet
        SVGstring = 'M' + ID/2 + ' 0'
                    + 'L' + ID/2 + ' ' + L 
                    + 'L' + OD/2 + ' ' + L 
                    + 'L' + OD/2 + ' 0Z';
    } else {
        var typ = '';
        var f = 0;
        if (c > 0) {
            //chamfer
            typ = 'L';
            f = c;
        } else {
            //fillet
            f = -c;
            typ = 'A ' + String(f) + ' ' + String(f) + ' 0 0 0 ';
        }

        SVGstring =                   'M' + ID/2 + ' 0';
        if(ID/2 < 0.0001) { //no ID - no chamfer or fillet here
            SVGstring = SVGstring   + 'L' + ID/2 + ' ' + L; 
        } else {
            SVGstring = SVGstring   + 'L' + ID/2 + ' ' + (L-f) 
                                    + typ + (ID/2+f) + ' ' + L;
        }
        SVGstring = SVGstring   + 'L' + (OD/2-f) + ' ' + L 
                                + typ + OD/2 + ' ' + (L-f) 
                                + 'L' + OD/2 + ' ' + f
                                + typ + (OD/2-f) + ' 0Z';
    }
    return SVGstring;
}

function bushingSVG(FD, ID, L, HD, FL, c) {
    SVGstring = '';

    if (Math.abs(c) < 0.0001) {
        //no chamfer or fillet
        SVGstring = 'M' + ID/2 + ' 0'
                + 'L' + ID/2 + ' ' + L 
                + 'L' + FD/2 + ' ' + L 
                + 'L' + FD/2 + ' ' + (L-FL) 
                + 'L' + HD/2 + ' ' + (L-FL) 
                + 'L' + HD/2 + ' 0Z';
    } else {
        var typ = '';
        var f = 0;
        if (c > 0) {
            //chamfer
            typ = 'L';
            f = c;
        } else {
            //fillet
            f = -c;
            typ = 'A ' + String(f) + ' ' + String(f) + ' 0 0 0 ';
        }

        SVGstring =                   'M' + ID/2 + ' 0';
        if(ID/2 < 0.0001) { //no ID - no chamfer or fillet here
            SVGstring = SVGstring   + 'L' + ID/2 + ' ' + L; 
        } else {
            SVGstring = SVGstring   + 'L' + ID/2 + ' ' + (L-f) 
                                    + typ + (ID/2+f) + ' ' + L;
        }
        SVGstring = SVGstring       + 'L' + (FD/2-f) + ' ' + L 
                                    + typ + FD/2 + ' ' + (L-f)
                                    + 'L' + FD/2 + ' ' + (L-FL+f)
                                    + typ + (FD/2-f) + ' ' + (L-FL)
                                    + 'L' + HD/2 + ' ' + (L-FL)
                                    + 'L' + HD/2 + ' ' + f
                                    + typ + (HD/2-f) + ' 0Z';
    }
    return SVGstring;
}

function doubleBushingSVG(FD, ID, L, HD1, HL1, HD2, HL2, c) {
    SVGstring = '';

    if (Math.abs(c) < 0.0001) {
        //no chamfer or fillet
        SVGstring = 'M' + ID/2 + ' 0' 
                    + 'L' + ID/2 + ' ' + L 
                    + 'L' + HD2/2 + ' ' + L
                    + 'L' + HD2/2 + ' ' + (L-HL2) 
                    + 'L' + FD/2 + ' ' + (L-HL2) 
                    + 'L' + FD/2 + ' ' + HL1 
                    + 'L' + HD1/2 + ' ' +  HL1 
                    + 'L' + HD1/2 + ' 0Z';
    } else {
        var typ = '';
        var f = 0;
        if (c > 0) {
            //chamfer
            typ = 'L';
            f = c;
        } else {
            //fillet
            f = -c;
            typ = 'A ' + String(f) + ' ' + String(f) + ' 0 0 0 ';
        }

        SVGstring =                   'M' + ID/2 + ' 0';
        if(ID/2 < 0.0001) { //no ID - no chamfer or fillet here
            SVGstring = SVGstring   + 'L' + ID/2 + ' ' + L; 
        } else {
            SVGstring = SVGstring   + 'L' + ID/2 + ' ' + (L-f) 
                                    + typ + (ID/2+f) + ' ' + L;
        }
        SVGstring = SVGstring       + 'L' + (HD2/2-f) + ' ' + L 
                                    + typ + HD2/2 + ' ' + (L-f)
                                    + 'L' + HD2/2 + ' ' + (L-HL2) 
                                    + 'L' + (FD/2-f) + ' ' + (L-HL2) 
                                    + typ + FD/2 + ' ' + (L-HL2-f)
                                    + 'L' + FD/2 + ' ' + (HL1+f)
                                    + typ + (FD/2-f) + ' ' + HL1
                                    + 'L' + HD1/2 + ' ' + HL1
                                    + 'L' + HD1/2 + ' ' + f
                                    + typ + (HD1/2-f) + ' 0Z';
    }
    return SVGstring;
}

function groovedShaftSVG(OD, ID, L, grooveArray, c) {

    //sort the grooves by Groove Location (GL) in ascending order
    grooveArray.sort(function(a,b) { return a[2]-b[2]; });

    //construct SVG string with sorted grooves
    var numGrooves = grooveArray.length;
    var startingGroove = 0;
    var endingGroove = numGrooves;
    SVGstring = 'M' + ID/2 + ' 0';

    var GD;
    var GW;
    var GL;
    var typ = '';
    var f = 0;
    if (c > 0) {
        //chamfer
        typ = 'L';
        f = c;
    } else {
        //fillet
        f = -c;
        typ = 'A ' + String(f) + ' ' + String(f) + ' 0 0 1 ';
    }

    //check if the first groove intersects the bottom face (Y0)
    if(grooveArray[0][2] < 0) {
        //first groove intersects
        GD = Number(grooveArray[0][0]);
        GW = Number(grooveArray[0][1]);
        GL = Number(grooveArray[0][2]);
        if (Math.abs(c) < 0.0001) {
            //no chamfer or fillet
            SVGstring = SVGstring   + 'L' + GD/2 + ' 0'
                                    + 'L' + GD/2 + ' ' + (GL+GW)
                                    + 'L' + OD/2 + ' ' + (GL+GW);
        } else {
            //chamfer or fillet
            SVGstring = SVGstring   + 'L' + (GD/2-f) + ' 0'
                                    + typ + GD/2 + ' ' + f
                                    + 'L' + GD/2 + ' ' + (GL+GW)
                                    + 'L' + OD/2 + ' ' + (GL+GW);
        }
        startingGroove = 1;
    } else {
        //first groove does not intersect
        if (Math.abs(c) < 0.0001) {
            //no chamfer or fillet
            SVGstring = SVGstring   + 'L' + OD/2 + ' 0';
        } else {
            //chamfer or fillet
            SVGstring = SVGstring   + 'L' + (OD/2-f) + ' 0'
                                    + typ + OD/2 + ' ' + f;
        }
    }

    //check if last groove intersects the top face
    if((grooveArray[numGrooves-1][2]+grooveArray[numGrooves-1][1]) > L) {
        //last groove intersects
        endingGroove = numGrooves-1;
    }
    
    //middle grooves
    for(var i=startingGroove; i<endingGroove; i++) {
        GD = Number(grooveArray[i][0]);
        GW = Number(grooveArray[i][1]);
        GL = Number(grooveArray[i][2]);
        SVGstring = SVGstring   + 'L' + OD/2 + ' ' + GL 
                                + 'L' + GD/2 + ' ' + GL 
                                + 'L' + GD/2 + ' ' + (GL+GW) 
                                + 'L' + OD/2 + ' ' + (GL+GW);
    }

    //last groove 
    if(numGrooves - endingGroove > 0.5) {
        //last groove intersects
        GD = Number(grooveArray[endingGroove][0]);
        GW = Number(grooveArray[endingGroove][1]);
        GL = Number(grooveArray[endingGroove][2]);
        if (Math.abs(c) < 0.0001) {
            //no chamfer or fillet
            SVGstring = SVGstring   + 'L' + OD/2 + ' ' + GL
                                    + 'L' + GD/2 + ' ' + GL
                                    + 'L' + GD/2 + ' ' + L;
        } else {
            //chamfer or fillet
            SVGstring = SVGstring   + 'L' + OD/2 + ' ' + GL
                                    + 'L' + GD/2 + ' ' + GL
                                    + 'L' + GD/2 + ' ' + (L-f)
                                    + typ + (GD/2-f) + ' ' + L;
        }
    } else {
        if (Math.abs(c) < 0.0001) {
            //no chamfer or fillet
            SVGstring = SVGstring   + 'L' + OD/2 + ' ' + L;
        } else {
            //chamfer or fillet
            SVGstring = SVGstring   + 'L' + OD/2 + ' ' + (L-f)
                                    + typ + (OD/2-f) + ' ' + L;
        }
    }

    //return to ID
    if ((ID/2 < 0.0001) || (Math.abs(c) < 0.0001)) { 
        //no chamfer or fillet
        SVGstring = SVGstring   + 'L' + ID/2 + ' ' + L + 'Z';
    } else {
        //chamfer or fillet
        SVGstring = SVGstring   + 'L' + (ID/2+f) + ' ' + L 
                                + typ + ID/2 + ' ' + (L-f) + 'Z';
    }

    return SVGstring;
}

/************************* Upload ******************************/
let dxfContent = null;
let convertedSVG = null;

function uploadDXF() {
    const fileInput = document.getElementById("PB_fileInput");
    const file = fileInput.files[0];
    
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            dxfContent = e.target.result;
            if (dxfContent) {
                console.log("DXF read successfully");

                //convert
                try {
                    const maxSegmentLength = 0.004;
                    const stitchTolerance = 0.0001;
                    convertedSVG = DXFToSVGConverter.convert(dxfContent, maxSegmentLength, stitchTolerance);
                    updateUploadSVGviewer();
                } catch (error) {
                    console.error(error);
                }
            } else {
                console.error("could not read DXF content");
            }
        };

        reader.onerror = function() {
            console.error("Error reading file");
        };
        reader.readAsText(file);      
    }
}

function updateUploadSVGviewer() {
    if(document.getElementById("PB_Upload_SVG_Viewer") === null) { return; }
    var SVG_viewer = document.getElementById("PB_Upload_SVG_Viewer");
    var sizeParagraph = document.getElementById("PB_Upload_sizeParagraph");
    var selectProfile = document.getElementById("PB_Upload_selectProfile");
    var selectAxis = document.getElementById("PB_Upload_selectAxis");
    var htmlString = '<div class="svgWrapper">';

    if(convertedSVG === null) { 
        SVG_viewer.innerHTML = htmlString + defaultUploadSVG() + '</div>';
        sizeParagraph.style = "display:none";
        sizeParagraph.innerHTML = "";
        //selectProfile.disa
        return; 
    }

    var bbox = boundingBox_multiple(convertedSVG.closedPaths.concat(convertedSVG.openPaths));
    var viewBox = boundingBoxToSquareViewbox(bbox);
    if(viewBox == null) {
        console.error("viewBox could not be calculated");
        SVG_viewer.innerHTML = htmlString + defaultUploadSVG() + '</div>';
        sizeParagraph.style = "display:none";
        sizeParagraph.innerHTML = "";
        return;
    }

    //Size confirmation text
    var units = uploadUnits();
    sizeParagraph.style = "display:flex";
    sizeParagraph.innerHTML = "Overall Size: " + parseFloat((bbox.width).toFixed(3)) + units + " x " + parseFloat((bbox.height).toFixed(3)) + units;

    //SVG viewer
    var strokeWidth = getStrokeWidth(viewBox);
    htmlString += '<svg xmlns="http://www.w3.org/2000/svg" id="PB_Create_SVG" preserveAspectRatio="xMidYMid meet" viewBox="'+viewBox+'">';
    convertedSVG.closedPaths.forEach((pathData, index) => {
        htmlString += '<path d="' + pathData + '" style= "fill:#BBB;stroke:#000;stroke-width:'+strokeWidth+'" transform="scale(1, -1)"/>';
    });
    convertedSVG.openPaths.forEach((pathData, index) => {
        htmlString += '<path d="' + pathData + '" style= "fill:none;stroke:#000;stroke-width:'+strokeWidth+';stroke-dasharray:'+2*strokeWidth+','+2*strokeWidth+'" transform="scale(1, -1)"/>';
    });
    htmlString += '</svg>';    
    htmlString += '</div>';
    SVG_viewer.innerHTML = htmlString;
}

function boundingBox_multiple(paths) {
    if (paths.length === 0) return null;
    
    let minX = Infinity, minY = Infinity;
    let maxX = -Infinity, maxY = -Infinity;
    
    paths.forEach(pathData => {
        const commands = pathData.match(/[MLZ][^MLZ]*/g) || [];
    
        commands.forEach(cmd => {
            if (cmd[0] === 'Z') return;
            
            const coords = cmd.slice(1).trim().split(/\s+/).map(parseFloat);
            for (let i = 0; i < coords.length; i += 2) {
            const x = coords[i];
            const y = coords[i + 1];
            if (!isNaN(x) && !isNaN(y)) {
                minX = Math.min(minX, x);
                maxX = Math.max(maxX, x);
                minY = Math.min(minY, y);
                maxY = Math.max(maxY, y);
            }
            }
        });
    });
    
    return {
        minX, minY, maxX, maxY,
        width: maxX - minX,
        height: maxY - minY
    };
}

function boundingBoxToSquareViewbox(bbox) {
    if (bbox === null) { return null; }
    var xSpan = bbox.width * 1.5;
    var ySpan = bbox.height * 1.5;
    var xCenter = (Number(bbox.minX) + Number(bbox.maxX))/2;
    var yCenter = (Number(bbox.minY) + Number(bbox.maxY))/2;
    if (xSpan > ySpan) {
        ySpan = xSpan;
    } else if (ySpan > xSpan) {
        xSpan = ySpan;
    }
    var yStart = -yCenter - ySpan/2;
    var xStart = xCenter - xSpan/2;
    return xStart + ' ' + yStart + ' ' + xSpan + ' ' + ySpan;
}

function defaultUploadSVG() {
    var html = '<svg xmlns="http://www.w3.org/2000/svg" id="PB_Create_SVG" viewBox="0 0 100 100" preserveAspectRatio="xMidYMid meet">';
    html += '<text x="50" y="50" text-anchor="middle" fill="#000" font-size="3">Upload a DXF file to view</text>';
    html += '</svg>';
    return html;
}

function uploadUnits() {
    if(convertedSVG === null) { return 'in'; }
    const normalized = convertedSVG.units.toLowerCase().trim();
    if (normalized.includes('mm') || normalized.includes('millimeter') || normalized.includes('millimeters')) {
        return 'mm';
    }
    return 'in';
}


/************************ SVG viewer **************************/
function updateSVGviewer() {

    if(document.getElementById("PB_Create_SVG_Viewer") === null) { return; }

    
    var wizardStep = document.getElementById("PB_stepNumber").value;
    var profileType = document.getElementById("PB_profile").value;
    var htmlString = '';
    if(wizardStep == 0) {
        if(profileType == 3) {
            ////in template page add button for toggling the top/profile view
            htmlString += '<button onclick="toggleTemplateView();" >SHOW DIMENSION DRAWING</button>';
        }
    } else if (wizardStep == 2) {
        //in gear page add button for toggling the top/profile view
        var switchText = "TOP VIEW"; if (!profileView) { switchText = "PROFILE VIEW"; }
        htmlString += '<button id="PB_Create_switchGearView" onclick="toggleGearView();" >'+switchText+'</button>';
    }

    htmlString += '<div class="svgWrapper">';
    if (profileView) {
        htmlString += displayProfileSVG();
    } else {
        htmlString += displayTopViewSVG();
    }
    htmlString += '</div>';

    var SVG_viewer = document.getElementById("PB_Create_SVG_Viewer");
    SVG_viewer.innerHTML = htmlString;

    createLegend();

}

function displayProfileSVG() {

    var wizardStep = document.getElementById("PB_stepNumber").value;
    var htmlString = '';
    var SVGstring = document.getElementById("PB_Create_SVGstring").value;
    var viewBox = getViewBox(SVGstring);
    var strokeWidth = getStrokeWidth(viewBox);

    htmlString += '<svg xmlns="http://www.w3.org/2000/svg" id="PB_Create_SVG" preserveAspectRatio="xMidYMid meet" viewBox="'+viewBox+'">';

    //draw path and its mirror
    htmlString += '<path id="PB_Create_SVG_path" d="' + SVGstring + '" style= "fill:#BBB;stroke:#000;stroke-width:'+strokeWidth+'" transform="scale(1, -1)"/>';
    htmlString += '<path id="PB_Create_SVG_mirror" d="' + SVGstring + '" style= "fill:#BBB;stroke:#000;stroke-width:'+strokeWidth/2+'" transform="scale(-1, -1)"/>';

    
    //in create mode, highlight selected line
    var profileType = document.getElementById("PB_profile").value;
    
    if((profileType == 2) && (wizardStep == 0)) {
        //2 = create profile
        var table = document.getElementById("createProfileTable");
    
        if (table.hasAttribute("selectedRow")) {
            var rows = table.getElementsByTagName("tr");
            var rowNum = table.getAttribute("selectedRow");
            var selectedRow = rows[rowNum];
            var argArray = selectedRow.getElementsByTagName("input");
            //dot at end point
            htmlString += '<circle r="'+strokeWidth*2.5+'" cx="' + argArray[0].value + '" cy="' + argArray[1].value + '" style="fill:#03a9f4" transform="scale(1, -1)"/>';
            if(rowNum != 1) {
                //path from previous point to selected point
                selectedRow = rows[rowNum-1];
                argArray = selectedRow.getElementsByTagName("input");
                htmlString += '<path d="M ' + argArray[0].value + ' ' + argArray[1].value + rowToSVGstring(rows[rowNum]) + '" style= "stroke:#03a9f4;stroke-width:'+2*strokeWidth+';fill:none" transform="scale(1, -1)"/>';
            }
        }
    }
    //in material page onwards, include live center if enabled
    if(wizardStep >= 1) {
        var materialDetails = document.getElementById("PB_material").value.split(';');
        var liveCenterEnabled = false;
        if(materialDetails.length > 1) {
            if(materialDetails[1] === 'LC') {
                liveCenterEnabled = true;
            }
        }
        if (liveCenterEnabled) {

            var jsonString = document.getElementById("PB_liveCenterDrill").value.replaceAll("`", "\"");
            var LCD = JSON.parse(jsonString);
            var LCShift = -LCD.xShift - LCD.LCdepth;
            var CDShift = -LCD.xShift - LCD.CDdepth;
            var yScale = -1; if (LCD.orientation % 2) { yScale = 1; }
            
            //center drill
            if (LCD.CDsvg.length != 0) {
                htmlString += '<path id="PB_centerDrill_path" d="'+LCD.CDsvg+'" style="fill:#DDD;stroke:#000;stroke-width:'+strokeWidth+'" transform="scale(1, '+yScale+') translate(0,'+CDShift+')"/>';
            }

            //live center
            htmlString += '<path id="PB_liveCenter_path" d="'+LCD.LCsvg+'" style="fill:rgba(255,255,0,0.2);stroke:#000;stroke-width:'+strokeWidth+'" transform="scale(1, '+yScale+') translate(0,'+LCShift+') rotate(90)"/>';
        }
    }

    

    //in gear page onwards, include tooth lines
    if(wizardStep >= 2) {
        //in gear page, include gear pitch diameter and dedendum path
        var gearDetails = document.getElementById("PB_gearDetails").value;
        var numGears = Number(gearDetails.split(";").length) - 1;
        var profileUnits = document.getElementById("PB_Create_units_").value;
        var selectedGear = -1;
        var toothColor = 'rgba(204,17,17,0.5)';
        if(wizardStep == 2) {
            //identify selected gear
            var PB_gearAccordion = document.getElementById("PB_gearAccordion");
            if(!PB_gearAccordion.hasAttribute("selectedGear")) {
                PB_gearAccordion.setAttribute("selectedGear", -1);
            }
            selectedGear = PB_gearAccordion.getAttribute("selectedGear");
        }
        for (var i = 0; i < numGears; i++) {
            if(wizardStep == 2) {
                if (i == selectedGear) {
                    toothColor = 'rgba(204,17,17,0.5)';
                } else {
                    toothColor = 'rgba(85,85,85,0.3)';
                }
                htmlString += gearCutPathSVG(i, gearDetails, profileUnits, (i == selectedGear), strokeWidth);
                htmlString += '<g id="PB_Create_gear_toothLine_'+i+'" stroke="'+toothColor+'" stroke-width="'+strokeWidth*1.2+'" transform="scale(1, -1)">' + toothPathSVG(i, gearDetails, profileUnits) + '</g>';
            } else {
                htmlString += '<g id="PB_Create_gear_toothLine_'+i+'" stroke="'+toothColor+'" stroke-width="'+strokeWidth*1.2+'" transform="scale(1, -1)">' + toothPathSVG(i, gearDetails, profileUnits) + '</g>';
            }
        }

        
    }

    var viewData = viewBox.split(' ');

    //Y-axis (axis of rotation)
    htmlString += '<path d="M 0 ' + viewData[1] + 'L 0 ' + (Number(viewData[1]) + Number(viewData[3])) + '" style= "fill:none;stroke:#000;stroke-dasharray:'+2*strokeWidth+','+2*strokeWidth+';stroke-width:'+strokeWidth+'"/>';

    //X-axis
    htmlString += '<path d="M ' + viewData[0] + ' 0L ' + (Number(viewData[0]) + Number(viewData[2])) + ' 0" style= "fill:none;stroke:#000;stroke-dasharray:'+2*strokeWidth+','+2*strokeWidth+';stroke-width:'+strokeWidth+'"/>';

    htmlString += '</svg>';    
    return htmlString;
}

function displayTopViewSVG() {

    var wizardStep = document.getElementById("PB_stepNumber").value;
    var htmlString = '';

    var SVGstring = document.getElementById("PB_Create_SVGstring").value;
    var bbox = boundingBox(SVGstring);

    var insideRadius = bbox.x;
    var outsideRadius = Number(bbox.x) + Number(bbox.width);
    var xSpan = outsideRadius * 3;
    var xStart = -xSpan/2
    var strokeWidth = xSpan / 300;

    htmlString += '<svg xmlns="http://www.w3.org/2000/svg" id="PB_Create_SVG" preserveAspectRatio="xMidYMid meet" viewBox="' + xStart + ' ' + xStart + ' ' + xSpan + ' ' + xSpan + '">';

    //OD circle
    htmlString += '<circle cx="0" cy="0" r="'+outsideRadius+'" style= "fill:#AAA;stroke:#000;stroke-width:'+strokeWidth+'"/>';
    //ID circle
    if (insideRadius > 0.0001) {
        htmlString += '<circle cx="0" cy="0" r="'+insideRadius+'" style= "fill:#DDD;stroke:#000;stroke-width:'+strokeWidth+'"/>';
    }

    //in gear page, include tooth profile and pitch/addendum circles
    if(wizardStep == 2) {
        //2 = gear page
        var gearDetails = document.getElementById("PB_gearDetails").value;
        var numGears = Number(gearDetails.split(";").length) - 1;
        var profileUnits = document.getElementById("PB_Create_units_").value;
        var selectedGear = -1;
        //identify selected gear
        var PB_gearAccordion = document.getElementById("PB_gearAccordion");
        if(!PB_gearAccordion.hasAttribute("selectedGear")) {
            PB_gearAccordion.setAttribute("selectedGear", -1);
        }
        selectedGear = PB_gearAccordion.getAttribute("selectedGear");
        for (var i = 0; i < numGears; i++) {
            if(i == selectedGear) {
                htmlString += toothProfileSVG(i, gearDetails, profileUnits, strokeWidth);
            }
        }
    }    

    htmlString += '</svg>';

    return htmlString;
}

function createLegend() {

  const svg = document.getElementById("PB_Create_SVG");
  if (!svg) { return; }

  var legendHeight = 0;
  var legendWidth = 100;
  var startX = 0;
  var startY = 0;

  var lineLength = 8;
  var spacing = 2;
  var fontSize = 2.5;
  var strokeWidth = 0.5;

  // Create the legend container (white box)
  const legendGroup = document.createElementNS("http://www.w3.org/2000/svg", "g");
  const legendBox = document.createElementNS("http://www.w3.org/2000/svg", "rect");
  legendBox.setAttribute("x", startX);
  legendBox.setAttribute("y", startY);
  legendBox.setAttribute("width", legendWidth);
  legendBox.setAttribute("fill", "white");
  //legendBox.setAttribute("stroke", "black");
  //legendBox.setAttribute("stroke-width", strokeWidth);
  legendGroup.appendChild(legendBox);

  let cursorX = startX + spacing;
  let cursorY = startY + fontSize * 1.5;

  //iterate through SVG elements and add legend entries for specific ones
  const elements = svg.children;
  var isInLegend = false;
  var lineText = "";
  var numGears = Number(document.getElementById("PB_gearDetails").value.split(";").length) - 1;
  var gearNum = "";
  var color = "";
  var dashArray = "";
  for(var i = 0; i < elements.length; i++) {

    isInLegend = false;
    if(elements[i].id.includes("PB_Create_gear_dedendum_mirror_")) {
        gearNum = elements[i].id.split("PB_Create_gear_dedendum_mirror_")[1];
        color = elements[i].getAttribute("stroke");
        dashArray = "1,1";
        isInLegend = true;
        lineText = "Dedendum Cut Line"; if(numGears > 1) { lineText += " (Gear " + gearNum + ")"; }
    } else if(elements[i].id.includes("PB_Create_gear_addendum_mirror_")) {
        gearNum = elements[i].id.split("PB_Create_gear_addendum_mirror_")[1];
        color = elements[i].getAttribute("stroke");
        dashArray = "1,1";
        isInLegend = true;
        lineText = "Addendum Cut Line"; if(numGears > 1) { lineText += " (Gear " + gearNum + ")"; }
    } else if(elements[i].id.includes("PB_Create_gear_pitch_mirror_")) {
        gearNum = elements[i].id.split("PB_Create_gear_pitch_mirror_")[1];
        color = elements[i].getAttribute("stroke");
        dashArray = "1,1";
        isInLegend = true;
        lineText = "Pitch Line"; if(numGears > 1) { lineText += " (Gear " + gearNum + ")"; }
    } else if(elements[i].id.includes("PB_Create_gear_toothLine_")) {
        gearNum = elements[i].id.split("PB_Create_gear_toothLine_")[1];
        color = elements[i].getAttribute("stroke");
        dashArray = "1,0";
        isInLegend = true;
        lineText = "Tooth Path"; if(numGears > 1) { lineText += " (Gear " + gearNum + ")"; }
    } else if(elements[i].id.includes("PB_Create_gear_dedendum_circle_")) {
        gearNum = elements[i].id.split("PB_Create_gear_dedendum_circle_")[1];
        color = elements[i].getAttribute("stroke");
        dashArray = "1,1";
        isInLegend = true;
        lineText = "Dedendum Circle"; if(numGears > 1) { lineText += " (Gear " + gearNum + ")"; }
    } else if(elements[i].id.includes("PB_Create_gear_pitch_circle_")) {
        gearNum = elements[i].id.split("PB_Create_gear_pitch_circle_")[1];
        color = elements[i].getAttribute("stroke");
        dashArray = "1,1";
        isInLegend = true;
        lineText = "Pitch Circle"; if(numGears > 1) { lineText += " (Gear " + gearNum + ")"; }
    } else if(elements[i].id.includes("PB_Create_gear_addendum_circle_")) {
        gearNum = elements[i].id.split("PB_Create_gear_addendum_circle_")[1];
        color = elements[i].getAttribute("stroke");
        dashArray = "1,1";
        isInLegend = true;
        lineText = "Addendum Circle"; if(numGears > 1) { lineText += " (Gear " + gearNum + ")"; }
    } else if(elements[i].id.includes("PB_Create_gear_toothProfile_")) {
        gearNum = elements[i].id.split("PB_Create_gear_toothProfile_")[1];
        color = elements[i].getAttribute("stroke");
        dashArray = "1,0";
        isInLegend = true;
        lineText = "Tooth Profile"; if(numGears > 1) { lineText += " (Gear " + gearNum + ")"; }
    } else if(elements[i].id.includes("PB_liveCenter_path")) {
        color = "#FF0"
        dashArray = "1,0";
        isInLegend = true;
        lineText = "Live Center"; 
    }

    

    if (isInLegend) {
        const textLength = lineText.length * fontSize * 0.6; // Rough width estimate
        const totalWidth = lineLength + spacing + textLength + spacing;

        // Word wrap to next line if exceeding width
        if (cursorX + totalWidth > startX + legendWidth) {
            cursorX = startX + spacing;
            cursorY += fontSize * 1.8;
        }

        // Dashed line
        const line = document.createElementNS("http://www.w3.org/2000/svg", "line");
        line.setAttribute("x1", cursorX);
        line.setAttribute("y1", cursorY);
        line.setAttribute("x2", cursorX + lineLength);
        line.setAttribute("y2", cursorY);
        line.setAttribute("stroke", color);  //get color
        line.setAttribute("stroke-width", strokeWidth);
        line.setAttribute("stroke-dasharray", dashArray);
        legendGroup.appendChild(line);
        
        // Text label
        const text = document.createElementNS("http://www.w3.org/2000/svg", "text");
        text.setAttribute("x", cursorX + lineLength + spacing);
        text.setAttribute("y", cursorY + fontSize * 0.35);
        text.setAttribute("font-size", fontSize);
        text.setAttribute("fill", "black");
        text.textContent = lineText;
        legendGroup.appendChild(text);

        // Move cursor to next item
        cursorX += totalWidth;
    }
  }

  legendHeight = Number(cursorY) + Number(fontSize*1);
  legendBox.setAttribute("height", legendHeight);

  if(legendGroup.children.length > 1) {
    //only add if there are entries in the legend
    const legendSVG = document.createElementNS("http://www.w3.org/2000/svg", "svg");
    legendSVG.id = "PB_Create_SVG_legend";
    legendSVG.preserveAspectRatio = "xMidYMid meet";
    legendSVG.appendChild(legendGroup);
    legendSVG.viewBox.baseVal.x = startX;
    legendSVG.viewBox.baseVal.y = startY;
    legendSVG.viewBox.baseVal.width = legendWidth;
    legendSVG.viewBox.baseVal.height = legendHeight;

    const container = document.getElementById("PB_Create_SVG_Viewer");
    container.appendChild(legendSVG);
  } else {
    legendGroup.remove();
  }

  
}

function getViewBox(SVGstring) {
    var bbox = boundingBox(SVGstring);
    var xSpan = (bbox.x + bbox.width) * 3;
    var ySpan = bbox.height * 1.5;
    //make the viewbox square
    var yCenter = -Number(bbox.y) - Number(bbox.height/2);
    if (xSpan > ySpan) {
        ySpan = xSpan;
    } else if (ySpan > xSpan) {
        xSpan = ySpan;
    }
    var yStart = yCenter - ySpan/2;
    var xStart = -xSpan/2;
    return xStart + ' ' + yStart + ' ' + xSpan + ' ' + ySpan;
}

function getStrokeWidth(viewBox) {
    return viewBox.split(' ')[2]/300;
}

function toggleGearView() {
    profileView = !profileView;
    updateSVGviewer();
}

//works for all SVG paths
function boundingBox(SVGstring) {
    //create an invisible SVG element to run native SVG commands with
    let tempDiv = document.createElement('div');
    tempDiv.setAttribute('style', "position:absolute; visibility:hidden; width:0; height:0");
    document.body.appendChild(tempDiv);
    var htmlString = '<svg><path id="tempPath" d="' + SVGstring + '"/></svg>';
    tempDiv.innerHTML = htmlString;
    var tempPath = document.getElementById("tempPath");
    var bbox = tempPath.getBBox();
    document.body.removeChild(tempDiv);
    return bbox;
}

//works for all SVG paths
//SVGstring must have an "M" start point
//return value does not include 'M' start or 'Z' end points
function vectorizePath(SVGstring, resolution) {

    //create an invisible SVG element to run native SVG commands with
    let tempDiv = document.createElement('div');
    tempDiv.setAttribute('style', "position:absolute; visibility:hidden; width:0; height:0");
    document.body.appendChild(tempDiv);
    var htmlString = '<svg><path id="tempPath" d="' + SVGstring + '"/></svg>';
    tempDiv.innerHTML = htmlString;
    var tempPath = document.getElementById("tempPath");

    //generate short lines in place of path
    var l = tempPath.getTotalLength();
    var p;
    var d = "";
    if(l > resolution) {
        for(var i = resolution; i < l; i += resolution) {
            p = tempPath.getPointAtLength(i);
            d+=`L${p.x.toFixed(4)} ${p.y.toFixed(4)}`;
        }
    }
    //end point (not a z, just capturing where the path ended)
    p = tempPath.getPointAtLength(l);
    d+=`L${p.x} ${p.y}`;
        
    document.body.removeChild(tempDiv);
    return d;
}

//works for all SVG paths
function splitSVGlines(SVGstring) {
    var outputArray = [];
    var lineTypeMatchPattern = /([MLHVCSQTAZ])/ig;
    var lineTypeArray = SVGstring.split(lineTypeMatchPattern).filter(function(k){return k});
    var lineTypeArrayLength = lineTypeArray.length;
    //lineTypeArray contains alternating elements of lineType (example: {L}) followed by their arguments (example: { 6.35 6}) 

    for(var i = 1; i < lineTypeArrayLength; i=i+2) {
        outputArray.push(lineTypeArray[i-1] + lineTypeArray[i]);
    }

    if(lineTypeArrayLength % 2) {
        //odd number of elements in lineTypeArray (probably the closing Z) 
        outputArray.push(lineTypeArray[lineTypeArrayLength-1]);
    }
    
    return outputArray;
}

//works for all SVG paths
function vectorizeCurvesOnly(SVGstring) {

    var resolution = 0.004; if (document.getElementById("PB_Create_units_").value == "mm") { resolution = 0.1; }

    var segmentArray = splitSVGlines(SVGstring);
    var buildString = "";
    for(var i = 0; i < segmentArray.length; i++) {
        if (segmentArray[i].charAt(0).match(/[(MLZ)]/ig)) {
            //lines, start, and end points
            buildString += segmentArray[i];
        } else {
            //all other path elements (arcs, bezier curves, etc.)
            //add previous path's x and y as a start point
            var lineType = segmentArray[i-1].charAt(0);
            var data = segmentArray[i-1].substring(1);
            var dataArray = data.split(" ").filter(function(k){return k});
            var tempString = "";
            if (lineType.match(/[(a-z)]/)) { tempString = "m"; } else { tempString = "M"; }
            tempString += (dataArray[(dataArray.length)-2] + " " + dataArray[(dataArray.length)-1] + segmentArray[i]);
            //vectorize
            buildString += vectorizePath(tempString, resolution);
        }
    }
    return buildString;
}

/*************************** materials ******************************/

function onloadMaterialPage() {

    //get details from PB_material input
    var materialDetails = document.getElementById("PB_material").value.split(';');
    var liveCenterEnabled = false;
    var material = '';
    if(materialDetails.length > 1) {
        if(materialDetails[1] === 'LC') {
            liveCenterEnabled = true;
        }
        material = materialDetails[0];
    }
    var quantity = document.getElementById("PB_quantity").value;

    //enable/disable live center
    document.getElementById("PB_liveCenter").checked = liveCenterEnabled;
    //enter quantity
    document.getElementById("PB_materialQuantity").value = quantity;

    //select chosen material
    var table = document.getElementById("PB_materialTable_noLC");
    if(liveCenterEnabled) { table = document.getElementById("PB_materialTable_LC"); }
    var rows = table.getElementsByTagName("tr");
    var index = 0;
    for(var i=1; i<rows.length; i++) {
        var data = rows[i].getElementsByTagName("td");
        if(data[0].innerHTML == material) {
            index = i;
        }
    }
    if(index > 0) {
        materialSelectRow(rows[index]);
    }

    //load pricing
    changeQuantity_materialPage();
    updateMaterial();
}

function materialSelectRow(row) {
    var table_noLC = document.getElementById("PB_materialTable_noLC");
    var rows_noLC = table_noLC.getElementsByTagName("tr");
    table_noLC.setAttribute("selectedRow", row.rowIndex);

    var table_LC = document.getElementById("PB_materialTable_LC");
    var rows_LC = table_LC.getElementsByTagName("tr");
    table_LC.setAttribute("selectedRow", row.rowIndex);

    //deselect all rows
    for(var i = 0; i < rows_noLC.length; i++) {
        rows_LC[i].setAttribute('selected','false');
        rows_noLC[i].setAttribute('selected','false');
    }
    //select only the clicked row - both tables
    rows_LC[row.rowIndex].setAttribute('selected','true');
    rows_noLC[row.rowIndex].setAttribute('selected','true');

    updateMaterial();   
}

function updateMaterial() {

    //check if materials page is loaded up
    var LCenable = document.getElementById("PB_liveCenter");
    if (LCenable == null) { return; }

    var LCenabled = LCenable.checked;

    //write material into "PB_material" input
    var materialInput = document.getElementById("PB_material");
    var modifier = ';';
    var table;
    if (LCenabled) {
        modifier += 'LC';
        table = document.getElementById("PB_materialTable_LC");
        table.setAttribute('style', 'display:table');
        document.getElementById("PB_materialTable_noLC").setAttribute('style', 'display:none');
    } else {
        modifier += 'noLC';
        table = document.getElementById("PB_materialTable_noLC");
        table.setAttribute('style', 'display:table');
        document.getElementById("PB_materialTable_LC").setAttribute('style', 'display:none');
    }
    if (table.hasAttribute('selectedRow')) {
        var row =  table.getElementsByTagName("tr")[table.getAttribute("selectedRow")];
        var row_data = row.getElementsByTagName("td");
        materialInput.setAttribute('value', row_data[0].innerText + modifier);
    } else {
        materialInput.setAttribute('value', modifier);
    }

    //write live center and center drill details to 'PB_liveCenterDrill' input
    var LCDinput = document.getElementById("PB_liveCenterDrill");
    if(LCenabled) {
        //get live center depth
        var table = document.getElementById('PB_materialTable_LC');
        var selectedRowIndex = 1;
        if(table.hasAttribute("selectedRow")) {
            selectedRowIndex = table.getAttribute("selectedRow");
        }
        var rows = table.getElementsByTagName("tr");
        var data = rows[selectedRowIndex].getElementsByTagName("td"); 
        var jsonString = data[5].textContent;
        LCDinput.setAttribute('value', jsonString);
    } else {
        LCDinput.setAttribute('value', '');
    }
    
    updateSVGviewer();
}

function changeQuantity_materialPage() {
    //check if materials page is loaded up
    var LCenable = document.getElementById("PB_liveCenter");
    if (LCenable == null) { return; }

    var quantity = parseInt(document.getElementById("PB_materialQuantity").value);

    //save to official counter
    document.getElementById("PB_quantity").value = quantity;

    //noLC table
    var table = document.getElementById("PB_materialTable_noLC");
    var rows = table.getElementsByTagName("tr");
    for(var i=1; i<rows.length; i++) {
        var row_data = rows[i].getElementsByTagName("td");
        var A = parseFloat(row_data[3].textContent);
        var B = parseFloat(row_data[4].textContent);
        var prices = getPrices(A, B, quantity);
        if(rows[i].getAttribute('disabled') == 'true') {
            row_data[1].textContent = '';
            row_data[2].textContent = '';
        } else {
            row_data[1].textContent = '$' + prices[0];
            row_data[2].textContent = '$' + prices[1];
        }
    }

    //LC table
    var table = document.getElementById("PB_materialTable_LC");
    var rows = table.getElementsByTagName("tr");
    for(var i=1; i<rows.length; i++) {
        var row_data = rows[i].getElementsByTagName("td");
        var A = parseFloat(row_data[3].textContent);
        var B = parseFloat(row_data[4].textContent);
        var prices = getPrices(A, B, quantity);
        if(rows[i].getAttribute('disabled') == 'true') {
            row_data[1].textContent = '';
            row_data[2].textContent = '';
        } else {
            row_data[1].textContent = '$' + prices[0];
            row_data[2].textContent = '$' + prices[1];
        }
    }
}


/***************************** pricing *********************************/
function gearPricingConstants(pc, gearDetails = '') {

    var gears = gearDetails.split(";");
    var numGears = Number(gears.length) - 1;
    var profileUnits = document.getElementById("PB_Create_units_").value;

    var stockOD = pc.stockOD;
    var toolChanges = pc.toolChanges;
    var acetalMachineTime = pc.acetalMachineTime;
    var usedLength = pc.usedLength;
    var requiredStickout = pc.requiredStickout;

    if (numGears > 0) {
        for(var i=0; i<numGears; i++) {
            const G = gearMath(i, gearDetails, profileUnits, "in");
            const hobInfo = getHobInfo(G);
            var hobRadius = hobInfo.radius; 
            var hobCLz = Number(G.pitchRadius) + Number(hobRadius) + Number(G.addendum);
            var hobCLx = Number(pc.xShift) + Number(G.endPos);
            if (pc.orientation % 2) { hobCLx = Number(pc.xShift) + Number(G.startPos); }
            
            var hobDetails = hobbingDetails(hobInfo, G);
            var gearUsedLength = Math.abs(hobCLx) + Math.min(Math.abs(hobDetails.majorR), Math.abs(hobDetails.d));        //the amount of stock that is affected by the hobbing tool. Could be longer or shorter than the "usedLength" arleady defined.
            if(hobCLz > stockOD/2) {
                gearUsedLength = Math.abs(hobCLx) + hobDetails.majorR*Math.sqrt(1 - Math.pow((stockOD/2 - hobCLz)/hobDetails.minorR,2));
                if(isNaN(gearUsedLength)) { gearUsedLength = 0; }
                gearUsedLength = Math.min(gearUsedLength, Math.abs(hobCLx) + Math.abs(hobDetails.d));
            }
            
            gearUsedLength += 0.01;    //cleanup facing operation at the beginning of every program
            var gearSA = 2.0*Math.PI * Number(G.pitchRadius) * Math.abs(G.startPos - G.endPos);
            toolChanges = Number(toolChanges) + Number(1);
            acetalMachineTime = Number(acetalMachineTime) + Number(gearSA * 70);    //it takes roughly 70 seconds to machine 1 sq in of gear in acetal
            usedLength = Math.max(usedLength, gearUsedLength);
            requiredStickout = Number(pc.chuckClearance) + Number(usedLength);

        }
    }

    //parts per bar calculation
    var barLength = 12;
    if (stockOD >= pc.thruSpindle) {
        var bigBarLength = Math.max(Number(stockOD * pc.maxLDratio) + Number(pc.handleLength)        //if multiple parts fit in a big bar that can't fit through the spindle, determine a safe stickout length and cut to that length
                        , Number(requiredStickout) + Number(pc.handleLength));             //if only one part can safely fit in the stickout length, cut to that length
        barLength = Math.min(bigBarLength, barLength);
    }
    var partsPerBar = Math.floor((barLength-pc.handleLength-pc.chuckClearance) / usedLength);
    if(partsPerBar <= 0) { partsPerBar = 1; }

    //lead time restocking penalty
    var LTthreshold = Math.round(pc.barsInStock * partsPerBar * 12 / barLength);

    const pricingConstants = { stdLeadTime: pc.stdLeadTime,
                                extraLeadTimeQuantity: pc.extraLeadTimeQuantity, 
                                holidays: pc.holidays,
                                weekend_days: pc.weekend_days,
                                barCost: pc.barCost,
                                handleCost: pc.handleCost,
                                machineCostPerMinute: pc.machineCostPerMinute,
                                machineCostPerToolChange: pc.machineCostPerToolChange,
                                oneTimePackagingCost: pc.oneTimePackagingCost,
                                perPartPackagingCost: pc.perPartPackagingCost,
                                handleLength: pc.handleLength,
                                thruSpindle: pc.thruSpindle,
                                machineTimeAcetalMultiplier: pc.machineTimeAcetalMultiplier,
                                maxLDratio: pc.maxLDratio,
                                stockOD: pc.stockOD,
                                barsInStock: pc.barsInStock,
                                requiredStickout: requiredStickout,
                                usedLength: usedLength,
                                toolChanges: toolChanges,
                                acetalMachineTime: acetalMachineTime,
                                chuckClearance: pc.chuckClearance,
                                orientation: pc.orientation,
                                xShift: pc.xShift,
                                shippingWeight: pc.shippingWeight,
                                shippingVolume: pc.shippingVolume,
                                barLength: barLength,
                                partsPerBar: partsPerBar,
                                LTthreshold: LTthreshold,
                                LTpenalty: pc.LTpenalty };
    return pricingConstants;
}

function priceAndShipDate(pc, qty) {

    var oneTime = pc.handleCost * (pc.handleLength + pc.chuckClearance) / 12   //cost of unused stock material
                + pc.oneTimePackagingCost;                                          //cost of box

    var perPart = pc.barCost * pc.barLength / 12 / pc.partsPerBar              //cost of material
                + pc.acetalMachineTime * pc.machineTimeAcetalMultiplier * pc.machineCostPerMinute / 60  //cost of machining time
                + pc.toolChanges * pc.machineCostPerToolChange                  //cost of tool changes
                + pc.perPartPackagingCost;                                          //cost of packaging

    var priceEach = (oneTime / qty + perPart).toFixed(2);
    var priceTotal = (priceEach * qty).toFixed(2);
    
    var leadTime = pc.stdLeadTime;
    if(qty > pc.LTthreshold) {
        leadTime += pc.LTpenalty;              //restocking time (if qty in stock is too low)
    }
    leadTime += Math.floor(qty / pc.extraLeadTimeQuantity);              //high quantity penalty
    leadTime = Math.min(leadTime, 30);                                     //cap at 30 working days
    startDate = new Date();
    shipDate = estimateFinishDate(startDate, leadTime, JSON.parse(pc.holidays), JSON.parse(pc.weekend_days));

    const prices = { priceEach: priceEach, 
                    priceTotal: priceTotal, 
                    shipDate: shipDate, 
                    oneTime: oneTime, 
                    perPart: perPart, 
                    leadTime: leadTime };
    return prices;
}

function estimateFinishDate(startDate, duration, holidays = [], weekendDays = [0, 6]) {
  const date = startDate instanceof Date ? new Date(startDate) : new Date(startDate);
  const holidaySet = new Set(holidays);
  let daysAdded = 0;

  while (daysAdded < duration) {
    // Advance one day
    date.setDate(date.getDate() + 1);

    const dayOfWeek = date.getDay(); // 0=Sunday, 6=Saturday
    const dateStr = date.toISOString().slice(0, 10); // 'YYYY-MM-DD'

    const isWeekend = weekendDays.includes(dayOfWeek);
    const isHoliday = holidaySet.has(dateStr);

    if (!isWeekend && !isHoliday) {
      daysAdded++;
    }
  }

  return date;
}

function changeQuantity_priceBox() {
    var quantity = parseInt(document.getElementById("PB_pricingQty").value);
    var stepNumber = document.getElementById("PB_stepNumber").value;
    var pricingConstants = JSON.parse(document.getElementById('PB_pricingJSON').textContent);

    //save qty to official counter
    document.getElementById("PB_quantity").value = quantity;
    
    //modifictions - ONLY DO THE MODIFICATION FOR THE CURRENT PAGE
    //assume the server does the modifications for all previous pages
    //gear modification
    if(stepNumber == 2) { 
        pricingConstants = gearPricingConstants(pricingConstants, document.getElementById("PB_gearDetails").value);
    }

    var prices = priceAndShipDate(pricingConstants, quantity);

    //format ship date
    const date = prices.shipDate;
    const year = date.getFullYear();
    const month = date.toLocaleString('en', { month: 'short' }); // "Oct"
    const day = String(date.getDate()).padStart(2, '0');
    const shipDate = `${year}-${month}-${day}`;

    document.getElementById('PB_pricingUnit').textContent = "Each: $" + prices.priceEach;
    document.getElementById('PB_pricingTotal').textContent = "Total: $" + prices.priceTotal;
    document.getElementById('PB_leadTime').textContent = "Est Ship: " + shipDate;
}

function getPrices(A, B, qty) {
    var unitPrice = (A + B/qty).toFixed(2);
    var totalPrice = (unitPrice * qty).toFixed(2);
    return [unitPrice, totalPrice];
}


/********************************* gears ********************************/

function switchModuleDP(gearNumber) {
    
    var PB_stepNumber = parseInt(document.getElementById("PB_stepNumber").value);
    if (PB_stepNumber !== 2) { return; }
    var numGears = Number(document.getElementById("PB_gearDetails").value.split(";").length) - 1;
    if(gearNumber >= numGears) {
        return;
    }

    var i = gearNumber;
        var gearUnitCB = document.getElementById("PB_Gear_U_"+i);
        var moduleSelectLabel = document.getElementById("PB_module_L_"+i);
        var hobTable = document.getElementById("PB_hobTable");
        var moduleSelect = document.getElementById("PB_module_"+i);
        var isInches = gearUnitCB.checked;

        //clear existing options
        var k, L = moduleSelect.options.length - 1;
        for(k = L; k >= 0; k--) {
        moduleSelect.remove(k);
        }

        var optionArray = [];//empty array to track which modules/DPs have been added
        var m = 0; //iterator for optionArray
        var alreadyAdded = false;

        //fill in new options
        var rows = hobTable.getElementsByTagName("tr");
        for(j = 1; j < rows.length; j++) {
            var cells = rows[j].getElementsByTagName("td");

            //check if module/DP option has already been added (this can happen if there are 2 tools with the same module)
            alreadyAdded = false;
            for(m = 0; m < optionArray.length; m++) {
                if (optionArray[m] == cells[1].innerHTML) {
                    alreadyAdded = true;
                }
            }
            m = optionArray.length;

            if (!alreadyAdded) {
                if((cells[0].innerHTML == "mm") && (!isInches)) {
                    var opt = document.createElement('option');
                    opt.value = cells[1].innerHTML;
                    opt.innerHTML = cells[1].innerHTML + " mm";
                    moduleSelect.appendChild(opt);
                    optionArray[m] = cells[1].innerHTML;
                } else if((cells[0].innerHTML == "in") && (isInches)) {
                    var opt = document.createElement('option');
                    opt.value = cells[1].innerHTML;
                    opt.innerHTML = cells[1].innerHTML + " DP";
                    moduleSelect.appendChild(opt);
                    optionArray[m] = cells[1].innerHTML;
                }
            }
            
            
        }

        //change label
        if(isInches) {
            //moduleSelectLabel.textContent = "Diametral Pitch";
            moduleSelectLabel.innerHTML = `Diametral Pitch <span class="tooltip">ⓘ<div class="tooltip-text">Number of Teeth per inch of Pitch Diameter.
            <a href="/learn_more/helicalGears.php" target="_blank">More info</a></div></span>`;
        } else {
            //moduleSelectLabel.textContent = "Module";
            moduleSelectLabel.innerHTML = `Module <span class="tooltip">ⓘ<div class="tooltip-text">Ratio of Pitch Diameter (mm) to Number of Teeth.
            <a href="/learn_more/helicalGears.php" target="_blank">More info</a></div></span>`;
        }

        moduleSelect.selectedIndex = 0;

}

function loadPressureAngles(gearNumber) {
    
    var PB_stepNumber = parseInt(document.getElementById("PB_stepNumber").value);
    if (PB_stepNumber !== 2) { return; }
    var numGears = Number(document.getElementById("PB_gearDetails").value.split(";").length) - 1;
    if(gearNumber >= numGears) {
        return;
    }

    var i = gearNumber;
    var hobTable = document.getElementById("PB_hobTable");
    var gearUnitCB = document.getElementById("PB_Gear_U_"+i);
    var unitSystem = "mm"; if (gearUnitCB.checked) { unitSystem = "in"; }
    var gearModule = document.getElementById("PB_module_"+i).value;
    var PAselect = document.getElementById('PB_gearPA_'+i);

    //clear existing options
    var k, L = PAselect.options.length - 1;
    for(k = L; k >= 0; k--) {
        PAselect.remove(k);
    }

    var optionArray = [];//empty array to track which pressure angles have been added
    var m = 0; //iterator for optionArray
    var alreadyAdded = false;

    //fill in new options
    var rows = hobTable.getElementsByTagName("tr");
    for(j = 1; j < rows.length; j++) {
        var cells = rows[j].getElementsByTagName("td");

        //check if pressure angle option has already been added (this can happen if there are 2 tools with the same module and pressure angle)
        alreadyAdded = false;
        for(m = 0; m < optionArray.length; m++) {
            if (optionArray[m] == cells[3].innerHTML) {
                alreadyAdded = true;
            }
        }
        m = optionArray.length;

        if (!alreadyAdded) {
            //must match units and module
            if((cells[0].innerHTML == unitSystem) && (cells[1].innerHTML == gearModule)) {
                var opt = document.createElement('option');
                opt.value = cells[3].innerHTML;
                opt.innerHTML = cells[3].innerHTML + "°";
                PAselect.appendChild(opt);
                optionArray[m] = cells[3].innerHTML;
            }
        }
    }

    PAselect.selectedIndex = 0;

}

function switchModuleDPandUpdate(gearNumber) {
    switchModuleDP(gearNumber);
    loadPressureAngles(gearNumber);
    updateGearStep();
}

function loadPAandUpdate(gearNumber) {
    loadPressureAngles(gearNumber);
    updateGearStep();
}

function gearMath(gearNumber, gearDetails, profileUnits, desiredUnits) {

    //check if gear exists
    var gearDetailArray = gearDetails.split(";");
    var numGears = Number(gearDetailArray.length) - 1;
    if (gearNumber >= numGears) {
        return null;
    }

    //get gear data from gearDetails
    var i = gearNumber;
    var gearType = "Spur Gear"; if (gearDetailArray[i].includes("gearType=")) { gearType = gearDetailArray[i].split("gearType=")[1].split(',')[0]; }
    var unitSystem = "mm"; if (gearDetailArray[i].includes("unitSystem=")) { unitSystem = gearDetailArray[i].split("unitSystem=")[1].split(',')[0]; }
    var gearModule = 0.5; if (gearDetailArray[i].includes("module=")) { gearModule = gearDetailArray[i].split("module=")[1].split(',')[0]; }
    var numTeeth = 20; if (gearDetailArray[i].includes("numTeeth=")) { numTeeth = gearDetailArray[i].split("numTeeth=")[1].split(',')[0]; }
    var helixAngle = 0; if (gearDetailArray[i].includes("helixAngle=")) { helixAngle = gearDetailArray[i].split("helixAngle=")[1].split(',')[0]; }
    var helixDirection = "RH"; if (gearDetailArray[i].includes("helixDirection=")) { helixDirection = gearDetailArray[i].split("helixDirection=")[1].split(',')[0]; }
    var startPos = 2; if (gearDetailArray[i].includes("startPos=")) { startPos = gearDetailArray[i].split("startPos=")[1].split(',')[0]; }
    var endPos = 10; if (gearDetailArray[i].includes("endPos=")) { endPos = gearDetailArray[i].split("endPos=")[1].split(',')[0]; }
    var profileShift = 0; if (gearDetailArray[i].includes("profileShift=")) { profileShift = gearDetailArray[i].split("profileShift=")[1].split(',')[0]; }
    var pressureAngle = 20; if (gearDetailArray[i].includes("pressureAngle=")) { pressureAngle = gearDetailArray[i].split("pressureAngle=")[1].split(',')[0]; }


    var isInches = (unitSystem != "mm");
    var isProfileInches = false; if(profileUnits === "in") { isProfileInches = true; }

    var units;
    if(desiredUnits == "profile") {
        units = profileUnits;
    } else if (desiredUnits == "gear") {
        units = unitSystem;
    } else {
        units = desiredUnits;
    }

    var module = 0.0;
    if(isInches) {
        if(units == "in") {
            //inch gear and inch desired
            module = 1 / gearModule;
        } else {
            //inch gear and mm desired
            module = 25.4 / gearModule;
        }
    } else {
        if(units == "in") {
            //mm gear and inch desired
            module = gearModule / 25.4;
        } else {
            //mm gear and mm desired
            module = gearModule;
        }
    }

    var startPos = parseFloat(startPos);
    var endPos = parseFloat(endPos);
    if(isProfileInches && (units != "in")) {
        startPos = startPos * 25.4;
        endPos = endPos * 25.4;
    } else if(!isProfileInches && (units == "in")){
        startPos = startPos / 25.4;
        endPos = endPos / 25.4;
    }

    //order start and endPos so that startPos is a higher Y value
    if (endPos > startPos) {
        var temp = startPos;
        startPos = endPos;
        endPos = temp;
    }

    //gear math
    var helixAngleRadians = Math.abs(helixAngle) * Math.PI / 180.0;
    var pressureAngleRadians = Math.abs(pressureAngle) * Math.PI / 180.0;
    var pitchRadius = numTeeth * module / 2.0 / Math.cos(helixAngleRadians);
    var normalModule = module;
    var profileShiftDisplacement = normalModule*profileShift;
    var dedendum = 1.25*module - profileShiftDisplacement;
    var addendum = Number(1.0*module) + Number(profileShiftDisplacement);
    var dedendumRadius = pitchRadius - dedendum;
    var addendumRadius = Number(pitchRadius) + Number(addendum);
    var circularPitch = Math.PI * normalModule;

    const gear = { gearModule: gearModule,
            module: module, 
            gearType: gearType, 
            unitSystem: unitSystem, 
            isInches: isInches,
            isProfileInches: isProfileInches,
            numTeeth: numTeeth,
            helixAngle: Math.abs(helixAngle),
            helixAngleRadians: helixAngleRadians,
            helixDirection: helixDirection,
            startPos: startPos,
            endPos: endPos,
            profileShift: profileShift,
            pitchRadius: pitchRadius,
            normalModule: normalModule,
            profileShiftDisplacement: profileShiftDisplacement,
            dedendum: dedendum,
            addendum: addendum,
            dedendumRadius: dedendumRadius,
            addendumRadius: addendumRadius,
            circularPitch: circularPitch,
            pressureAngle: pressureAngle,
            pressureAngleRadians: pressureAngleRadians
         };
    return gear;
}

function getHobInfo(gear) {
    var hobTable = document.getElementById("PB_hobTable");
    var rows = hobTable.getElementsByTagName("tr");
    var unitsMatch = false;
    var moduleMatches = false;
    var pressureAngleMatches = false;
    var hobRadius = 1; 
    var fluteLength = 1;
    for(var i = 1; i < rows.length; i++) {
        var cells = rows[i].getElementsByTagName("td");
        unitsMatch = (((cells[0].innerHTML == "mm") && (!gear.isInches)) || ((cells[0].innerHTML == "in") && (gear.isInches)));
        moduleMatches = ((cells[1].innerHTML) == gear.gearModule);
        pressureAngleMatches = ((cells[3].innerHTML) == gear.pressureAngle);
        if (unitsMatch && moduleMatches && pressureAngleMatches) {
            hobRadius = Number(cells[2].innerHTML) * 0.5;
            fluteLength = Number(cells[4].innerHTML);
            leadAngle = Number(cells[5].innerHTML);
            //hob details are recorded in inches        
        }
    }
    const info = { radius: hobRadius, fluteLength: fluteLength, leadAngle: leadAngle};
    return info;
}

function hobbingDetails(hobInfo, gear) {
    signedHelixAngle = gear.helixAngle; if(gear.helixDirection == "LH") { signedHelixAngle *= -1; }
    hobIsInPostiveY = (signedHelixAngle <= hobInfo.leadAngle);     //all LH gears and RH gears with helix angle less than the hob angle should be made with the hob behind (+Y) the blank
    BaxisAngle = 0.0;
    direction = 0;
    if(hobIsInPostiveY) {
        BaxisAngle = Number(-signedHelixAngle) + Number(hobInfo.leadAngle);
        $direction = 1;
    } else {
        BaxisAngle = signedHelixAngle - hobInfo.leadAngle;
        direction = -1;
    }
    BaxisAngleR = BaxisAngle * Math.PI / 180.0;
    minorR = Number(hobInfo.radius) + Number(gear.addendum) + Number(gear.dedendum);
    majorR = Number(hobInfo.radius/Math.cos(BaxisAngleR)) + Number(gear.addendum) + Number(gear.dedendum);
    //d = X distance from hob center point to end (either end of major diameter or flat). the ellipse will be truncated here.
    d = majorR; 
    if(Math.tan(BaxisAngleR) > hobInfo.fluteLength/(2*hobInfo.radius)) { 
        d = Number(hobInfo.fluteLength/(2*Math.sin(BaxisAngleR))) + Number(gear.addendum) + Number(gear.dedendum);
    } 
    
    const info = {signedHelixAngle: signedHelixAngle, 
                hobIsInPositiveY: hobIsInPostiveY, 
                BaxisAngle: BaxisAngle, 
                direction: direction,
                minorR: minorR,
                majorR: majorR,
                d: d };
    return info;
}

//this function returns the cutpath SVG path elements for a single gear
//should only be used on the gear page (requires hob table to be loaded)
function gearCutPathSVG(gearNumber, gearDetails, profileUnits, selected, strokeWidth) {

    //check if gear exists
    const G = gearMath(gearNumber, gearDetails, profileUnits, "profile");
    if (!G) { return ""; }

    //cutting path
    const Ginch = gearMath(gearNumber, gearDetails, profileUnits, "in");
    const hob = getHobInfo(Ginch);
    const hobDetails = hobbingDetails(hob, Ginch);
    var hobCL = Number(Ginch.pitchRadius) + Number(hobDetails.minorR) - Number(Ginch.dedendum); 
    var sf = 1.0; if (profileUnits == "mm") { sf = 25.4; }

    //dedendum        
    var minorR = Number(hobDetails.minorR);
    var majorR = Number(hobDetails.majorR);
    var dedendumPath = 'M' + sf*(hobCL+hob.radius) + ' ' + sf*(Ginch.startPos+majorR)
                    + 'L' + sf*(hobCL) + ' ' + sf*(Ginch.startPos+majorR)
                    + 'A' + sf*(minorR) + ' ' + sf*(majorR) + ' 0 0 1 ' + sf*(hobCL-minorR) + ' ' + sf*(Ginch.startPos)
                    + 'L' + sf*(hobCL-minorR) + ' ' + sf*(Ginch.endPos)
                    + 'A' + sf*(minorR) + ' ' + sf*(majorR) + ' 0 0 1 ' + sf*(hobCL) + ' ' + sf*(Ginch.endPos-majorR)
                    + 'L' + sf*(hobCL+hob.radius) + ' ' + sf*(Ginch.endPos-majorR);
    //pitch     
    minorR = Number(hobDetails.minorR) - Number(Ginch.dedendum);
    majorR = Number(hobDetails.majorR) - Number(Ginch.dedendum);
    var pitchPath = 'M' + sf*(hobCL+hob.radius) + ' ' + sf*(Ginch.startPos+majorR)
                    + 'L' + sf*(hobCL) + ' ' + sf*(Ginch.startPos+majorR)
                    + 'A' + sf*(minorR) + ' ' + sf*(majorR) + ' 0 0 1 ' + sf*(hobCL-minorR) + ' ' + sf*(Ginch.startPos)
                    + 'L' + sf*(hobCL-minorR) + ' ' + sf*(Ginch.endPos)
                    + 'A' + sf*(minorR) + ' ' + sf*(majorR) + ' 0 0 1 ' + sf*(hobCL) + ' ' + sf*(Ginch.endPos-majorR)
                    + 'L' + sf*(hobCL+hob.radius) + ' ' + sf*(Ginch.endPos-majorR);
    //addendum     
    minorR = Number(hobDetails.minorR) - Number(Ginch.dedendum) - Number(Ginch.addendum);
    majorR = Number(hobDetails.majorR) - Number(Ginch.dedendum) - Number(Ginch.addendum);
    var addendumPath = 'M' + sf*(hobCL+hob.radius) + ' ' + sf*(Ginch.startPos+majorR)
                    + 'L' + sf*(hobCL) + ' ' + sf*(Ginch.startPos+majorR)
                    + 'A' + sf*(minorR) + ' ' + sf*(majorR) + ' 0 0 1 ' + sf*(hobCL-minorR) + ' ' + sf*(Ginch.startPos)
                    + 'L' + sf*(hobCL-minorR) + ' ' + sf*(Ginch.endPos)
                    + 'A' + sf*(minorR) + ' ' + sf*(majorR) + ' 0 0 1 ' + sf*(hobCL) + ' ' + sf*(Ginch.endPos-majorR)
                    + 'L' + sf*(hobCL+hob.radius) + ' ' + sf*(Ginch.endPos-majorR);

            
    var dedendumLineColor = "#555";
    var htmlString = '';
    if (selected) {
        //selected gear will show all 3 lines (pitch, addendum, and dedendum) in color
        dedendumLineColor = "#04F";
        htmlString += '<path id="PB_Create_gear_addendum_' + gearNumber + '" d="' + addendumPath + '" fill="none" stroke="#70F" stroke-dasharray="'+strokeWidth*3+','+strokeWidth*3+'" stroke-width="'+strokeWidth+'" transform="scale(1, -1)"></path>';
        htmlString += '<path id="PB_Create_gear_addendum_mirror_' + gearNumber + '" d="' + addendumPath + '" fill="none" stroke="#70F" stroke-dasharray="'+strokeWidth*3+','+strokeWidth*3+'" stroke-width="'+strokeWidth+'" transform="scale(-1, -1)"></path>';
        htmlString += '<path id="PB_Create_gear_pitch_' + gearNumber + '" d="' + pitchPath + '" fill="none" stroke="#090" stroke-dasharray="'+strokeWidth*3+','+strokeWidth*3+'" stroke-width="'+strokeWidth+'" transform="scale(1, -1)"></path>';
        htmlString += '<path id="PB_Create_gear_pitch_mirror_' + gearNumber + '" d="' + pitchPath + '" fill="none" stroke="#090" stroke-dasharray="'+strokeWidth*3+','+strokeWidth*3+'" stroke-width="'+strokeWidth+'" transform="scale(-1, -1)"></path>';
    }
    //unselected gears will show dedendum line in gray
    htmlString += '<path id="PB_Create_gear_dedendum_' + gearNumber + '" d="' + dedendumPath + '" fill="rgba(0,0,0,0.2)" stroke="'+dedendumLineColor+'" stroke-dasharray="'+strokeWidth*3+','+strokeWidth*3+'" stroke-width="'+strokeWidth+'" transform="scale(1, -1)"></path>';
    htmlString += '<path id="PB_Create_gear_dedendum_mirror_' + gearNumber + '" d="' + dedendumPath + '" fill="rgba(0,0,0,0.2)" stroke="'+dedendumLineColor+'" stroke-dasharray="'+strokeWidth*3+','+strokeWidth*3+'" stroke-width="'+strokeWidth+'" transform="scale(-1, -1)"></path>';
    return htmlString;
}

function toothPathSVG(gearNumber, gearDetails, profileUnits) {

    const G = gearMath(gearNumber, gearDetails, profileUnits, "profile");
    if(!G) {return "";}
    var x1 = 0;
    var x2 = 0;
    var y1 = 0;
    var y2 = 0;
    var i;
    var halfVisibleTeeth = Math.trunc(Number(G.numTeeth/4) + Number(0.3));
    var xScale = 1; if (G.helixDirection != "RH") { xScale = -1; }
    var htmlString = `<path d='`;

    if (Math.abs(G.helixAngleRadians) < 0.0001) {
        //spur gear
        y1 = G.startPos;
        y2 = G.endPos;
        for(i = -halfVisibleTeeth; i <= halfVisibleTeeth; i++) {
            //for each visible tooth, draw a path for the tooth's cut on the pitch circle
            x1 = G.pitchRadius * Math.sin(2*Math.PI*i/G.numTeeth);
            x2 = x1;
            htmlString += `M`+x1+` `+y1+`L`+x2+` `+y2+`Z`;
        }
    } else {
        //helical gear
        for(i = 0; i < G.numTeeth; i++) {
            var h = Math.PI * 2 * G.pitchRadius / Math.tan(G.helixAngleRadians);
            var fw = G.startPos - G.endPos;
            var Ycenter = (Number(G.startPos) + Number(G.endPos)) / 2;

            x1 = G.pitchRadius * Math.sin(Number(-Math.PI*fw/h) + Number(2*Math.PI*i/G.numTeeth));
            y1 = Number(-fw/2) + Number(Ycenter)

            for (var j = -4; j <= 5; j++) {
                //10 segments per path
                x2 = G.pitchRadius * Math.sin(Number(Math.PI*fw*j/(5*h)) + Number(2*Math.PI*i/G.numTeeth));
                y2 = Number(fw*j/10) + Number(Ycenter);
                var slope = (y2-y1) / (x2-x1);
                if (slope > 0) {
                    //only add segments that have positive slope (hide lines occluded by the gear itself)
                    htmlString += `M`+xScale*x1+` `+y1+`L`+xScale*x2+` `+y2+`Z`;
                }
                //update for next comparison
                x1 = x2;
                y1 = y2;
                
            }
        }
    }
    htmlString += `'/>`;
    return htmlString;
}

function toothProfileSVG(gearNumber, gearDetails, profileUnits, strokeWidth) {

    //check if gear exists
    const G = gearMath(gearNumber, gearDetails, profileUnits, "profile");
    if (!G) { return ''; }

    var htmlString = '';
    
    //gear math
    var baseRadius = G.pitchRadius * Math.cos(G.pressureAngleRadians) + G.profileShiftDisplacement;
    var t_max = Math.sqrt(Math.pow(G.addendumRadius/baseRadius, 2) - 1);      //value of t for which the parametric involute equations reach the addendum circle
    var shiftedPitchRadius = G.pitchRadius + G.profileShiftDisplacement;
    var t_pitch = Math.sqrt(Math.pow(shiftedPitchRadius/baseRadius, 2) - 1);      //value of t for which the parametric involute equations reach the pitch circle
    //calculate correction angle (to make the involute cross the x-axis at the pitch circle, not the base circle)
    var correctionAngle = -Math.atan2(Math.sin(t_pitch) - t_pitch*Math.cos(t_pitch), Math.cos(t_pitch) + t_pitch*Math.sin(t_pitch));
    var angularPitch = 2* Math.PI / G.numTeeth;
    var angularPitchDegrees = 360 / G.numTeeth;
    var a = Number(correctionAngle) + Number(angularPitch/4); // angle between the base of the involute to the midpoint of the nearest root (radians)
    var aDegrees = 180 * a / Math.PI;
    var rootRadius = G.module * 0.4;

    htmlString += '<circle id="PB_Create_gear_dedendum_circle_' + gearNumber + '" cx="0" cy="0" r="'+G.dedendumRadius+'" stroke="#04F" fill="none" stroke-dasharray="'+3*strokeWidth+','+3*strokeWidth+'" stroke-width="'+strokeWidth+'"/>';
    htmlString += '<circle id="PB_Create_gear_pitch_circle_' + gearNumber + '" cx="0" cy="0" r="'+G.pitchRadius+'" stroke="#090" fill="none" stroke-dasharray="'+3*strokeWidth+','+3*strokeWidth+'" stroke-width="'+strokeWidth+'"/>';
    htmlString += '<circle id="PB_Create_gear_addendum_circle_' + gearNumber + '" cx="0" cy="0" r="'+G.addendumRadius+'" stroke="#70F" fill="none" stroke-dasharray="'+3*strokeWidth+','+3*strokeWidth+'" stroke-width="'+strokeWidth+'"/>';

    //tooth lines
    var x1 = 0;
    var y1 = 0;
    var t = 0;
    var pathString = '';

    //create a pathString for a single half-tooth curve - this will be copied for all the others
    //root line tangent to dedendum circle (starting inside out)
    x1 = G.dedendumRadius * Math.cos(a);
    y1 = -G.dedendumRadius * Math.sin(a);
    pathString += 'M' + x1 + ' ' + y1;
    y1 = -rootRadius;
    pathString += 'L' + x1 + ' ' + y1;
    //root radius
    x1 = G.dedendumRadius + rootRadius;
    y1 = 0;
    pathString += 'A' + rootRadius + ' ' + rootRadius + ' 0 0 0 ' + x1 + ' ' + y1;
    //involute curve to addendum circle
    for (var j = 0; j <= 5; j++) {
        //5 segments per path
        t = j * t_max / 5;
        x1 = baseRadius * (Math.cos(t) + t*Math.sin(t));
        y1 = baseRadius * (Math.sin(t) - t*Math.cos(t));
        pathString += 'L' + x1 + ' ' + y1;
    }

    htmlString += '<g id="PB_Create_gear_toothProfile_' + gearNumber + '" fill="none" stroke="rgba(204,17,17,0.3)" stroke-width="'+strokeWidth+'">';
    //write each half-tooth path
    for(var i = 0; i < G.numTeeth; i++) {
        htmlString += '<path d="' + pathString + '" transform="scale(1, 1)rotate('+aDegrees+')"></path>';
        htmlString += '<path d="' + pathString + '" transform="scale(1, -1)rotate('+aDegrees+')"></path>';
        aDegrees += angularPitchDegrees;        
    }
    htmlString += '</g>';

    return htmlString;
}

function generateGearAccordion() {
    var PB_gearAccordion = document.getElementById("PB_gearAccordion");
    if (!PB_gearAccordion) { return; }
    var gearDetails = document.getElementById("PB_gearDetails").value;
    var gearDetailArray = gearDetails.split(";");
    var numGears = Number(gearDetailArray.length) - 1;
    var profileUnits = document.getElementById("PB_Create_units_").value;

    //identify selected gear
    if(!PB_gearAccordion.hasAttribute("selectedGear")) {
        PB_gearAccordion.setAttribute("selectedGear", -1);
    }
    var selectedGear = PB_gearAccordion.getAttribute("selectedGear");

        //delete all gear divs (just the DOMs, not the data)
    while (PB_gearAccordion.firstChild) {
        PB_gearAccordion.removeChild(PB_gearAccordion.lastChild);
    }

    //re-create all gear divs
    for(var i = 0; i < numGears; i++) {

        //get gear data from gearDetails
        var gearType = "Spur Gear"; if (gearDetailArray[i].includes("gearType=")) { gearType = gearDetailArray[i].split("gearType=")[1].split(',')[0]; }
        var unitSystem = "mm"; if (gearDetailArray[i].includes("unitSystem=")) { unitSystem = gearDetailArray[i].split("unitSystem=")[1].split(',')[0]; }
        var gearModule = 0.5; if (gearDetailArray[i].includes("module=")) { gearModule = gearDetailArray[i].split("module=")[1].split(',')[0]; }
        var numTeeth = 20; if (gearDetailArray[i].includes("numTeeth=")) { numTeeth = gearDetailArray[i].split("numTeeth=")[1].split(',')[0]; }
        var helixAngle = 0; if (gearDetailArray[i].includes("helixAngle=")) { helixAngle = gearDetailArray[i].split("helixAngle=")[1].split(',')[0]; }
        var helixDirection = "RH"; if (gearDetailArray[i].includes("helixDirection=")) { helixDirection = gearDetailArray[i].split("helixDirection=")[1].split(',')[0]; }
        var startPos = 2; if (gearDetailArray[i].includes("startPos=")) { startPos = gearDetailArray[i].split("startPos=")[1].split(',')[0]; }
        var endPos = 10; if (gearDetailArray[i].includes("endPos=")) { endPos = gearDetailArray[i].split("endPos=")[1].split(',')[0]; }
        var profileShift = 0; if (gearDetailArray[i].includes("profileShift=")) { profileShift = gearDetailArray[i].split("profileShift=")[1].split(',')[0]; }
        var pressureAngle = 0; if (gearDetailArray[i].includes("pressureAngle=")) { pressureAngle = gearDetailArray[i].split("pressureAngle=")[1].split(',')[0]; }

        var gearEntry = document.createElement('div');
        gearEntry.className = "accordionExpansion";
        gearEntry.id = 'PB_collapsedGear_'+i;        
        PB_gearAccordion.appendChild(gearEntry);

        //Label - visible even when collapsed
        var gearEntry_L = document.createElement('div');
        gearEntry_L.className = 'gearEntryLabel';
        gearEntry_L.id = 'PB_Gear_L_'+i;
        gearEntry_L.setAttribute("onclick", "selectGear("+i+");");
        gearEntry_L.innerText = 'GEAR '+i + ': ' + gearType;
        gearEntry.appendChild(gearEntry_L);
        if(selectedGear != i) {
            var labelText = "";
            if(unitSystem == "mm") { labelText = labelText + "module " + gearModule + "mm, "; }
            else { labelText = labelText + gearModule + "DP, "; }
            labelText = labelText + numTeeth + " teeth, ";
            if(gearType == "Helical Gear") {
                labelText = labelText + helixAngle + "° helix angle " + helixDirection + ", ";
            }
            labelText = labelText + "Y-position " + startPos + " to " + endPos + " " + profileUnits + ", ";
            labelText = labelText + profileShift + " Profile Shift, ";
            labelText = labelText + pressureAngle + "° Pressure Angle";
            var miniLabel = document.createElement('label');
            miniLabel.innerText = labelText;
            gearEntry_L.appendChild(miniLabel);
        }

        //everything in this division will be hidden on collapse
        var gearEntryExpansion = document.createElement('div');
        gearEntryExpansion.className = "accordionExpandedContent";
        gearEntryExpansion.id = 'PB_collapsedGearContent_'+i;
        gearEntry.appendChild(gearEntryExpansion);

        //delete Link
        var deleteLink = document.createElement('button');
        deleteLink.className = "deleteLink";
        deleteLink.id = 'PB_collapsedGearDelete_'+i;
        deleteLink.innerText = 'delete';
        deleteLink.setAttribute('onclick', "deleteGear('PB_collapsedGear_"+i+"');");
        gearEntryExpansion.appendChild(deleteLink);

        //unit toggler
        var PB_Gear_U_D = document.createElement('div');
        PB_Gear_U_D.className = "centeredDiv";
        gearEntryExpansion.appendChild(PB_Gear_U_D);
        var PB_Gear_U_L = document.createElement('label');
        PB_Gear_U_L.id = 'PB_Gear_U_L_'+i;
        PB_Gear_U_L.setAttribute('for', 'PB_Gear_U_'+i);
        PB_Gear_U_L.innerText = 'Gear Unit System';
        PB_Gear_U_D.appendChild(PB_Gear_U_L);
        createUnitToggler(PB_Gear_U_D, 'PB_Gear_U', '_'+i, "in", "mm", "switchModuleDPandUpdate("+i+");");
        if(unitSystem == "in") { document.getElementById('PB_Gear_U_'+i).checked = true; }

        //module selector
        var PB_module_L = document.createElement('label');
        PB_module_L.id = 'PB_module_L_'+i;
        PB_module_L.setAttribute('for', 'PB_module_'+i);
        PB_module_L.className = 'label-with-tooltip';
        PB_module_L.innerHTML = `Module `;
        gearEntryExpansion.appendChild(PB_module_L);
        var PB_module_D = document.createElement('div');
        gearEntryExpansion.appendChild(PB_module_D);
        var PB_module = document.createElement('select');
        PB_module.id = 'PB_module_'+i;
        PB_module.className = 'dropdown';
        PB_module.setAttribute('onchange', "loadPAandUpdate("+i+")");
        PB_module_D.appendChild(PB_module);

        switchModuleDP(i);
        PB_module.value = gearModule;

        //numTeeth
        var PB_numTeeth_L = document.createElement('label');
        PB_numTeeth_L.id = 'PB_numTeeth_L_'+i;
        PB_numTeeth_L.setAttribute('for', 'PB_numTeeth_'+i);
        PB_numTeeth_L.className = 'label-with-tooltip';
        PB_numTeeth_L.innerHTML = `Number of Teeth <span class="tooltip">ⓘ<div class="tooltip-text">Use this field and the field above to change the gear diameters. Minimum 12. 
        <a href="/learn_more/helicalGears.php" target="_blank">More info</a></div></span>`;
        gearEntryExpansion.appendChild(PB_numTeeth_L);
        var PB_numTeeth_D = document.createElement('div');
        gearEntryExpansion.appendChild(PB_numTeeth_D);
        var PB_numTeeth = document.createElement('input');
        PB_numTeeth.id = 'PB_numTeeth_'+i;
        PB_numTeeth.className = 'integerInput';
        PB_numTeeth.setAttribute('type', "number");
        PB_numTeeth.setAttribute('value', numTeeth);
        PB_numTeeth.setAttribute('min', "12");
        PB_numTeeth.setAttribute('step', "1");
        PB_numTeeth.setAttribute('onchange', "updateGearStep()");
        PB_numTeeth_D.appendChild(PB_numTeeth);

        if(gearType == "Helical Gear") {
        //helix angle
            var PB_helix_angle_L = document.createElement('label');
            PB_helix_angle_L.id = 'PB_helix_angle_L_'+i;
            PB_helix_angle_L.setAttribute('for', 'PB_helix_angle_'+i);
            PB_helix_angle_L.className = 'label-with-tooltip';
            PB_helix_angle_L.innerHTML = `Helix Angle (°) <span class="tooltip">ⓘ<div class="tooltip-text">0° = spur gear.<br>0°-90° = spiral teeth. Use the RH/LH slider to change direction. 
            <a href="/learn_more/helicalGears.php" target="_blank">More info</a></div></span>`;
            gearEntryExpansion.appendChild(PB_helix_angle_L);
            var PB_helix_angle_D = document.createElement('div');
            gearEntryExpansion.appendChild(PB_helix_angle_D);
            var PB_helix_angle = document.createElement('input');
            PB_helix_angle.id = 'PB_helix_angle_'+i;
            PB_helix_angle.className = 'numberInput';
            PB_helix_angle.setAttribute('type', "number");
            PB_helix_angle.setAttribute('value', helixAngle);
            PB_helix_angle.setAttribute('onchange', "updateGearStep()");
            PB_helix_angle_D.appendChild(PB_helix_angle);
            createUnitToggler(PB_helix_angle_D, 'PB_helix_angle_U', '_'+i, "LH", "RH", "updateGearStep()");
            if (helixDirection == "LH"){ document.getElementById('PB_helix_angle_U_'+i).checked = true; }
        }

        //start Position
        var PB_gear_startPos_L = document.createElement('label');
        PB_gear_startPos_L.id = 'PB_gear_startPos_L_'+i;
        PB_gear_startPos_L.setAttribute('for', 'PB_gear_startPos_'+i);
        PB_gear_startPos_L.className = 'label-with-tooltip';
        PB_gear_startPos_L.innerHTML = `Start Position (Y, `+profileUnits+`) <span class="tooltip">ⓘ<div class="tooltip-text">The Y-value at which the gear tooth should begin getting cut. 
        <a href="/learn_more/helicalGears.php" target="_blank">More info</a></div></span>`;
        gearEntryExpansion.appendChild(PB_gear_startPos_L);
        var PB_gear_startPos_D = document.createElement('div');
        gearEntryExpansion.appendChild(PB_gear_startPos_D);
        var PB_gear_startPos = document.createElement('input');
        PB_gear_startPos.id = 'PB_gear_startPos_'+i;
        PB_gear_startPos.className = 'numberInput';
        PB_gear_startPos.setAttribute('type', "number");
        PB_gear_startPos.setAttribute('value', startPos);
        PB_gear_startPos.setAttribute('onchange', "updateGearStep()");
        PB_gear_startPos_D.appendChild(PB_gear_startPos);

        //end Position
        var PB_gear_endPos_L = document.createElement('label');
        PB_gear_endPos_L.id = 'PB_gear_endPos_L_'+i;
        PB_gear_endPos_L.setAttribute('for', 'PB_gear_endPos_'+i);
        PB_gear_endPos_L.className = 'label-with-tooltip';
        PB_gear_endPos_L.innerHTML = `End Position (Y, `+profileUnits+`) <span class="tooltip">ⓘ<div class="tooltip-text">The Y-value at which the gear tooth should end getting cut. 
        <a href="/learn_more/helicalGears.php" target="_blank">More info</a></div></span>`;
        gearEntryExpansion.appendChild(PB_gear_endPos_L);
        var PB_gear_endPos_D = document.createElement('div');
        gearEntryExpansion.appendChild(PB_gear_endPos_D);
        var PB_gear_endPos = document.createElement('input');
        PB_gear_endPos.id = 'PB_gear_endPos_'+i;
        PB_gear_endPos.className = 'numberInput';
        PB_gear_endPos.setAttribute('type', "number");
        PB_gear_endPos.setAttribute('value', endPos);
        PB_gear_endPos.setAttribute('onchange', "updateGearStep()");
        PB_gear_endPos_D.appendChild(PB_gear_endPos);

        //advanced button
        var PB_gear_advanced = document.createElement('button');
        PB_gear_advanced.setAttribute('onclick', "displayAdvancedGear("+i+");");
        PB_gear_advanced.innerText = "Advanced";
        gearEntryExpansion.appendChild(PB_gear_advanced);

        //advanced modal
        var PB_gear_advanced_modal = document.createElement('div');
        PB_gear_advanced_modal.className = "modal";
        PB_gear_advanced_modal.id = "PB_gear_advancedModal_"+i;
        PB_gearAccordion.appendChild(PB_gear_advanced_modal);
        var PB_gear_advanced_modal_content = document.createElement('div'); 
        PB_gear_advanced_modal_content.className = "modalContent";
        PB_gear_advanced_modal.appendChild(PB_gear_advanced_modal_content);
        //columns
        var PB_gear_advanced_modal_columns = document.createElement('div'); 
        PB_gear_advanced_modal_content.appendChild(PB_gear_advanced_modal_columns);
        var PB_gear_advanced_modal_content_left = document.createElement('div'); 
        PB_gear_advanced_modal_content_left.innerHTML = '<u><b>Additional Settings</b></u>';
        PB_gear_advanced_modal_columns.appendChild(PB_gear_advanced_modal_content_left);
        var PB_gear_advanced_modal_content_right = document.createElement('div'); 
        PB_gear_advanced_modal_content_right.innerHTML = '<u><b>Gear Details</b></u>';
        PB_gear_advanced_modal_columns.appendChild(PB_gear_advanced_modal_content_right);
        //close button
        var PB_gear_advancedClose = document.createElement('button');
        PB_gear_advancedClose.setAttribute('onclick', "closeAdvancedGear("+i+");");
        PB_gear_advancedClose.innerText = "OK";
        PB_gear_advanced_modal_content.appendChild(PB_gear_advancedClose);


        //Additional Settings (Left)
        //profile Shift
        var PB_gear_profileShift_L = document.createElement('label');
        PB_gear_profileShift_L.id = 'PB_gear_profileShift_L_'+i;
        PB_gear_profileShift_L.setAttribute('for', 'PB_gear_profileShift_'+i);
        PB_gear_profileShift_L.className = 'label-with-tooltip';
        PB_gear_profileShift_L.innerHTML = `Profile Shift <span class="tooltip">ⓘ<div class="tooltip-text">Negative = Teeth are thinner and shifted toward center. Use this value to adjust Fit and Backlash. Range = (-1 to 1). To prevent jamming at nominal center distance, we highly recommended -0.1
        <a href="/learn_more/helicalGears.php" target="_blank">More info</a></div></span>`;
        PB_gear_advanced_modal_content_left.appendChild(PB_gear_profileShift_L);
        var PB_gear_profileShift_D = document.createElement('div');
        PB_gear_advanced_modal_content_left.appendChild(PB_gear_profileShift_D);
        var PB_gear_profileShift = document.createElement('input');
        PB_gear_profileShift.id = 'PB_gear_profileShift_'+i;
        PB_gear_profileShift.className = 'integerInput';
        PB_gear_profileShift.setAttribute('type', 'number');
        PB_gear_profileShift.setAttribute('min', -1);
        PB_gear_profileShift.setAttribute('max', 1);
        PB_gear_profileShift.setAttribute('step', 0.05);


        PB_gear_profileShift.setAttribute('value', profileShift);
        PB_gear_profileShift.setAttribute('onchange', "updateGearStep()");
        PB_gear_profileShift_D.appendChild(PB_gear_profileShift);

        //pressureAngle selector
        var PB_gearPA_L = document.createElement('label');
        PB_gearPA_L.setAttribute('for', 'PB_gearPA_'+i);
        PB_gearPA_L.className = 'label-with-tooltip';
        PB_gearPA_L.innerHTML = `Pressure Angle <span class="tooltip">ⓘ<div class="tooltip-text">The direction of force transfer between mating gears. Options are limited by module/DP selection (most metric gears are 20°, imperial 14.5°).
        <a href="/learn_more/helicalGears.php" target="_blank">More info</a></div></span>`;
        PB_gear_advanced_modal_content_left.appendChild(PB_gearPA_L);
        var PB_gearPA_D = document.createElement('div');
        PB_gear_advanced_modal_content_left.appendChild(PB_gearPA_D);
        var PB_gearPA = document.createElement('select');
        PB_gearPA.id = 'PB_gearPA_'+i;
        PB_gearPA.className = 'dropdown';
        PB_gearPA.setAttribute('onchange', "updateGearStep()");
        PB_gearPA_D.appendChild(PB_gearPA);

        loadPressureAngles(i);
        PB_gearPA.value = pressureAngle;

        //Gear Details (Right)
        var PB_gear_details = document.createElement('P');
        PB_gear_details.id = "PB_gear_advanced_details_"+i;
        PB_gear_advanced_modal_content_right.appendChild(PB_gear_details);



    }

    setupModalTooltipPortals()
    updateGearStep();

    //generate "add gear" button if there are less than 4 gears
    if(numGears < 4) {
        var PB_gear_addGear = document.createElement('button');
        PB_gear_addGear.id = 'PB_gear_addGear';
        PB_gear_addGear.setAttribute('onclick', "createGearDropdown()");
        PB_gear_addGear.innerHTML = "ADD GEAR";
        PB_gearAccordion.appendChild(PB_gear_addGear);
    }
}

function setupModalTooltipPortals() {
  // Only select tooltips inside elements with class 'modal' (adjust selector as needed)
  const modalTooltips = document.querySelectorAll('.modal .tooltip');
  
  modalTooltips.forEach(trigger => {
    const tooltipText = trigger.querySelector('.tooltip-text');
    if (!tooltipText) return;
    
    // Move tooltip to body
    document.body.appendChild(tooltipText);
    tooltipText.style.position = 'fixed';
    
    // Show on hover
    trigger.addEventListener('mouseenter', () => {
      const rect = trigger.getBoundingClientRect();
      tooltipText.style.top = (rect.top + 20) + 'px';
      tooltipText.style.left = (rect.right - 40) + 'px';
      tooltipText.style.visibility = 'visible';
      tooltipText.style.opacity = '1';
    });
    
    // Hide on mouse leave
    trigger.addEventListener('mouseleave', () => {
      tooltipText.style.visibility = 'hidden';
      tooltipText.style.opacity = '0';
    });
  });
}

function addGear(gearType) {
    var PB_gearDetails = document.getElementById("PB_gearDetails");
    var numGears = Number(PB_gearDetails.value.split(";").length);

    //fill in default values for new gear
    //auto-guess numTeeth, startPos, and endPos from SVG line (assuming module 1mm)
    var profileUnits = document.getElementById("PB_Create_units_").value;
    var SVGstring = document.getElementById("PB_Create_SVGstring").value;
    var bbox = boundingBox(SVGstring);
    var maxR = Number(bbox.x) + Number(bbox.width);
    var numTeeth = (2*maxR - 2.0).toFixed();
    if (profileUnits == "in") {
        numTeeth = (50.8*maxR - 2.0).toFixed();
    }
    var endPos = parseFloat((Number(bbox.y) + Number(bbox.height)).toFixed(3));
    var startPos = parseFloat(Number(bbox.y).toFixed(3));
    //for template gears, auto-fill start and end pos
    if (document.getElementById('PB_profile').value == 3) {
        if (document.getElementById('PB_templateName').value == 'Gear with Hub(s)') {
            var valuesArray = document.getElementById('PB_templateValues').value.split(';');
            var numVals = valuesArray.length;
            var numHubs = (numVals > 5) ? valuesArray[5] : 0;
            if (numHubs > 0) {
                startPos = (numVals > 7) ? valuesArray[7] : startPos;
                var FW = (numVals > 3) ? valuesArray[3] : endPos-startPos;
                endPos = Number(startPos) + Number(FW);
            }
        }
    }
    PB_gearDetails.value = PB_gearDetails.value + "gearType="+gearType+",unitSystem=mm,module=1,numTeeth="+numTeeth+",helixAngle=0,helixDirection=RH,startPos="+startPos+",endPos="+endPos+",profileShift=0,pressureAngle=20;"

    //select new gear
    PB_gearAccordion.setAttribute("selectedGear", numGears-1);
    generateGearAccordion();
}

function deleteGear(id) {
    var PB_gearDetails = document.getElementById("PB_gearDetails");
    var gearToDelete = document.getElementById(id);
    var PB_gearAccordion = document.getElementById("PB_gearAccordion");

    //delete data
    var deletedIndex = parseInt(id.split("_")[2]);
    var gearDetails = PB_gearDetails.value;
    var gearDetailArray = gearDetails.split(";");
    gearDetailArray.splice(deletedIndex, 1);
    gearDetails = gearDetailArray.join(";");
    PB_gearDetails.value = gearDetails;

    PB_gearAccordion.removeChild(gearToDelete);

    //unselect gear
    PB_gearAccordion.setAttribute("selectedGear", -1);
    generateGearAccordion();

}

function selectGear(gearNum) {
    PB_gearAccordion.setAttribute("selectedGear", gearNum);
    generateGearAccordion();
}

function updateGearStep() {
    

    var PB_gearAccordion = document.getElementById("PB_gearAccordion");
    if (!PB_gearAccordion) { return; }

    //record gear data into PB_gearDetails
    var numGears = Number(document.getElementById("PB_gearDetails").value.split(";").length) - 1;
    var gearData = "";
    for (var i = 0; i < numGears; i++) {
        var isInch = document.getElementById("PB_Gear_U_"+i).checked;
        var gearType = document.getElementById("PB_Gear_L_"+i).innerText.split(": ")[1].split("Gear")[0] + "Gear";
        gearData = gearData + "gearType=" + gearType + ',';
        gearData = gearData + "unitSystem=" + (isInch ? "in" : "mm") + ',';
        gearData = gearData + "module=" + document.getElementById("PB_module_"+i).value + ',';
        gearData = gearData + "numTeeth=" + document.getElementById("PB_numTeeth_"+i).value + ',';
        if(gearType == "Helical Gear") {
            gearData = gearData + "helixAngle=" + document.getElementById("PB_helix_angle_"+i).value + ',';
            var isLH = document.getElementById("PB_helix_angle_U_"+i).checked;
            gearData = gearData + "helixDirection=" + (isLH ? "LH" : "RH") + ',';
        }
        gearData = gearData + "startPos=" + document.getElementById("PB_gear_startPos_"+i).value + ',';
        gearData = gearData + "endPos=" + document.getElementById("PB_gear_endPos_"+i).value + ',';
        gearData = gearData + "profileShift=" + document.getElementById('PB_gear_profileShift_'+i).value + ',';
        gearData = gearData + "pressureAngle=" + document.getElementById('PB_gearPA_'+i).value;
        gearData = gearData + ";";

        
    }

    //activate only the selected gear
    if(!PB_gearAccordion.hasAttribute("selectedGear")) {
        PB_gearAccordion.setAttribute("selectedGear", -1);
    }
    var selectedGear = PB_gearAccordion.getAttribute("selectedGear");
    for(i=0; i < numGears; i++) {
        var accordionExpansion = document.getElementById('PB_collapsedGear_'+i);
        if(selectedGear == i) {
            //add active to classname
            accordionExpansion.className = "accordionExpansion active";
        } else {
            //remove active from classname
            accordionExpansion.className = accordionExpansion.className.replace(" active", "");
        }
    }

    document.getElementById("PB_gearDetails").value = gearData;
    for (i = 0; i < numGears; i++) {
        updateGearAdvancedDetails(i);
    }

    updateSVGviewer();
    changeQuantity_priceBox();

}

function updateGearAdvancedDetails(gearNumber) {

    var gearDetails = document.getElementById("PB_gearDetails").value;
    var gearDetailArray = gearDetails.split(";");
    var numGears = gearDetailArray.length - 1;
    if(gearNumber >= numGears) { return; }

    const G = gearMath(gearNumber, gearDetails, document.getElementById("PB_Create_units_").value, "gear");

    var detailText = '';
    detailText += "Pitch Diameter = "+parseFloat((G.pitchRadius * 2).toFixed(3))+" "+G.unitSystem+"<br>";
    detailText += "Addendum = "+parseFloat(G.addendum.toFixed(3))+" "+G.unitSystem+"<br>";
    detailText += "Dedendum = "+parseFloat(G.dedendum.toFixed(3))+" "+G.unitSystem+"<br>";
    detailText += "Addendum Circle = "+parseFloat((G.addendumRadius * 2).toFixed(3))+" "+G.unitSystem+"<br>";
    detailText += "Dedendum Circle = "+parseFloat((G.dedendumRadius * 2).toFixed(3))+" "+G.unitSystem+"<br>";
    detailText += "Circular Pitch = "+parseFloat(G.circularPitch.toFixed(3))+" "+G.unitSystem+"<br>";

    var PB_gear_details = document.getElementById("PB_gear_advanced_details_"+gearNumber);
    PB_gear_details.innerHTML = detailText;

}

const gearOptions = [
  { text: 'Spur Gear', imageSrc: 'resources/part renders/spur gear.png' },
  { text: 'Helical Gear', imageSrc: 'resources/part renders/helical gear left hand.png' }
];

function createGearDropdown() {
    console.log("clicked");
  var existing = document.getElementById('PB_gearDropdown');
  if (existing) {
    existing.remove(); // Toggle dropdown
    return;
  }

  var PB_gearAccordion = document.getElementById("PB_gearAccordion");
if (!PB_gearAccordion) { return; }

  var button = document.getElementById('PB_gear_addGear');
  var dropdown = document.createElement('ul');
  dropdown.className = 'image-dropdown';
  dropdown.id = 'PB_gearDropdown';

  gearOptions.forEach(option => {
    var li = document.createElement('li');
    li.setAttribute('onclick', 'addGear("'+option.text+'");');
    
    var img = document.createElement('img');
    img.src = option.imageSrc;
    img.alt = option.text;

    var span = document.createElement('span');
    span.textContent = option.text;

    li.appendChild(img);
    li.appendChild(span);
    dropdown.appendChild(li);
  });

  PB_gearAccordion.appendChild(dropdown);

  var rect = button.getBoundingClientRect();
  /*dropdown.style.left = `${rect.left}px`;
  dropdown.style.top = `${rect.bottom}px`;*/

  // Close dropdown on outside click
  document.addEventListener('click', handleOutsideClick);
}

function handleOutsideClick(e) {
  var dropdown = document.getElementById('PB_gearDropdown');
  var button = document.getElementById('PB_gear_addGear');
  if (dropdown && !dropdown.contains(e.target) && e.target !== button) {
    dropdown.remove();
    document.removeEventListener('click', handleOutsideClick);
  }
}

function displayAdvancedGear(gearNum) {
    document.getElementById("PB_gear_advancedModal_"+gearNum).style.display = 'block';
}

function closeAdvancedGear(gearNum) {
    document.getElementById("PB_gear_advancedModal_"+gearNum).style.display = 'none';
}

/****************************** review page *****************************/

function changePartName() {
    document.getElementById("PB_partName").value = document.getElementById("PB_review_partName").value;
}




/************************** HTML DOM Elements *************************************/


function createNumberInput(parent, labelText, value, IdTextPrefix, IdTextSuffix, unitText, toolTip, toolTipLink, functionString) {

    var label = document.createElement('label');
    label.id = IdTextPrefix+'_L'+IdTextSuffix;
    label.setAttribute('for', IdTextPrefix+IdTextSuffix);
    if ((toolTip == "") && (toolTipLink == "")) {
        label.innerHTML = labelText + unitText;
    } else if (toolTipLink == "") {
        label.className = 'label-with-tooltip';
        label.innerHTML = labelText + unitText + `<span class="tooltip">ⓘ<div class="tooltip-text">`+toolTip+` 
        </div></span>`;
    } else {
        label.className = 'label-with-tooltip';
        label.innerHTML = labelText + unitText + `<span class="tooltip">ⓘ<div class="tooltip-text">`+toolTip+` 
        <a href="`+toolTipLink+`" target="_blank">More info</a></div></span>`;
    }
    
    var div = document.createElement('div');
    var input = document.createElement('input');
    input.id = IdTextPrefix+IdTextSuffix;
    input.className = 'numberInput';
    input.setAttribute('value', value);
    input.setAttribute('onchange', functionString);

    div.appendChild(input);
    parent.appendChild(label);
    parent.appendChild(div);

}

function createUnitToggler(parent, IdTextPrefix, IdTextSuffix, checkedLabel, uncheckedLabel, functionString) {
    
        //unit toggler structural label
        var label = document.createElement('label');
        label.className = 'unitToggler';
        parent.appendChild(label);

        //unit toggler checkbox
        var input = document.createElement('input');
        input.type = 'checkbox';
        input.className = 'unit-toggle';
        input.id = IdTextPrefix+IdTextSuffix;
        input.setAttribute('onchange', functionString);
        label.appendChild(input);

        //unit toggler container div
        var cd = document.createElement('div');
        cd.className = 'switch-container';
        label.appendChild(cd);

        //unit toggler switch label container div
        var slcd = document.createElement('div');
        slcd.className = 'switch-labels';
        cd.appendChild(slcd);

        //unit toggler inch span
        var inS = document.createElement('span');
        inS.innerText = checkedLabel;
        slcd.appendChild(inS);
        //unit toggler mm span
        var mmS = document.createElement('span');
        mmS.innerText = uncheckedLabel;
        slcd.appendChild(mmS);

        //unit toggler switch slider div
        var slider = document.createElement('div');
        slider.className = 'switch-slider';
        cd.appendChild(slider);     

}

function createCenteredDiv(parent) {
    var div = document.createElement('div');
    div.className = "centeredDiv"
    parent.appendChild(div);
    return div;
}
  
function createThematicBreak(parent) {
    var line = document.createElement("hr");
    parent.appendChild(line);
}

function createDropDown(parent, labelText, IdTextPrefix, IdTextSuffix, unitText, toolTip, toolTipLink, functionString) {
    //module selector
    var label = document.createElement('label');
    label.id = IdTextPrefix+'_L'+IdTextSuffix;
    label.setAttribute('for', IdTextPrefix+IdTextSuffix);
    if ((toolTip == "") && (toolTipLink == "")) {
        label.innerHTML = labelText + unitText;
    } else if (toolTipLink == "") {
        label.className = 'label-with-tooltip';
        label.innerHTML = labelText + unitText + `<span class="tooltip">ⓘ<div class="tooltip-text">`+toolTip+` 
        </div></span>`;
    } else {
        label.className = 'label-with-tooltip';
        label.innerHTML = labelText + unitText + `<span class="tooltip">ⓘ<div class="tooltip-text">`+toolTip+` 
        <a href="`+toolTipLink+`" target="_blank">More info</a></div></span>`;
    }

    var div = document.createElement('div');
    var select = document.createElement('select');
    select.id = IdTextPrefix+IdTextSuffix;
    select.className = 'dropdown';
    select.setAttribute('onchange', functionString);
    
    div.appendChild(select);
    parent.appendChild(label);
    parent.appendChild(div);
    return select;
}

function fillDropDown(dropdown, optionValues, optionTitles) {
    for(var i=0; i<optionValues.length; i++) {
        var opt = document.createElement('option');
        opt.value = optionValues[i];
        opt.innerHTML = optionTitles[i];
        dropdown.appendChild(opt);
    }
}




/******************************* Used by parts and cart *************************************/

function addGearsToThumbnail(partNumber) {
    var thumbnailSVG = document.getElementById("partThumbnailSVG_"+partNumber);
    var gearDetails = document.getElementById("partGearDetails_"+partNumber).innerText;
    var profileUnits = document.getElementById("partProfileUnits_"+partNumber).innerText;
    var numGears = Number(gearDetails.split(";").length) - 1;
    var htmlString = '';
    var toothColor = 'rgba(204,17,17,0.5)';
    var viewBox = "-15 -15 30 30";
    var strokeWidth = getStrokeWidth(viewBox);

    //configure stroke widths and viewbox correctly
    var profilePaths = thumbnailSVG.getElementsByTagName("path");
    for (var i=0; i<profilePaths.length; i++ ) {
        if(i == 0) {
            viewBox = getViewBox(profilePaths[i].getAttribute('d'));
            strokeWidth = getStrokeWidth(viewBox);
        }
        profilePaths[i].setAttribute('stroke-width', strokeWidth);
    }
    thumbnailSVG.setAttribute('viewBox', viewBox);

    //add gears
    for(var i=0; i<numGears; i++) {
        htmlString += '<g id="PB_Create_gear_toothLine_'+i+'" stroke="'+toothColor+'" stroke-width="'+strokeWidth*1.2+'" transform="scale(1, -1)">' + toothPathSVG(i, gearDetails, profileUnits) + '</g>';
    }
    thumbnailSVG.innerHTML += htmlString;

}


<?php

declare(strict_types=1);
require_once 'SVGchecker.inc.php';

function createProfile(string $SVGstring, string $SVGvectorString, string $SVGaxisString, string $units) {

    $profileArray = [];

    $profileArray['originalSVGstring'] = $SVGstring;        //we just store this for reference; nothing is done with it
    $profileArray['vectorizedSVGstring'] = $SVGvectorString;    //vertexArray will be derived from this
    $profileArray['axisString'] = $SVGaxisString;
    $profileArray['originalUnits'] = $units;

    //convert SVG into numeric arrays
    $profileArray['vertexArray'] = profile_makeVertexArray($SVGvectorString, $units);
    $profileArray['axisArray'] = profile_makeVertexArray($SVGaxisString, $units);
    removeRedundantPoints($profileArray['vertexArray']);
    $profileArray['numVertices'] = sizeof($profileArray['vertexArray']);
    if($profileArray['numVertices'] < 3) { return $profileArray; }      //continuing with only 2 points will cause some bad math

    //make revolution axis align with X
    profile_rotateSVG($profileArray);

    //decide&change orientation
    $minMax = profile_findMinMax($profileArray);
    $corners = profile_findCorners($profileArray, $minMax);
    profile_enclosedArea($profileArray, $minMax);
    $orientation = profile_chooseOrientation($profileArray, $minMax, $corners);
    profile_orientPart($profileArray, $minMax, $orientation);

    //calculate and store other profile properties
    $profileArray['orientation'] = $orientation;
    $profileArray['minMax'] = profile_findMinMax($profileArray);
    $profileArray['corners'] = profile_findCorners($profileArray, $profileArray['minMax']);
    profile_enclosedArea($profileArray, $profileArray['minMax']);
    
    calcProfileLimits($profileArray);

    return $profileArray;
}

function profile_makeVertexArray (string $SVGvectorString, string $units) {
    
    //records everything in inches
    $sf = 1;
    if ($units == "mm") {
        $sf = 25.4;
    }

    //split at letters
    $lineTypeMatchPattern = '/([MLHVCSQTAZ])/i';
    $dataArray = preg_split($lineTypeMatchPattern, $SVGvectorString, -1, PREG_SPLIT_NO_EMPTY/* | PREG_SPLIT_DELIM_CAPTURE*/);
    $Array = [];
    foreach($dataArray as $data) {
        $argArray = preg_split('/([\s,])/', $data, -1, PREG_SPLIT_NO_EMPTY);
        $argLen = sizeof($argArray);
        if ($argLen > 1) {
            //ignore any elements with less than 2 arguments (like Z commands). Endpoint X and Y are always the last 2 values in the argument list
            $Array[] = array('x' => floatval($argArray[($argLen-2)]/$sf), 'y' => floatval($argArray[($argLen-1)]/$sf));
        }
    }

    return $Array;
}

//takes existing profile ($vertexArray) and revolution axis ($axisArray) and rotates all points 
//around the origin so that the axis is parallel with X. also translates everything in Y so that
//axis of revolution passes through 0,0. If the resulting transformation has negative radii, it will 
//mirror all points about the revolution axis.
function profile_rotateSVG(array &$profileArray) {
    $dx = $profileArray['axisArray'][1]['x'] - $profileArray['axisArray'][0]['x'];
    $dy = $profileArray['axisArray'][1]['y'] - $profileArray['axisArray'][0]['y'];
    $d = sqrt(pow($dx, 2) + pow($dy, 2));
    $newX = 0.0;
    $newY = 0.0;

    //rotate Axis
    for($i=0; $i<2; $i++) {
        $newX = (($profileArray['axisArray'][$i]['x'] * $dx) + ($profileArray['axisArray'][$i]['y'] * $dy)) / $d;
        $newY = (($profileArray['axisArray'][$i]['y'] * $dx) - ($profileArray['axisArray'][$i]['x'] * $dy)) / $d;
        $profileArray['axisArray'][$i]['x'] = $newX;
        $profileArray['axisArray'][$i]['y'] = $newY;
    }

    $yshift = $profileArray['axisArray'][0]['y'];
    //translate Axis
    for($i=0; $i<2; $i++) {
        $profileArray['axisArray'][$i]['y'] = 0.0;
    }

    //rotate and translate profile
    for($i=0; $i<($profileArray['numVertices']); $i++) {
        $newX = (($profileArray['vertexArray'][$i]['x'] * $dx) + ($profileArray['vertexArray'][$i]['y'] * $dy)) / $d;
        $newY = (($profileArray['vertexArray'][$i]['y'] * $dx) - ($profileArray['vertexArray'][$i]['x'] * $dy)) / $d;
        $newY = $newY - $yshift;
        $profileArray['vertexArray'][$i]['x'] = $newX;
        $profileArray['vertexArray'][$i]['y'] = $newY;
    }

    //mirror if any radii are negative
    $minmax = profile_findMinMax($profileArray);
    $minR = $minmax['minY'];
    if(($minR < -0.00001)) {
        for($i=0; $i<($profileArray['numVertices']); $i++) {
            $profileArray['vertexArray'][$i]['y'] = -($profileArray['vertexArray'][$i]['y']);
        }
    } 

}

//returns an array of float values {minX, maxX, minY, maxY}
function profile_findMinMax(array $profileArray) {

    $maxX = -PHP_FLOAT_MAX;
    $maxY = -PHP_FLOAT_MAX;
    $minX = PHP_FLOAT_MAX;
    $minY = PHP_FLOAT_MAX;
    $xVal = 0.0;
    $yVal = 0.0;

    for($i=0; $i<$profileArray['numVertices']; $i++) {
        $xVal = $profileArray['vertexArray'][$i]['x'];
        $yVal = $profileArray['vertexArray'][$i]['y'];
        if($xVal > $maxX) { $maxX = $xVal; }
        if($xVal < $minX) { $minX = $xVal; }
        if($yVal > $maxY) { $maxY = $yVal; }
        if($yVal < $minY) { $minY = $yVal; }
    }

    return array('minX'=>$minX, 'maxX'=>$maxX, 'minY'=>$minY, 'maxY'=>$maxY);
}

//returns an array of the indices of the corner vertices (corners defined at maximums along the axis of revolution)
//axis of revolution is assumed to be the X-axis, so 2 corners will be at minX and 2 corners will be at maxX
function profile_findCorners(array $profileArray, array $minmax) {
    $maxXindices = [];
    $minXindices = [];

    /*
    minX         maxX    
             _
        3 __| |
        |     |__ 2
        |    ____|
        |___|    1
        0
    _ _ _ _ _ _ _ _ X-axis

    */

    //collect all vertices at minX and maxX
    for($i=0; $i<$profileArray['numVertices']; $i++) {
        if(abs($profileArray['vertexArray'][$i]['x'] - $minmax['minX']) < 0.00001) {
                //at minX
                array_push($minXindices, $i);
            } else if(abs($profileArray['vertexArray'][$i]['x'] - $minmax['maxX']) < 0.00001) {
                //at maxX
                array_push($maxXindices, $i);
            }
    }

    //starter values for corner indices
    $cornerArray = array($minXindices[0], $maxXindices[0], $maxXindices[0], $minXindices[0]);

    //identify maxY and minY within the minX subset
    $minY = $profileArray['vertexArray'][$minXindices[0]]['y'];
    $maxY = $minY;
    for($i=1; $i<sizeof($minXindices); $i++) {
        if($profileArray['vertexArray'][$minXindices[$i]]['y'] < $minY) {
            $minY = $profileArray['vertexArray'][$minXindices[$i]]['y'];
            $cornerArray[0] = $minXindices[$i];
        }
        if($profileArray['vertexArray'][$minXindices[$i]]['y'] > $maxY) {
            $maxY = $profileArray['vertexArray'][$minXindices[$i]]['y'];
            $cornerArray[3] = $minXindices[$i];
        }
    }

    //identify maxY and minY within the maxX subset
    $minY = $profileArray['vertexArray'][$maxXindices[0]]['y'];
    $maxY = $minY;
    for($i=1; $i<sizeof($maxXindices); $i++) {
        if($profileArray['vertexArray'][$maxXindices[$i]]['y'] < $minY) {
            $minY = $profileArray['vertexArray'][$maxXindices[$i]]['y'];
            $cornerArray[1] = $maxXindices[$i];
        }
        if($profileArray['vertexArray'][$maxXindices[$i]]['y'] > $maxY) {
            $maxY = $profileArray['vertexArray'][$maxXindices[$i]]['y'];
            $cornerArray[2] = $maxXindices[$i];
        }
    }

    return $cornerArray;
}

//if the optimum orientation is with minX towards the remaining stock, returns even number. else odd
function profile_chooseOrientation(array $profileArray, array $minMax, array $corners) {
    //if the ID has different diameters, place the larger diameter away from the stock
    $IRa = $profileArray['vertexArray'][$corners[0]]['y'];
    $IRb = $profileArray['vertexArray'][$corners[1]]['y'];
    if (($IRa - $IRb) > 0.00001) {
        return 1;
    }
    if (($IRb - $IRa) > 0.00001) {
        return 0;
    }

    //if one side has too small of a wall thickness, put that away from the stock
    $ORa = $profileArray['vertexArray'][$corners[3]]['y'];
    $ORb = $profileArray['vertexArray'][$corners[2]]['y'];
    $wallThicknessA = $ORa - $IRa;
    $wallThicknessB = $ORb - $IRb;
    $minWallThickness = 0.04;    //in
    if ($wallThicknessA <= $wallThicknessB) {
        if ($wallThicknessA < $minWallThickness) {
            return 3;
        }
    } else if ($wallThicknessB < $wallThicknessA) {
        if ($wallThicknessB < $minWallThickness) {
            return 2;
        }
    }

    //choose orientation with the lowest L:D ratio 
    $forwardLD = profile_calcLDratio($profileArray, $minMax, $corners, 0);
    $backwardLD = profile_calcLDratio($profileArray, $minMax, $corners, 1);
    if($forwardLD < $backwardLD) {
        return 4;
    } else if($backwardLD < $forwardLD){
        return 5;
    }

    //if one side has too small of a surface area, put that away from the stock
    $surfaceAreaA = pi() * (pow($ORa,2) - pow($IRa,2));
    $surfaceAreaB = pi() * (pow($ORb,2) - pow($IRb,2));
    $minSurfaceArea = 0.025;     //in^2
    if ($surfaceAreaA <= $surfaceAreaB) {
        if ($surfaceAreaA < $minSurfaceArea) {
            return 7;
        } else {
            //place the smaller surface area toward the stock
            return 6;
        }
    } else if ($surfaceAreaB < $surfaceAreaA) {
        if ($surfaceAreaB < $minSurfaceArea) {
            return 8;
        } else {
            //place the smaller surface area toward the stock
            return 9;
        }
    }

    return 10;


}

//tranforms the coordinate system so that
//  orientation is correct
//  the rightmost point is at 0
function profile_orientPart(array &$profileArray, array $minmax, int $orientation) {

    $newX = 0.0;
    $newY = 0.0;
    $minX = $minmax['minX'];
    $maxX = $minmax['maxX'];

    for($i=0; $i<($profileArray['numVertices']); $i++) {
        if ($orientation % 2) {
            //odd- maxX goes toward the stock
            $newX = ($minX - $profileArray['vertexArray'][$i]['x']);
        } else {
            //even- minX goes toward the stock
            $newX = ($profileArray['vertexArray'][$i]['x'] - $maxX);
        }
        $newY = $profileArray['vertexArray'][$i]['y'];
        $profileArray['vertexArray'][$i]['x'] = $newX;
        $profileArray['vertexArray'][$i]['y'] = $newY;
    }
    if ($orientation % 2) {
        $profileArray['xShift'] = $minX;
    } else {
        $profileArray['xShift'] = -$maxX;
    }
}

//sets the area contained within vertexArray. Negative if the vertexes are ordered counter-clockwise, positive for clockwise
function profile_enclosedArea(array &$profileArray, array $minMax) {
    $yshift = $minMax['minY'];
    $area = 0.0;
    $xa;
    $xb;
    $ya;
    $yb;
    $numVert = $profileArray['numVertices'];

    for($i=0; $i<$numVert; $i++) {
        $xb = $profileArray['vertexArray'][$i]['x'];
        $yb = $profileArray['vertexArray'][$i]['y'] - $yshift;
        if ($i < 1) {
            $xa = $profileArray['vertexArray'][$numVert-1]['x'];
            $ya = $profileArray['vertexArray'][$numVert-1]['y'] - $yshift;
        } else {
            $xa = $profileArray['vertexArray'][$i-1]['x'];
            $ya = $profileArray['vertexArray'][$i-1]['y'] - $yshift;
        }
        $area += ($xb - $xa) * ($ya + $yb) / 2.0;
    }
    
    $inc = -1;
    if ($area > 0) {
        $inc = 1;
    } 

    $profileArray['area'] = $area;
    $profileArray['incDirection'] = $inc;
}

//returns an array of [volume, surfaceArea] 
// volume is of the solid made by revolving vertexArray (not enclosed) around the x Axis
// surfaceArea is of the surface made by revolving the vertexArray (not enclosed) around the x Axis (does not include endcaps unless they are in the vertexArray)
function profile_pathVolumeAndSurfaceArea(array $vertexArray) {
    $volume = 0.0;
    $surfaceArea = 0.0;
    $xa;
    $xb;
    $ya;
    $yb;
    $numVert = sizeof($vertexArray);

    for($i=1; $i<$numVert; $i++) {
        $xb = $vertexArray[$i]['x'];
        $yb = $vertexArray[$i]['y'];
        $xa = $vertexArray[$i-1]['x'];
        $ya = $vertexArray[$i-1]['y'];
        if (abs($yb-$ya) < 0.000001) {
            $volume += pi() * ($xb-$xa) * pow($ya, 2);
        } else {
            $volume += pi() * ($xb-$xa) * (pow($yb,3)-pow($ya,3)) / (3 * ($yb-$ya));
        }
        $surfaceArea += pi() * ($yb+$ya) * sqrt(pow($yb-$ya,2)+pow($xb-$xa,2));
        
    }

    return array('volume' => abs($volume), 'surfaceArea' => abs($surfaceArea));
}


function calcProfileLimits(array &$profileArray) {

    //OD
    $profileArray['OD'] = 2 * $profileArray['minMax']['maxY'];
    //Length
    $profileArray['length'] = $profileArray['minMax']['maxX'] - $profileArray['minMax']['minX'];

    //make 4 separate arrays for ID, face, OD, and parting face, all incrementing in that order (CCW)
    $vertexArray = $profileArray['vertexArray'];
    $inc = -1; if($profileArray['area'] < 0) { $inc = 1; }
    $profileArray['IDvertexArray'] = subArray($vertexArray, $profileArray['corners'][0], $profileArray['corners'][1], $inc);
    $profileArray['FaceVertexArray'] = subArray($vertexArray, $profileArray['corners'][1], $profileArray['corners'][2], $inc);
    $profileArray['ODvertexArray'] = subArray($vertexArray, $profileArray['corners'][2], $profileArray['corners'][3], $inc);
    $profileArray['BackVertexArray'] = subArray($vertexArray, $profileArray['corners'][3], $profileArray['corners'][0], $inc);

    //wall thickness
    $profileArray['wallThickness'] = profile_calcWallThickness($profileArray, 0.04);

    //L:Dratio
    $profileArray['LDratio'] = profile_calcLDratio($profileArray, $profileArray['minMax'], $profileArray['corners']);

    //used for price estimation
    //ID volume and surface area
    $VSA = profile_pathVolumeAndSurfaceArea($profileArray['IDvertexArray']);
    $profileArray['IDvolume'] = $VSA['volume'];
    $profileArray['IDsurfaceArea'] = $VSA['surfaceArea'];
    //OD volume and surface area
    $VSA = profile_pathVolumeAndSurfaceArea($profileArray['ODvertexArray']);
    $profileArray['ODvolume'] = $VSA['volume'];
    $profileArray['ODsurfaceArea'] = $VSA['surfaceArea'];




}

//creates a sub-array of fullArray from startIndex to endIndex
// if inc is 1, the order is preserved
// if inc is -1, the order is reversed
// if inc is anything else, an empty array is returned
// if startIndex or endIndex are outside the range of fullArray, an empty array is returned
function subArray(array $fullArray, int $startIndex, int $endIndex, int $inc) {

    $subArray = [];
    //inc is not unity
    if (($inc != -1) && ($inc != 1)) { return $subArray; }
    //start or end are outside range
    $numVertices = sizeof($fullArray);
    if(($startIndex < 0) || ($startIndex >= $numVertices) || ($endIndex < 0) || ($endIndex >= $numVertices)) {
        return $subArray;
    }

    $i = $startIndex;
    $complete = 0;
    while (!$complete) {
        
        $subArray[] = $fullArray[$i];

        //exit condition
        if($i == $endIndex) { $complete = 1; }

        //increment
        $i += $inc;
        //wrap i
        if($inc > 0) {
            if ($i >= $numVertices) { $i = 0; }
        } else {
            if ($i < 0) { $i = $numVertices-1; }
        }
    }

    return $subArray;

}

function profile_calcLDratio(array $profileArray, array $minMax, array $corners, int $direction=0) {
    $maxLD = 0.0;
    $endX = $minMax['maxX'];
    if($direction % 2) { $endX = $minMax['minX']; }

    //get ODvertexArray
    $inc = -1; if($profileArray['area'] < 0) { $inc = 1; }
    $ODvertexArray = subArray($profileArray['vertexArray'], $corners[2], $corners[3], $inc);

    foreach($ODvertexArray as $vertex) {
        $xa = $vertex['x'];
        $ya = $vertex['y'];
        if($ya < 0.0001) { $ya = 0.0001; }  //avoid division by 0

        $LD = abs($endX - $xa) / ($ya * 2.0);
        if($LD > $maxLD) { $maxLD = $LD; }
    }
    return $maxLD;
}

//finds the minimum distance between any point on the OD to any point on the ID
//ignores anything within "threshold_in" from the ends of the part - this ignores things like end chamfers/fillets or any parts that end in a point/ball
function profile_calcWallThickness(array $profileArray, float $threshold_in) {

    //truncate the OD vertices of the part
    $ODvertexArray = profile_truncateVerticesX($profileArray['ODvertexArray'], $profileArray['minMax']['maxX']-$threshold_in, $profileArray['minMax']['minX']+$threshold_in);
    //truncate the ID vertices of the part
    $IDvertexArray = profile_truncateVerticesX($profileArray['IDvertexArray'], $profileArray['minMax']['maxX']-$threshold_in, $profileArray['minMax']['minX']+$threshold_in);

    return minimumDistance($IDvertexArray, $ODvertexArray);
}



function profile_truncateVerticesX(array $vertexArray, float $maxX, float $minX, bool $returnEmpty=false) {

    $truncatedArray = [];

    for($i=0; $i<sizeof($vertexArray)-1; $i++) {
        $currX = $vertexArray[$i]['x'];
        $currY = $vertexArray[$i]['y'];
        $nextX = $vertexArray[$i+1]['x'];
        $nextY = $vertexArray[$i+1]['y'];

        if($currX < $minX) {
            if($nextX < $minX) {
                //do nothing
            } else if (($nextX >= $minX) && ($nextX <= $maxX)) {
                //add point that crosses minX
                $truncatedArray[] = array('x'=>$minX, 'y'=>extrapolateY($minX, $currX, $nextX, $currY, $nextY));
            } else if ($nextX > $maxX) {
                //add point that crosses minX, add point that crosses maxX
                $truncatedArray[] = array('x'=>$minX, 'y'=>extrapolateY($minX, $currX, $nextX, $currY, $nextY));
                $truncatedArray[] = array('x'=>$maxX, 'y'=>extrapolateY($maxX, $currX, $nextX, $currY, $nextY));
            }
        } else if (($currX >= $minX) && ($currX <= $maxX)) {
            if($nextX < $minX) {
                //add curr, add point that crosses minX
                $truncatedArray[] = array('x'=>$currX, 'y'=>$currY);
                $truncatedArray[] = array('x'=>$minX, 'y'=>extrapolateY($minX, $currX, $nextX, $currY, $nextY));
            } else if (($nextX >= $minX) && ($nextX <= $maxX)) {
                //add curr
                $truncatedArray[] = array('x'=>$currX, 'y'=>$currY);
            } else if ($nextX > $maxX) {
                //add curr, add point that crosses maxX
                $truncatedArray[] = array('x'=>$currX, 'y'=>$currY);
                $truncatedArray[] = array('x'=>$maxX, 'y'=>extrapolateY($maxX, $currX, $nextX, $currY, $nextY));
            }
        } else if ($currX > $maxX) {
            if($nextX < $minX) {
                //add point that crosses maxX, add point that crosses minX
                $truncatedArray[] = array('x'=>$maxX, 'y'=>extrapolateY($maxX, $currX, $nextX, $currY, $nextY));
                $truncatedArray[] = array('x'=>$minX, 'y'=>extrapolateY($minX, $currX, $nextX, $currY, $nextY));
            } else if (($nextX >= $minX) && ($nextX <= $maxX)) {
                //add point that crosses maxX
                $truncatedArray[] = array('x'=>$maxX, 'y'=>extrapolateY($maxX, $currX, $nextX, $currY, $nextY));
            } else if ($nextX > $maxX) {
                //do nothing
            }
        }
    }
    //last point never got added, so check it and add
    if (($nextX >= $minX) && ($nextX <= $maxX)) {
        //add last
        $truncatedArray[] = array('x'=>$nextX, 'y'=>$nextY);
    }

    //if the part is thinner than the truncation, truncatedArray will be empty. To prevent this:
    if($returnEmpty) { return $truncatedArray; }
    if($truncatedArray) {
        return $truncatedArray;
    } else {
        return $vertexArray;
    }
    
}

function profile_truncateVerticesY(array $vertexArray, float $maxY, float $minY, bool $returnEmpty=false) {

    $truncatedArray = [];

    for($i=0; $i<sizeof($vertexArray)-1; $i++) {
        $currX = $vertexArray[$i]['x'];
        $currY = $vertexArray[$i]['y'];
        $nextX = $vertexArray[$i+1]['x'];
        $nextY = $vertexArray[$i+1]['y'];

        if($currY < $minY) {
            if($nextY < $minY) {
                //do nothing
            } else if (($nextY >= $minY) && ($nextY <= $maxY)) {
                //add point that crosses minY
                $truncatedArray[] = array('y'=>$minY, 'x'=>extrapolateX($minY, $currX, $nextX, $currY, $nextY));
            } else if ($nextY > $maxY) {
                //add point that crosses minY, add point that crosses maxY
                $truncatedArray[] = array('y'=>$minY, 'x'=>extrapolateX($minY, $currX, $nextX, $currY, $nextY));
                $truncatedArray[] = array('y'=>$maxY, 'x'=>extrapolateX($maxY, $currX, $nextX, $currY, $nextY));
            }
        } else if (($currY >= $minY) && ($currY <= $maxY)) {
            if($nextY < $minY) {
                //add curr, add point that crosses minY
                $truncatedArray[] = array('y'=>$currY, 'x'=>$currX);
                $truncatedArray[] = array('y'=>$minY, 'x'=>extrapolateX($minY, $currX, $nextX, $currY, $nextY));
            } else if (($nextY >= $minY) && ($nextY <= $maxY)) {
                //add curr
                $truncatedArray[] = array('y'=>$currY, 'x'=>$currX);
            } else if ($nextY > $maxY) {
                //add curr, add point that crosses maxY
                $truncatedArray[] = array('y'=>$currY, 'x'=>$currX);
                $truncatedArray[] = array('y'=>$maxY, 'x'=>extrapolateX($maxY, $currX, $nextX, $currY, $nextY));
            }
        } else if ($currY > $maxY) {
            if($nextY < $minY) {
                //add point that crosses maxY, add point that crosses minY
                $truncatedArray[] = array('y'=>$maxY, 'x'=>extrapolateX($maxY, $currX, $nextX, $currY, $nextY));
                $truncatedArray[] = array('y'=>$minY, 'x'=>extrapolateX($minY, $currX, $nextX, $currY, $nextY));
            } else if (($nextY >= $minY) && ($nextY <= $maxY)) {
                //add point that crosses maxY
                $truncatedArray[] = array('y'=>$maxY, 'x'=>extrapolateX($maxY, $currX, $nextX, $currY, $nextY));
            } else if ($nextY > $maxY) {
                //do nothing
            }
        }
    }
    //last point never got added, so check it and add
    if (($nextY >= $minY) && ($nextY <= $maxY)) {
        //add last
        $truncatedArray[] = array('x'=>$nextX, 'y'=>$nextY);
    }

    //if the part is thinner than the truncation, truncatedArray will be empty. To prevent this:
    if($returnEmpty) { return $truncatedArray; }
    if($truncatedArray) {
        return $truncatedArray;
    } else {
        return $vertexArray;
    }
    
}

function truncateVertexArray(array $vertexArray, float $maxX, float $minX, float $maxY, float $minY) {
    
    //truncateX
    $truncX = [];
    $inside_p = (($vertexArray[0]['x'] >= $minX) && ($vertexArray[0]['x'] <= $maxX));
    if($inside_p) { $truncX[] = $vertexArray[0]; }
    for($i=1; $i<sizeof($vertexArray); $i++) {
        $c = $vertexArray[$i];
        $p = $vertexArray[$i-1];
        $inside_c = (($c['x'] >= $minX) && ($c['x'] <= $maxX));
        if($inside_c) {
            if($inside_p) {
                //curr inside, prev inside - add curr
                $truncX[] = $c;
            } else {
                //curr inside, prev outside - add intersection and curr
                if($p['x'] <= $minX)  { $truncX[] = array('x'=>$minX,'y'=>$p['y'] + (($c['y']-$p['y']) * ($minX-$p['x']) / ($c['x']-$p['x']))); }
                                 else { $truncX[] = array('x'=>$maxX,'y'=>$p['y'] + (($c['y']-$p['y']) * ($maxX-$p['x']) / ($c['x']-$p['x']))); }
                $truncX[] = $c;
            }
        } else {
            if($inside_p) {
                //curr outside, prev inside - add intersection
                if($c['x'] <= $minX)  { $truncX[] = array('x'=>$minX,'y'=>$p['y'] + (($c['y']-$p['y']) * ($minX-$p['x']) / ($c['x']-$p['x']))); }
                                 else { $truncX[] = array('x'=>$maxX,'y'=>$p['y'] + (($c['y']-$p['y']) * ($maxX-$p['x']) / ($c['x']-$p['x']))); }
            } else {
                //curr outside, prev outside - add 2 intersections if line spans across region
                if(($c['x'] <= $minX) && ($p['x'] >= $maxX)) {
                    $truncX[] = array('x'=>$maxX,'y'=>$p['y'] + (($c['y']-$p['y']) * ($maxX-$p['x']) / ($c['x']-$p['x'])));
                    $truncX[] = array('x'=>$minX,'y'=>$p['y'] + (($c['y']-$p['y']) * ($minX-$p['x']) / ($c['x']-$p['x'])));
                } else if (($p['x'] <= $minX) && ($c['x'] >= $maxX)) {
                    $truncX[] = array('x'=>$minX,'y'=>$p['y'] + (($c['y']-$p['y']) * ($minX-$p['x']) / ($c['x']-$p['x'])));
                    $truncX[] = array('x'=>$maxX,'y'=>$p['y'] + (($c['y']-$p['y']) * ($maxX-$p['x']) / ($c['x']-$p['x'])));
                }
            }
        }
        $inside_p = $inside_c;
    }
    if(!$truncX) { return []; }

    //truncateY
    $truncXY = [];
    $inside_p = (($truncX[0]['y'] >= $minY) && ($truncX[0]['y'] <= $maxY));
    if($inside_p) { $truncXY[] = $truncX[0]; }
    for($i=1; $i<sizeof($truncX); $i++) {
        $c = $truncX[$i];
        $p = $truncX[$i-1];
        $inside_c = (($c['y'] >= $minY) && ($c['y'] <= $maxY));
        if($inside_c) {
            if($inside_p) {
                //curr inside, prev inside - add curr
                $truncXY[] = $c;
            } else {
                //curr inside, prev outside - add intersection and curr
                if($p['y'] <= $minY)  { $truncXY[] = array('x'=>$p['x'] + (($c['x']-$p['x']) * ($minY-$p['y']) / ($c['y']-$p['y'])), 'y'=>$minY); }
                                 else { $truncXY[] = array('x'=>$p['x'] + (($c['x']-$p['x']) * ($maxY-$p['y']) / ($c['y']-$p['y'])), 'y'=>$maxY); }
                $truncXY[] = $c;
            }
        } else {
            if($inside_p) {
                //curr outside, prev inside - add intersection
                if($c['y'] <= $minY)  { $truncXY[] = array('x'=>$p['x'] + (($c['x']-$p['x']) * ($minY-$p['y']) / ($c['y']-$p['y'])), 'y'=>$minY); }
                                 else { $truncXY[] = array('x'=>$p['x'] + (($c['x']-$p['x']) * ($maxY-$p['y']) / ($c['y']-$p['y'])), 'y'=>$maxY); }
            } else {
                //curr outside, prev outside - add 2 intersections if line spans across region
                if(($c['y'] <= $minY) && ($p['y'] >= $maxY)) {
                    $truncXY[] = array('x'=>$p['x'] + (($c['x']-$p['x']) * ($maxY-$p['y']) / ($c['y']-$p['y'])), 'y'=>$maxY);
                    $truncXY[] = array('x'=>$p['x'] + (($c['x']-$p['x']) * ($minY-$p['y']) / ($c['y']-$p['y'])), 'y'=>$minY);
                } else if (($p['y'] <= $minY) && ($c['y'] >= $maxY)) {
                    $truncXY[] = array('x'=>$p['x'] + (($c['x']-$p['x']) * ($minY-$p['y']) / ($c['y']-$p['y'])), 'y'=>$minY);
                    $truncXY[] = array('x'=>$p['x'] + (($c['x']-$p['x']) * ($maxY-$p['y']) / ($c['y']-$p['y'])), 'y'=>$maxY);
                }
            }
        }
        $inside_p = $inside_c;
    }

    return $truncXY;
}

//returns the y-value that a desiredXvalue would cross a line formed by reference points a and b
function extrapolateY(float $desiredXval, float $xa, float $xb, float $ya, float $yb) {
    return $ya + (($yb-$ya) * ($desiredXval - $xa) / ($xb - $xa));
}

//returns the x-value that a desiredYvalue would cross a line formed by reference points a and b
function extrapolateX(float $desiredYval, float $xa, float $xb, float $ya, float $yb) {
    return $xa + (($xb-$xa) * ($desiredYval - $ya) / ($yb - $ya));
}

//removes duplicate vertices and verticies that lie on a straight line
function removeRedundantPoints(array &$vertexArray, float $threshold = 0.00001): void {
    if (count($vertexArray) < 3) return;

    $isDuplicate = function($a, $b) use ($threshold) {
        return (abs($a['x'] - $b['x']) < $threshold && abs($a['y'] - $b['y']) < $threshold);
    };

    $isCollinear = function($prev, $curr, $next) {
        $dx = $next['x'] - $prev['x'];
        $dy = $next['y'] - $prev['y'];
        $len = sqrt($dx * $dx + $dy * $dy);
        if ($len < 1e-12) {
            return false; // degenerate segment, don’t simplify
        }

        // Distance from curr to line prev->next
        $cross = ($curr['x'] - $prev['x']) * $dy - ($curr['y'] - $prev['y']) * $dx;
        $distance = abs($cross) / $len;

        return $distance < 1e-10;
    };

    $changed = true;
    while ($changed) {
        $changed = false;
        $n = count($vertexArray);
        if ($n < 3) break;

        $result = [];
        for ($i = 0; $i < $n; $i++) {
            $prev = $vertexArray[($i - 1 + $n) % $n];
            $curr = $vertexArray[$i];
            $next = $vertexArray[($i + 1) % $n];

            // Skip duplicate of previous
            if ($isDuplicate($curr, $prev)) {
                $changed = true;
                continue;
            }

            // Skip collinear
            if ($isCollinear($prev, $curr, $next)) {
                $changed = true;
                continue;
            }

            $result[] = $curr;
        }

        // Drop last if duplicate of first (closing loop)
        $m = count($result);
        if ($m > 1 && $isDuplicate($result[0], $result[$m - 1])) {
            array_pop($result);
            $changed = true;
        }

        $vertexArray = $result;
    }
}

//returns the X value at which the given Y value intersects the vertexArray
//searches the array from 0 to n-1 and returns the first X intersection
//If no intersection is found, returns INF
function getXatY(array $vertexArray, float $Yval) {
    for($i=0; $i<sizeof($vertexArray)-1; $i++) {
        $vy = $vertexArray[$i]['y'];
        $vny = $vertexArray[$i+1]['y'];
        if(isBetween($Yval, $vy, $vny)) {
            $vx = $vertexArray[$i]['x'];
            $vnx = $vertexArray[$i+1]['x'];
            if(abs($vy - $vny) < 0.00001) {
                //all points were colinear - return max X
                return max($vx, $vnx);
            }
            return $vx + (($vnx-$vx) * ($Yval-$vy) / ($vny-$vy));
        } 
    }
    return INF;
}

//returns all X values at which the given Y value intersects the vertexArray
//only returns values where the vertexArray goes from above to below or vise versa (will not give x=0 for vertexArray=x^2 and Yval=0, for example)
function getAllXatY(array $vertexArray, float $Yval) {
    $xValues = [];
    $YvalGreater = ($Yval > $vertexArray[0]['y']);
    for($i=1; $i<sizeof($vertexArray); $i++) {
        
        if (($Yval > $vertexArray[$i]['y']) != $YvalGreater) {
            $vy = $vertexArray[$i]['y'];
            $vpy = $vertexArray[$i-1]['y'];
            $vx = $vertexArray[$i]['x'];
            $vpx = $vertexArray[$i-1]['x'];
            $xValues[] = $vpx + (($vx-$vpx) * ($Yval-$vpy) / ($vy-$vpy));
        }

        $YvalGreater = ($Yval > $vertexArray[$i]['y']);
    }
    return $xValues;
}

//returns the Y value at which the given X value intersects the vertexArray
//searches the array from 0 to n-1 and returns the first Y intersection
//If no intersection is found, returns -INF
function getYatX(array $vertexArray, float $Xval) {
    for($i=0; $i<sizeof($vertexArray)-1; $i++) {
        $vx = $vertexArray[$i]['x'];
        $vnx = $vertexArray[$i+1]['x'];
        if(isBetween($Xval, $vx, $vnx)) {
            $vy = $vertexArray[$i]['y'];
            $vny = $vertexArray[$i+1]['y'];
            if(abs($vx - $vnx) < 0.00001) {
                //all points were colinear - return min Y
                return min($vy, $vny);
            }
            return $vy + (($vny-$vy) * ($Xval-$vx) / ($vnx-$vx));
        } 
    }
    return -INF;
}

//functions the same as getYatX but returns null instead of INF
function getYatX_null(array $path, float $x) {
    for ($i = 0; $i < count($path) - 1; $i++) {
        $p1 = $path[$i];
        $p2 = $path[$i + 1];
        
        $minX = min($p1['x'], $p2['x']);
        $maxX = max($p1['x'], $p2['x']);
        
        // Check if x falls within this segment
        if ($x >= $minX && $x <= $maxX) {
            // Handle vertical line segment
            if (abs($p2['x'] - $p1['x']) < 1e-10) {
                return min($p1['y'] , $p2['y']);
            }
            // Linear interpolation
            $t = ($x - $p1['x']) / ($p2['x'] - $p1['x']);
            return $p1['y'] + $t * ($p2['y'] - $p1['y']);
        }
    }
    return null; // x is not in path's range
}


//works like parse_str, but uses commas as the delimmiter
function parse_string(string $string, array &$result) {
    $parts = explode(",", $string);
    $result = [];
    foreach ($parts as $part) {
        list($key, $value) = explode("=", $part, 2);
        $result[$key] = $value;
    }
}
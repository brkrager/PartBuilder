<?php 

//returns true if the path intersects itself
function detectSelfIntersection(array $vertexArray) {
    $numLines = sizeof($vertexArray);
    if($numLines < 4) {
        return false;
    }
    for($i=2; $i<$numLines; $i++) {
        $a = $vertexArray[$i];
        $b = $vertexArray[$i-1];
        for($j=$i; $j>1; $j--) {
            $vindex = $j-3; 
            if (($vindex < 0) && ($i >= ($numLines-1))) { 
                //don't check this for intersection - this would be the last line to the loop-closing line, which are supposed to intersect
                return false;             
            } else {
                if ($vindex < 0) { $vindex = $numLines-1; } 
                $u = $vertexArray[($j-2)];
                $v = $vertexArray[$vindex];
                if (doIntersect($a, $b, $u, $v)) {
                    return true;
                }
            }
        }
    }
    return false;
}

function isVertical(float $xa, float $xb) { return (abs($xa - $xb) < 0.00001); }
function isHorizontal(float $ya, float $yb) { return (abs($ya - $yb) < 0.00001); }
//returns true if r is between q and s
function isBetween(float $r, float $q, float $s) {
    if(($q <= $r) && ($r <= $s)) { return true; }
    if(($s <= $r) && ($r <= $q)) { return true; }
    return false;
}

//returns true if r is between q and s, not including q or s
function isBetween_exclusive(float $r, float $q, float $s) {
    if(($q < $r) && ($r < $s)) { return true; }
    if(($s < $r) && ($r < $q)) { return true; }
    return false;
}

//returns true if line a->b intersects line u->v within their ranges
function doIntersect(array $a, array $b, array $u, array $v) {

    $xa = $a['x'];
    $xb = $b['x'];
    $xu = $u['x'];
    $xv = $v['x'];
    $ya = $a['y'];
    $yb = $b['y'];
    $yu = $u['y'];
    $yv = $v['y'];

    //check if both lines are vertical
    $abVertical = isVertical($xa, $xb);
    $uvVertical = isVertical($xu, $xv);
    if($abVertical && $uvVertical) {
        return false; //parallel = do not intersect
    }
    //check if both lines are horizontal
    $abHorizontal = isHorizontal($ya, $yb);
    $uvHorizontal = isHorizontal($yu, $yv);
    if($abHorizontal && $uvHorizontal) {
        return false; //parallel = do not intersect
    }

    $xIntersect;
    $yIntersect;

    //special easy cases (also avoid division by zero)
    if($abVertical) {
        $xIntersect = $xa;
        $yIntersect = ($yv-$yu) * ($xIntersect-$xu) / ($xv-$xu) + $yu;
        return isBetween($xIntersect, $xu, $xv) && isBetween($yIntersect, $ya, $yb);
    }
    if($uvVertical) {
        $xIntersect = $xu;
        $yIntersect = ($yb-$ya) * ($xIntersect-$xa) / ($xb-$xa) + $ya;
        return isBetween($xIntersect, $xa, $xb) && isBetween($yIntersect, $yu, $yv);
    }
    if($abHorizontal) {
        $yIntersect = $ya;
        $xIntersect = ($xv-$xu) * ($yIntersect-$yu) / ($yv-$yu) + $xu;
        return isBetween($yIntersect, $yu, $yv) && isBetween($xIntersect, $xa, $xb);
    }
    if($uvHorizontal) {
        $yIntersect = $yu;
        $xIntersect = ($xb-$xa) * ($yIntersect-$ya) / ($yb-$ya) + $xa;
        return isBetween($yIntersect, $ya, $yb) && isBetween($xIntersect, $xu, $xv);
    }

    //calculate slopes & x-intersect
    $mab = ($yb-$ya) / ($xb-$xa);
    $muv = ($yv-$yu) / ($xv-$xu);
    if(abs($muv - $mab) < 0.00001) { return false; } //parallel
    $xIntersect = ($muv*$xv - $mab*$xb - $yv + $yb) / ($muv - $mab);

    //check if x intersect is in range of both
    return isBetween($xIntersect, $xa, $xb) && isBetween($xIntersect, $xu, $xv);
}

//returns intersection vertex of line a->b and u->v 
function whereIntersect(array $a, array $b, array $u, array $v) {

    $xa = $a['x'];
    $xb = $b['x'];
    $xu = $u['x'];
    $xv = $v['x'];
    $ya = $a['y'];
    $yb = $b['y'];
    $yu = $u['y'];
    $yv = $v['y'];

    //check if both lines are vertical
    $abVertical = isVertical($xa, $xb);
    $uvVertical = isVertical($xu, $xv);
    if($abVertical && $uvVertical) {
        return false; //parallel = do not intersect
    }
    //check if both lines are horizontal
    $abHorizontal = isHorizontal($ya, $yb);
    $uvHorizontal = isHorizontal($yu, $yv);
    if($abHorizontal && $uvHorizontal) {
        return false; //parallel = do not intersect
    }

    $xIntersect;
    $yIntersect;
    
    //special easy cases (also avoid division by zero)
    if($abVertical) {
        $xIntersect = $xa;
        $yIntersect = ($yv-$yu) * ($xIntersect-$xu) / ($xv-$xu) + $yu;
    } else if($uvVertical) {
        $xIntersect = $xu;
        $yIntersect = ($yb-$ya) * ($xIntersect-$xa) / ($xb-$xa) + $ya;
    } else if($abHorizontal) {
        $yIntersect = $ya;
        $xIntersect = ($xv-$xu) * ($yIntersect-$yu) / ($yv-$yu) + $xu;
    } else if($uvHorizontal) {
        $yIntersect = $yu;
        $xIntersect = ($xb-$xa) * ($yIntersect-$ya) / ($yb-$ya) + $xa;
    } else {
        //calculate slopes & x-intersect
        $mab = ($yb-$ya) / ($xb-$xa);
        $muv = ($yv-$yu) / ($xv-$xu);
        if(abs($muv - $mab) < 0.00001) { return false; } //parallel
        $xIntersect = ($muv*$xv - $mab*$xb - $yv + $yb) / ($muv - $mab);
        $yIntersect = $mab * ($xIntersect - $xa) + $ya;
    }

    return array('x'=>$xIntersect, 'y'=>$yIntersect);

}

//finds the distance between points a and b
function distance(float $xa, float $xb, float $ya, float $yb) {
    $dx = $xa-$xb;
    $dy = $ya-$yb;
    return sqrt(($dx*$dx) + ($dy*$dy));
}

//finds the distance between points a and b
function vertexDistance(array $vertexA, array $vertexB) {
    $dx = $vertexA['x']-$vertexB['x'];
    $dy = $vertexA['y']-$vertexB['y'];
    return sqrt(($dx*$dx) + ($dy*$dy));
}

//determines the minimum distance between any point in vertexArray and the line segment A->B
//positive if the line segment is to the right of the point, negative if the line segment is to the left
function minimumDistanceFromLine(array $vertexArray, float $xa, float $xb, float $ya, float $yb) {
    $minDistance = INF;

    $dx = $xb - $xa;
    $dy = $yb - $ya;
    $lenSq = $dx * $dx + $dy * $dy;

    for($i=0; $i<sizeof($vertexArray); $i++) {
    //foreach ($vertexArray as $P) {

        $Px = $vertexArray[$i]['x'];
        $Py = $vertexArray[$i]['y'];

        // Vector from A to P
        $APx = $Px - $xa;
        $APy = $Py - $ya;

        // Projection factor t (clamped between 0 and 1 for segment)
        if ($lenSq != 0) {
            $t = (($APx * $dx) + ($APy * $dy)) / $lenSq;
        } else {
            $t = 0; // A and B are the same point
        }
        $t = max(0, min(1, $t));

        // Closest point on segment to P
        $closestX = $xa + $t * $dx;
        $closestY = $ya + $t * $dy;

        // Unsigned distance
        $dist = sqrt(($Px - $closestX) ** 2 + ($Py - $closestY) ** 2);

        // Determine side using cross product (A->B) x (A->P)
        $cross = $dx * $APy - $dy * $APx;
        $signedDist = ($cross < 0) ? $dist : -$dist;

        // Keep minimum signed magnitude
        if (abs($signedDist) < abs($minDistance)) {
            $minDistance = $signedDist;
        }
    }

    return $minDistance;

}

//determines the radial (y) distance between the point and vertexArray
//positive if the point is above the vertex, negative if the point is below
function radialDistanceFromPoint(array $vertexArray, array $point) {
    
    $numPoints = sizeof($vertexArray);
    if ($numPoints < 1) { return INF; }
    if ($numPoints < 2) {
        //only 1 point in vertexArray - return distance
        return INF;
        return vertexDistance($point, $vertexArray[0]);
    }

    //find the first segment of vertexArray that spans across point in x
    $foundIndex = 0;
    $maxX = $vertexArray[0]['x'];  $maxXindex = 0;
    $minX = $vertexArray[0]['x'];  $minXindex = 0;
    for($i=1; $i<$numPoints; $i++) {
        if(($vertexArray[$i-1]['x'] <= $point['x']) && ($vertexArray[$i]['x'] >= $point['x'])) {
            $foundIndex = $i;
            break;
        }
        elseif(($vertexArray[$i-1]['x'] >= $point['x']) && ($vertexArray[$i]['x'] <= $point['x'])) {
            $foundIndex = $i;
            break;
        }

        if($vertexArray[$i]['x'] > $maxX) { $maxX = $vertexArray[$i]['x']; $maxXindex = $i; }
        if($vertexArray[$i]['x'] < $minX) { $minX = $vertexArray[$i]['x']; $minXindex = $i; }
    }

    if($foundIndex == 0) {
        return INF;
        //point is outside the x range of the vertexArray - return absolute distance from closest point
        if($point['x'] > $maxX) { return vertexDistance($point, $vertexArray[$maxXindex]); }
        else { return vertexDistance($point, $vertexArray[$minXindex]); }
    } 
    
    //point x is between foundIndex and foundindex-1
    $xIntersect = $point['x'];
    $xa = $vertexArray[$foundIndex]['x'];
    $ya = $vertexArray[$foundIndex]['y'];
    $xb = $vertexArray[$foundIndex-1]['x'];
    $yb = $vertexArray[$foundIndex-1]['y'];
    $yIntersect = ($yb-$ya) * ($xIntersect-$xa) / ($xb-$xa) + $ya;

    return $point['y'] - $yIntersect;
}

//finds the minimum distance between any point on vertexArrayA to any point on vertexArrayB
function minimumDistance(array $vertexArrayA, array $vertexArrayB) {

    //iterate through every line segment of A and check minimumDistance to every vertex B
    $minDistance = INF;
    for($i=0; $i<sizeof($vertexArrayA)-1; $i++) {
        $xa = $vertexArrayA[$i]['x'];
        $ya = $vertexArrayA[$i]['y'];
        $xb = $vertexArrayA[$i+1]['x'];
        $yb = $vertexArrayA[$i+1]['y'];
        $d = abs(minimumDistanceFromLine($vertexArrayB, $xa, $xb, $ya, $yb));
        if($d < $minDistance) {
            $minDistance = $d;
        }
    }

    //do the same but check line segments from B against vertices of A 
    //this catches situations like parallel lines  where the vertices of one far encompass the vertices of the other
    for($i=0; $i<sizeof($vertexArrayB)-1; $i++) {
        $xa = $vertexArrayB[$i]['x'];
        $ya = $vertexArrayB[$i]['y'];
        $xb = $vertexArrayB[$i+1]['x'];
        $yb = $vertexArrayB[$i+1]['y'];
        $d = abs(minimumDistanceFromLine($vertexArrayA, $xa, $xb, $ya, $yb));
        if($d < $minDistance) {
            $minDistance = $d;
        }
    }

    return $minDistance;
}

//finds the minimum distance between any point on vertexArrayA to any point on vertexArrayB
function minimumRadialDistance(array $vertexArrayA, array $vertexArrayB) {

    //iterate through every line segment of A and check minimumDistance to every vertex B
    $minDistance = INF;
    for($i=0; $i<sizeof($vertexArrayA); $i++) {
        $d = (radialDistanceFromPoint($vertexArrayB, $vertexArrayA[$i]));
        if((-$d < $minDistance) && (!is_infinite($d)))  {
            $minDistance = -$d;
        }
    }

    //do the same but check line segments from B against vertices of A 
    //this catches situations like parallel lines  where the vertices of one far encompass the vertices of the other
    for($i=0; $i<sizeof($vertexArrayB); $i++) {
        $d = (radialDistanceFromPoint($vertexArrayA, $vertexArrayB[$i]));
        if(($d < $minDistance) && (!is_infinite($d))) {
            $minDistance = $d;
        }
    }

    return $minDistance;
}
<?php
/**
 * SVG Gear Generator 
 */

class GearSVGGenerator {
    
    /**
     * Add gears to thumbnail SVG
     */
    public function addGearsToThumbnail($thumbnailSVG, $gearDetails, $profileUnits) {
        $numGears = count(explode(";", $gearDetails)) - 1;
        $toothColor = '#C11';//'rgba(204,17,17,0.5)';
        $viewBox = "-15 -15 30 30";
        $strokeWidth = $this->getStrokeWidth($viewBox);
        
        // Load SVG as DOMDocument with proper handling
        $dom = new DOMDocument();
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = true;
        
        // Suppress warnings for malformed HTML/XML and load
        libxml_use_internal_errors(true);
        $dom->loadXML($thumbnailSVG);
        libxml_clear_errors();
        
        $svg = $dom->documentElement;
        
        // Configure stroke widths and viewbox correctly
        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('svg', 'http://www.w3.org/2000/svg');
        // Try both with and without namespace
        $profilePaths = $xpath->query('//path | //svg:path');
        
        foreach ($profilePaths as $i => $path) {
            if ($i == 0) {
                $dAttribute = $path->getAttribute('d');
                $viewBox = $this->getViewBox($dAttribute);
                $strokeWidth = $this->getStrokeWidth($viewBox);
            }
            $path->setAttribute('stroke-width', $strokeWidth);
        }
        $svg->setAttribute('viewBox', $viewBox);
        
        // Add gears
        $htmlString = '';
        for ($i = 0; $i < $numGears; $i++) {
            $toothPath = $this->toothPathSVG($i, $gearDetails, $profileUnits, $toothColor, $strokeWidth*1.2);
            $htmlString .= $toothPath;
        }
        
        // Append gear paths to SVG
        if ($htmlString !== '') {
            $fragment = $dom->createDocumentFragment();
            $fragment->appendXML($htmlString);
            $svg->appendChild($fragment);
        }
        
        return $dom->saveXML();
    }
    
    /**
     * Generate tooth path SVG
     */
    public function toothPathSVG($gearNumber, $gearDetails, $profileUnits, $toothColor, $strokeWidth) {
        $G = $this->gearMath($gearNumber, $gearDetails, $profileUnits, "profile");
        if (!$G) {
            return "";
        }
        
        $x1 = 0;
        $x2 = 0;
        $y1 = 0;
        $y2 = 0;
        $halfVisibleTeeth = intval($G['numTeeth'] / 4 + 0.3);
        $xScale = ($G['helixDirection'] != "RH") ? -1 : 1;
        $htmlString = '<path stroke-opacity="0.5" stroke="'.$toothColor.'" stroke-width="'.$strokeWidth.'" transform="scale(1, -1)" fill="none" d="';
        
        if (abs($G['helixAngleRadians']) < 0.0001) {
            // Spur gear
            $y1 = $G['startPos'];
            $y2 = $G['endPos'];
            for ($i = -$halfVisibleTeeth; $i <= $halfVisibleTeeth; $i++) {
                // For each visible tooth, draw a path for the tooth's cut on the pitch circle
                $x1 = $G['pitchRadius'] * sin(2 * M_PI * $i / $G['numTeeth']);
                $x2 = $x1;
                $htmlString .= "M{$x1} {$y1}L{$x2} {$y2}Z";
            }
        } else {
            // Helical gear
            for ($i = 0; $i < $G['numTeeth']; $i++) {
                $h = M_PI * 2 * $G['pitchRadius'] / tan($G['helixAngleRadians']);
                $fw = $G['startPos'] - $G['endPos'];
                $Ycenter = ($G['startPos'] + $G['endPos']) / 2;
                
                $x1 = $G['pitchRadius'] * sin(-M_PI * $fw / $h + 2 * M_PI * $i / $G['numTeeth']);
                $y1 = -$fw / 2 + $Ycenter;
                
                for ($j = -4; $j <= 5; $j++) {
                    // 10 segments per path
                    $x2 = $G['pitchRadius'] * sin(M_PI * $fw * $j / (5 * $h) + 2 * M_PI * $i / $G['numTeeth']);
                    $y2 = $fw * $j / 10 + $Ycenter;
                    $slope = ($x2 - $x1) != 0 ? ($y2 - $y1) / ($x2 - $x1) : 0;
                    
                    if ($slope > 0) {
                        // Only add segments that have positive slope
                        $x1Scaled = $xScale * $x1;
                        $x2Scaled = $xScale * $x2;
                        $htmlString .= "M{$x1Scaled} {$y1}L{$x2Scaled} {$y2}Z";
                    }
                    // Update for next comparison
                    $x1 = $x2;
                    $y1 = $y2;
                }
            }
        }
        $htmlString .= '"/>';
        return $htmlString;
    }
    
    /**
     * Calculate gear mathematics
     */
    public function gearMath($gearNumber, $gearDetails, $profileUnits, $desiredUnits) {
        // Check if gear exists
        $gearDetailArray = explode(";", $gearDetails);
        $numGears = count($gearDetailArray) - 1;
        if ($gearNumber >= $numGears) {
            return null;
        }
        
        // Get gear data from gearDetails
        $i = $gearNumber;
        $gearData = $gearDetailArray[$i];
        
        // Parse gear parameters with defaults
        $gearType = $this->extractParam($gearData, 'gearType', 'Spur Gear');
        $unitSystem = $this->extractParam($gearData, 'unitSystem', 'mm');
        $gearModule = floatval($this->extractParam($gearData, 'module', 0.5));
        $numTeeth = intval($this->extractParam($gearData, 'numTeeth', 20));
        $helixAngle = floatval($this->extractParam($gearData, 'helixAngle', 0));
        $helixDirection = $this->extractParam($gearData, 'helixDirection', 'RH');
        $startPos = floatval($this->extractParam($gearData, 'startPos', 2));
        $endPos = floatval($this->extractParam($gearData, 'endPos', 10));
        $profileShift = floatval($this->extractParam($gearData, 'profileShift', 0));
        $pressureAngle = floatval($this->extractParam($gearData, 'pressureAngle', 20));
        
        $isInches = ($unitSystem != "mm");
        $isProfileInches = ($profileUnits === "in");
        
        // Determine units
        if ($desiredUnits == "profile") {
            $units = $profileUnits;
        } elseif ($desiredUnits == "gear") {
            $units = $unitSystem;
        } else {
            $units = $desiredUnits;
        }
        
        // Calculate module in desired units
        $module = 0.0;
        if ($isInches) {
            $module = ($units == "in") ? (1 / $gearModule) : (25.4 / $gearModule);
        } else {
            $module = ($units == "in") ? ($gearModule / 25.4) : $gearModule;
        }
        
        // Convert positions to desired units
        if ($isProfileInches && ($units != "in")) {
            $startPos = $startPos * 25.4;
            $endPos = $endPos * 25.4;
        } elseif (!$isProfileInches && ($units == "in")) {
            $startPos = $startPos / 25.4;
            $endPos = $endPos / 25.4;
        }
        
        // Order start and endPos so that startPos is a higher Y value
        if ($endPos > $startPos) {
            $temp = $startPos;
            $startPos = $endPos;
            $endPos = $temp;
        }
        
        // Gear math
        $helixAngleRadians = abs($helixAngle) * M_PI / 180.0;
        $pressureAngleRadians = abs($pressureAngle) * M_PI / 180.0;
        $pitchRadius = $numTeeth * $module / 2.0 / cos($helixAngleRadians);
        $normalModule = $module;
        $profileShiftDisplacement = $normalModule * $profileShift;
        $dedendum = 1.25 * $module - $profileShiftDisplacement;
        $addendum = 1.0 * $module + $profileShiftDisplacement;
        $dedendumRadius = $pitchRadius - $dedendum;
        $addendumRadius = $pitchRadius + $addendum;
        $circularPitch = M_PI * $normalModule;
        
        return [
            'gearModule' => $gearModule,
            'module' => $module,
            'gearType' => $gearType,
            'unitSystem' => $unitSystem,
            'isInches' => $isInches,
            'isProfileInches' => $isProfileInches,
            'numTeeth' => $numTeeth,
            'helixAngle' => abs($helixAngle),
            'helixAngleRadians' => $helixAngleRadians,
            'helixDirection' => $helixDirection,
            'startPos' => $startPos,
            'endPos' => $endPos,
            'profileShift' => $profileShift,
            'pitchRadius' => $pitchRadius,
            'normalModule' => $normalModule,
            'profileShiftDisplacement' => $profileShiftDisplacement,
            'dedendum' => $dedendum,
            'addendum' => $addendum,
            'dedendumRadius' => $dedendumRadius,
            'addendumRadius' => $addendumRadius,
            'circularPitch' => $circularPitch,
            'pressureAngle' => $pressureAngle,
            'pressureAngleRadians' => $pressureAngleRadians
        ];
    }
    
    /**
     * Extract parameter from gear data string
     */
    private function extractParam($gearData, $paramName, $default) {
        if (strpos($gearData, $paramName . '=') !== false) {
            $parts = explode($paramName . '=', $gearData);
            return explode(',', $parts[1])[0];
        }
        return $default;
    }
    
    /**
     * Calculate stroke width from viewBox
     */
    public function getStrokeWidth($viewBox) {
        $parts = explode(' ', $viewBox);
        return floatval($parts[2]) / 300;
    }
    
    /**
     * Calculate viewBox from SVG path string
     */
    public function getViewBox($SVGstring) {
        $bbox = $this->boundingBox($SVGstring);
        $xSpan = ($bbox['x'] + $bbox['width']) * 3;
        $ySpan = $bbox['height'] * 1.5;
        
        // Make the viewbox square
        $yCenter = -$bbox['y'] - $bbox['height'] / 2;
        if ($xSpan > $ySpan) {
            $ySpan = $xSpan;
        } elseif ($ySpan > $xSpan) {
            $xSpan = $ySpan;
        }
        
        $yStart = $yCenter - $ySpan / 2;
        $xStart = -$xSpan / 2;
        
        return $xStart . ' ' . $yStart . ' ' . $xSpan . ' ' . $ySpan;
    }
    
    /**
     * Calculate bounding box from SVG path string
     * This is a simplified parser for common SVG path commands
     */
    public function boundingBox($SVGstring) {
        $minX = PHP_FLOAT_MAX;
        $maxX = PHP_FLOAT_MIN;
        $minY = PHP_FLOAT_MAX;
        $maxY = PHP_FLOAT_MIN;
        
        // Remove extra whitespace and normalize
        $SVGstring = preg_replace('/\s+/', ' ', $SVGstring);
        $SVGstring = preg_replace('/([MmLlHhVvCcSsQqTtAaZz])/', ' $1 ', $SVGstring);
        $SVGstring = trim($SVGstring);
        
        // Parse path commands
        preg_match_all('/([MmLlHhVvCcSsQqTtAaZz])\s*([-\d\s.,e]+)?/', $SVGstring, $matches, PREG_SET_ORDER);
        
        $currentX = 0;
        $currentY = 0;
        
        foreach ($matches as $match) {
            $command = $match[1];
            $coords = isset($match[2]) ? preg_split('/[\s,]+/', trim($match[2])) : [];
            $coords = array_filter($coords, 'strlen');
            $coords = array_map('floatval', $coords);
            
            switch (strtoupper($command)) {
                case 'M': // MoveTo
                case 'L': // LineTo
                    if (count($coords) >= 2) {
                        $x = ($command === strtoupper($command)) ? $coords[0] : $currentX + $coords[0];
                        $y = ($command === strtoupper($command)) ? $coords[1] : $currentY + $coords[1];
                        $this->updateBounds($x, $y, $minX, $maxX, $minY, $maxY);
                        $currentX = $x;
                        $currentY = $y;
                    }
                    break;
                    
                case 'H': // Horizontal line
                    if (count($coords) >= 1) {
                        $x = ($command === 'H') ? $coords[0] : $currentX + $coords[0];
                        $this->updateBounds($x, $currentY, $minX, $maxX, $minY, $maxY);
                        $currentX = $x;
                    }
                    break;
                    
                case 'V': // Vertical line
                    if (count($coords) >= 1) {
                        $y = ($command === 'V') ? $coords[0] : $currentY + $coords[0];
                        $this->updateBounds($currentX, $y, $minX, $maxX, $minY, $maxY);
                        $currentY = $y;
                    }
                    break;
                    
                case 'C': // Cubic Bezier
                    if (count($coords) >= 6) {
                        for ($i = 0; $i < count($coords); $i += 2) {
                            $x = ($command === 'C') ? $coords[$i] : $currentX + $coords[$i];
                            $y = ($command === 'C') ? $coords[$i+1] : $currentY + $coords[$i+1];
                            $this->updateBounds($x, $y, $minX, $maxX, $minY, $maxY);
                        }
                        $currentX = $x;
                        $currentY = $y;
                    }
                    break;
                    
                case 'A': // Arc
                    if (count($coords) >= 7) {
                        $x = ($command === 'A') ? $coords[5] : $currentX + $coords[5];
                        $y = ($command === 'A') ? $coords[6] : $currentY + $coords[6];
                        $this->updateBounds($x, $y, $minX, $maxX, $minY, $maxY);
                        $currentX = $x;
                        $currentY = $y;
                    }
                    break;
            }
        }
        
        return [
            'x' => $minX,
            'y' => $minY,
            'width' => $maxX - $minX,
            'height' => $maxY - $minY
        ];
    }
    
    /**
     * Helper to update bounding box coordinates
     */
    private function updateBounds($x, $y, &$minX, &$maxX, &$minY, &$maxY) {
        $minX = min($minX, $x);
        $maxX = max($maxX, $x);
        $minY = min($minY, $y);
        $maxY = max($maxY, $y);
    }
}


<?php
function mergeSvgPaths($inputFile, $outputFile) {
    $svg = simplexml_load_file($inputFile);
    $svg->registerXPathNamespace('svg', 'http://www.w3.org/2000/svg');

    // Get tolerance from viewBox
    $viewBoxAttr = (string)$svg['viewBox'];
    $viewBoxParts = preg_split('/[\s,]+/', trim($viewBoxAttr));
    if (count($viewBoxParts) == 4) {
        $width  = (float)$viewBoxParts[2];
        $height = (float)$viewBoxParts[3];
        $tolerance = (($width + $height) / 2) / 1000000;
    } else {
        $tolerance = 0.0001;
    }

    // Compare points with tolerance
    $pointsEqual = function($p1, $p2) use ($tolerance) {
        $dx = $p1[0] - $p2[0];
        $dy = $p1[1] - $p2[1];
        return sqrt($dx*$dx + $dy*$dy) <= $tolerance;
    };

    // Helper: filter out bad commands
    $cleanCommands = function($commands) {
        return array_values(array_filter($commands, function($c) {
            return isset($c[2], $c[3]) && $c[2] !== '' && $c[3] !== '' && is_numeric($c[2]) && is_numeric($c[3]);
        }));
    };

    // Extract path segments
    $paths = [];
    foreach ($svg->xpath('//svg:path') as $path) {
        $d = (string)$path['d'];
        $style = [
            'fill' => (string)$path['fill'],
            'stroke' => (string)$path['stroke'],
            'stroke-width' => (string)$path['stroke-width']
        ];

        preg_match_all('/([ML])\s*([\d\.\-eE]+)\s+([\d\.\-eE]+)/', $d, $matches, PREG_SET_ORDER);
        $matches = $cleanCommands($matches);
        if (count($matches) >= 2) {
            $start = [(float)$matches[0][2], (float)$matches[0][3]];
            $end   = [(float)$matches[count($matches) - 1][2], (float)$matches[count($matches) - 1][3]];
            $paths[] = [
                'start' => $start,
                'end'   => $end,
                'coords' => $matches,
                'style' => $style
            ];
        }
    }

    // Group paths by style
    $grouped = [];
    foreach ($paths as $p) {
        $key = json_encode($p['style']);
        $grouped[$key][] = $p;
    }

    $mergedPaths = [];

    foreach ($grouped as $styleKey => $segments) {
        $chains = [];

        while (!empty($segments)) {
            $current = array_pop($segments);
            $chain = $current['coords'];
            $start = $current['start'];
            $end   = $current['end'];

            // Extend backwards
            $changed = true;
            while ($changed) {
                $changed = false;
                foreach ($segments as $i => $seg) {
                    if ($pointsEqual($seg['end'], $start)) {
                        $chain = array_merge($seg['coords'], array_slice($chain, 1));
                        $start = $seg['start'];
                        unset($segments[$i]);
                        $segments = array_values($segments);
                        $changed = true;
                        break;
                    } elseif ($pointsEqual($seg['start'], $start)) {
                        $rev = array_reverse($seg['coords']);
                        foreach ($rev as &$cmd) { $cmd[1] = 'L'; }
                        $rev[0][1] = 'M';
                        $rev = $cleanCommands($rev);
                        $chain = array_merge($rev, array_slice($chain, 1));
                        $start = $seg['end'];
                        unset($segments[$i]);
                        $segments = array_values($segments);
                        $changed = true;
                        break;
                    }
                }
            }

            // Extend forwards
            $changed = true;
            while ($changed) {
                $changed = false;
                foreach ($segments as $i => $seg) {
                    if ($pointsEqual($seg['start'], $end)) {
                        $chain = array_merge($chain, array_slice($seg['coords'], 1));
                        $end = $seg['end'];
                        unset($segments[$i]);
                        $segments = array_values($segments);
                        $changed = true;
                        break;
                    } elseif ($pointsEqual($seg['end'], $end)) {
                        $rev = array_reverse($seg['coords']);
                        foreach ($rev as &$cmd) { $cmd[1] = 'L'; }
                        $rev[0][1] = 'M';
                        $rev = $cleanCommands($rev);
                        $chain = array_merge($chain, array_slice($rev, 1));
                        $end = $seg['start'];
                        unset($segments[$i]);
                        $segments = array_values($segments);
                        $changed = true;
                        break;
                    }
                }
            }

            // Final cleanup before writing
            $chain = $cleanCommands($chain);

            // Build a single-M path string
            $dParts = [];
            foreach ($chain as $index => $c) {
                $cmd = ($index === 0) ? 'M' : 'L';
                $dParts[] = $cmd . $c[2] . ' ' . $c[3];
            }

            $isLoop = $pointsEqual($start, $end);
            $dString = implode('', $dParts) . ($isLoop ? ' Z' : '');

            if (!empty($chain)) {
                $chains[] = [
                    'd' => $dString,
                    'style' => json_decode($styleKey, true)
                ];
            }
        }

        $mergedPaths = array_merge($mergedPaths, $chains);
    }

    // Remove old paths
    foreach ($svg->xpath('//svg:path') as $oldPath) {
        unset($oldPath[0]);
    }

    // Add merged paths
    foreach ($mergedPaths as $mp) {
        $p = $svg->addChild('path');
        $p->addAttribute('d', $mp['d']);
        foreach ($mp['style'] as $k => $v) {
            $p->addAttribute($k, $v);
        }
    }

    $svg->asXML($outputFile);
}

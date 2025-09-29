<?php

declare(strict_types=1);

namespace App\Services\LocationsControlServices;

class ServicableAreasChecker
{
    public array $polygon;
    public array $point;

    public function __construct(array $polygon = [])
    {
        $this->polygon = $polygon;
    }

    public function setPolygon(array $polygon)
    {
        $this->polygon = $polygon;
    }
    public function pointInPolygon(array $point): bool
    {
        foreach ($this->polygon as $k => $p) {
            $this->polygon[$k] = $this->pointToCoordinates($p);
        }
        $point = $this->pointToCoordinates($point);

        // Check if the point sits exactly on a vertex
        if ($this->pointOnVertex($point)) return true;

        $collectPolygon = collect($this->polygon);
        $maxLng = $collectPolygon->max('y');
        $minLng = $collectPolygon->min('y');
        $maxLat = $collectPolygon->max('x');
        $minLat = $collectPolygon->min('x');
        if (
            $point['y'] > $maxLng || $point['y'] < $minLng ||
            $point['x'] > $maxLat || $point['x'] < $minLat
        ) {
            return false;
        }

        // Check if the point is inside the polygon or on the boundary
        $intersections = 0;
        $vertices_count = count($this->polygon);

        for ($i = 1; $i < $vertices_count; $i++) {
            $vertex1 = $this->polygon[$i - 1];
            $vertex2 = $this->polygon[$i];

            // Check if point is on Vertical polygon boundary
            if (
                $vertex1['y'] == $vertex2['y'] and
                $vertex1['y'] == $point['y'] and
                $point['x'] > min($vertex1['x'], $vertex2['x'])
                and $point['x'] < max($vertex1['x'], $vertex2['x'])
            ) {
                return true;
            }

            // Check if point is on the polygon boundary (other than horizontal)
            if (
                $point['y'] > min($vertex1['y'], $vertex2['y'])
                and $point['y'] <= max($vertex1['y'], $vertex2['y'])
                and $point['x'] <= max($vertex1['x'], $vertex2['x'])
                and $vertex1['y'] != $vertex2['y']
            ) {
                $xinters = ($point['y'] - $vertex1['y']) * ($vertex2['x'] - $vertex1['x']) / ($vertex2['y'] - $vertex1['y']) + $vertex1['x'];
                /*Log::info("
                V1 ({$vertex1['x']}, {$vertex1['y']}) ,
                V2 ({$vertex2['x']}, {$vertex2['y']}),
                P ({$point['x']}, {$point['y']}),
                X {$xinters},
                ");*/

                if ($xinters == $point['x']) {
                    return true;
                }
                if ($vertex1['x'] == $vertex2['x'] || $point['x'] <= $xinters) {
                    $intersections++;
                }
            }
        }
        // If the number of edges we passed through is odd, then it's in the polygon.
        //dd($intersections, $count);
        return ($intersections % 2 !== 0);
    }

    public function pointOnVertex(array $point): bool
    {
        return in_array($point, $this->polygon);
    }

    public function pointToCoordinates(array $point): array
    {
        return array("x" => round($point[0], 5), "y" => round($point[1], 5));
    }
}

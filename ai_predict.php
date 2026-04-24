<?php

function predictNextValue($dataPoints) {
    if (count($dataPoints) < 2) return end($dataPoints);

    $n = count($dataPoints);
    $x = range(1, $n);
    $y = $dataPoints;

    $sumX = array_sum($x);
    $sumY = array_sum($y);

    $sumXY = 0;
    $sumX2 = 0;

    for ($i = 0; $i < $n; $i++) {
        $sumXY += ($x[$i] * $y[$i]);
        $sumX2 += ($x[$i] * $x[$i]);
    }

    $slope = (($n * $sumXY) - ($sumX * $sumY)) / (($n * $sumX2) - ($sumX * $sumX));
    $intercept = ($sumY - ($slope * $sumX)) / $n;

    return round($slope * ($n + 1) + $intercept);
}

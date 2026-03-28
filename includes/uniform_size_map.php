<?php
// includes/uniform_size_map.php
// Measurement -> Size rules used by the Ordering Report.
// Edit these ranges anytime to match your SQN's sizing guides.

/**
 * Returns a size label for a given item and measurement.
 * $item: e.g. 'SD Shirt', 'SD Trousers', 'GPU Coat'
 * $measurement: numeric (cm or AU shoe)
 */
function uniform_size_for(string $item, $measurement): string {
    $m = floatval($measurement);

    switch ($item) {
        case 'SD Shirt': // chest-based
            if ($m < 85)  return '80';
            if ($m < 90)  return '85';
            if ($m < 95)  return '90';
            if ($m < 100) return '95';
            if ($m < 105) return '100';
            if ($m < 110) return '105';
            return '110+';

        case 'SD Trousers': // waist-based
            if ($m < 75)  return '70';
            if ($m < 80)  return '75';
            if ($m < 85)  return '80';
            if ($m < 90)  return '85';
            if ($m < 95)  return '90';
            if ($m < 100) return '95';
            return '100+';

        case 'GPU Coat': // chest-based
            if ($m < 85)  return '80';
            if ($m < 90)  return '85';
            if ($m < 95)  return '90';
            if ($m < 100) return '95';
            if ($m < 105) return '100';
            return '105+';

        case 'Beret': // CBW (head) based typical sizes
            if ($m < 55) return '54';
            if ($m < 57) return '56';
            if ($m < 59) return '58';
            if ($m < 61) return '60';
            return '62+';

        case 'GP Boot': // AU shoe sizing (simple buckets)
            if ($m <= 5)  return '5';
            if ($m <= 6)  return '6';
            if ($m <= 7)  return '7';
            if ($m <= 8)  return '8';
            if ($m <= 9)  return '9';
            if ($m <= 10) return '10';
            if ($m <= 11) return '11';
            return '12+';
    }
    return '';
}

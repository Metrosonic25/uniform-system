<?php
// includes/uniform_helper.php
function suggest_size($measurement, $type) {
    if ($type === 'chest') {
        if ($measurement < 85) return '80';
        if ($measurement < 95) return '85';
        if ($measurement < 105) return '90';
        if ($measurement < 115) return '95';
        return '100+';
    }
    if ($type === 'waist') {
        if ($measurement < 75) return '75';
        if ($measurement < 85) return '80';
        if ($measurement < 95) return '85';
        if ($measurement < 105) return '90';
        return '95+';
    }
    if ($type === 'cbw') {
        if ($measurement < 55) return '54';
        if ($measurement < 57) return '56';
        if ($measurement < 59) return '58';
        if ($measurement < 61) return '60';
        return '62+';
    }
    if ($type === 'shoe') {
        if ($measurement <= 5) return '5';
        if ($measurement <= 6) return '6';
        if ($measurement <= 7) return '7';
        if ($measurement <= 8) return '8';
        if ($measurement <= 9) return '9';
        if ($measurement <= 10) return '10';
        return '11+';
    }
    return '';
}

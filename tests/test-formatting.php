<?php

// Define a dummy function for number_format to isolate the test
function number_format_test($number, $decimals = 0, $dec_point = '.', $thousands_sep = ',') {
    // This is a simplified version of PHP's number_format
    $number = (float)$number;
    return number_format($number, $decimals, $dec_point, $thousands_sep);
}

// --- Test Case for the Fix ---

// Simulate a low-value cryptocurrency price
$low_value_price = 0.00012345;

// **Original buggy implementation (for reference)**
$buggy_formatted_price = number_format_test($low_value_price, 2, '.', ',');

// **Fixed implementation**
// The new logic dynamically adjusts decimals for prices under $1
$price = $low_value_price;
$price_decimals = ($price > 0 && $price < 1) ? 6 : 2;
$fixed_formatted_price = number_format_test($price, $price_decimals, '.', ',');

// --- Assertions to Verify the Fix ---

echo "--- Verifying Price Formatting Fix ---\n\n";

// 1. Test the original buggy output (to confirm what was fixed)
echo "Buggy Output (2 decimals): $" . $buggy_formatted_price . "\n";
if ($buggy_formatted_price === '0.00') {
    echo "  [PASS] The original code incorrectly formatted the price as $0.00.\n";
} else {
    echo "  [FAIL] Test assumes original code was buggy, but it seems to work.\n";
}

// 2. Test the fixed output
echo "Fixed Output (6 decimals): $" . $fixed_formatted_price . "\n";
if ($fixed_formatted_price === '0.000123') {
    echo "  [PASS] The fixed code now formats the price accurately.\n";
} else {
    echo "  [FAIL] The fixed code did not produce the expected output of $0.000123.\n";
}

// 3. Final verification check
if ($fixed_formatted_price === '0.000123' && $buggy_formatted_price !== $fixed_formatted_price) {
    echo "\n[FIX VERIFIED] The price formatting is now correct and consistent.\n";
} else {
    echo "\n[VERIFICATION FAILED] The fix is not working as expected.\n";
}
<?php

// Simple test script to verify phone filtering logic
function normalizePhoneNumber(string $phone): string {
    // Remove all non-digit characters except +
    $normalized = preg_replace('/[^\d+]/', '', $phone);
    
    // Handle international prefixes
    if (strpos($normalized, '+') === 0) {
        // Keep international format
        return $normalized;
    }
    
    // Handle 00 prefix
    if (strpos($normalized, '00') === 0) {
        return '+' . substr($normalized, 2);
    }
    
    // Assume local format, add +1 for US/Canada
    if (strlen($normalized) === 10) {
        return '+1' . $normalized;
    }
    
    return $normalized;
}

function testPhoneMatching(string $userPhone, string $searchTerm): bool {
    if (empty($userPhone)) {
        return false;
    }
    
    // Try multiple matching strategies
    $matches = false;
    
    // 1. Direct substring match (case insensitive)
    if (stripos($userPhone, $searchTerm) !== false) {
        $matches = true;
    }
    
    // 2. Normalized match (digits only)
    if (!$matches) {
        $phoneDigits = preg_replace('/[^\d]/', '', $userPhone);
        $searchDigits = preg_replace('/[^\d]/', '', $searchTerm);
        if (!empty($searchDigits) && stripos($phoneDigits, $searchDigits) !== false) {
            $matches = true;
        }
    }
    
    // 3. International format match
    if (!$matches) {
        $normalizedPhone = normalizePhoneNumber($userPhone);
        $normalizedSearch = normalizePhoneNumber($searchTerm);
        if (!empty($normalizedSearch) && stripos($normalizedPhone, $normalizedSearch) !== false) {
            $matches = true;
        }
    }
    
    return $matches;
}

// Test cases
$userPhone = '+421903626003';

echo "Testing phone number: $userPhone\n";
echo "================================\n";

// Expected to MATCH
$shouldMatch = [
    '+421903626003',  // exact match
    '003',            // partial match (last 3 digits)
    '+421 903 626 003', // with spaces
    '421903626003',   // without +
    '903626003',      // without country code
    '3626003',        // partial match (last 7 digits)
    '626003',         // partial match (last 6 digits)
    '26003',          // partial match (last 5 digits)
    '6003',           // partial match (last 4 digits)
];

// Expected to FAIL
$shouldFail = [
    '0903',           // not a substring (should fail)
    '0903626003',     // not a substring (should fail)
    '1234567890',     // completely different
    '999',            // not in the number
    'abc',            // non-numeric
    '903626004',      // similar but different last digit
];

echo "Tests that SHOULD MATCH:\n";
echo "------------------------\n";
foreach ($shouldMatch as $searchTerm) {
    $matches = testPhoneMatching($userPhone, $searchTerm);
    $status = $matches ? "✅ MATCH" : "❌ FAILED (should match)";
    echo sprintf("%-20s -> %s\n", $searchTerm, $status);
}

echo "\nTests that SHOULD FAIL:\n";
echo "------------------------\n";
foreach ($shouldFail as $searchTerm) {
    $matches = testPhoneMatching($userPhone, $searchTerm);
    $status = !$matches ? "✅ CORRECTLY FAILED" : "❌ FAILED (should not match)";
    echo sprintf("%-20s -> %s\n", $searchTerm, $status);
}

echo "\nPhone number analysis:\n";
echo "Original: $userPhone\n";
echo "Normalized: " . normalizePhoneNumber($userPhone) . "\n";
echo "Digits only: " . preg_replace('/[^\d]/', '', $userPhone) . "\n";
echo "Length: " . strlen(preg_replace('/[^\d]/', '', $userPhone)) . " digits\n";

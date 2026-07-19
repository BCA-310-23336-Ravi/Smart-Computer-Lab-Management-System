<?php
// ============================================================
// includes/cookie_helper.php — Secure Device Token Signing
// ============================================================

if (!defined('PC_SECRET')) {
    define('PC_SECRET', 'secure_lab_management_device_key_2026');
}

/**
 * Generates a signed token combining the PC ID and an HMAC signature.
 *
 * @param int|string $pc_id
 * @return string
 */
function generatePCToken($pc_id) {
    $pc_id = (int)$pc_id;
    $signature = hash_hmac('sha256', $pc_id, PC_SECRET);
    return $signature . '|' . $pc_id;
}

/**
 * Verifies a signed device token and returns the registered PC ID if valid.
 *
 * @param string $token
 * @return int|false
 */
function verifyPCToken($token) {
    if (empty($token)) {
        return false;
    }
    $parts = explode('|', $token);
    if (count($parts) !== 2) {
        return false;
    }
    list($signature, $pc_id) = $parts;
    $pc_id = (int)$pc_id;
    
    // Verify HMAC signature
    $expected_signature = hash_hmac('sha256', $pc_id, PC_SECRET);
    if (hash_equals($expected_signature, $signature)) {
        return $pc_id;
    }
    return false;
}

/**
 * Derives a unique 8-character registration token for a given PC ID.
 *
 * @param int $pc_id
 * @return string
 */
function getPCRegistrationToken($pc_id) {
    $pc_id = (int)$pc_id;
    return substr(hash_hmac('sha256', $pc_id, 'lab_registration_secret_salt_2026'), 0, 8);
}
?>

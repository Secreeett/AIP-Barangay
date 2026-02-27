<?php
/**
 * Security helpers for CSRF and request validation
 */

function ensureCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function getCsrfToken() {
    return ensureCsrfToken();
}

function isValidCsrfToken($token) {
    if (!is_string($token) || $token === '') {
        return false;
    }

    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $token);
}

function requireValidCsrfOrFail($token) {
    if (!isValidCsrfToken($token)) {
        http_response_code(403);
        return false;
    }

    return true;
}

<?php

// Escape output to prevent Cross-Site Scripting (XSS)
function e($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}


// Redirect the user to another page
function redirect($url)
{
    header("Location: $url");
    exit();
}


// Check whether an administrator is logged in
function is_logged_in()
{
    return isset($_SESSION['user_id']);
}


// Protect administrative pages
function require_admin()
{
    if (!is_logged_in()) {
        redirect('login.php');
    }
}


// Generate a CSRF token
function generate_csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(
            random_bytes(32)
        );
    }

    return $_SESSION['csrf_token'];
}


// Verify a submitted CSRF token
function verify_csrf_token($token)
{
    return isset($_SESSION['csrf_token'])
        && is_string($token)
        && hash_equals($_SESSION['csrf_token'], $token);
}


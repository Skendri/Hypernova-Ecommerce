<?php
// Keep this legacy endpoint neutral too; account existence must not be exposed.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit;
}

header('Content-Type: text/plain; charset=UTF-8');
echo 'If an account matches that email address, a password reset link will be sent shortly.';

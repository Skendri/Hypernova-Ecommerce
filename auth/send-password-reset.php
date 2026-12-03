<?php

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Method not allowed.');
}

require_once __DIR__ . '/../config/database.php';

const RESET_RESPONSE = 'If an account matches that email address, a password reset link will be sent shortly.';

function showResetResponse(): void
{
    header('Content-Type: text/html; charset=UTF-8');
    http_response_code(200);
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Password reset request</title></head><body>';
    echo '<main><h1>Password reset request</h1><p>' . RESET_RESPONSE . '</p><a href="login.php">Return to login</a></main>';
    echo '</body></html>';
    exit;
}

$email = trim((string) ($_POST['email'] ?? ''));

if ($email === '' || strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    showResetResponse();
}

try {
    $stmt = $linkConnect->prepare('SELECT id FROM userdata WHERE email = ? LIMIT 1');
    if (!$stmt) {
        throw new RuntimeException('Could not prepare password reset lookup.');
    }

    $stmt->bind_param('s', $email);
    if (!$stmt->execute()) {
        throw new RuntimeException('Could not execute password reset lookup.');
    }

    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($user) {
        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $expiresAt = date('Y-m-d H:i:s', time() + 1800);

        $update = $linkConnect->prepare(
            'UPDATE userdata SET reset_token_hash = ?, reset_token_expires_at = ? WHERE id = ?'
        );
        if (!$update) {
            throw new RuntimeException('Could not prepare password reset update.');
        }

        $update->bind_param('ssi', $tokenHash, $expiresAt, $user['id']);
        if (!$update->execute()) {
            throw new RuntimeException('Could not save password reset token.');
        }
        $update->close();

        require_once __DIR__ . '/../mailer.php';
        $baseUrl = trim((string) ($_ENV['APP_BASE_URL'] ?? ''));
        $baseUrlParts = parse_url($baseUrl);
        if (
            $baseUrl === ''
            || !is_array($baseUrlParts)
            || !in_array(strtolower((string) ($baseUrlParts['scheme'] ?? '')), ['http', 'https'], true)
            || empty($baseUrlParts['host'])
            || isset($baseUrlParts['user'])
            || isset($baseUrlParts['pass'])
            || isset($baseUrlParts['query'])
            || isset($baseUrlParts['fragment'])
        ) {
            throw new RuntimeException('APP_BASE_URL must be an absolute HTTP or HTTPS URL without query or fragment.');
        }

        $resetUrl = rtrim($baseUrl, '/') . '/auth/resetpassword.php?token=' . urlencode($token);
        $mail = getMailer();
        $mail->setFrom($_ENV['SMTP_FROM_EMAIL'] ?? $_ENV['SMTP_USERNAME']);
        $mail->addAddress($email);
        $mail->Subject = 'Password Reset';
        $escapedResetUrl = htmlspecialchars($resetUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $mail->Body = 'Use <a href="' . $escapedResetUrl . '">this link</a> to reset your password. The link expires in 30 minutes.';
        $mail->AltBody = "Reset your password using this link (it expires in 30 minutes): $resetUrl";
        $mail->send();
    }
} catch (Throwable $error) {
    error_log('Password reset request failed: ' . $error->getMessage());
}

showResetResponse();

<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../../init.php';

$conn = \App\Config\Database::getMysqli();

error_log('[ContactHandler] request started');
set_exception_handler(function (Throwable $exception) {
    error_log('[ContactHandler] uncaught exception: ' . $exception->getMessage() . ' in ' . $exception->getFile() . ':' . $exception->getLine());
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode(['success' => false, 'message' => 'The message could not be sent. Please try again later.']);
    exit;
});
register_shutdown_function(function () {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        error_log('[ContactHandler] fatal error: ' . $error['message'] . ' in ' . $error['file'] . ':' . $error['line']);
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'The message could not be sent. Please try again later.']);
        }
    }
});

$response = ['success' => false, 'message' => ''];
header('Content-Type: application/json; charset=utf-8');

// Rate Limiting — Max 5 messages per 5 minutes per IP
$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
if (!checkRateLimit('contact_' . md5($ip), 3, 900)) {
    error_log('[ContactHandler] rate limit rejected IP ' . $ip);
    echo json_encode(['success' => false, 'message' => 'Too many contact requests. Please wait a few minutes before trying again.']);
    exit;
}

if (isset($_POST['name'], $_POST['email'], $_POST['phone'], $_POST['message'])) {
    $name    = trim((string)$_POST['name']);
    $email   = trim((string)$_POST['email']);
    $phone   = trim((string)$_POST['phone']);
    $message = trim((string)$_POST['message']);

    // Honeypot: real users never see or fill this field. Some browsers
    // incorrectly autofill the legacy field with the user's email, so allow
    // that exact match while rejecting all other honeypot values.
    $honeypot = trim((string) ($_POST['company_reference'] ?? ''));
    if ($honeypot === '') $honeypot = trim((string) ($_POST['website'] ?? ''));
    if ($honeypot !== '' && !hash_equals(strtolower($email), strtolower($honeypot))) {
        echo json_encode(['success' => false, 'message' => 'Unable to process this request.']);
        exit;
    }

    if (!\App\Helpers\Session::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        error_log('[ContactHandler] CSRF validation failed');
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Security validation failed. Please refresh and try again.']);
        exit;
    }

    $turnstileSecret = (string) env('TURNSTILE_SECRET_KEY', '');
    if ($turnstileSecret !== '') {
        $turnstileToken = trim((string) ($_POST['cf-turnstile-response'] ?? ''));
        $verifyPayload = http_build_query([
            'secret' => $turnstileSecret,
            'response' => $turnstileToken,
            'remoteip' => $ip,
        ]);
        $verifyContext = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
                'content' => $verifyPayload,
                'timeout' => 5,
            ],
        ]);
        $verifyResponse = @file_get_contents('https://challenges.cloudflare.com/turnstile/v0/siteverify', false, $verifyContext);
        $verifyResult = $verifyResponse ? json_decode($verifyResponse, true) : null;
        if (empty($verifyResult['success'])) {
            error_log('[ContactHandler] Turnstile validation failed: ' . json_encode($verifyResult));
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Please complete the CAPTCHA and try again.']);
            exit;
        }
    }

    if ($name === '' || !preg_match('/^[\p{L}\p{M}][\p{L}\p{M}\s.\'\-]{1,79}$/u', $name)) {
        echo json_encode(['success' => false, 'message' => 'Please enter a valid name.']);
        exit;
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
        echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
        exit;
    }
    if (!preg_match('/^[+()0-9.\s-]{7,20}$/', $phone)) {
        echo json_encode(['success' => false, 'message' => 'Please enter a valid phone number.']);
        exit;
    }
    if (mb_strlen($message) < 20 || mb_strlen($message) > 1000) {
        echo json_encode(['success' => false, 'message' => 'Message must be between 20 and 1000 characters.']);
        exit;
    }
    if (preg_match_all('/https?:\/\/|www\./i', $message) > 2 || preg_match('/(.)\1{8,}/u', $message)) {
        echo json_encode(['success' => false, 'message' => 'Please send a genuine enquiry without repeated or promotional content.']);
        exit;
    }

    // Do not accept the same enquiry repeatedly within 15 minutes.
    $duplicateStmt = $conn->prepare("SELECT id FROM ca_contact_messages WHERE email = ? AND message = ? AND created_at >= (NOW() - INTERVAL 15 MINUTE) LIMIT 1");
    if ($duplicateStmt) {
        $duplicateStmt->bind_param("ss", $email, $message);
        $duplicateStmt->execute();
        $duplicateStmt->store_result();
        if ($duplicateStmt->num_rows > 0) {
            $duplicateStmt->close();
            echo json_encode(['success' => false, 'message' => 'This enquiry was already received recently.']);
            exit;
        }
        $duplicateStmt->close();
    }

    // Store in DB using prepared statement
    $stmt = $conn->prepare("INSERT INTO ca_contact_messages (name, email, phone, message) VALUES (?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("ssss", $name, $email, $phone, $message);
        if (!$stmt->execute()) {
            error_log('[ContactHandler] database insert failed: ' . $stmt->error);
            echo json_encode(['success' => false, 'message' => 'We could not save your message. Please try again later.']);
            $stmt->close();
            exit;
        }
        $stmt->close();
        error_log('[ContactHandler] database insert succeeded');
    } else {
        error_log('[ContactHandler] database prepare failed: ' . $conn->error);
        echo json_encode(['success' => false, 'message' => 'We could not save your message. Please try again later.']);
        exit;
    }

    $subject = 'New Contact Inquiry | CASA Games';
    $htmlBody = '
    <div style="font-family: Arial, sans-serif; background-color:#f4f6f8; padding:20px;">
        <div style="max-width:600px; margin:auto; background:#ffffff; border-radius:8px; overflow:hidden; box-shadow:0 2px 8px rgba(0,0,0,0.05);">
            <div style="background:#0f172a; color:#ffffff; padding:15px 20px;">
                <h2 style="margin:0; font-size:20px;">📩 New Contact Inquiry</h2>
                <p style="margin:5px 0 0; font-size:13px; opacity:0.8;">Casa Games Admin Notification</p>
            </div>
            <div style="padding:20px;">
                <table style="width:100%; font-size:15px; color:#333;">
                    <tr>
                        <td style="padding:8px 0; font-weight:bold; width:120px;">Name</td>
                        <td>' . htmlspecialchars($name) . '</td>
                    </tr>
                    <tr>
                        <td style="padding:8px 0; font-weight:bold;">Email</td>
                        <td>' . htmlspecialchars($email) . '</td>
                    </tr>
                    <tr>
                        <td style="padding:8px 0; font-weight:bold;">Phone</td>
                        <td>' . htmlspecialchars($phone) . '</td>
                    </tr>
                </table>
                <div style="margin-top:20px; padding:15px; background:#f9fafb; border-left:4px solid #2563eb; border-radius:4px;">
                    <p style="margin:0; font-weight:bold; color:#111;">Message</p>
                    <p style="margin:8px 0 0; white-space:pre-line; color:#444;">' . nl2br(htmlspecialchars($message)) . '</p>
                </div>
                <div style="text-align:center; margin-top:25px;">
                    <a href="https://www.casa-games.com/admin/manage_contact.php" style="background:#2563eb; color:#fff; padding:10px 20px; text-decoration:none; border-radius:5px; font-size:14px;">View in Admin Panel</a>
                </div>
            </div>
            <div style="background:#f1f5f9; padding:15px; text-align:center; font-size:12px; color:#666;">
                <p style="margin:0;">This message was sent from Casa Games Contact Form</p>
                <p style="margin:5px 0 0;">© ' . date("Y") . ' Casa Games</p>
            </div>
        </div>
    </div>';

    $sent = sendEmail('info.casagames@gmail.com', $subject, $htmlBody, [
        'replyTo' => $email,
        'replyToName' => $name,
    ]);

    error_log('[ContactHandler] sendEmail result: ' . ($sent ? 'success' : 'failed'));

    if ($sent) {
        $response['success'] = true;
        $response['message'] = 'Your message has been sent successfully.';
    } else {
        $response['success'] = false;
        $response['message'] = 'Message saved, but email notification failed to send.';
    }
}

http_response_code(200);
echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

<?php
declare(strict_types=1);

$jsonRespond = static function (int $status, array $payload): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
};

if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
    $jsonRespond(405, [
        'success' => false,
        'code' => 'METHOD_NOT_ALLOWED',
        'message' => 'Only POST requests are accepted.',
    ]);
}

// Enforce Same-Origin when Origin or Referer is supplied by the browser.
$expectedHost = strtolower((string) preg_replace('/:\d+$/', '', trim((string) ($_SERVER['HTTP_HOST'] ?? ''))));
foreach (['HTTP_ORIGIN', 'HTTP_REFERER'] as $hdr) {
    $val = trim((string) ($_SERVER[$hdr] ?? ''));
    if ($val === '' || $expectedHost === '') {
        continue;
    }
    $hdrHost = strtolower((string) (parse_url($val, PHP_URL_HOST) ?: ''));
    if ($hdrHost !== '' && $hdrHost !== $expectedHost) {
        $jsonRespond(403, [
            'success' => false,
            'code' => 'FORBIDDEN_ORIGIN',
            'message' => 'Cross-origin inquiry submissions are not permitted.',
        ]);
    }
}

$rawBody = (string) file_get_contents('php://input');
$data = null;
if (trim($rawBody) !== '') {
    $decoded = json_decode($rawBody, true);
    if (is_array($decoded)) {
        $data = $decoded;
    }
}
if ($data === null && !empty($_POST) && is_array($_POST)) {
    $data = $_POST;
}
if (!is_array($data)) {
    $jsonRespond(400, [
        'success' => false,
        'code' => 'INVALID_PAYLOAD',
        'message' => 'Invalid submission payload.',
    ]);
}

$strField = static function (array $src, string $key, int $maxLen = 2000): string {
    $val = trim((string) ($src[$key] ?? ''));
    if (function_exists('mb_substr')) {
        return mb_substr($val, 0, $maxLen, 'UTF-8');
    }
    return substr($val, 0, $maxLen);
};

// Honeypot trap: silently succeed without dispatching email.
if ($strField($data, '_honey', 200) !== '') {
    $jsonRespond(200, [
        'success' => true,
        'message' => 'Your inquiry has been submitted successfully.',
    ]);
}

$transportMode = strtolower(trim((string) ($_SERVER['JASOLAR_MAIL_TRANSPORT'] ?? getenv('JASOLAR_MAIL_TRANSPORT') ?: 'smtp')));

// Per-IP rate limiting: max 8 submissions per 10 minutes (bypassed only in automated mock transport tests).
if ($transportMode !== 'mock') {
    $clientIp = trim((string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    if (function_exists('db_ensure_storage_protection')) {
        db_ensure_storage_protection();
    }
    $rlBase = function_exists('db_storage_dir') ? db_storage_dir() : sys_get_temp_dir();
    $rlDir = rtrim($rlBase, '/\\') . DIRECTORY_SEPARATOR . 'rate-limit';
    if (!is_dir($rlDir)) {
        @mkdir($rlDir, 0755, true);
    }
    $rlFile = $rlDir . DIRECTORY_SEPARATOR . hash('sha256', $clientIp) . '.json';
    $now = time();
    $windowSec = 600;
    $maxRequests = 8;

    $fp = @fopen($rlFile, 'c+');
    if ($fp !== false) {
        if (@flock($fp, LOCK_EX)) {
            $rawHistory = stream_get_contents($fp);
            $timestamps = json_decode($rawHistory ?: '[]', true);
            if (!is_array($timestamps)) {
                $timestamps = [];
            }
            $timestamps = array_values(array_filter(
                $timestamps,
                static fn(mixed $ts): bool => is_int($ts) && ($now - $ts) < $windowSec
            ));
            if (count($timestamps) >= $maxRequests) {
                @flock($fp, LOCK_UN);
                @fclose($fp);
                $jsonRespond(429, [
                    'success' => false,
                    'code' => 'RATE_LIMITED',
                    'message' => 'Too many inquiry attempts in a short period. Please wait a few minutes or call/email us directly.',
                ]);
            }
            $timestamps[] = $now;
            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, json_encode($timestamps));
            @flock($fp, LOCK_UN);
        }
        @fclose($fp);
    }
}

$formKey = strtolower($strField($data, 'form_key', 30));
if (!in_array($formKey, ['contact', 'quote', 'careers'], true)) {
    $formTypeText = strtolower($strField($data, 'form_type', 60));
    if (str_contains($formTypeText, 'quotation') || str_contains($formTypeText, 'quote')) {
        $formKey = 'quote';
    } elseif (str_contains($formTypeText, 'career')) {
        $formKey = 'careers';
    } else {
        $formKey = 'contact';
    }
}

$fullName = $strField($data, 'full_name', 120);
$companyName = $strField($data, 'company_name', 140);
$email = $strField($data, 'email', 160);
$rawPhone = $strField($data, 'contact_number', 30);
if ($rawPhone === '') {
    $rawPhone = $strField($data, 'phone', 30);
}
$digits = preg_replace('/\D/', '', $rawPhone) ?? '';
if (preg_match('/^639\d{9}$/', $digits) === 1) {
    $digits = '0' . substr($digits, 2);
}

$errors = [];
if ($fullName === '') {
    $errors[] = 'Full Name is required.';
}
if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
    $errors[] = 'A valid Email Address is required.';
}
if ($digits === '' || strlen($digits) < 7 || strlen($digits) > 11) {
    $errors[] = 'A valid 7 to 11 digit Contact Number is required.';
}

$consentVal = $formKey === 'careers'
    ? $strField($data, 'privacy_ack', 30)
    : $strField($data, 'privacy_consent', 30);
if ($consentVal !== 'accepted') {
    $errors[] = 'Privacy Policy acknowledgement is required.';
}

$emailFields = [
    'Full Name' => $fullName,
    'Email Address' => $email,
    'Contact Number' => $digits,
];

$attachments = [];

if ($formKey === 'contact') {
    $subjectInput = $strField($data, 'subject', 160);
    $messageInput = $strField($data, 'message', 2500);
    if ($subjectInput === '') {
        $errors[] = 'Subject is required.';
    }
    if ($messageInput === '') {
        $errors[] = 'Message is required.';
    }
    if ($companyName !== '') {
        $emailFields['Company Name'] = $companyName;
    }
    $emailFields['Subject'] = $subjectInput;
    $emailFields['Message'] = $messageInput;
} elseif ($formKey === 'quote') {
    $location = $strField($data, 'installation_location', 160);
    $propertyType = $strField($data, 'property_type', 80);
    $monthlyBill = $strField($data, 'monthly_electricity_bill', 60);
    $packageName = $strField($data, 'interested_package', 140);
    $interestLoan = strtolower($strField($data, 'interest_solar_loan', 20)) === 'yes';
    $interestInsurance = strtolower($strField($data, 'interest_home_insurance', 20)) === 'yes';
    $additionalReq = $strField($data, 'additional_requirements', 2500);

    if ($location === '') {
        $errors[] = 'Installation Location is required.';
    }
    if ($propertyType === '') {
        $errors[] = 'Property Type is required.';
    }
    if ($companyName !== '') {
        $emailFields['Company / Organization'] = $companyName;
    }
    $emailFields['Installation Location'] = $location;
    $emailFields['Property Type'] = $propertyType;
    if ($monthlyBill !== '') {
        $emailFields['Average Monthly Electricity Bill'] = $monthlyBill;
    }
    if ($packageName !== '') {
        $emailFields['Interested Solar Package'] = $packageName;
    }
    $financingSelections = [];
    if ($interestLoan) {
        $financingSelections[] = 'Interested in Solar Loan Assistance';
    }
    if ($interestInsurance) {
        $financingSelections[] = 'Interested in Comprehensive Home Insurance';
    }
    if (!empty($financingSelections)) {
        $emailFields['Financing & Insurance Interest'] = implode(', ', $financingSelections);
    }
    if ($additionalReq !== '') {
        $emailFields['Additional Requirements'] = $additionalReq;
    }
} else {
    $position = $strField($data, 'position', 160);
    $credentials = $strField($data, 'message', 2000);
    if ($position === '') {
        $errors[] = 'Position Applying For is required.';
    }

    // Handle optional CV / Resume file attachment (PDF, DOC, DOCX · max 5 MB)
    $hasCvFile = false;
    if (isset($_FILES['cv_file']) && is_array($_FILES['cv_file'])) {
        $fileErr = (int) ($_FILES['cv_file']['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($fileErr !== UPLOAD_ERR_NO_FILE) {
            $maxCvBytes = 5 * 1024 * 1024;
            if ($fileErr === UPLOAD_ERR_INI_SIZE || $fileErr === UPLOAD_ERR_FORM_SIZE) {
                $errors[] = 'CV / Resume file is too large. Maximum allowed size is 5 MB.';
            } elseif ($fileErr !== UPLOAD_ERR_OK) {
                $errors[] = 'Unable to upload your CV / Resume file. Please try again or email it directly.';
            } else {
                $tmpPath = (string) ($_FILES['cv_file']['tmp_name'] ?? '');
                $origName = basename((string) ($_FILES['cv_file']['name'] ?? 'resume'));
                $fileSize = (int) ($_FILES['cv_file']['size'] ?? 0);
                $ext = strtolower((string) pathinfo($origName, PATHINFO_EXTENSION));
                $allowedExts = ['pdf', 'doc', 'docx'];

                if ($fileSize <= 0 || $fileSize > $maxCvBytes) {
                    $errors[] = 'CV / Resume file must be between 1 byte and 5 MB.';
                } elseif (!in_array($ext, $allowedExts, true)) {
                    $errors[] = 'Only PDF, DOC, or DOCX files are accepted for CV uploads.';
                } elseif ($tmpPath === '' || !is_file($tmpPath) || !is_readable($tmpPath)) {
                    $errors[] = 'Uploaded CV file could not be read. Please re-select your file.';
                } else {
                    $headerBytes = (string) @file_get_contents($tmpPath, false, null, 0, 8);
                    $detectedMime = '';
                    if (function_exists('finfo_open')) {
                        $finfo = @finfo_open(FILEINFO_MIME_TYPE);
                        if ($finfo !== false) {
                            $detectedMime = (string) @finfo_file($finfo, $tmpPath);
                            @finfo_close($finfo);
                        }
                    }

                    $magicValid = false;
                    $canonicalMime = 'application/octet-stream';
                    if ($ext === 'pdf') {
                        $magicValid = str_starts_with($headerBytes, '%PDF-');
                        $canonicalMime = 'application/pdf';
                    } elseif ($ext === 'docx') {
                        $magicValid = str_starts_with($headerBytes, "PK\x03\x04");
                        $canonicalMime = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
                    } elseif ($ext === 'doc') {
                        $magicValid = str_starts_with($headerBytes, "\xD0\xCF\x11\xE0");
                        $canonicalMime = 'application/msword';
                    }

                    $blockedMimes = ['text/x-php', 'application/x-php', 'text/html', 'application/javascript', 'application/x-executable', 'application/x-dosexec'];
                    if (!$magicValid || in_array(strtolower($detectedMime), $blockedMimes, true)) {
                        $errors[] = 'The selected file does not match a valid PDF, DOC, or DOCX document.';
                    } else {
                        $cleanBase = (string) preg_replace('/[^a-zA-Z0-9._ -]+/', '_', pathinfo($origName, PATHINFO_FILENAME));
                        $cleanBase = trim((string) preg_replace('/\s+/', '_', $cleanBase), '._- ');
                        if ($cleanBase === '') {
                            $cleanBase = 'Applicant_CV';
                        }
                        $safeFileName = substr($cleanBase, 0, 80) . '.' . $ext;
                        $sizeLabel = $fileSize >= 1048576
                            ? number_format($fileSize / 1048576, 2) . ' MB'
                            : max(1, (int) round($fileSize / 1024)) . ' KB';

                        $attachments[] = [
                            'path' => $tmpPath,
                            'name' => $safeFileName,
                            'mime' => $canonicalMime,
                        ];
                        $hasCvFile = true;
                        $emailFields['Attached CV / Resume'] = $safeFileName . ' (' . $sizeLabel . ')';
                    }
                }
            }
        }
    }

    if ($credentials === '' && !$hasCvFile) {
        $errors[] = 'Please upload your CV / Resume file or share your credentials and experience.';
    }
    $emailFields['Position Applying For'] = $position;
    if ($credentials !== '') {
        $emailFields['Credentials & Experience'] = $credentials;
    } else {
        $emailFields['Credentials & Experience'] = 'Applicant attached their CV / Resume file.';
    }
}

if (!empty($errors)) {
    $jsonRespond(422, [
        'success' => false,
        'code' => 'VALIDATION_ERROR',
        'message' => $errors[0],
        'errors' => $errors,
    ]);
}

$mailCfg = jasolar_mail_config();
if (is_preview() && empty($mailCfg['allow_preview_submission']) && ($mailCfg['test_mode_override'] ?? null) !== 'active-test') {
    $jsonRespond(403, [
        'success' => false,
        'code' => 'PREVIEW_DISABLED',
        'message' => 'Live email delivery is disabled in preview mode.',
    ]);
}

if ($transportMode !== 'mock' && !jasolar_is_mailer_configured($mailCfg)) {
    $jsonRespond(503, [
        'success' => false,
        'code' => 'SMTP_UNCONFIGURED',
        'message' => 'Email delivery is not yet configured on this server. Please contact JASOLAR directly using the phone or email listed.',
    ]);
}

$toEmail = $mailCfg['inquiry_email'];
if ($formKey === 'careers') {
    $careersEmail = trim((string) site_config('careers.application_email', ''));
    if ($careersEmail !== '' && filter_var($careersEmail, FILTER_VALIDATE_EMAIL) !== false) {
        $toEmail = $careersEmail;
    }
}

$subjects = $mailCfg['subjects'] ?? [];
$baseSubject = (string) ($subjects[$formKey] ?? 'New Website Inquiry — JASOLAR');
$sourcePage = $strField($data, 'source_page', 120);
if ($sourcePage === '') {
    $sourcePage = '/' . ($formKey === 'quote' ? 'request-quote' : $formKey);
}

$loadProfile = null;
if ($formKey === 'quote') {
    $rawLoad = $data['load_profile'] ?? ($data['load_profile_json'] ?? null);
    if ($rawLoad !== null) {
        $loadProfile = jasolar_normalize_load_profile($rawLoad);
    }
}

$compiled = jasolar_build_inquiry_email($formKey, $emailFields, [
    'subject' => $baseSubject,
    'source_page' => $sourcePage,
    'submitted_at' => gmdate('Y-m-d H:i:s') . ' UTC',
    'load_profile' => $loadProfile,
]);

$sendResult = jasolar_send_smtp_email([
    'config' => $mailCfg,
    'to_email' => $toEmail,
    'cc_emails' => $mailCfg['cc_emails'] ?? '',
    'reply_to_email' => $email,
    'reply_to_name' => $fullName,
    'subject' => $compiled['subject'],
    'html' => $compiled['html'],
    'text' => $compiled['text'],
    'attachments' => $attachments,
]);

if (empty($sendResult['ok'])) {
    $jsonRespond(502, [
        'success' => false,
        'code' => 'MAIL_FAILED',
        'message' => 'We could not deliver your inquiry right now. Your inputs have been kept intact. Please try again shortly or contact us directly.',
    ]);
}

$jsonRespond(200, [
    'success' => true,
    'attachment_received' => !empty($attachments),
    'message' => $formKey === 'careers'
        ? 'Your career application has been submitted successfully.'
        : 'Your inquiry has been submitted successfully.',
]);

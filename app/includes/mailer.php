<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\Exception as PHPMailerException;
use PHPMailer\PHPMailer\PHPMailer;

/**
 * Resolve effective mail / SMTP configuration by layering:
 * base site.php -> gitignored mail.local.php -> JASOLAR_SMTP_* env vars -> CMS DB overrides.
 */
function jasolar_mail_config(): array
{
    $cfg = site_config('mail', []);
    if (!is_array($cfg)) {
        $cfg = [];
    }

    $cmsKeys = isset($cfg['_cms_keys']) && is_array($cfg['_cms_keys']) ? $cfg['_cms_keys'] : [];
    unset($cfg['_cms_keys']);

    $localFile = APP_PATH . '/config/mail.local.php';
    if (is_file($localFile)) {
        $local = require $localFile;
        if (is_array($local)) {
            foreach ($local as $key => $val) {
                if (!in_array($key, $cmsKeys, true) && $val !== null && $val !== '') {
                    $cfg[$key] = $val;
                }
            }
        }
    }

    $envMap = [
        'JASOLAR_SMTP_HOST' => 'smtp_host',
        'JASOLAR_SMTP_PORT' => 'smtp_port',
        'JASOLAR_SMTP_ENCRYPTION' => 'smtp_encryption',
        'JASOLAR_SMTP_USERNAME' => 'smtp_username',
        'JASOLAR_SMTP_PASSWORD' => 'smtp_password',
        'JASOLAR_MAIL_FROM_EMAIL' => 'from_email',
        'JASOLAR_MAIL_FROM_NAME' => 'from_name',
        'JASOLAR_MAIL_INQUIRY_EMAIL' => 'inquiry_email',
        'JASOLAR_MAIL_CC_EMAILS' => 'cc_emails',
    ];
    foreach ($envMap as $envKey => $cfgKey) {
        if (in_array($cfgKey, $cmsKeys, true)) {
            continue;
        }
        $raw = $_SERVER[$envKey] ?? getenv($envKey);
        if (is_string($raw) && trim($raw) !== '') {
            $cfg[$cfgKey] = $cfgKey === 'smtp_port' ? (int) trim($raw) : trim($raw);
        }
    }

    $cfg['enabled'] = !array_key_exists('enabled', $cfg) || !empty($cfg['enabled']);
    $cfg['smtp_host'] = trim((string) ($cfg['smtp_host'] ?? 'smtp.gmail.com'));
    $cfg['smtp_port'] = (int) ($cfg['smtp_port'] ?? 587);
    $cfg['smtp_encryption'] = strtolower(trim((string) ($cfg['smtp_encryption'] ?? 'tls')));
    if (!in_array($cfg['smtp_encryption'], ['tls', 'ssl'], true)) {
        $cfg['smtp_encryption'] = 'tls';
    }
    $cfg['smtp_username'] = trim((string) ($cfg['smtp_username'] ?? ''));
    $cfg['smtp_password'] = preg_replace('/\s+/', '', (string) ($cfg['smtp_password'] ?? '')) ?? '';
    $cfg['from_email'] = trim((string) ($cfg['from_email'] ?? $cfg['smtp_username']));
    $cfg['from_name'] = trim((string) ($cfg['from_name'] ?? 'JASOLAR Website Inquiries'));
    $cfg['inquiry_email'] = trim((string) ($cfg['inquiry_email'] ?? ''));
    $cfg['cc_emails'] = trim((string) ($cfg['cc_emails'] ?? ''));
    $cfg['timeout_ms'] = (int) ($cfg['timeout_ms'] ?? 20000);

    return $cfg;
}

function jasolar_is_mailer_configured(?array $cfg = null): bool
{
    $cfg = $cfg ?? jasolar_mail_config();
    return $cfg['smtp_host'] !== ''
        && $cfg['smtp_port'] > 0
        && $cfg['smtp_port'] <= 65535
        && filter_var($cfg['smtp_username'], FILTER_VALIDATE_EMAIL) !== false
        && $cfg['smtp_password'] !== ''
        && filter_var($cfg['inquiry_email'], FILTER_VALIDATE_EMAIL) !== false;
}

function jasolar_sanitize_header_str(string $value, int $maxLen = 200): string
{
    $clean = str_replace(["\r", "\n", "\0"], ' ', $value);
    $clean = trim((string) preg_replace('/\s+/', ' ', $clean));
    if (function_exists('mb_substr')) {
        return mb_substr($clean, 0, $maxLen, 'UTF-8');
    }
    return substr($clean, 0, $maxLen);
}

/**
 * Build branded HTML + plain-text email content for website inquiries.
 */
function jasolar_build_inquiry_email(string $formType, array $fields, array $meta = []): array
{
    $formTitles = [
        'contact' => 'Direct Website Inquiry',
        'quote' => 'Solar Quotation Request',
        'careers' => 'Career Application',
    ];
    $formLabel = $formTitles[$formType] ?? 'Website Inquiry';
    $senderName = jasolar_sanitize_header_str((string) ($fields['Full Name'] ?? 'Website Visitor'), 80);
    $rawSubject = trim((string) ($meta['subject'] ?? ('New ' . $formLabel . ' — JASOLAR')));
    $subject = jasolar_sanitize_header_str($rawSubject . ' (' . $senderName . ')', 180);

    $submittedAt = (string) ($meta['submitted_at'] ?? gmdate('Y-m-d H:i:s') . ' UTC');
    $sourcePage = (string) ($meta['source_page'] ?? '/');

    $rowsHtml = '';
    $textLines = [
        'JASOLAR — ' . $formLabel,
        str_repeat('=', 48),
        '',
    ];

    foreach ($fields as $label => $value) {
        $cleanLabel = trim((string) $label);
        $cleanValue = trim((string) $value);
        if ($cleanLabel === '' || $cleanValue === '') {
            continue;
        }
        $rowsHtml .= '<tr>'
            . '<th style="text-align:left;vertical-align:top;padding:10px 14px;background:#F3F6F9;color:#081624;font-size:13px;font-weight:700;border-bottom:1px solid #DFE7EF;width:34%;">'
            . htmlspecialchars($cleanLabel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '</th>'
            . '<td style="text-align:left;vertical-align:top;padding:10px 14px;background:#FFFFFF;color:#2B3B4E;font-size:14px;line-height:1.55;border-bottom:1px solid #DFE7EF;">'
            . nl2br(htmlspecialchars($cleanValue, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), false)
            . '</td>'
            . '</tr>';

        $textLines[] = $cleanLabel . ': ' . $cleanValue;
    }

    $textLines[] = '';
    $textLines[] = 'Source Page: ' . $sourcePage;
    $textLines[] = 'Submitted At: ' . $submittedAt;

    $html = '<!DOCTYPE html><html lang="en"><body style="margin:0;padding:24px;background:#E8EDF2;font-family:Inter,Arial,Helvetica,sans-serif;color:#081624;">'
        . '<table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="max-width:640px;margin:0 auto;background:#FFFFFF;border-radius:12px;overflow:hidden;border:1px solid #CED8E2;">'
        . '<tr><td style="background:#081624;padding:20px 24px;border-bottom:3px solid #F5B800;">'
        . '<div style="font-size:11px;font-weight:700;letter-spacing:0.12em;text-transform:uppercase;color:#FFD147;">JASOLAR Website Notification</div>'
        . '<h1 style="margin:6px 0 0;font-size:20px;line-height:1.25;color:#FFFFFF;">' . htmlspecialchars($formLabel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</h1>'
        . '</td></tr>'
        . '<tr><td style="padding:20px 24px;">'
        . '<table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="border-collapse:collapse;border:1px solid #DFE7EF;border-radius:8px;overflow:hidden;">'
        . $rowsHtml
        . '</table>'
        . '<p style="margin:16px 0 0;font-size:12px;color:#4C5D70;">Source Page: ' . htmlspecialchars($sourcePage, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
        . ' &bull; Submitted: ' . htmlspecialchars($submittedAt, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>'
        . '<p style="margin:6px 0 0;font-size:12px;color:#4C5D70;">Reply directly to this email to respond to the sender.</p>'
        . '</td></tr>'
        . '</table></body></html>';

    return [
        'subject' => $subject,
        'html' => $html,
        'text' => implode("\n", $textLines),
    ];
}

/**
 * Send an email via PHPMailer SMTP (or mock transport in automated E2E tests).
 */
function jasolar_send_smtp_email(array $params): array
{
    $cfg = isset($params['config']) && is_array($params['config']) ? $params['config'] : jasolar_mail_config();
    $toEmail = trim((string) ($params['to_email'] ?? $cfg['inquiry_email'] ?? ''));
    $ccRaw = trim((string) ($params['cc_emails'] ?? $cfg['cc_emails'] ?? ''));
    $replyToEmail = trim((string) ($params['reply_to_email'] ?? ''));
    $replyToName = jasolar_sanitize_header_str((string) ($params['reply_to_name'] ?? ''), 100);
    $subject = jasolar_sanitize_header_str((string) ($params['subject'] ?? 'JASOLAR Website Inquiry'), 200);
    $htmlBody = (string) ($params['html'] ?? '');
    $textBody = (string) ($params['text'] ?? strip_tags($htmlBody));

    if ($toEmail === '' || filter_var($toEmail, FILTER_VALIDATE_EMAIL) === false) {
        return ['ok' => false, 'error' => 'Invalid recipient email address.'];
    }

    $transport = strtolower(trim((string) ($_SERVER['JASOLAR_MAIL_TRANSPORT'] ?? getenv('JASOLAR_MAIL_TRANSPORT') ?: 'smtp')));
    if ($transport === 'mock') {
        return ['ok' => true, 'mocked' => true, 'error' => ''];
    }

    if (!jasolar_is_mailer_configured($cfg)) {
        return ['ok' => false, 'error' => 'SMTP credentials are not fully configured.'];
    }

    require_once APP_PATH . '/vendor/phpmailer/Exception.php';
    require_once APP_PATH . '/vendor/phpmailer/PHPMailer.php';
    require_once APP_PATH . '/vendor/phpmailer/SMTP.php';

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = $cfg['smtp_host'];
        $mail->SMTPAuth = true;
        $mail->Username = $cfg['smtp_username'];
        $mail->Password = $cfg['smtp_password'];
        $mail->Port = (int) $cfg['smtp_port'];
        $mail->SMTPSecure = $cfg['smtp_encryption'] === 'ssl'
            ? PHPMailer::ENCRYPTION_SMTPS
            : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->CharSet = 'UTF-8';
        $mail->Timeout = 15;

        // Gmail SMTP rejects arbitrary spoofed From addresses; use authenticated sender and put visitor in Reply-To.
        $fromEmail = filter_var($cfg['from_email'], FILTER_VALIDATE_EMAIL) !== false
            ? $cfg['from_email']
            : $cfg['smtp_username'];
        $fromName = jasolar_sanitize_header_str((string) $cfg['from_name'], 100);

        $mail->setFrom($fromEmail, $fromName !== '' ? $fromName : 'JASOLAR Website Inquiries');
        $mail->addAddress($toEmail);

        if ($ccRaw !== '') {
            foreach (explode(',', $ccRaw) as $ccPart) {
                $cc = trim($ccPart);
                if ($cc !== '' && filter_var($cc, FILTER_VALIDATE_EMAIL) !== false && strcasecmp($cc, $toEmail) !== 0) {
                    $mail->addCC($cc);
                }
            }
        }

        if ($replyToEmail !== '' && filter_var($replyToEmail, FILTER_VALIDATE_EMAIL) !== false) {
            $mail->addReplyTo($replyToEmail, $replyToName);
        }

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $htmlBody;
        $mail->AltBody = $textBody;

        $mail->send();
        return ['ok' => true, 'error' => ''];
    } catch (PHPMailerException|\Throwable $e) {
        $detail = $mail->ErrorInfo !== '' ? $mail->ErrorInfo : $e->getMessage();
        error_log('[JASOLAR Mailer] SMTP send failed: ' . $detail);
        return ['ok' => false, 'error' => $detail];
    }
}

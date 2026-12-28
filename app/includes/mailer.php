<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\Exception as PHPMailerException;
use PHPMailer\PHPMailer\PHPMailer;

function jasolar_mail_local_path(): string
{
    $override = $_SERVER['JASOLAR_MAIL_LOCAL_FILE'] ?? getenv('JASOLAR_MAIL_LOCAL_FILE');
    if (is_string($override) && trim($override) !== '') {
        return trim($override);
    }
    return APP_PATH . '/config/mail.local.php';
}

function jasolar_mail_error_log_path(): string
{
    if (function_exists('db_ensure_storage_protection')) {
        db_ensure_storage_protection();
    }
    $baseDir = function_exists('db_storage_dir') ? db_storage_dir() : (APP_PATH . '/storage');
    $logDir = rtrim($baseDir, '/\\') . DIRECTORY_SEPARATOR . 'logs';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0755, true);
    }
    return $logDir . DIRECTORY_SEPARATOR . 'mail-errors.log';
}

function jasolar_normalize_transport_mode(string $mode): string
{
    $clean = strtolower(trim($mode));
    return in_array($clean, ['cpanel_mail', 'smtp', 'brevo_api'], true) ? $clean : 'smtp';
}

function jasolar_normalize_encryption(string $encryption): string
{
    $clean = strtolower(trim($encryption));
    return in_array($clean, ['tls', 'ssl', 'none'], true) ? $clean : 'tls';
}

function jasolar_save_mail_local(array $config): bool
{
    $path = jasolar_mail_local_path();
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $clean = [
        'transport_mode' => jasolar_normalize_transport_mode((string) ($config['transport_mode'] ?? 'smtp')),
        'api_key' => trim((string) ($config['api_key'] ?? '')),
        'smtp_host' => trim((string) ($config['smtp_host'] ?? 'smtp.gmail.com')),
        'smtp_port' => (int) ($config['smtp_port'] ?? 587),
        'smtp_encryption' => jasolar_normalize_encryption((string) ($config['smtp_encryption'] ?? 'tls')),
        'smtp_username' => trim((string) ($config['smtp_username'] ?? '')),
        'smtp_password' => preg_replace('/\s+/', '', (string) ($config['smtp_password'] ?? '')) ?? '',
        'from_email' => trim((string) ($config['from_email'] ?? '')),
        'from_name' => trim((string) ($config['from_name'] ?? 'JASOLAR Website Inquiries')),
    ];
    $export = "<?php\ndeclare(strict_types=1);\n\nreturn " . var_export($clean, true) . ";\n";
    $tmp = $path . '.tmp.' . bin2hex(random_bytes(4));
    if (@file_put_contents($tmp, $export, LOCK_EX) === false) {
        return false;
    }
    @chmod($tmp, 0600);
    if (!@rename($tmp, $path)) {
        @unlink($tmp);
        return false;
    }
    return true;
}

/**
 * Resolve effective mail / SMTP configuration by layering:
 * base site.php -> gitignored mail.local.php -> JASOLAR_SMTP_* env vars -> CMS DB routing overrides.
 */
function jasolar_mail_config(): array
{
    $cfg = site_config('mail', []);
    if (!is_array($cfg)) {
        $cfg = [];
    }

    $cmsKeys = isset($cfg['_cms_keys']) && is_array($cfg['_cms_keys']) ? $cfg['_cms_keys'] : [];
    // Only routing fields edited in Admin Settings should take precedence over local/env transport config.
    $cmsRoutingKeys = array_values(array_intersect($cmsKeys, ['inquiry_email', 'cc_emails']));
    unset($cfg['_cms_keys']);

    $localFile = jasolar_mail_local_path();
    if (is_file($localFile)) {
        $local = require $localFile;
        if (is_array($local)) {
            foreach ($local as $key => $val) {
                if (!in_array($key, $cmsRoutingKeys, true) && $val !== null && $val !== '') {
                    $cfg[$key] = $val;
                }
            }
        }
    }

    $envMap = [
        'JASOLAR_MAIL_TRANSPORT_MODE' => 'transport_mode',
        'JASOLAR_MAIL_API_KEY' => 'api_key',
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
        if (in_array($cfgKey, $cmsRoutingKeys, true)) {
            continue;
        }
        $raw = $_SERVER[$envKey] ?? getenv($envKey);
        if (is_string($raw) && trim($raw) !== '') {
            $cfg[$cfgKey] = $cfgKey === 'smtp_port' ? (int) trim($raw) : trim($raw);
        }
    }

    $cfg['enabled'] = !array_key_exists('enabled', $cfg) || !empty($cfg['enabled']);
    $cfg['transport_mode'] = jasolar_normalize_transport_mode((string) ($cfg['transport_mode'] ?? 'smtp'));
    $cfg['api_key'] = trim((string) ($cfg['api_key'] ?? ''));
    $cfg['smtp_host'] = trim((string) ($cfg['smtp_host'] ?? 'smtp.gmail.com'));
    $cfg['smtp_port'] = (int) ($cfg['smtp_port'] ?? 587);
    $cfg['smtp_encryption'] = jasolar_normalize_encryption((string) ($cfg['smtp_encryption'] ?? 'tls'));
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
    if (filter_var((string) ($cfg['inquiry_email'] ?? ''), FILTER_VALIDATE_EMAIL) === false) {
        return false;
    }

    $mode = jasolar_normalize_transport_mode((string) ($cfg['transport_mode'] ?? 'smtp'));
    $fromValid = filter_var((string) ($cfg['from_email'] ?? ''), FILTER_VALIDATE_EMAIL) !== false;

    if ($mode === 'cpanel_mail') {
        return $fromValid && function_exists('mail');
    }

    if ($mode === 'brevo_api') {
        return trim((string) ($cfg['api_key'] ?? '')) !== '' && $fromValid;
    }

    $host = trim((string) ($cfg['smtp_host'] ?? ''));
    $port = (int) ($cfg['smtp_port'] ?? 0);
    if ($host === '' || $port <= 0 || $port > 65535) {
        return false;
    }

    $isLocalRelay = in_array(strtolower($host), ['localhost', '127.0.0.1'], true)
        && (($cfg['smtp_encryption'] ?? 'tls') === 'none');
    if ($isLocalRelay) {
        return $fromValid;
    }

    return filter_var((string) ($cfg['smtp_username'] ?? ''), FILTER_VALIDATE_EMAIL) !== false
        && trim((string) ($cfg['smtp_password'] ?? '')) !== '';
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
 * Sanitize and recompute a submitted quotation appliance load profile server-side.
 *
 * Returns null if no valid appliances are present.
 */
function jasolar_normalize_load_profile(mixed $raw): ?array
{
    if (is_string($raw)) {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return null;
        }
        $decoded = json_decode($trimmed, true);
        if (!is_array($decoded)) {
            return null;
        }
        $raw = $decoded;
    }

    if (!is_array($raw) || empty($raw['items']) || !is_array($raw['items'])) {
        return null;
    }

    $systemGoal = strtolower(trim((string) ($raw['system_goal'] ?? 'hybrid'))) === 'grid-tie'
        ? 'grid-tie'
        : 'hybrid';

    $items = [];
    $dayKwh = 0.0;
    $nightKwh = 0.0;
    $connectedWatts = 0;
    $maxSingleUnitWatts = 0;
    $hasNonInverterAc = false;
    $hasShowerHeater = false;
    $hasMotorSurge = false;

    foreach (array_slice($raw['items'], 0, 30) as $entry) {
        if (!is_array($entry)) {
            continue;
        }
        $name = trim((string) ($entry['name'] ?? ''));
        $name = preg_replace('/\s+/', ' ', $name) ?? $name;
        if (function_exists('mb_substr')) {
            $name = mb_substr($name, 0, 90, 'UTF-8');
        } else {
            $name = substr($name, 0, 90);
        }
        if ($name === '') {
            continue;
        }

        $qty = max(1, min(100, (int) ($entry['qty'] ?? 1)));
        $watts = max(1, min(100000, (int) round((float) ($entry['watts'] ?? 0))));
        $dayHours = round(max(0.0, min(12.0, (float) ($entry['day_hours'] ?? 0))), 1);
        $nightHours = round(max(0.0, min(12.0, (float) ($entry['night_hours'] ?? 0))), 1);

        $lowerName = strtolower($name);
        $isNonInvAc = !empty($entry['is_non_inverter_ac'])
            || str_contains($lowerName, 'non-inverter')
            || str_contains($lowerName, 'non inverter');
        $isShower = !empty($entry['is_shower_heater'])
            || $watts >= 3000
            || str_contains($lowerName, 'shower');
        $isSurge = !empty($entry['is_surge'])
            || $isNonInvAc
            || str_contains($lowerName, 'pump')
            || str_contains($lowerName, 'compressor');

        $unitConnected = $qty * $watts;
        $itemDayKwh = ($unitConnected * $dayHours) / 1000.0;
        $itemNightKwh = ($unitConnected * $nightHours) / 1000.0;
        $itemTotalKwh = $itemDayKwh + $itemNightKwh;

        $connectedWatts += $unitConnected;
        $dayKwh += $itemDayKwh;
        $nightKwh += $itemNightKwh;
        if ($watts > $maxSingleUnitWatts) {
            $maxSingleUnitWatts = $watts;
        }
        if ($isNonInvAc) {
            $hasNonInverterAc = true;
        }
        if ($isShower) {
            $hasShowerHeater = true;
        }
        if ($isSurge || $isNonInvAc) {
            $hasMotorSurge = true;
        }

        $items[] = [
            'name' => $name,
            'qty' => $qty,
            'watts' => $watts,
            'day_hours' => $dayHours,
            'night_hours' => $nightHours,
            'daily_kwh' => round($itemTotalKwh, 2),
            'is_non_inverter_ac' => $isNonInvAc,
            'is_shower_heater' => $isShower,
            'is_surge' => $isSurge,
        ];
    }

    if (empty($items)) {
        return null;
    }

    $totalDailyKwh = $dayKwh + $nightKwh;
    $estMonthlyKwh = (int) round($totalDailyKwh * 30.0);
    $peakWatts = max($connectedWatts * 0.75, (float) $maxSingleUnitWatts);
    $peakKw = $peakWatts / 1000.0;
    $dayPct = $totalDailyKwh > 0 ? (int) round(($dayKwh / $totalDailyKwh) * 100) : 50;
    $nightPct = $totalDailyKwh > 0 ? (100 - $dayPct) : 50;

    $targetKwp = $totalDailyKwh / (4.0 * 0.80);
    $rawPanels = $totalDailyKwh > 0 ? max(6, (int) ceil(($targetKwp * 1000.0) / 620.0)) : 6;
    $neededBatteryKwh = $nightKwh / (0.80 * 0.90);
    $batteryModules = $totalDailyKwh > 0 ? max(1, (int) ceil($neededBatteryKwh / 5.12)) : 1;

    $invDemandKw = max($peakKw * 1.15, $totalDailyKwh / 4.2);
    if ($hasNonInverterAc) {
        $invDemandKw += 0.8;
    }
    if ($hasShowerHeater && $invDemandKw < 5.5) {
        $invDemandKw = 5.5;
    }

    if ($totalDailyKwh > 48.0 || $peakKw > 10.0 || $invDemandKw > 12.0) {
        $recSlug = 'commercial-epc';
        $recPackage = 'Commercial & Industrial Solar EPC (15 kW–500 kW+)';
        $recInverter = $systemGoal === 'grid-tie'
            ? '15 kW+ Three-Phase Grid-Tie EPC'
            : '15 kW+ Custom Hybrid / Storage EPC';
        $recPanels = max(24, $rawPanels);
        $recBatteryLabel = $systemGoal === 'grid-tie'
            ? 'No Battery (Grid-Tie Daytime Savings)'
            : number_format($batteryModules * 5.12, 2) . ' kWh (' . $batteryModules . ' x 5.12 kWh LiFePO4)';
    } elseif ($systemGoal === 'grid-tie') {
        if ($totalDailyKwh <= 12.0 && $invDemandKw <= 3.7) {
            $recSlug = 'grid-tie-3-7kw';
            $recPackage = '3.7 kW Grid-Tie';
            $recInverter = '3.7 kW Grid-Tie Inverter';
            $recPanels = max(6, $rawPanels);
        } elseif ($totalDailyKwh <= 22.0 && $invDemandKw <= 6.0) {
            $recSlug = 'grid-tie-6kw';
            $recPackage = '6 kW Grid-Tie';
            $recInverter = '6 kW Grid-Tie Inverter';
            $recPanels = max(10, $rawPanels);
        } elseif ($totalDailyKwh <= 32.0 && $invDemandKw <= 8.0) {
            $recSlug = 'grid-tie-8kw';
            $recPackage = '8 kW Grid-Tie';
            $recInverter = '8 kW Grid-Tie Inverter';
            $recPanels = max(14, $rawPanels);
        } else {
            $recSlug = 'grid-tie-10kw';
            $recPackage = '10 kW Grid-Tie';
            $recInverter = '10 kW Grid-Tie Inverter';
            $recPanels = max(16, $rawPanels);
        }
        $recBatteryLabel = 'No Battery (Grid-Tie Daytime Savings)';
    } else {
        if ($totalDailyKwh <= 12.0 && $invDemandKw <= 3.7 && $batteryModules <= 1) {
            $recSlug = 'hybrid-3-7kw';
            $recPackage = '3.7 kW Hybrid — Starter Home';
            $recInverter = '3.6–5 kW Hybrid Inverter';
            $recPanels = max(6, $rawPanels);
        } elseif ($totalDailyKwh <= 22.0 && $invDemandKw <= 6.0 && $batteryModules <= 2) {
            $recSlug = 'hybrid-6kw';
            $recPackage = '6 kW Hybrid — Most Popular';
            $recInverter = '6 kW Hybrid Inverter';
            $recPanels = max(10, $rawPanels);
        } elseif ($totalDailyKwh <= 32.0 && $invDemandKw <= 8.0 && $batteryModules <= 3) {
            $recSlug = 'hybrid-8kw';
            $recPackage = '8 kW Hybrid — Large Family Home';
            $recInverter = '8 kW Hybrid Inverter';
            $recPanels = max(14, $rawPanels);
        } else {
            $recSlug = 'hybrid-10kw-plus';
            $recPackage = '10 kW+ Hybrid — Executive / Villa';
            $recInverter = '10–12 kW Hybrid Inverter';
            $recPanels = max(16, $rawPanels);
        }
        $recBatteryLabel = number_format($batteryModules * 5.12, 2) . ' kWh (' . $batteryModules . ' x 5.12 kWh LiFePO4)';
    }

    $advisories = [];
    if ($totalDailyKwh > 0.0 && $nightKwh > $dayKwh) {
        if ($systemGoal === 'grid-tie') {
            $advisories[] = 'Night-heavy profile (' . $nightPct . '% nighttime) — Grid-Tie does not store backup power during outages or night hours; consider Hybrid if backup is needed.';
        } else {
            $advisories[] = 'Night-heavy usage (' . $nightPct . '% nighttime) — LiFePO4 battery storage is prioritized to sustain overnight aircon and baseline appliances.';
        }
    }
    if ($hasShowerHeater) {
        $advisories[] = 'High-wattage resistive load detected (e.g., Shower Water Heater >= 3,000W) — typically wired on non-backup utility line or paired with >= 6–8 kW inverter headroom.';
    }
    if ($hasMotorSurge) {
        $advisories[] = 'High compressor/motor starting surge (Non-Inverter AC or Water Pump) — requires extra inverter surge capacity.';
    }

    return [
        'system_goal' => $systemGoal,
        'system_goal_label' => $systemGoal === 'grid-tie'
            ? 'Grid-Tie (Daytime Savings Only)'
            : 'Hybrid (Battery Backup + Savings)',
        'day_kwh' => round($dayKwh, 2),
        'night_kwh' => round($nightKwh, 2),
        'total_daily_kwh' => round($totalDailyKwh, 2),
        'est_monthly_kwh' => $estMonthlyKwh,
        'connected_watts' => $connectedWatts,
        'peak_kw' => round($peakKw, 2),
        'day_pct' => $dayPct,
        'night_pct' => $nightPct,
        'recommended_slug' => $recSlug,
        'recommended_package' => $recPackage,
        'recommended_inverter' => $recInverter,
        'recommended_panels_count' => $recPanels,
        'recommended_array_kwp' => round(($recPanels * 620) / 1000.0, 2),
        'recommended_battery_label' => $recBatteryLabel,
        'advisories' => $advisories,
        'items' => $items,
    ];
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
    $loadProfile = isset($meta['load_profile']) && is_array($meta['load_profile']) && !empty($meta['load_profile']['items'])
        ? $meta['load_profile']
        : null;

    $esc = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    $rowsHtml = '';
    $textLines = [
        'JASOLAR — ' . $formLabel,
        str_repeat('=', 56),
        '',
        'SECTION 1: CUSTOMER & PROPERTY DETAILS',
        str_repeat('-', 40),
    ];

    foreach ($fields as $label => $value) {
        $cleanLabel = trim((string) $label);
        $cleanValue = trim((string) $value);
        if ($cleanLabel === '' || $cleanValue === '') {
            continue;
        }

        if ($cleanLabel === 'Email Address' && filter_var($cleanValue, FILTER_VALIDATE_EMAIL) !== false) {
            $valueHtml = '<a href="mailto:' . $esc($cleanValue) . '" style="color:#0B3B6B;font-weight:700;text-decoration:underline;">' . $esc($cleanValue) . '</a>';
        } elseif ($cleanLabel === 'Contact Number') {
            $telDigits = preg_replace('/\D/', '', $cleanValue) ?? '';
            $valueHtml = $telDigits !== ''
                ? '<a href="tel:' . $esc($telDigits) . '" style="color:#081624;font-weight:700;text-decoration:none;">' . $esc($cleanValue) . '</a>'
                : '<strong>' . $esc($cleanValue) . '</strong>';
        } else {
            $valueHtml = nl2br($esc($cleanValue), false);
        }

        $rowsHtml .= '<tr>'
            . '<th style="text-align:left;vertical-align:top;padding:10px 14px;background:#F3F6F9;color:#081624;font-size:13px;font-weight:700;border-bottom:1px solid #DFE7EF;width:36%;">'
            . $esc($cleanLabel)
            . '</th>'
            . '<td style="text-align:left;vertical-align:top;padding:10px 14px;background:#FFFFFF;color:#2B3B4E;font-size:14px;line-height:1.55;border-bottom:1px solid #DFE7EF;">'
            . $valueHtml
            . '</td>'
            . '</tr>';

        $textLines[] = $cleanLabel . ': ' . $cleanValue;
    }

    $loadSectionHtml = '';
    if ($loadProfile !== null) {
        $summaryRows = [
            'System Priority' => (string) $loadProfile['system_goal_label'],
            'Daytime Load (6AM–6PM)' => number_format((float) $loadProfile['day_kwh'], 2) . ' kWh (' . (int) $loadProfile['day_pct'] . '%)',
            'Nighttime Load (6PM–6AM)' => number_format((float) $loadProfile['night_kwh'], 2) . ' kWh (' . (int) $loadProfile['night_pct'] . '%)',
            'Total Daily / Est. Monthly' => number_format((float) $loadProfile['total_daily_kwh'], 2) . ' kWh/day (~' . number_format((int) $loadProfile['est_monthly_kwh']) . ' kWh/month)',
            'Est. Peak / Connected Load' => number_format((float) $loadProfile['peak_kw'], 2) . ' kW peak (' . number_format((int) $loadProfile['connected_watts']) . ' W connected)',
            'Preliminary JASOLAR Setup' => (string) $loadProfile['recommended_package']
                . ' | ' . number_format((float) $loadProfile['recommended_array_kwp'], 2) . ' kWp (' . (int) $loadProfile['recommended_panels_count'] . ' x 620W Panels)'
                . ' | Inverter: ' . (string) $loadProfile['recommended_inverter']
                . ' | Battery: ' . (string) $loadProfile['recommended_battery_label'],
        ];
        if (!empty($loadProfile['advisories']) && is_array($loadProfile['advisories'])) {
            $advisoryLines = array_map(static fn(mixed $n): string => '• ' . trim((string) $n), $loadProfile['advisories']);
            $summaryRows['Engineering Notes / Surge Flags'] = implode("\n", $advisoryLines);
        }

        $summaryRowsHtml = '';
        $textLines[] = '';
        $textLines[] = 'SECTION 2: PRELIMINARY LOAD & SIZING SUMMARY';
        $textLines[] = str_repeat('-', 40);
        foreach ($summaryRows as $sLabel => $sVal) {
            $summaryRowsHtml .= '<tr>'
                . '<th style="text-align:left;vertical-align:top;padding:9px 14px;background:#F3F6F9;color:#081624;font-size:13px;font-weight:700;border-bottom:1px solid #DFE7EF;width:36%;">'
                . $esc($sLabel)
                . '</th>'
                . '<td style="text-align:left;vertical-align:top;padding:9px 14px;background:#FFFFFF;color:#2B3B4E;font-size:13px;line-height:1.5;border-bottom:1px solid #DFE7EF;">'
                . nl2br($esc($sVal), false)
                . '</td>'
                . '</tr>';
            $textLines[] = $sLabel . ': ' . str_replace("\n", ' | ', $sVal);
        }

        $itemRowsHtml = '';
        $textLines[] = '';
        $textLines[] = 'SECTION 3: ITEMIZED APPLIANCE SCHEDULE';
        $textLines[] = str_repeat('-', 40);
        foreach ($loadProfile['items'] as $idx => $item) {
            $rowBg = ($idx % 2 === 1) ? '#F8FAFC' : '#FFFFFF';
            $flags = [];
            if (!empty($item['is_non_inverter_ac'])) {
                $flags[] = 'Non-Inverter AC';
            }
            if (!empty($item['is_shower_heater'])) {
                $flags[] = 'High Peak';
            } elseif (!empty($item['is_surge']) && empty($item['is_non_inverter_ac'])) {
                $flags[] = 'Motor Surge';
            }
            $nameDisplay = (string) $item['name'] . (!empty($flags) ? ' [' . implode(', ', $flags) . ']' : '');

            $itemRowsHtml .= '<tr style="background:' . $rowBg . ';">'
                . '<td style="padding:8px 10px;border-bottom:1px solid #DFE7EF;font-size:13px;color:#081624;font-weight:600;">' . $esc($nameDisplay) . '</td>'
                . '<td style="padding:8px 10px;border-bottom:1px solid #DFE7EF;font-size:13px;color:#2B3B4E;text-align:center;">' . (int) $item['qty'] . '</td>'
                . '<td style="padding:8px 10px;border-bottom:1px solid #DFE7EF;font-size:13px;color:#2B3B4E;text-align:right;">' . number_format((int) $item['watts']) . ' W</td>'
                . '<td style="padding:8px 10px;border-bottom:1px solid #DFE7EF;font-size:13px;color:#2B3B4E;text-align:right;">' . number_format((float) $item['day_hours'], 1) . ' h</td>'
                . '<td style="padding:8px 10px;border-bottom:1px solid #DFE7EF;font-size:13px;color:#2B3B4E;text-align:right;">' . number_format((float) $item['night_hours'], 1) . ' h</td>'
                . '<td style="padding:8px 10px;border-bottom:1px solid #DFE7EF;font-size:13px;color:#081624;font-weight:700;text-align:right;">' . number_format((float) $item['daily_kwh'], 2) . ' kWh</td>'
                . '</tr>';

            $textLines[] = sprintf(
                '- %s | Qty: %d | %s W | Day: %.1f h | Night: %.1f h | Daily: %.2f kWh',
                $nameDisplay,
                (int) $item['qty'],
                number_format((int) $item['watts']),
                (float) $item['day_hours'],
                (float) $item['night_hours'],
                (float) $item['daily_kwh']
            );
        }

        $loadSectionHtml = ''
            . '<div style="margin-top:22px;padding:12px 16px;background:#081624;border-bottom:3px solid #F5B800;border-radius:8px 8px 0 0;">'
            . '<div style="font-size:11px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:#FFD147;">Section 2 &bull; Preliminary Load &amp; Sizing Summary</div>'
            . '<div style="margin-top:2px;font-size:15px;font-weight:700;color:#FFFFFF;">Customer Appliance Energy Profile</div>'
            . '</div>'
            . '<table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="border-collapse:collapse;border:1px solid #DFE7EF;border-top:0;">'
            . $summaryRowsHtml
            . '</table>'
            . '<div style="margin-top:18px;font-size:13px;font-weight:700;color:#081624;margin-bottom:8px;">Section 3 &bull; Itemized Appliance Schedule (' . count($loadProfile['items']) . ' items)</div>'
            . '<table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="border-collapse:collapse;border:1px solid #CED8E2;border-radius:6px;overflow:hidden;">'
            . '<thead><tr style="background:#11283E;color:#FFFFFF;">'
            . '<th style="padding:9px 10px;text-align:left;font-size:12px;font-weight:700;">Appliance</th>'
            . '<th style="padding:9px 10px;text-align:center;font-size:12px;font-weight:700;">Qty</th>'
            . '<th style="padding:9px 10px;text-align:right;font-size:12px;font-weight:700;">Watts/Unit</th>'
            . '<th style="padding:9px 10px;text-align:right;font-size:12px;font-weight:700;">Day Hrs</th>'
            . '<th style="padding:9px 10px;text-align:right;font-size:12px;font-weight:700;">Night Hrs</th>'
            . '<th style="padding:9px 10px;text-align:right;font-size:12px;font-weight:700;">Daily kWh</th>'
            . '</tr></thead>'
            . '<tbody>' . $itemRowsHtml . '</tbody>'
            . '</table>'
            . '<p style="margin:10px 0 0;font-size:11px;color:#4C5D70;">Note: Preliminary sizing uses Bicol Peak Sun Hours (4.0 PSH), 80% system efficiency, and 620W Tier-1 panels; subject to free on-site load audit.</p>';

        $textLines[] = '';
        $textLines[] = 'Note: Preliminary sizing uses 4.0 Bicol PSH and 620W Tier-1 panels; subject to free on-site load audit.';
    }

    $textLines[] = '';
    $textLines[] = 'Source Page: ' . $sourcePage;
    $textLines[] = 'Submitted At: ' . $submittedAt;

    $html = '<!DOCTYPE html><html lang="en"><body style="margin:0;padding:24px;background:#E8EDF2;font-family:Inter,Arial,Helvetica,sans-serif;color:#081624;">'
        . '<table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="max-width:680px;margin:0 auto;background:#FFFFFF;border-radius:12px;overflow:hidden;border:1px solid #CED8E2;">'
        . '<tr><td style="background:#081624;padding:20px 24px;border-bottom:3px solid #F5B800;">'
        . '<div style="font-size:11px;font-weight:700;letter-spacing:0.12em;text-transform:uppercase;color:#FFD147;">JASOLAR Website Notification</div>'
        . '<h1 style="margin:6px 0 0;font-size:20px;line-height:1.25;color:#FFFFFF;">' . $esc($formLabel) . '</h1>'
        . '</td></tr>'
        . '<tr><td style="padding:20px 24px;">'
        . '<div style="font-size:13px;font-weight:700;color:#081624;margin-bottom:8px;">Customer &amp; Property Details</div>'
        . '<table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="border-collapse:collapse;border:1px solid #DFE7EF;border-radius:8px;overflow:hidden;">'
        . $rowsHtml
        . '</table>'
        . $loadSectionHtml
        . '<p style="margin:18px 0 0;font-size:12px;color:#4C5D70;">Source Page: ' . $esc($sourcePage)
        . ' &bull; Submitted: ' . $esc($submittedAt) . '</p>'
        . '<p style="margin:6px 0 0;font-size:12px;color:#4C5D70;">Reply directly to this email to respond to the customer (' . $esc((string) ($fields['Email Address'] ?? '')) . ').</p>'
        . '</td></tr>'
        . '</table></body></html>';

    return [
        'subject' => $subject,
        'html' => $html,
        'text' => implode("\n", $textLines),
    ];
}

/**
 * Write password-free SMTP diagnostics to error_log and protected storage logs.
 */
function jasolar_log_mail_error(string $message): void
{
    $clean = str_replace(["\r", "\n"], ' ', trim($message));
    error_log('[JASOLAR Mailer] ' . $clean);

    $logFile = jasolar_mail_error_log_path();
    if (is_dir(dirname($logFile))) {
        $line = '[' . gmdate('Y-m-d H:i:s') . ' UTC] ' . $clean . "\n";
        @file_put_contents($logFile, $line, FILE_APPEND | LOCK_EX);
    }
}

/**
 * Execute an HTTPS JSON request to Brevo v3 API using cURL.
 */
function jasolar_brevo_request(string $method, string $endpointPath, string $apiKey, ?array $payload = null, int $timeoutSec = 15): array
{
    if (!extension_loaded('curl')) {
        return ['ok' => false, 'status' => 0, 'error' => 'PHP cURL extension is required for Brevo HTTPS API.'];
    }

    $ch = curl_init('https://api.brevo.com' . $endpointPath);
    if ($ch === false) {
        return ['ok' => false, 'status' => 0, 'error' => 'Unable to initialize cURL for Brevo API.'];
    }

    $headers = [
        'Accept: application/json',
        'api-key: ' . $apiKey,
    ];
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, $timeoutSec);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 8);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);

    if (strtoupper($method) === 'POST') {
        $json = json_encode($payload ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $headers[] = 'Content-Type: application/json';
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $json === false ? '{}' : $json);
    }

    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $rawBody = curl_exec($ch);
    $curlErr = curl_error($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($rawBody === false) {
        return ['ok' => false, 'status' => $status, 'error' => 'Brevo HTTPS request failed: ' . $curlErr];
    }

    if ($status >= 200 && $status < 300) {
        return ['ok' => true, 'status' => $status, 'error' => ''];
    }

    $decoded = json_decode((string) $rawBody, true);
    $apiMsg = is_array($decoded) && !empty($decoded['message']) ? (string) $decoded['message'] : ('HTTP ' . $status);
    return ['ok' => false, 'status' => $status, 'error' => 'Brevo API error (' . $status . '): ' . $apiMsg];
}

/**
 * Apply encryption & auth mode settings onto a PHPMailer SMTP instance.
 */
function jasolar_configure_phpmailer_smtp(PHPMailer $mail, array $cfg, int $port, string $encryption): void
{
    $mail->isSMTP();
    $mail->Host = (string) $cfg['smtp_host'];
    $mail->Port = $port;
    $hasCreds = trim((string) ($cfg['smtp_username'] ?? '')) !== '' && trim((string) ($cfg['smtp_password'] ?? '')) !== '';
    $mail->SMTPAuth = $hasCreds;
    if ($hasCreds) {
        $mail->Username = (string) $cfg['smtp_username'];
        $mail->Password = (string) $cfg['smtp_password'];
    }
    if ($encryption === 'none') {
        $mail->SMTPSecure = '';
        $mail->SMTPAutoTLS = false;
    } elseif ($encryption === 'ssl') {
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    } else {
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    }
}

/**
 * Test live mail connectivity / auth without sending an email.
 */
function jasolar_test_smtp_connection(?array $cfg = null): array
{
    $cfg = $cfg ?? jasolar_mail_config();
    $mode = jasolar_normalize_transport_mode((string) ($cfg['transport_mode'] ?? 'smtp'));
    $port = (int) ($cfg['smtp_port'] ?? 587);
    $encryption = jasolar_normalize_encryption((string) ($cfg['smtp_encryption'] ?? 'tls'));

    $transport = strtolower(trim((string) ($_SERVER['JASOLAR_MAIL_TRANSPORT'] ?? getenv('JASOLAR_MAIL_TRANSPORT') ?: 'smtp')));
    if ($transport === 'mock') {
        return ['ok' => true, 'mocked' => true, 'mode' => $mode, 'port' => $port, 'encryption' => $encryption, 'error' => ''];
    }

    if (!jasolar_is_mailer_configured($cfg)) {
        return ['ok' => false, 'mode' => $mode, 'port' => $port, 'encryption' => $encryption, 'error' => 'Mail delivery credentials are incomplete for ' . $mode . '.'];
    }

    if ($mode === 'cpanel_mail') {
        return ['ok' => true, 'mocked' => false, 'mode' => 'cpanel_mail', 'port' => 0, 'encryption' => 'local', 'error' => ''];
    }

    if ($mode === 'brevo_api') {
        $res = jasolar_brevo_request('GET', '/v3/account', (string) $cfg['api_key'], null, 10);
        if (empty($res['ok'])) {
            jasolar_log_mail_error('Brevo API test failed: ' . (string) ($res['error'] ?? 'Unknown error'));
            return ['ok' => false, 'mode' => 'brevo_api', 'port' => 443, 'encryption' => 'https', 'error' => (string) ($res['error'] ?? 'Brevo API error')];
        }
        return ['ok' => true, 'mocked' => false, 'mode' => 'brevo_api', 'port' => 443, 'encryption' => 'https', 'error' => ''];
    }

    require_once APP_PATH . '/vendor/phpmailer/Exception.php';
    require_once APP_PATH . '/vendor/phpmailer/PHPMailer.php';
    require_once APP_PATH . '/vendor/phpmailer/SMTP.php';

    $attempts = [[$port, $encryption]];
    if (strtolower((string) $cfg['smtp_host']) === 'smtp.gmail.com' && $port === 587 && $encryption === 'tls') {
        $attempts[] = [465, 'ssl'];
    }

    $lastDetail = 'SMTP connection failed.';
    $attemptCount = count($attempts);
    foreach ($attempts as $idx => [$tryPort, $tryEnc]) {
        $mail = new PHPMailer(true);
        try {
            jasolar_configure_phpmailer_smtp($mail, $cfg, $tryPort, $tryEnc);
            $mail->Timeout = 12;

            if ($mail->smtpConnect()) {
                $mail->smtpClose();
                return ['ok' => true, 'mocked' => false, 'mode' => 'smtp', 'port' => $tryPort, 'encryption' => $tryEnc, 'error' => ''];
            }
            $lastDetail = $mail->ErrorInfo !== '' ? $mail->ErrorInfo : 'SMTP handshake did not complete.';
        } catch (PHPMailerException|\Throwable $e) {
            $lastDetail = $mail->ErrorInfo !== '' ? $mail->ErrorInfo : $e->getMessage();
        }

        $isAuthError = stripos($lastDetail, 'authenticate') !== false || str_contains($lastDetail, '535');
        if ($isAuthError || $idx === $attemptCount - 1) {
            jasolar_log_mail_error(sprintf(
                'SMTP test failed (%s:%d %s user=%s): %s',
                $cfg['smtp_host'],
                $tryPort,
                $tryEnc,
                $cfg['smtp_username'],
                $lastDetail
            ));
            return ['ok' => false, 'mode' => 'smtp', 'port' => $tryPort, 'encryption' => $tryEnc, 'error' => $lastDetail];
        }
    }

    return ['ok' => false, 'mode' => 'smtp', 'port' => $port, 'encryption' => $encryption, 'error' => $lastDetail];
}

/**
 * Send an email via configured transport (cPanel Local Mail, SMTP, or Brevo HTTPS API).
 */
function jasolar_send_smtp_email(array $params): array
{
    $cfg = isset($params['config']) && is_array($params['config']) ? $params['config'] : jasolar_mail_config();
    $mode = jasolar_normalize_transport_mode((string) ($cfg['transport_mode'] ?? 'smtp'));
    $toEmail = trim((string) ($params['to_email'] ?? $cfg['inquiry_email'] ?? ''));
    $ccRaw = trim((string) ($params['cc_emails'] ?? $cfg['cc_emails'] ?? ''));
    $replyToEmail = trim((string) ($params['reply_to_email'] ?? ''));
    $replyToName = jasolar_sanitize_header_str((string) ($params['reply_to_name'] ?? ''), 100);
    $subject = jasolar_sanitize_header_str((string) ($params['subject'] ?? 'JASOLAR Website Inquiry'), 200);
    $htmlBody = (string) ($params['html'] ?? '');
    $textBody = (string) ($params['text'] ?? strip_tags($htmlBody));
    $attachments = [];
    if (!empty($params['attachments']) && is_array($params['attachments'])) {
        foreach ($params['attachments'] as $att) {
            if (!is_array($att)) {
                continue;
            }
            $attPath = (string) ($att['path'] ?? '');
            $attName = (string) ($att['name'] ?? '');
            $attMime = (string) ($att['mime'] ?? 'application/octet-stream');
            if ($attPath !== '' && $attName !== '' && is_file($attPath) && is_readable($attPath)) {
                $attachments[] = [
                    'path' => $attPath,
                    'name' => $attName,
                    'mime' => $attMime,
                ];
            }
        }
    }

    if ($toEmail === '' || filter_var($toEmail, FILTER_VALIDATE_EMAIL) === false) {
        return ['ok' => false, 'error' => 'Invalid recipient email address.'];
    }

    $transport = strtolower(trim((string) ($_SERVER['JASOLAR_MAIL_TRANSPORT'] ?? getenv('JASOLAR_MAIL_TRANSPORT') ?: 'smtp')));
    if ($transport === 'mock') {
        return [
            'ok' => true,
            'mocked' => true,
            'attachments_count' => count($attachments),
            'error' => '',
        ];
    }

    if (!jasolar_is_mailer_configured($cfg)) {
        return ['ok' => false, 'error' => 'Mail delivery credentials are not fully configured.'];
    }

    $fromEmail = filter_var((string) $cfg['from_email'], FILTER_VALIDATE_EMAIL) !== false
        ? (string) $cfg['from_email']
        : (string) $cfg['smtp_username'];
    $fromName = jasolar_sanitize_header_str((string) $cfg['from_name'], 100);
    $safeFromName = $fromName !== '' ? $fromName : 'JASOLAR Website Inquiries';

    $ccList = [];
    if ($ccRaw !== '') {
        foreach (explode(',', $ccRaw) as $ccPart) {
            $cc = trim($ccPart);
            if ($cc !== '' && filter_var($cc, FILTER_VALIDATE_EMAIL) !== false && strcasecmp($cc, $toEmail) !== 0) {
                $ccList[] = $cc;
            }
        }
    }

    if ($mode === 'brevo_api') {
        $payload = [
            'sender' => ['email' => $fromEmail, 'name' => $safeFromName],
            'to' => [['email' => $toEmail]],
            'subject' => $subject,
            'htmlContent' => $htmlBody,
            'textContent' => $textBody,
        ];
        if (!empty($ccList)) {
            $payload['cc'] = array_map(static fn(string $c): array => ['email' => $c], $ccList);
        }
        if ($replyToEmail !== '' && filter_var($replyToEmail, FILTER_VALIDATE_EMAIL) !== false) {
            $payload['replyTo'] = ['email' => $replyToEmail];
            if ($replyToName !== '') {
                $payload['replyTo']['name'] = $replyToName;
            }
        }
        if (!empty($attachments)) {
            $brevoAtts = [];
            foreach ($attachments as $att) {
                $rawBytes = @file_get_contents($att['path']);
                if ($rawBytes !== false && $rawBytes !== '') {
                    $brevoAtts[] = [
                        'name' => $att['name'],
                        'content' => base64_encode($rawBytes),
                    ];
                }
            }
            if (!empty($brevoAtts)) {
                $payload['attachment'] = $brevoAtts;
            }
        }
        $res = jasolar_brevo_request('POST', '/v3/smtp/email', (string) $cfg['api_key'], $payload, 20);
        if (empty($res['ok'])) {
            $errMsg = (string) ($res['error'] ?? 'Brevo API send failed.');
            jasolar_log_mail_error('Brevo API send failed (to=' . $toEmail . '): ' . $errMsg);
            return ['ok' => false, 'error' => $errMsg];
        }
        return ['ok' => true, 'error' => ''];
    }

    require_once APP_PATH . '/vendor/phpmailer/Exception.php';
    require_once APP_PATH . '/vendor/phpmailer/PHPMailer.php';
    require_once APP_PATH . '/vendor/phpmailer/SMTP.php';

    if ($mode === 'cpanel_mail') {
        $mail = new PHPMailer(true);
        try {
            $mail->isMail();
            $mail->CharSet = 'UTF-8';
            $mail->Sender = $fromEmail;
            $mail->setFrom($fromEmail, $safeFromName);
            $mail->addAddress($toEmail);
            foreach ($ccList as $cc) {
                $mail->addCC($cc);
            }
            if ($replyToEmail !== '' && filter_var($replyToEmail, FILTER_VALIDATE_EMAIL) !== false) {
                $mail->addReplyTo($replyToEmail, $replyToName);
            }
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $htmlBody;
            $mail->AltBody = $textBody;
            foreach ($attachments as $att) {
                $mail->addAttachment($att['path'], $att['name'], PHPMailer::ENCODING_BASE64, $att['mime']);
            }
            $mail->send();
            return ['ok' => true, 'error' => ''];
        } catch (PHPMailerException|\Throwable $e) {
            $detail = $mail->ErrorInfo !== '' ? $mail->ErrorInfo : $e->getMessage();
            jasolar_log_mail_error('cPanel local mail() failed (from=' . $fromEmail . ' to=' . $toEmail . '): ' . $detail);
            return ['ok' => false, 'error' => $detail];
        }
    }

    $attempts = [[(int) $cfg['smtp_port'], (string) $cfg['smtp_encryption']]];
    if (strtolower((string) $cfg['smtp_host']) === 'smtp.gmail.com' && (int) $cfg['smtp_port'] === 587 && $cfg['smtp_encryption'] === 'tls') {
        $attempts[] = [465, 'ssl'];
    }

    $lastDetail = 'SMTP send failed.';
    $attemptCount = count($attempts);
    foreach ($attempts as $idx => [$port, $encryption]) {
        $mail = new PHPMailer(true);
        try {
            jasolar_configure_phpmailer_smtp($mail, $cfg, $port, $encryption);
            $mail->CharSet = 'UTF-8';
            $mail->Timeout = 15;

            $mail->setFrom($fromEmail, $safeFromName);
            $mail->addAddress($toEmail);
            foreach ($ccList as $cc) {
                $mail->addCC($cc);
            }
            if ($replyToEmail !== '' && filter_var($replyToEmail, FILTER_VALIDATE_EMAIL) !== false) {
                $mail->addReplyTo($replyToEmail, $replyToName);
            }

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $htmlBody;
            $mail->AltBody = $textBody;
            foreach ($attachments as $att) {
                $mail->addAttachment($att['path'], $att['name'], PHPMailer::ENCODING_BASE64, $att['mime']);
            }

            $mail->send();
            return ['ok' => true, 'error' => ''];
        } catch (PHPMailerException|\Throwable $e) {
            $lastDetail = $mail->ErrorInfo !== '' ? $mail->ErrorInfo : $e->getMessage();
            $isAuthError = stripos($lastDetail, 'authenticate') !== false || str_contains($lastDetail, '535');
            if ($isAuthError || $idx === $attemptCount - 1) {
                jasolar_log_mail_error(sprintf(
                    'SMTP send failed (%s:%d %s user=%s to=%s): %s',
                    $cfg['smtp_host'],
                    $port,
                    $encryption,
                    $cfg['smtp_username'],
                    $toEmail,
                    $lastDetail
                ));
                return ['ok' => false, 'error' => $lastDetail];
            }
        }
    }

    return ['ok' => false, 'error' => $lastDetail];
}

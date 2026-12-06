<?php
declare(strict_types=1);

$localOverrides = [];
$localOverrideFile = __DIR__ . '/environment.local.php';
if (is_file($localOverrideFile)) {
    $loaded = require $localOverrideFile;
    if (is_array($loaded)) {
        $localOverrides = $loaded;
    }
}

$envRaw = $_SERVER['JASOLAR_ENV']
    ?? getenv('JASOLAR_ENV')
    ?: ($localOverrides['environment'] ?? 'production');

$environment = in_array($envRaw, ['preview', 'production'], true) ? $envRaw : 'production';

ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
error_reporting($environment === 'production' ? (E_ALL & ~E_DEPRECATED & ~E_STRICT) : E_ALL);

$scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
$scriptDir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
$requestPath = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
if ($scriptDir === '' || $scriptDir === '.' || $scriptDir === '/') {
    $detectedBasePath = '';
} elseif ($requestPath === $scriptDir || str_starts_with($requestPath, $scriptDir . '/')) {
    $detectedBasePath = $scriptDir;
} else {
    $detectedBasePath = '';
}

if (isset($localOverrides['base_path']) && is_string($localOverrides['base_path'])) {
    $detectedBasePath = rtrim($localOverrides['base_path'], '/');
}

$formsubmitTestMode = null;
if ($environment !== 'production') {
    $fsRaw = $_SERVER['JASOLAR_FORMSUBMIT_MODE']
        ?? getenv('JASOLAR_FORMSUBMIT_MODE')
        ?: ($localOverrides['formsubmit_mode'] ?? null);
    if (in_array($fsRaw, ['preview-disabled', 'unconfigured', 'active-test'], true)) {
        $formsubmitTestMode = $fsRaw;
    }
}

return [
    'mode' => $environment,
    'base_path' => $detectedBasePath,
    'formsubmit_test_mode' => $formsubmitTestMode,
    'overrides' => $localOverrides,
];

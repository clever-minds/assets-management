<?php
/**
 * Configuration file for Service Desk Ticketing System
 *
 * Mailbox settings (Azure AD credentials, OAuth tokens, etc.) are now stored
 * in the target_mailboxes database table and managed via Settings > Mailboxes.
 */

// Load database credentials (portable across local XAMPP, WAMP, VPS, Docker, or live domains)
$db_config_candidates = [
    getenv('DB_CONFIG_PATH') ?: null,
    'C:\xampp_new\db_config.php',
    dirname(__DIR__) . '/db_config.php',
    __DIR__ . '/db_config.php',
    'C:\xampp\db_config.php',
    'C:\wamp64\db_config.php',
    '/var/www/db_config.php',
];
$db_config_path = __DIR__ . '/db_config.php';
foreach ($db_config_candidates as $candidate) {
    if ($candidate && file_exists($candidate)) {
        $db_config_path = $candidate;
        break;
    }
}
require_once($db_config_path);

// Encryption key file location (portable across localhost and domain servers)
if (!defined('ENCRYPTION_KEY_PATH')) {
    $enc_candidates = [
        getenv('ENCRYPTION_KEY_PATH') ?: null,
        'C:\xampp_new\encryption_keys\freeitsm.key',
        dirname(__DIR__) . '/encryption_keys/freeitsm.key',
        __DIR__ . '/encryption_keys/freeitsm.key',
        'c:\wamp64\encryption_keys\sdtickets.key',
        '/var/www/encryption_keys/freeitsm.key',
    ];
    $resolved_key = null;
    foreach ($enc_candidates as $cand) {
        if ($cand && file_exists($cand)) {
            $resolved_key = $cand;
            break;
        }
    }
    if (!$resolved_key) {
        // Auto-create encryption key in encryption_keys directory if none exists
        $targetDir = dirname(__DIR__) . '/encryption_keys';
        if (!is_dir($targetDir)) {
            @mkdir($targetDir, 0755, true);
        }
        if (!is_dir($targetDir) || !is_writable($targetDir)) {
            $targetDir = __DIR__ . '/encryption_keys';
            if (!is_dir($targetDir)) {
                @mkdir($targetDir, 0755, true);
            }
        }
        $resolved_key = $targetDir . '/freeitsm.key';
        if (!file_exists($resolved_key)) {
            try {
                @file_put_contents($resolved_key, bin2hex(random_bytes(32)));
            } catch (\Throwable $e) {}
        }
    }
    define('ENCRYPTION_KEY_PATH', $resolved_key);
}

// Behind a reverse proxy that terminates HTTPS (Cloudflare, Nginx, Traefik, AWS ALB)?
if (!defined('TRUST_PROXY_HTTPS')) {
    $proxyHttps = getenv('TRUST_PROXY_HTTPS');
    if ($proxyHttps !== false) {
        define('TRUST_PROXY_HTTPS', filter_var($proxyHttps, FILTER_VALIDATE_BOOLEAN));
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
        define('TRUST_PROXY_HTTPS', true);
    }
}

// Timezone
// Fallback timezone for bare date() calls. Datetimes are stored in UTC and
// converted per-user (Settings > Preferences); SLA uses its own calendar zone.
// Matches the app's seeded defaults (SLA calendars default to Europe/London).
date_default_timezone_set('Europe/London');

// 🔴 The database connection's own clock — dbConnectionOptions() — is NOT defined
// here any more. It lived in this file briefly (#1446) and that shipped GH #129:
// this file is a template you edit and keep, so upgrading brought the callers and
// left the definition behind, and every page returned HTTP 500. It now lives in
// includes/db.php, which upgrades with the product. Nothing the app must EXECUTE
// belongs in config.php — only values you choose.

// SSL Certificate Verification
// Single global switch for outbound HTTPS certificate verification. Leave this
// ON in production — turning it off means the app stops checking who it is
// talking to (Graph, mailboxes, AI providers, webhooks) and can be silently
// man-in-the-middled. It is only ever a stopgap for a service you fully control
// on your own network. There are no per-module SSL tick-boxes; this line governs
// everything. See workflow/help-ssl.php for the full explanation.
define('SSL_VERIFY_PEER', true);

// CA bundle used for verification (CURLOPT_CAINFO). Prefers a bundle configured
// in php.ini; on Windows falls back to the cacert.pem shipped in includes/ so a
// fresh WAMP install verifies out of the box. See includes/ssl.php.
require_once(__DIR__ . '/includes/ssl.php');
if (!defined('SSL_CA_BUNDLE')) {
    define('SSL_CA_BUNDLE', sslResolveCaBundle());
}

// Error reporting. Errors are always LOGGED, and never shown to visitors - a
// warning printed into a page names server paths, and before sign-in that is
// shown to anybody. This file shipped with display_errors on. Reported privately,
// October 2026. To see errors on a development box, add this to db_config.php
// (outside the repository, so it is never committed):
//     define('FREEITSM_DISPLAY_ERRORS', true);
error_reporting(E_ALL);
ini_set('log_errors', '1');
// The command line (cron, tests, scripts) shows them: its output goes only to
// whoever ran it, and a silent failing script is its own problem.
ini_set('display_errors', (PHP_SAPI === 'cli' || (defined('FREEITSM_DISPLAY_ERRORS') && FREEITSM_DISPLAY_ERRORS)) ? '1' : '0');

/**
 * BASE_URL — absolute URL path prefix for the app's deployment root.
 *
 * Examples:
 *   App served at http://localhost/freeitsm-app/ → BASE_URL = '/freeitsm-app/'
 *   App served at https://itsm.company.com/      → BASE_URL = '/'
 *
 * Used everywhere we build internal links so we don't have to fiddle with
 * $path_prefix or '../' on every page. Auto-detected from where the app sits
 * under the web server's DOCUMENT_ROOT - by includes/base_url.php, which ships
 * with the app, so nothing breaks if a copy of this file lacks the line below.
 *
 * To set it yourself (for example behind a proxy that serves the app under a
 * different path), uncomment and edit:
 */
// define('BASE_URL', '/helpdesk/');
require_once(__DIR__ . '/includes/base_url.php');
?>

<?php
/**
 * Module Colours - shared helper
 * Provides default and database-overridden module colours for dynamic CSS generation.
 * Included by waffle-menu.php and index.php.
 */

$defaultModuleColors = [
    'watchtower'     => ['#1e293b', '#0f172a'],
    'tickets'        => ['#0c5679', '#09415c'],
    'assets'         => ['#15803d', '#166534'],
    'knowledge'      => ['#7e57c2', '#5e35b1'],
    'changes'        => ['#0f766e', '#115e59'],
    // Problems uses a clear crimson — semantically "the thing that's gone wrong" and
    // distinct from its teal (changes) / orange (calendar) neighbours in the grid.
    'problems'       => ['#dc2626', '#b91c1c'],
    'calendar'       => ['#ea580c', '#c2410c'],
    'morning-checks' => ['#0891b2', '#0e7490'],
    'reporting'      => ['#c2410c', '#9a3412'],
    'software'       => ['#4f46e5', '#3730a3'],
    'forms'          => ['#0d9488', '#0f766e'],
    'contracts'      => ['#d97706', '#b45309'],
    // Domains: a deep lime-olive, distinct from Assets' green and Service
    // Status' emerald, and dark enough to carry white text in the header.
    'domains'        => ['#4d7c0f', '#3f6212'],
    // People (#153): a plum, apart from CMDB's pink and Tasks' violet.
    'people'         => ['#a21caf', '#86198f'],
    'starters'       => ['#a16207', '#854d0e'],   // golden brown - starters, movers and leavers
    // Files: a deep navy, the colour of a desktop at night - apart from Tickets'
    // petrol blue and LMS's royal blue.
    'files'          => ['#1e3a8a', '#172554'],
    'service-status' => ['#059669', '#047857'],
    'war-room'       => ['#e15b16', '#b8430b'],
    'wiki'           => ['#be123c', '#9f1239'],
    'lms'            => ['#2563eb', '#1d4ed8'],
    'process-mapper' => ['#6366f1', '#4f46e5'],
    'tasks'          => ['#7c3aed', '#6d28d9'],
    // Projects (3.2.0): coral to violet, a two-colour identity for the
    // most visual module, ending near Tasks' violet because projects sit on tasks.
    'projects'       => ['#f43f5e', '#7c3aed'],
    'cmdb'           => ['#be185d', '#9d174d'],
    'network-mapper' => ['#0284c7', '#0369a1'],
    // Workflows uses an amber-copper distinct from contracts' amber.
    'workflow'       => ['#d95d16', '#b4490c'],
    'system'         => ['#475569', '#334155'],
    'checklists'     => ['#0d9488', '#0f766e'],
];

/**
 * Every module's colour pair, the built-in defaults overridden by any module_color_* system
 * setting.
 *
 * Cached per request; if the database cannot be read the defaults are returned.
 */
function getModuleColors() {
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    global $defaultModuleColors;
    $colors = $defaultModuleColors;

    try {
        if (!function_exists('connectToDatabase')) {
            require_once __DIR__ . '/functions.php';
        }
        $conn = connectToDatabase();
        $stmt = $conn->prepare("SELECT setting_key, setting_value FROM system_settings WHERE setting_key LIKE 'module_color_%'");
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as $row) {
            $moduleKey = substr($row['setting_key'], strlen('module_color_'));
            $parts = explode(',', $row['setting_value']);
            if (count($parts) === 2 && isset($colors[$moduleKey])) {
                $colors[$moduleKey] = [trim($parts[0]), trim($parts[1])];
            }
        }
    } catch (Exception) {
        // Fall back to defaults if DB unavailable
    }

    $cached = $colors;
    return $cached;
}

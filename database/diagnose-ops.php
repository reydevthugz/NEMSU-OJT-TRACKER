<?php

declare(strict_types=1);

/**
 * CLI-only health check for the Phase 4 workflows. Prints PASS/FAIL lines and never writes data.
 *   php database/diagnose-ops.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/app/bootstrap.php';

$failures = 0;
$report = static function (bool $ok, string $label, string $hint = '') use (&$failures): void {
    if (!$ok) {
        ++$failures;
    }
    fwrite(STDOUT, ($ok ? '[PASS] ' : '[FAIL] ') . $label . ($ok || $hint === '' ? '' : "\n       -> " . $hint) . "\n");
};

$report(PHP_VERSION_ID >= 80300, 'PHP 8.3 or newer (found ' . PHP_VERSION . ')', 'Use Laragon with PHP 8.3.');
foreach (['pdo_mysql', 'fileinfo', 'mbstring'] as $extension) {
    $report(extension_loaded($extension), "PHP extension {$extension}", "Enable {$extension} in php.ini and restart Apache.");
}

$toBytes = static function (string $value): int {
    $unit = strtolower(substr(trim($value), -1));
    $number = (int) $value;

    return match ($unit) {
        'g' => $number * 1073741824,
        'm' => $number * 1048576,
        'k' => $number * 1024,
        default => $number,
    };
};
$report($toBytes((string) ini_get('upload_max_filesize')) >= 5242880, 'upload_max_filesize is at least 5M (is ' . ini_get('upload_max_filesize') . ')', 'Set upload_max_filesize = 8M in php.ini.');
$report($toBytes((string) ini_get('post_max_size')) >= 6291456, 'post_max_size is at least 6M (is ' . ini_get('post_max_size') . ')', 'Set post_max_size = 10M in php.ini.');

$uploads = dirname(__DIR__) . '/storage/uploads';
if (!is_dir($uploads)) {
    @mkdir($uploads, 0755, true);
}
$report(is_dir($uploads) && is_writable($uploads), 'storage/uploads exists and is writable', 'Create the folder and make sure the web server user can write to it.');

try {
    $db = database_connection();
    $report(true, 'Database connection');
} catch (Throwable) {
    $report(false, 'Database connection', 'Check .env credentials, that MySQL is running, and that the database exists.');
    exit(1);
}

$count = static fn (string $sql): int => (int) $db->query($sql)->fetchColumn();
$tableExists = static function (string $table) use ($db): bool {
    $statement = $db->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = :t');
    $statement->execute(['t' => $table]);

    return (int) $statement->fetchColumn() > 0;
};

$report($tableExists('placements'), 'Migration 001 applied (placements table)', 'Run: php database\\migrate.php');
$report($tableExists('adviser_students'), 'Migration 002 applied (adviser_students table)', 'Run: php database\\migrate.php');
if (!$tableExists('placements')) {
    exit(1);
}

$report($count('SELECT COUNT(*) FROM programs') > 0, 'At least one academic program', 'Run: php database\\seed_programs.php');
$report($count('SELECT COUNT(*) FROM requirement_types WHERE is_active = 1') > 0, 'At least one active requirement type', 'Run: php database\\seed_defaults.php, or add one in Admin > Requirement types.');
$report($count('SELECT COUNT(*) FROM skills') > 0, 'Skills catalog has entries', 'Run: php database\\seed_defaults.php, or add skills in Admin > Skills catalog.');
$report($count("SELECT COUNT(*) FROM users WHERE role = 'admin' AND status = 'active'") > 0, 'An active administrator exists', 'Run database\\provision-admin.ps1');
$report($count("SELECT COUNT(*) FROM users WHERE role = 'coordinator' AND status = 'active'") > 0, 'An active coordinator exists', 'Admin > User accounts > create a coordinator.');
$report($count("SELECT COUNT(*) FROM companies WHERE status = 'active'") > 0, 'An active company exists', 'Admin > Companies.');
$report($count("SELECT COUNT(*) FROM company_positions WHERE status = 'open' AND available_slots > 0") > 0, 'An open position with slots exists', 'Admin > Company positions.');
$report($count('SELECT COUNT(*) FROM company_supervisors') > 0, 'A supervisor is linked to a company', 'Admin > Company supervisors.');
$report($count('SELECT COUNT(*) FROM position_skills') > 0, 'At least one position lists required skills (improves matching)', 'Optional: add required skills to positions.');

fwrite(STDOUT, $failures === 0 ? "\nAll checks passed.\n" : "\n{$failures} check(s) failed. Fix the items marked FAIL, then rerun.\n");
exit($failures === 0 ? 0 : 1);

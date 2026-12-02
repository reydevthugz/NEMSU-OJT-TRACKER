<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/models/OperationsModel.php';
require_once dirname(__DIR__) . '/app/controllers/OperationsController.php';

$checks = 0;

function phase4_check(bool $condition, string $message): void
{
    global $checks;
    if (!$condition) {
        throw new RuntimeException($message);
    }

    $checks++;
}

$db = new PDO('sqlite::memory:', null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$db->exec(
    "CREATE TABLE users (
        id INTEGER PRIMARY KEY,
        name TEXT NOT NULL,
        status TEXT NOT NULL
    );
    CREATE TABLE student_profiles (
        id INTEGER PRIMARY KEY,
        user_id INTEGER NOT NULL
    );
    CREATE TABLE companies (
        id INTEGER PRIMARY KEY,
        name TEXT NOT NULL,
        status TEXT NOT NULL
    );
    CREATE TABLE company_positions (
        id INTEGER PRIMARY KEY,
        company_id INTEGER NOT NULL,
        title TEXT NOT NULL,
        available_slots INTEGER NOT NULL,
        status TEXT NOT NULL
    );
    CREATE TABLE placements (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        student_profile_id INTEGER NOT NULL,
        position_id INTEGER NOT NULL,
        assigned_by INTEGER NOT NULL,
        required_hours INTEGER NOT NULL,
        start_date TEXT,
        end_date TEXT,
        status TEXT NOT NULL
    );
    CREATE TABLE notifications (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        title TEXT NOT NULL,
        message TEXT NOT NULL
    );
    CREATE TABLE attendance_records (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        placement_id INTEGER NOT NULL,
        attendance_date TEXT NOT NULL,
        time_in TEXT,
        time_out TEXT,
        total_hours REAL NOT NULL DEFAULT 0,
        status TEXT NOT NULL,
        UNIQUE (placement_id, attendance_date)
    );
    CREATE TABLE placement_status_history (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        placement_id INTEGER NOT NULL,
        previous_status TEXT,
        new_status TEXT NOT NULL,
        actor_user_id INTEGER NOT NULL
    )"
);
$db->exec(
    "INSERT INTO users (id, name, status) VALUES
        (1, 'Student One', 'active'),
        (2, 'Student Two', 'active'),
        (3, 'Coordinator', 'active');
     INSERT INTO student_profiles (id, user_id) VALUES (1, 1), (2, 2);
     INSERT INTO companies (id, name, status) VALUES (1, 'Test Company', 'active');
     INSERT INTO company_positions (id, company_id, title, available_slots, status) VALUES
        (1, 1, 'Position One', 1, 'open'),
        (2, 1, 'Position Two', 1, 'open')"
);

$model = new OperationsModel($db);
$placementId = $model->createPlacement(1, 1, 3, 8);
phase4_check($placementId > 0, 'A coordinator should be able to create a pending placement.');
phase4_check(
    $db->query('SELECT status FROM placements WHERE id = ' . $placementId)->fetchColumn() === 'pending',
    'A new placement must remain pending until coordinator approval.'
);
$duplicatePlacementRejected = false;
try {
    $model->createPlacement(1, 2, 3, 8);
} catch (DomainException) {
    $duplicatePlacementRejected = true;
}
phase4_check($duplicatePlacementRejected, 'A student must not receive a second open placement.');

$capacityRejected = false;
try {
    $model->createPlacement(2, 1, 3, 8);
} catch (DomainException) {
    $capacityRejected = true;
}
phase4_check($capacityRejected, 'A position must not exceed its available slot capacity.');

$db->exec(
    "UPDATE placements SET status = 'active', start_date = '2026-01-01' WHERE id = " . $placementId
);
$db->prepare(
    'INSERT INTO attendance_records (placement_id, attendance_date, time_in, time_out, total_hours, status)
     VALUES (:placement, :date, :time_in, :time_out, :hours, :status)'
)->execute([
    'placement' => $placementId,
    'date' => '2026-01-02',
    'time_in' => '08:00:00',
    'time_out' => '16:00:00',
    'hours' => 8,
    'status' => 'pending',
]);
phase4_check($model->verifiedHours($placementId) === 0.0, 'Pending attendance must not count as verified OJT hours.');
$db->exec("UPDATE attendance_records SET status = 'verified' WHERE placement_id = " . $placementId);
phase4_check($model->verifiedHours($placementId) === 8.0, 'Only verified attendance hours should count.');

$csvMethod = new ReflectionMethod(OperationsController::class, 'safeCsvCell');
$csvMethod->setAccessible(true);
$safeCsvCell = static fn (mixed $value): string => $csvMethod->invoke(null, $value);
foreach (['=1+1', '  =1+1', "\t=1+1", "\n@SUM(A1:A2)", '＝1+1'] as $formula) {
    phase4_check(
        str_starts_with($safeCsvCell($formula), "'"),
        'CSV formula-like values must be prefixed, including values preceded by whitespace or controls.'
    );
}
phase4_check($safeCsvCell('Student name') === 'Student name', 'Ordinary CSV text must remain unchanged.');

echo 'Phase 4 focused operation checks passed: ' . $checks . PHP_EOL;

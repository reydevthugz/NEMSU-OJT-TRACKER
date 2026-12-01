<?php

declare(strict_types=1);

/**
 * CLI-only. Seeds starter reference data so the system is usable immediately:
 *   - common OJT requirement types
 *   - a starter skills catalog
 * Safe to run repeatedly (existing names are left unchanged).
 *
 * Optional demo data for trying every role end to end:
 *   php database/seed_defaults.php --demo
 * creates one coordinator, adviser, and supervisor account (random password,
 * printed once), a demo company, and a demo position. Do NOT use --demo in
 * production.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/app/bootstrap.php';

$demo = in_array('--demo', $argv, true);

try {
    $db = database_connection();

    $requirements = [
        ['Resume / Curriculum Vitae', 'Updated resume with a recent photo.'],
        ['Application Letter', 'Signed letter addressed to the company.'],
        ['Certificate of Registration (COR)', 'Current-semester certificate of registration.'],
        ['Parent / Guardian Consent', 'Signed consent for off-campus training.'],
        ['Medical Certificate', 'Certificate of fitness issued by a licensed physician.'],
        ['Memorandum of Agreement (MOA)', 'Signed agreement between the student, school, and company.'],
    ];
    $insertRequirement = $db->prepare(
        'INSERT INTO requirement_types (name, description, is_active) VALUES (:name, :description, 1)
         ON DUPLICATE KEY UPDATE name = name'
    );
    foreach ($requirements as [$name, $description]) {
        $insertRequirement->execute(['name' => $name, 'description' => $description]);
    }

    $skills = [
        'PHP', 'JavaScript', 'HTML & CSS', 'MySQL / Databases', 'Python', 'Java', 'C# / .NET',
        'Mobile App Development', 'Networking', 'Technical Support', 'UI/UX Design',
        'Project Management', 'Communication', 'Data Analysis',
    ];
    $insertSkill = $db->prepare('INSERT INTO skills (name) VALUES (:name) ON DUPLICATE KEY UPDATE name = name');
    foreach ($skills as $name) {
        $insertSkill->execute(['name' => $name]);
    }
    fwrite(STDOUT, sprintf("Seeded %d requirement types and %d skills (existing rows untouched).\n", count($requirements), count($skills)));

    if (!$demo) {
        exit(0);
    }

    $password = bin2hex(random_bytes(6));
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $accounts = [
        ['Demo Coordinator', 'coordinator@demo.test', 'coordinator'],
        ['Demo Adviser', 'adviser@demo.test', 'adviser'],
        ['Demo Supervisor', 'supervisor@demo.test', 'supervisor'],
    ];
    $findUser = $db->prepare('SELECT id FROM users WHERE email = :email');
    $insertUser = $db->prepare(
        "INSERT INTO users (name, email, password, role, status) VALUES (:name, :email, :password, :role, 'active')"
    );
    $created = [];
    $ids = [];
    foreach ($accounts as [$name, $email, $role]) {
        $findUser->execute(['email' => $email]);
        $existing = $findUser->fetchColumn();
        if ($existing !== false) {
            $ids[$role] = (int) $existing;
            continue;
        }
        $insertUser->execute(['name' => $name, 'email' => $email, 'password' => $hash, 'role' => $role]);
        $ids[$role] = (int) $db->lastInsertId();
        $created[] = $email;
    }

    $db->prepare(
        "INSERT INTO companies (name, address, contact_name, contact_email, status)
         VALUES ('Demo Tech Solutions', 'Tandag City, Surigao del Sur', 'Demo Supervisor', 'supervisor@demo.test', 'active')
         ON DUPLICATE KEY UPDATE name = name"
    )->execute();
    $companyId = (int) $db->query("SELECT id FROM companies WHERE name = 'Demo Tech Solutions'")->fetchColumn();

    $db->prepare('INSERT IGNORE INTO company_supervisors (company_id, supervisor_user_id) VALUES (:company, :user)')
        ->execute(['company' => $companyId, 'user' => $ids['supervisor']]);

    $positionId = $db->prepare("SELECT id FROM company_positions WHERE company_id = :company AND title = 'Junior Web Developer'");
    $positionId->execute(['company' => $companyId]);
    $positionId = $positionId->fetchColumn();
    if ($positionId === false) {
        $db->prepare(
            "INSERT INTO company_positions (company_id, title, description, available_slots, status)
             VALUES (:company, 'Junior Web Developer', 'Build and maintain internal web tools.', 3, 'open')"
        )->execute(['company' => $companyId]);
        $positionId = (int) $db->lastInsertId();
        $linkSkill = $db->prepare(
            'INSERT IGNORE INTO position_skills (position_id, skill_id, is_required)
             SELECT :position, id, 1 FROM skills WHERE name = :name'
        );
        foreach (['PHP', 'MySQL / Databases', 'HTML & CSS'] as $skillName) {
            $linkSkill->execute(['position' => $positionId, 'name' => $skillName]);
        }
    }

    if ($created !== []) {
        fwrite(STDOUT, "Demo accounts created. Password for all of them: {$password}\n");
        foreach ($created as $email) {
            fwrite(STDOUT, "  - {$email}\n");
        }
    } else {
        fwrite(STDOUT, "Demo accounts already exist; passwords unchanged.\n");
    }
    fwrite(STDOUT, "Demo company 'Demo Tech Solutions' with position 'Junior Web Developer' is ready.\n");
} catch (Throwable $exception) {
    error_log('Default seeding failed.');
    fwrite(STDERR, "Seeding failed. Check that migrations have been applied and the .env database settings are correct.\n");
    exit(1);
}

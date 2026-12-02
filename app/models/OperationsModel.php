<?php

declare(strict_types=1);

/**
 * Phase 4 operational workflows: student self-service, requirement review,
 * placement matching/approval, attendance, evaluations, adviser assignment,
 * notifications, and reports. All queries use prepared statements.
 */
final class OperationsModel
{
    public const OPEN_PLACEMENT_STATUSES = ['pending', 'approved', 'active'];

    public function __construct(private PDO $db)
    {
    }

    // ------------------------------------------------------------------
    // Notifications
    // ------------------------------------------------------------------

    public function notify(int $userId, string $title, string $message): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO notifications (user_id, title, message) VALUES (:user_id, :title, :message)'
        );
        $statement->execute([
            'user_id' => $userId,
            'title' => mb_substr($title, 0, 180),
            'message' => $message,
        ]);
    }

    public function notifyMany(array $userIds, string $title, string $message): void
    {
        foreach (array_unique(array_map('intval', $userIds)) as $userId) {
            if ($userId > 0) {
                $this->notify($userId, $title, $message);
            }
        }
    }

    public function userIdsByRole(string $role): array
    {
        $statement = $this->db->prepare("SELECT id FROM users WHERE role = :role AND status = 'active'");
        $statement->execute(['role' => $role]);

        return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
    }

    public function supervisorIdsForPosition(int $positionId): array
    {
        $statement = $this->db->prepare(
            "SELECT company_supervisors.supervisor_user_id
             FROM company_positions
             INNER JOIN company_supervisors ON company_supervisors.company_id = company_positions.company_id
             INNER JOIN users ON users.id = company_supervisors.supervisor_user_id AND users.status = 'active'
             WHERE company_positions.id = :position_id"
        );
        $statement->execute(['position_id' => $positionId]);

        return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
    }

    public function supervisorIdsForPlacement(int $placementId): array
    {
        $statement = $this->db->prepare('SELECT position_id FROM placements WHERE id = :id');
        $statement->execute(['id' => $placementId]);
        $positionId = $statement->fetchColumn();

        return $positionId === false ? [] : $this->supervisorIdsForPosition((int) $positionId);
    }

    public function notifications(int $userId, int $limit = 100): array
    {
        $statement = $this->db->prepare(
            'SELECT id, title, message, read_at, created_at FROM notifications
             WHERE user_id = :user_id ORDER BY created_at DESC, id DESC LIMIT ' . max(1, min(500, $limit))
        );
        $statement->execute(['user_id' => $userId]);

        return $statement->fetchAll();
    }

    public function unreadNotificationCount(int $userId): int
    {
        $statement = $this->db->prepare(
            'SELECT COUNT(*) FROM notifications WHERE user_id = :user_id AND read_at IS NULL'
        );
        $statement->execute(['user_id' => $userId]);

        return (int) $statement->fetchColumn();
    }

    public function markNotificationsRead(int $userId): void
    {
        $statement = $this->db->prepare(
            'UPDATE notifications SET read_at = CURRENT_TIMESTAMP WHERE user_id = :user_id AND read_at IS NULL'
        );
        $statement->execute(['user_id' => $userId]);
    }

    // ------------------------------------------------------------------
    // Student profile, skills, preferences
    // ------------------------------------------------------------------

    public function studentProfileByUser(int $userId): ?array
    {
        $statement = $this->db->prepare(
            'SELECT sp.id, sp.user_id, sp.student_number, sp.year_level, sp.preferred_location,
                    users.name, users.email, programs.code AS program_code, programs.name AS program_name
             FROM student_profiles sp
             INNER JOIN users ON users.id = sp.user_id
             INNER JOIN programs ON programs.id = sp.program_id
             WHERE sp.user_id = :user_id LIMIT 1'
        );
        $statement->execute(['user_id' => $userId]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public function studentProfileById(int $profileId): ?array
    {
        $statement = $this->db->prepare(
            'SELECT sp.id, sp.user_id, sp.student_number, sp.year_level, sp.preferred_location,
                    users.name, users.email, programs.code AS program_code, programs.name AS program_name
             FROM student_profiles sp
             INNER JOIN users ON users.id = sp.user_id
             INNER JOIN programs ON programs.id = sp.program_id
             WHERE sp.id = :id LIMIT 1'
        );
        $statement->execute(['id' => $profileId]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public function updateStudentProfile(int $profileId, int $userId, string $name, int $yearLevel, ?string $location): void
    {
        $this->db->beginTransaction();
        try {
            $user = $this->db->prepare('UPDATE users SET name = :name WHERE id = :id');
            $user->execute(['name' => $name, 'id' => $userId]);
            $profile = $this->db->prepare(
                'UPDATE student_profiles SET year_level = :year_level, preferred_location = :location WHERE id = :id'
            );
            $profile->execute(['year_level' => $yearLevel, 'location' => $location, 'id' => $profileId]);
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function skillCatalog(): array
    {
        return $this->db->query('SELECT id, name, description FROM skills ORDER BY name')->fetchAll();
    }

    public function skillExists(int $skillId): bool
    {
        $statement = $this->db->prepare('SELECT 1 FROM skills WHERE id = :id');
        $statement->execute(['id' => $skillId]);

        return $statement->fetchColumn() !== false;
    }

    public function studentSkills(int $profileId): array
    {
        $statement = $this->db->prepare(
            'SELECT student_skills.skill_id, skills.name AS skill, student_skills.proficiency
             FROM student_skills INNER JOIN skills ON skills.id = student_skills.skill_id
             WHERE student_skills.student_profile_id = :profile_id ORDER BY skills.name'
        );
        $statement->execute(['profile_id' => $profileId]);

        return $statement->fetchAll();
    }

    public function saveStudentSkill(int $profileId, int $skillId, ?int $proficiency): void
    {
        $existing = $this->db->prepare(
            'SELECT id FROM student_skills WHERE student_profile_id = :profile_id AND skill_id = :skill_id'
        );
        $existing->execute(['profile_id' => $profileId, 'skill_id' => $skillId]);
        $id = $existing->fetchColumn();

        if ($id === false) {
            $statement = $this->db->prepare(
                'INSERT INTO student_skills (student_profile_id, skill_id, proficiency)
                 VALUES (:profile_id, :skill_id, :proficiency)'
            );
            $statement->execute(['profile_id' => $profileId, 'skill_id' => $skillId, 'proficiency' => $proficiency]);

            return;
        }
        $statement = $this->db->prepare('UPDATE student_skills SET proficiency = :proficiency WHERE id = :id');
        $statement->execute(['proficiency' => $proficiency, 'id' => (int) $id]);
    }

    public function removeStudentSkill(int $profileId, int $skillId): void
    {
        $statement = $this->db->prepare(
            'DELETE FROM student_skills WHERE student_profile_id = :profile_id AND skill_id = :skill_id'
        );
        $statement->execute(['profile_id' => $profileId, 'skill_id' => $skillId]);
    }

    /** Open positions at active companies, with remaining capacity. */
    public function openPositions(): array
    {
        $statement = $this->db->query(
            "SELECT cp.id, cp.title, cp.description, cp.available_slots, companies.id AS company_id,
                    companies.name AS company_name, companies.address,
                    (SELECT COUNT(*) FROM placements p
                      WHERE p.position_id = cp.id AND p.status IN ('pending','approved','active')) AS committed
             FROM company_positions cp
             INNER JOIN companies ON companies.id = cp.company_id AND companies.status = 'active'
             WHERE cp.status = 'open'
             ORDER BY companies.name, cp.title"
        );
        $rows = $statement->fetchAll();
        foreach ($rows as &$row) {
            $row['remaining'] = max(0, (int) $row['available_slots'] - (int) $row['committed']);
        }
        unset($row);

        return $rows;
    }

    public function studentPreferences(int $profileId): array
    {
        $statement = $this->db->prepare(
            "SELECT sp.id, sp.priority, sp.status, companies.name AS company_name,
                    company_positions.title AS position_title
             FROM student_preferences sp
             LEFT JOIN companies ON companies.id = sp.company_id
             LEFT JOIN company_positions ON company_positions.id = sp.position_id
             WHERE sp.student_profile_id = :profile_id AND sp.status = 'active'
             ORDER BY sp.priority"
        );
        $statement->execute(['profile_id' => $profileId]);

        return $statement->fetchAll();
    }

    public function addPreference(int $profileId, ?int $companyId, ?int $positionId): void
    {
        if ($positionId !== null) {
            $statement = $this->db->prepare(
                "SELECT cp.company_id FROM company_positions cp
                 INNER JOIN companies ON companies.id = cp.company_id AND companies.status = 'active'
                 WHERE cp.id = :id AND cp.status = 'open'"
            );
            $statement->execute(['id' => $positionId]);
            $derived = $statement->fetchColumn();
            if ($derived === false) {
                throw new DomainException('Choose an open position at an active company.');
            }
            $companyId = (int) $derived;
        } elseif ($companyId !== null) {
            $statement = $this->db->prepare("SELECT 1 FROM companies WHERE id = :id AND status = 'active'");
            $statement->execute(['id' => $companyId]);
            if ($statement->fetchColumn() === false) {
                throw new DomainException('Choose an active company.');
            }
        } else {
            throw new DomainException('Choose a company or a position.');
        }

        if ($positionId !== null) {
            $duplicate = $this->db->prepare(
                "SELECT 1 FROM student_preferences
                 WHERE student_profile_id = :profile_id AND status = 'active' AND position_id = :position_id"
            );
            $duplicate->execute(['profile_id' => $profileId, 'position_id' => $positionId]);
        } else {
            $duplicate = $this->db->prepare(
                "SELECT 1 FROM student_preferences
                 WHERE student_profile_id = :profile_id AND status = 'active'
                   AND position_id IS NULL AND company_id = :company_id"
            );
            $duplicate->execute(['profile_id' => $profileId, 'company_id' => $companyId]);
        }
        if ($duplicate->fetchColumn() !== false) {
            throw new DomainException('That preference is already on your list.');
        }

        $used = $this->db->prepare('SELECT priority FROM student_preferences WHERE student_profile_id = :profile_id');
        $used->execute(['profile_id' => $profileId]);
        $taken = array_map('intval', $used->fetchAll(PDO::FETCH_COLUMN));
        $priority = null;
        for ($candidate = 1; $candidate <= 10; $candidate++) {
            if (!in_array($candidate, $taken, true)) {
                $priority = $candidate;
                break;
            }
        }
        if ($priority === null) {
            throw new DomainException('You can list at most 10 preferences. Remove one first.');
        }

        $insert = $this->db->prepare(
            'INSERT INTO student_preferences (student_profile_id, company_id, position_id, priority)
             VALUES (:profile_id, :company_id, :position_id, :priority)'
        );
        $insert->execute([
            'profile_id' => $profileId,
            'company_id' => $companyId,
            'position_id' => $positionId,
            'priority' => $priority,
        ]);
    }

    public function removePreference(int $profileId, int $preferenceId): void
    {
        $statement = $this->db->prepare(
            'DELETE FROM student_preferences WHERE id = :id AND student_profile_id = :profile_id'
        );
        $statement->execute(['id' => $preferenceId, 'profile_id' => $profileId]);
    }

    // ------------------------------------------------------------------
    // Requirements
    // ------------------------------------------------------------------

    /** Every active requirement type with the student's latest submission (if any). */
    public function requirementOverview(int $profileId): array
    {
        $types = $this->db->query(
            'SELECT id, name, description FROM requirement_types WHERE is_active = 1 ORDER BY name'
        )->fetchAll();

        $statement = $this->db->prepare(
            'SELECT rs.id, rs.requirement_type_id, rs.status, rs.remarks, rs.file_path,
                    rs.submitted_at, rs.reviewed_at
             FROM requirement_submissions rs
             WHERE rs.student_profile_id = :profile_id
             ORDER BY rs.id DESC'
        );
        $statement->execute(['profile_id' => $profileId]);
        $latest = [];
        foreach ($statement->fetchAll() as $row) {
            $typeId = (int) $row['requirement_type_id'];
            if (!isset($latest[$typeId])) {
                $latest[$typeId] = $row;
            }
        }
        foreach ($types as &$type) {
            $type['submission'] = $latest[(int) $type['id']] ?? null;
            $status = $type['submission']['status'] ?? null;
            $type['can_submit'] = $status === null || $status === 'rejected';
        }
        unset($type);

        return $types;
    }

    public function activeRequirementType(int $typeId): ?array
    {
        $statement = $this->db->prepare('SELECT id, name FROM requirement_types WHERE id = :id AND is_active = 1');
        $statement->execute(['id' => $typeId]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public function latestSubmissionStatus(int $profileId, int $typeId): ?string
    {
        $statement = $this->db->prepare(
            'SELECT status FROM requirement_submissions
             WHERE student_profile_id = :profile_id AND requirement_type_id = :type_id
             ORDER BY id DESC LIMIT 1'
        );
        $statement->execute(['profile_id' => $profileId, 'type_id' => $typeId]);
        $status = $statement->fetchColumn();

        return $status === false ? null : (string) $status;
    }

    public function createSubmission(int $profileId, int $typeId, string $storedPath): int
    {
        $statement = $this->db->prepare(
            "INSERT INTO requirement_submissions (student_profile_id, requirement_type_id, file_path, status)
             VALUES (:profile_id, :type_id, :file_path, 'submitted')"
        );
        $statement->execute(['profile_id' => $profileId, 'type_id' => $typeId, 'file_path' => $storedPath]);

        return (int) $this->db->lastInsertId();
    }

    public function submissionDetails(int $submissionId): ?array
    {
        $statement = $this->db->prepare(
            'SELECT rs.id, rs.student_profile_id, rs.requirement_type_id, rs.file_path, rs.status,
                    rs.remarks, rs.submitted_at, rs.reviewed_at, sp.user_id AS student_user_id,
                    sp.student_number, users.name AS student_name, requirement_types.name AS requirement
             FROM requirement_submissions rs
             INNER JOIN student_profiles sp ON sp.id = rs.student_profile_id
             INNER JOIN users ON users.id = sp.user_id
             INNER JOIN requirement_types ON requirement_types.id = rs.requirement_type_id
             WHERE rs.id = :id LIMIT 1'
        );
        $statement->execute(['id' => $submissionId]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public function reviewQueue(string $status): array
    {
        $where = $status === 'all' ? '' : ($status === 'waiting'
            ? "WHERE rs.status IN ('submitted','pending')"
            : 'WHERE rs.status = :status');
        $statement = $this->db->prepare(
            "SELECT rs.id, rs.status, rs.remarks, rs.submitted_at, rs.reviewed_at, rs.file_path,
                    users.name AS student_name, sp.student_number, requirement_types.name AS requirement
             FROM requirement_submissions rs
             INNER JOIN student_profiles sp ON sp.id = rs.student_profile_id
             INNER JOIN users ON users.id = sp.user_id
             INNER JOIN requirement_types ON requirement_types.id = rs.requirement_type_id
             $where
             ORDER BY rs.submitted_at DESC, rs.id DESC LIMIT 300"
        );
        $statement->execute(in_array($status, ['approved', 'rejected', 'submitted', 'pending'], true) ? ['status' => $status] : []);

        return $statement->fetchAll();
    }

    public function reviewSubmission(int $submissionId, int $reviewerId, string $status, ?string $remarks): void
    {
        $statement = $this->db->prepare(
            "UPDATE requirement_submissions
             SET status = :status, reviewed_by = :reviewer, remarks = :remarks, reviewed_at = CURRENT_TIMESTAMP
             WHERE id = :id AND status IN ('submitted','pending','approved','rejected')"
        );
        $statement->execute([
            'status' => $status,
            'reviewer' => $reviewerId,
            'remarks' => $remarks,
            'id' => $submissionId,
        ]);
    }

    public function studentRequirementSummary(int $profileId): array
    {
        $required = (int) $this->db->query('SELECT COUNT(*) FROM requirement_types WHERE is_active = 1')->fetchColumn();
        $statement = $this->db->prepare(
            "SELECT COUNT(DISTINCT rs.requirement_type_id)
             FROM requirement_submissions rs
             INNER JOIN requirement_types rt ON rt.id = rs.requirement_type_id AND rt.is_active = 1
             WHERE rs.student_profile_id = :profile_id AND rs.status = 'approved'"
        );
        $statement->execute(['profile_id' => $profileId]);

        return ['required' => $required, 'approved' => (int) $statement->fetchColumn()];
    }

    // ------------------------------------------------------------------
    // Students (coordinator / adviser views)
    // ------------------------------------------------------------------

    public function students(string $search, ?int $adviserUserId = null): array
    {
        $sql = "SELECT sp.id, sp.student_number, sp.year_level, users.name, users.email,
                       programs.code AS program_code,
                       adviser.name AS adviser_name, ads.adviser_user_id,
                       (SELECT p.status FROM placements p WHERE p.student_profile_id = sp.id
                         ORDER BY p.id DESC LIMIT 1) AS placement_status,
                       (SELECT COUNT(DISTINCT rs.requirement_type_id) FROM requirement_submissions rs
                         INNER JOIN requirement_types rt ON rt.id = rs.requirement_type_id AND rt.is_active = 1
                         WHERE rs.student_profile_id = sp.id AND rs.status = 'approved') AS approved_requirements,
                       (SELECT COALESCE(SUM(a.total_hours), 0) FROM attendance_records a
                         INNER JOIN placements p ON p.id = a.placement_id
                         WHERE p.student_profile_id = sp.id AND a.status = 'verified') AS verified_hours
                FROM student_profiles sp
                INNER JOIN users ON users.id = sp.user_id
                INNER JOIN programs ON programs.id = sp.program_id
                LEFT JOIN adviser_students ads ON ads.student_profile_id = sp.id
                LEFT JOIN users adviser ON adviser.id = ads.adviser_user_id
                WHERE 1 = 1";
        $parameters = [];
        if ($adviserUserId !== null) {
            $sql .= ' AND ads.adviser_user_id = :adviser';
            $parameters['adviser'] = $adviserUserId;
        }
        if ($search !== '') {
            $sql .= ' AND (users.name LIKE :search OR sp.student_number LIKE :search2 OR users.email LIKE :search3)';
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $parameters['search'] = $like;
            $parameters['search2'] = $like;
            $parameters['search3'] = $like;
        }
        $sql .= ' ORDER BY users.name LIMIT 300';
        $statement = $this->db->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchAll();
    }

    public function adviserOwnsStudent(int $adviserUserId, int $profileId): bool
    {
        $statement = $this->db->prepare(
            'SELECT 1 FROM adviser_students WHERE adviser_user_id = :adviser AND student_profile_id = :profile'
        );
        $statement->execute(['adviser' => $adviserUserId, 'profile' => $profileId]);

        return $statement->fetchColumn() !== false;
    }

    public function activeAdvisers(): array
    {
        return $this->db->query(
            "SELECT id, name, email FROM users WHERE role = 'adviser' AND status = 'active' ORDER BY name"
        )->fetchAll();
    }

    public function assignAdviser(int $profileId, ?int $adviserUserId, int $assignedBy): void
    {
        if ($adviserUserId === null) {
            $statement = $this->db->prepare('DELETE FROM adviser_students WHERE student_profile_id = :profile');
            $statement->execute(['profile' => $profileId]);

            return;
        }
        $check = $this->db->prepare("SELECT 1 FROM users WHERE id = :id AND role = 'adviser' AND status = 'active'");
        $check->execute(['id' => $adviserUserId]);
        if ($check->fetchColumn() === false) {
            throw new DomainException('Choose an active adviser account.');
        }
        $existing = $this->db->prepare('SELECT id FROM adviser_students WHERE student_profile_id = :profile');
        $existing->execute(['profile' => $profileId]);
        $id = $existing->fetchColumn();
        if ($id === false) {
            $insert = $this->db->prepare(
                'INSERT INTO adviser_students (adviser_user_id, student_profile_id, assigned_by)
                 VALUES (:adviser, :profile, :assigned_by)'
            );
            $insert->execute(['adviser' => $adviserUserId, 'profile' => $profileId, 'assigned_by' => $assignedBy]);
        } else {
            $update = $this->db->prepare(
                'UPDATE adviser_students SET adviser_user_id = :adviser, assigned_by = :assigned_by WHERE id = :id'
            );
            $update->execute(['adviser' => $adviserUserId, 'assigned_by' => $assignedBy, 'id' => (int) $id]);
        }
    }

    public function studentPlacements(int $profileId): array
    {
        $statement = $this->db->prepare(
            'SELECT p.id, p.status, p.required_hours, p.start_date, p.end_date,
                    companies.name AS company_name, cp.title AS position_title,
                    COALESCE((SELECT SUM(a.total_hours) FROM attendance_records a
                               WHERE a.placement_id = p.id AND a.status = \'verified\'), 0) AS verified_hours
             FROM placements p
             INNER JOIN company_positions cp ON cp.id = p.position_id
             INNER JOIN companies ON companies.id = cp.company_id
             WHERE p.student_profile_id = :profile_id
             ORDER BY p.id DESC'
        );
        $statement->execute(['profile_id' => $profileId]);

        return $statement->fetchAll();
    }

    public function studentSubmissions(int $profileId): array
    {
        $statement = $this->db->prepare(
            'SELECT rs.id, rs.status, rs.remarks, rs.submitted_at, requirement_types.name AS requirement
             FROM requirement_submissions rs
             INNER JOIN requirement_types ON requirement_types.id = rs.requirement_type_id
             WHERE rs.student_profile_id = :profile_id ORDER BY rs.id DESC'
        );
        $statement->execute(['profile_id' => $profileId]);

        return $statement->fetchAll();
    }

    // ------------------------------------------------------------------
    // Placements: matching, assignment, lifecycle
    // ------------------------------------------------------------------

    /**
     * Rank open positions for a student: required-skill coverage (primary),
     * student preference rank (bonus), preferred-location text match (bonus).
     */
    public function matchingPositions(int $profileId): array
    {
        $profile = $this->studentProfileById($profileId);
        $skillIds = array_map(static fn (array $row): int => (int) $row['skill_id'], $this->studentSkills($profileId));
        $preferenceByPosition = [];
        $preferenceByCompany = [];
        $statement = $this->db->prepare(
            "SELECT priority, company_id, position_id FROM student_preferences
             WHERE student_profile_id = :profile_id AND status = 'active'"
        );
        $statement->execute(['profile_id' => $profileId]);
        foreach ($statement->fetchAll() as $row) {
            if ($row['position_id'] !== null) {
                $preferenceByPosition[(int) $row['position_id']] = (int) $row['priority'];
            } elseif ($row['company_id'] !== null) {
                $preferenceByCompany[(int) $row['company_id']] = (int) $row['priority'];
            }
        }

        $requiredStatement = $this->db->query(
            'SELECT position_id, skill_id FROM position_skills WHERE is_required = 1'
        );
        $requiredByPosition = [];
        foreach ($requiredStatement->fetchAll() as $row) {
            $requiredByPosition[(int) $row['position_id']][] = (int) $row['skill_id'];
        }

        $location = strtolower(trim((string) ($profile['preferred_location'] ?? '')));
        $results = [];
        foreach ($this->openPositions() as $position) {
            if ((int) $position['remaining'] < 1) {
                continue;
            }
            $positionId = (int) $position['id'];
            $required = $requiredByPosition[$positionId] ?? [];
            $matched = count(array_intersect($required, $skillIds));
            $score = $required === [] ? 50 : (int) round(100 * $matched / count($required));
            $rank = $preferenceByPosition[$positionId] ?? $preferenceByCompany[(int) $position['company_id']] ?? null;
            $bonus = 0;
            if ($rank !== null) {
                $bonus += 30 - ($rank - 1) * 2;
            }
            if ($location !== '' && str_contains(strtolower((string) ($position['address'] ?? '')), $location)) {
                $bonus += 10;
            }
            $position['required_total'] = count($required);
            $position['required_matched'] = $matched;
            $position['skill_score'] = $score;
            $position['preference_rank'] = $rank;
            $position['score'] = $score + $bonus;
            $results[] = $position;
        }
        usort($results, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        return array_slice($results, 0, 25);
    }

    public function openPlacementForStudent(int $profileId): ?array
    {
        $statement = $this->db->prepare(
            "SELECT id, status FROM placements
             WHERE student_profile_id = :profile_id AND status IN ('pending','approved','active')
             ORDER BY id DESC LIMIT 1"
        );
        $statement->execute(['profile_id' => $profileId]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public function createPlacement(int $profileId, int $positionId, int $assignedBy, int $requiredHours): int
    {
        $this->db->beginTransaction();
        try {
            $lock = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
            $studentStatement = $this->db->prepare(
                'SELECT id FROM student_profiles WHERE id = :id' . $lock
            );
            $studentStatement->execute(['id' => $profileId]);
            if ($studentStatement->fetch() === false) {
                throw new DomainException('That student profile no longer exists.');
            }

            $position = $this->db->prepare(
                "SELECT cp.id, cp.available_slots, cp.status, companies.status AS company_status
                 FROM company_positions cp INNER JOIN companies ON companies.id = cp.company_id
                 WHERE cp.id = :id" . $lock
            );
            $position->execute(['id' => $positionId]);
            $row = $position->fetch();
            if ($row === false || $row['status'] !== 'open' || $row['company_status'] !== 'active') {
                throw new DomainException('The selected position is not open at an active company.');
            }
            $committed = $this->db->prepare(
                "SELECT COUNT(*) FROM placements
                 WHERE position_id = :id AND status IN ('pending','approved','active')"
            );
            $committed->execute(['id' => $positionId]);
            if ((int) $committed->fetchColumn() >= (int) $row['available_slots']) {
                throw new DomainException('That position has no remaining slots.');
            }
            if ($this->openPlacementForStudent($profileId) !== null) {
                throw new DomainException('This student already has a pending, approved, or active placement.');
            }
            $insert = $this->db->prepare(
                "INSERT INTO placements (student_profile_id, position_id, assigned_by, required_hours, status)
                 VALUES (:profile_id, :position_id, :assigned_by, :hours, 'pending')"
            );
            $insert->execute([
                'profile_id' => $profileId,
                'position_id' => $positionId,
                'assigned_by' => $assignedBy,
                'hours' => $requiredHours,
            ]);
            $id = (int) $this->db->lastInsertId();
            $this->db->commit();

            return $id;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function placementDetails(int $placementId): ?array
    {
        $statement = $this->db->prepare(
            'SELECT p.id, p.student_profile_id, p.position_id, p.status, p.required_hours, p.start_date,
                    p.end_date, sp.user_id AS student_user_id, sp.student_number, users.name AS student_name,
                    companies.id AS company_id, companies.name AS company_name, cp.title AS position_title
             FROM placements p
             INNER JOIN student_profiles sp ON sp.id = p.student_profile_id
             INNER JOIN users ON users.id = sp.user_id
             INNER JOIN company_positions cp ON cp.id = p.position_id
             INNER JOIN companies ON companies.id = cp.company_id
             WHERE p.id = :id LIMIT 1'
        );
        $statement->execute(['id' => $placementId]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public function placements(string $status, string $search): array
    {
        $sql = "SELECT p.id, p.student_profile_id, p.status, p.required_hours, p.start_date, p.end_date, users.name AS student_name,
                       sp.student_number, companies.name AS company_name, cp.title AS position_title,
                       COALESCE((SELECT SUM(a.total_hours) FROM attendance_records a
                                  WHERE a.placement_id = p.id AND a.status = 'verified'), 0) AS verified_hours
                FROM placements p
                INNER JOIN student_profiles sp ON sp.id = p.student_profile_id
                INNER JOIN users ON users.id = sp.user_id
                INNER JOIN company_positions cp ON cp.id = p.position_id
                INNER JOIN companies ON companies.id = cp.company_id
                WHERE 1 = 1";
        $parameters = [];
        if ($status !== '') {
            $sql .= ' AND p.status = :status';
            $parameters['status'] = $status;
        }
        if ($search !== '') {
            $sql .= ' AND (users.name LIKE :s1 OR sp.student_number LIKE :s2 OR companies.name LIKE :s3)';
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $parameters['s1'] = $like;
            $parameters['s2'] = $like;
            $parameters['s3'] = $like;
        }
        $sql .= ' ORDER BY p.id DESC LIMIT 300';
        $statement = $this->db->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchAll();
    }

    public function verifiedHours(int $placementId): float
    {
        $statement = $this->db->prepare(
            "SELECT COALESCE(SUM(total_hours), 0) FROM attendance_records
             WHERE placement_id = :id AND status = 'verified'"
        );
        $statement->execute(['id' => $placementId]);

        return (float) $statement->fetchColumn();
    }

    /**
     * Apply a placement lifecycle transition. Returns the updated placement.
     * Allowed: pending→approved|rejected|cancelled, approved→active|cancelled,
     * active→completed|cancelled.
     */
    public function transitionPlacement(int $placementId, string $to, int $actorId, ?string $startDate, bool $force): array
    {
        $this->db->beginTransaction();
        try {
            $lock = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
            $statement = $this->db->prepare('SELECT id, status, required_hours, start_date FROM placements WHERE id = :id' . $lock);
            $statement->execute(['id' => $placementId]);
            $placement = $statement->fetch();
            if ($placement === false) {
                throw new DomainException('That placement no longer exists.');
            }
            $from = (string) $placement['status'];
            $allowed = [
                'pending' => ['approved', 'rejected', 'cancelled'],
                'approved' => ['active', 'cancelled'],
                'active' => ['completed', 'cancelled'],
            ];
            if (!in_array($to, $allowed[$from] ?? [], true)) {
                throw new DomainException(sprintf('A %s placement cannot be changed to %s.', $from, $to));
            }

            $sets = ['status = :status'];
            $parameters = ['status' => $to, 'id' => $placementId];
            if ($to === 'approved' || $to === 'rejected') {
                $sets[] = 'approved_by = :actor';
                $parameters['actor'] = $actorId;
            }
            if ($to === 'active') {
                $sets[] = 'start_date = :start_date';
                $parameters['start_date'] = $startDate ?? date('Y-m-d');
            }
            if ($to === 'completed') {
                if (!$force && $this->verifiedHours($placementId) + 0.0001 < (float) $placement['required_hours']) {
                    throw new DomainException('Verified hours have not reached the required hours for this placement.');
                }
                $sets[] = 'end_date = :end_date';
                $parameters['end_date'] = date('Y-m-d');
                if ($placement['start_date'] !== null && $parameters['end_date'] < (string) $placement['start_date']) {
                    $parameters['end_date'] = (string) $placement['start_date'];
                }
            }
            $update = $this->db->prepare('UPDATE placements SET ' . implode(', ', $sets) . ' WHERE id = :id');
            $update->execute($parameters);
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }

        return $this->placementDetails($placementId) ?? [];
    }

    // ------------------------------------------------------------------
    // Attendance
    // ------------------------------------------------------------------

    public function activePlacementForStudent(int $profileId): ?array
    {
        $statement = $this->db->prepare(
            "SELECT p.id, p.required_hours, p.start_date, companies.name AS company_name, cp.title AS position_title
             FROM placements p
             INNER JOIN company_positions cp ON cp.id = p.position_id
             INNER JOIN companies ON companies.id = cp.company_id
             WHERE p.student_profile_id = :profile_id AND p.status = 'active'
             ORDER BY p.id DESC LIMIT 1"
        );
        $statement->execute(['profile_id' => $profileId]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public function attendanceRecordFor(int $placementId, string $date): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, attendance_date, time_in, time_out, total_hours, status
             FROM attendance_records WHERE placement_id = :placement_id AND attendance_date = :date'
        );
        $statement->execute(['placement_id' => $placementId, 'date' => $date]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public function timeIn(int $placementId, string $date, string $time): void
    {
        if ($this->attendanceRecordFor($placementId, $date) !== null) {
            throw new DomainException('You have already timed in today.');
        }
        $statement = $this->db->prepare(
            "INSERT INTO attendance_records (placement_id, attendance_date, time_in, status)
             VALUES (:placement_id, :date, :time_in, 'pending')"
        );
        $statement->execute(['placement_id' => $placementId, 'date' => $date, 'time_in' => $time]);
    }

    public function timeOut(int $placementId, string $date, string $time, float $lunchBreakHours): float
    {
        $record = $this->attendanceRecordFor($placementId, $date);
        if ($record === null || $record['time_in'] === null) {
            throw new DomainException('Time in first before timing out.');
        }
        if ($record['time_out'] !== null) {
            throw new DomainException('You have already timed out today.');
        }
        $seconds = strtotime($date . ' ' . $time) - strtotime($date . ' ' . $record['time_in']);
        if ($seconds < 0) {
            throw new DomainException('Time out cannot be earlier than time in.');
        }
        $hours = $seconds / 3600;
        if ($lunchBreakHours > 0 && $hours > $lunchBreakHours + 3) {
            $hours -= $lunchBreakHours;
        }
        $hours = round(min(24.0, max(0.0, $hours)), 2);

        $statement = $this->db->prepare(
            "UPDATE attendance_records SET time_out = :time_out, total_hours = :hours, status = 'pending'
             WHERE id = :id AND time_out IS NULL"
        );
        $statement->execute(['time_out' => $time, 'hours' => $hours, 'id' => (int) $record['id']]);

        return $hours;
    }

    public function attendanceHistory(int $placementId): array
    {
        $statement = $this->db->prepare(
            'SELECT attendance_date, time_in, time_out, total_hours, status
             FROM attendance_records WHERE placement_id = :id ORDER BY attendance_date DESC LIMIT 120'
        );
        $statement->execute(['id' => $placementId]);

        return $statement->fetchAll();
    }

    public function attendanceForSupervisor(int $supervisorUserId, string $status): array
    {
        $sql = "SELECT a.id, a.attendance_date, a.time_in, a.time_out, a.total_hours, a.status,
                       users.name AS student_name, sp.student_number, companies.name AS company_name
                FROM attendance_records a
                INNER JOIN placements p ON p.id = a.placement_id
                INNER JOIN student_profiles sp ON sp.id = p.student_profile_id
                INNER JOIN users ON users.id = sp.user_id
                INNER JOIN company_positions cp ON cp.id = p.position_id
                INNER JOIN companies ON companies.id = cp.company_id
                INNER JOIN company_supervisors cs ON cs.company_id = companies.id AND cs.supervisor_user_id = :supervisor
                WHERE a.time_out IS NOT NULL";
        $parameters = ['supervisor' => $supervisorUserId];
        if ($status !== 'all') {
            $sql .= ' AND a.status = :status';
            $parameters['status'] = $status;
        }
        $sql .= ' ORDER BY a.attendance_date DESC, a.id DESC LIMIT 300';
        $statement = $this->db->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchAll();
    }

    public function attendanceDetails(int $attendanceId): ?array
    {
        $statement = $this->db->prepare(
            'SELECT a.id, a.placement_id, a.attendance_date, a.total_hours, a.status, a.time_out,
                    sp.user_id AS student_user_id, p.position_id
             FROM attendance_records a
             INNER JOIN placements p ON p.id = a.placement_id
             INNER JOIN student_profiles sp ON sp.id = p.student_profile_id
             WHERE a.id = :id LIMIT 1'
        );
        $statement->execute(['id' => $attendanceId]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public function supervisorLinkedToPosition(int $supervisorUserId, int $positionId): bool
    {
        $statement = $this->db->prepare(
            'SELECT 1 FROM company_positions cp
             INNER JOIN company_supervisors cs ON cs.company_id = cp.company_id
             WHERE cp.id = :position_id AND cs.supervisor_user_id = :supervisor LIMIT 1'
        );
        $statement->execute(['position_id' => $positionId, 'supervisor' => $supervisorUserId]);

        return $statement->fetchColumn() !== false;
    }

    public function verifyAttendance(int $attendanceId, int $verifierId, string $status): void
    {
        $statement = $this->db->prepare(
            'UPDATE attendance_records SET status = :status, verified_by = :verifier, verified_at = CURRENT_TIMESTAMP
             WHERE id = :id AND time_out IS NOT NULL'
        );
        $statement->execute(['status' => $status, 'verifier' => $verifierId, 'id' => $attendanceId]);
    }

    // ------------------------------------------------------------------
    // Evaluations
    // ------------------------------------------------------------------

    public function supervisorPlacements(int $supervisorUserId): array
    {
        $statement = $this->db->prepare(
            "SELECT p.id, p.status, p.required_hours, users.name AS student_name, sp.student_number,
                    companies.name AS company_name, cp.title AS position_title,
                    ev.id AS evaluation_id, ev.rating, ev.comments, ev.evaluation_date,
                    COALESCE((SELECT SUM(a.total_hours) FROM attendance_records a
                               WHERE a.placement_id = p.id AND a.status = 'verified'), 0) AS verified_hours
             FROM placements p
             INNER JOIN student_profiles sp ON sp.id = p.student_profile_id
             INNER JOIN users ON users.id = sp.user_id
             INNER JOIN company_positions cp ON cp.id = p.position_id
             INNER JOIN companies ON companies.id = cp.company_id
             INNER JOIN company_supervisors cs ON cs.company_id = companies.id AND cs.supervisor_user_id = :supervisor
             LEFT JOIN evaluations ev ON ev.placement_id = p.id AND ev.supervisor_id = :supervisor2
             WHERE p.status IN ('active','completed')
             ORDER BY p.status, users.name"
        );
        $statement->execute(['supervisor' => $supervisorUserId, 'supervisor2' => $supervisorUserId]);

        return $statement->fetchAll();
    }

    public function saveEvaluation(int $placementId, int $supervisorId, int $rating, ?string $comments): bool
    {
        $existing = $this->db->prepare(
            'SELECT id FROM evaluations WHERE placement_id = :placement AND supervisor_id = :supervisor'
        );
        $existing->execute(['placement' => $placementId, 'supervisor' => $supervisorId]);
        $id = $existing->fetchColumn();
        if ($id === false) {
            $insert = $this->db->prepare(
                'INSERT INTO evaluations (placement_id, supervisor_id, rating, comments, evaluation_date)
                 VALUES (:placement, :supervisor, :rating, :comments, :date)'
            );
            $insert->execute([
                'placement' => $placementId,
                'supervisor' => $supervisorId,
                'rating' => $rating,
                'comments' => $comments,
                'date' => date('Y-m-d'),
            ]);

            return true;
        }
        $update = $this->db->prepare(
            'UPDATE evaluations SET rating = :rating, comments = :comments, evaluation_date = :date WHERE id = :id'
        );
        $update->execute(['rating' => $rating, 'comments' => $comments, 'date' => date('Y-m-d'), 'id' => (int) $id]);

        return false;
    }

    public function studentEvaluations(int $profileId): array
    {
        $statement = $this->db->prepare(
            'SELECT ev.rating, ev.comments, ev.evaluation_date, users.name AS supervisor_name,
                    companies.name AS company_name
             FROM evaluations ev
             INNER JOIN placements p ON p.id = ev.placement_id
             INNER JOIN users ON users.id = ev.supervisor_id
             INNER JOIN company_positions cp ON cp.id = p.position_id
             INNER JOIN companies ON companies.id = cp.company_id
             WHERE p.student_profile_id = :profile_id ORDER BY ev.evaluation_date DESC, ev.id DESC'
        );
        $statement->execute(['profile_id' => $profileId]);

        return $statement->fetchAll();
    }

    // ------------------------------------------------------------------
    // Reports
    // ------------------------------------------------------------------

    public function reportPlacementStatus(): array
    {
        return $this->db->query(
            'SELECT status, COUNT(*) AS total FROM placements GROUP BY status ORDER BY status'
        )->fetchAll();
    }

    public function reportStudentProgress(): array
    {
        return $this->db->query(
            "SELECT users.name AS student_name, sp.student_number, programs.code AS program_code, sp.year_level,
                    companies.name AS company_name, cp.title AS position_title, p.status AS placement_status,
                    p.required_hours,
                    COALESCE((SELECT SUM(a.total_hours) FROM attendance_records a
                               WHERE a.placement_id = p.id AND a.status = 'verified'), 0) AS verified_hours,
                    (SELECT ROUND(AVG(ev.rating), 2) FROM evaluations ev WHERE ev.placement_id = p.id) AS average_rating
             FROM student_profiles sp
             INNER JOIN users ON users.id = sp.user_id
             INNER JOIN programs ON programs.id = sp.program_id
             LEFT JOIN placements p ON p.id = (SELECT MAX(p2.id) FROM placements p2 WHERE p2.student_profile_id = sp.id)
             LEFT JOIN company_positions cp ON cp.id = p.position_id
             LEFT JOIN companies ON companies.id = cp.company_id
             ORDER BY users.name"
        )->fetchAll();
    }

    public function reportCompanyUtilization(): array
    {
        return $this->db->query(
            "SELECT companies.name AS company_name, COUNT(DISTINCT cp.id) AS positions,
                    COALESCE(SUM(cp.available_slots), 0) AS total_slots,
                    COUNT(DISTINCT CASE WHEN p.status IN ('pending','approved','active') THEN p.id END) AS committed,
                    COUNT(DISTINCT CASE WHEN p.status = 'completed' THEN p.id END) AS completed
             FROM companies
             LEFT JOIN company_positions cp ON cp.company_id = companies.id
             LEFT JOIN placements p ON p.position_id = cp.id
             GROUP BY companies.id, companies.name ORDER BY companies.name"
        )->fetchAll();
    }

    public function reportRequirements(): array
    {
        return $this->db->query(
            "SELECT requirement_types.name AS requirement,
                    COUNT(rs.id) AS submissions,
                    COALESCE(SUM(rs.status = 'approved'), 0) AS approved,
                    COALESCE(SUM(rs.status IN ('submitted','pending')), 0) AS awaiting,
                    COALESCE(SUM(rs.status = 'rejected'), 0) AS rejected
             FROM requirement_types
             LEFT JOIN requirement_submissions rs ON rs.requirement_type_id = requirement_types.id
             GROUP BY requirement_types.id, requirement_types.name ORDER BY requirement_types.name"
        )->fetchAll();
    }

    // ------------------------------------------------------------------
    // Dashboards (action queues)
    // ------------------------------------------------------------------

    public function pendingCounts(): array
    {
        $count = fn (string $sql): int => (int) $this->db->query($sql)->fetchColumn();

        return [
            'pending_placements' => $count("SELECT COUNT(*) FROM placements WHERE status = 'pending'"),
            'approved_placements' => $count("SELECT COUNT(*) FROM placements WHERE status = 'approved'"),
            'waiting_requirements' => $count("SELECT COUNT(*) FROM requirement_submissions WHERE status IN ('submitted','pending')"),
            'unplaced_students' => $count(
                "SELECT COUNT(*) FROM student_profiles sp WHERE NOT EXISTS
                   (SELECT 1 FROM placements p WHERE p.student_profile_id = sp.id AND p.status IN ('pending','approved','active','completed'))"
            ),
            'unassigned_students' => $count(
                'SELECT COUNT(*) FROM student_profiles sp WHERE NOT EXISTS
                   (SELECT 1 FROM adviser_students a WHERE a.student_profile_id = sp.id)'
            ),
        ];
    }

    public function supervisorPendingAttendance(int $supervisorUserId): int
    {
        $statement = $this->db->prepare(
            "SELECT COUNT(*) FROM attendance_records a
             INNER JOIN placements p ON p.id = a.placement_id
             INNER JOIN company_positions cp ON cp.id = p.position_id
             INNER JOIN company_supervisors cs ON cs.company_id = cp.company_id AND cs.supervisor_user_id = :supervisor
             WHERE a.status = 'pending' AND a.time_out IS NOT NULL"
        );
        $statement->execute(['supervisor' => $supervisorUserId]);

        return (int) $statement->fetchColumn();
    }
}

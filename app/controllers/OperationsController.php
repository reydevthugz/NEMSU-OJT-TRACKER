<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/models/OperationsModel.php';
require_once dirname(__DIR__) . '/middleware/AuthMiddleware.php';
require_once dirname(__DIR__) . '/helpers/auth.php';

final class OperationsController
{
    /** action => [page the form is posted from, roles allowed (admin is always allowed)] */
    public const ACTIONS = [
        'notifications_mark_read' => ['notifications', ['student', 'adviser', 'coordinator', 'supervisor']],
        'student_profile_update' => ['student/profile', ['student']],
        'student_skill_save' => ['student/skills', ['student']],
        'student_skill_remove' => ['student/skills', ['student']],
        'student_preference_add' => ['student/preferences', ['student']],
        'student_preference_remove' => ['student/preferences', ['student']],
        'student_requirement_upload' => ['student/requirements', ['student']],
        'student_time_in' => ['student/attendance', ['student']],
        'student_time_out' => ['student/attendance', ['student']],
        'requirement_review' => ['coordinator/requirements', ['coordinator']],
        'placement_assign' => ['coordinator/student', ['coordinator']],
        'placement_transition' => ['coordinator/placements', ['coordinator']],
        'adviser_assign' => ['coordinator/students', ['coordinator']],
        'attendance_verify' => ['supervisor/attendance', ['supervisor']],
        'evaluation_save' => ['supervisor/evaluations', ['supervisor']],
    ];

    private const UPLOAD_MAX_BYTES = 5242880;
    private const UPLOAD_TYPES = [
        'pdf' => ['application/pdf'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'doc' => ['application/msword', 'application/octet-stream', 'application/x-ole-storage', 'application/CDFV2'],
        'docx' => [
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/zip',
            'application/octet-stream',
        ],
    ];

    private OperationsModel $model;

    public function __construct(private PDO $db)
    {
        $this->model = new OperationsModel($db);
    }

    // ------------------------------------------------------------------
    // Account guard
    // ------------------------------------------------------------------

    /** Re-checks the signed-in account against the database. */
    private function currentUser(): array
    {
        $session = authenticated_user();
        $userId = (int) ($session['user_id'] ?? 0);
        $statement = $this->db->prepare('SELECT id, name, role, status FROM users WHERE id = :id');
        $statement->execute(['id' => $userId]);
        $account = $statement->fetch();
        if ($account === false || $account['status'] !== 'active' || $account['role'] !== ($session['role'] ?? '')) {
            destroy_secure_session();
            start_secure_session();
            set_flash('error', 'Your account is no longer active. Please sign in again.');
            redirect_to_page('login');
        }

        return ['id' => (int) $account['id'], 'name' => (string) $account['name'], 'role' => (string) $account['role']];
    }

    // ------------------------------------------------------------------
    // Page data
    // ------------------------------------------------------------------

    public function pageData(string $pageKey): array
    {
        $user = $this->currentUser();
        $userId = $user['id'];
        $search = $this->queryString('q', 100);

        switch ($pageKey) {
            case 'notifications':
                return ['items' => $this->model->notifications($userId)];

            case 'student/profile':
                return ['profile' => $this->model->studentProfileByUser($userId)];

            case 'student/skills':
                $profile = $this->model->studentProfileByUser($userId);

                return $profile === null ? ['no_profile' => true] : [
                    'catalog' => $this->model->skillCatalog(),
                    'mine' => $this->model->studentSkills((int) $profile['id']),
                ];

            case 'student/preferences':
                $profile = $this->model->studentProfileByUser($userId);

                return $profile === null ? ['no_profile' => true] : [
                    'positions' => $this->model->openPositions(),
                    'mine' => $this->model->studentPreferences((int) $profile['id']),
                ];

            case 'student/requirements':
                $profile = $this->model->studentProfileByUser($userId);

                return $profile === null ? ['no_profile' => true] : [
                    'overview' => $this->model->requirementOverview((int) $profile['id']),
                    'max_mb' => (int) (self::UPLOAD_MAX_BYTES / 1048576),
                ];

            case 'student/attendance':
                $profile = $this->model->studentProfileByUser($userId);
                if ($profile === null) {
                    return ['no_profile' => true];
                }
                $placement = $this->model->activePlacementForStudent((int) $profile['id']);

                return [
                    'placement' => $placement,
                    'today' => date('Y-m-d'),
                    'now' => date('H:i'),
                    'record' => $placement === null ? null : $this->model->attendanceRecordFor((int) $placement['id'], date('Y-m-d')),
                ];

            case 'student/progress':
                $profile = $this->model->studentProfileByUser($userId);

                return $profile === null ? ['no_profile' => true] : [
                    'placements' => $this->model->studentPlacements((int) $profile['id']),
                    'evaluations' => $this->model->studentEvaluations((int) $profile['id']),
                    'requirements' => $this->model->studentRequirementSummary((int) $profile['id']),
                ];

            case 'coordinator/students':
                return [
                    'students' => $this->model->students($search),
                    'advisers' => $this->model->activeAdvisers(),
                    'search' => $search,
                ];

            case 'coordinator/student':
            case 'adviser/student':
                return $this->studentDetail($pageKey, $user);

            case 'coordinator/placements':
                $status = $this->queryChoice('status', ['pending', 'approved', 'active', 'completed', 'rejected', 'cancelled']);

                return [
                    'placements' => $this->model->placements($status, $search),
                    'status' => $status,
                    'search' => $search,
                    'is_admin' => $user['role'] === 'admin',
                ];

            case 'coordinator/requirements':
                $status = $this->queryChoice('status', ['waiting', 'approved', 'rejected', 'all']);
                $status = $status === '' ? 'waiting' : $status;

                return ['queue' => $this->model->reviewQueue($status), 'status' => $status];

            case 'coordinator/reports':
                return [
                    'placement_status' => $this->model->reportPlacementStatus(),
                    'students' => $this->model->reportStudentProgress(),
                    'companies' => $this->model->reportCompanyUtilization(),
                    'requirements' => $this->model->reportRequirements(),
                ];

            case 'supervisor/attendance':
                $status = $this->queryChoice('status', ['pending', 'verified', 'rejected', 'all']);
                $status = $status === '' ? 'pending' : $status;

                return [
                    'records' => $this->model->attendanceForSupervisor($userId, $status),
                    'status' => $status,
                ];

            case 'supervisor/evaluations':
                return ['placements' => $this->model->supervisorPlacements($userId)];

            case 'adviser/students':
                return ['students' => $this->model->students($search, $user['role'] === 'admin' ? null : $userId), 'search' => $search];
        }

        return ['not_found' => true];
    }

    private function studentDetail(string $pageKey, array $user): array
    {
        $profileId = $this->queryInteger('id', 0);
        $profile = $profileId > 0 ? $this->model->studentProfileById($profileId) : null;
        if ($profile === null) {
            return ['not_found' => true];
        }
        $isAdviserPage = $pageKey === 'adviser/student';
        if ($isAdviserPage && $user['role'] === 'adviser' && !$this->model->adviserOwnsStudent($user['id'], $profileId)) {
            http_response_code(403);

            return ['forbidden' => true];
        }

        $data = [
            'profile' => $profile,
            'skills' => $this->model->studentSkills($profileId),
            'preferences' => $this->model->studentPreferences($profileId),
            'submissions' => $this->model->studentSubmissions($profileId),
            'placements' => $this->model->studentPlacements($profileId),
            'evaluations' => $this->model->studentEvaluations($profileId),
            'requirements' => $this->model->studentRequirementSummary($profileId),
            'readonly' => $isAdviserPage,
        ];
        if (!$isAdviserPage) {
            $data['open_placement'] = $this->model->openPlacementForStudent($profileId);
            $data['matches'] = $data['open_placement'] === null ? $this->model->matchingPositions($profileId) : [];
        }

        return $data;
    }

    /** Extra, role-specific numbers shown on the dashboards (action queues). */
    public function dashboardExtras(string $role, int $userId): array
    {
        switch ($role) {
            case 'student':
                $profile = $this->model->studentProfileByUser($userId);
                if ($profile === null) {
                    return [];
                }
                $summary = $this->model->studentRequirementSummary((int) $profile['id']);
                $active = $this->model->activePlacementForStudent((int) $profile['id']);
                $actions = [
                    ['Requirements approved', $summary['approved'] . ' of ' . $summary['required'], 'student/requirements', 'bi-files'],
                ];
                if ($active !== null) {
                    $actions[] = ['Record today\'s attendance', '', 'student/attendance', 'bi-calendar-check'];
                }

                return ['actions' => $actions, 'skills' => $this->model->studentSkills((int) $profile['id'])];

            case 'coordinator':
            case 'admin':
                $counts = $this->model->pendingCounts();

                return ['actions' => [
                    ['Requirement files to review', $counts['waiting_requirements'], 'coordinator/requirements', 'bi-files'],
                    ['Placements awaiting approval', $counts['pending_placements'], 'coordinator/placements', 'bi-hourglass-split'],
                    ['Approved placements to start', $counts['approved_placements'], 'coordinator/placements', 'bi-play-circle'],
                    ['Students without a placement', $counts['unplaced_students'], 'coordinator/students', 'bi-person-plus'],
                    ['Students without an adviser', $counts['unassigned_students'], 'coordinator/students', 'bi-person-workspace'],
                ]];

            case 'supervisor':
                return ['actions' => [
                    ['Attendance records to verify', $this->model->supervisorPendingAttendance($userId), 'supervisor/attendance', 'bi-calendar-check'],
                    ['Trainee evaluations', '', 'supervisor/evaluations', 'bi-clipboard-check'],
                ]];

            case 'adviser':
                return ['students' => $this->model->students('', $userId)];
        }

        return [];
    }

    public function unreadCount(int $userId): int
    {
        return $this->model->unreadNotificationCount($userId);
    }

    // ------------------------------------------------------------------
    // Actions (POST)
    // ------------------------------------------------------------------

    public function handleAction(string $action, string $pageKey): void
    {
        $user = $this->currentUser();
        if (!isset(self::ACTIONS[$action]) || self::ACTIONS[$action][0] !== $pageKey) {
            http_response_code(404);
            $this->redirectTo('error/404');
        }
        if (!role_is_authorized($user['role'], self::ACTIONS[$action][1])) {
            http_response_code(403);
            $this->redirectTo('error/403');
        }
        if (!verify_csrf_post()) {
            set_flash('error', 'Your form session expired. Please try again.');
            $this->redirectTo($pageKey, $this->returnParameters($action));
        }

        try {
            $message = match ($action) {
                'notifications_mark_read' => $this->markRead($user),
                'student_profile_update' => $this->updateProfile($user),
                'student_skill_save' => $this->saveSkill($user),
                'student_skill_remove' => $this->removeSkill($user),
                'student_preference_add' => $this->addPreference($user),
                'student_preference_remove' => $this->removePreference($user),
                'student_requirement_upload' => $this->uploadRequirement($user),
                'student_time_in' => $this->timeIn($user),
                'student_time_out' => $this->timeOut($user),
                'requirement_review' => $this->reviewRequirement($user),
                'placement_assign' => $this->assignPlacement($user),
                'placement_transition' => $this->transitionPlacement($user),
                'adviser_assign' => $this->assignAdviser($user),
                'attendance_verify' => $this->verifyAttendance($user),
                'evaluation_save' => $this->saveEvaluation($user),
            };
            set_flash('success', $message);
        } catch (DomainException | InvalidArgumentException $exception) {
            set_flash('error', $exception->getMessage());
        } catch (PDOException $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $driverCode = $exception->errorInfo[1] ?? null;
            if ($driverCode === 1062) {
                set_flash('error', 'That record already exists.');
            } elseif ($driverCode === 1452 || $driverCode === 3819) {
                set_flash('error', 'The request referenced a record that is not valid.');
            } else {
                error_log('Operations database action failed: ' . $action);
                set_flash('error', 'The change could not be saved. Please try again.');
            }
        } catch (Throwable $exception) {
            error_log('Operations action failed unexpectedly: ' . $action);
            set_flash('error', 'The change could not be completed.');
        }

        $this->redirectTo($pageKey, $this->returnParameters($action));
    }

    private function returnParameters(string $action): array
    {
        if ($action === 'placement_assign') {
            $id = $this->postInteger('student_profile_id');

            return $id > 0 ? ['id' => $id] : [];
        }
        if ($action === 'requirement_review' || $action === 'placement_transition' || $action === 'attendance_verify') {
            $filter = $_POST['return_status'] ?? '';
            if (is_string($filter) && preg_match('/^[a-z]{1,12}$/', $filter) === 1) {
                return ['status' => $filter];
            }
        }

        return [];
    }

    private function markRead(array $user): string
    {
        $this->model->markNotificationsRead($user['id']);

        return 'All notifications were marked as read.';
    }

    // ---- student actions

    private function requireProfile(array $user): array
    {
        $profile = $this->model->studentProfileByUser($user['id']);
        if ($profile === null) {
            throw new DomainException('No student profile is linked to this account.');
        }

        return $profile;
    }

    private function updateProfile(array $user): string
    {
        $profile = $this->requireProfile($user);
        $name = trim($this->postString('name'));
        $yearLevel = $this->postInteger('year_level');
        $location = trim($this->postString('preferred_location'));
        if ($name === '' || mb_strlen($name) > 120) {
            throw new InvalidArgumentException('Enter a valid full name (up to 120 characters).');
        }
        if ($yearLevel < 1 || $yearLevel > 8) {
            throw new InvalidArgumentException('Select a valid year level.');
        }
        if (mb_strlen($location) > 180) {
            throw new InvalidArgumentException('Preferred location must be 180 characters or fewer.');
        }
        $this->model->updateStudentProfile((int) $profile['id'], $user['id'], $name, $yearLevel, $location === '' ? null : $location);
        $_SESSION['auth']['name'] = $name;

        return 'Your profile was updated.';
    }

    private function saveSkill(array $user): string
    {
        $profile = $this->requireProfile($user);
        $skillId = $this->postInteger('skill_id');
        $proficiency = $this->postInteger('proficiency');
        if (!$this->model->skillExists($skillId)) {
            throw new InvalidArgumentException('Choose a skill from the catalog.');
        }
        if ($proficiency < 1 || $proficiency > 5) {
            throw new InvalidArgumentException('Proficiency must be between 1 and 5.');
        }
        $this->model->saveStudentSkill((int) $profile['id'], $skillId, $proficiency);

        return 'Skill saved.';
    }

    private function removeSkill(array $user): string
    {
        $profile = $this->requireProfile($user);
        $this->model->removeStudentSkill((int) $profile['id'], $this->postInteger('skill_id'));

        return 'Skill removed.';
    }

    private function addPreference(array $user): string
    {
        $profile = $this->requireProfile($user);
        $positionId = $this->postInteger('position_id');
        $this->model->addPreference((int) $profile['id'], null, $positionId > 0 ? $positionId : null);

        return 'Preference added at the next priority.';
    }

    private function removePreference(array $user): string
    {
        $profile = $this->requireProfile($user);
        $this->model->removePreference((int) $profile['id'], $this->postInteger('preference_id'));

        return 'Preference removed.';
    }

    private function uploadRequirement(array $user): string
    {
        $profile = $this->requireProfile($user);
        $typeId = $this->postInteger('requirement_type_id');
        $type = $this->model->activeRequirementType($typeId);
        if ($type === null) {
            throw new InvalidArgumentException('Choose an active requirement.');
        }
        $latest = $this->model->latestSubmissionStatus((int) $profile['id'], $typeId);
        if ($latest !== null && $latest !== 'rejected') {
            throw new DomainException('This requirement is already ' . $latest . '. You can resubmit only if it was rejected.');
        }

        $stored = $this->storeUpload($_FILES['document'] ?? null);
        try {
            $this->model->createSubmission((int) $profile['id'], $typeId, $stored);
        } catch (Throwable $exception) {
            @unlink($this->uploadRoot() . '/' . $stored);
            throw $exception;
        }

        $this->model->notifyMany(
            $this->model->userIdsByRole('coordinator'),
            'New requirement submitted',
            $user['name'] . ' submitted "' . $type['name'] . '" for review.'
        );

        return '"' . $type['name'] . '" was uploaded and is waiting for review.';
    }

    private function timeIn(array $user): string
    {
        $profile = $this->requireProfile($user);
        $placement = $this->model->activePlacementForStudent((int) $profile['id']);
        if ($placement === null) {
            throw new DomainException('You need an active placement before recording attendance.');
        }
        $today = date('Y-m-d');
        if ($placement['start_date'] !== null && $today < (string) $placement['start_date']) {
            throw new DomainException('Your placement starts on ' . $placement['start_date'] . '.');
        }
        $this->model->timeIn((int) $placement['id'], $today, date('H:i:s'));

        return 'Time in recorded at ' . date('g:i A') . '.';
    }

    private function timeOut(array $user): string
    {
        $profile = $this->requireProfile($user);
        $placement = $this->model->activePlacementForStudent((int) $profile['id']);
        if ($placement === null) {
            throw new DomainException('You need an active placement before recording attendance.');
        }
        $lunch = (float) (environment_value('OJT_LUNCH_BREAK_HOURS') ?? '0');
        $hours = $this->model->timeOut((int) $placement['id'], date('Y-m-d'), date('H:i:s'), max(0.0, min(3.0, $lunch)));
        $this->model->notifyMany(
            $this->model->supervisorIdsForPlacement((int) $placement['id']),
            'Attendance awaiting verification',
            $user['name'] . ' recorded ' . number_format($hours, 2) . ' hours on ' . date('M j, Y') . '.'
        );

        return 'Time out recorded. Total today: ' . number_format($hours, 2) . ' hours (pending supervisor verification).';
    }

    // ---- coordinator actions

    private function reviewRequirement(array $user): string
    {
        $submission = $this->model->submissionDetails($this->postInteger('submission_id'));
        if ($submission === null) {
            throw new DomainException('That submission no longer exists.');
        }
        $decision = $this->postString('decision');
        if (!in_array($decision, ['approved', 'rejected'], true)) {
            throw new InvalidArgumentException('Choose approve or reject.');
        }
        $remarks = trim($this->postString('remarks'));
        if ($decision === 'rejected' && $remarks === '') {
            throw new InvalidArgumentException('Add remarks explaining what the student must fix.');
        }
        if (mb_strlen($remarks) > 1000) {
            throw new InvalidArgumentException('Remarks must be 1000 characters or fewer.');
        }
        $this->model->reviewSubmission((int) $submission['id'], $user['id'], $decision, $remarks === '' ? null : $remarks);
        $this->model->notify(
            (int) $submission['student_user_id'],
            'Requirement ' . $decision,
            '"' . $submission['requirement'] . '" was ' . $decision . '.' . ($remarks !== '' ? ' Remarks: ' . $remarks : '')
        );

        return $submission['requirement'] . ' for ' . $submission['student_name'] . ' was ' . $decision . '.';
    }

    private function assignPlacement(array $user): string
    {
        $profileId = $this->postInteger('student_profile_id');
        $positionId = $this->postInteger('position_id');
        $hours = $this->postInteger('required_hours');
        $profile = $profileId > 0 ? $this->model->studentProfileById($profileId) : null;
        if ($profile === null) {
            throw new DomainException('That student no longer exists.');
        }
        if ($positionId < 1) {
            throw new InvalidArgumentException('Choose a position.');
        }
        if ($hours < 1 || $hours > 3000) {
            throw new InvalidArgumentException('Required hours must be between 1 and 3000.');
        }
        $this->model->createPlacement($profileId, $positionId, $user['id'], $hours);
        $this->model->notify(
            (int) $profile['user_id'],
            'Placement proposed',
            'A placement was proposed for you. It is waiting for approval.'
        );

        return 'Placement created as pending for ' . $profile['name'] . '. Approve it from the Placements page.';
    }

    private function transitionPlacement(array $user): string
    {
        $placementId = $this->postInteger('placement_id');
        $to = $this->postString('to');
        if (!in_array($to, ['approved', 'rejected', 'cancelled', 'active', 'completed'], true)) {
            throw new InvalidArgumentException('Choose a valid placement action.');
        }
        $startDate = trim($this->postString('start_date'));
        if ($startDate !== '') {
            $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $startDate);
            if ($parsed === false || $parsed->format('Y-m-d') !== $startDate) {
                throw new InvalidArgumentException('Enter a valid start date.');
            }
        }
        $force = $user['role'] === 'admin' && $this->postString('force') === '1';
        $placement = $this->model->transitionPlacement($placementId, $to, $user['id'], $startDate === '' ? null : $startDate, $force);

        $verbs = [
            'approved' => 'approved',
            'rejected' => 'rejected',
            'cancelled' => 'cancelled',
            'active' => 'started',
            'completed' => 'completed',
        ];
        $label = $placement['company_name'] . ' — ' . $placement['position_title'];
        $this->model->notify(
            (int) $placement['student_user_id'],
            'Placement ' . $verbs[$to],
            'Your placement at ' . $label . ' was ' . $verbs[$to] . '.'
        );
        if ($to === 'approved' || $to === 'active' || $to === 'cancelled') {
            $this->model->notifyMany(
                $this->model->supervisorIdsForPosition((int) $placement['position_id']),
                'Trainee placement ' . $verbs[$to],
                $placement['student_name'] . '\'s placement for ' . $placement['position_title'] . ' was ' . $verbs[$to] . '.'
            );
        }

        return 'Placement for ' . $placement['student_name'] . ' ' . $verbs[$to] . '.';
    }

    private function assignAdviser(array $user): string
    {
        $profileId = $this->postInteger('student_profile_id');
        $adviserId = $this->postInteger('adviser_user_id');
        $profile = $profileId > 0 ? $this->model->studentProfileById($profileId) : null;
        if ($profile === null) {
            throw new DomainException('That student no longer exists.');
        }
        $this->model->assignAdviser($profileId, $adviserId > 0 ? $adviserId : null, $user['id']);
        if ($adviserId > 0) {
            $this->model->notify($adviserId, 'New advisee', $profile['name'] . ' (' . $profile['student_number'] . ') was assigned to you.');
        }

        return $adviserId > 0 ? 'Adviser assigned.' : 'Adviser removed.';
    }

    // ---- supervisor actions

    private function requireLinkedSupervisor(array $user, int $positionId): void
    {
        if ($user['role'] !== 'admin' && !$this->model->supervisorLinkedToPosition($user['id'], $positionId)) {
            throw new DomainException('That record does not belong to a company linked to your account.');
        }
    }

    private function verifyAttendance(array $user): string
    {
        $record = $this->model->attendanceDetails($this->postInteger('attendance_id'));
        if ($record === null || $record['time_out'] === null) {
            throw new DomainException('That attendance record is not available for verification.');
        }
        $this->requireLinkedSupervisor($user, (int) $record['position_id']);
        $decision = $this->postString('decision');
        if (!in_array($decision, ['verified', 'rejected'], true)) {
            throw new InvalidArgumentException('Choose verify or reject.');
        }
        $this->model->verifyAttendance((int) $record['id'], $user['id'], $decision);
        $this->model->notify(
            (int) $record['student_user_id'],
            'Attendance ' . $decision,
            'Your attendance for ' . $record['attendance_date'] . ' (' . number_format((float) $record['total_hours'], 2) . ' h) was ' . $decision . '.'
        );

        return 'Attendance ' . $decision . '.';
    }

    private function saveEvaluation(array $user): string
    {
        $placement = $this->model->placementDetails($this->postInteger('placement_id'));
        if ($placement === null || !in_array($placement['status'], ['active', 'completed'], true)) {
            throw new DomainException('Only active or completed placements can be evaluated.');
        }
        $this->requireLinkedSupervisor($user, (int) $placement['position_id']);
        $rating = $this->postInteger('rating');
        $comments = trim($this->postString('comments'));
        if ($rating < 1 || $rating > 5) {
            throw new InvalidArgumentException('Choose a rating from 1 to 5.');
        }
        if (mb_strlen($comments) > 2000) {
            throw new InvalidArgumentException('Comments must be 2000 characters or fewer.');
        }
        $created = $this->model->saveEvaluation((int) $placement['id'], $user['id'], $rating, $comments === '' ? null : $comments);
        $this->model->notify(
            (int) $placement['student_user_id'],
            $created ? 'New supervisor evaluation' : 'Supervisor evaluation updated',
            'Your supervisor rated your performance ' . $rating . ' out of 5.'
        );

        return 'Evaluation ' . ($created ? 'submitted' : 'updated') . ' for ' . $placement['student_name'] . '.';
    }

    // ------------------------------------------------------------------
    // Uploads and downloads
    // ------------------------------------------------------------------

    private function uploadRoot(): string
    {
        return dirname(__DIR__, 2) . '/storage/uploads';
    }

    private function storeUpload(mixed $file): string
    {
        if (!is_array($file) || !isset($file['error'], $file['tmp_name'], $file['name'], $file['size'])) {
            throw new InvalidArgumentException('Choose a file to upload.');
        }
        $error = (int) $file['error'];
        if ($error === UPLOAD_ERR_NO_FILE) {
            throw new InvalidArgumentException('Choose a file to upload.');
        }
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw new InvalidArgumentException('The file is too large. The limit is 5 MB.');
        }
        if ($error !== UPLOAD_ERR_OK || !is_string($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            throw new InvalidArgumentException('The file could not be uploaded. Please try again.');
        }
        if ((int) $file['size'] < 1 || (int) $file['size'] > self::UPLOAD_MAX_BYTES) {
            throw new InvalidArgumentException('The file must be between 1 byte and 5 MB.');
        }
        $extension = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        if (!isset(self::UPLOAD_TYPES[$extension])) {
            throw new InvalidArgumentException('Allowed file types: PDF, JPG, PNG, DOC, DOCX.');
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if ($mime === false || !in_array($mime, self::UPLOAD_TYPES[$extension], true)) {
            throw new InvalidArgumentException('The file content does not match its extension.');
        }

        $directory = $this->uploadRoot() . '/requirements';
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('Upload directory is not writable.');
        }
        $stored = 'requirements/' . bin2hex(random_bytes(16)) . '.' . $extension;
        if (!move_uploaded_file($file['tmp_name'], $this->uploadRoot() . '/' . $stored)) {
            throw new RuntimeException('Upload could not be stored.');
        }

        return $stored;
    }

    /** Streams a requirement file to an authorized viewer, then exits. */
    public function downloadRequirement(): never
    {
        $user = $this->currentUser();
        $submission = $this->model->submissionDetails($this->queryInteger('id', 0));
        $allowed = false;
        if ($submission !== null) {
            $allowed = match ($user['role']) {
                'admin', 'coordinator' => true,
                'student' => (int) $submission['student_user_id'] === $user['id'],
                'adviser' => $this->model->adviserOwnsStudent($user['id'], (int) $submission['student_profile_id']),
                default => false,
            };
        }
        if (!$allowed) {
            http_response_code($submission === null ? 404 : 403);
            echo $submission === null ? 'Not found.' : 'Access denied.';
            exit;
        }

        $root = realpath($this->uploadRoot());
        $path = $root === false ? false : realpath($root . '/' . $submission['file_path']);
        if ($path === false || !str_starts_with($path, $root . DIRECTORY_SEPARATOR) || !is_file($path)) {
            http_response_code(404);
            echo 'The file is no longer available.';
            exit;
        }
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $contentTypes = [
            'pdf' => 'application/pdf',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ];
        $safeName = preg_replace('/[^A-Za-z0-9._-]+/', '_', $submission['student_number'] . '-' . $submission['requirement']) ?: 'requirement';

        header('Content-Type: ' . ($contentTypes[$extension] ?? 'application/octet-stream'));
        header('Content-Length: ' . (string) filesize($path));
        header('Content-Disposition: attachment; filename="' . $safeName . '.' . $extension . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($path);
        exit;
    }

    /** Streams a CSV report to a coordinator/administrator, then exits. */
    public function exportReport(): never
    {
        $user = $this->currentUser();
        if (!role_is_authorized($user['role'], ['coordinator'])) {
            http_response_code(403);
            echo 'Access denied.';
            exit;
        }
        $type = $this->queryString('type', 20);
        $reports = [
            'students' => ['student-progress', $this->model->reportStudentProgress()],
            'companies' => ['company-utilization', $this->model->reportCompanyUtilization()],
            'requirements' => ['requirements', $this->model->reportRequirements()],
            'placements' => ['placements', $this->model->placements('', '')],
        ];
        if (!isset($reports[$type])) {
            http_response_code(404);
            echo 'Unknown report.';
            exit;
        }
        [$name, $rows] = $reports[$type];

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="ojt-' . $name . '-' . date('Ymd') . '.csv"');
        header('X-Content-Type-Options: nosniff');
        $output = fopen('php://output', 'w');
        fwrite($output, "\xEF\xBB\xBF");
        if ($rows !== []) {
            fputcsv($output, array_keys($rows[0]));
            foreach ($rows as $row) {
                fputcsv($output, array_map([self::class, 'safeCsvCell'], array_values($row)));
            }
        } else {
            fputcsv($output, ['No records']);
        }
        fclose($output);
        exit;
    }

    private static function safeCsvCell(mixed $value): string
    {
        $text = (string) ($value ?? '');
        $formulaPrefix = preg_match('/^[\x00-\x20\x7f-\x9f\p{Z}\x{FEFF}]*[=+\-@＝＋－＠]/u', $text);
        $controlPrefix = preg_match('/^[\x00-\x1f\x7f-\x9f]/', $text) === 1;

        return $formulaPrefix === 1 || $formulaPrefix === false || $controlPrefix
            ? "'" . $text
            : $text;
    }

    // ------------------------------------------------------------------
    // Input helpers
    // ------------------------------------------------------------------

    private function postString(string $key): string
    {
        $value = $_POST[$key] ?? '';

        return is_string($value) ? $value : '';
    }

    private function postInteger(string $key): int
    {
        $value = $_POST[$key] ?? null;
        if (!is_string($value) && !is_int($value)) {
            return 0;
        }
        $validated = filter_var($value, FILTER_VALIDATE_INT);

        return $validated === false ? 0 : (int) $validated;
    }

    private function queryString(string $key, int $maxLength): string
    {
        $value = $_GET[$key] ?? '';

        return is_string($value) ? mb_substr(trim($value), 0, $maxLength) : '';
    }

    private function queryInteger(string $key, int $default): int
    {
        $value = $_GET[$key] ?? null;
        $validated = is_string($value) ? filter_var($value, FILTER_VALIDATE_INT) : false;

        return $validated === false ? $default : (int) $validated;
    }

    private function queryChoice(string $key, array $allowed): string
    {
        $value = $this->queryString($key, 30);

        return in_array($value, $allowed, true) ? $value : '';
    }

    private function redirectTo(string $page, array $parameters = []): never
    {
        $location = app_route_url($page, app_base_path());
        if ($parameters !== []) {
            $location .= '&' . http_build_query($parameters);
        }
        header('Location: ' . $location, true, 303);
        exit;
    }
}

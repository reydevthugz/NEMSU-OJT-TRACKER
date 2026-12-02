<?php

declare(strict_types=1);

$advisees = $dashboardExtras['students'] ?? [];
?>
<?php if ($dashboardLoadError): ?>
    <div class="alert alert-danger" role="alert">The adviser workspace could not be loaded. Please try again later.</div>
<?php else: ?>
    <section class="welcome-panel mb-4">
        <div>
            <p class="eyebrow mb-2">Adviser workspace</p>
            <h2 class="h4 mb-2">Student monitoring</h2>
            <p class="mb-0 text-muted">Track the placement, requirements, and verified hours of the students assigned to you.</p>
        </div>
        <span class="status-badge status-neutral"><i class="bi bi-people me-1" aria-hidden="true"></i><?= count($advisees) ?> advisee(s)</span>
    </section>
    <section class="panel-card mb-4" aria-labelledby="advisees-heading">
        <div class="panel-heading">
            <div><h2 id="advisees-heading">My advisees</h2><p>Open a student for the full read-only record.</p></div>
            <a class="btn btn-outline-primary" href="<?= app_escape(app_route_url('adviser/students', $appBase)) ?>">View all</a>
        </div>
        <?php if ($advisees === []): ?>
            <?php app_render_component('empty-state', [
                'icon' => 'bi-person-workspace',
                'title' => 'No advisees yet',
                'message' => 'The OJT coordinator assigns students to advisers from the Students page.',
            ]); ?>
        <?php else: ?>
            <?php app_render_component('data-table', [
                'caption' => 'Assigned advisees',
                'columns' => [
                    ['key' => 'name', 'label' => 'Student'],
                    ['key' => 'student_number', 'label' => 'Number'],
                    ['key' => 'placement_status', 'label' => 'Placement', 'type' => 'status'],
                    ['key' => 'verified_hours', 'label' => 'Verified hours'],
                ],
                'rows' => array_map(static function (array $row): array {
                    $row['placement_status'] = $row['placement_status'] ?? 'Not assigned';

                    return $row;
                }, array_slice($advisees, 0, 8)),
            ]); ?>
        <?php endif; ?>
    </section>
    <section class="panel-card" aria-labelledby="adviser-notifications-heading">
        <div class="panel-heading">
            <div><h2 id="adviser-notifications-heading">Recent notifications</h2><p>Latest notices addressed to your account.</p></div>
        </div>
        <?php app_render_component('notification-list', ['notifications' => $dashboardData['recent_notifications'] ?? []]); ?>
    </section>
<?php endif; ?>

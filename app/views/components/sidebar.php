<?php

declare(strict_types=1);

$navigation = [
    'Student' => [
        'Overview' => [
            ['Dashboard', 'dashboard/student', 'bi-grid-1x2'],
        ],
        'OJT records' => [
            ['My profile', 'student/profile', 'bi-person-vcard'],
            ['My skills', 'student/skills', 'bi-lightning'],
            ['Company preferences', 'student/preferences', 'bi-heart'],
            ['My placement', 'student/placement', 'bi-briefcase'],
            ['OJT requirements', 'student/requirements', 'bi-files'],
            ['Attendance', 'student/attendance', 'bi-calendar-check'],
            ['OJT progress', 'student/progress', 'bi-graph-up'],
            ['Notifications', 'notifications', 'bi-bell'],
        ],
    ],
    'Adviser' => [
        'Overview' => [['Dashboard', 'dashboard/adviser', 'bi-grid-1x2']],
        'Monitoring' => [
            ['My advisees', 'adviser/students', 'bi-people'],
            ['Notifications', 'notifications', 'bi-bell'],
        ],
    ],
    'Coordinator' => [
        'Overview' => [['Dashboard', 'dashboard/coordinator', 'bi-grid-1x2']],
        'OJT management' => [
            ['Students', 'coordinator/students', 'bi-mortarboard'],
            ['Placements', 'coordinator/placements', 'bi-diagram-3'],
            ['Requirement review', 'coordinator/requirements', 'bi-files'],
            ['Reports', 'coordinator/reports', 'bi-bar-chart-line'],
            ['Notifications', 'notifications', 'bi-bell'],
        ],
    ],
    'Company Supervisor' => [
        'Overview' => [['Dashboard', 'dashboard/supervisor', 'bi-grid-1x2']],
        'Trainees' => [
            ['Attendance', 'supervisor/attendance', 'bi-calendar-check'],
            ['Evaluations', 'supervisor/evaluations', 'bi-clipboard-check'],
            ['Notifications', 'notifications', 'bi-bell'],
        ],
    ],
    'System Administrator' => [
        'Overview' => [['Dashboard', 'dashboard/admin', 'bi-grid-1x2']],
        'Management' => [
            ['User accounts', 'admin/users', 'bi-people'],
            ['Academic programs', 'admin/programs', 'bi-journal-bookmark'],
            ['Companies', 'admin/companies', 'bi-buildings'],
            ['Company supervisors', 'admin/supervisors', 'bi-person-video3'],
            ['Company positions', 'admin/positions', 'bi-briefcase'],
            ['Skills catalog', 'admin/skills', 'bi-lightning'],
            ['Requirement types', 'admin/requirements', 'bi-card-checklist'],
        ],
        'OJT operations' => [
            ['Students', 'coordinator/students', 'bi-mortarboard'],
            ['Placements', 'coordinator/placements', 'bi-diagram-3'],
            ['Requirement review', 'coordinator/requirements', 'bi-files'],
            ['Reports', 'coordinator/reports', 'bi-bar-chart-line'],
        ],
    ],
];
$groups = $navigation[$role] ?? [];
$activeAliases = [
    'admin/user' => 'admin/users',
    'coordinator/student' => 'coordinator/students',
    'adviser/student' => 'adviser/students',
    'student/placement' => 'student/placement',
];
$currentRoute = $activeAliases[$activePage] ?? $activePage;
?>
<div class="sidebar-inner">
    <a class="sidebar-brand" href="<?= app_escape(app_route_url('home', $appBase)) ?>">
        <?php app_render_component('brand-logo', ['appBase' => $appBase]); ?>
        <span class="brand-name">
            <strong>NEMSU OJT Tracker</strong>
            <small>On-the-Job Training System</small>
        </span>
    </a>
    <div class="sidebar-role">
        <span class="sidebar-role-label">Workspace</span>
        <span class="sidebar-role-name"><?= app_escape($role) ?></span>
    </div>
    <nav class="sidebar-navigation" aria-label="<?= app_escape($role) ?> navigation">
        <?php foreach ($groups as $groupLabel => $items): ?>
            <p class="sidebar-section-label"><?= app_escape($groupLabel) ?></p>
            <ul class="sidebar-nav-list">
                <?php foreach ($items as [$label, $route, $icon]): ?>
                    <?php $isActive = $currentRoute === $route; ?>
                    <li>
                        <a class="sidebar-link<?= $isActive ? ' is-active' : '' ?>" href="<?= app_escape(app_route_url($route, $appBase)) ?>"<?= $isActive ? ' aria-current="page"' : '' ?>>
                            <i class="bi <?= app_escape($icon) ?>" aria-hidden="true"></i>
                            <span><?= app_escape($label) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-bottom">
        <div>North Eastern Mindanao State University</div>
        <a class="sidebar-home-link" href="<?= app_escape(app_route_url('home', $appBase)) ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> System home</a>
    </div>
</div>

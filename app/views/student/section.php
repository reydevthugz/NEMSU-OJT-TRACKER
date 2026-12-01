<?php

declare(strict_types=1);

require dirname(__DIR__) . '/admin/_feedback.php';

$studentSection = (string) ($routeDefinition['student_section'] ?? '');
$operationPartials = ['profile', 'skills', 'preferences', 'requirements', 'attendance', 'progress'];
?>
<?php if ($studentPageLoadError): ?>
    <div class="alert alert-danger" role="alert">This page's records could not be loaded. Please try again later.</div>
<?php elseif (in_array($studentSection, $operationPartials, true)): ?>
    <?php if (!empty($opsData['no_profile'])): ?>
        <?php app_render_component('empty-state', [
            'icon' => 'bi-person-vcard',
            'title' => 'No student profile is linked',
            'message' => 'Contact the OJT coordinator if you believe this account should have a student profile.',
        ]); ?>
    <?php else: ?>
        <?php require dirname(__DIR__) . '/ops/student_' . $studentSection . '.php'; ?>
    <?php endif; ?>
<?php elseif (($studentPageData['rows'] ?? []) !== []): ?>
    <section class="panel-card">
        <div class="d-flex align-items-center justify-content-between gap-3 mb-3">
            <div>
                <h2 class="h5 mb-1"><?= app_escape($pageTitle) ?></h2>
                <p class="text-muted small mb-0">Information from records linked to your account.</p>
            </div>
            <span class="status-badge status-neutral"><?= count($studentPageData['rows']) ?> records</span>
        </div>
        <?php app_render_component('data-table', [
            'caption' => $pageTitle . ' for the signed-in student',
            'columns' => $studentPageData['columns'],
            'rows' => $studentPageData['rows'],
        ]); ?>
    </section>
<?php else: ?>
    <?php app_render_component('empty-state', [
        'icon' => 'bi-inbox',
        'title' => $studentPageData['empty_title'] ?? 'No records available',
        'message' => $studentPageData['empty_message'] ?? 'There are no records linked to your account.',
    ]); ?>
<?php endif; ?>

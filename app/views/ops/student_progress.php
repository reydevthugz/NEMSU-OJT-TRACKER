<?php

declare(strict_types=1);
?>
<section class="panel-card mb-4">
    <div class="panel-heading"><div><h2>Requirements</h2><p>Approved documents out of those required.</p></div></div>
    <?php $reqPercent = app_progress_percent($opsData['requirements']['approved'], $opsData['requirements']['required']); ?>
    <p class="mb-2"><strong><?= (int) $opsData['requirements']['approved'] ?></strong> of <strong><?= (int) $opsData['requirements']['required'] ?></strong> approved</p>
    <div class="progress" role="progressbar" aria-label="Requirements approved" aria-valuenow="<?= $reqPercent ?>" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar" style="width: <?= $reqPercent ?>%"><?= $reqPercent ?>%</div></div>
</section>
<section class="panel-card mb-4">
    <div class="panel-heading"><div><h2>OJT hours</h2><p>Verified hours compared with each placement's required hours.</p></div></div>
    <?php if ($opsData['placements'] === []): ?>
        <?php app_render_component('empty-state', ['icon' => 'bi-graph-up', 'title' => 'No progress records', 'message' => 'Hours appear once you have a placement and verified attendance.']); ?>
    <?php else: ?>
        <?php foreach ($opsData['placements'] as $placement): ?>
            <?php $percent = app_progress_percent($placement['verified_hours'], $placement['required_hours']); ?>
            <div class="mb-4">
                <div class="d-flex justify-content-between flex-wrap gap-2 mb-1">
                    <strong><?= app_escape($placement['company_name'] . ' — ' . $placement['position_title']) ?></strong>
                    <?php app_render_component('status-badge', ['status' => $placement['status']]); ?>
                </div>
                <p class="text-muted small mb-2"><?= app_escape(app_format_hours($placement['verified_hours'])) ?> of <?= (int) $placement['required_hours'] ?> verified hours<?= $placement['start_date'] ? ' · started ' . app_escape($placement['start_date']) : '' ?></p>
                <div class="progress" role="progressbar" aria-label="Verified hours" aria-valuenow="<?= $percent ?>" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar" style="width: <?= $percent ?>%"><?= $percent ?>%</div></div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
<section class="panel-card">
    <div class="panel-heading"><div><h2>Supervisor evaluations</h2><p>Ratings are on a 1 to 5 scale.</p></div></div>
    <?php if ($opsData['evaluations'] === []): ?>
        <?php app_render_component('empty-state', ['icon' => 'bi-clipboard-check', 'title' => 'No evaluations yet', 'message' => 'Your supervisor\'s evaluation will appear here.']); ?>
    <?php else: ?>
        <?php app_render_component('data-table', [
            'caption' => 'Supervisor evaluations',
            'columns' => [
                ['key' => 'evaluation_date', 'label' => 'Date'],
                ['key' => 'company_name', 'label' => 'Company'],
                ['key' => 'supervisor_name', 'label' => 'Supervisor'],
                ['key' => 'rating', 'label' => 'Rating (1-5)'],
                ['key' => 'comments', 'label' => 'Comments'],
            ],
            'rows' => $opsData['evaluations'],
        ]); ?>
    <?php endif; ?>
</section>

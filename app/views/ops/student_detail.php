<?php

declare(strict_types=1);

require dirname(__DIR__) . '/admin/_feedback.php';
$profile = $opsData['profile'];
$readonly = !empty($opsData['readonly']);
$backRoute = $readonly ? 'adviser/students' : 'coordinator/students';
$formPage = 'coordinator/student';
?>
<section class="panel-card mb-4">
    <div class="panel-heading">
        <div><h2><?= app_escape($profile['name']) ?></h2>
            <p><?= app_escape($profile['student_number']) ?> · <?= app_escape($profile['program_code'] . ' - ' . $profile['program_name']) ?> · Year <?= (int) $profile['year_level'] ?> · <?= app_escape($profile['email']) ?></p></div>
        <a class="btn btn-outline-secondary" href="<?= app_escape(app_route_url($backRoute, $appBase)) ?>">Back to list</a>
    </div>
    <dl class="profile-summary-grid mb-0">
        <div><dt>Preferred location</dt><dd><?= app_escape($profile['preferred_location'] ?: 'Not provided') ?></dd></div>
        <div><dt>Requirements approved</dt><dd><?= (int) $opsData['requirements']['approved'] ?> of <?= (int) $opsData['requirements']['required'] ?></dd></div>
    </dl>
</section>

<section class="panel-card mb-4">
    <div class="panel-heading"><div><h2>Placements</h2></div></div>
    <?php if ($opsData['placements'] === []): ?>
        <p class="text-muted mb-0">No placements yet.</p>
    <?php else: ?>
        <?php foreach ($opsData['placements'] as &$row) { $row['progress'] = app_format_hours($row['verified_hours']) . ' / ' . (int) $row['required_hours'] . ' h'; } unset($row); ?>
        <?php app_render_component('data-table', [
            'caption' => 'Student placements',
            'columns' => [
                ['key' => 'company_name', 'label' => 'Company'], ['key' => 'position_title', 'label' => 'Position'],
                ['key' => 'status', 'label' => 'Status', 'type' => 'status'], ['key' => 'progress', 'label' => 'Verified hours'],
                ['key' => 'start_date', 'label' => 'Start'], ['key' => 'end_date', 'label' => 'End'],
            ],
            'rows' => $opsData['placements'],
        ]); ?>
    <?php endif; ?>
</section>

<?php if (!$readonly): ?>
<section class="panel-card mb-4">
    <div class="panel-heading">
        <div><h2>Suggested matches</h2>
            <p>Open positions ranked by required-skill coverage plus the student's preference rank and location. Assigning creates a <em>pending</em> placement that you then approve on the Placements page.</p></div>
        <i class="bi bi-stars panel-heading-icon" aria-hidden="true"></i>
    </div>
    <?php if ($opsData['open_placement'] !== null): ?>
        <div class="alert alert-info mb-0">This student already has a <strong><?= app_escape($opsData['open_placement']['status']) ?></strong> placement. Cancel or complete it before assigning another.</div>
    <?php elseif ($opsData['matches'] === []): ?>
        <?php app_render_component('empty-state', ['icon' => 'bi-briefcase', 'title' => 'No open positions with free slots', 'message' => 'Ask an administrator to add open positions under Company positions.']); ?>
    <?php else: ?>
        <div class="table-responsive"><table class="table data-table align-middle mb-0"><caption class="visually-hidden">Suggested positions</caption>
            <thead><tr><th scope="col">Company / position</th><th scope="col">Skill match</th><th scope="col">Preference</th><th scope="col">Slots left</th><th scope="col">Score</th><th scope="col">Assign</th></tr></thead><tbody>
            <?php foreach ($opsData['matches'] as $match): ?>
                <tr>
                    <td><strong><?= app_escape($match['company_name']) ?></strong><br><small><?= app_escape($match['title']) ?></small></td>
                    <td><?= $match['required_total'] > 0 ? (int) $match['required_matched'] . ' of ' . (int) $match['required_total'] . ' required' : 'No skills required' ?></td>
                    <td><?= $match['preference_rank'] !== null ? '#' . (int) $match['preference_rank'] : '—' ?></td>
                    <td><?= (int) $match['remaining'] ?></td>
                    <td><strong><?= (int) $match['score'] ?></strong></td>
                    <td style="min-width: 190px;">
                        <form method="post" action="<?= app_escape(app_route_url($formPage, $appBase)) ?>" class="d-flex gap-1" data-confirm="Create a pending placement at this position?">
                            <input type="hidden" name="action" value="placement_assign"><?= app_csrf_field() ?>
                            <input type="hidden" name="student_profile_id" value="<?= (int) $profile['id'] ?>">
                            <input type="hidden" name="position_id" value="<?= (int) $match['id'] ?>">
                            <label class="visually-hidden" for="hours-<?= (int) $match['id'] ?>">Required hours</label>
                            <input class="form-control form-control-sm" id="hours-<?= (int) $match['id'] ?>" type="number" name="required_hours" min="1" max="3000" value="240" style="max-width: 90px;" required>
                            <button class="btn btn-sm btn-primary" type="submit">Assign</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody></table></div>
        <p class="form-text mb-0">The number next to Assign is the required OJT hours for this student (default 240; change it to your program's requirement).</p>
    <?php endif; ?>
</section>
<?php endif; ?>

<div class="row g-4">
    <div class="col-12 col-xl-6"><section class="panel-card h-100">
        <div class="panel-heading"><div><h2>Skills</h2></div></div>
        <?php if ($opsData['skills'] === []): ?><p class="text-muted mb-0">No skills recorded.</p><?php else: ?>
            <ul class="list-unstyled mb-0"><?php foreach ($opsData['skills'] as $skill): ?><li class="d-flex justify-content-between border-bottom py-1"><span><?= app_escape($skill['skill']) ?></span><span class="text-muted"><?= (int) $skill['proficiency'] ?>/5</span></li><?php endforeach; ?></ul>
        <?php endif; ?>
    </section></div>
    <div class="col-12 col-xl-6"><section class="panel-card h-100">
        <div class="panel-heading"><div><h2>Preferences</h2></div></div>
        <?php if ($opsData['preferences'] === []): ?><p class="text-muted mb-0">No preferences recorded.</p><?php else: ?>
            <ol class="mb-0"><?php foreach ($opsData['preferences'] as $preference): ?><li><?= app_escape(($preference['company_name'] ?? '—') . ($preference['position_title'] ? ' — ' . $preference['position_title'] : '')) ?></li><?php endforeach; ?></ol>
        <?php endif; ?>
    </section></div>
    <div class="col-12 col-xl-6"><section class="panel-card h-100">
        <div class="panel-heading"><div><h2>Requirement submissions</h2></div></div>
        <?php if ($opsData['submissions'] === []): ?><p class="text-muted mb-0">Nothing submitted.</p><?php else: ?>
            <ul class="list-unstyled mb-0"><?php foreach ($opsData['submissions'] as $submission): ?>
                <li class="d-flex justify-content-between align-items-center border-bottom py-1 gap-2">
                    <span><?= app_escape($submission['requirement']) ?> <a class="small ms-1" href="<?= app_escape(app_route_url('download/requirement', $appBase) . '&id=' . (int) $submission['id']) ?>">file</a></span>
                    <?php app_render_component('status-badge', ['status' => $submission['status']]); ?>
                </li>
            <?php endforeach; ?></ul>
        <?php endif; ?>
    </section></div>
    <div class="col-12 col-xl-6"><section class="panel-card h-100">
        <div class="panel-heading"><div><h2>Evaluations</h2></div></div>
        <?php if ($opsData['evaluations'] === []): ?><p class="text-muted mb-0">No evaluations yet.</p><?php else: ?>
            <ul class="list-unstyled mb-0"><?php foreach ($opsData['evaluations'] as $evaluation): ?>
                <li class="border-bottom py-1"><strong><?= (int) $evaluation['rating'] ?>/5</strong> — <?= app_escape($evaluation['supervisor_name']) ?>, <?= app_escape($evaluation['company_name']) ?> <small class="text-muted">(<?= app_escape($evaluation['evaluation_date']) ?>)</small><?php if (!empty($evaluation['comments'])): ?><br><small><?= app_escape($evaluation['comments']) ?></small><?php endif; ?></li>
            <?php endforeach; ?></ul>
        <?php endif; ?>
    </section></div>
</div>

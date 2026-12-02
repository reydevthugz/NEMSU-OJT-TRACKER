<?php

declare(strict_types=1);

require dirname(__DIR__) . '/admin/_feedback.php';
$placements = $opsData['placements'];
$filter = $opsData['status'];
$statuses = ['pending', 'approved', 'active', 'completed', 'rejected', 'cancelled'];
$actionsFor = [
    'pending' => [['approved', 'Approve', 'btn-primary', 'Approve this placement?'], ['rejected', 'Reject', 'btn-outline-danger', 'Reject this placement?'], ['cancelled', 'Cancel', 'btn-outline-secondary', 'Cancel this placement?']],
    'approved' => [['active', 'Start', 'btn-primary', 'Start this placement today (or the date entered)?'], ['cancelled', 'Cancel', 'btn-outline-secondary', 'Cancel this placement?']],
    'active' => [['completed', 'Complete', 'btn-primary', 'Mark this placement as completed?'], ['cancelled', 'Cancel', 'btn-outline-secondary', 'Cancel this placement?']],
];
?>
<section class="panel-card">
    <div class="panel-heading">
        <div><h2>Placement records</h2><p>Flow: Assign (student page) → <strong>Approve</strong> → <strong>Start</strong> → <strong>Complete</strong> once verified hours reach the requirement.</p></div>
        <a class="btn btn-outline-primary" href="<?= app_escape(app_route_url('download/report', $appBase) . '&type=placements') ?>"><i class="bi bi-download me-1" aria-hidden="true"></i>Export CSV</a>
    </div>
    <form method="get" class="row g-2 mb-3">
        <input type="hidden" name="page" value="coordinator/placements">
        <div class="col-12 col-md-5"><label class="visually-hidden" for="placement-search">Search</label>
            <input class="form-control" id="placement-search" name="q" value="<?= app_escape($opsData['search']) ?>" placeholder="Search student, number, or company"></div>
        <div class="col-8 col-md-3"><label class="visually-hidden" for="placement-status">Status</label>
            <select class="form-select" id="placement-status" name="status"><option value="">All statuses</option>
                <?php foreach ($statuses as $status): ?><option value="<?= $status ?>"<?= $filter === $status ? ' selected' : '' ?>><?= ucfirst($status) ?></option><?php endforeach; ?></select></div>
        <div class="col-4 col-md-4 d-flex gap-2"><button class="btn btn-outline-primary" type="submit">Filter</button>
            <a class="btn btn-outline-secondary" href="<?= app_escape(app_route_url('coordinator/placements', $appBase)) ?>">Clear</a></div>
    </form>
    <?php if ($placements === []): ?>
        <?php app_render_component('empty-state', ['icon' => 'bi-diagram-3', 'title' => 'No placements found', 'message' => 'Create a placement from a student record (Students → Open → Suggested matches).']); ?>
    <?php else: ?>
        <div class="table-responsive"><table class="table data-table align-middle"><caption class="visually-hidden">Placements</caption>
            <thead><tr><th scope="col">Student</th><th scope="col">Company / position</th><th scope="col">Status</th><th scope="col">Hours</th><th scope="col">Dates</th><th scope="col">Actions</th></tr></thead><tbody>
            <?php foreach ($placements as $placement): ?>
                <tr>
                    <td><strong><?= app_escape($placement['student_name']) ?></strong><br><small class="text-muted"><?= app_escape($placement['student_number']) ?></small></td>
                    <td><?= app_escape($placement['company_name']) ?><br><small><?= app_escape($placement['position_title']) ?></small></td>
                    <td><?php app_render_component('status-badge', ['status' => $placement['status']]); ?></td>
                    <td><?= app_escape(app_format_hours($placement['verified_hours'])) ?> / <?= (int) $placement['required_hours'] ?></td>
                    <td><small><?= app_escape($placement['start_date'] ?? '—') ?> → <?= app_escape($placement['end_date'] ?? '—') ?></small></td>
                    <td style="min-width: 250px;">
                        <?php foreach ($actionsFor[$placement['status']] ?? [] as [$to, $label, $class, $confirm]): ?>
                            <form method="post" action="<?= app_escape(app_route_url('coordinator/placements', $appBase)) ?>" class="d-inline-flex gap-1 mb-1" data-confirm="<?= app_escape($confirm) ?>">
                                <input type="hidden" name="action" value="placement_transition"><?= app_csrf_field() ?>
                                <input type="hidden" name="placement_id" value="<?= (int) $placement['id'] ?>">
                                <input type="hidden" name="to" value="<?= $to ?>">
                                <input type="hidden" name="return_status" value="<?= app_escape($filter) ?>">
                                <?php if ($to === 'active'): ?>
                                    <label class="visually-hidden" for="start-<?= (int) $placement['id'] ?>">Start date</label>
                                    <input class="form-control form-control-sm" id="start-<?= (int) $placement['id'] ?>" type="date" name="start_date" value="<?= app_escape(date('Y-m-d')) ?>" style="max-width: 150px;">
                                <?php endif; ?>
                                <?php if ($to === 'completed' && !empty($opsData['is_admin'])): ?>
                                    <label class="form-check-label small d-flex align-items-center gap-1"><input class="form-check-input mt-0" type="checkbox" name="force" value="1"> Force</label>
                                <?php endif; ?>
                                <button class="btn btn-sm <?= $class ?>" type="submit"><?= $label ?></button>
                            </form>
                        <?php endforeach; ?>
                        <a class="btn btn-sm btn-outline-secondary mb-1" href="<?= app_escape(app_route_url('coordinator/student', $appBase) . '&id=' . (int) $placement['student_profile_id']) ?>">Student</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody></table></div>
    <?php endif; ?>
</section>

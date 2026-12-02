<?php

declare(strict_types=1);

require dirname(__DIR__) . '/admin/_feedback.php';
$queue = $opsData['queue'];
$filter = $opsData['status'];
$tabs = ['waiting' => 'Waiting for review', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'];
?>
<section class="panel-card">
    <div class="panel-heading"><div><h2>Requirement submissions</h2><p>Open the file, then approve it or reject it with remarks the student can act on.</p></div></div>
    <ul class="nav nav-pills mb-3">
        <?php foreach ($tabs as $key => $label): ?>
            <li class="nav-item"><a class="nav-link<?= $filter === $key ? ' active' : '' ?>" href="<?= app_escape(app_route_url('coordinator/requirements', $appBase) . '&status=' . $key) ?>"><?= app_escape($label) ?></a></li>
        <?php endforeach; ?>
    </ul>
    <?php if ($queue === []): ?>
        <?php app_render_component('empty-state', ['icon' => 'bi-files', 'title' => 'Nothing here', 'message' => 'No submissions match this view.']); ?>
    <?php else: ?>
        <div class="table-responsive"><table class="table data-table align-middle"><caption class="visually-hidden">Requirement submissions</caption>
            <thead><tr><th scope="col">Student</th><th scope="col">Requirement</th><th scope="col">Submitted</th><th scope="col">Status</th><th scope="col">Review</th></tr></thead><tbody>
            <?php foreach ($queue as $item): ?>
                <tr>
                    <td><strong><?= app_escape($item['student_name']) ?></strong><br><small class="text-muted"><?= app_escape($item['student_number']) ?></small></td>
                    <td><?= app_escape($item['requirement']) ?><br><a class="small" href="<?= app_escape(app_route_url('download/requirement', $appBase) . '&id=' . (int) $item['id']) ?>">Open file</a></td>
                    <td><small><?= app_escape($item['submitted_at']) ?></small></td>
                    <td><?php app_render_component('status-badge', ['status' => $item['status']]); ?><?php if (!empty($item['remarks'])): ?><br><small class="text-muted"><?= app_escape($item['remarks']) ?></small><?php endif; ?></td>
                    <td style="min-width: 300px;">
                        <form method="post" action="<?= app_escape(app_route_url('coordinator/requirements', $appBase)) ?>">
                            <input type="hidden" name="action" value="requirement_review"><?= app_csrf_field() ?>
                            <input type="hidden" name="submission_id" value="<?= (int) $item['id'] ?>">
                            <input type="hidden" name="return_status" value="<?= app_escape($filter) ?>">
                            <label class="visually-hidden" for="remarks-<?= (int) $item['id'] ?>">Remarks</label>
                            <input class="form-control form-control-sm mb-1" id="remarks-<?= (int) $item['id'] ?>" name="remarks" maxlength="1000" placeholder="Remarks (required to reject)">
                            <button class="btn btn-sm btn-primary" type="submit" name="decision" value="approved">Approve</button>
                            <button class="btn btn-sm btn-outline-danger" type="submit" name="decision" value="rejected">Reject</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody></table></div>
    <?php endif; ?>
</section>

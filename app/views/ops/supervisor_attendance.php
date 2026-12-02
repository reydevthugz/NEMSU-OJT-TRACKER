<?php

declare(strict_types=1);

require dirname(__DIR__) . '/admin/_feedback.php';
$records = $opsData['records'];
$filter = $opsData['status'];
$tabs = ['pending' => 'Pending', 'verified' => 'Verified', 'rejected' => 'Rejected', 'all' => 'All'];
?>
<section class="panel-card">
    <div class="panel-heading"><div><h2>Trainee attendance</h2><p>Only completed days (time in and time out) at your linked companies. Verified hours count toward the student's requirement.</p></div></div>
    <ul class="nav nav-pills mb-3">
        <?php foreach ($tabs as $key => $label): ?>
            <li class="nav-item"><a class="nav-link<?= $filter === $key ? ' active' : '' ?>" href="<?= app_escape(app_route_url('supervisor/attendance', $appBase) . '&status=' . $key) ?>"><?= app_escape($label) ?></a></li>
        <?php endforeach; ?>
    </ul>
    <?php if ($records === []): ?>
        <?php app_render_component('empty-state', ['icon' => 'bi-calendar-check', 'title' => 'No attendance records', 'message' => 'Nothing matches this view.']); ?>
    <?php else: ?>
        <div class="table-responsive"><table class="table data-table align-middle"><caption class="visually-hidden">Attendance</caption>
            <thead><tr><th scope="col">Date</th><th scope="col">Student</th><th scope="col">Company</th><th scope="col">In</th><th scope="col">Out</th><th scope="col">Hours</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead><tbody>
            <?php foreach ($records as $record): ?>
                <tr>
                    <td><?= app_escape($record['attendance_date']) ?></td>
                    <td><strong><?= app_escape($record['student_name']) ?></strong><br><small class="text-muted"><?= app_escape($record['student_number']) ?></small></td>
                    <td><?= app_escape($record['company_name']) ?></td>
                    <td><?= app_escape(date('g:i A', strtotime((string) $record['time_in']))) ?></td>
                    <td><?= app_escape(date('g:i A', strtotime((string) $record['time_out']))) ?></td>
                    <td><?= app_escape(app_format_hours($record['total_hours'])) ?></td>
                    <td><?php app_render_component('status-badge', ['status' => $record['status']]); ?></td>
                    <td class="text-nowrap">
                        <form method="post" action="<?= app_escape(app_route_url('supervisor/attendance', $appBase)) ?>" class="d-inline-flex gap-1">
                            <input type="hidden" name="action" value="attendance_verify"><?= app_csrf_field() ?>
                            <input type="hidden" name="attendance_id" value="<?= (int) $record['id'] ?>">
                            <input type="hidden" name="return_status" value="<?= app_escape($filter) ?>">
                            <?php if ($record['status'] !== 'verified'): ?><button class="btn btn-sm btn-primary" type="submit" name="decision" value="verified">Verify</button><?php endif; ?>
                            <?php if ($record['status'] !== 'rejected'): ?><button class="btn btn-sm btn-outline-danger" type="submit" name="decision" value="rejected">Reject</button><?php endif; ?>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody></table></div>
    <?php endif; ?>
</section>

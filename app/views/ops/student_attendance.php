<?php

declare(strict_types=1);

$placement = $opsData['placement'];
$record = $opsData['record'];
?>
<?php if ($placement === null): ?>
    <?php app_render_component('empty-state', [
        'icon' => 'bi-calendar-check',
        'title' => 'No active placement',
        'message' => 'You can record attendance once the coordinator approves and starts your placement.',
    ]); ?>
<?php else: ?>
    <section class="panel-card mb-4">
        <div class="panel-heading">
            <div>
                <h2>Today — <?= app_escape(date('l, F j, Y', strtotime($opsData['today']))) ?></h2>
                <p><?= app_escape($placement['company_name'] . ' — ' . $placement['position_title']) ?> · Required <?= (int) $placement['required_hours'] ?> hours</p>
            </div>
            <i class="bi bi-calendar-check panel-heading-icon" aria-hidden="true"></i>
        </div>
        <dl class="profile-summary-grid mb-3">
            <div><dt>Time in</dt><dd><?= $record !== null && $record['time_in'] !== null ? app_escape(date('g:i A', strtotime((string) $record['time_in']))) : '—' ?></dd></div>
            <div><dt>Time out</dt><dd><?= $record !== null && $record['time_out'] !== null ? app_escape(date('g:i A', strtotime((string) $record['time_out']))) : '—' ?></dd></div>
            <div><dt>Hours today</dt><dd><?= $record !== null && $record['time_out'] !== null ? app_escape(app_format_hours($record['total_hours'])) : '—' ?></dd></div>
            <div><dt>Status</dt><dd><?php app_render_component('status-badge', ['status' => $record['status'] ?? 'Not started']); ?></dd></div>
        </dl>
        <?php if ($record === null): ?>
            <form method="post" action="<?= app_escape(app_route_url('student/attendance', $appBase)) ?>" data-confirm="Record your time in now?">
                <input type="hidden" name="action" value="student_time_in"><?= app_csrf_field() ?>
                <button class="btn btn-primary" type="submit"><i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i>Time in</button>
            </form>
        <?php elseif ($record['time_out'] === null): ?>
            <form method="post" action="<?= app_escape(app_route_url('student/attendance', $appBase)) ?>" data-confirm="Record your time out now?">
                <input type="hidden" name="action" value="student_time_out"><?= app_csrf_field() ?>
                <button class="btn btn-secondary" type="submit"><i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i>Time out</button>
            </form>
        <?php else: ?>
            <p class="text-muted mb-0">You have completed today's attendance. Your supervisor will verify the hours.</p>
        <?php endif; ?>
    </section>
<?php endif; ?>
<section class="panel-card">
    <div class="panel-heading"><div><h2>Attendance history</h2><p>Only hours verified by your supervisor count toward your required hours.</p></div></div>
    <?php if (($studentPageData['rows'] ?? []) === []): ?>
        <?php app_render_component('empty-state', ['icon' => 'bi-calendar-check', 'title' => 'No attendance records', 'message' => 'Your daily entries will appear here.']); ?>
    <?php else: ?>
        <?php app_render_component('data-table', [
            'caption' => 'Attendance history',
            'columns' => $studentPageData['columns'],
            'rows' => $studentPageData['rows'],
        ]); ?>
    <?php endif; ?>
</section>

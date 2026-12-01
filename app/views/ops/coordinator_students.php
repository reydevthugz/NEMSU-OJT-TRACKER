<?php

declare(strict_types=1);

require dirname(__DIR__) . '/admin/_feedback.php';
$students = $opsData['students'];
$advisers = $opsData['advisers'];
?>
<section class="panel-card">
    <div class="panel-heading"><div><h2>Students</h2><p><?= count($students) ?> student(s) shown.</p></div></div>
    <form method="get" class="row g-2 mb-3">
        <input type="hidden" name="page" value="coordinator/students">
        <div class="col-12 col-md-6"><label class="visually-hidden" for="student-search">Search students</label>
            <input class="form-control" id="student-search" name="q" value="<?= app_escape($opsData['search']) ?>" placeholder="Search name, student number, or email"></div>
        <div class="col-12 col-md-3 d-flex gap-2"><button class="btn btn-outline-primary" type="submit">Search</button>
            <a class="btn btn-outline-secondary" href="<?= app_escape(app_route_url('coordinator/students', $appBase)) ?>">Clear</a></div>
    </form>
    <?php if ($students === []): ?>
        <?php app_render_component('empty-state', ['icon' => 'bi-mortarboard', 'title' => 'No students found', 'message' => 'Students appear here after they register.']); ?>
    <?php else: ?>
        <div class="table-responsive"><table class="table data-table align-middle"><caption class="visually-hidden">Students</caption>
            <thead><tr><th scope="col">Student</th><th scope="col">Program / year</th><th scope="col">Placement</th><th scope="col">Requirements</th><th scope="col">Verified hrs</th><th scope="col">Adviser</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead><tbody>
            <?php foreach ($students as $student): ?>
                <tr>
                    <td><strong><?= app_escape($student['name']) ?></strong><br><small class="text-muted"><?= app_escape($student['student_number']) ?></small></td>
                    <td><?= app_escape($student['program_code']) ?> · Y<?= (int) $student['year_level'] ?></td>
                    <td><?php app_render_component('status-badge', ['status' => $student['placement_status'] ?? 'Not assigned']); ?></td>
                    <td><?= (int) $student['approved_requirements'] ?> approved</td>
                    <td><?= app_escape(app_format_hours($student['verified_hours'])) ?></td>
                    <td style="min-width: 220px;">
                        <form method="post" action="<?= app_escape(app_route_url('coordinator/students', $appBase)) ?>" class="d-flex gap-1">
                            <input type="hidden" name="action" value="adviser_assign"><?= app_csrf_field() ?>
                            <input type="hidden" name="student_profile_id" value="<?= (int) $student['id'] ?>">
                            <label class="visually-hidden" for="adviser-<?= (int) $student['id'] ?>">Adviser for <?= app_escape($student['name']) ?></label>
                            <select class="form-select form-select-sm" id="adviser-<?= (int) $student['id'] ?>" name="adviser_user_id">
                                <option value="0">— none —</option>
                                <?php foreach ($advisers as $adviser): ?>
                                    <option value="<?= (int) $adviser['id'] ?>"<?= (int) ($student['adviser_user_id'] ?? 0) === (int) $adviser['id'] ? ' selected' : '' ?>><?= app_escape($adviser['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="btn btn-sm btn-outline-primary" type="submit">Set</button>
                        </form>
                    </td>
                    <td class="text-nowrap"><a class="btn btn-sm btn-primary" href="<?= app_escape(app_route_url('coordinator/student', $appBase) . '&id=' . (int) $student['id']) ?>">Open</a></td>
                </tr>
            <?php endforeach; ?>
        </tbody></table></div>
        <?php if ($advisers === []): ?><p class="text-muted small mb-0">No adviser accounts exist yet. An administrator can create them under User accounts.</p><?php endif; ?>
    <?php endif; ?>
</section>

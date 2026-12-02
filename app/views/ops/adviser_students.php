<?php

declare(strict_types=1);

$students = $opsData['students'];
?>
<section class="panel-card">
    <div class="panel-heading"><div><h2>Advisees</h2><p><?= count($students) ?> student(s) assigned by the coordinator.</p></div></div>
    <form method="get" class="row g-2 mb-3">
        <input type="hidden" name="page" value="adviser/students">
        <div class="col-12 col-md-6"><label class="visually-hidden" for="advisee-search">Search</label>
            <input class="form-control" id="advisee-search" name="q" value="<?= app_escape($opsData['search']) ?>" placeholder="Search name, number, or email"></div>
        <div class="col-12 col-md-3 d-flex gap-2"><button class="btn btn-outline-primary" type="submit">Search</button>
            <a class="btn btn-outline-secondary" href="<?= app_escape(app_route_url('adviser/students', $appBase)) ?>">Clear</a></div>
    </form>
    <?php if ($students === []): ?>
        <?php app_render_component('empty-state', ['icon' => 'bi-person-workspace', 'title' => 'No advisees', 'message' => 'The OJT coordinator assigns students to advisers.']); ?>
    <?php else: ?>
        <div class="table-responsive"><table class="table data-table align-middle"><caption class="visually-hidden">Advisees</caption>
            <thead><tr><th scope="col">Student</th><th scope="col">Program / year</th><th scope="col">Placement</th><th scope="col">Requirements</th><th scope="col">Verified hrs</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead><tbody>
            <?php foreach ($students as $student): ?>
                <tr>
                    <td><strong><?= app_escape($student['name']) ?></strong><br><small class="text-muted"><?= app_escape($student['student_number']) ?></small></td>
                    <td><?= app_escape($student['program_code']) ?> · Y<?= (int) $student['year_level'] ?></td>
                    <td><?php app_render_component('status-badge', ['status' => $student['placement_status'] ?? 'Not assigned']); ?></td>
                    <td><?= (int) $student['approved_requirements'] ?> approved</td>
                    <td><?= app_escape(app_format_hours($student['verified_hours'])) ?></td>
                    <td><a class="btn btn-sm btn-primary" href="<?= app_escape(app_route_url('adviser/student', $appBase) . '&id=' . (int) $student['id']) ?>">View</a></td>
                </tr>
            <?php endforeach; ?>
        </tbody></table></div>
    <?php endif; ?>
</section>

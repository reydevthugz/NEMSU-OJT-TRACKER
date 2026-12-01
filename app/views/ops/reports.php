<?php

declare(strict_types=1);

$csv = static fn (string $type): string => app_route_url('download/report', $appBase) . '&type=' . $type;
?>
<section class="panel-card mb-4">
    <div class="panel-heading"><div><h2>Placement status</h2><p>All placements grouped by status.</p></div></div>
    <?php if ($opsData['placement_status'] === []): ?><p class="text-muted mb-0">No placements yet.</p><?php else: ?>
        <?php app_render_component('data-table', ['caption' => 'Placement status totals', 'columns' => [['key' => 'status', 'label' => 'Status', 'type' => 'status'], ['key' => 'total', 'label' => 'Placements']], 'rows' => $opsData['placement_status']]); ?>
    <?php endif; ?>
</section>
<section class="panel-card mb-4">
    <div class="panel-heading"><div><h2>Student progress</h2><p>Latest placement, verified hours, and average supervisor rating per student.</p></div>
        <a class="btn btn-outline-primary" href="<?= app_escape($csv('students')) ?>"><i class="bi bi-download me-1" aria-hidden="true"></i>CSV</a></div>
    <?php if ($opsData['students'] === []): ?><p class="text-muted mb-0">No students yet.</p><?php else: ?>
        <?php foreach ($opsData['students'] as &$row) { $row['progress'] = $row['required_hours'] !== null ? app_format_hours($row['verified_hours']) . ' / ' . (int) $row['required_hours'] : '—'; $row['placement_status'] = $row['placement_status'] ?? 'Not assigned'; $row['average_rating'] = $row['average_rating'] ?? '—'; $row['company_name'] = $row['company_name'] ?? '—'; } unset($row); ?>
        <?php app_render_component('data-table', ['caption' => 'Student progress', 'columns' => [
            ['key' => 'student_name', 'label' => 'Student'], ['key' => 'student_number', 'label' => 'Number'], ['key' => 'program_code', 'label' => 'Program'],
            ['key' => 'company_name', 'label' => 'Company'], ['key' => 'placement_status', 'label' => 'Placement', 'type' => 'status'],
            ['key' => 'progress', 'label' => 'Verified / required hrs'], ['key' => 'average_rating', 'label' => 'Avg rating'],
        ], 'rows' => $opsData['students']]); ?>
    <?php endif; ?>
</section>
<section class="panel-card mb-4">
    <div class="panel-heading"><div><h2>Company utilization</h2><p>Slots versus committed and completed placements.</p></div>
        <a class="btn btn-outline-primary" href="<?= app_escape($csv('companies')) ?>"><i class="bi bi-download me-1" aria-hidden="true"></i>CSV</a></div>
    <?php if ($opsData['companies'] === []): ?><p class="text-muted mb-0">No companies yet.</p><?php else: ?>
        <?php app_render_component('data-table', ['caption' => 'Company utilization', 'columns' => [
            ['key' => 'company_name', 'label' => 'Company'], ['key' => 'positions', 'label' => 'Positions'], ['key' => 'total_slots', 'label' => 'Total slots'],
            ['key' => 'committed', 'label' => 'Pending / approved / active'], ['key' => 'completed', 'label' => 'Completed'],
        ], 'rows' => $opsData['companies']]); ?>
    <?php endif; ?>
</section>
<section class="panel-card">
    <div class="panel-heading"><div><h2>Requirement completion</h2><p>Submissions per requirement type.</p></div>
        <a class="btn btn-outline-primary" href="<?= app_escape($csv('requirements')) ?>"><i class="bi bi-download me-1" aria-hidden="true"></i>CSV</a></div>
    <?php if ($opsData['requirements'] === []): ?><p class="text-muted mb-0">No requirement types yet.</p><?php else: ?>
        <?php app_render_component('data-table', ['caption' => 'Requirement completion', 'columns' => [
            ['key' => 'requirement', 'label' => 'Requirement'], ['key' => 'submissions', 'label' => 'Submissions'], ['key' => 'approved', 'label' => 'Approved'],
            ['key' => 'awaiting', 'label' => 'Awaiting review'], ['key' => 'rejected', 'label' => 'Rejected'],
        ], 'rows' => $opsData['requirements']]); ?>
    <?php endif; ?>
</section>

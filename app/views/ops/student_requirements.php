<?php

declare(strict_types=1);
?>
<section class="panel-card">
    <div class="panel-heading">
        <div><h2>Requirement checklist</h2><p>Upload each document as PDF, JPG, PNG, DOC, or DOCX (maximum <?= (int) $opsData['max_mb'] ?> MB). You can resubmit only a requirement that was rejected.</p></div>
        <i class="bi bi-files panel-heading-icon" aria-hidden="true"></i>
    </div>
    <?php if ($opsData['overview'] === []): ?>
        <?php app_render_component('empty-state', ['icon' => 'bi-files', 'title' => 'No requirements configured', 'message' => 'An administrator has not set up requirement types yet.']); ?>
    <?php else: ?>
        <div class="table-responsive"><table class="table data-table align-middle mb-0"><caption class="visually-hidden">Requirement checklist</caption>
            <thead><tr><th scope="col">Requirement</th><th scope="col">Status</th><th scope="col">Remarks</th><th scope="col">Submitted</th><th scope="col">Upload</th></tr></thead><tbody>
            <?php foreach ($opsData['overview'] as $type): ?>
                <?php $submission = $type['submission']; ?>
                <tr>
                    <td>
                        <strong><?= app_escape($type['name']) ?></strong>
                        <?php if (!empty($type['description'])): ?><br><small class="text-muted"><?= app_escape($type['description']) ?></small><?php endif; ?>
                    </td>
                    <td><?php app_render_component('status-badge', ['status' => $submission['status'] ?? 'Not submitted']); ?></td>
                    <td><?= app_escape($submission['remarks'] ?? '—') ?></td>
                    <td>
                        <?php if ($submission !== null): ?>
                            <?= app_escape($submission['submitted_at']) ?><br>
                            <a class="small" href="<?= app_escape(app_route_url('download/requirement', $appBase) . '&id=' . (int) $submission['id']) ?>">Download file</a>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                    <td style="min-width: 240px;">
                        <?php if ($type['can_submit']): ?>
                            <form method="post" enctype="multipart/form-data" action="<?= app_escape(app_route_url('student/requirements', $appBase)) ?>" class="d-flex gap-2">
                                <input type="hidden" name="action" value="student_requirement_upload">
                                <?= app_csrf_field() ?>
                                <input type="hidden" name="requirement_type_id" value="<?= (int) $type['id'] ?>">
                                <label class="visually-hidden" for="doc-<?= (int) $type['id'] ?>">File for <?= app_escape($type['name']) ?></label>
                                <input class="form-control form-control-sm" id="doc-<?= (int) $type['id'] ?>" type="file" name="document" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" required>
                                <button class="btn btn-sm btn-primary" type="submit"><?= $submission === null ? 'Upload' : 'Resubmit' ?></button>
                            </form>
                        <?php else: ?>
                            <span class="text-muted small"><?= ($submission['status'] ?? '') === 'approved' ? 'Approved — no action needed' : 'Waiting for review' ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody></table></div>
    <?php endif; ?>
</section>

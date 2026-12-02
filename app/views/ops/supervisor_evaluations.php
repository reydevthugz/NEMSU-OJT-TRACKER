<?php

declare(strict_types=1);

require dirname(__DIR__) . '/admin/_feedback.php';
$placements = $opsData['placements'];
?>
<section class="panel-card">
    <div class="panel-heading"><div><h2>Active and completed trainees</h2><p>Rate performance from 1 (poor) to 5 (excellent). You can update your evaluation later.</p></div></div>
    <?php if ($placements === []): ?>
        <?php app_render_component('empty-state', ['icon' => 'bi-clipboard-check', 'title' => 'No trainees to evaluate', 'message' => 'Trainees appear here once their placement at your company is active.']); ?>
    <?php else: ?>
        <?php foreach ($placements as $placement): ?>
            <article class="border rounded p-3 mb-3">
                <div class="d-flex justify-content-between flex-wrap gap-2 mb-2">
                    <div><strong><?= app_escape($placement['student_name']) ?></strong> <small class="text-muted"><?= app_escape($placement['student_number']) ?></small><br>
                        <small><?= app_escape($placement['company_name'] . ' — ' . $placement['position_title']) ?> · <?= app_escape(app_format_hours($placement['verified_hours'])) ?> / <?= (int) $placement['required_hours'] ?> verified hrs</small></div>
                    <div><?php app_render_component('status-badge', ['status' => $placement['status']]); ?><?php if ($placement['evaluation_id'] !== null): ?> <span class="status-badge status-success">Evaluated <?= app_escape($placement['evaluation_date']) ?></span><?php endif; ?></div>
                </div>
                <form method="post" action="<?= app_escape(app_route_url('supervisor/evaluations', $appBase)) ?>" class="row g-2 align-items-end">
                    <input type="hidden" name="action" value="evaluation_save"><?= app_csrf_field() ?>
                    <input type="hidden" name="placement_id" value="<?= (int) $placement['id'] ?>">
                    <div class="col-12 col-md-2"><label class="form-label small" for="rating-<?= (int) $placement['id'] ?>">Rating</label>
                        <select class="form-select" id="rating-<?= (int) $placement['id'] ?>" name="rating" required>
                            <option value="">—</option>
                            <?php for ($rating = 5; $rating >= 1; $rating--): ?><option value="<?= $rating ?>"<?= (int) ($placement['rating'] ?? 0) === $rating ? ' selected' : '' ?>><?= $rating ?></option><?php endfor; ?>
                        </select></div>
                    <div class="col-12 col-md-8"><label class="form-label small" for="comments-<?= (int) $placement['id'] ?>">Comments</label>
                        <textarea class="form-control" id="comments-<?= (int) $placement['id'] ?>" name="comments" rows="2" maxlength="2000"><?= app_escape($placement['comments'] ?? '') ?></textarea></div>
                    <div class="col-12 col-md-2"><button class="btn btn-primary w-100" type="submit"><?= $placement['evaluation_id'] === null ? 'Submit' : 'Update' ?></button></div>
                </form>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

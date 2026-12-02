<?php

declare(strict_types=1);
?>
<section class="panel-card mb-4">
    <div class="panel-heading">
        <div><h2>Add a preferred position</h2><p>Preferences are ranked in the order you add them (priority 1 is your first choice). The coordinator sees them when matching you.</p></div>
        <i class="bi bi-heart panel-heading-icon" aria-hidden="true"></i>
    </div>
    <?php if ($opsData['positions'] === []): ?>
        <?php app_render_component('empty-state', ['icon' => 'bi-briefcase', 'title' => 'No open positions', 'message' => 'No company has an open position right now. Please check back later.']); ?>
    <?php else: ?>
        <form method="post" action="<?= app_escape(app_route_url('student/preferences', $appBase)) ?>" class="row g-3 align-items-end">
            <input type="hidden" name="action" value="student_preference_add">
            <?= app_csrf_field() ?>
            <div class="col-12 col-md-9">
                <label class="form-label" for="preference-position">Open position</label>
                <select class="form-select" id="preference-position" name="position_id" required>
                    <option value="">Choose a position</option>
                    <?php foreach ($opsData['positions'] as $position): ?>
                        <option value="<?= (int) $position['id'] ?>"><?= app_escape($position['company_name'] . ' — ' . $position['title'] . ' (' . $position['remaining'] . ' slot(s) left)') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-3"><button class="btn btn-primary w-100" type="submit">Add preference</button></div>
        </form>
    <?php endif; ?>
</section>
<section class="panel-card">
    <div class="panel-heading"><div><h2>My preferences</h2><p><?= count($opsData['mine']) ?> of 10 used.</p></div></div>
    <?php if ($opsData['mine'] === []): ?>
        <?php app_render_component('empty-state', ['icon' => 'bi-heart', 'title' => 'No company preferences', 'message' => 'Add the positions you would like above.']); ?>
    <?php else: ?>
        <div class="table-responsive"><table class="table data-table align-middle mb-0"><caption class="visually-hidden">My preferences</caption>
            <thead><tr><th scope="col">Priority</th><th scope="col">Company</th><th scope="col">Position</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead><tbody>
            <?php foreach ($opsData['mine'] as $preference): ?>
                <tr>
                    <td><?= (int) $preference['priority'] ?></td>
                    <td><?= app_escape($preference['company_name'] ?? '—') ?></td>
                    <td><?= app_escape($preference['position_title'] ?? 'Any position') ?></td>
                    <td class="text-end">
                        <form method="post" action="<?= app_escape(app_route_url('student/preferences', $appBase)) ?>" data-confirm="Remove this preference?">
                            <input type="hidden" name="action" value="student_preference_remove">
                            <?= app_csrf_field() ?>
                            <input type="hidden" name="preference_id" value="<?= (int) $preference['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger" type="submit">Remove</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody></table></div>
    <?php endif; ?>
</section>

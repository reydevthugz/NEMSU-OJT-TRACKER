<?php

declare(strict_types=1);

$levelNames = [1 => 'Beginner', 2 => 'Basic', 3 => 'Intermediate', 4 => 'Advanced', 5 => 'Expert'];
$mine = $opsData['mine'];
$count = count($mine);
$average = $count > 0 ? array_sum(array_map(static fn (array $row): int => (int) $row['proficiency'], $mine)) / $count : 0;
$strongest = null;
foreach ($mine as $row) {
    if ($strongest === null || (int) $row['proficiency'] > (int) $strongest['proficiency']) {
        $strongest = $row;
    }
}
$skillsUrl = app_route_url('student/skills', $appBase);
?>
<section class="panel-card mb-4">
    <div class="panel-heading">
        <div><h2>Add or update a skill</h2><p>Your skills are compared with each position's required skills when you are matched to a company.</p></div>
        <i class="bi bi-lightning panel-heading-icon" aria-hidden="true"></i>
    </div>
    <?php if ($opsData['catalog'] === []): ?>
        <?php app_render_component('empty-state', ['icon' => 'bi-lightning', 'title' => 'The skills catalog is empty', 'message' => 'An administrator must add skills before you can list yours.']); ?>
    <?php else: ?>
        <form method="post" action="<?= app_escape($skillsUrl) ?>" class="row g-3">
            <input type="hidden" name="action" value="student_skill_save">
            <?= app_csrf_field() ?>
            <div class="col-12 col-lg-6">
                <label class="form-label" for="skill-id">Skill</label>
                <select class="form-select" id="skill-id" name="skill_id" required>
                    <option value="">Choose a skill</option>
                    <?php foreach ($opsData['catalog'] as $skill): ?>
                        <option value="<?= (int) $skill['id'] ?>"><?= app_escape($skill['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="form-text">Choosing a skill you already have updates its level.</div>
            </div>
            <div class="col-12">
                <span class="form-label d-block" id="level-label">How strong are you at it?</span>
                <div class="level-picker" role="radiogroup" aria-labelledby="level-label">
                    <?php foreach ($levelNames as $level => $name): ?>
                        <input type="radio" name="proficiency" id="level-<?= $level ?>" value="<?= $level ?>"<?= $level === 3 ? ' checked' : '' ?>>
                        <label for="level-<?= $level ?>"><strong><?= $level ?></strong><?= app_escape($name) ?></label>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="col-12"><button class="btn btn-primary" type="submit"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Save skill</button></div>
        </form>
    <?php endif; ?>
</section>

<section class="panel-card">
    <div class="panel-heading">
        <div><h2>My skills</h2><p>The coordinator sees these when matching you to a company.</p></div>
    </div>
    <?php if ($mine === []): ?>
        <?php app_render_component('empty-state', ['icon' => 'bi-lightning', 'title' => 'No skills added yet', 'message' => 'Add the skills you have above. Companies list the skills they need, and a better match raises your chances.']); ?>
    <?php else: ?>
        <div class="skill-summary">
            <div class="skill-summary-item"><small>Skills recorded</small><strong><?= $count ?></strong></div>
            <div class="skill-summary-item"><small>Average level</small><strong><?= app_escape(number_format($average, 1)) ?> / 5</strong></div>
            <div class="skill-summary-item"><small>Strongest skill</small><strong class="fs-6"><?= app_escape($strongest['skill']) ?></strong></div>
        </div>
        <div class="skill-grid">
            <?php foreach ($mine as $skill): ?>
                <?php $level = max(1, min(5, (int) $skill['proficiency'])); ?>
                <article class="skill-card skill-level-<?= $level ?>">
                    <div class="skill-card-head">
                        <span class="skill-avatar" aria-hidden="true"><?= app_escape(mb_strtoupper(mb_substr((string) $skill['skill'], 0, 1))) ?></span>
                        <div>
                            <h3 class="skill-card-name"><?= app_escape($skill['skill']) ?></h3>
                            <span class="skill-level-label"><?= app_escape($levelNames[$level]) ?> · <?= $level ?>/5</span>
                        </div>
                    </div>
                    <div class="skill-meter" role="img" aria-label="Proficiency <?= $level ?> out of 5">
                        <?php for ($i = 1; $i <= 5; $i++): ?><span class="<?= $i <= $level ? 'is-on' : '' ?>"></span><?php endfor; ?>
                    </div>
                    <div class="skill-card-actions">
                        <form method="post" action="<?= app_escape($skillsUrl) ?>">
                            <input type="hidden" name="action" value="student_skill_save">
                            <?= app_csrf_field() ?>
                            <input type="hidden" name="skill_id" value="<?= (int) $skill['skill_id'] ?>">
                            <label class="visually-hidden" for="lvl-<?= (int) $skill['skill_id'] ?>">Level for <?= app_escape($skill['skill']) ?></label>
                            <select class="form-select form-select-sm" id="lvl-<?= (int) $skill['skill_id'] ?>" name="proficiency">
                                <?php foreach ($levelNames as $value => $name): ?>
                                    <option value="<?= $value ?>"<?= $value === $level ? ' selected' : '' ?>><?= $value ?> - <?= app_escape($name) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="btn btn-sm btn-outline-primary" type="submit">Update</button>
                        </form>
                        <form method="post" action="<?= app_escape($skillsUrl) ?>" data-confirm="Remove this skill?">
                            <input type="hidden" name="action" value="student_skill_remove">
                            <?= app_csrf_field() ?>
                            <input type="hidden" name="skill_id" value="<?= (int) $skill['skill_id'] ?>">
                            <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Remove <?= app_escape($skill['skill']) ?>"><i class="bi bi-trash" aria-hidden="true"></i></button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

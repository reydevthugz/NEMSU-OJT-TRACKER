<?php

declare(strict_types=1);

$profile = $opsData['profile'];
?>
<section class="panel-card">
    <div class="panel-heading">
        <div><h2>My profile</h2><p>Update your name, year level, and preferred OJT location. Student number and program can only be changed by an administrator.</p></div>
        <i class="bi bi-person-vcard panel-heading-icon" aria-hidden="true"></i>
    </div>
    <dl class="profile-summary-grid mb-4">
        <div><dt>Email</dt><dd><?= app_escape($profile['email']) ?></dd></div>
        <div><dt>Student number</dt><dd><?= app_escape($profile['student_number']) ?></dd></div>
        <div><dt>Academic program</dt><dd><?= app_escape($profile['program_code'] . ' - ' . $profile['program_name']) ?></dd></div>
    </dl>
    <form method="post" action="<?= app_escape(app_route_url('student/profile', $appBase)) ?>" class="row g-3">
        <input type="hidden" name="action" value="student_profile_update">
        <?= app_csrf_field() ?>
        <div class="col-12 col-md-6">
            <label class="form-label" for="profile-name">Full name</label>
            <input class="form-control" id="profile-name" name="name" maxlength="120" value="<?= app_escape($profile['name']) ?>" required>
        </div>
        <div class="col-12 col-md-3">
            <label class="form-label" for="profile-year">Year level</label>
            <select class="form-select" id="profile-year" name="year_level" required>
                <?php for ($year = 1; $year <= 8; $year++): ?>
                    <option value="<?= $year ?>"<?= (int) $profile['year_level'] === $year ? ' selected' : '' ?>>Year <?= $year ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="col-12 col-md-9">
            <label class="form-label" for="profile-location">Preferred location</label>
            <input class="form-control" id="profile-location" name="preferred_location" maxlength="180" value="<?= app_escape($profile['preferred_location'] ?? '') ?>" placeholder="e.g. Tandag City">
            <div class="form-text">Used as a small bonus when the coordinator matches you to a company address.</div>
        </div>
        <div class="col-12"><button class="btn btn-primary" type="submit">Save profile</button></div>
    </form>
</section>

<?php

declare(strict_types=1);

require dirname(__DIR__) . '/admin/_feedback.php';
$items = $opsData['items'] ?? [];
?>
<section class="panel-card">
    <div class="panel-heading">
        <div><h2>Your notifications</h2><p>Latest 100 notices. <?= (int) ($unreadNotifications ?? 0) ?> unread.</p></div>
        <?php if (($unreadNotifications ?? 0) > 0): ?>
            <form method="post" action="<?= app_escape(app_route_url('notifications', $appBase)) ?>">
                <input type="hidden" name="action" value="notifications_mark_read"><?= app_csrf_field() ?>
                <button class="btn btn-outline-primary" type="submit">Mark all as read</button>
            </form>
        <?php endif; ?>
    </div>
    <?php app_render_component('notification-list', ['notifications' => $items, 'emptyMessage' => 'Notifications addressed to your account will appear here.']); ?>
</section>

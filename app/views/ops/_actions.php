<?php

declare(strict_types=1);

$actionItems = $dashboardExtras['actions'] ?? [];
?>
<?php if ($actionItems !== []): ?>
    <section class="panel-card mb-4" aria-labelledby="action-queue-heading">
        <div class="panel-heading">
            <div><h2 id="action-queue-heading">What needs attention</h2><p>Shortcuts to the work waiting for you.</p></div>
        </div>
        <div class="list-group list-group-flush">
            <?php foreach ($actionItems as [$label, $count, $route, $icon]): ?>
                <a class="list-group-item list-group-item-action d-flex align-items-center justify-content-between gap-3" href="<?= app_escape(app_route_url($route, $appBase)) ?>">
                    <span><i class="bi <?= app_escape($icon) ?> me-2" aria-hidden="true"></i><?= app_escape($label) ?></span>
                    <?php if ($count !== ''): ?>
                        <span class="badge rounded-pill <?= is_int($count) && $count > 0 ? 'text-bg-warning' : 'text-bg-light' ?>"><?= app_escape($count) ?></span>
                    <?php else: ?>
                        <i class="bi bi-chevron-right text-muted" aria-hidden="true"></i>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

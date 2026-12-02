<?php

declare(strict_types=1);

$variant = $variant ?? 'app';
?>
<footer class="app-footer">
    <span class="footer-brand">
        <?php app_render_component('brand-logo', ['appBase' => $appBase]); ?>
        <span>
            <?php if ($variant === 'public'): ?>
                NEMSU OJT TRACKER <span class="footer-divider">·</span> North Eastern Mindanao State University
            <?php else: ?>
                NEMSU OJT TRACKER <span class="footer-divider">·</span> Role-protected workspace
            <?php endif; ?>
        </span>
    </span>
    <span>On-the-Job Training Placement and Monitoring System</span>
</footer>

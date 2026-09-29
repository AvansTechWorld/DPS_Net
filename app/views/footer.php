<?php if (!defined('DPS_NET')) { http_response_code(404); exit; } ?>
        <footer class="app-footer">
            DPS Net <?= h(APP_VERSION) ?> &middot; Reports are retained for <?= (int)RETENTION_MONTHS ?> months
            &middot; <a href="<?= h(base_path()) ?>privacy.php">How your data is handled</a>
        </footer>
      </div>
    </main>
</div>

<?php
// ---------------------------------------------------------
// §6a: mobile bottom tab bar. Built from the same $nav_items
// array each portal page already defines for the sidebar --
// no separate list to maintain or let drift out of sync.
// Capped at 3 real tabs + a "Menu" tab (reuses the existing
// hamburger/sidebar toggle) to respect the <=4-tab, >=48px
// touch-target rule for small screens; anything past the first
// 3 nav items is still reachable via Menu, never hidden outright.
// Hidden entirely on desktop widths (see style.css); Sign out
// stays in the sidebar rather than the tab bar, so it can't be
// tapped by accident while reaching for something else.
$tab_bar_items = array_slice($nav_items ?? [], 0, 3);
$tab_bar_overflow = array_slice($nav_items ?? [], 3);
?>
<?php if (!empty($nav_items)): ?>
<nav class="tab-bar tab-bar--<?= h($accent ?? 'public') ?>" aria-label="Primary">
    <?php foreach ($tab_bar_items as $item): ?>
        <a class="tab-bar-item <?= $active_tab === $item['key'] ? 'is-active' : '' ?>"
           href="<?= h($item['url']) ?>">
            <?= nav_icon($item['icon'] ?? null, 'tab-icon') ?>
            <span><?= h($item['label']) ?></span>
        </a>
    <?php endforeach; ?>
    <?php if ($tab_bar_overflow || true): ?>
        <button type="button" class="tab-bar-item tab-bar-more" id="tab-bar-more"
                aria-label="Open menu" aria-expanded="false">
            <?= nav_icon('menu', 'tab-icon') ?>
            <span>Menu</span>
        </button>
    <?php endif; ?>
</nav>
<?php endif; ?>

<script src="<?= h(base_path()) ?>assets/theme-toggle.js"></script>
<script src="<?= h(base_path()) ?>assets/density-toggle.js"></script>
<script src="<?= h(base_path()) ?>assets/app.js"></script>
</body>
</html>

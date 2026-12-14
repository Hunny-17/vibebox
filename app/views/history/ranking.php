<?php if (!$ranking): ?>
    <p class="listen-muted">Not enough matching data.</p>
<?php else: ?>
    <ol class="listen-ranking">
        <?php foreach ($ranking as $rank): ?>
            <li><div><strong><?= htmlspecialchars($rank['label']) ?></strong>
                <?php if (!empty($rank['detail'])): ?><small><?= htmlspecialchars($rank['detail']) ?></small><?php endif; ?>
            </div><span><?= number_format((int) $rank['plays']) ?></span></li>
        <?php endforeach; ?>
    </ol>
<?php endif; ?>

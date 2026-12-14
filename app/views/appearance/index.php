<?php require __DIR__.'/../partials/head.php'; ?>
<body><div class="app-layout">
<?php $active='profile'; require __DIR__.'/../partials/sidebar.php'; ?>
<main class="main-content signature-studio" data-signature-studio>
    <header><a href="<?= BASE_URL ?>/profile">Settings</a> / Appearance<h1>Icon Studio</h1></header>
    <form data-icon-form aria-label="Icon appearance">
        <div class="signature-controls">
            <label>Palette<select name="palette"><option value="bright">Bright Signature</option><option value="original">Vibrant Original</option><option value="purple">Purple Identity</option><option value="ocean">Ocean Bloom</option><option value="sunset">Sunset Pop</option><option value="jewel">Jewel Tone</option></select></label>
            <label>Outline<select name="outline"><option value="1">Thin</option><option value="2" selected>Medium</option><option value="3">Strong</option></select></label>
            <label>Caption<select name="caption"><option value="400">Regular</option><option value="500" selected>Medium</option><option value="600">Semibold</option></select></label>
            <label>Shape<select name="shape"><option value="21">Rounded Square</option><option value="13">Soft Square</option><option value="40">Circle</option></select></label>
            <label>Motion<select name="motion"><option value="off">Off</option><option value="subtle">Subtle</option><option value="balanced">Balanced</option><option value="expressive" selected>Expressive</option></select></label>
            <label>Saturation <output data-value="saturation">100%</output><input type="range" min="70" max="130" value="100" name="saturation"></label>
            <label>Lightness <output data-value="lightness">0%</output><input type="range" min="-15" max="15" value="0" name="lightness"></label>
            <label>Hue shift <output data-value="hue">0°</output><input type="range" min="-180" max="180" value="0" name="hue"></label>
            <label>Preview theme<select name="previewTheme"><option value="dark">Soft Dark</option><option value="light">Clean Light</option></select></label>
            <label>Preview size<select name="previewSize"><option value="52">Compact</option><option value="76" selected>Standard</option></select></label>
        </div>
        <div class="signature-actions"><button type="submit">Apply</button><button type="button" data-icon-cancel>Cancel</button><button type="button" data-icon-reset>Restore Defaults</button></div>
        <p class="signature-status" role="status" data-icon-status></p>
    </form>
    <section class="signature-preview" data-icon-preview data-preview-theme="dark" aria-label="Bright Signature icon preview">
        <?php foreach (signatureIcons() as $id=>[$label,$svg]): ?>
            <button class="signature-preview-item" type="button" data-icon-animate>
                <?= signatureIcon($id) ?><span class="signature-caption"><?= htmlspecialchars($label,ENT_QUOTES,'UTF-8') ?></span>
                <small aria-hidden="true" data-icon-color></small>
            </button>
        <?php endforeach; ?>
    </section>
</main></div>
<?php require __DIR__.'/../partials/player_bar.php'; ?>
</body></html>

<?php
$escape = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$registerUrl = BASE_URL . '/register?from=landing';
$loginUrl = BASE_URL . '/login';
$coverUrl = static function (mixed $path): ?string {
    $filename = basename((string) $path);
    if ($filename === '' || !is_file(__DIR__ . '/../../../public/uploads/covers/' . $filename)) {
        return null;
    }
    return COVER_URL . rawurlencode($filename);
};
$duration = static function (mixed $seconds): string {
    $total = max(0, (int) $seconds);
    return sprintf('%d:%02d', intdiv($total, 60), $total % 60);
};

$visualItems = [];
foreach ($heroCovers ?? array_merge($albums, $songs) as $item) {
    $url = $coverUrl($item['cover_path'] ?? null);
    if ($url !== null) {
        $visualItems[] = [
            'url' => $url,
            'title' => (string) ($item['title'] ?? 'Vibebox'),
            'artist' => (string) ($item['artist'] ?? ''),
        ];
    }
    if (count($visualItems) === 3) {
        break;
    }
}
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#f6f7fb">
    <meta name="description" content="Vibebox giúp bạn khám phá, lưu và sắp xếp âm nhạc theo cách của riêng mình.">
    <title>Vibebox - Không gian âm nhạc của bạn</title>
    <link rel="icon" href="<?= ASSET_URL ?>/assets/icons/icon.svg" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&amp;display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= ASSET_URL ?>/assets/css/landing.css?v=20260716-8">
</head>
<body class="landing-page">
    <a class="skip-link" href="#main-content">Đi tới nội dung chính</a>

    <header class="landing-header" aria-label="Điều hướng chính">
        <div class="landing-shell landing-header__inner">
            <a class="landing-brand" href="<?= BASE_URL ?>/" aria-label="Vibebox - Trang chủ">
                <span class="landing-brand__mark" aria-hidden="true">
                    <img src="<?= ASSET_URL ?>/assets/icons/icon.svg" alt="" width="24" height="24">
                </span>
                <span>Vibebox</span>
            </a>
            <nav class="landing-header__actions" aria-label="Tài khoản">
                <a class="landing-login" href="<?= BASE_URL ?>/discover">Khám phá</a>
                <a class="landing-login" href="<?= $escape($loginUrl) ?>">Đăng nhập</a>
                <a class="landing-button landing-button--small" href="<?= $escape($registerUrl) ?>">Đăng ký</a>
            </nav>
        </div>
    </header>

    <main id="main-content">
        <section class="landing-hero" aria-labelledby="landing-title">
            <div class="landing-shell landing-hero__inner">
                <div class="landing-hero__copy">
                    <p class="landing-eyebrow">Âm nhạc của bạn, đúng nhịp của bạn</p>
                    <h1 id="landing-title">Vibebox</h1>
                    <p class="landing-hero__lead">Khám phá bài hát mới, gom những giai điệu yêu thích và mở lại đúng cảm xúc bạn đang tìm.</p>
                    <div class="landing-hero__actions">
                        <a class="landing-button" href="<?= $escape($registerUrl) ?>">Bắt đầu nghe miễn phí</a>
                        <a class="landing-text-link" href="<?= $escape($loginUrl) ?>">Tôi đã có tài khoản <span aria-hidden="true">→</span></a>
                    </div>
                </div>

                <div class="landing-hero__visual" aria-label="Một vài bìa nhạc đang có trên Vibebox">
                    <?php if ($visualItems): ?>
                        <?php foreach ($visualItems as $index => $item): ?>
                            <a class="hero-cover hero-cover--<?= $index + 1 ?>" href="<?= $escape($registerUrl) ?>" aria-label="Đăng ký để nghe <?= $escape($item['title']) ?>">
                                <img src="<?= $escape($item['url']) ?>" alt="Bìa <?= $escape($item['title']) ?>" width="460" height="460" <?= $index === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>>
                                <?php if ($index === 0): ?>
                                    <span class="hero-cover__caption">
                                        <strong><?= $escape($item['title']) ?></strong>
                                        <span><?= $escape($item['artist']) ?></span>
                                    </span>
                                <?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="hero-cover hero-cover--empty" aria-hidden="true">
                            <img src="<?= ASSET_URL ?>/assets/icons/icon.svg" alt="" width="96" height="96">
                            <span>Press play on your mood</span>
                        </div>
                    <?php endif; ?>
                    <span class="landing-hero__note" aria-hidden="true">♪</span>
                </div>
            </div>
        </section>

        <section class="landing-section landing-trending" aria-labelledby="trending-title">
            <div class="landing-shell">
                <div class="landing-section__heading">
                    <div>
                        <p class="landing-eyebrow">Được nghe nhiều</p>
                        <h2 id="trending-title">Bắt đầu từ những bài đang lên</h2>
                    </div>
                    <a class="landing-text-link landing-text-link--desktop" href="<?= $escape($registerUrl) ?>">Mở thư viện <span aria-hidden="true">→</span></a>
                </div>

                <?php if ($songs): ?>
                    <ol class="trending-list">
                        <?php foreach ($songs as $index => $song): ?>
                            <?php $songCover = $coverUrl($song['cover_path'] ?? null); ?>
                            <li>
                                <a class="trending-track" href="<?= $escape($registerUrl) ?>" aria-label="Đăng ký để nghe <?= $escape($song['title']) ?>">
                                    <span class="trending-track__rank" aria-hidden="true"><?= str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) ?></span>
                                    <span class="trending-track__cover">
                                        <?php if ($songCover): ?>
                                            <img src="<?= $escape($songCover) ?>" alt="" width="64" height="64" loading="lazy">
                                        <?php else: ?>
                                            <img src="<?= ASSET_URL ?>/assets/icons/icon.svg" alt="" width="28" height="28" loading="lazy">
                                        <?php endif; ?>
                                        <span class="trending-track__play" aria-hidden="true">▶</span>
                                    </span>
                                    <span class="trending-track__identity">
                                        <strong><?= $escape($song['title']) ?></strong>
                                        <span><?= $escape($song['artist']) ?></span>
                                    </span>
                                    <span class="trending-track__plays"><?= number_format((int) ($song['play_count'] ?? 0), 0, ',', '.') ?> lượt nghe</span>
                                    <time class="trending-track__duration" datetime="PT<?= max(0, (int) $song['duration']) ?>S"><?= $duration($song['duration']) ?></time>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php else: ?>
                    <div class="landing-empty">
                        <p>Thư viện đang chờ những giai điệu đầu tiên.</p>
                        <a class="landing-button landing-button--small" href="<?= $escape($registerUrl) ?>">Tạo tài khoản</a>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <section class="landing-section landing-albums" aria-labelledby="albums-title">
            <div class="landing-shell">
                <div class="landing-section__heading">
                    <div>
                        <p class="landing-eyebrow">Vừa cập nhật</p>
                        <h2 id="albums-title">Album mới trong hộp nhạc</h2>
                    </div>
                </div>

                <?php if ($albums): ?>
                    <div class="album-grid">
                        <?php foreach ($albums as $album): ?>
                            <?php $albumCover = $coverUrl($album['cover_path'] ?? null); ?>
                            <a class="album-tile" href="<?= $escape($registerUrl) ?>" aria-label="Đăng ký để khám phá album <?= $escape($album['title']) ?>">
                                <span class="album-tile__art">
                                    <?php if ($albumCover): ?>
                                        <img src="<?= $escape($albumCover) ?>" alt="Bìa album <?= $escape($album['title']) ?>" width="360" height="360" loading="lazy">
                                    <?php else: ?>
                                        <span class="album-tile__placeholder" aria-hidden="true"><img src="<?= ASSET_URL ?>/assets/icons/icon.svg" alt="" width="48" height="48"></span>
                                    <?php endif; ?>
                                    <span class="album-tile__play" aria-hidden="true">▶</span>
                                </span>
                                <strong><?= $escape($album['title']) ?></strong>
                                <span><?= $escape($album['artist']) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="landing-empty"><p>Album mới sẽ sớm xuất hiện tại đây.</p></div>
                <?php endif; ?>
            </div>
        </section>

        <section class="landing-library" aria-labelledby="library-title">
            <div class="landing-shell landing-library__inner">
                <div class="landing-library__intro">
                    <p class="landing-eyebrow">Giữ lại đúng cảm xúc</p>
                    <h2 id="library-title">Một thư viện lớn lên cùng cách bạn nghe</h2>
                    <p>Mỗi lần lưu, sắp xếp hay nghe lại đều ở đúng chỗ khi bạn quay về.</p>
                </div>
                <div class="landing-library__features">
                    <div class="library-feature">
                        <span>01</span>
                        <div><strong>Yêu thích</strong><p>Chạm một lần để giữ bài hát gần bạn.</p></div>
                    </div>
                    <div class="library-feature">
                        <span>02</span>
                        <div><strong>Playlist riêng</strong><p>Gom nhạc theo khoảnh khắc, tâm trạng hoặc câu chuyện.</p></div>
                    </div>
                    <div class="library-feature">
                        <span>03</span>
                        <div><strong>Lịch sử nghe</strong><p>Tìm lại giai điệu vừa lướt qua mà không cần nhớ tên.</p></div>
                    </div>
                </div>
            </div>
        </section>

        <section class="landing-final" aria-labelledby="final-title">
            <div class="landing-shell landing-final__inner">
                <p class="landing-eyebrow">Bật nhạc lên</p>
                <h2 id="final-title">Hộp nhạc của bạn đang chờ.</h2>
                <p>Đăng ký miễn phí để nghe, lưu và sắp xếp âm nhạc theo cách riêng.</p>
                <a class="landing-button" href="<?= $escape($registerUrl) ?>">Tạo Vibebox của tôi</a>
            </div>
        </section>
    </main>

    <footer class="landing-footer">
        <div class="landing-shell landing-footer__inner">
            <a class="landing-brand landing-brand--footer" href="<?= BASE_URL ?>/">Vibebox</a>
            <p>Âm nhạc của bạn, đúng nhịp của bạn.</p>
            <span>&copy; <?= date('Y') ?> Vibebox</span>
        </div>
    </footer>
</body>
</html>

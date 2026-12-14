<?php
require __DIR__.'/../partials/head.php';
$h=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$manual=[];foreach (['min','max','mode','key','genre','artist','album'] as $k) if (is_string($_GET[$k] ?? null) && mb_strlen($_GET[$k])<=100 && $_GET[$k]!=='') $manual[$k]=$_GET[$k];
$url=static fn(array $overrides=[])=>BASE_URL.'/search?'.http_build_query(array_replace(['q'=>$q,'category'=>$category,'sort'=>$sort],$manual,$overrides));
$labels=['min'=>'BPM từ','max'=>'BPM đến','mode'=>'Chế độ','key'=>'Giọng','genre'=>'Thể loại','artist'=>'Nghệ sĩ','album'=>'Album'];
$top=null;
foreach ($groups as $type=>$pool) if (!empty($pool[0]) && $pool[0]['rank']>=70 && (!$top || $pool[0]['rank']>$top[1]['rank'])) $top=[$type,$pool[0]];
?>
<body><div class="app-layout">
<?php $activeNav=$active; $active='search'; require __DIR__.'/../partials/sidebar.php'; ?>
<main class="main-content intelligent-search" data-search-page data-scope="<?= $uid ?>">
    <section class="is-hero">
        <p class="is-eyebrow signature-heading"><?= signatureIcon('discovery') ?>Intelligent Search</p><h1>Tìm đúng nhịp.</h1>
        <form class="is-form" action="<?= BASE_URL ?>/search" method="get" data-search-form role="search">
            <div class="is-query"><label class="visually-hidden" for="is-query">Tìm nhạc</label>
            <input type="search" id="is-query" name="q" maxlength="120" value="<?= $h($q) ?>" placeholder="Bài hát, nghệ sĩ, album hoặc 120 BPM" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="is-options" autocomplete="off">
            <ul id="is-options" role="listbox" hidden></ul><span class="visually-hidden" data-suggest-status role="status"></span></div>
            <button class="is-primary" type="submit">Tìm kiếm</button>
            <button type="button" data-open-filters>Bộ lọc<?= $manual?' ('.count($manual).')':'' ?></button>
            <dialog data-search-filters aria-labelledby="is-filter-title">
                <header><h2 id="is-filter-title" class="signature-heading"><?= signatureIcon('tempo') ?>Bộ lọc nâng cao</h2><button type="button" data-close-filters aria-label="Đóng">&#10005;</button></header>
                <div class="is-filter-grid">
                    <?php foreach (['min','max'] as $key): ?><label><?= $labels[$key] ?><input type="number" min="44" max="210" name="<?= $key ?>" value="<?= $h($manual[$key] ?? '') ?>"></label><?php endforeach; ?>
                    <label><span class="signature-heading"><?= signatureIcon('musical-key') ?>Giọng</span><select name="key"><option value="">Tất cả</option><?php foreach (MusicSearch::KEYS as $note) foreach (['major','minor'] as $mode): $key=$note.' '.$mode; ?><option <?= ($manual['key'] ?? '')===$key?'selected':'' ?>><?= $h($key) ?></option><?php endforeach; ?></select></label>
                    <label>Chế độ<select name="mode"><option value="">Tất cả</option><option value="major" <?= ($manual['mode'] ?? '')==='major'?'selected':'' ?>>Trưởng</option><option value="minor" <?= ($manual['mode'] ?? '')==='minor'?'selected':'' ?>>Thứ</option></select></label>
                    <?php foreach (['genre','artist','album'] as $key): ?><label><?= $labels[$key] ?><input maxlength="100" name="<?= $key ?>" value="<?= $h($manual[$key] ?? '') ?>"></label><?php endforeach; ?>
                </div>
                <footer><button type="button" data-reset-filters>Đặt lại</button><button class="is-primary" type="submit">Áp dụng</button></footer>
            </dialog>
        </form>
        <?php if ($criteria['filters']): ?><ul class="is-chips" aria-label="Điều kiện tìm kiếm"><?php foreach ($criteria['filters'] as $key=>$value): ?><li><?= $h($labels[$key].': '.$value) ?></li><?php endforeach; ?></ul><?php endif; ?>
        <?php if (!$activeNav): ?><nav class="is-chips" aria-label="Khám phá theo âm thanh"><?php foreach (['90–110 BPM','120–140 BPM','A Minor','C Major'] as $chip): ?><a href="<?= $h($url(['q'=>$chip])) ?>" data-save-query="<?= $h($chip) ?>"><?= $h($chip) ?></a><?php endforeach; ?></nav><?php endif; ?>
    </section>
    <?php if ($error): ?><p role="alert" class="is-notice"><?= $h($error) ?></p>
    <?php elseif (!$activeNav): ?>
        <section class="is-band" data-recent-area><header><h2>Tìm kiếm gần đây</h2><button type="button" data-clear-search>Xóa lịch sử</button></header><ul data-recent-list></ul><label><input type="checkbox" data-search-history checked> Lưu lịch sử trên thiết bị này</label></section>
        <?php if ($genres): ?><section class="is-band"><h2>Khám phá theo thể loại</h2><nav class="is-chips"><?php foreach ($genres as $g): ?><a href="<?= $h($url(['genre'=>$g['genre']])) ?>"><?= $h($g['genre']) ?></a><?php endforeach; ?></nav></section><?php endif; ?>
        <?php if ($albums): ?><section class="is-band"><h2>Khám phá album</h2><ul class="is-albums"><?php foreach ($albums as $item): ?><li><?php if ($item['cover_path']): ?><img loading="lazy" width="56" height="56" alt="" src="<?= $h(COVER_URL.rawurlencode($item['cover_path'])) ?>"><?php endif; ?><a href="<?= BASE_URL ?>/albums?id=<?= (int)$item['id'] ?>"><?= $h($item['title']) ?></a></li><?php endforeach; ?></ul></section><?php endif; ?>
        <section class="is-band"><h2>Bộ sưu tập thông minh</h2><div class="is-chips"><a href="<?= BASE_URL ?>/library">Smart Library</a><a href="<?= BASE_URL ?>/discover?view=gems">Hidden Gems</a></div></section>
    <?php else: ?>
        <?php if ($audio): ?><p class="is-notice">Bộ lọc âm thanh chỉ khớp các bài có phép đo hợp lệ trong phạm vi tìm kiếm.</p><?php endif; ?>
        <?php if ($limited): ?><p class="is-notice">Kết quả được giới hạn. Hãy thu hẹp từ khóa hoặc thêm bộ lọc để tìm sâu hơn.</p><?php endif; ?>
        <nav class="is-chips" aria-label="Loại kết quả"><a <?= $category==='all'?'aria-current="page"':'' ?> href="<?= $h($url(['category'=>'all'])) ?>">Tất cả (<?= array_sum(array_map('count',$groups)) ?>)</a>
        <?php foreach ($groups as $type=>$pool): ?><a <?= $category===$type?'aria-current="page"':'' ?> href="<?= $h($url(['category'=>$type])) ?>"><?= $h(IntelligentSearch::CATEGORIES[$type]) ?> (<?= count($pool) ?>)</a><?php endforeach; ?></nav>
        <nav class="is-chips is-sort" aria-label="Sắp xếp"><?php foreach (['relevance'=>'Liên quan','title'=>'Tên','popular'=>'Phổ biến'] as $key=>$label): ?><a <?= $sort===$key?'aria-current="page"':'' ?> href="<?= $h($url(['sort'=>$key])) ?>"><?= $label ?></a><?php endforeach; ?></nav>
        <?php if ($top && $category==='all' && $page===1): ?><section class="is-band is-top"><h2>Kết quả hàng đầu</h2><a href="<?= $h(SearchController::href($top[0],$top[1],$uid)) ?>"><?= $h($top[1]['label']) ?></a><p><?= $h(IntelligentSearch::CATEGORIES[$top[0]]) ?></p></section><?php endif; ?>
        <?php $shown=0; $hasNext=false; foreach ($groups as $type=>$pool): if ($category!=='all' && $category!==$type) continue;
            $size=$category==='all'?5:IntelligentSearch::PAGE; $slice=array_slice($pool,($page-1)*$size,$size);$hasNext=$hasNext || ($category!=='all' && count($pool)>$page*$size);
            if (!$slice) continue; $shown+=count($slice); ?>
            <section class="is-band" data-search-results><header><h2><?= $h(IntelligentSearch::CATEGORIES[$type]) ?></h2>
            <?php if ($category==='all' && count($pool)>$size): ?><a href="<?= $h($url(['category'=>$type])) ?>">Xem tất cả</a><?php endif; ?></header>
            <?php if ($type==='tracks'): ?><div class="is-chips"><button type="button" data-search-snapshot="play">Phát</button><button type="button" data-search-snapshot="shuffle">Phát ngẫu nhiên</button><button type="button" data-search-snapshot="queue">Thêm vào hàng đợi</button></div><?php endif; ?>
            <ul class="is-results"><?php foreach ($slice as $row): $id=(int)($row['id'] ?? 0); $play=$type==='tracks' && VibeIntelligence::localTrack($row); ?>
                <li <?= $play?'class="song-row is-result-track" data-song-id="'.$id.'"':'' ?>>
                    <?php if (!empty($row['cover_path'])): ?><img loading="lazy" width="40" height="40" src="<?= $h(COVER_URL.rawurlencode($row['cover_path'])) ?>" alt=""><?php endif; ?>
                    <div class="is-result-name"><a class="song-title" href="<?= $h(SearchController::href($type,$row,$uid)) ?>"><?= $h($row['label']) ?></a>
                    <?php if (isset($row['subtitle'])): ?><span class="song-artist"><?= $h($row['subtitle']) ?></span><?php endif; ?>
                    <?php if (!empty($row['audio'])): ?><small><?= $h(implode(' · ',array_filter([isset($row['audio']['bpm'])?$row['audio']['bpm'].' BPM':null,$row['audio']['key'] ?? null]))) ?></small><?php endif; ?></div>
                    <?php if ($play): ?><button class="play-btn" type="button" aria-label="Phát <?= $h($row['label']) ?>" data-search-play data-src="<?= $h(UPLOAD_URL.rawurlencode($row['file_path'])) ?>" data-cover="<?= !empty($row['cover_path'])?$h(COVER_URL.rawurlencode($row['cover_path'])):'' ?>">&#9654;</button>
                    <form method="post" action="<?= BASE_URL ?>/favorites/toggle" data-soft-submit data-search-favorite><input type="hidden" name="_token" value="<?= $h($_csrf_token) ?>"><input type="hidden" name="song_id" value="<?= $id ?>"><button class="fav-btn <?= isset($favorites[$id])?'active':'' ?>" type="submit" aria-label="Yêu thích" aria-pressed="<?= isset($favorites[$id])?'true':'false' ?>">&#9829;</button></form>
                    <button type="button" data-song-menu aria-label="Tùy chọn bài hát">&#8943;</button><?php endif; ?>
                </li><?php endforeach; ?></ul></section>
        <?php endforeach; ?>
        <?php if (!$shown): ?><p class="is-notice">Không tìm thấy kết quả phù hợp.</p><?php endif; ?>
        <?php if ($page>1 || $hasNext): ?><nav class="is-chips" aria-label="Trang kết quả"><?php if ($page>1): ?><a href="<?= $h($url(['page'=>$page-1])) ?>">Trang trước</a><?php endif; ?><span>Trang <?= $page ?></span><?php if ($hasNext): ?><a href="<?= $h($url(['page'=>$page+1])) ?>">Trang sau</a><?php endif; ?></nav><?php endif; ?>
    <?php endif; ?>
    <p data-search-status role="status"></p>
</main></div><?php require __DIR__.'/../partials/player_bar.php'; ?></body></html>

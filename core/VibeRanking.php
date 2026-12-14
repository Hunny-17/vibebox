<?php

final class VibeRanking
{
    public const VERSION = 1;
    public const NOVEL_WEIGHT = .09;
    private const WEIGHTS = [
        'artist' => 0.30, 'genre' => 0.19, 'album' => 0.08, 'favorite' => 0.10,
        'familiar' => 0.08, 'novel' => self::NOVEL_WEIGHT, 'recent' => 0.07, 'popular' => 0.09,
    ];

    public static function key(?string $value): string
    {
        return mb_strtolower(trim($value ?? ''), 'UTF-8');
    }

    public static function score(array $track, array $taste, array $history, bool $personal, int $now, ?array $seed, bool $exactGenre = false): array
    {
        $artist = self::key($track['artist']);
        $genre = self::key($track['genre']);
        $album = (int) $track['album_id'];
        $known = $history[(int)$track['id']] ?? null;
        $age = isset($track['added_epoch']) ? max(0, $now-(int)$track['added_epoch'])/86400 : null;
        $listened = isset($known['last_epoch']) ? max(0, $now-(int)$known['last_epoch'])/86400 : null;
        $features = [
            'recent' => $age === null ? null : exp(-$age/32),
            'popular' => log1p(min(500,max(0,(int)$track['play_count'])))/log1p(500),
        ];
        if ($personal) {
            $features += [
                'artist'=>$artist !== '' ? ($taste['artist'][$artist] ?? 0) : null,
                'genre'=>$genre !== '' ? ($taste['genre'][$genre] ?? 0) : null,
                'album'=>$album ? ($taste['album'][$album] ?? 0) : null,
                'favorite'=>isset($taste['favoriteArtists'][$artist]) && $artist !== '' ? 1 : null,
                'familiar'=>$listened === null ? null : min(1, log1p((int)$known['plays'])/log(12))*exp(-$listened/120),
                'novel'=>$known === null ? 1 : ($listened === null ? null : min(1,$listened/60)),
            ];
        }
        $score = 0.0;
        foreach ($features as $key=>$value) {
            if ($value !== null) $score += self::WEIGHTS[$key]*$value;
        }
        if ($personal || $exactGenre) $score += 0.18 * max(-1,min(1,(int)($track['preference'] ?? 0)));
        $sameGenre=$seed && $genre!=='' && ($exactGenre ? trim($track['genre'],' ')===trim($seed['genre'] ?? '',' ')
            : $genre===self::key($seed['genre']));
        if ($seed) {
            if ($artist !== '' && $artist === self::key($seed['artist'])) $score += .42;
            if ($sameGenre) $score += .22;
            if ($album && $album === (int)$seed['album_id']) $score += .14;
        }
        $why = null;
        if ($seed && $artist !== '' && $artist === self::key($seed['artist'])) $why = 'Same artist as the selected track';
        elseif ($sameGenre) $why = 'Same genre as the selected track';
        elseif ($seed && $album && $album === (int)$seed['album_id']) $why = 'Same album as the selected track';
        elseif ($personal && (int)($track['preference'] ?? 0)>0) $why = 'You asked for more like this';
        elseif (!empty($features['favorite'])) $why = 'An artist in your favorites';
        elseif (!empty($features['artist'])) $why = 'An artist in your library or listening history';
        elseif (!empty($features['genre'])) $why = 'A genre in your library or listening history';
        elseif (!empty($features['album'])) $why = 'An album in your library or listening history';
        $related = $why !== null;
        if (!$why) $why = (int)$track['play_count'] > 0 ? 'Popular in Vibebox' : 'From the catalog';
        return ['score'=>$score, 'why'=>$why, 'related'=>$related, 'novel'=>$known === null];
    }

    public static function rank(array $tracks, array $taste, array $history, bool $personal, int $now, ?array $seed, bool $exactGenre = false): array
    {
        foreach ($tracks as &$track) $track += self::score($track,$taste,$history,$personal,$now,$seed,$exactGenre);
        unset($track);
        usort($tracks, static fn ($a,$b) => ($b['score'] <=> $a['score']) ?: ((int)$a['id'] <=> (int)$b['id']));
        return $tracks;
    }

    public static function diverse(array $tracks, int $limit, bool $balance = true): array
    {
        $pool = [];
        foreach ($tracks as $track) $pool[(int)$track['id']] ??= $track;
        $output = $artists = $albums = [];
        $lastArtist = $lastAlbum = null;
        $novel = $familiar = 0;
        while ($pool && count($output) < $limit) {
            $choice = null;
            $best = -INF;
            foreach ($pool as $id=>$track) {
                $artist = self::key($track['artist']);
                $album = (int)$track['album_id'];
                $value = $track['score'] - ($artist !== '' ? .12*($artists[$artist] ?? 0) : 0)
                    - ($album ? .07*($albums[$album] ?? 0) : 0)
                    - ($artist !== '' && $lastArtist === $artist ? .65 : 0)
                    - ($album && $lastAlbum === $album ? .20 : 0);
                if ($balance && $novel+$familiar >= 2) {
                    if ($track['novel'] && $novel>$familiar*2) $value-=.16;
                    if (!$track['novel'] && $familiar>$novel*2) $value-=.16;
                }
                if ($value > $best) { $best=$value; $choice=$id; }
            }
            $track=$pool[$choice];
            unset($pool[$choice]);
            $lastArtist=self::key($track['artist']); $lastAlbum=(int)$track['album_id'];
            if ($lastArtist !== '') $artists[$lastArtist]=($artists[$lastArtist] ?? 0)+1;
            if ($lastAlbum) $albums[$lastAlbum]=($albums[$lastAlbum] ?? 0)+1;
            if ($track['novel']) $novel++; else $familiar++;
            $output[]=$track;
        }
        return $output;
    }

    public static function blendAudio(array &$tracks,string $seedFile,AudioFeatures $features,string $directory): int
    {
        if (!$tracks) return 0;
        $source=$features->lookup($seedFile,$directory);
        if (AudioFeatures::compare($source,$source)===null) return 0;
        $evidence=[];
        foreach (array_slice($tracks,0,32) as $index=>$track) {
            $vector=$features->lookup($track['file_path'],$directory);
            $match=AudioFeatures::compare($source,$vector);
            if ($match!==null) $evidence[$index]=$match;
        }
        if (count($evidence)<2) return 0;
        // Missing measurements are neutral. Only meaningful positive evidence earns a boost.
        foreach ($evidence as $index=>$match) {
            if ($match<.76) continue;
            $tracks[$index]['score']+=.16*($match-.70)/.30;
            $tracks[$index]['audioEvidence']=true;
            $tracks[$index]['why'].='; similar measured spectral balance';
        }
        return count($evidence);
    }
}

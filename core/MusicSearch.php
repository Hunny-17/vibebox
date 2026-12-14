<?php

final class MusicSearch
{
    public const KEYS=['C','C#','D','D#','E','F','F#','G','G#','A','A#','B'];

    public static function clean(string $text, bool $fold=false): string
    {
        if (class_exists('Normalizer')) $text=Normalizer::normalize($text,$fold?Normalizer::FORM_D:Normalizer::FORM_C) ?: $text;
        $text=mb_strtolower(trim(preg_replace('/\s+/u',' ',$text) ?? ''),'UTF-8');
        if (!$fold) return $text;
        static $map=null;
        if ($map===null) { $map=[]; foreach (['a'=>'àáạảãâầấậẩẫăằắặẳẵ','e'=>'èéẹẻẽêềếệểễ','i'=>'ìíịỉĩ','o'=>'òóọỏõôồốộổỗơờớợởỡ',
            'u'=>'ùúụủũưừứựửữ','y'=>'ỳýỵỷỹ','d'=>'đ'] as $letter=>$variants) {
            foreach (mb_str_split($variants) as $variant) $map[$variant]=$letter;
        } }
        return preg_replace('/\p{M}+/u','',strtr($text,$map)) ?? '';
    }

    public static function key(string $text): ?string
    {
        if (!preg_match('/^([a-g])([#b]?) (major|minor|truong|thu)$/D',self::clean(strtr($text,['♯'=>'#','♭'=>'b']),true),$m)) return null;
        $note=array_search(strtoupper($m[1]),self::KEYS,true);
        return self::KEYS[($note+match($m[2]){'#'=>1,'b'=>11,default=>0})%12].' '.(in_array($m[3],['major','truong'],true)?'major':'minor');
    }

    public static function parse(string $query,array $input): array
    {
        $filters=[];$parsed=[];$rest=$query;
        $rest=preg_replace_callback('/(?<![\pL\d])(\d{1,4})(?:\s*[-–—]\s*(\d{1,4}))?\s*bpm\b/iu',static function ($m) use (&$parsed) {
            if (isset($parsed['min'])) throw new InvalidArgumentException('Chỉ nhập một khoảng BPM.');
            $parsed['min']=$m[1];$parsed['max']=$m[2] ?? $m[1];return ' ';
        },$rest);
        $rest=preg_replace_callback('/(?<!\pL)[A-Ga-g][#b♯♭]?\s+(?:major|minor|trưởng|thứ|truong|thu)(?!\pL)/iu',static function ($m) use (&$parsed) {
            if (isset($parsed['key'])) throw new InvalidArgumentException('Chỉ nhập một giọng.');
            $parsed['key']=self::key($m[0]);return ' ';
        },$rest);
        foreach (['min','max','key','mode','genre','artist','album'] as $name) {
            $v=$input[$name] ?? '';
            if (!is_string($v) || !mb_check_encoding($v,'UTF-8') || mb_strlen($v)>100) throw new InvalidArgumentException('Bộ lọc không hợp lệ.');
            $v=trim($v);
            if (isset($parsed[$name]) && $v!=='' && ($name==='key'?self::key($v)!==$parsed[$name]:(int)$v!==(int)$parsed[$name])) {
                throw new InvalidArgumentException('Bộ lọc thủ công mâu thuẫn với từ khóa.');
            }
            if ($v!=='' || isset($parsed[$name])) $filters[$name]=$v!==''?$v:$parsed[$name];
        }
        foreach (['min','max'] as $name) if (isset($filters[$name])) {
            $n=filter_var($filters[$name],FILTER_VALIDATE_INT,['options'=>['min_range'=>44,'max_range'=>210]]);
            if ($n===false) throw new InvalidArgumentException('BPM phải trong khoảng 44–210.');
            $filters[$name]=$n;
        }
        if (($filters['min'] ?? 44)>($filters['max'] ?? 210)) throw new InvalidArgumentException('BPM tối thiểu phải nhỏ hơn hoặc bằng BPM tối đa.');
        if (isset($filters['key']) && !($filters['key']=self::key($filters['key']))) throw new InvalidArgumentException('Giọng không hợp lệ.');
        if (isset($filters['mode']) && (!in_array($filters['mode'],['major','minor'],true) ||
            (isset($filters['key']) && !str_ends_with($filters['key'],' '.$filters['mode'])))) throw new InvalidArgumentException('Chế độ trưởng/thứ không hợp lệ hoặc mâu thuẫn.');
        return ['term'=>trim(preg_replace('/\s+/u',' ',$rest) ?? ''),'filters'=>$filters,'parsed'=>$parsed];
    }

    public static function rank(string $term,string $label): int
    {
        if ($term==='') return 10;
        if (self::clean($term)===self::clean($label)) return 100;
        $q=self::clean($term,true);$t=self::clean($label,true);
        if ($q==='') return 0;
        if ($q===$t) return 90;
        if (str_starts_with($t,$q)) return 80;
        $tokens=explode(' ',$q);
        if (!array_filter($tokens,static fn ($w)=>!str_contains($t,$w))) return 70;
        if (!preg_match('/^[a-z0-9 ]{4,60}$/D',$q) || !preg_match('/^[a-z0-9 ]{3,100}$/D',$t)) return 0;
        $limit=strlen($q)<8?1:2;
        if (abs(strlen($q)-strlen($t))<=$limit && levenshtein($q,$t)<=$limit) return 60;
        return 0;
    }
}

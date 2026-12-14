<?php

final class SmartRules
{
    public const FIELDS = [
        'title' => ['Track title', 'text', 's.title'],
        'artist' => ['Artist', 'text', "NULLIF(TRIM(s.artist),'')"],
        'album' => ['Album', 'text', "NULLIF(TRIM(a.title),'')"],
        'genre' => ['Genre', 'text', "NULLIF(TRIM(s.genre),'')"],
        'favorite' => ['Favorite', 'boolean', '(f.song_id IS NOT NULL)'],
        'added' => ['Catalog date', 'date', 's.created_at'],
        'plays' => ['Qualified plays', 'number', 'COALESCE(h.plays,0)'],
        'last' => ['Last qualified play', 'date', 'h.last_play'],
        'completion' => ['Completion %', 'ratio', 'm.completion'],
        'skip' => ['Skip %', 'ratio', 'm.skip_rate'],
        'duration' => ['Measured deck seconds', 'number', 'm.seconds_played'],
    ];
    public const FOUNDATION = ['completion', 'skip', 'duration'];
    public const OPERATORS = [
        'text' => ['contains', 'is', 'unknown'], 'boolean' => ['is'],
        'date' => ['before', 'since', 'unknown'], 'number' => ['atLeast', 'atMost', 'is', 'unknown'],
        'ratio' => ['atLeast', 'atMost', 'is', 'unknown'],
    ];
    public const SORTS = ['title' => 's.title ASC,s.id ASC', 'added' => 's.created_at DESC,s.id DESC',
        'plays' => 'COALESCE(h.plays,0) DESC,s.id ASC', 'last' => 'h.last_play DESC,s.id ASC',
        'resume' => 'r.updated_ms DESC,s.id ASC', 'catalog' => 's.play_count ASC,s.id ASC'];

    public static function parse(mixed $input, bool $measured): array
    {
        if (!is_array($input) || ($input['version'] ?? null) !== 1 || !in_array($input['match'] ?? null, ['all','any'], true)
            || !is_string($input['sort'] ?? null) || !isset(self::SORTS[$input['sort']])
            || in_array($input['sort'], ['resume','catalog'], true)
            || !is_int($input['limit'] ?? null) || $input['limit'] < 1 || $input['limit'] > 200
            || !is_array($input['rules'] ?? null) || !array_is_list($input['rules'])
            || count($input['rules']) < 1 || count($input['rules']) > 8) throw new InvalidArgumentException('Invalid rules or result limit.');
        $rules = [];
        foreach ($input['rules'] as $rule) {
            if (!is_array($rule)) throw new InvalidArgumentException('Unsupported rule.');
            $field = $rule['field'] ?? null;
            $operator = $rule['op'] ?? null;
            if (!is_string($field) || !isset(self::FIELDS[$field]) || !is_string($operator)
                || !in_array($operator, self::OPERATORS[self::FIELDS[$field][1]], true)) throw new InvalidArgumentException('Unsupported rule.');
            if (in_array($field, self::FOUNDATION, true) && !$measured) throw new DomainException('Playback session data requires Listening Foundation and consent.');
            $type = self::FIELDS[$field][1];
            $value = $rule['value'] ?? null;
            if ($operator === 'unknown') $value = null;
            elseif ($type === 'text') {
                if (!is_string($value) || !mb_check_encoding($value, 'UTF-8') || ($value = trim($value)) === '' || mb_strlen($value)>100) {
                    throw new InvalidArgumentException('Enter 1 to 100 characters.');
                }
            } elseif ($type === 'boolean') {
                if (!is_bool($value)) throw new InvalidArgumentException('Expected a favorite status.');
            } elseif ($type === 'date') {
                if (!is_string($value) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $m)
                    || $value < '1971-01-01' || $value > '2099-12-31' || !checkdate((int)$m[2],(int)$m[3],(int)$m[1])) {
                    throw new InvalidArgumentException('Enter a valid date between 1971 and 2099.');
                }
            } elseif (!is_int($value) || $value < 0 || $value > ($type === 'ratio' ? 100 : 10000000)) {
                throw new InvalidArgumentException('Enter a whole number in range.');
            }
            $rules[] = ['field'=>$field, 'op'=>$operator, 'value'=>$value];
        }
        return ['version'=>1, 'match'=>$input['match'], 'sort'=>$input['sort'], 'limit'=>$input['limit'], 'rules'=>$rules];
    }

    public static function literal(string $value): string
    {
        return '%' . strtr($value, ['!'=>'!!','%'=>'!%','_'=>'!_']) . '%';
    }

    public static function predicate(array $definition, array &$args): string
    {
        $parts = [];
        foreach ($definition['rules'] as $rule) {
            $expr = self::FIELDS[$rule['field']][2];
            $value = $rule['value'];
            switch ($rule['op']) {
                case 'unknown': $parts[] = "$expr IS NULL"; break;
                case 'contains': $parts[] = "$expr LIKE ? ESCAPE '!'"; $args[] = self::literal($value); break;
                default:
                    $op = match($rule['op']) {'is'=>'=', 'atLeast','since'=>'>=', 'atMost'=>'<=', 'before'=>'<'};
                    $parts[] = "$expr $op ?";
                    $args[] = is_bool($value) ? (int)$value : $value;
            }
        }
        return '(' . implode($definition['match'] === 'any' ? ' OR ' : ' AND ', $parts) . ')';
    }
}

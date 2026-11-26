<?php

function book_cloth(string $id): array {
    static $cloths = [
        ['bg' => '#2a2826', 'ink' => 'kami'],
        ['bg' => '#a3302a', 'ink' => 'kami'],
        ['bg' => '#4d5a66', 'ink' => 'kami'],
        ['bg' => '#e2dbc9', 'ink' => 'sumi'],
        ['bg' => '#8c877f', 'ink' => 'kami'],
        ['bg' => '#3d4147', 'ink' => 'kami'],
        ['bg' => '#86593b', 'ink' => 'kami'],
        ['bg' => '#fbfaf7', 'ink' => 'sumi'],
    ];
    return $cloths[crc32($id) % count($cloths)];
}

function seal_html(string $name): string {
    $v = preg_replace('/\s+/u', '', $name);
    if ($v === '') $v = '無名';
    if (preg_match('/^[\x00-\x7F]+$/', $v)) $v = strtoupper($v);
    $chars = array_slice(preg_split('//u', $v, -1, PREG_SPLIT_NO_EMPTY), 0, 4);
    $esc = fn($a) => htmlspecialchars(implode('', $a), ENT_QUOTES);
    if (count($chars) <= 2) return $esc($chars);
    $half = (int)ceil(count($chars) / 2);
    return $esc(array_slice($chars, 0, $half)) . '<br>' . $esc(array_slice($chars, $half));
}

function paragraphs(string $text): string {
    $out = '';
    foreach (preg_split('/\R/u', $text) as $line) {
        $line = preg_replace('/^[\s\x{3000}]+|[\s\x{3000}]+$/u', '', $line) ?? '';
        if ($line === '') continue;
        $talk = preg_match('/^[「『（"“]/u', $line);
        $out .= '<p' . ($talk ? ' class="talk"' : '') . '>' . htmlspecialchars($line, ENT_QUOTES | ENT_SUBSTITUTE) . '</p>';
    }
    return $out;
}

function book_palette(string $id): string {
    static $p = ['sumi', 'ai', 'shu', 'sumi', 'ai'];
    return $p[crc32($id . '/marble') % count($p)];
}

function title_len(string $title): int {
    return max(5, mb_strlen($title));
}

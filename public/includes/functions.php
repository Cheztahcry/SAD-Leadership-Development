<?php

if (session_status() === PHP_SESSION_NONE) session_start();
date_default_timezone_set('Asia/Manila');

const CHURCH_NAME = 'Solwin Harvest Ministry Inc.';
define('DATA_DIR', __DIR__ . '/../data/');

function load_data(string $name): array
{
    $f = DATA_DIR . $name . '.json';
    if (!file_exists($f)) return [];
    $d = json_decode(file_get_contents($f), true);
    return is_array($d) ? $d : [];
}
function save_data(string $name, array $data): void
{
    file_put_contents(DATA_DIR . $name . '.json', json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
}
function h($s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}
function norm(string $s): string
{
    return mb_strtolower(trim(preg_replace('/\s+/', ' ', $s)));
}
function cell_leader_options(): array
{
    return ['Cell Leader 1', 'Cell Leader 2', 'Cell Leader 3', 'Cell Leader 4'];
}
function network_leader_options(): array
{
    return ['Network Leader 1', 'Network Leader 2', 'Network Leader 3'];
}
function clean(string $s): string
{
    return trim(preg_replace('/\s+/', ' ', strip_tags($s)));
}
function valid_person_name(string $name): bool
{
    return preg_match('/^[A-Za-zÀ-ÖØ-öø-ÿñÑ .\'-]+$/u', $name) === 1;
}
function valid_date(string $d): bool
{
    $x = DateTime::createFromFormat('Y-m-d', $d);
    return $x && $x->format('Y-m-d') === $d;
}
function is_admin(): bool
{
    return !empty($_SESSION['admin']);
}
function require_admin(): void
{
    if (!is_admin()) {
        header('Location: admin-login.php');
        exit;
    }
}
function flash(string $type, string $msg): void
{
    $_SESSION['flash'] = [$type, $msg];
}
function take_flash(): ?array
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}
function new_id(array $rows): int
{
    return $rows ? max(array_column($rows, 'id')) + 1 : 1;
}
function find_member(string $surname, string $first, string $gender): ?array
{
    foreach (load_data('members') as $m) {
        if (norm($m['surname']) === norm($surname) && norm($m['firstname']) === norm($first) && $m['gender'] === $gender) return $m;
    }
    return null;
}
function member_name_exists(string $surname, string $first): bool
{
    foreach (load_data('members') as $m) {
        if (norm($m['surname']) === norm($surname) && norm($m['firstname']) === norm($first)) return true;
    }
    return false;
}


function seed_leadership_data(): void
{
    $catalogs = [
        'teachers' => [['name' => 'Pastor Daniel Reyes'], ['name' => 'Pastor Maria Santos']],
        'lessons' => array_map(fn($i) => ['title' => sprintf('Lesson %02d', $i)], range(1, 10)),
        'batches' => [['name' => 'Batch 1'], ['name' => 'Batch 2'], ['name' => 'Batch 3'], ['name' => 'Batch 4']],
    ];
    foreach ($catalogs as $key => $rows) {
        if (!file_exists(DATA_DIR . $key . '.json')) {
            foreach ($rows as $i => &$row) $row = ['id' => $i + 1] + $row;
            unset($row);
            save_data($key, $rows);
        }
    }
    foreach (['leadership_students', 'class_sessions', 'class_attendance'] as $key) {
        if (!file_exists(DATA_DIR . $key . '.json')) save_data($key, []);
    }
}
seed_leadership_data();

function catalog_name(string $catalog, int $id): string
{
    foreach (load_data($catalog) as $row) if ((int)$row['id'] === $id) return (string)($row['name'] ?? $row['title'] ?? '');
    return '';
}


function seed_demo_data(): void
{
    if (file_exists(DATA_DIR . 'members.json')) return;
    $today = new DateTime('today');
    $names = [
        ['Dela Cruz', 'Juan', 'M'],
        ['Santos', 'Maria', 'F'],
        ['Reyes', 'Pedro', 'M'],
        ['Garcia', 'Ana', 'F'],
        ['Mendoza', 'Joshua', 'M'],
        ['Bautista', 'Grace', 'F'],
        ['Villanueva', 'Samuel', 'M'],
        ['Aquino', 'Ruth', 'F'],
        ['Ramos', 'Daniel', 'M'],
        ['Flores', 'Esther', 'F'],
    ];
    $members = [];
    foreach ($names as $i => $n) {
        $members[] = [
            'id' => $i + 1,
            'surname' => $n[0],
            'firstname' => $n[1],
            'gender' => $n[2],
            'registered' => (clone $today)->modify('-' . (count($names) - $i) * 2 . ' days')->format('Y-m-d')
        ];
    }
    save_data('members', $members);

    $ym = $today->format('Y-m');
    $events = [
        ['id' => 1, 'date' => "$ym-06", 'title' => 'Sunday Worship Service', 'time' => '09:00', 'place' => 'Main Sanctuary'],
        ['id' => 2, 'date' => "$ym-10", 'title' => 'Youth Fellowship', 'time' => '17:00', 'place' => 'Fellowship Hall'],
        ['id' => 3, 'date' => "$ym-13", 'title' => 'Sunday Worship Service', 'time' => '09:00', 'place' => 'Main Sanctuary'],
        ['id' => 4, 'date' => "$ym-17", 'title' => 'Prayer Meeting', 'time' => '19:00', 'place' => 'Prayer Room'],
        ['id' => 5, 'date' => "$ym-20", 'title' => 'Sunday Worship Service', 'time' => '09:00', 'place' => 'Main Sanctuary'],
        ['id' => 6, 'date' => "$ym-24", 'title' => 'Christmas Eve Program', 'time' => '18:00', 'place' => 'Main Sanctuary'],
        ['id' => 7, 'date' => "$ym-27", 'title' => 'Sunday Worship Service', 'time' => '09:00', 'place' => 'Main Sanctuary'],
        ['id' => 8, 'date' => "$ym-31", 'title' => 'Watch Night Service', 'time' => '21:00', 'place' => 'Main Sanctuary'],
    ];
    save_data('events', $events);

    $att = [];
    $d = clone $today;
    for ($k = 0; $k < 3; $k++) {
        $d->modify('-1 day');
        $att[$d->format('Y-m-d')] = array_slice(array_column($members, 'id'), 0, 5 + $k * 2);
    }
    save_data('attendance', $att);
}
seed_demo_data();


function events_by_date(array $events): array
{
    $out = [];
    foreach ($events as $e) $out[$e['date']][] = $e;
    foreach ($out as &$list) usort($list, fn($a, $b) => strcmp($a['time'], $b['time']));
    return $out;
}
function fmt_time(string $t): string
{
    return $t ? date('g:i A', strtotime($t)) : '';
}


function calendar_params(): array
{
    $m = $_GET['m'] ?? '';
    if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $m)) $m = date('Y-m');
    $d = $_GET['d'] ?? '';
    if (!valid_date($d) || substr($d, 0, 7) !== $m) $d = ($m === date('Y-m')) ? date('Y-m-d') : "$m-01";
    return [$m, $d];
}


function render_calendar(string $ym, string $selected, string $page, array $marks, string $anchor = ''): string
{
    $first = strtotime("$ym-01");
    $days = (int)date('t', $first);
    $start = (int)date('w', $first);
    $prev = date('Y-m', strtotime('-1 month', $first));
    $next = date('Y-m', strtotime('+1 month', $first));
    $today = date('Y-m-d');
    $link = fn($m, $d = null) => $page . '?m=' . $m . ($d ? '&d=' . $d : '') . $anchor;

    $o = '<div class="cal"><div class="cal-head">';
    $o .= '<a class="cal-nav" href="' . $link($prev) . '" aria-label="Previous month">&lsaquo;</a>';
    $o .= '<strong>' . date('F Y', $first) . '</strong>';
    $o .= '<a class="cal-nav" href="' . $link($next) . '" aria-label="Next month">&rsaquo;</a></div>';
    $o .= '<div class="cal-grid">';
    foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $w) $o .= '<div class="cal-dow">' . $w . '</div>';
    for ($i = 0; $i < $start; $i++) $o .= '<div class="cal-cell empty"></div>';
    for ($d = 1; $d <= $days; $d++) {
        $date = sprintf('%s-%02d', $ym, $d);
        $cls = 'cal-cell';
        if ($date === $today) $cls .= ' today';
        if ($date === $selected) $cls .= ' selected';
        $mk = $marks[$date] ?? [];
        $badge = '';
        if (!empty($mk['events'])) {
            $cls .= ' has-event';
            $badge .= '<span class="dot" title="' . $mk['events'] . ' event(s)"></span>';
        }
        if (!empty($mk['count'])) $badge .= '<span class="count" title="Present">' . $mk['count'] . '</span>';
        $o .= '<a class="' . $cls . '" href="' . $link($ym, $date) . '"><span class="num">' . $d . '</span>' . $badge . '</a>';
    }
    $o .= '</div></div>';
    return $o;
}

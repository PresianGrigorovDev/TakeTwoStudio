<?php
use App\Support\Seo\StageAudit;

if (PHP_SAPI !== 'cli' || basename(dirname(__DIR__)) !== 'public_html') exit(1);
umask(0077);
$dir = dirname(__DIR__).'/storage/app/private/seo-live';
require dirname(__DIR__).'/app/Support/Seo/StageAudit.php';
$now = new DateTimeImmutable('now', new DateTimeZone('Europe/Sofia'));
$week = $now->format('o-W');
$target = $dir.'/weekly.json';
if (is_file($target) && (json_decode(file_get_contents($target), true)['week'] ?? '') === $week) exit;
$audit = new StageAudit($dir);
$guard = fopen($dir.'/weekly.lock','c');
if (!$guard || !flock($guard, LOCK_EX | LOCK_NB)) exit;
if (is_file($target) && (json_decode(file_get_contents($target), true)['week'] ?? '') === $week) exit;
if (!$audit->run(false, true)) exit;
$rows = $audit->history()[0]['items'];
$issues = [];
$codes = [];
foreach ($rows as $path=>$row) {
    $codes[$path] = $row['code'];
    if ($row['issues']) $issues[$path] = $row['issues'];
}
$report = ['time'=>time(),'codes'=>$codes,'issues'=>$issues];
if (in_array(200,$codes,true) || count($codes) >= 19) $report['week'] = $week;
if (!file_put_contents($target.'.tmp', json_encode($report, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) || !rename($target.'.tmp',$target)) exit(1);

<?php

use App\Support\Seo\StageAudit;

if (PHP_SAPI !== 'cli' || basename(dirname(__DIR__)) !== 'lara.taketwostudio1603.com') {
    exit(1);
}
require dirname(__DIR__).'/app/Support/Seo/StageAudit.php';
umask(0077);
$audit = new StageAudit(dirname(__DIR__).'/storage/app/private/seo-stage');
if ($audit->run(true)) {
    echo 'Checked '.count($audit->history()[0]['items'])." addresses\n";
}

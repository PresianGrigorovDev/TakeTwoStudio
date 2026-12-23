<?php

use App\Support\Seo\StageAudit;

require dirname(__DIR__).'/app/Support/Seo/StageAudit.php';

function verify(bool $ok): void {
    if (!$ok) throw new RuntimeException('Unexpected audit result');
}
$html = '<title>Варна</title><link rel="canonical" href="https://lara.taketwostudio1603.com/"><meta name="description" content="Студио"><h1>Фото</h1><script type="application/ld+json">{}</script>';
$ok = StageAudit::inspect('/', 200, 'X-Robots-Tag: noindex', $html);
verify($ok['issues'] === [] && $ok['title'] === 'Варна');
verify(count(StageAudit::inspect('/', 200, '', $html.'<img><h1>Test</h1>')['issues']) === 3);
verify(!empty(StageAudit::inspect('/', 403, '', '')['issues']));
verify(!empty(StageAudit::inspect('/sitemap.xml', 200, '', '<html/>')['issues']));
verify(StageAudit::inspect('/sitemap.xml', 200, '', '<urlset><url><loc>/</loc></url></urlset>')['issues'] === []);
$robots = StageAudit::inspect('/robots.txt', 200, '', "User-agent: *\nDisallow: /\nUser-agent: OAI-SearchBot\nAllow: /");
verify($robots['bots']['Googlebot'] !== $robots['bots']['OAI-SearchBot']);
verify(!empty(StageAudit::inspect('/llms.txt', 200, '', '<html/>')['issues']));
$draft = StageAudit::inspect('/', 200, '', '<h1>Фото</h1>');
verify(str_contains($draft['draft_description'], 'Фото'));
verify(!isset($ok['draft']));
$live = str_replace(StageAudit::HOST, StageAudit::LIVE, $html);
verify(StageAudit::inspect('/', 200, '', $live, StageAudit::LIVE)['issues'] === []);
verify(count(StageAudit::inspect('/', 200, 'X-Robots-Tag: noindex', $live, StageAudit::LIVE)['issues']) === 1);
verify(count(StageAudit::inspect('/', 200, '', $html, StageAudit::LIVE)['issues']) === 1);
verify(count(StageAudit::inspect('/robots.txt', 200, '', "User-agent: *\nDisallow: /", StageAudit::LIVE)['issues']) === 1);
echo "OK\n";
$base = 'https://'.StageAudit::site();
verify(StageAudit::mappedPaths("<urlset><loc>$base/blog/article</loc><loc>$base/ardes/</loc><loc>https://example.org/blog/test</loc><loc>$base/blog/%2E%2E</loc><loc>$base/admin</loc></urlset>") === ['/blog/article']);

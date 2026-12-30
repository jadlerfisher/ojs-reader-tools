<?php
declare(strict_types=1);

use APP\plugins\generic\publicationHealthCheck\Audit;
use APP\plugins\generic\publicationHealthCheck\Crossref as Health;
use APP\plugins\generic\mostReadArticles\Crossref as Counts;
use APP\plugins\generic\socialPreviewCards\Cards;

// Standalone PHP test. OJS normally supplies the translation helper.
function __(string $key): string { return $key; }
foreach (['publicationHealthCheck/Audit','publicationHealthCheck/Crossref',
    'mostReadArticles/Crossref','socialPreviewCards/Cards'] as $class) {
    require __DIR__.'/../'.$class.'.php';
}
function check(bool $pass, string $case): void
{
    if (!$pass) throw new RuntimeException($case);
    echo "ok  $case\n";
}
check(Cards::plain('<p>Marshes &amp; rivers</p><p>Ångström</p>')==='Marshes & rivers Ångström','Card metadata and paragraph boundaries');
check(Cards::plain('  ') === '', 'Empty branding falls back');
foreach ([Counts::class, Health::class] as $provider) {
    check($provider::doi(' https://doi.org/10.5555/EXAMPLE ')==='10.5555/example','Normalize public DOI');
    check($provider::doi('https://example.org/elsewhere')==='' && !$provider::doi('10.5555/a?b'), 'Reject unrelated URLs and queries');
}
$url = 'https://example.org/journal/article/view/1';
check(Audit::compare('Title &amp; subtitle', ['title'=>'title & subtitle','url'=>$url.'/','location'=>$url], $url)===[],
    'Equivalent title and landing URL');
check(count(Audit::compare('Marshes', ['title'=>'Rivers','url'=>'https://example.org','location'=>'https://example.org/2'], $url))===3,
    'Title, resource and redirect differences');
check(Audit::compare('Marshes', [], $url)===[], 'No false difference when offline');
check(Audit::csvCell('  =1+1')==="'  =1+1" && Audit::csvCell("10.5555/a")==="10.5555/a", 'CSV formula guard');

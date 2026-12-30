<?php
declare(strict_types=1);

use APP\plugins\generic\citationReview\{Discovery,ServerJob};
use APP\plugins\generic\passageDiscussion\{ArticleIsolation,DiscussionRules,PassageDiscussionPlugin};

require __DIR__.'/../citationReview/Discovery.php';
require __DIR__.'/../citationReview/ServerJob.php';
require __DIR__.'/../passageDiscussion/ArticleIsolation.php';
require __DIR__.'/../passageDiscussion/DiscussionRules.php';
// The paragraph parser uses no OJS services.
class StubGenericPlugin {}
class_alias(StubGenericPlugin::class, 'PKP\plugins\GenericPlugin');
require __DIR__.'/../passageDiscussion/PassageDiscussionPlugin.php';

function check(bool $value, string $label): void {
    if (!$value) throw new RuntimeException($label);
    echo "ok  $label\n";
}

$plugin = new PassageDiscussionPlugin();
$html = '<p>Abstract</p><div class="article-body"><p>One café.</p><p>Two</p><p>Two</p></div>';
$anchors = $plugin->passages(ArticleIsolation::clean($html));
check(count($anchors) === 3 && reset($anchors)['quote']==='One café.', 'Body paragraphs, Unicode and repeated text');
check(count($plugin->passages('<p>One</p><p>Two</p>')) === 2, 'No special article wrapper required');
$changed = $plugin->passages(str_replace('One café.', 'Revised.', $html));
check(count(array_intersect_key($anchors,$changed))===2, 'A changed passage loses its old anchor');
check(DiscussionRules::links('https://example.org/a and www.example.org/b')===2, 'Reader link count');
check(DiscussionRules::fingerprint('Hello World') === DiscussionRules::fingerprint("HELLO\nworld"), 'Duplicate text normalization');
check(ServerJob::window(new DateTimeImmutable('2026-01-02T00:30:00+03:00'))==='2026-01-01 00:00:00', 'Daily windows use UTC');
check(Discovery::doi(' https://doi.org/10.5555/TEST ') === '10.5555/test', 'DOI normalization');

$crossref = 0;
$fetch = function(string $url) use (&$crossref): array {
    if (str_starts_with($url, 'https://api.crossref.org/')) {
        ++$crossref;
        if (str_contains($url,'api_key')) throw new RuntimeException('Provider keys must stay separate');
        return ['message'=>['reference'=>[['DOI'=>'10.5555/Target']]]];
    }
    parse_str(parse_url($url, PHP_URL_QUERY), $q);
    $page = static fn(array $works, ?string $next=null) => [
        'meta'=>['count'=>count($works),'next_cursor'=>$next], 'results'=>$works
    ];
    if (str_starts_with($q['filter'],'doi:')) {
        return $page([['id'=>'W1','doi'=>'https://doi.org/10.5555/target']]);
    }
    $data = ['publication_year'=>2024,'title'=>'Sample research','referenced_works'=>['W1']];
    if ($q['cursor']==='*') return $page([
        ['id'=>'W2','doi'=>'10.5555/external'] + $data,
        ['id'=>'W3','doi'=>'10.9000/another','primary_location'=>['source'=>['issn'=>['0000-0000']]]] + $data,
        ['id'=>'W4','doi'=>'10.9999/local'] + $data,
    ], 'next');
    return $page([
        ['id'=>'W2','doi'=>'10.5555/external'] + $data,
        ['id'=>'W5','doi'=>null] + $data,
        ['id'=>'W6','publication_year'=>null] + $data
    ]);
};
$engine = new Discovery($fetch,['0000-0000'],'fixture');
$result = $engine->scan(['10.5555/target','10.9999/local'],[]);
check($result['indexed']===1 && $result['internal']===2, 'Exclude own ISSN and known journal DOIs across prefixes');
check(count($result['entries'])===2 && $result['skipped']===1, 'Cursor paging, deduplication and incomplete metadata');
check(str_starts_with($result['entries'][0]['evidence'],'DOI match.') && $crossref===1, 'External citation with same prefix and Crossref evidence');
check($result['entries'][1]['oa']==='W5' && $result['entries'][1]['doi']==='', 'OpenAlex-only source');
check(!isset($result['entries'][0]['state']), 'Discovery cannot select a publication state');

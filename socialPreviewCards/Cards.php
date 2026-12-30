<?php
namespace APP\plugins\generic\socialPreviewCards;

use APP\file\PublicFileManager;

final class Cards
{
    public static function plain(?string $text): string
    {
        $text = preg_replace('~<(?:br\b[^>]*|/p|/div|/li)>~i', ' ', $text ?? '');
        return trim(preg_replace('/[\s\p{Z}]+/u', ' ', html_entity_decode(strip_tags($text), ENT_QUOTES|ENT_HTML5, 'UTF-8')));
    }

    public static function image($r, array $style, string $title, string $by = '', string $edition = ''): ?string
    {
        $journal = $r->getContext();
        $folder = (new PublicFileManager())->getContextFilesPath($journal->getId());
        $dir = dirname(__DIR__, 3).'/'.$folder.'/socialPreviewCards/';
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) return null;
        $style['name'] = $style['name'] ?: self::plain($journal->getLocalizedName());
        $style['mark'] = $style['mark'] ?: self::plain($journal->getLocalizedData('acronym'));
        $logo = $journal->getLocalizedData('pageHeaderLogoImage')['uploadName'] ?? '';
        $file = dirname(__DIR__, 3).'/'.$folder.'/'.$logo;
        $style['logo'] = $style['logo'] && preg_match('/^[a-z0-9_-][a-z0-9_.-]*\.(png|jpe?g)$/iD', $logo)
            && is_file($file) && filesize($file) <= 4000000 ? $file : null;
        try {
            $jpg = CardRenderer::image($dir, $style, $title, $by, $edition);
        } catch (\Throwable $error) {
            error_log('Social Preview Cards image unavailable ('.get_class($error).').');
            return null;
        }
        return $r->getBaseUrl().'/'.$folder.'/socialPreviewCards/'.$jpg;
    }

    public static function attach($r, $view, string $tpl, array $style): void
    {
        $journal = $r->getContext();
        $id = $journal->getId();
        $page = $r->getRequestedPage() ?: 'index';
        $op = $r->getRequestedOp() ?: 'index';
        $key = $page.'/'.$op;
        $site = self::plain($journal->getLocalizedName());
        $intro = self::plain($journal->getLocalizedData('searchDescription') ?: $journal->getLocalizedData('description'));
        $title = $description = $by = $edition = '';
        $type = 'website';
        if (in_array($key, ['article/view','issue/view','issue/current'], true)) {
            $issue = $view->getTemplateVars('issue');
            if (!$issue?->getPublished() || $issue->getJournalId() != $id) return;
            $edition = self::plain($issue->getIssueIdentification(['showTitle'=>false]));
            if ($page === 'article') {
                if ($tpl !== 'frontend/pages/article.tpl' && !str_ends_with($tpl,'-inlineHtmlGalley:displayInline.tpl')) return;
                $article = $view->getTemplateVars('article');
                $p = $article?->getCurrentPublication();
                if (!$p || $article->getData('status') != 3 || $article->getData('contextId') != $id
                    || $p->getData('status') != 3 || $p->getData('issueId') != $issue->getId()
                    || !($when = strtotime($p->getData('datePublished') ?: '')) || $when > time()
                    || $view->getTemplateVars('publication')?->getId() != $p->getId()) return;
                $url = $r->url(null, 'article', 'view', [$article->getBestId()]);
                $title = self::plain($p->getLocalizedFullTitle());
                $description = self::plain($p->getLocalizedData('abstract'));
                $names = [];
                foreach ($p->getData('authors') ?? [] as $author) {
                    if (!$author->getData('includeInBrowse')) continue;
                    $names[] = self::plain($author->getFullName(false, false, $p->getData('locale')));
                }
                $by = implode(', ', array_filter($names));
                $type = 'article';
            } else {
                if ($tpl !== 'frontend/pages/issue.tpl') return;
                $url = $r->url(null, 'issue', 'view', [$issue->getBestIssueId()]);
                $title = self::plain($issue->getLocalizedTitle()) ?: $edition;
                if ($title === $edition) $edition = '';
                $description = self::plain($issue->getLocalizedDescription());
            }
        } elseif ($key === 'announcement/view' && $tpl === 'frontend/pages/announcement.tpl') {
            $a = $view->getTemplateVars('announcement');
            if (!$a || $a->assocId != $id || !$journal->getData('enableAnnouncements')) return;
            $url = $r->url(null, 'announcement', 'view', [$a->id]);
            $title = self::plain($view->getTemplateVars('announcementTitle'));
            $description = self::plain($a->getLocalizedData('descriptionShort') ?: $a->getLocalizedData('description'));
        } elseif ($tpl === 'frontend/pages/indexJournal.tpl' && $page === 'index') {
            $url = $r->url($journal->getPath());
            $title = $site;
        } else {
            $pages = ['issue/archive'=>['issueArchive','navigation.archives'],
                'about/index'=>['about','about.aboutContext'], 'about/submissions'=>['submissions','about.submissions'],
                'about/contact'=>['contact','about.contact'], 'announcement/index'=>['announcements','announcement.announcements']];
            if (!isset($pages[$key]) || $tpl !== 'frontend/pages/'.$pages[$key][0].'.tpl') return;
            $title = __($pages[$key][1]);
            if (str_starts_with($title, '##')) return;
            $url = $r->url(null, $page, $op);
        }
        if ($title === '') return;
        $image = self::image($r, $style, $title, $by, $edition);
        $summary = mb_strimwidth($description ?: ($intro ?: $site), 0, 215, '…');
        $alt = mb_substr($title.($by ? ' — '.$by : '').($edition ? ' · '.$edition : '').' · '.$site, 0, 420);
        $tags = ['og:title'=>$title, 'og:site_name'=>$site, 'og:type'=>$type, 'og:url'=>$url,
            'og:description'=>$summary, 'twitter:title'=>$title, 'twitter:description'=>$summary,
            'twitter:card'=>$image ? 'summary_large_image' : 'summary'];
        if ($image) {
            $tags += ['og:image'=>$image, 'og:image:width'=>'1200', 'og:image:height'=>'630',
                'og:image:type'=>'image/jpeg', 'og:image:alt'=>$alt, 'twitter:image'=>$image, 'twitter:image:alt'=>$alt];
        }
        $html = '';
        foreach ($tags as $name=>$value) {
            $attr = str_starts_with($name,'og:') ? 'property' : 'name';
            $html .= '<meta '.$attr.'="'.$name.'" content="'.htmlspecialchars($value, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8').'">'."\n";
        }
        $view->addHeader('socialPreviewCards', $html);
    }
}

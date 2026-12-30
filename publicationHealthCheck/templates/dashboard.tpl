{extends file="layouts/backend.tpl"}
{block name="page"}
<section class="phc" data-labels="{$phcLabels|escape}" v-pre>
  <h1>{translate key="plugins.generic.publicationHealthCheck.name"}</h1>
  <p><b>{$phcTotal|intval} {translate key="plugins.generic.publicationHealthCheck.published"}</b> · {$phcFlagged|intval} {translate key="plugins.generic.publicationHealthCheck.onThisPageNeedReview"}</p>
  <p>{translate key="plugins.generic.publicationHealthCheck.checksApplyToCurrentArticlesIn"}</p>
  <p><a href="{$phcExport|escape}" class="phc-btn">{translate key="plugins.generic.publicationHealthCheck.downloadPageCsv"}</a> {translate key="plugins.generic.publicationHealthCheck.nbspUpTo25RecordsPer"}</p>
  {foreach from=$phcRows item=item}
  <article data-phc>
    <h2><a href="{$item.url|escape}" target="_blank" rel="noopener noreferrer">{$item.title|escape}</a></h2>
    <p>{$item.doi|default:"No DOI"|escape} · {$item.files|escape}</p>
    {if $item.flags}<ul>{foreach from=$item.flags item=flag}<li>{$flag|escape}</li>{/foreach}</ul>
    {else}<p class="phc-clear">{translate key="plugins.generic.publicationHealthCheck.noFlagsInStoredRecords"}</p>{/if}
    <p>{translate key="plugins.generic.publicationHealthCheck.crossrefAndDoiRedirect"} {$item.checked|escape}</p>
    <button type="button" data-phc-url="{$item.url|escape}" data-phc-doi="{$item.doi|escape}">{translate key="plugins.generic.publicationHealthCheck.inspectPublicPage"}</button>
    <div class="phc-report" role="status"></div>
  </article>
  {foreachelse}<p>{translate key="plugins.generic.publicationHealthCheck.noPublishedArticlesFound"}</p>{/foreach}
  {if $phcPrev}<a href="{$phcPrev|escape}">{translate key="plugins.generic.publicationHealthCheck.previousPage"}</a>{/if}
  {if $phcNext}<a href="{$phcNext|escape}">{translate key="plugins.generic.publicationHealthCheck.nextPage"}</a>{/if}
  <p>{translate key="plugins.generic.publicationHealthCheck.publicChecksRequestTheArticleWithout"}</p>
</section>
{/block}

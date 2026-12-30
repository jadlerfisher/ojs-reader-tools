{extends file="layouts/backend.tpl"}
{block name="page"}
<div class="jc" v-pre>
 <div class="jc-top"><div><h1>{translate key="plugins.generic.citationReview.citationReview"}</h1><p>{translate key="plugins.generic.citationReview.onlyApprovedWorksAppearUnder"} <strong>{translate key="plugins.generic.citationReview.citedBy"}</strong> {translate key="plugins.generic.citationReview.onPublishedArticles"}</p></div>
 <span class="jc-badge">{if $jcServer}{translate key="plugins.generic.citationReview.journalServer"}{else}{translate key="plugins.generic.citationReview.discoveryOff"}{/if}</span></div>
 <section class="jc-check" aria-label="{translate key="plugins.generic.citationReview.discoveryStatus"}">
  <div>
    {if empty($jcLast)}<strong>{translate key="plugins.generic.citationReview.waitingForTheFirstCheck"}</strong>
    {elseif $jcLast.status==='failed'}<strong>{translate key="plugins.generic.citationReview.lastCheckFailed"}</strong> {translate key="plugins.generic.citationReview.publishedCitationsAreUnchanged"}
    {else}<strong>{$jcLast.indexed|intval} {translate key="plugins.generic.citationReview.of"} {$jcLast.published|intval} {translate key="plugins.generic.citationReview.doisIndexed"}</strong>
    <span> · {$jcLast.new_count|intval} {translate key="plugins.generic.citationReview.new"} {$jcLast.existing|intval} {translate key="plugins.generic.citationReview.alreadyRecorded"} {$jcLast.internal|intval} {translate key="plugins.generic.citationReview.internalLinksExcluded"}</span>{/if}
    {if $jcServer}
     <small>{translate key="plugins.generic.citationReview.openalexDiscoveryIsEnabledTheServerScheduler"}</small>
    {else}
     <small>{translate key="plugins.generic.citationReview.scheduledDiscoveryIsDisabledYouCanStill"}</small>
    {/if}
  </div>
  {if !empty($jcLast)}<div>{translate key="plugins.generic.citationReview.lastCheck"}<small>{$jcLast.finished_at|escape} {translate key="plugins.generic.citationReview.utc"}</small></div>{/if}
 </section>
 {if $jcStale}<p class="jc-warn" role="alert">{translate key="plugins.generic.citationReview.noSuccessfulServerCheckInTheLast"}</p>{/if}
 <nav aria-label="{translate key="plugins.generic.citationReview.citationStatus"}">
  {foreach from=$jcTabs key=key item=label}
    <a href="{$jcHome|escape}?filter={$key|escape}"{if $key===$jcFilter} aria-current="page"{/if}>{$label|escape} <span>{$jcCounts[$key]|intval}</span></a>
  {/foreach}
 </nav>
 {if $jcNotice}<p role="status" class="jc-result">{$jcNotice|escape}</p>{/if}
 {if !$jcList}<p class="jc-result">{if $jcFilter==='pending'}{translate key="plugins.generic.citationReview.youReUpToDateNewMatches"}{else}{translate key="plugins.generic.citationReview.noEntriesInThisView"}{/if}</p>{/if}
 {foreach from=$jcList item=entry}
  <article aria-labelledby="jc-{$entry.id|intval}-{$entry@iteration}">
   <div class="jc-meta">
    {if $jcFilter==='history'}<strong>{$entry.event|escape} · {$entry.actor|escape}</strong>
    {elseif $jcFilter==='pending'}<strong>{if $entry.flag}{translate key="plugins.generic.citationReview.verifyBibliography"}{else}{translate key="plugins.generic.citationReview.newMatch"}{/if}</strong>
    {elseif $jcFilter==='approved'}<strong>{translate key="plugins.generic.citationReview.publishedCitation"}</strong>
    {else}<strong>{translate key="plugins.generic.citationReview.tabs.declined"}</strong>{/if}
    <time>{$entry.date|escape} {translate key="plugins.generic.citationReview.utc"}</time>
   </div>
   <h2 id="jc-{$entry.id|intval}-{$entry@iteration}"><a href="{$entry.source|escape}" target="_blank" rel="noopener noreferrer">{$entry.title|escape} <span aria-hidden="true">↗</span></a></h2>
   <p class="jc-byline">{$entry.authors|escape} · {$entry.venue|escape} · {$entry.year|intval}</p>
   <p class="jc-target">{translate key="plugins.generic.citationReview.cites"} {if $entry.url}<a href="{$entry.url|escape}" target="_blank" rel="noopener noreferrer">{$entry.article|escape}</a>{else}{$entry.article|escape}{/if}
     <small>{$entry.targetDoi|escape}</small></p>
   {if $jcFilter!=='history'}
    <p class="{if $entry.flag}jc-warn{else}jc-evidence{/if}">{$entry.evidence|escape}</p>
    <div class="jc-actions">
     <div>
       {if $entry.doi}<a href="{$entry.source|escape}" target="_blank" rel="noopener noreferrer">{translate key="plugins.generic.citationReview.publisher"}</a>{/if}
       {if $entry.oa}<a href="https://openalex.org/{$entry.oa|escape}" target="_blank" rel="noopener noreferrer">{translate key="plugins.generic.citationReview.openalex2"}</a>{/if}
     </div>
     <form method="post" action="{$jcReturn|escape}">
       {csrf}
       <input type="hidden" name="candidate" value="{$entry.id|intval}">
       <input type="hidden" name="revision" value="{$entry.revision|intval}">
       {if $jcFilter==='pending'}
         <button name="decision" value="decline" class="jc-secondary">{translate key="plugins.generic.citationReview.decline"}</button>
         {if $entry.url}
          {if $entry.flag}<details><summary>{translate key="plugins.generic.citationReview.reviewBeforeApproving"}</summary>
           <p>{translate key="plugins.generic.citationReview.confirmTheSourceCitesThisPublicationApproval"}</p>
           <button name="decision" value="approve">{translate key="plugins.generic.citationReview.confirmAndApprove"}</button>
          </details>{else}<button name="decision" value="approve">{translate key="plugins.generic.citationReview.approve"}</button>{/if}
         {/if}
       {elseif $jcFilter==='approved'}<button name="decision" value="withdraw" class="jc-secondary">{translate key="plugins.generic.citationReview.withdrawFromArticle"}</button>
       {else}<button name="decision" value="reopen">{translate key="plugins.generic.citationReview.returnToReview"}</button>{/if}
     </form>
    </div>
   {/if}
  </article>
 {/foreach}
 <div class="jc-pages">
   {if $jcOffset}<a href="{$jcHome|escape}?filter={$jcFilter|escape}&amp;start={$jcOffset-$jcLimit}">{translate key="plugins.generic.citationReview.previousPage"}</a>{/if}
   {if $jcMore}<a href="{$jcHome|escape}?filter={$jcFilter|escape}&amp;start={$jcOffset+$jcLimit}">{translate key="plugins.generic.citationReview.nextPage"}</a>{/if}
 </div>
</div>
{/block}

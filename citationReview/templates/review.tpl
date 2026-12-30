{extends file="layouts/backend.tpl"}
{block name="page"}
<div class="jc" v-pre>
 <div class="jc-top"><div><h1>Citation review</h1><p>Only approved works appear under <strong>Cited by</strong> on published articles.</p></div>
 <span class="jc-badge">{if $jcServer}Journal server{else}Discovery off{/if}</span></div>
 <section class="jc-check" aria-label="Discovery status">
  <div>
    {if empty($jcLast)}<strong>Waiting for the first check</strong>
    {elseif $jcLast.status==='failed'}<strong>Last check failed</strong> · Published citations are unchanged.
    {else}<strong>{$jcLast.indexed|intval} of {$jcLast.published|intval} DOIs indexed</strong>
    <span> · {$jcLast.new_count|intval} new · {$jcLast.existing|intval} already recorded · {$jcLast.internal|intval} internal links excluded</span>{/if}
    {if $jcServer}
     <small>OpenAlex discovery is enabled. The server scheduler controls the check time.</small>
    {else}
     <small>Scheduled discovery is disabled. You can still review existing matches.</small>
    {/if}
  </div>
  {if !empty($jcLast)}<div>Last check<small>{$jcLast.finished_at|escape} UTC</small></div>{/if}
 </section>
 {if $jcStale}<p class="jc-warn" role="alert">No successful server check in the last 26 hours. Check the citation task on your server.</p>{/if}
 <nav aria-label="Citation status">
  {foreach from=$jcTabs key=key item=label}
    <a href="{$jcHome|escape}?filter={$key|escape}"{if $key===$jcFilter} aria-current="page"{/if}>{$label|escape} <span>{$jcCounts[$key]|intval}</span></a>
  {/foreach}
 </nav>
 {if $jcNotice}<p role="status" class="jc-result">{$jcNotice|escape}</p>{/if}
 {if !$jcList}<p class="jc-result">{if $jcFilter==='pending'}You’re up to date. New matches will appear here after the next check.{else}No entries in this view.{/if}</p>{/if}
 {foreach from=$jcList item=entry}
  <article aria-labelledby="jc-{$entry.id|intval}-{$entry@iteration}">
   <div class="jc-meta">
    {if $jcFilter==='history'}<strong>{$entry.event|escape} · {$entry.actor|escape}</strong>
    {elseif $jcFilter==='pending'}<strong>{if $entry.flag}Verify bibliography{else}New match{/if}</strong>
    {elseif $jcFilter==='approved'}<strong>Published citation</strong>
    {else}<strong>Declined</strong>{/if}
    <time>{$entry.date|escape} UTC</time>
   </div>
   <h2 id="jc-{$entry.id|intval}-{$entry@iteration}"><a href="{$entry.source|escape}" target="_blank" rel="noopener noreferrer">{$entry.title|escape} <span aria-hidden="true">↗</span></a></h2>
   <p class="jc-byline">{$entry.authors|escape} · {$entry.venue|escape} · {$entry.year|intval}</p>
   <p class="jc-target">Cites {if $entry.url}<a href="{$entry.url|escape}" target="_blank" rel="noopener noreferrer">{$entry.article|escape}</a>{else}{$entry.article|escape}{/if}
     <small>{$entry.targetDoi|escape}</small></p>
   {if $jcFilter!=='history'}
    <p class="{if $entry.flag}jc-warn{else}jc-evidence{/if}">{$entry.evidence|escape}</p>
    <div class="jc-actions">
     <div>
       {if $entry.doi}<a href="{$entry.source|escape}" target="_blank" rel="noopener noreferrer">Publisher ↗</a>{/if}
       {if $entry.oa}<a href="https://openalex.org/{$entry.oa|escape}" target="_blank" rel="noopener noreferrer">OpenAlex ↗</a>{/if}
     </div>
     <form method="post" action="{$jcReturn|escape}">
       {csrf}
       <input type="hidden" name="candidate" value="{$entry.id|intval}">
       <input type="hidden" name="revision" value="{$entry.revision|intval}">
       {if $jcFilter==='pending'}
         <button name="decision" value="decline" class="jc-secondary">Decline</button>
         {if $entry.url}
          {if $entry.flag}<details><summary>Review before approving</summary>
           <p>Confirm the source cites this publication. Approval makes it visible immediately.</p>
           <button name="decision" value="approve">Confirm and approve</button>
          </details>{else}<button name="decision" value="approve">Approve</button>{/if}
         {/if}
       {elseif $jcFilter==='approved'}<button name="decision" value="withdraw" class="jc-secondary">Withdraw from article</button>
       {else}<button name="decision" value="reopen">Return to review</button>{/if}
     </form>
    </div>
   {/if}
  </article>
 {/foreach}
 <div class="jc-pages">
   {if $jcOffset}<a href="{$jcHome|escape}?filter={$jcFilter|escape}&amp;start={$jcOffset-$jcLimit}">← Previous page</a>{/if}
   {if $jcMore}<a href="{$jcHome|escape}?filter={$jcFilter|escape}&amp;start={$jcOffset+$jcLimit}">Next page →</a>{/if}
 </div>
</div>
{/block}

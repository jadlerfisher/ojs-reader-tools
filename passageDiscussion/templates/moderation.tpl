{extends file="layouts/backend.tpl"}
{block name="page"}
<div class="jr" v-pre>
  <div class="jr-header">
    <div>
      <h1>Reader discussions</h1>
      <p>{$jnScope|escape}{if $jnStaff} · All journal discussions{/if}</p>
    </div>
    {if $jnStaff}
      {if $jnPaused}
        <form method="post" action="{$jnHome|escape}">{csrf}
          <button name="op" value="reopen">Reopen commenting</button>
        </form>
      {else}
        <details class="jr-confirm">
          <summary><span>Pause new comments</span><span>Cancel pause</span></summary>
          <p><strong>Pause discussions across the journal?</strong> No one can add notes or replies until a journal editor or manager reopens commenting. Published notes stay visible and readers can still report concerns.</p>
          <form method="post" action="{$jnHome|escape}">{csrf}
            <input type="hidden" name="op" value="pause">
            <button type="submit" name="confirm" value="pause-journal">Confirm journal-wide pause</button>
          </form>
        </details>
      {/if}
    {/if}
  </div>
  <nav aria-label="Filter contributions">
    {foreach from=$jnViews key=code item=label}
      <a href="{$jnHome|escape}?filter={$code|escape}" {if $jnFilter===$code}aria-current="page"{/if}>{$label|escape} <span>{$jnCounts[$code]|intval}</span></a>
    {/foreach}
  </nav>
  {if $jnResult}<p role="status" class="jr-notice">{$jnResult|escape}</p>{/if}
  {if $jnPaused}<p class="jr-alert">New contributions are paused. Readers may still report concerns.</p>{/if}
  {if $jnAlerts>=3}<p role="alert" class="jr-alert"><strong>Activity alert</strong> · {$jnAlerts|intval} reports, spam decisions or blocked attempts in 30 minutes. <a href="{$jnHome|escape}?filter=history">Review history</a></p>{/if}
  {if $jnFilter==='reported'}<p class="jr-note-info">Reported contributions remain visible until an editor hides them or marks them as spam. Dismissing a report keeps the contribution visible.</p>{/if}
  {if $jnFilter==='spam'}<p class="jr-note-info">Spam is hidden from readers. Restore sends a contribution back for independent review. The original replies stay hidden.</p>{/if}
  {if $jnFilter==='history'}
    <div class="jr-history">
      <h2>Moderation history</h2>
      <p>Times are in UTC. Account numbers are visible only to authorized moderators.</p>
      <ol>
        {foreach from=$jnEvents item=entry}
         <li>
           <div><strong>{$entry.action|escape}</strong>{if $entry.note} · Contribution #{$entry.note|intval}{/if}
             {if $entry.detail}<p>{$entry.detail|escape}</p>{/if}
           </div>
           <div>Account #{$entry.actor|intval}<br>{$entry.date|escape}</div>
         </li>
        {foreachelse}<li>No activity yet.</li>{/foreach}
      </ol>
    </div>
  {else}
  {foreach from=$jnItems item=n}
    <article aria-labelledby="jr-{$n.id|intval}">
      <div class="jr-row">
        <h2 id="jr-{$n.id|intval}">{$n.title|escape}</h2>
        {if $jnFilter==='spam'}<span>Paragraph {$n.passage.number|intval}</span>
        {else}<a class="jr-jump" href="{$n.url|escape}#review-{$n.thread|intval}">Paragraph {$n.passage.number|intval} <span aria-hidden="true">↗</span></a>{/if}
      </div>
      <blockquote>{$n.passage.context|escape}</blockquote>
      {if $n.parent}<details><summary>In reply to a reader</summary><p>{$n.parent|escape}</p></details>{/if}
      <p class="jr-meta">{if $n.parent}Reply{else}Note{/if} #{$n.id|intval} · {if $n.own}You · {/if}{if $n.moderator}{$n.moderator|escape} <span class="jr-badge">Moderator</span>{else}Reader{/if} · {$n.date|escape}</p>
      {if $n.links}<span class="jr-flag">Check links · {$n.links|intval}</span>{/if}
      {foreach from=$n.reports key=reason item=amount}<span class="jr-flag">{$reason|escape} · {$amount|intval} {if $amount==1}report{else}reports{/if}</span>{/foreach}
      {if $n.suspended}<span class="jr-flag">Commenting suspended</span>{/if}
      <p class="jr-note">{$n.message|escape}</p>
      <div class="jr-row jr-tools">
        {if $n.own}
          <p>Another editor must review your contribution.</p>
        {else}
          <form method="post" action="{$n.url|escape}">
            {csrf}
            <input type="hidden" name="fromQueue" value="1">
            <input type="hidden" name="filter" value="{$jnFilter|escape}">
            <input type="hidden" name="note" value="{$n.id|intval}">
            <input type="hidden" name="pdVersion" value="{$n.version|intval}">
            {if $jnFilter==='pending'}
              <button type="submit" name="pdAction" value="approve">Approve</button>
              <button type="submit" name="pdAction" value="decline">Decline</button>
            {elseif $jnFilter==='spam'}
              <button name="pdAction" value="restore">Restore to review</button>
            {else}
              {if $n.reports}<button name="pdAction" value="dismiss">Dismiss report</button>{/if}
              <button name="pdAction" value="hide">{if $n.parent}Hide reply{else}Hide thread{/if}</button>
            {/if}
            {if $jnFilter!=='spam'}<button name="pdAction" value="spam">Mark as spam</button>{/if}
          </form>
        {/if}
        <a href="{$n.url|escape}?discussion=approved#pd-discussion">Reader view <span aria-hidden="true">→</span></a>
      </div>
      {if $jnStaff && !$n.staff && !$n.own}
        <div class="jr-account">
          {if !$n.suspended}
            <details class="jr-confirm">
              <summary><span>Suspend this reader for 7 days</span><span>Cancel suspension</span></summary>
              <p><strong>Suspend the reader who wrote contribution #{$n.id|intval}?</strong> For seven days this reader cannot post notes, reply or report concerns anywhere in the journal. Other account access stays the same. This action leaves the contribution and any reports unchanged.</p>
          {/if}
          <form method="post" action="{$n.url|escape}">
            {csrf}
            <input type="hidden" name="fromQueue" value="1">
            <input type="hidden" name="filter" value="{$jnFilter|escape}">
            <input type="hidden" name="note" value="{$n.id|intval}">
            <input type="hidden" name="pdVersion" value="{$n.version|intval}">
            {if $n.suspended}
              <button name="pdAction" value="resume">Restore commenting</button>
            {else}
              <input type="hidden" name="pdAction" value="suspend">
              <button type="submit" name="confirm" value="suspend-{$n.id|intval}">Confirm 7-day suspension</button>
            {/if}
          </form>
          {if !$n.suspended}</details>{/if}
        </div>
      {/if}
    </article>
  {foreachelse}
    <div class="jr-empty">{if $jnFilter==='pending'}No contributions are awaiting review.{elseif $jnFilter==='reported'}No unresolved reports.{elseif $jnFilter==='spam'}No contributions marked as spam.{else}There are no approved contributions yet.{/if}</div>
  {/foreach}
  {/if}
  <div class="jr-row jr-tools">
    {if $jnOffset>0}<a href="{$jnHome|escape}?filter={$jnFilter|escape}&amp;start={$jnOffset-30}">← Previous</a>{/if}
    {if $jnOffset+30<$jnCounts[$jnFilter]}<a href="{$jnHome|escape}?filter={$jnFilter|escape}&amp;start={$jnOffset+30}">Next →</a>{/if}
  </div>
</div>
{/block}

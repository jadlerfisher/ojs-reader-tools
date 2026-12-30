{extends file="layouts/backend.tpl"}
{block name="page"}
<div class="jr" v-pre>
  <div class="jr-header">
    <div>
      <h1>{translate key="plugins.generic.passageDiscussion.readerDiscussions"}</h1>
      <p>{$jnScope|escape}{if $jnStaff} {translate key="plugins.generic.passageDiscussion.allJournalDiscussions"}{/if}</p>
    </div>
    {if $jnStaff}
      {if $jnPaused}
        <form method="post" action="{$jnHome|escape}">{csrf}
          <button name="op" value="reopen">{translate key="plugins.generic.passageDiscussion.reopenCommenting"}</button>
        </form>
      {else}
        <details class="jr-confirm">
          <summary><span>{translate key="plugins.generic.passageDiscussion.pauseNewComments"}</span><span>{translate key="plugins.generic.passageDiscussion.cancelPause"}</span></summary>
          <p><strong>{translate key="plugins.generic.passageDiscussion.pauseDiscussionsAcrossTheJournal"}</strong> {translate key="plugins.generic.passageDiscussion.noOneCanAddNotesOrReplies"}</p>
          <form method="post" action="{$jnHome|escape}">{csrf}
            <input type="hidden" name="op" value="pause">
            <button type="submit" name="confirm" value="pause-journal">{translate key="plugins.generic.passageDiscussion.confirmJournalWidePause"}</button>
          </form>
        </details>
      {/if}
    {/if}
  </div>
  <nav aria-label="{translate key="plugins.generic.passageDiscussion.filterContributions"}">
    {foreach from=$jnViews key=code item=label}
      <a href="{$jnHome|escape}?filter={$code|escape}" {if $jnFilter===$code}aria-current="page"{/if}>{$label|escape} <span>{$jnCounts[$code]|intval}</span></a>
    {/foreach}
  </nav>
  {if $jnResult}<p role="status" class="jr-notice">{$jnResult|escape}</p>{/if}
  {if $jnPaused}<p class="jr-alert">{translate key="plugins.generic.passageDiscussion.newContributionsArePausedReadersMayStill"}</p>{/if}
  {if $jnAlerts>=3}<p role="alert" class="jr-alert"><strong>{translate key="plugins.generic.passageDiscussion.activityAlert"}</strong> · {$jnAlerts|intval} {translate key="plugins.generic.passageDiscussion.reportsSpamDecisionsOrBlockedAttemptsIn"} <a href="{$jnHome|escape}?filter=history">{translate key="plugins.generic.passageDiscussion.reviewHistory"}</a></p>{/if}
  {if $jnFilter==='reported'}<p class="jr-note-info">{translate key="plugins.generic.passageDiscussion.reportedContributionsRemainVisibleUntilAnEditor"}</p>{/if}
  {if $jnFilter==='spam'}<p class="jr-note-info">{translate key="plugins.generic.passageDiscussion.spamIsHiddenFromReadersRestoreSends"}</p>{/if}
  {if $jnFilter==='history'}
    <div class="jr-history">
      <h2>{translate key="plugins.generic.passageDiscussion.views.history"}</h2>
      <p>{translate key="plugins.generic.passageDiscussion.timesAreInUTCAccountNumbersAre"}</p>
      <ol>
        {foreach from=$jnEvents item=entry}
         <li>
           <div><strong>{$entry.action|escape}</strong>{if $entry.note} {translate key="plugins.generic.passageDiscussion.contribution"}{$entry.note|intval}{/if}
             {if $entry.detail}<p>{$entry.detail|escape}</p>{/if}
           </div>
           <div>{translate key="plugins.generic.passageDiscussion.account"}{$entry.actor|intval}<br>{$entry.date|escape}</div>
         </li>
        {foreachelse}<li>{translate key="plugins.generic.passageDiscussion.noActivityYet"}</li>{/foreach}
      </ol>
    </div>
  {else}
  {foreach from=$jnItems item=n}
    <article aria-labelledby="jr-{$n.id|intval}">
      <div class="jr-row">
        <h2 id="jr-{$n.id|intval}">{$n.title|escape}</h2>
        {if $jnFilter==='spam'}<span>{translate key="plugins.generic.passageDiscussion.paragraph"} {$n.passage.number|intval}</span>
        {else}<a class="jr-jump" href="{$n.url|escape}#review-{$n.thread|intval}">{translate key="plugins.generic.passageDiscussion.paragraph"} {$n.passage.number|intval} <span aria-hidden="true">↗</span></a>{/if}
      </div>
      <blockquote>{$n.passage.context|escape}</blockquote>
      {if $n.parent}<details><summary>{translate key="plugins.generic.passageDiscussion.inReplyToAReader"}</summary><p>{$n.parent|escape}</p></details>{/if}
      <p class="jr-meta">{if $n.parent}{translate key="plugins.generic.passageDiscussion.reply"}{else}{translate key="plugins.generic.passageDiscussion.note"}{/if} #{$n.id|intval} · {if $n.own}{translate key="plugins.generic.passageDiscussion.you"} {/if}{if $n.moderator}{$n.moderator|escape} <span class="jr-badge">{translate key="plugins.generic.passageDiscussion.moderator"}</span>{else}{translate key="plugins.generic.passageDiscussion.reader"}{/if} · {$n.date|escape}</p>
      {if $n.links}<span class="jr-flag">{translate key="plugins.generic.passageDiscussion.checkLinks"} {$n.links|intval}</span>{/if}
      {foreach from=$n.reports key=reason item=amount}<span class="jr-flag">{$reason|escape} · {$amount|intval} {if $amount==1}{translate key="plugins.generic.passageDiscussion.report"}{else}{translate key="plugins.generic.passageDiscussion.reports"}{/if}</span>{/foreach}
      {if $n.suspended}<span class="jr-flag">{translate key="plugins.generic.passageDiscussion.commentingSuspended"}</span>{/if}
      <p class="jr-note">{$n.message|escape}</p>
      <div class="jr-row jr-tools">
        {if $n.own}
          <p>{translate key="plugins.generic.passageDiscussion.anotherEditorMustReviewYourContribution"}</p>
        {else}
          <form method="post" action="{$n.url|escape}">
            {csrf}
            <input type="hidden" name="fromQueue" value="1">
            <input type="hidden" name="filter" value="{$jnFilter|escape}">
            <input type="hidden" name="note" value="{$n.id|intval}">
            <input type="hidden" name="pdVersion" value="{$n.version|intval}">
            {if $jnFilter==='pending'}
              <button type="submit" name="pdAction" value="approve">{translate key="plugins.generic.passageDiscussion.approve"}</button>
              <button type="submit" name="pdAction" value="decline">{translate key="plugins.generic.passageDiscussion.decline"}</button>
            {elseif $jnFilter==='spam'}
              <button name="pdAction" value="restore">{translate key="plugins.generic.passageDiscussion.restoreToReview"}</button>
            {else}
              {if $n.reports}<button name="pdAction" value="dismiss">{translate key="plugins.generic.passageDiscussion.dismissReport"}</button>{/if}
              <button name="pdAction" value="hide">{if $n.parent}{translate key="plugins.generic.passageDiscussion.hideReply"}{else}{translate key="plugins.generic.passageDiscussion.hideThread"}{/if}</button>
            {/if}
            {if $jnFilter!=='spam'}<button name="pdAction" value="spam">{translate key="plugins.generic.passageDiscussion.markAsSpam"}</button>{/if}
          </form>
        {/if}
        <a href="{$n.url|escape}?discussion=approved#pd-discussion">{translate key="plugins.generic.passageDiscussion.readerView"} <span aria-hidden="true">→</span></a>
      </div>
      {if $jnStaff && !$n.staff && !$n.own}
        <div class="jr-account">
          {if !$n.suspended}
            <details class="jr-confirm">
              <summary><span>{translate key="plugins.generic.passageDiscussion.suspendThisReaderFor7Days"}</span><span>{translate key="plugins.generic.passageDiscussion.cancelSuspension"}</span></summary>
              <p><strong>{translate key="plugins.generic.passageDiscussion.suspendTheReaderWhoWroteContribution"}{$n.id|intval}?</strong> {translate key="plugins.generic.passageDiscussion.forSevenDaysThisReaderCannotPost"}</p>
          {/if}
          <form method="post" action="{$n.url|escape}">
            {csrf}
            <input type="hidden" name="fromQueue" value="1">
            <input type="hidden" name="filter" value="{$jnFilter|escape}">
            <input type="hidden" name="note" value="{$n.id|intval}">
            <input type="hidden" name="pdVersion" value="{$n.version|intval}">
            {if $n.suspended}
              <button name="pdAction" value="resume">{translate key="plugins.generic.passageDiscussion.restoreCommenting"}</button>
            {else}
              <input type="hidden" name="pdAction" value="suspend">
              <button type="submit" name="confirm" value="suspend-{$n.id|intval}">{translate key="plugins.generic.passageDiscussion.confirm7DaySuspension"}</button>
            {/if}
          </form>
          {if !$n.suspended}</details>{/if}
        </div>
      {/if}
    </article>
  {foreachelse}
    <div class="jr-empty">{if $jnFilter==='pending'}{translate key="plugins.generic.passageDiscussion.noContributionsAreAwaitingReview"}{elseif $jnFilter==='reported'}{translate key="plugins.generic.passageDiscussion.noUnresolvedReports"}{elseif $jnFilter==='spam'}{translate key="plugins.generic.passageDiscussion.noContributionsMarkedAsSpam"}{else}{translate key="plugins.generic.passageDiscussion.thereAreNoApprovedContributionsYet"}{/if}</div>
  {/foreach}
  {/if}
  <div class="jr-row jr-tools">
    {if $jnOffset>0}<a href="{$jnHome|escape}?filter={$jnFilter|escape}&amp;start={$jnOffset-30}">{translate key="plugins.generic.passageDiscussion.previous"}</a>{/if}
    {if $jnOffset+30<$jnCounts[$jnFilter]}<a href="{$jnHome|escape}?filter={$jnFilter|escape}&amp;start={$jnOffset+30}">{translate key="plugins.generic.passageDiscussion.next"}</a>{/if}
  </div>
</div>
{/block}

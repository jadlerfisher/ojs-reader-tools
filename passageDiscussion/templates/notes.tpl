{function name="pdByline" note=null}
  <div class="jn-by">
    <span>{if $note.own}{translate key="plugins.generic.passageDiscussion.you"} {/if}{if $note.moderator}{$note.moderator|escape}{else}{translate key="plugins.generic.passageDiscussion.reader"}{/if}</span>
    {if $note.moderator}<span class="jn-badge">{translate key="plugins.generic.passageDiscussion.moderator"}</span>{/if}
    <time datetime="{$note.when|escape}">{$note.when|escape}</time>
    {if $note.state==='pending'}<span class="jn-pending">{translate key="plugins.generic.passageDiscussion.pending"}</span>{/if}
  </div>
{/function}
 {function name="pdHumanCheck"}
    <label hidden aria-hidden="true">{translate key="plugins.generic.passageDiscussion.leaveEmpty"} <input type="text" name="officeFax" tabindex="-1" autocomplete="off"></label>
    {if $pdNotes.check}
      <input type="hidden" name="checkId" value="{$pdNotes.check.id|escape}">
      <label>{translate key="plugins.generic.passageDiscussion.verification"} {$pdNotes.check.question|escape}<input type="text" inputmode="numeric" name="checkAnswer" required autocomplete="off"></label>
      <a href="{url page="about" op="contact"}">{translate key="plugins.generic.passageDiscussion.getHelpWithVerification"}</a>
    {/if}
{/function}
{function name="pdReviewActions" note=null}
  {if !$note.own && $pdNotes.mayReport && $note.state==='approved'}
    {if $note.reported}<p class="jn-reported">{translate key="plugins.generic.passageDiscussion.reportReceived"}</p>{else}
      <details class="jn-report">
        <summary>{translate key="plugins.generic.passageDiscussion.report2"}</summary>
        <form method="post" action="{$pdNotes.url|escape}#pd-discussion">
          {csrf}
          <input type="hidden" name="pdVersion" value="{$pdNotes.version|intval}">
          <input type="hidden" name="note" value="{$note.id|intval}">
          <label>{translate key="plugins.generic.passageDiscussion.reasonForReporting"}
            <select name="reason" required>
              <option value="">{translate key="plugins.generic.passageDiscussion.chooseAReason"}</option>
              {foreach from=$pdNotes.reasons key=code item=label}
                <option value="{$code|escape}">{$label|escape}</option>
              {/foreach}
            </select>
          </label>
          {pdHumanCheck}
          <button type="submit" class="pd-button" name="pdAction" value="report">{translate key="plugins.generic.passageDiscussion.sendPrivateReport"}</button>
        </form>
      </details>
    {/if}
  {/if}
  {if $note.own || $pdNotes.editor}
    <form class="jn-actions" method="post" action="{$pdNotes.url|escape}#pd-discussion">
      {csrf}
      <input type="hidden" name="pdVersion" value="{$pdNotes.version|intval}">
      <input type="hidden" name="note" value="{$note.id|intval}">
      {if $note.own}
        <button type="submit" name="pdAction" value="withdraw">{translate key="plugins.generic.passageDiscussion.withdraw"}</button>
      {elseif $note.state==='pending'}
        <button type="submit" name="pdAction" value="approve">{translate key="plugins.generic.passageDiscussion.approve"}</button>
        <button type="submit" name="pdAction" value="decline">{translate key="plugins.generic.passageDiscussion.decline"}</button>
      {else}
        <button type="submit" name="pdAction" value="hide">{translate key="plugins.generic.passageDiscussion.hide"}</button>
      {/if}
    </form>
  {/if}
{/function}
<details id="pd-discussion" class="jn-panel"
    data-choose="{translate key="plugins.generic.passageDiscussion.chooseInTheArticle"}"
    data-notes="{translate key="plugins.generic.passageDiscussion.js.notes"}"
    data-read-notes="{translate key="plugins.generic.passageDiscussion.js.readNotes" number="__N__"}"
    data-note="{translate key="plugins.generic.passageDiscussion.yourNote"}"
    data-reply="{translate key="plugins.generic.passageDiscussion.js.reply"}"
    data-cancel="{translate key="plugins.generic.passageDiscussion.js.cancel"}"
    data-pick="{translate key="plugins.generic.passageDiscussion.js.pick" number="__N__"}">
  <summary><span>{translate key="plugins.generic.passageDiscussion.discussion"}</span><small>{$pdNotes.count|intval}{if $pdNotes.pending} · {$pdNotes.pending|intval} {translate key="plugins.generic.passageDiscussion.pending2"}{/if}</small></summary>
  <div class="jn-body">
    <div class="jn-top">
      {if $pdNotes.preview}
        <p class="jn-label">{translate key="plugins.generic.passageDiscussion.approvedOnly"}</p><a href="{$pdNotes.url|escape}#pd-discussion">{translate key="plugins.generic.passageDiscussion.allOptions"}</a>
      {else}
        <p class="jn-label">{translate key="plugins.generic.passageDiscussion.readerNotes"}</p>
        {if $pdNotes.signedIn}<a href="{$pdNotes.url|escape}?discussion=approved#pd-discussion">{translate key="plugins.generic.passageDiscussion.readerView"}</a>{/if}
      {/if}
    </div>
    {if $pdNotes.message}<p class="jn-status" role="status">{$pdNotes.message|escape}</p>{/if}
    {if $pdNotes.dashboard}<p><a href="{$pdNotes.dashboard|escape}">{translate key="plugins.generic.passageDiscussion.reviewInDashboard"}</a></p>{/if}
    <p class="jn-rules"><a href="{$pdNotes.guidelines|escape}">{translate key="plugins.generic.passageDiscussion.discussionGuidelines"}</a></p>
    {if $pdNotes.paused}<p class="jn-status">{translate key="plugins.generic.passageDiscussion.newNotesAndRepliesArePausedYou"}</p>{/if}
    {if $pdNotes.suspended}<p class="jn-status">{translate key="plugins.generic.passageDiscussion.commentingOnThisAccountIsPausedSee"}</p>{/if}
    {if $pdNotes.reader}
      <details class="jn-compose"{if !$pdNotes.count} open{/if}>
        <summary>{translate key="plugins.generic.passageDiscussion.addANote"}</summary>
      <form method="post" action="{$pdNotes.url|escape}#pd-discussion" class="jn-write">
        {csrf}
        <input type="hidden" name="pdVersion" value="{$pdNotes.version|intval}">
        <input type="hidden" name="note" value="0">
        <label for="jn-passage">{translate key="plugins.generic.passageDiscussion.passage"}</label>
        <select id="jn-passage" name="passage" required>
          <option value="">{translate key="plugins.generic.passageDiscussion.chooseAParagraph"}</option>
          {foreach from=$pdNotes.passages key=key item=p}
            <option value="{$key|escape}" data-n="{$p.number|intval}">{$p.number|intval}. {$p.quote|escape}</option>
          {/foreach}
        </select>
        <button type="button" class="jn-pick" hidden>{translate key="plugins.generic.passageDiscussion.chooseInTheArticle"}</button>
        <label for="jn-message">{translate key="plugins.generic.passageDiscussion.yourNote"}</label>
        <textarea id="jn-message" name="noteText" rows="4" maxlength="1200" required aria-describedby="jn-hint"></textarea>
        {pdHumanCheck}
        <p id="jn-hint">{translate key="plugins.generic.passageDiscussion.upTo1200CharactersAndTwo"}</p>
        <button type="submit" class="pd-button" name="pdAction" value="submit">{translate key="plugins.generic.passageDiscussion.submitForReview"}</button>
        <button type="button" class="jn-stop" hidden>{translate key="plugins.generic.passageDiscussion.cancelReply"}</button>
      </form>
      </details>
    {elseif !$pdNotes.signedIn && !$pdNotes.preview}
      <p>{translate key="plugins.generic.passageDiscussion.discussAPassageWithOtherReadersAn"}</p>
      <a class="jn-login" href="{$pdNotes.login|escape}">{translate key="plugins.generic.passageDiscussion.signInToContribute"} <span aria-hidden="true">→</span></a>
    {elseif !$pdNotes.editor && !$pdNotes.preview && !$pdNotes.paused && !$pdNotes.suspended}
      <p>{translate key="plugins.generic.passageDiscussion.toSubmitNotesYouNeedAVerified"}</p>
    {/if}
    {if $pdNotes.pending}<p role="status" class="jn-label">{$pdNotes.pending|intval} {translate key="plugins.generic.passageDiscussion.awaitingReview"}</p>{/if}
    {foreach from=$pdNotes.threads item=thread}
      <section class="jn-thread" id="jn-thread-{$thread.id|intval}" data-n="{$thread.anchor.number|intval}">
        <h2><a class="jn-jump" href="#pd-passage-{$thread.anchor.number|intval}">{translate key="plugins.generic.passageDiscussion.paragraph"} {$thread.anchor.number|intval} <span aria-hidden="true">↗</span></a></h2>
        <blockquote>{$thread.anchor.quote|escape}</blockquote>
        {pdByline note=$thread}
        <p class="jn-text">{$thread.message|escape}</p>
        {pdReviewActions note=$thread}
        {foreach from=$thread.replies item=reply}
          <div class="jn-reply">
            {pdByline note=$reply}
            <p class="jn-text">{$reply.message|escape}</p>
            {pdReviewActions note=$reply}
          </div>
        {/foreach}
        {if $pdNotes.reader && $thread.state==='approved'}
          <button type="button" class="jn-respond" data-reply="{$thread.id|intval}" hidden>{translate key="plugins.generic.passageDiscussion.reply"}</button>
        {/if}
      </section>
    {foreachelse}
      <p class="jn-empty">{translate key="plugins.generic.passageDiscussion.noApprovedNotesYet"}</p>
    {/foreach}
  </div>
</details>

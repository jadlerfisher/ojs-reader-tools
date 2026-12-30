{function name="pdByline" note=null}
  <div class="jn-by">
    <span>{if $note.own}You · {/if}{if $note.moderator}{$note.moderator|escape}{else}Reader{/if}</span>
    {if $note.moderator}<span class="jn-badge">Moderator</span>{/if}
    <time datetime="{$note.when|escape}">{$note.when|escape}</time>
    {if $note.state==='pending'}<span class="jn-pending">Pending</span>{/if}
  </div>
{/function}
 {function name="pdHumanCheck"}
    <label hidden aria-hidden="true">Leave empty <input type="text" name="officeFax" tabindex="-1" autocomplete="off"></label>
    {if $pdNotes.check}
      <input type="hidden" name="checkId" value="{$pdNotes.check.id|escape}">
      <label>Verification · {$pdNotes.check.question|escape}<input type="text" inputmode="numeric" name="checkAnswer" required autocomplete="off"></label>
      <a href="{url page="about" op="contact"}">Get help with verification</a>
    {/if}
{/function}
{function name="pdReviewActions" note=null}
  {if !$note.own && $pdNotes.mayReport && $note.state==='approved'}
    {if $note.reported}<p class="jn-reported">Report received</p>{else}
      <details class="jn-report">
        <summary>Report</summary>
        <form method="post" action="{$pdNotes.url|escape}#pd-discussion">
          {csrf}
          <input type="hidden" name="pdVersion" value="{$pdNotes.version|intval}">
          <input type="hidden" name="note" value="{$note.id|intval}">
          <label>Reason for reporting
            <select name="reason" required>
              <option value="">Choose a reason</option>
              {foreach from=$pdNotes.reasons key=code item=label}
                <option value="{$code|escape}">{$label|escape}</option>
              {/foreach}
            </select>
          </label>
          {pdHumanCheck}
          <button type="submit" class="pd-button" name="pdAction" value="report">Send private report</button>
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
        <button type="submit" name="pdAction" value="withdraw">Withdraw</button>
      {elseif $note.state==='pending'}
        <button type="submit" name="pdAction" value="approve">Approve</button>
        <button type="submit" name="pdAction" value="decline">Decline</button>
      {else}
        <button type="submit" name="pdAction" value="hide">Hide</button>
      {/if}
    </form>
  {/if}
{/function}
<details id="pd-discussion" class="jn-panel">
  <summary><span>Discussion</span><small>{$pdNotes.count|intval}{if $pdNotes.pending} · {$pdNotes.pending|intval} pending{/if}</small></summary>
  <div class="jn-body">
    <div class="jn-top">
      {if $pdNotes.preview}
        <p class="jn-label">Approved only</p><a href="{$pdNotes.url|escape}#pd-discussion">All options</a>
      {else}
        <p class="jn-label">Reader notes</p>
        {if $pdNotes.signedIn}<a href="{$pdNotes.url|escape}?discussion=approved#pd-discussion">Reader view</a>{/if}
      {/if}
    </div>
    {if $pdNotes.message}<p class="jn-status" role="status">{$pdNotes.message|escape}</p>{/if}
    {if $pdNotes.dashboard}<p><a href="{$pdNotes.dashboard|escape}">Review in dashboard →</a></p>{/if}
    <p class="jn-rules"><a href="{$pdNotes.guidelines|escape}">Discussion guidelines</a></p>
    {if $pdNotes.paused}<p class="jn-status">New notes and replies are paused. You can still report a concern.</p>{/if}
    {if $pdNotes.suspended}<p class="jn-status">Commenting on this account is paused. See the guidelines for appeals.</p>{/if}
    {if $pdNotes.reader}
      <details class="jn-compose"{if !$pdNotes.count} open{/if}>
        <summary>Add a note</summary>
      <form method="post" action="{$pdNotes.url|escape}#pd-discussion" class="jn-write">
        {csrf}
        <input type="hidden" name="pdVersion" value="{$pdNotes.version|intval}">
        <input type="hidden" name="note" value="0">
        <label for="jn-passage">Passage</label>
        <select id="jn-passage" name="passage" required>
          <option value="">Choose a paragraph</option>
          {foreach from=$pdNotes.passages key=key item=p}
            <option value="{$key|escape}" data-n="{$p.number|intval}">{$p.number|intval}. {$p.quote|escape}</option>
          {/foreach}
        </select>
        <button type="button" class="jn-pick" hidden>Choose in the article</button>
        <label for="jn-message">Your note</label>
        <textarea id="jn-message" name="noteText" rows="4" maxlength="1200" required aria-describedby="jn-hint"></textarea>
        {pdHumanCheck}
        <p id="jn-hint">Up to 1,200 characters and two links. An editor reviews every note and reply. The journal retains your account ID. Public notes show “Reader” or your moderator role.</p>
        <button type="submit" class="pd-button" name="pdAction" value="submit">Submit for review</button>
        <button type="button" class="jn-stop" hidden>Cancel reply</button>
      </form>
      </details>
    {elseif !$pdNotes.signedIn && !$pdNotes.preview}
      <p>Discuss a passage with other readers. An editor reviews every note and reply before it appears.</p>
      <a class="jn-login" href="{$pdNotes.login|escape}">Sign in to contribute <span aria-hidden="true">→</span></a>
    {elseif !$pdNotes.editor && !$pdNotes.preview && !$pdNotes.paused && !$pdNotes.suspended}
      <p>To submit notes, you need a verified account with the reader role for this journal.</p>
    {/if}
    {if $pdNotes.pending}<p role="status" class="jn-label">{$pdNotes.pending|intval} awaiting review</p>{/if}
    {foreach from=$pdNotes.threads item=thread}
      <section class="jn-thread" id="jn-thread-{$thread.id|intval}" data-n="{$thread.anchor.number|intval}">
        <h2><a class="jn-jump" href="#pd-passage-{$thread.anchor.number|intval}">Paragraph {$thread.anchor.number|intval} <span aria-hidden="true">↗</span></a></h2>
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
          <button type="button" class="jn-respond" data-reply="{$thread.id|intval}" hidden>Reply</button>
        {/if}
      </section>
    {foreachelse}
      <p class="jn-empty">No approved notes yet.</p>
    {/foreach}
  </div>
</details>

{extends file="layouts/backend.tpl"}
{block name="page"}
<div class="jr" v-pre>
 <h1>{translate key="plugins.generic.passageDiscussion.readerDiscussions"}</h1>
 <article class="jr-verify">
   <h2>{translate key="plugins.generic.passageDiscussion.verifyYourEditorAccount"}</h2>
   <p>{translate key="plugins.generic.passageDiscussion.enterTheCurrentSixDigitCodeFrom"}</p>
   {if $jnError}<p role="alert" class="jr-alert">{$jnError|escape}</p>{/if}
   <form method="post" action="{$jnHome|escape}">
     {csrf}
     <input type="hidden" name="op" value="verify">
     <label>{translate key="plugins.generic.passageDiscussion.authenticatorCode"} <input type="text" inputmode="numeric" name="otp" autocomplete="one-time-code" pattern="[0-9]{ldelim}6{rdelim}" minlength="6" maxlength="6" required></label>
     <button type="submit" value="approve">{translate key="plugins.generic.passageDiscussion.verify"}</button>
   </form>
 </article>
</div>
{/block}

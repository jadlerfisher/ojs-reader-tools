{extends file="layouts/backend.tpl"}
{block name="page"}
<div class="jc" v-pre>
 <h1>{translate key="plugins.generic.citationReview.citationReview"}</h1>
 <article class="jc-verify">
  <h2>{translate key="plugins.generic.citationReview.verifyYourEditorAccount"}</h2>
  <p>{translate key="plugins.generic.citationReview.enterTheSixDigitCodeFromYour"}</p>
  {if $jcError}<p class="jc-warn" role="alert">{$jcError|escape}</p>{/if}
  <form method="post" action="{$jcReturn|escape}">
   {csrf}<label>{translate key="plugins.generic.citationReview.authenticatorCode"} <input type="text" inputmode="numeric" name="otp" autocomplete="one-time-code" pattern="[0-9]{ldelim}6{rdelim}" minlength="6" maxlength="6" required></label>
   <button name="decision" value="verify">{translate key="plugins.generic.citationReview.verify"}</button>
  </form>
 </article>
</div>
{/block}

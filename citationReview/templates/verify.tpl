{extends file="layouts/backend.tpl"}
{block name="page"}
<div class="jc" v-pre>
 <h1>Citation review</h1>
 <article class="jc-verify">
  <h2>Verify your editor account</h2>
  <p>Enter the six-digit code from your authenticator. Citation review stays unlocked for one hour.</p>
  {if $jcError}<p class="jc-warn" role="alert">{$jcError|escape}</p>{/if}
  <form method="post" action="{$jcReturn|escape}">
   {csrf}<label>Authenticator code <input type="text" inputmode="numeric" name="otp" autocomplete="one-time-code" pattern="[0-9]{ldelim}6{rdelim}" minlength="6" maxlength="6" required></label>
   <button name="decision" value="verify">Verify</button>
  </form>
 </article>
</div>
{/block}

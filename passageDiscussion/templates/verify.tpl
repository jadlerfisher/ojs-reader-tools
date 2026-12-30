{extends file="layouts/backend.tpl"}
{block name="page"}
<div class="jr" v-pre>
 <h1>Reader discussions</h1>
 <article class="jr-verify">
   <h2>Verify your editor account</h2>
   <p>Enter the current six-digit code from your authenticator to access private notes and moderation controls for one hour.</p>
   {if $jnError}<p role="alert" class="jr-alert">{$jnError|escape}</p>{/if}
   <form method="post" action="{$jnHome|escape}">
     {csrf}
     <input type="hidden" name="op" value="verify">
     <label>Authenticator code <input type="text" inputmode="numeric" name="otp" autocomplete="one-time-code" pattern="[0-9]{ldelim}6{rdelim}" minlength="6" maxlength="6" required></label>
     <button type="submit" value="approve">Verify</button>
   </form>
 </article>
</div>
{/block}

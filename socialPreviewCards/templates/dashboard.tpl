{extends file="layouts/backend.tpl"}
{block name="page"}
<section class="spc" v-pre>
  <h1>{translate key="plugins.generic.socialPreviewCards.name"}</h1>
  <p>{translate key="plugins.generic.socialPreviewCards.setTheDesignForThisJournal"}</p>
  {if $spSaved}<p role="status">{translate key="plugins.generic.socialPreviewCards.brandingSavedNewCardsAreCreated"}</p>{/if}
  <div class="spc-columns">
    <form method="post" action="{$rtUrl|escape}">
      {csrf}
      <label>{translate key="plugins.generic.socialPreviewCards.journalDisplayName"}<input type="text" name="name" maxlength="130" value="{$sp.name|escape}"></label>
      <label>{translate key="plugins.generic.socialPreviewCards.shortName"}<input type="text" name="mark" maxlength="15" value="{$sp.mark|escape}"></label>
      <label><input type="checkbox" name="logo" {if $sp.logo}checked{/if}> {translate key="plugins.generic.socialPreviewCards.useTheJournalHeaderLogoWhen"}</label>
      <label>{translate key="plugins.generic.socialPreviewCards.footerText"}<input type="text" name="line" maxlength="90" value="{$sp.line|escape}"></label>
      <div class="spc-colors">
        <label>{translate key="plugins.generic.socialPreviewCards.background"} <input type="color" name="background" value="{$sp.background|escape}"></label>
        <label>{translate key="plugins.generic.socialPreviewCards.accent"} <input type="color" name="accent" value="{$sp.accent|escape}"></label>
      </div>
      <label>{translate key="plugins.generic.socialPreviewCards.titleTypeface"}<select name="font"><option value="serif">{translate key="plugins.generic.socialPreviewCards.serif"}</option><option value="sans" {if $sp.font==='sans'}selected{/if}>{translate key="plugins.generic.socialPreviewCards.sansSerif"}</option></select></label>
      <label>{translate key="plugins.generic.socialPreviewCards.artwork"}<select name="layout"><option value="waves">{translate key="plugins.generic.socialPreviewCards.waves"}</option><option value="orbit" {if $sp.layout==='orbit'}selected{/if}>{translate key="plugins.generic.socialPreviewCards.orbit"}</option></select></label>
      <button type="submit">{translate key="plugins.generic.socialPreviewCards.saveBranding"}</button>
    </form>
    <div><h2>{translate key="plugins.generic.socialPreviewCards.journalHomepage"}</h2>
      {if $spImage}<img src="{$spImage|escape}" alt="{translate key="plugins.generic.socialPreviewCards.currentJournalSharingCard"}">
      <p><a href="{$spImage|escape}" download>{translate key="plugins.generic.socialPreviewCards.downloadPreview"}</a> {translate key="plugins.generic.socialPreviewCards.1200630Jpeg"}</p>
      {else}<p role="alert">{translate key="plugins.generic.socialPreviewCards.imageUnavailableCheckThePublicJournal"}</p>{/if}
      <p>{translate key="plugins.generic.socialPreviewCards.saveToRefreshThePreviewEach"}</p>
    </div>
  </div>
</section>
{/block}

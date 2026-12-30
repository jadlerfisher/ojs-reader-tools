<nav id="ejf-links" aria-label="{translate key="plugins.generic.enhancedJournalFeeds.journalFeeds"}">
  <strong>{translate key="plugins.generic.enhancedJournalFeeds.followThisJournal"}</strong>
  {foreach from=$ejfLinks item=feed}
    <a href="{$feed.url|escape}">{$feed.label|escape}</a>
  {/foreach}
</nav>

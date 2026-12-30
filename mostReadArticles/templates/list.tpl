<section id="most-read-articles" aria-labelledby="mr-heading">
  <div class="mr-head"><h2 id="mr-heading">{translate key="plugins.generic.mostReadArticles.mostReadArticles"}</h2><span>{translate key="plugins.generic.mostReadArticles.allTime"}</span></div>
  <ol>
    {foreach from=$mrItems item=entry}
      <li>
        <div class="mr-main">
          <a href="{url page="article" op="view" path=$entry.path}">{$entry.title|escape}</a>
          {if $entry.authors}<div class="mr-authors">{$entry.authors|escape}</div>{/if}
          <div class="mr-metrics">
            <span><b>{$entry.views|escape}</b> {if $entry.views==='1'}{translate key="plugins.generic.mostReadArticles.view"}{else}{translate key="plugins.generic.mostReadArticles.views"}{/if}</span>
            {if $entry.source}
              <span><b>{$entry.count|escape}</b> {if $entry.single}{translate key="plugins.generic.mostReadArticles.citation"}{else}{translate key="plugins.generic.mostReadArticles.citations"}{/if}</span>
              <span class="mr-source">{$entry.source|escape}</span>
            {else}
              <span>{translate key="plugins.generic.mostReadArticles.citationsUnavailable"}</span>
            {/if}
          </div>
        </div>
      </li>
    {/foreach}
  </ol>
</section>

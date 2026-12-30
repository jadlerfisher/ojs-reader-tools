<aside id="ism-side" aria-label="{translate key="plugins.generic.issueSideMenu.exploreThisIssue"}">
    <details id="ism-contents" open>
      <summary><span>{translate key="plugins.generic.issueSideMenu.inThisIssue"}</span><small>{translate key="plugins.generic.issueSideMenu.position" position=$ismPosition total=$ismContents|count}</small></summary>
      <div class="ism-contents-body">
        <a class="ism-issue-name" href="{url page="issue" op="view" path=$issue->getBestIssueId()}">
          {$issue->getIssueIdentification()|escape} <span aria-hidden="true">↗</span>
        </a>
        <nav aria-label="{translate key="plugins.generic.issueSideMenu.issueContents"}">
        {foreach from=$ismSections item=group}
          <div class="ism-issue-group">
            <h2 id="ism-section-{$group.id|intval}">{$group.title|escape}</h2>
            <ol start="{$group.start|intval}" aria-labelledby="ism-section-{$group.id|intval}">
            {foreach from=$group.articles item=entry}
              <li><a href="{url page="article" op="view" path=$entry.id}"{if $entry.current} aria-current="page"{/if}>
                {if $entry.current}<strong>{translate key="plugins.generic.issueSideMenu.readingNow"}</strong>{/if}{$entry.title|escape}
              </a></li>
            {/foreach}
            </ol>
          </div>
        {/foreach}
        </nav>
      </div>
    </details>
  </aside>
  <nav id="ism-turn" aria-label="{translate key="plugins.generic.issueSideMenu.continueReading"}">
    {if $ismPrev}<a rel="prev" href="{url page="article" op="view" path=$ismPrev.id}"><span>{translate key="plugins.generic.issueSideMenu.previousArticle"}</span>{$ismPrev.title|escape}</a>{/if}
    {if $ismNext}<a rel="next" href="{url page="article" op="view" path=$ismNext.id}"><span>{translate key="plugins.generic.issueSideMenu.nextArticle"}</span>{$ismNext.title|escape}</a>{/if}
  </nav>

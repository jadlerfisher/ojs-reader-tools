<aside id="ism-side" aria-label="Explore this issue">
    <details id="ism-contents" open>
      <summary><span>In this issue</span><small>{$ismPosition} of {$ismContents|count}</small></summary>
      <div class="ism-contents-body">
        <a class="ism-issue-name" href="{url page="issue" op="view" path=$issue->getBestIssueId()}">
          {$issue->getIssueIdentification()|escape} <span aria-hidden="true">↗</span>
        </a>
        <nav aria-label="Issue contents">
        {foreach from=$ismSections item=group}
          <div class="ism-issue-group">
            <h2 id="ism-section-{$group.id|intval}">{$group.title|escape}</h2>
            <ol start="{$group.start|intval}" aria-labelledby="ism-section-{$group.id|intval}">
            {foreach from=$group.articles item=entry}
              <li><a href="{url page="article" op="view" path=$entry.id}"{if $entry.current} aria-current="page"{/if}>
                {if $entry.current}<strong>Reading now</strong>{/if}{$entry.title|escape}
              </a></li>
            {/foreach}
            </ol>
          </div>
        {/foreach}
        </nav>
      </div>
    </details>
  </aside>
  <nav id="ism-turn" aria-label="Continue reading">
    {if $ismPrev}<a rel="prev" href="{url page="article" op="view" path=$ismPrev.id}"><span>← Previous article</span>{$ismPrev.title|escape}</a>{/if}
    {if $ismNext}<a rel="next" href="{url page="article" op="view" path=$ismNext.id}"><span>Next article →</span>{$ismNext.title|escape}</a>{/if}
  </nav>

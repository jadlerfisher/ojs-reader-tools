<details id="cr-cited-by">
  <summary>Cited by <span>{$crCitingWorks|count}</span></summary>
  {if $crCitingWorks}
    <p>Latest approval <time datetime="{$crChecked|escape}">{$crChecked|escape}</time></p>
    <ol>
      {foreach from=$crCitingWorks item=work}
        <li><a href="{$work.url|escape}" rel="external">{$work.title|escape} ↗</a>
          <div>{$work.authors|escape} · <i>{$work.venue|escape}</i> · {$work.year|intval}</div>
        </li>
      {/foreach}
    </ol>
    <p>Editors review matches from <a href="https://openalex.org/">OpenAlex</a> with reference data from <a href="https://www.crossref.org/">Crossref</a> when available.</p>
  {else}
    <p>No external citations have been approved yet.</p>
  {/if}
</details>

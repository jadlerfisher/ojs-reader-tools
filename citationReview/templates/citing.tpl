<details id="cr-cited-by">
  <summary>{translate key="plugins.generic.citationReview.citedBy"} <span>{$crCitingWorks|count}</span></summary>
  {if $crCitingWorks}
    <p>{translate key="plugins.generic.citationReview.latestApproval"} <time datetime="{$crChecked|escape}">{$crChecked|escape}</time></p>
    <ol>
      {foreach from=$crCitingWorks item=work}
        <li><a href="{$work.url|escape}" rel="external">{$work.title|escape} ↗</a>
          <div>{$work.authors|escape} · <i>{$work.venue|escape}</i> · {$work.year|intval}</div>
        </li>
      {/foreach}
    </ol>
    <p>{translate key="plugins.generic.citationReview.editorsReviewMatchesFrom"} <a href="https://openalex.org/">{translate key="plugins.generic.citationReview.openalex"}</a> {translate key="plugins.generic.citationReview.withReferenceDataFrom"} <a href="https://www.crossref.org/">{translate key="plugins.generic.citationReview.crossref"}</a> {translate key="plugins.generic.citationReview.whenAvailable"}</p>
  {else}
    <p>{translate key="plugins.generic.citationReview.noExternalCitationsHaveBeenApprovedYet"}</p>
  {/if}
</details>

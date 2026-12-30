<?xml version="1.0" encoding="utf-8"?>
<feed xmlns="http://www.w3.org/2005/Atom" xml:lang="{$language|escape}">
  <title>{$journal->getLocalizedName()|strip_tags|escape} · {translate key="announcement.announcements"}</title>
  <id>{$selfUrl|escape}</id>
  <link rel="self" type="application/atom+xml" href="{$selfUrl|escape}"/>
  <updated>{$ejfUpdated|escape}</updated>
  <author><name>{$journal->getLocalizedName()|strip_tags|escape}</name></author>
  {foreach from=$announcements item=entry}
    {capture assign="ejfUrl"}{url page="announcement" op="view" path=$entry->id escape=false}{/capture}
    <entry>
      <title>{$entry->getLocalizedData('fullTitle')|strip_tags|escape}</title>
      <id>{$ejfUrl|escape}</id>
      <link rel="alternate" href="{$ejfUrl|escape}"/>
      <published>{$entry->datePosted->format('c')|escape}</published>
      <updated>{$entry->datePosted->format('c')|escape}</updated>
      <summary>{$entry->getLocalizedData('description')|strip_tags|escape}</summary>
    </entry>
  {/foreach}
</feed>

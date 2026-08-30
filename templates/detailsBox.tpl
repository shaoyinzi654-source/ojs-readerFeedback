{** readerFeedback **}{$pMarkup}
{if $pCssUrl}<link rel="stylesheet" href="{$pCssUrl|escape}">{/if}
{if $pJsUrl}<script>window.{$pCfgName} = {$pConfig};</script>
<script src="{$pJsUrl|escape}" defer></script>{/if}

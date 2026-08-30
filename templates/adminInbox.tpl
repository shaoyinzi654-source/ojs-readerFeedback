{** readerFeedback: editor inbox **}<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<title>{translate key="plugins.generic.readerFeedback.ui.adminTitle"}</title>
	<style>
		body {{ font-family: -apple-system, "Segoe UI", "Microsoft YaHei", sans-serif; background: #f4f6f8; margin: 0; padding: 40px 20px; }}
		.card {{ max-width: 900px; margin: 0 auto; background: #fff; border-radius: 8px; padding: 28px 32px; box-shadow: 0 2px 12px rgba(0,0,0,.08); }}
		h1 {{ font-size: 20px; margin-top: 0; }}
		table {{ width: 100%; border-collapse: collapse; }}
		th, td {{ text-align: left; padding: 8px 10px; border-bottom: 1px solid #eef0f2; font-size: 13px; vertical-align: top; }}
		th {{ color: #666; }}
		.badge {{ display: inline-block; padding: 1px 8px; border-radius: 10px; font-size: 11px; }}
		.pending {{ background: #fff3cd; color: #8a6d3b; }}
		.handled {{ background: #d8ead8; color: #2e7d32; }}
		a {{ color: #14508c; }}
	</style>
</head>
<body>
	<div class="card">
		<h1>{translate key="plugins.generic.readerFeedback.ui.adminTitle"}</h1>
		<table>
			<tr><th>{translate key="plugins.generic.readerFeedback.ui.when"}</th><th>{translate key="plugins.generic.readerFeedback.ui.who"}</th><th>{translate key="plugins.generic.readerFeedback.ui.message"}</th><th></th></tr>
			{foreach from=$rows item=r}
				<tr>
					<td>{$r->created_at|escape}</td>
					<td>{$r->name|escape}{if $r->email}<br>{$r->email|escape}{/if}</td>
					<td>{$r->message|escape}</td>
					<td>
						<span class="badge {if $r->handled}handled{else}pending{/if}">{if $r->handled}{translate key="plugins.generic.readerFeedback.ui.handled"}{else}{translate key="plugins.generic.readerFeedback.ui.pending"}{/if}</span><br>
						{if !$r->handled}<a href="{$adminUrl|escape}?handle={$r->id}">{translate key="plugins.generic.readerFeedback.ui.markHandled"}</a><br>{/if}
						<a href="{$adminUrl|escape}?delete={$r->id}">{translate key="plugins.generic.readerFeedback.ui.delete"}</a>
					</td>
				</tr>
			{foreachelse}
				<tr><td colspan="4">{translate key="plugins.generic.readerFeedback.ui.none"}</td></tr>
			{/foreach}
		</table>
		<p><a href="{$backUrl|escape}">← {translate key="plugins.generic.readerFeedback.ui.back"}</a></p>
	</div>
</body>
</html>

{if $_tplname=='modern'}
<div id="contentHeader">
	<div class="left"><i class="fa fa-share" aria-hidden="true"></i> {lng p="forwardoverview"}</div>
</div>
<div class="scrollContainer"><div class="pad">
{else}
<h1><i class="fa fa-share" aria-hidden="true"></i> {lng p="forwardoverview"}</h1>
{/if}

<p>{lng p="forwardoverview_desc"}</p>

<table class="listTable">
	<tr>
		<th class="listTableHead" colspan="2">{lng p="forwardoverview_delete"}</th>
	</tr>
	<tr>
		<td class="listTableLeft">{if $forwardOverviewDelete}{lng p="forwardoverview_enabled"}{else}{lng p="forwardoverview_disabled"}{/if}</td>
		<td class="listTableRight">{lng p="forwardoverview_delete_note"}</td>
	</tr>
</table>

{if $forwardOverviewRows|@count > 0}
<table class="listTable">
	<tr>
		<th class="listTableHead">{lng p="forwardoverview"}</th>
		<th class="listTableHead">{lng p="forwardoverview_target"}</th>
		<th class="listTableHead">{lng p="forwardoverview_status"}</th>
		<th class="listTableHead">{lng p="forwardoverview_delete"}</th>
	</tr>
	{foreach from=$forwardOverviewRows item=forward}
	<tr>
		<td class="listTableLeft">{text noentities=true escape=true value=$forward.type}</td>
		<td class="listTableRight">{text noentities=true escape=true value=$forward.target}</td>
		<td class="listTableRight">{text noentities=true escape=true value=$forward.status}</td>
		<td class="listTableRight">{text noentities=true escape=true value=$forward.delete}</td>
	</tr>
	{/foreach}
</table>
{else}
<p>{lng p="forwardoverview_empty"}</p>
{/if}

{if $_tplname=='modern'}</div></div>{/if}

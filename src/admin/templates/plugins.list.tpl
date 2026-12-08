<fieldset>
	<legend>{lng p="installedplugins"}</legend>

	<div class="card">
		<div class="table-responsive">
			<table class="table table-vcenter table-striped">
				<thead>
				<tr>
					<th style="width: 20px;">&nbsp;</th>
					<th>{lng p="title"}</th>
					<th>{lng p="author"}</th>
					<th>{lng p="info"}</th>
					<th>{lng p="status"}</th>
					<th>&nbsp;</th>
				</tr>
				</thead>
				<thead>
				{foreach from=$plugins item=pluginPackage key=packageSignature}
				<tr class="tableSubHead">
					<td colspan="5">
						<a href="javascript:togglePluginPackage('{$packageSignature}');"><i class="ti ti-chevron-down" id="packageImage_{$packageSignature}" aria-hidden="true"></i></a>
						{if $pluginPackage.name}<b>{lng p="package"}:</b> {text value=$pluginPackage.name}{else}{lng p="withoutpackage"}{/if}
					</td>
					<td class="text-end">
						{if $packageSignature}
						<form method="post" action="{sessionurl file='plugins.php' params="action={$action}&do=deletePackage&package={$packageSignature}"}" style="display:inline;" onsubmit="return confirm('{lng p="realpackage"}');">
							{csrffield}
							<button type="submit" class="btn btn-sm" title="{lng p="delete"}"><i class="fa-regular fa-trash-can"></i></button>
						</form>
						{else}&nbsp;{/if}
					</td>
				</tr>
				</thead>
				<tbody id="package_{$packageSignature}" style="display:;">
				{foreach from=$pluginPackage.plugins item=plugin}
					{cycle name=class values="td1,td2" assign=class}
					<tr class="{$class}">
						<td><i class="fa-solid fa-puzzle-piece {if !$plugin.installed}text-grey{else}text-yellow{/if}"></td>
						<td>
							{text value=$plugin.title}<br />
							<small>{text value=$plugin.name}</small>
						</td>
						<td>{text value=$plugin.author}</td>
						<td>{lng p="version"}: {text value=$plugin.version}<br /><small>{lng p="type"}: {$plugin.type}</small></td>
						<td>{if $plugin.installed}{lng p="installed"}{else}{lng p="notinstalled"}{/if}<br />
							{if $plugin.paused}<small>{lng p="paused"}</small>{/if}</td>
						<td class="text-nowrap text-end">
							<div class="btn-group btn-group-sm">
								<form method="post" action="{sessionurl file='plugins.php' params="action={$action}&do={if $plugin.installed}de{/if}activatePlugin&plugin={$plugin.name}"}" style="display:inline;" onsubmit="return confirm('{lng p="reallyplugin"}');">
									{csrffield}
									<button type="submit" class="btn btn-sm" title="{lng p="acdeactivate"}"><i class="fa-solid fa-toggle-off"></i></button>
								</form>
								{if $plugin.installed}
								<form method="post" action="{sessionurl file='plugins.php' params="action={$action}&do={if $plugin.paused}un{/if}pausePlugin&plugin={$plugin.name}"}" style="display:inline;">
									{csrffield}
									<button type="submit" class="btn btn-sm" title="{if $plugin.paused}{lng p="continue"}{else}{lng p="pause"}{/if}">{if $plugin.paused}error{else}<i class="fa-regular fa-circle-check"></i>{/if}</button>
								</form>
								{/if}
							</div>
						</td>
					</tr>
				{/foreach}
				</tbody>
				{/foreach}
			</table>
		</div>
	</div>
</fieldset>

{if isset($reloadMenu)}
<script>
<!--
	parent.frames['menu'].location.href = 'main.php?action=menu&item=4{$sessionUrlSuffix}';
//-->
</script>
{/if}

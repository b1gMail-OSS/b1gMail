<form name="f1" action="{sessionurl file='email.php' params="do=action&{$folderString}"}" onsubmit="return executeMailMassAction();" method="post">
	{csrffield}
<input type="hidden" name="selectedMailIDs" id="selectedMailIDs" value="" />

<div id="contentHeader">
	<div class="left"{if $templatePrefs.showCheckboxes} style="padding-left:2px;"{/if}>
		{if $templatePrefs.showCheckboxes}<label class="form-check mb-0"><input type="checkbox" class="form-check-input m-0" id="checkAllMails" onclick="if(this.checked) _mailSel.selectAll(); else _mailSel.unselectAll()||showMultiSelPreview(0);" /></label>{/if}
		<i class="ti {if $folderInfo.type == 'inbox'}ti-inbox{elseif $folderInfo.type == 'outbox'}ti-send{elseif $folderInfo.type == 'drafts'}ti-file-pencil{elseif $folderInfo.type == 'spam'}ti-ban{elseif $folderInfo.type == 'trash'}ti-trash{elseif $folderInfo.type == 'intellifolder'}ti-folder{else}ti-folder{/if}" aria-hidden="true"></i> {$folderInfo.title}
	</div>

	<div class="right bm-mail-header-actions">
		<button type="button" class="btn btn-sm btn-ghost-secondary" onclick="toggleFolderFavorite({$folderID});" title="{if !empty($folderIsFavorite)}{lng p="removefromfavorites"}{else}{lng p="addtofavorites"}{/if}" aria-label="{if !empty($folderIsFavorite)}{lng p="removefromfavorites"}{else}{lng p="addtofavorites"}{/if}">
			<i class="ti {if !empty($folderIsFavorite)}ti-star-filled text-yellow{else}ti-star{/if} icon icon-sm me-1" aria-hidden="true"></i>{lng p="folderfavorites"}
		</button>
		{if $folderInfo.type!='intellifolder'&&empty($folderInfo.readonly)}
		<button type="button" class="btn btn-sm btn-ghost-secondary" onclick="showFolderMenu(event, this);" title="{lng p="folderactions"}" aria-label="{lng p="folderactions"}">
			<i class="ti ti-settings icon icon-sm me-1" aria-hidden="true"></i>{lng p="folderactions"}
		</button>
		{/if}

		<button type="button" class="btn btn-sm btn-ghost-secondary" onclick="switchPage({$pageNo})" title="{lng p="refresh"}" aria-label="{lng p="refresh"}">
			<i class="ti ti-refresh icon icon-sm me-1" aria-hidden="true"></i>{lng p="refresh"}
		</button>

		{if empty($folderInfo.readonly)}<button type="button" class="btn btn-sm btn-ghost-secondary" onclick="folderViewOptions({$folderID});" title="{lng p="viewoptions"}" aria-label="{lng p="viewoptions"}">
			<i class="ti ti-layout-sidebar-right icon icon-sm me-1" aria-hidden="true"></i>{lng p="viewoptions"}
		</button>{/if}
	</div>
</div>

<div class="scrollContainer withBottomBar">
<table class="bigTable" id="mailTable">
	<colgroup>
		{if $templatePrefs.showCheckboxes}<col class="bm-mail-col-check" />{/if}
		<col class="bm-mail-col-icon" />
		<col class="bm-mail-col-from" />
		<col class="bm-mail-col-subject" />
		<col class="bm-mail-col-date" />
		<col class="bm-mail-col-size" />
		<col class="bm-mail-col-actions" />
	</colgroup>
	<thead>
	<tr>
		{if $templatePrefs.showCheckboxes}
		<th style="text-align:center;width:24px;">&nbsp;</th>
		{/if}
		<th width="50"><i class="fa fa-envelope"></i></th>
		<th width="20%">
		{if $folderID!=-2}
			<a href="{$selfurl}email.php?folder={$folderID}&sort=von&order={$sortOrderInv}{$sessionUrlSuffix}">{lng p="from"}</a>
			{if $sortColumn=='von'}<i class="fa {$sortOrder}" aria-hidden="true"></i>{/if}
		{else}
			<a href="{$selfurl}email.php?folder={$folderID}&sort=an&order={$sortOrderInv}{$sessionUrlSuffix}">{lng p="to"}</a>
			{if $sortColumn=='an'}<i class="fa {$sortOrder}" aria-hidden="true"></i>{/if}
		{/if}</th>
		<th>
			<a href="{$selfurl}email.php?folder={$folderID}&sort=betreff&order={$sortOrderInv}{$sessionUrlSuffix}">{lng p="subject"}</a>
			{if $sortColumn=='betreff'}<i class="fa {$sortOrder}" aria-hidden="true"></i>{/if}
		</th>
		<th width="130">
			<a href="{$selfurl}email.php?folder={$folderID}&sort=fetched&order={$sortOrderInv}{$sessionUrlSuffix}">{lng p="date"}</a>
			{if $sortColumn=='fetched'}<i class="fa {$sortOrder}" aria-hidden="true"></i>{/if}
		</th>
		<th width="65">
			<a href="{$selfurl}email.php?folder={$folderID}&sort=size&order={$sortOrderInv}{$sessionUrlSuffix}">{lng p="size"}</a>
			{if $sortColumn=='size'}<i class="fa {$sortOrder}" aria-hidden="true"></i>{/if}
		</th>
		<th width="70">&nbsp;</th>
	</tr>
	</thead>

	{if isset($mailList)}
	{assign var=first value=true}
	{foreach from=$mailList key=mailID item=mail}
	{if isset($mail.groupID)}
	{assign var=mailGroupID value=$mail.groupID}
	{else}
	{assign var=mailGroupID value=''}
	{/if}
	{cycle values="listTableTR,listTableTR2" assign="class"}

	{if $mailID<0}
	{cycle values="listTableTR,listTableTR2" assign="class"}
	{if !$first}
	</tbody>
	{/if}
	<tr>
		<td colspan="{if $templatePrefs.showCheckboxes}7{else}6{/if}" class="folderGroup">
			<a style="display:block;cursor:pointer;" onclick="toggleGroup({$mailID},'{if isset($mail.groupID)}{$mail.groupID}{/if}');">&nbsp;<img id="groupImage_{$mailID}" src="{$tpldir}images/{if isset($smarty.cookies.toggleGroup.$mailGroupID) && $smarty.cookies.toggleGroup.$mailGroupID=='closed'}expand{else}contract{/if}.png" width="11" height="11" border="0" align="absmiddle" alt="" />
			&nbsp;{$mail.text} {if isset($mail.date) && $mail.date!=-1}({date timestamp=$mail.date dayonly=true}){/if}</a>
		</td>
	</tr>
	<tbody id="group_{$mailID}" style="display:{if isset($smarty.cookies.toggleGroup.$mailGroupID) && $smarty.cookies.toggleGroup.$mailGroupID=='closed'}none{/if};">
	{assign var=first value=false}
	{else}
	<tr _draggable="true" _ondragstart="mailDragStart(event,{$mailID})" class="{$class}{if $mail.color>0} mailColor_{$mail.color}{/if}" id="mail_{$mailID}_ntr" _onmousedown="return mailMouseDown(event,{$mailID});" _onmouseup="mailMouseUp(event,{$mailID});" {if $folderID==-3}_ondblclick="document.location.href='{sessionurl file='email.compose.php' params="redirect={$mailID}"}';"{else}_ondblclick="document.location.href='{sessionurl file='email.read.php' params="id={$mailID}"|escape:'javascript'}';"{/if} _oncontextmenu="return(false);">
		{if $templatePrefs.showCheckboxes}
		<td style="text-align:center;width:24px;">
			<label class="form-check mb-0"><input type="checkbox" class="form-check-input m-0" id="selecTable_{$mailID}" /></label>
		</td>
		{/if}
		<td nowrap="nowrap">
			<i id="mail_{$mailID}_flagimg" class="{if $mail.flags&16}ti ti-flag-filled bm-mail-flag-icon{elseif $mail.priority==1}ti ti-alert-triangle bm-mail-flag-icon{elseif $mail.priority==-1}ti ti-arrow-down bm-mail-flag-icon{else}{/if}"></i>
			{if !empty($mail.isCalendarInvite)}<i class="fa fa-calendar" title="{lng p="date"}"></i>{/if}
			{if $mail.flags&64}<i class="fa fa-paperclip"></i>{/if}
			{if $mail.flags&4||$mail.flags&2}<i class="fa fa-mail-{if $mail.flags&4}forward{else}reply{/if}"></i>{/if}
		</td>
		{if $folderID!=-2}
		<td id="mail_{$mailID}_col2"{if $sortColumn=='von'&&$mail.color==0} class="listTableTDActive"{elseif $mail.color>0} class="mailColor_{$mail.color}"{/if} nowrap="nowrap"><span id="mail_{$mailID}_span1" class="{if $mail.flags&1}un{/if}readMail"><a draggable="false" href="javascript:void(0);" onclick="currentEMail='{email value=$mail.from_mail}';currentEMailID={$mailID};showAddressMenu(event,true);">
			&nbsp;{if $mail.flags&8}<s>{/if}{if $mail.from_name}{text value=$mail.from_name}{else}{if $mail.from_mail}{email value=$mail.from_mail}{else}-{/if}{/if}{if $mail.flags&8}</s>{/if}
		</a></span>&nbsp;</td>
		{else}
		<td id="mail_{$mailID}_col2"{if $sortColumn=='an'&&$mail.color==0} class="listTableTDActive"{elseif $mail.color>0} class="mailColor_{$mail.color}"{/if} nowrap="nowrap"><span id="mail_{$mailID}_span1" class="{if $mail.flags&1}un{/if}readMail"><a draggable="false" href="javascript:void(0);" onclick="currentEMail='{email value=$mail.to_mail}';currentEMailID={$mailID};showAddressMenu(event,true);">
			&nbsp;{if $mail.flags&8}<s>{/if}{if $mail.to_name}{text value=$mail.to_name}{else}{if $mail.to_mail}{email value=$mail.to_mail}{else}-{/if}{/if}{if $mail.flags&8}</s>{/if}
		</a></span>&nbsp;</td>
		{/if}
		<td id="mail_{$mailID}_col3"{if $sortColumn=='betreff'&&$mail.color==0} class="listTableTDActive"{elseif $mail.color>0} class="mailColor_{$mail.color}"{/if} nowrap="nowrap">
			<a draggable="false" class="bm-mail-wide-subject-link{if $mail.flags&8} bm-mail-deleted{/if}" href="{sessionurl file='email.read.php' params="id={$mailID}"}" onclick="return(false)">
				<span class="bm-mail-wide-subject">
					<i id="maildone_{$mailID}" class="{if $mail.flags&4096}fa fa-check{/if}"></i>
					{if !empty($mail.isCalendarInvite)}<i class="fa fa-calendar" aria-hidden="true"></i>{/if}
					{if $mail.flags&128}<i class="fa fa-bug" aria-hidden="true"></i>{/if}
					{if $mail.flags&256}<i class="fa fa-ban" aria-hidden="true"></i>{/if}
					<span style="background:transparent;" id="mail_{$mailID}_span2" class="{if $mail.flags&1}un{/if}readMail">{text value=$mail.subject}</span>
				</span>
				{if ($templatePrefs.mailListPreviewLines|default:2) > 0 && $mail.preview}<span class="bm-mail-preview">{text value=$mail.preview}</span>{/if}
			</a>
		</td>
		<td id="mail_{$mailID}_col4"{if $sortColumn=='fetched'&&$mail.color==0} class="listTableTDActive"{elseif $mail.color>0} class="mailColor_{$mail.color}"{/if} nowrap="nowrap">&nbsp;{if $mail.flags&8}<s>{/if}{date timestamp=$mail.timestamp nice=true}{if $mail.flags&8}</s>{/if}&nbsp;</td>
		<td class="bm-mail-col-size{if $sortColumn=='size'&&$mail.color==0} listTableTDActive{/if}" nowrap="nowrap">&nbsp;{if $mail.flags&8}<s>{/if}{size bytes=$mail.size}{if $mail.flags&8}</s>{/if}&nbsp;</td>
		<td class="bm-mail-col-actions" nowrap="nowrap">
			<a href="{sessionurl file='email.read.php' params="id={$mailID}"}"><i class="fa fa-envelope-open-o" aria-hidden="true"></i></a>
			<a href="javascript:void(0);" onclick="currentSID='{$sid}';currentID={$mailID};currentSortColumn='{$sortColumn}';showMailMenu(event);"><i class="fa fa-bars" aria-hidden="true"></i></a>
			<a href="{$selfurl}email.php?do=deleteMail&id={$mailID}&{$folderString}{$sessionUrlSuffix}&csrf_token={$csrfToken}"{if $folderID==-5} onclick="return(confirm('{lng p="realdel"}'));"{/if}><i class="fa fa-trash-o" aria-hidden="true"></i></a>
		</td>
	</tr>
	{/if}
	{/foreach}
	{if !$first}
	</tbody>
	{/if}
	{/if}
</table>
</div>

<div id="contentFooter" class="contentFooter bm-mail-list-footer">
	<div class="bm-mail-list-footer-row">
		<div class="bm-mail-footer-actions">
			<div class="input-group input-group-sm bm-mail-action-group">
			<select class="form-select" name="massAction" id="massAction" aria-label="{lng p="selaction"}">
				<option value="-">{lng p="selaction"}</option>

			<optgroup label="{lng p="actions"}">
				{if empty($folderInfo.readonly)}<option value="delete">{lng p="delete"}</option>{/if}
				<option value="forward">{lng p="forward"}</option>
				<option value="download">{lng p="download"}</option>
				{hook id="email.folder.tpl:mailSelect.actions"}
			</optgroup>

			{if empty($folderInfo.readonly)}<optgroup label="{lng p="flags"}">
				<option value="markread">{lng p="markread"}</option>
				<option value="markunread">{lng p="markunread"}</option>
				<option value="mark">{lng p="mark"}</option>
				<option value="unmark">{lng p="unmark"}</option>
				<option value="done">{lng p="markdone"}</option>
				<option value="undone">{lng p="unmarkdone"}</option>
				<option value="markspam">{lng p="markspam"}</option>
				<option value="marknonspam">{lng p="marknonspam"}</option>
				{hook id="email.folder.tpl:mailSelect.flags"}
			</optgroup>

			<optgroup label="{lng p="setmailcolor"}">
				<option value="color_0" class="mailColor_0">{lng p="color_0"}</option>
				<option value="color_1" class="mailColor_1">{lng p="color_1"}</option>
				<option value="color_2" class="mailColor_2">{lng p="color_2"}</option>
				<option value="color_3" class="mailColor_3">{lng p="color_3"}</option>
				<option value="color_4" class="mailColor_4">{lng p="color_4"}</option>
				<option value="color_5" class="mailColor_5">{lng p="color_5"}</option>
				<option value="color_6" class="mailColor_6">{lng p="color_6"}</option>
			</optgroup>

			<optgroup label="{lng p="move"} {lng p="moveto"}">
			{foreach from=$dropdownFolderList key=dFolderID item=dFolderTitle}
			<option value="moveto_{$dFolderID}" style="font-family:courier;">{$dFolderTitle}</option>
			{/foreach}
			</optgroup>{/if}

			{hook id="email.folder.tpl:mailSelect"}
			</select>
			<button type="submit" class="btn btn-primary btn-sm bm-mail-footer-ok" aria-label="{lng p="ok"}">
				<i class="ti ti-check bm-mail-footer-ok-icon" aria-hidden="true"></i>
				<span class="bm-mail-footer-ok-text">{lng p="ok"}</span>
			</button>
			</div>
		</div>

		<div class="bm-mail-footer-pagination">
			<span class="bm-mail-footer-pagenav d-none d-md-inline">{pageNav page=$pageNo pages=$pageCount on=" <span class=\"bm-mail-page-current\">[.t]</span> " off=" <a class=\"pageNav\" href=\"javascript:void(0);\" onclick=\"switchPage(.s);\">.t</a> "}</span>
			<div class="input-group input-group-sm bm-mail-page-group">
				<span class="input-group-text bm-mail-footer-page-label">{lng p="pages"}</span>
				<select class="form-select" onchange="switchPage(this.value)" aria-label="{lng p="pages"}">
				{section name=page start=0 loop=$pageCount step=1}
					<option value="{$smarty.section.page.index+1}"{if $pageNo==$smarty.section.page.index+1} selected="selected"{/if}>{$smarty.section.page.index+1}</option>
				{/section}
				</select>
			</div>
		</div>
	</div>
</div>

</form>


<script>
<!--
	currentSortColumn = '{$sortColumn}';
	currentSortOrder = '{$sortOrder}';
	currentPageNo = {$pageNo};
	currentPageCount = {$pageCount};
	initMailSel();
//-->
</script>

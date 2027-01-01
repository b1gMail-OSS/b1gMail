/*
 * b1gMail
 * Copyright (c) 2021 Patrick Schlangen et al
 *
 * This program is free software; you can redistribute it and/or
 * modify it under the terms of the GNU General Public License
 * as published by the Free Software Foundation; either version 2
 * of the License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, write to the Free Software
 * Foundation, Inc., 51 Franklin Street, Fifth Floor, Boston, MA  02110-1301, USA.
 *
 */

var _mailSel;
var draftAutoSaveStarted = false;
var _currentPreviewMailID = 0;
var _previewEnableExternal = false;
var _previewForceEnableExternal = false;

function loadDraft(id)
{
	document.location.href = bmAppendSession('email.compose.php?redirect='+encodeURIComponent(id));
}

function hideDraftNote(setNoNotify, draftID)
{
	var note = EBID('draftNote');
	if(!note)
		return;
	note.style.display = 'none';
	composeSizer(true);

	if(setNoNotify)
	{
		if(EBID('deleteDraft') && EBID('deleteDraft').checked)
			MakeXMLRequest(bmAppendSession('email.compose.php?action=deleteDraft&id='+draftID), false);
		else
			MakeXMLRequest(bmAppendSession('email.compose.php?action=setNoDraftNotify'), false);
	}
}

function beginDraftAutoSave()
{
	if(draftAutoSaveStarted || !autoSaveDrafts || autoSaveDraftsInterval <= 0)
		return;

	editor.submit();
	if(EBID('subject').length == 0 && EBID('emailText').length == 0)
		return;

	hideDraftNote();
	draftAutoSaveStarted = true;
	window.setTimeout(saveDraft, 1000*autoSaveDraftsInterval);
}

function saveDraft()
{
	editor.submit();

	var form = document.forms.f1;
	var oldDo = EBID('do').value;
	EBID('do').value = 'saveDraft';
	var formData = ajaxFormData(form) + '&autoSave=true';
	EBID('do').value = oldDo;

	var xh = GetXMLHTTP();
	if(xh)
	{
		xh.open('POST', form.action, true);
		xh.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
		var saveDate = new Date();

		xh.onreadystatechange = function()
		{
			if(xh.readyState == 4)
			{
				var draftID = parseInt(xh.responseText);
				if(draftID > 0)
				{
					EBID('baseDraftID').value = draftID;
					EBID('autoSaveNote').innerHTML = '<small><i class="fa fa-floppy-o"></i> '
						+ lang['lastsavedat'].replace('%1', ('0'+saveDate.getHours()).slice(-2))
											 .replace('%2', ('0'+saveDate.getMinutes()).slice(-2))
						+ '</small>';
					window.setTimeout(saveDraft, 1000*autoSaveDraftsInterval);
				}
			}
		};

		xh.send(formData);
	}
}

function readMailUpdateBottomLayerButtons(activeName)
{
	var footer = document.querySelector('#contentFooter.bm-mail-read-footer');
	if(!footer)
		return;

	var buttons = footer.querySelectorAll('[data-bottom-layer]');
	for(var i=0; i<buttons.length; i++)
	{
		var layerName = buttons[i].getAttribute('data-bottom-layer');
		if(activeName && layerName == activeName)
			buttons[i].classList.add('active');
		else
			buttons[i].classList.remove('active');
	}
}

function readMailHideBottomLayers()
{
	var elements = document.getElementsByTagName('div');
	for(var i=0; i<elements.length; i++)
	{
		if(elements[i].id.length > 12
				&& elements[i].id.substr(0, 12) == 'bottomLayer_')
		{
			elements[i].style.display = 'none';
		}
	}

	var scrollContainer = EBID('mailReadScrollContainer');
	if(scrollContainer)
		scrollContainer.setAttribute('class', 'scrollContainer withBottomBar bm-mail-read-scroll');

	var mainArea = EBID('mainContentArea');
	if(mainArea)
		mainArea.classList.remove('bm-mail-read-bottom-layer-open');

	readMailUpdateBottomLayerButtons(null);
}

function readMailShowBottomLayer(name)
{
	var layer = EBID('bottomLayer_'+name);
	var justClose = layer && layer.style.display != 'none' && layer.style.display != '';

	readMailHideBottomLayers();

	if(!justClose && layer)
	{
		var scrollContainer = EBID('mailReadScrollContainer');
		if(scrollContainer)
			scrollContainer.setAttribute('class', 'scrollContainer withBottomBar bm-mail-read-scroll');

		layer.style.display = 'flex';
		var mainArea = EBID('mainContentArea');
		if(mainArea)
			mainArea.classList.add('bm-mail-read-bottom-layer-open');

		readMailUpdateBottomLayerButtons(name);
	}
}

function updatePreviewPosition(s)
{
	document.location.href = bmAppendSession('email.php?folder='+currentFolderID+'&do=setPreviewPosition&pos='+escape(s.value));
}

function _switchFolder(e, retainPreviewMail)
{
	if(e.readyState == 4)
	{
		_lastSelectedMailID = 0;
		var folderObj;
		try
		{
			folderObj = JSON.parse(e.responseText);
		}
		catch(err)
		{
			if(EBID('folderLoading')) EBID('folderLoading').style.display = 'none';
			return;
		}

		currentFolderID = folderObj.id;
		currentSortColumn = folderObj.sortColumn;
		currentSortOrder = folderObj.sortOrder;
		currentPageNo = folderObj.pageNo;
		currentPageCount = folderObj.pageCount;

		initFolderRefresh(currentFolderID, 0);
		setWindowTitle(folderObj.windowTitle);

		EBID('folderMailArea').innerHTML = folderObj.html;
		bmSyncMailFolderCsrf();
		initMailSel();

		if(EBID('previewArea'))
		{
			if(retainPreviewMail)
			{
				if(EBID('mail_' + _currentPreviewMailID + '_ntr'))
				{
					_mailSel.select(EBID('mail_' + _currentPreviewMailID + '_ntr'));
				}
				else
				{
					EBID('previewArea').innerHTML = '';
					showMultiSelPreview(0);
				}
			}
			else
			{
				EBID('previewArea').innerHTML = '';
				showMultiSelPreview(0);
			}
		}

		if(EBID('folderLoading')) EBID('folderLoading').style.display = 'none';
	}
}

function switchFolder(folderID, retainPreviewMail)
{
	if(EBID('folderMailArea'))
	{
		if(!retainPreviewMail)
		{
			_currentPreviewMailID = 0;
			if(EBID('previewArea'))
				EBID('previewArea').innerHTML = '';
		}
		if(EBID('folderLoading')) EBID('folderLoading').style.display = '';
		MakeXMLRequest('email.php?inline=true&folder='+folderID+(typeof(folderNarrowView)!='undefined'&&folderNarrowView?'&narrow=true':''), function(e) {
			_switchFolder(e, retainPreviewMail);
		});
	}
	else
	{
		document.location.href = bmAppendSession('email.php?folder='+folderID);
	}
}

function initMailSel()
{
	var sel = new selecTable(EBID('mailTable'), 'tr', true);
	sel.cbGetItemID = function(element)
	{
		return(element.id.substr(5, element.id.length-9));
	}
	sel.cbRowFilter = function(element)
	{
		return(element.id.length > 9 && element.id.substr(0, 5) == 'mail_' && element.id.substr(element.id.length-4) == '_ntr');
	}
	sel.cbSelectSingleItem = function(element)
	{
		var mailID = this.getItemID(element);

		if(typeof(bmIsTablerMobile) != 'undefined' && bmIsTablerMobile())
		{
			if(currentFolderID == -3)
				document.location.href = bmAppendSession('email.compose.php?redirect=' + mailID );
			else
				document.location.href = bmAppendSession('email.read.php?id=' + mailID );
			return;
		}

		if(EBID('previewArea'))
			togglePreviewPane(mailID, tplDir, currentSID);
		else
		{
			if(currentFolderID == -3)
				document.location.href = bmAppendSession('email.compose.php?redirect=' + mailID );
			else
				document.location.href = bmAppendSession('email.read.php?id=' + mailID );
		}
	}
	sel.cbSelectionChanged = function()
	{
		if(this.sel.length <= 1 || !EBID('previewArea') || !EBID('multiSelPreview'))
			return;
		_lastSelectedMailID = 0;
		showMultiSelPreview(this.sel.length);
	}
	sel.cbItemContextMenu = function(element, event)
	{
		currentID = this.getItemID(element);
		showMailMenu(event);
	}
	sel.cbMultiItemsContextMenu = function(elements, event)
	{
		if(elements.length == 0)
			return;

		var itemIDs = [];
		for (var i=0; i<elements.length; ++i)
			itemIDs.push(this.getItemID(elements[i]));

		currentIDs = itemIDs;
		showMailMenu(event, null, true);
	}
	sel.cbItemDragStart = function(element, event)
	{
		var dragImg = document.createElement('img');
		dragImg.src = tplDir + 'images/li/drag_email' + (this.sel.length>1?'s':'') + '.png';
		dragImg.width = 32;
		dragImg.height = 32;

		event.dataTransfer.setData('emails', this.getIDList());
		event.dataTransfer.setDragImage(dragImg, -10, -10);

		return(true);
	}
	sel.cbItemDoubleClick = function(element)
	{
		if(currentFolderID == -3)
			document.location.href = bmAppendSession('email.compose.php?redirect=' + this.getItemID(element) );
		else
			document.location.href = bmAppendSession('email.read.php?id=' + this.getItemID(element) );
	}
	sel.multiContextMenu = true;
	sel.init();
	_mailSel = sel;
}

function switchPage(page)
{
	_currentPreviewMailID = 0;
	if(EBID('previewArea'))
		EBID('previewArea').innerHTML = '';
	if(EBID('folderLoading')) EBID('folderLoading').style.display = '';
	MakeXMLRequest('email.php?inline=true&folder='+currentFolderID+(typeof(folderNarrowView)!='undefined'&&folderNarrowView?'&narrow=true':'')+'&page='+page+'&sort='+currentSortColumn+'&order='+currentSortOrder, _switchFolder);
}

function composeSizer(justFire)
{
	var or = function()
	{
		var mainContent = EBID('mainContent'),
			composeHeader = EBID('composeHeader'),
			contentHeader = EBID('contentHeader'),
			contentFooter = EBID('contentFooter'),
			composeText = EBID('composeText');

		if(!mainContent || !composeHeader || !contentHeader || !contentFooter || !composeText)
			return;

		var height = getElementMetrics(mainContent, 'h') - 1;
		if(EBID('draftNote') && EBID('draftNote').style.display != 'none')
			height -= getElementMetrics(EBID('draftNote'), 'h');
		height -= getElementMetrics(composeHeader, 'h');
		height -= getElementMetrics(contentHeader, 'h');
		height -= getElementMetrics(contentFooter, 'h');

		if(EBID('safecodeFooter'))
			height -= getElementMetrics(EBID('safecodeFooter'), 'h');

		if(height < 240) height = 240;

		composeText.style.height = height + 'px';

		if(editor)
			editor.setHeight(height);

		if(typeof(IE7) != 'undefined') IE7.recalc();
	}

	if(!justFire)
		addEvent(window, 'resize', or);

	or();
}

function readSizer()
{
	var textArea = EBID('textArea');

	var height = getElementMetrics(EBID('mainContent'), 'h');
	height -= getElementMetrics(EBID('contentHeader'), 'h');
	height -= getElementMetrics(EBID('mailHeader'), 'h');
	height -= getElementMetrics(EBID('bigFormToolbar'), 'h');
	height -= getElementMetrics(EBID('afterText'), 'h');
	height -= getElementMetrics(EBID('textP'), 'h') - getElementMetrics(textArea, 'h');
	height -= 50;

	if(height < 150)
		height = 150;

	textArea.style.height = height + 'px';
}

function folderViewOptions(folderID)
{
	openOverlay(bmAppendSession('email.php?do=viewOptions&folder=' + folderID),
		lang['viewoptions'],
		480,
		180,
		true);
}

function registerFolderHotkeyHandler()
{
	window.onkeydown = function(e)
	{
		var accelKey = accelKeyPressed(e);

		if(e.shiftKey || e.altKey)
			return(true);

		if(e.target.type && (e.target.type == "text" || e.target.type == "textarea"))
			return(true);

		if(accelKey)
		{
			switch(e.keyCode)
			{
			case 65: // a
				if(EBID('allChecker'))
					EBID('allChecker').click();
				else
					_mailSel.selectAll();
				return(false);

			case 85: // u
				EBID('massAction').value = 'markunread';
				transferSelectedMailIDs();
				document.forms['f1'].submit();
				return(false);

			case 82: // r
				EBID('massAction').value = 'markread';
				transferSelectedMailIDs();
				document.forms['f1'].submit();
				return(false);
			}
		}
		else
		{
			switch(e.keyCode)
			{
			case 46: // del
				if(confirm(lang['realdel']))
				{
					transferSelectedMailIDs();
					var idsField = EBID('selectedMailIDs');
					var ids = [];
					if(idsField && idsField.value)
					{
						var parts = idsField.value.split(';');
						for(var i = 0; i < parts.length; i++)
						{
							if(parts[i] !== '')
								ids.push(parseInt(parts[i], 10));
						}
					}
					if(ids.length > 0)
						deleteMail(ids);
					else if(typeof currentID !== 'undefined' && currentID)
						deleteMail(currentID);
				}
				return(false);
			}
		}
	}
}

function reloadFolderList(data)
{
	if(!EBID('folderList'))
		return;

	if(data)
	{
		if(data.length > 10 && data.indexOf('var') >= 0)
		{
			EBID('folderList').innerHTML = '';
			// global eval: a direct eval would declare d and bmEmailFolderTreesHtml() inside this
			// function only, and bmRenderEmailFolderList() would render the old list
			(0, eval)(data);
			if(typeof bmRenderEmailFolderList == 'function')
				bmRenderEmailFolderList();
			else
			{
				EBID('folderList').innerHTML = (typeof bmEmailFolderTreesHtml == 'function') ? bmEmailFolderTreesHtml() : d;
				enableFolderDragTargets();
			}
		}

		return;
	}

	MakeXMLRequest(bmAppendSession('email.php?action=getFolderList'), function(http)
			{
				if(http.readyState == 4 && http.responseText)
					reloadFolderList(http.responseText);
			});
}

function showMailSource(id)
{
	openOverlay(bmAppendSession('email.read.php?action=showSource&id='+id),
		lang['source'],
		620,
		480,
		true);
}

function showDeliveryStatus(mailID)
{
	openOverlay(bmAppendSession('email.read.php?action=deliveryStatus&id='+mailID),
		lang['deliverystatus'],
		500,
		300,
		false);
}

function showAttachedMail(mailID, attID, title)
{
	openOverlay(bmAppendSession('email.read.php?action=attachedMail&id='+mailID+'&attachment='+attID),
		title,
		640,
		480,
		false);
}

function showAttachedZIP(mailID, attID, title)
{
	openOverlay(bmAppendSession('email.read.php?action=attachedZIP&id='+mailID+'&attachment='+attID),
		title,
		640,
		470,
		false);
}

function moveMail(id)
{
	openOverlay(bmAppendSession('email.read.php?action=move&id='+id),
		lang['movemail'],
		450,
		380,
		true);
}

function saveAttachmentToWebdisk(id, attachment, fileName, sid)
{
	openOverlay('webdisk.php?action=importFromMail&id='+id+'&attachment='+attachment+'&filename='+escape(fileName),
		lang['browse'],
		650,
		385,
		true);
}

function updateGroupMode(c, fs, sid)
{
	document.location.href = bmAppendSession('email.php?' + fs + '&do=changeGroupMode&groupmode=' + c.value);
}

function bmMailIframeDoc(iframe)
{
	if(iframe.document)
		return iframe.document;

	try
	{
		return iframe.contentDocument;
	}
	catch(e)
	{
		return null;
	}
}

function bmLoadPreviewMailBody(mailID, enableExternal, textMode)
{
	mailID = parseInt(mailID, 10);
	if(!mailID)
		return;

	textMode = textMode || 'html';

	var url = bmLegacyApiUrl('email.read.php?action=inlineHTML&mode=' + encodeURIComponent(textMode)
		+ '&id=' + mailID + (enableExternal ? '&enableExternal=true' : ''));

	MakeXMLRequest(url, function(http)
	{
		if(http.readyState != 4)
			return;

		if(EBID('previewLoading')) EBID('previewLoading').style.display = 'none';

		if(http.status && http.status >= 400)
			return;

		var html = http.responseText || '';
		if(html.indexOf('__bmMailText') === -1)
			return;

		if(enableExternal)
		{
			var note = EBID('noExternalDiv');
			if(note)
				note.style.display = 'none';
		}

		initEMailTextArea(html);
	});
}

function bmEnableExternalPreviewFallback(mailID)
{
	_previewEnableExternal = true;
	_previewForceEnableExternal = true;
	_lastSelectedMailID = 0;
	_currentPreviewMailID = mailID;
	if(EBID('previewLoading')) EBID('previewLoading').style.display = '';
	togglePreviewPane(mailID, typeof tplDir != 'undefined' ? tplDir : '', typeof currentSID != 'undefined' ? currentSID : '');
}

function bmEnableExternalContent(mailID, textMode)
{
	mailID = parseInt(mailID, 10);
	if(!mailID)
		return false;

	textMode = textMode || 'html';

	var inFolderPreview = EBID('folderMailArea') && EBID('previewArea')
		&& (typeof bmIsTablerMobile == 'undefined' || !bmIsTablerMobile());
	if(inFolderPreview)
	{
		bmEnableExternalPreviewFallback(mailID);
		return false;
	}

	var note = EBID('noExternalDiv');
	if(note)
		note.style.display = 'none';

	document.location.href = bmAppendSession('email.read.php?id=' + mailID + '&enableExternal=true');
	return false;
}

function bmLoadMailIframe(url, iframeName)
{
	var mailID = 0;
	if(url)
	{
		var m = String(url).match(/(?:[?&]id=)(\d+)/);
		if(m)
			mailID = parseInt(m[1], 10);
	}
	if(!mailID && typeof _currentPreviewMailID != 'undefined')
		mailID = _currentPreviewMailID;
	return bmEnableExternalContent(mailID);
}

function bmMailIframeLoaded(iframe)
{
	var iframeDoc = bmMailIframeDoc(iframe);
	return iframeDoc && iframeDoc.readyState === 'complete';
}

function bmIsBlankIframeUrl(iframeDoc)
{
	try
	{
		var href = iframeDoc.location.href;
		return href == 'about:blank' || href == '';
	}
	catch(e)
	{
		return true;
	}
}

function bmApplyMailIframeTheme(iframeDoc)
{
	if(!iframeDoc || !iframeDoc.documentElement)
		return;

	if(!iframeDoc.getElementById('bmMailIframeTheme'))
	{
		var style = iframeDoc.createElement('style');
		style.id = 'bmMailIframeTheme';
		style.textContent = 'html, body { background: #fff !important; color: #333 !important; color-scheme: light !important; margin: 0; padding: 0; } '
			+ '#__bmMailText { background: #fff !important; color: #333; padding: 1rem 1.25rem; box-sizing: border-box; } '
			+ 'a { color: ' + (typeof bmPrimaryColor === 'string' && bmPrimaryColor ? bmPrimaryColor : '#066fd1') + '; }';
		(iframeDoc.head || iframeDoc.documentElement).appendChild(style);
	}

	iframeDoc.documentElement.style.colorScheme = 'light';
}

function bmMailIframeDocumentHtml(code)
{
	var html = String(code || '');
	var head = '<meta charset="utf-8">';
	var baseMatch = html.match(/<base\b[^>]*>/i);
	if(baseMatch)
	{
		head += baseMatch[0];
		html = html.replace(baseMatch[0], '');
	}
	html = html.replace(/<style\b[^>]*>[\s\S]*?<\/style>/gi, function(block)
	{
		head += block;
		return '';
	});
	return '<!DOCTYPE html><html><head>' + head + '</head><body>' + html + '</body></html>';
}

function bmBindMailIframeDoc(iframe)
{
	if(!iframe)
		return;

	var lastSize = 0;
	var resCB = function()
	{
		var iframeDoc = bmMailIframeDoc(iframe);

		if(iframeDoc && iframeDoc.getElementById('__bmMailText'))
		{
			var h = iframeDoc.getElementById('__bmMailText').clientHeight;
			if(h > lastSize + 60)
			{
				iframe.style.height = (h > 140 ? h+60 : 200) + 'px';
				lastSize = h;
			}
		}
		else if(iframeDoc && iframeDoc.documentElement)
		{
			var h = iframeDoc.documentElement.scrollHeight;
			if(h > lastSize + 60)
			{
				iframe.style.height = (h > 140 ? h+60 : 200) + 'px';
				lastSize = h;
			}
		}

		window.setTimeout(resCB, 500);
	};

	var iframeDoc = bmMailIframeDoc(iframe);
	if(!iframeDoc)
		return;

	bmApplyMailIframeTheme(iframeDoc);

	var mm = function(event)
	{
		if(typeof(parent._hSepDragging) == 'undefined')
			return;

		if(!parent._hSepDragging && !parent._vSepDragging)
			return;

		if(parent.document.createEvent)
		{
			var ev = parent.document.createEvent('MouseEvents');
			ev.initMouseEvent('mousemove', true, true, window, 0,
				event.screenX,
				event.screenY,
				event.screenX - parent.diffScreenClientX,
				event.screenY - parent.diffScreenClientX,
				false, false, false, false, 0, null);
			parent.document.dispatchEvent(ev);
		}
	};

	var mc = function(event)
	{
		if(parent.document.createEvent)
		{
			var ev = parent.document.createEvent('MouseEvents');
			ev.initMouseEvent('mouseup', true, true, window, 0,
				event.screenX,
				event.screenY,
				event.screenX - parent.diffScreenClientX,
				event.screenY - parent.diffScreenClientX,
				false, false, false, false, 0, null);
			parent.document.dispatchEvent(ev);
		}
	};

	addEvent(iframeDoc, 'mousemove', mm);
	addEvent(iframeDoc, 'click', mc);
	resCB();
}

function bmSetMailIframeContent(code)
{
	var iframe = EBID('textArea');
	if(!iframe)
		return;

	var bindIframeDoc = function()
	{
		bmBindMailIframeDoc(iframe);
	};

	var docHtml = bmMailIframeDocumentHtml(code);
	var bound = false;
	var onSrcdocLoad = function()
	{
		if(bound)
			return;
		bound = true;
		removeEvent(iframe, 'load', onSrcdocLoad);
		bindIframeDoc();
	};

	if('srcdoc' in iframe)
	{
		addEvent(iframe, 'load', onSrcdocLoad);
		iframe.removeAttribute('src');
		iframe.srcdoc = docHtml;
		window.setTimeout(onSrcdocLoad, 100);
		return;
	}

	try
	{
		var iframeDoc = bmMailIframeDoc(iframe);
		if(iframeDoc)
		{
			iframeDoc.open('text/html', 'replace');
			iframeDoc.write(docHtml);
			iframeDoc.close();
			bindIframeDoc();
			return;
		}
	}
	catch(e) {}

	iframe.srcdoc = docHtml;
	window.setTimeout(onSrcdocLoad, 100);
}

function initEMailTextArea(code)
{
	bmSetMailIframeContent(code);
}

function _togglePreviewPane(e)
{
	if(e.readyState == 4)
	{
		if(e.status && e.status >= 400)
		{
			if(EBID('previewLoading')) EBID('previewLoading').style.display = 'none';
			return;
		}

		EBID('previewArea').innerHTML = e.responseText;

		EBID('previewArea').style.display = '';
		EBID('multiSelPreview').style.display = 'none';

		var previewMailID = _currentPreviewMailID;
		var previewTextMode = 'html';
		var previewEnableExternal = false;

		if(EBID('previewMailID'))
			previewMailID = parseInt(EBID('previewMailID').value, 10) || previewMailID;
		if(EBID('previewTextMode'))
			previewTextMode = EBID('previewTextMode').value || previewTextMode;
		if(EBID('previewEnableExternal'))
			previewEnableExternal = EBID('previewEnableExternal').value === '1';
		if(_previewForceEnableExternal)
		{
			previewEnableExternal = true;
			_previewForceEnableExternal = false;
		}

		if(EBID('textArea'))
			bmLoadPreviewMailBody(previewMailID, previewEnableExternal, previewTextMode);
		else if(EBID('previewLoading'))
			EBID('previewLoading').style.display = 'none';

		if(typeof bmMailCalendarInviteInit === 'function')
			bmMailCalendarInviteInit(EBID('previewArea'));

		if(EBID('previewLoading')) EBID('previewLoading').style.display = 'none';
	}
}
function togglePreviewPane(mailID, tpldir, sid)
{
	if(typeof(bmIsTablerMobile) != 'undefined' && bmIsTablerMobile())
		return;

	if(mailID != -1 && _lastSelectedMailID != mailID)
	{
		_lastSelectedMailID = mailID;
		_currentPreviewMailID = mailID;

		if(EBID('previewLoading')) EBID('previewLoading').style.display = '';

		var extra = '';
		if(_previewEnableExternal)
		{
			extra = '&enableExternal=true';
			_previewEnableExternal = false;
		}

		MakeXMLRequest('email.read.php?preview=true&id=' + mailID + extra + (typeof(previewCompactHeader)!='undefined'?(previewCompactHeader?'&narrow=true':''):(typeof(folderNarrowView)!='undefined'&&folderNarrowView?'&narrow=true':'')) , _togglePreviewPane);

		if((EBID('mail_'+mailID+'_nspan1') && EBID('mail_'+mailID+'_nspan1').className.indexOf('unread') >= 0)
			|| (EBID('mail_'+mailID+'_span1') && EBID('mail_'+mailID+'_span1').className.indexOf('unread') >= 0))
			window.setTimeout('folderFlagMail('+mailID+', 1, false)', 500);
	}
}

function showMultiSelPreview(no)
{
	_currentPreviewMailID = 0;

	if(typeof(bmIsTablerMobile) != 'undefined' && bmIsTablerMobile())
		return;

	EBID('previewArea').style.display = 'none';
	EBID('multiSelPreview').style.display = '';

	if(no > 0)
	{
		EBID('multiSelPreview_count').innerHTML = no + ' ' + lang['mailsselected'];
	}
	else
	{
		EBID('multiSelPreview_count').innerHTML = lang['nomailsselected'];;
	}
}

function enableFolderDragTargets()
{
	var dragEnter = function(event)
	{
		if((event.dataTransfer.types.contains && !event.dataTransfer.types.contains('emails'))
				|| (event.dataTransfer.types.indexOf && event.dataTransfer.types.indexOf('emails') < 0))
			return;
	}

	var dragLeave = function(event)
	{
		if((event.dataTransfer.types.contains && !event.dataTransfer.types.contains('emails'))
				|| (event.dataTransfer.types.indexOf && event.dataTransfer.types.indexOf('emails') < 0))
			return;

		this.style.textDecoration = 'none';
	}

	var dragOver = function(event)
	{
		if((event.dataTransfer.types.contains && !event.dataTransfer.types.contains('emails'))
				|| (event.dataTransfer.types.indexOf && event.dataTransfer.types.indexOf('emails') < 0))
			return;

		event.stopPropagation();
		event.preventDefault();

		this.style.textDecoration = 'underline';

		event.dataTransfer.effectAllowed 	= 'move';
		event.dataTransfer.dropEffect 		= 'move';
	}

	var dragDrop = function(event)
	{
		event.stopPropagation();
		event.preventDefault();

		if(!event.dataTransfer.getData('emails'))
			return;

		var As = this.getElementsByTagName('a');
		var folderID = -128;

		for(var i=0; i<As.length; i++)
		{
			if(As[i].href.indexOf("switchFolder") != -1)
			{
				folderID = parseInt(As[i].href.replace(/[^-0-9]/g, ''));
				break;
			}
		}

		if(folderID == -128) return;

		moveMails(event.dataTransfer.getData('emails'), folderID);

		this.style.backgroundColor = '';
		this.style.textDecoration = 'none';
	}

	var folderList = EBID('folderList');
	var treeDIVs = folderList.getElementsByTagName('div');

	for(var i=0; i<treeDIVs.length; i++)
	{
		var div = treeDIVs[i];
		if(div.className != 'dTreeNode') continue;

		var imgs = div.getElementsByTagName('img');
		if(imgs.length==1 && imgs[0].src.indexOf('intellifolder')!=-1) continue;

		addEvent(div, 'dragenter', dragEnter);
		addEvent(div, 'dragleave', dragLeave);
		addEvent(div, 'dragover', dragOver);
		addEvent(div, 'drop', dragDrop);
	}
}

function bmSyncMailFolderCsrf()
{
	var token = (typeof bmCsrfToken !== 'undefined' && bmCsrfToken) ? bmCsrfToken : '';
	if(!token)
		return;

	var root = EBID('folderMailArea') || document;
	var nodes = root.querySelectorAll('input[name="csrf_token"]');
	for(var i = 0; i < nodes.length; i++)
		nodes[i].value = token;

	var form = document.forms['f1'];
	if(form && !form.querySelector('input[name="csrf_token"]'))
	{
		var inp = document.createElement('input');
		inp.type = 'hidden';
		inp.name = 'csrf_token';
		inp.value = token;
		form.appendChild(inp);
	}
}

function transferSelectedMailIDs()
{
	var f = EBID('selectedMailIDs'), i;

	bmSyncMailFolderCsrf();

	if(f)
	{
		f.value = '';

		var IDs = _mailSel.getIDList();

		for(i=0; i<IDs.length; i++)
		{
			f.value += IDs[i] + ';';
		}

		if(f.value.length > 0)
			f.value = f.value.substr(0, f.value.length-1);
	}
}

/**
 * Bulk footer OK / form submit. Delete uses the same CSRF-safe XHR path as
 * Entf/context menu; other actions keep the classic POST form.
 */
function executeMailMassAction()
{
	transferSelectedMailIDs();

	var actionEl = EBID('massAction');
	var action = actionEl ? actionEl.value : '-';
	if(action === 'delete')
	{
		var idsField = EBID('selectedMailIDs');
		var ids = [];
		if(idsField && idsField.value)
		{
			var parts = idsField.value.split(';');
			for(var i = 0; i < parts.length; i++)
			{
				if(parts[i] !== '')
					ids.push(parseInt(parts[i], 10));
			}
		}
		if(ids.length > 0)
			deleteMail(ids);
		return false;
	}

	return true;
}

function hideMailMenu(e)
{
	if(e.button == 2) return;
	var mailMenu = EBID('mailMenu'), multiMailMenu = EBID('multiMailMenu');
	mailMenu.style.display = 'none';
	multiMailMenu.style.display = 'none';
}

function showMailMenu(e, posElem, multi)
{
	document.onmouseup = hideMailMenu;
	var mailMenu = multi ? EBID('multiMailMenu') : EBID('mailMenu');

	var offsetX = getElementMetrics(mailMenu.parentNode, 'x');
	var offsetY = getElementMetrics(mailMenu.parentNode, 'y');

	mailMenu.style.display = '';

	if(typeof(posElem) == 'undefined' || posElem == null)
	{
		var oX = getElementMetrics(mailMenu, 'w'), oY = 0;

		if(e.button == 2) oX = 0;

		if(e.clientY > window.innerHeight-getElementMetrics(mailMenu, 'h')-40)
			oY = getElementMetrics(mailMenu, 'h');

		mailMenu.style.left = (e.clientX + getPageXOffset() - offsetX - oX) + 'px';
		mailMenu.style.top = min(getElementMetrics(mailMenu.parentNode, 'h') - getElementMetrics(mailMenu, 'h') - 20,
				e.clientY + getPageYOffset() - offsetY - oY) + 'px';
	}
	else
	{
		mailMenu.style.left = (getElementMetrics(posElem, 'x') + getElementMetrics(posElem, 'w') + getPageXOffset() - offsetX - getElementMetrics(mailMenu, 'w')) + 'px';
		mailMenu.style.top  = (getElementMetrics(posElem, 'y') + getElementMetrics(posElem, 'h') + getPageYOffset() - offsetY) + 'px';
	}

	if(!multi)
	{
		var color = 0;
		for(var i=1; i<=4; i++)
		{
			if(EBID('mail_' + currentID + '_col' + i) && EBID('mail_' + currentID + '_col' + i).className.substring(0, 10) == 'mailColor_')
			{
				color = EBID('mail_' + currentID + '_col' + i).className.substring(10, 11);
				break;
			}
			else if(EBID('mail_' + currentID + '_ncol' + i))
			{
				var cn = EBID('mail_' + currentID + '_ncol' + i).className;
				var pos = cn.indexOf('mailColor_');
				if(pos != -1)
				{
					color = cn.substr(pos+10, 1);
					break;
				}
			}
		}

		for(var i=0; i<=6; i++)
			EBID('mailColorButton_' + i).className = 'mailColorButton_' + i + (i==color?'_a':'');
	}
}

function hideFolderMenu(e)
{
	var folderMenu = EBID('folderMenu');
	folderMenu.style.display = 'none';
}

function isFolderFavorite(folderID)
{
	if(typeof folderFavoriteIDs == 'undefined' || !folderFavoriteIDs)
		return false;
	folderID = parseInt(folderID, 10);
	for(var i=0; i<folderFavoriteIDs.length; i++)
	{
		if(parseInt(folderFavoriteIDs[i], 10) === folderID)
			return true;
	}
	return false;
}

function toggleFolderFavorite(folderID)
{
	hideFolderMenu();
	MakeXMLRequest(bmAppendSession('email.folders.php?action=toggleFavorite&rpc=true&id='+folderID), function(http)
	{
		if(http.readyState == 4)
			document.location.reload();
	});
}

function attachEmailFolderShareActions(map, iconClass, mailboxTitle, folderTitle)
{
	if(!map)
		return;
	var root = EBID('folderList');
	if(!root)
		return;
	var links = root.querySelectorAll('a.node, a.nodeSel');
	for(var i=0; i<links.length; i++)
	{
		var href = links[i].getAttribute('href') || '';
		var m = href.match(/switchFolder\((-?\d+)\)/);
		if(!m)
			continue;
		var id = parseInt(m[1], 10);
		if(!map[id])
			continue;
		var kind = map[id];
		var a = document.createElement('a');
		a.href = '#';
		a.className = 'bm-folder-tree-share';
		a.title = kind == 'mailbox' ? mailboxTitle : folderTitle;
		a.setAttribute('aria-label', a.title);
		a.innerHTML = '<i class="' + iconClass + '" aria-hidden="true"></i>';
		a.onclick = (function(shareKind, shareId)
		{
			return function(e)
			{
				if(e)
				{
					if(e.preventDefault)
						e.preventDefault();
					if(e.stopPropagation)
						e.stopPropagation();
				}
				var url = shareKind == 'mailbox'
					? bmAppendSession('email.folders.php?action=shareMailbox')
					: bmAppendSession('email.folders.php?action=share&id=' + shareId);
				var title = shareKind == 'mailbox' ? mailboxTitle : folderTitle;
				openOverlay(url, title, 520, 360, true);
				return false;
			};
		})(kind, id);
		links[i].parentNode.appendChild(a);
	}
}

function showFolderMenu(e, posElem)
{
	document.onmouseup = hideFolderMenu;
	var folderMenu = EBID('folderMenu');
	var favLabel = EBID('folderFavoriteMenuLabel');
	if(favLabel && typeof lang != 'undefined')
		favLabel.innerHTML = isFolderFavorite(currentFolderID) ? lang['removefromfavorites'] : lang['addtofavorites'];
	var offsetX = getElementMetrics(folderMenu.parentNode, 'x');
	var offsetY = getElementMetrics(folderMenu.parentNode, 'y');

	folderMenu.style.display = '';

	var menuW = getElementMetrics(folderMenu, 'w');
	var menuH = getElementMetrics(folderMenu, 'h');
	var left, top;

	if(typeof(posElem) != 'undefined' && posElem != null)
	{
		left = getElementMetrics(posElem, 'x') + getElementMetrics(posElem, 'w') + getPageXOffset() - offsetX - menuW;
		top = getElementMetrics(posElem, 'y') + getElementMetrics(posElem, 'h') + getPageYOffset() - offsetY;
	}
	else
	{
		var oX = menuW, oY = 0;

		if(e.clientY > window.innerHeight - menuH - 40)
			oY = menuH;

		left = e.clientX + getPageXOffset() - offsetX - oX;
		top = min(getElementMetrics(folderMenu.parentNode, 'h') - menuH - 20,
			e.clientY + getPageYOffset() - offsetY - oY);
	}

	var parentW = getElementMetrics(folderMenu.parentNode, 'w');
	var parentH = getElementMetrics(folderMenu.parentNode, 'h');
	var pad = 8;

	if(left + menuW > parentW - pad)
		left = parentW - menuW - pad;
	if(left < pad)
		left = pad;
	if(top + menuH > parentH - pad)
	{
		if(posElem)
			top = getElementMetrics(posElem, 'y') + getPageYOffset() - offsetY - menuH;
		else
			top = top - menuH;
	}
	if(top < pad)
		top = pad;

	folderMenu.style.left = left + 'px';
	folderMenu.style.top = top + 'px';
}

function folderFlagMail(id, flag, value)
{
	currentID = id;
	var add = '';

	if(flag == 1)
		add = '&getFolderList=true';

	if(!(id instanceof Array))
		id = [ id ];

	if(id.length == 0)
		return;

	var idsParam = '';
	for(var i=0; i<id.length; ++i)
		idsParam += '&ids['+i+']='+id[i];

	MakeXMLRequest('email.php?action=flagMessage&flag=' + flag + add + '&value=' + (value ? 1 : 0) + idsParam , function(http)
	{
		if(http.readyState == 4)
		{
			var results = http.responseText.split(',');

			for(var i=0; i<id.length; ++i)
			{
				var cid = id[i];

				if(flag == 1)
				{
					var unread = results[i] == '1';
					var span1 = EBID('mail_'+cid+'_span1');
					var span2 = EBID('mail_'+cid+'_span2');

					if(span1 && span2)
					{
						span1.className = span2.className = (unread ? 'unreadMail' : 'readMail');
					}
					else
					{
						span1 = EBID('mail_'+cid+'_nspan1');
						span2 = EBID('mail_'+cid+'_nspan2');
						icon = EBID('mail_'+cid+'_nicon');

						if(span1 && span2)
						{
							span1.className = 'date' + (unread ? ' unread' : '');
							span2.className = 'sender' + (unread ? ' unread' : '');

							if(typeof(icon.src) != 'undefined')
							{
								if(unread)
									icon.src = icon.src.replace('markread', 'markunread');
								else
									icon.src = icon.src.replace('markunread', 'markread');
							}
							else
							{
								if(icon.className.indexOf('ti-calendar-event') !== -1)
									icon.className = unread ? 'ti ti-calendar-event bm-mail-invite-unread' : 'ti ti-calendar-event';
								else
									icon.className = unread ? 'ti ti-mail' : 'ti ti-mail-opened';
							}
						}
					}
				}

				else if(flag == 16)
				{
					var img = EBID('mail_'+cid+'_flagimg');
					if(img && typeof(img.src) != 'undefined' && img.src)
					{
						img.src = img.src.replace(/mailico(.*)/gi, results[i] == '1' ? 'mailico_flagged.png' : 'mailico_empty.gif');
						if(narrowMode) img.style.display = results[i] == '1' ? '' : 'none';
					}
					else if(img)
					{
						img.className = results[i] == '1' ? 'ti ti-flag-filled bm-mail-flag-icon' : 'bm-mail-flag-placeholder';
					}
				}

				else if(flag == 4096)
				{
					var img = EBID('maildone_'+cid);
					if(typeof(img.src) != 'undefined')
						img.style.display = (results[i] == '1') ? '' : 'none';
					else
						img.className = (results[i] == '1') ? 'fa fa-check' : '';
				}
			}

			if(flag == 1)
			{
				if(results.length > id.length)
					reloadFolderList(results.slice(id.length).join(','));
				else
					reloadFolderList();

				if(typeof(setNotificationCount) == 'function')
				{
					var notifyUrl = 'start.php?action=getNotificationCount';
					if(typeof bmSessionAppendUrl === 'function')
						notifyUrl = bmSessionAppendUrl(notifyUrl);
					else
						notifyUrl += '&sid=' + currentSID;
					MakeXMLRequest(notifyUrl, function(e)
					{
						if(e.readyState == 4)
							setNotificationCount(parseInt(e.responseText));
					});
				}
			}
		}
	});
}
function deleteMail(id)
{
	if(!(id instanceof Array))
		id = [ id ];

	if(id.length == 0)
		return;

	var idsParam = '';
	for(var i=0; i<id.length; ++i)
		idsParam += '&ids['+i+']='+id[i];

	MakeXMLRequest(bmAppendSession('email.php?do=deleteMail&rpc=true&getFolderList=true&'+idsParam+''), function(http)
			{
				if(http.readyState == 4)
				{
					switchPage(currentPageNo);

					if(http.responseText.substr(1, 1) == ',')
						reloadFolderList(http.responseText.substr(2));
				}
			});
}
function moveMails(mails, destFolder)
{
	if(!mails) return;
	if(destFolder == currentFolderID) return;

	MakeXMLRequest('email.php?action=moveMails&getFolderList=true&mails=' + escape(mails) + '&destFolderID=' + destFolder , function(http)
			{
				if(http.readyState == 4)
				{
					switchPage(currentPageNo);

					if(http.responseText.substr(1, 1) == ',')
						reloadFolderList(http.responseText.substr(2));
				}
			});
}
function _folderColorMail(http)
{
	if(http.readyState == 4)
	{
		var arr = http.responseText.split(',');
		var id = arr[0], color = arr[1];

		if(EBID('mail_' + id + '_col2'))
			EBID('mail_' + id + '_col2').className = (currentSortColumn == 'von' && color == 0)
														? 'listTableTDActive'
														: (color == 0 ? '' : 'mailColor_' + color);

		if(EBID('mail_' + id + '_col3'))
			EBID('mail_' + id + '_col3').className = (currentSortColumn == 'betreff' && color == 0)
														? 'listTableTDActive'
														: (color == 0 ? '' : 'mailColor_' + color);

		if(EBID('mail_' + id + '_col4'))
			EBID('mail_' + id + '_col4').className = (currentSortColumn == 'fetched' && color == 0)
														? 'listTableTDActive'
														: (color == 0 ? '' : 'mailColor_' + color);

		if(EBID('mail_' + id + '_ncol1'))
			EBID('mail_' + id + '_ncol1').className = 'narrowRow bm-mail-status-icon bm-mail-list-leading';

		var tr = EBID('mail_' + id + '_ntr');
		if(tr)
		{
			tr.className = tr.className.replace(/\s*mailColor_\d+/g, '');
			if(color > 0)
				tr.className += ' mailColor_' + color;
		}
	}
}
function folderColorMail(id, color)
{
	MakeXMLRequest(bmAppendSession('email.php?action=colorMessage&color=' + color + '&id=' + id ), _folderColorMail);
}
function mailReply(mailID, all)
{
	var tArea = EBID('textArea');
	var sText = '';

	if(tArea.contentDocument && tArea.contentDocument.getSelection)
		sText = tArea.contentDocument.getSelection();
	else if(tArea.selection)
		sText = tArea.selection.createRange().text;
	else if(parent.frames.textArea.document)
		sText = parent.frames.textArea.document.selection.createRange().text

	if(typeof(sText) == 'object')
		sText = sText.toString();

	if(sText.length > 3)
	{
		if(all) document.getElementById('quoteForm').action += '&all=true';
		document.getElementById('quoteText').value = sText;
		document.getElementById('quoteForm').submit();
	}
	else
	{
		document.location.href = bmAppendSession('email.compose.php?reply='+mailID+(all?'&all=true':''));
	}
}

function sendMailConfirmation(id)
{
	MakeXMLRequest(bmAppendSession('email.read.php?action=sendConfirmation&id=' + id ), false);
	EBID('confirmationDiv').style.display = 'none';
}
function setMailSpamStatus(id, spam, interactive)
{
	if(!(id instanceof Array))
		id = [ id ];

	if(id.length == 0)
		return;

	var idsParam = '';
	for(var i=0; i<id.length; ++i)
		idsParam += '&ids['+i+']='+id[i];

	MakeXMLRequest('email.read.php?action=setSpamStatus&spam='+(spam?'true':'false')+idsParam+'', function(http)
		{
			if(interactive && typeof(currentPageNo) != 'undefined' && http.readyState == 4)
				switchPage(currentPageNo);
		});
	EBID('spamQuestionDiv').style.display = 'none';
}
function _checkFolderRefresh(obj)
{
	if(obj.readyState == 4)
	{
		if(parseInt(obj.responseText) > 0)
		{
			switchFolder(refreshFolder, true);
			reloadFolderList();
		}
	}
}
function checkFolderRefresh()
{
	MakeXMLRequest(bmAppendSession('cron.php?out=text'), null);
	MakeXMLRequest(bmAppendSession('email.php?action=getRecentMailCount&folder=' + refreshFolder ), _checkFolderRefresh);
	refreshTimer = window.setTimeout('checkFolderRefresh()', refreshInterval*1000);
}
function initFolderRefresh(folder, interval)
{
	refreshFolder = folder;
	if(interval > 0 && (refreshInterval != interval || refreshTimer == null))
	{
		if(refreshTimer != null)
		{
			window.clearTimeout(refreshTimer);
			refreshTimer = null;
		}
		refreshInterval = interval;
		refreshTimer = window.setTimeout('checkFolderRefresh()', refreshInterval*1000);
	}
}
function printMail(id)
{
	var enableExternal = false;

	if(parent.frames && parent.frames.mailFrame && parent.frames.mailFrame.location)
		enableExternal = parent.frames.mailFrame.location.href.indexOf('enableExternal') != -1;
	else if(parent.frames && parent.frames.textArea && parent.frames.textArea.location)
		enableExternal = parent.frames.textArea.location.href.indexOf('enableExternal') != -1;

	var url = 'email.read.php?id=' + encodeURIComponent(id) + '&print=true' + (enableExternal ? '&enableExternal=true' : '');
	if(typeof bmAppendSession === 'function')
		url = bmAppendSession(url);

	openWindow(url, 'print'+id, 560, 680);
}

/**************************************************************************
 * Folders
 *************************************************************************/
function updateFolderSubscription(id, obj, sid)
{
	MakeXMLRequest('email.folders.php?action=setFolderSubscription&id=' + id + '&subscribe=' + (obj.checked ? '1' : '0') , function(e)
			{
				if(e.readyState == 4)
					reloadFolderList();
			});
}
function checkFolderForm(form)
{
	if(form.elements['titel'].value.length < 2)
	{
		alert(lang['fillin']);
		return(false);
	}
	return(true);
}

/**************************************************************************
 * Compose
 *************************************************************************/
function _placeSignature(obj)
{
	if(obj.readyState == 4)
		editor.insertText((editor.mode == 'html' ? '<br />' : "\n") + obj.responseText);
}
function placeSignature(id)
{
	MakeXMLRequest('email.compose.php?action=getSignature&id=' + escape(id) + '&mode=' + escape(editor.mode) ,
					_placeSignature);
}
function initComposeAutoComplete()
{
	var toComplete = new Autocomplete();
	toComplete.setMode('semicolonSeparated');
	toComplete.setField('to');
	toComplete.setSearchFunction(_addressbookLookup);
	toComplete.setUp();

	var ccComplete = new Autocomplete();
	ccComplete.setMode('semicolonSeparated');
	ccComplete.setField('cc');
	ccComplete.setSearchFunction(_addressbookLookup);
	ccComplete.setUp();
}
function addAttachment(sid)
{
	var baseUrl = null;
	if(typeof bmComposeActionUrls !== 'undefined' && bmComposeActionUrls.addAttachment)
		baseUrl = bmComposeActionUrls.addAttachment;
	else if(typeof bmSupportActionUrls !== 'undefined' && bmSupportActionUrls.addAttachment)
		baseUrl = bmSupportActionUrls.addAttachment;
	else
		baseUrl = bmAppendSession('email.compose.php?action=addAttachment');
	var sep = (baseUrl.indexOf('?') >= 0) ? '&' : '?';
	openOverlay(baseUrl + sep + 'attList=' + escape(EBID('attachments').value),
		lang['addattach'],
		520,
		310,
		true);
}
function dndAttachmentUploaded(response)
{
	eval(response);
}
function dndAttachmentURLAddition()
{
	return('&attList=' + escape(EBID('attachments').value));
}
function generateAttachmentList()
{
	var attachments = EBID('attachmentList');

	// clear
	var node;
	while(node = attachments.firstChild)
		attachments.removeChild(node);

	// files
	var files = EBID('attachments').value.split(';');

	var fileCount = 0, firtElem = false, lastElem = false;
	for(var i=0; i<files.length; i++)
	{
		if(files[i] != '')
		{
			var params	= files[i].split(','),
				attID	= params[0],
				attName = params[1],
				attType = params[2];

			var link = document.createElement('a');
			link.title = attName;
			link.target = '_blank';
			link.href = bmAppendSession('email.compose.php?action=getAttachment&id=' + attID + '&type=' + escape(attType) + '&name=' + escape(attName) );
			link.appendChild(document.createTextNode(attName));

			var div = document.createElement('div');
			div.className = 'attachmentListEntry';
			div.appendChild(link);

			var del = document.createElement('a'),
				delImg = document.createElement('img');
			delImg.src = tplDir + 'images/li/ico_delete.png';
			delImg.width = '12';
			delImg.height = '12';
			delImg.align = 'absmiddle';
			delImg.border = '0';
			delImg.alt = '';
			del.href = 'javascript:deleteAttachment(' + attID + ');';
			del.appendChild(delImg);

			div.appendChild(del);

			attachments.appendChild(div);

			lastElem = div;

			if(fileCount == 0)
				firstElem = div;

			fileCount++;
		}
	}

	if(fileCount > 0 && getElementMetrics(firstElem, 'y') != getElementMetrics(lastElem, 'y'))
		attachments.style.height = '54px';
	else
		attachments.style.height = '';

	composeSizer(true);
}
function deleteAttachment(id)
{
	var attachments = EBID('attachments'),
		files = attachments.value.split(';'),
		newFiles = '';

	// remove entry from list
	for(var i=0; i<files.length; i++)
	{
		if(files[i] != '')
		{
			var params = files[i].split(',');
			if(params[0] != id)
				newFiles += ';' + files[i];
		}
	}

	// delete on server
	MakeXMLRequest(bmAppendSession('email.compose.php?action=deleteAttachment' + '&id=' + id), null);

	// rebuild table
	attachments.value = newFiles;
	generateAttachmentList();
}
function checkComposeForm(form, attCheck, attKeywords)
{
	if(form.elements['to'].value.length < 3)
	{
		alert(lang['fillin']);
		return(false);
	}

	if(form.elements['subject'].value.length < 1)
	{
		if(!confirm(lang['sendwosubject']))
			return(false);
	}

	if(attCheck && EBID('attachments').value.length < 3)
	{
		attKeywords = attKeywords.split(',');

		var showWarning = false, msgText = editor.getPlainText().toLowerCase();

		msgText = msgText.replace(/^>.*$/mg, '');
		msgText = msgText.replace(/[^a-zA-Z0-9 ]/g, '');

		for(var i=0; i<attKeywords.length; i++)
		{
			var pos = msgText.indexOf(attKeywords[i].replace(/[^a-zA-Z0-9 ]/g, ''));

			if(pos >= 0)
			{
				showWarning = true;
				break;
			}
		}

		if(showWarning && !confirm(lang['attwarning']))
			return(false);
	}

	if(EBID('certMail').checked && (EBID('mailConfirmation').checked || (EBID('smimeSign') && EBID('smimeSign').checked) || (EBID('smimeEncryprt') && EBID('smimeEncrypt').checked)))
	{
		var msg = lang['certmailwarn'];
		if(EBID('mailConfirmation').checked)
			msg += ' - ' + lang['certmailconfirm'] + "\n";
		if(EBID('smimeSign').checked)
			msg += ' - ' + lang['certmailsign'] + "\n";
		if(EBID('smimeEncrypt').checked)
			msg += ' - ' + lang['certmailencrypt'] + "\n";

		if(confirm(msg))
		{
			EBID('mailConfirmation').checked = false;
			EBID('smimeSign').checked = false;
			EBID('smimeEncrypt').checked = false;
		}
		else
		{
			return;
		}
	}

	return(true);
}
function _checkSMIME(obj)
{
	if(obj.readyState == 4)
	{
		if(obj.responseText == '1')
		{
			eval(_checkSMIMEAction);
		}
		else
		{
			// handle error
			alert(obj.responseText);
		}
	}
}
function checkSMIME(action)
{
	var sign 	= EBID('smimeSign') && EBID('smimeSign').checked,
		encrypt = EBID('smimeEncrypt') && EBID('smimeEncrypt').checked;

	if(sign || encrypt)
	{
		// check
		_checkSMIMEAction = action;
		MakeXMLRequest('email.compose.php?action=checkSMIMEParams'
							+ '&sign=' 		+ (sign ? '1' : '0')
							+ '&encrypt='	+ (encrypt ? '1' : '0')
							+ '&from=' 		+ escape(EBID('from').value)
							+ '&to=' 		+ escape(EBID('to').value)
							+ '&cc=' 		+ escape(EBID('cc').value)
							+ '&bcc=' 		+ escape(EBID('bcc').value)
							,
						_checkSMIME);
	}
	else
	{
		// go on
		eval(action);
	}
}

function submitComposeForm()
{
	if(EBID('composeLoading'))
		EBID('composeLoading').style.display = '';
	document.forms.f1.submit();
}

var bmFavDrag = null;

function bmReadFavOrder(container, selector)
{
	var nodes = container.querySelectorAll(selector);
	var ids = [];
	for(var i = 0; i < nodes.length; i++)
		ids.push(nodes[i].getAttribute('data-folder-id'));
	return ids;
}

function bmWriteFavOrder(container, selector, ids)
{
	var map = {};
	var nodes = container.querySelectorAll(selector);
	for(var i = 0; i < nodes.length; i++)
		map[nodes[i].getAttribute('data-folder-id')] = nodes[i];
	for(var j = 0; j < ids.length; j++)
	{
		if(map[ids[j]])
			container.appendChild(map[ids[j]]);
	}
}

function bmSaveFolderFavoriteOrder(order)
{
	var containers = [
		{ el: document.querySelector('.bm-folder-favorites'), sel: '.bm-folder-fav' },
		{ el: document.getElementById('group_fav'), sel: 'tr.bm-folder-fav-admin-row' }
	];
	MakeXMLRequest('email.folders.php?action=reorderFavorites&rpc=1&ids=' + encodeURIComponent(order), function(http)
	{
		if(http.readyState != 4)
			return;
		if(http.status != 200 || (http.responseText || '').replace(/^\s+|\s+$/g, '') != 'OK')
		{
			document.location.reload();
			return;
		}
		var ids = order.split(',');
		if(typeof folderFavoriteIDs != 'undefined')
			folderFavoriteIDs = ids;
		for(var i = 0; i < containers.length; i++)
		{
			if(!containers[i].el)
				continue;
			if(bmReadFavOrder(containers[i].el, containers[i].sel).join(',') !== order)
				bmWriteFavOrder(containers[i].el, containers[i].sel, ids);
		}
	});
}

function bmBindFavDragItem(item, container, itemSelector)
{
	var grip = item.querySelector('.bm-folder-fav-grip');
	if(!grip)
		return;
	grip.addEventListener('mousedown', function()
	{
		item.setAttribute('draggable', 'true');
	});
	grip.addEventListener('mouseup', function()
	{
		if(!bmFavDrag)
			item.setAttribute('draggable', 'false');
	});
	item.addEventListener('dragstart', function(e)
	{
		bmFavDrag = {
			item: item,
			container: container,
			before: bmReadFavOrder(container, itemSelector).join(',')
		};
		item.classList.add('is-dragging');
		e.dataTransfer.effectAllowed = 'move';
		try { e.dataTransfer.setData('text/plain', item.getAttribute('data-folder-id') || ''); } catch(err) {}
	});
	item.addEventListener('dragend', function()
	{
		item.classList.remove('is-dragging');
		item.setAttribute('draggable', 'false');
		if(!bmFavDrag || bmFavDrag.item !== item)
			return;
		var before = bmFavDrag.before;
		bmFavDrag = null;
		var after = bmReadFavOrder(container, itemSelector).join(',');
		if(after !== before)
			bmSaveFolderFavoriteOrder(after);
	});
	item.addEventListener('dragover', function(e)
	{
		if(!bmFavDrag || bmFavDrag.container !== container || bmFavDrag.item === item)
			return;
		e.preventDefault();
		if(e.dataTransfer)
			e.dataTransfer.dropEffect = 'move';
		var rect = item.getBoundingClientRect();
		var placeAfter = (e.clientY - rect.top) > (rect.height / 2);
		if(placeAfter)
			container.insertBefore(bmFavDrag.item, item.nextSibling);
		else
			container.insertBefore(bmFavDrag.item, item);
	});
}

function bmInitFolderFavoriteSort(container, itemSelector)
{
	if(!container || container.getAttribute('data-fav-sort') === '1')
		return;
	container.setAttribute('data-fav-sort', '1');
	var items = container.querySelectorAll(itemSelector);
	for(var i = 0; i < items.length; i++)
		bmBindFavDragItem(items[i], container, itemSelector);
	container.addEventListener('dragover', function(e)
	{
		if(bmFavDrag && bmFavDrag.container === container)
			e.preventDefault();
	});
}

function bmInitAllFolderFavoriteSort()
{
	bmInitFolderFavoriteSort(document.querySelector('.bm-folder-favorites'), '.bm-folder-fav');
	bmInitFolderFavoriteSort(document.getElementById('group_fav'), 'tr.bm-folder-fav-admin-row');
	bmInitFolderOrderSort();
}

var bmFolderDrag = null;

function bmFolderNodeFrom(target, className)
{
	var node = target;
	while(node && node !== document)
	{
		if(node.classList && node.classList.contains(className))
			return node;
		node = node.parentNode;
	}
	return null;
}

function bmFolderClipAfter(node)
{
	var next = node.nextElementSibling;
	if(next && next.classList && next.classList.contains('clip'))
		return next;
	return null;
}

function bmMoveFolderBlock(node, target, after)
{
	var clip = bmFolderClipAfter(node);
	var ref;
	if(after)
	{
		var targetClip = bmFolderClipAfter(target);
		ref = targetClip ? targetClip.nextSibling : target.nextSibling;
	}
	else
		ref = target;
	target.parentNode.insertBefore(node, ref);
	if(clip)
		target.parentNode.insertBefore(clip, node.nextSibling);
}

function bmTreeSiblingIds(node)
{
	var parentId = node.getAttribute('data-parent-id');
	var children = node.parentNode.children;
	var ids = [];
	for(var i = 0; i < children.length; i++)
	{
		if(!children[i].classList.contains('dTreeNode') || !children[i].classList.contains('bm-folder-sortable'))
			continue;
		if(children[i].getAttribute('data-parent-id') !== parentId)
			continue;
		ids.push(children[i].getAttribute('data-folder-id'));
	}
	return ids;
}

function bmAdminSubtree(row)
{
	var rows = row.parentNode.querySelectorAll('tr[data-folder-id]');
	var keep = {};
	keep[row.getAttribute('data-folder-id')] = true;
	var grew = true;
	while(grew)
	{
		grew = false;
		for(var i = 0; i < rows.length; i++)
		{
			var id = rows[i].getAttribute('data-folder-id');
			if(keep[rows[i].getAttribute('data-parent-id')] && !keep[id])
			{
				keep[id] = true;
				grew = true;
			}
		}
	}
	var list = [];
	for(var j = 0; j < rows.length; j++)
	{
		if(keep[rows[j].getAttribute('data-folder-id')])
			list.push(rows[j]);
	}
	return list;
}

function bmMoveAdminSubtree(row, target, after)
{
	var rows = bmAdminSubtree(row);
	var moving = {};
	for(var i = 0; i < rows.length; i++)
	{
		if(rows[i] === target)
			return;
		moving[rows[i].getAttribute('data-folder-id')] = true;
	}
	var targetRows = bmAdminSubtree(target);
	var ref = after ? targetRows[targetRows.length - 1].nextSibling : targetRows[0];
	while(ref && ref.getAttribute && moving[ref.getAttribute('data-folder-id')])
		ref = ref.nextSibling;
	for(var j = 0; j < rows.length; j++)
		target.parentNode.insertBefore(rows[j], ref);
}

function bmAdminSiblingIds(tbody, parentId)
{
	var rows = tbody.querySelectorAll('tr.bm-folder-order-row');
	var ids = [];
	for(var i = 0; i < rows.length; i++)
	{
		if(rows[i].getAttribute('data-parent-id') === parentId)
			ids.push(rows[i].getAttribute('data-folder-id'));
	}
	return ids;
}

function bmSaveFolderSiblingOrder(parentId, order)
{
	MakeXMLRequest('email.folders.php?action=reorderFolders&rpc=1&parent=' + encodeURIComponent(parentId) + '&ids=' + encodeURIComponent(order), function(http)
	{
		if(http.readyState != 4)
			return;
		if(http.status != 200 || (http.responseText || '').replace(/^\s+|\s+$/g, '') != 'OK')
		{
			document.location.reload();
			return;
		}
		if(document.getElementById('folderAdminTable'))
			document.location.reload();
	});
}

function bmPrepareFolderSortNodes(root)
{
	var marks = root.querySelectorAll('.bm-folder-sort');
	for(var i = 0; i < marks.length; i++)
	{
		var node = marks[i];
		while(node && (!node.classList || !node.classList.contains('dTreeNode')))
			node = node.parentNode;
		if(!node || node.querySelector('.bm-folder-sort-grip'))
			continue;
		node.classList.add('bm-folder-sortable');
		node.setAttribute('data-folder-id', marks[i].getAttribute('data-folder-id'));
		node.setAttribute('data-parent-id', marks[i].getAttribute('data-parent-id'));
		var links = node.getElementsByTagName('a');
		for(var j = 0; j < links.length; j++)
			links[j].setAttribute('draggable', 'false');
		var grip = document.createElement('span');
		grip.className = 'bm-folder-sort-grip';
		grip.title = marks[i].getAttribute('title') || '';
		grip.setAttribute('aria-label', grip.title);
		grip.innerHTML = '<i class="ti ti-grip-vertical" aria-hidden="true"></i>';
		node.insertBefore(grip, node.firstChild);
	}
}

function bmBindTreeFolderSort(container)
{
	container.addEventListener('mousedown', function(e)
	{
		if(!bmFolderNodeFrom(e.target, 'bm-folder-sort-grip'))
			return;
		var node = bmFolderNodeFrom(e.target, 'bm-folder-sortable');
		if(node)
			node.setAttribute('draggable', 'true');
	});
	container.addEventListener('mouseup', function(e)
	{
		if(bmFolderDrag)
			return;
		var node = bmFolderNodeFrom(e.target, 'bm-folder-sortable');
		if(node)
			node.setAttribute('draggable', 'false');
	});
	container.addEventListener('dragstart', function(e)
	{
		var node = bmFolderNodeFrom(e.target, 'bm-folder-sortable');
		if(!node || node.getAttribute('draggable') !== 'true')
			return;
		bmFolderDrag = {
			kind: 'tree',
			item: node,
			parentId: node.getAttribute('data-parent-id'),
			before: bmTreeSiblingIds(node).join(',')
		};
		node.classList.add('is-dragging');
		e.dataTransfer.effectAllowed = 'move';
		try { e.dataTransfer.setData('text/plain', node.getAttribute('data-folder-id') || ''); } catch(err) {}
		e.stopPropagation();
	});
	container.addEventListener('dragover', function(e)
	{
		if(!bmFolderDrag || bmFolderDrag.kind !== 'tree')
			return;
		var target = bmFolderNodeFrom(e.target, 'bm-folder-sortable');
		if(!target || target === bmFolderDrag.item || target.parentNode !== bmFolderDrag.item.parentNode)
			return;
		if(target.getAttribute('data-parent-id') !== bmFolderDrag.parentId)
			return;
		e.preventDefault();
		e.stopPropagation();
		if(e.dataTransfer)
			e.dataTransfer.dropEffect = 'move';
		var rect = target.getBoundingClientRect();
		bmMoveFolderBlock(bmFolderDrag.item, target, (e.clientY - rect.top) > (rect.height / 2));
	});
	container.addEventListener('dragend', function(e)
	{
		var node = bmFolderNodeFrom(e.target, 'bm-folder-sortable');
		if(node)
		{
			node.classList.remove('is-dragging');
			node.setAttribute('draggable', 'false');
		}
		if(!bmFolderDrag || bmFolderDrag.kind !== 'tree')
			return;
		var before = bmFolderDrag.before;
		var parentId = bmFolderDrag.parentId;
		var item = bmFolderDrag.item;
		bmFolderDrag = null;
		var after = bmTreeSiblingIds(item).join(',');
		if(after !== before)
			bmSaveFolderSiblingOrder(parentId, after);
	});
}

function bmBindAdminFolderSort(tbody)
{
	if(!tbody || tbody.getAttribute('data-folder-order') === '1')
		return;
	tbody.setAttribute('data-folder-order', '1');
	tbody.addEventListener('mousedown', function(e)
	{
		var row = bmFolderNodeFrom(e.target, 'bm-folder-order-row');
		if(!row || !bmFolderNodeFrom(e.target, 'bm-folder-fav-grip'))
			return;
		row.setAttribute('draggable', 'true');
	});
	tbody.addEventListener('mouseup', function(e)
	{
		if(bmFolderDrag)
			return;
		var row = bmFolderNodeFrom(e.target, 'bm-folder-order-row');
		if(row)
			row.setAttribute('draggable', 'false');
	});
	tbody.addEventListener('dragstart', function(e)
	{
		var row = bmFolderNodeFrom(e.target, 'bm-folder-order-row');
		if(!row || row.getAttribute('draggable') !== 'true')
			return;
		bmFolderDrag = {
			kind: 'admin',
			item: row,
			parentId: row.getAttribute('data-parent-id'),
			before: bmAdminSiblingIds(tbody, row.getAttribute('data-parent-id')).join(',')
		};
		row.classList.add('is-dragging');
		e.dataTransfer.effectAllowed = 'move';
		try { e.dataTransfer.setData('text/plain', row.getAttribute('data-folder-id') || ''); } catch(err) {}
		e.stopPropagation();
	});
	tbody.addEventListener('dragover', function(e)
	{
		if(!bmFolderDrag || bmFolderDrag.kind !== 'admin' || bmFolderDrag.item.parentNode !== tbody)
			return;
		var target = bmFolderNodeFrom(e.target, 'bm-folder-order-row');
		if(!target || target === bmFolderDrag.item)
			return;
		if(target.getAttribute('data-parent-id') !== bmFolderDrag.parentId)
			return;
		e.preventDefault();
		if(e.dataTransfer)
			e.dataTransfer.dropEffect = 'move';
		var rect = target.getBoundingClientRect();
		bmMoveAdminSubtree(bmFolderDrag.item, target, (e.clientY - rect.top) > (rect.height / 2));
	});
	tbody.addEventListener('dragend', function(e)
	{
		var row = bmFolderNodeFrom(e.target, 'bm-folder-order-row');
		if(row)
		{
			row.classList.remove('is-dragging');
			row.setAttribute('draggable', 'false');
		}
		if(!bmFolderDrag || bmFolderDrag.kind !== 'admin')
			return;
		var before = bmFolderDrag.before;
		var parentId = bmFolderDrag.parentId;
		bmFolderDrag = null;
		var after = bmAdminSiblingIds(tbody, parentId).join(',');
		if(after !== before)
			bmSaveFolderSiblingOrder(parentId, after);
	});
}

function bmInitFolderOrderSort()
{
	var folderList = document.getElementById('folderList');
	if(folderList)
	{
		bmPrepareFolderSortNodes(folderList);
		if(folderList.getAttribute('data-folder-order') !== '1')
		{
			folderList.setAttribute('data-folder-order', '1');
			bmBindTreeFolderSort(folderList);
		}
	}
	bmBindAdminFolderSort(document.getElementById('group_own'));
	bmBindAdminFolderSort(document.getElementById('group_shared'));
}

if(document.readyState === 'loading')
	document.addEventListener('DOMContentLoaded', bmInitAllFolderFavoriteSort);
else
	bmInitAllFolderFavoriteSort();

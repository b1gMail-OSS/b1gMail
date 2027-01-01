var webdisk_d = new dTree('webdisk_d');
{foreach from=$folderList item=folder}
webdisk_d.add({$folder.i}, {$folder.parent}, '{$folder.text|escape:'html'|escape:'javascript'}', 'javascript:switchWebdiskFolder({$folder.id});', '{$folder.text|escape:'html'|escape:'javascript'}', '', 'fa fa-folder-o', 'fa fa-folder-open-o');
{/foreach}

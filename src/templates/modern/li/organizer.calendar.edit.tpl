<div id="contentHeader">
	<div class="left">
		<i class="fa fa-calendar" aria-hidden="true"></i>
		{if !empty($eDate)}{lng p="editdate"}{else}{lng p="adddate"}{/if}
	</div>
</div>

<div class="scrollContainer"><div class="pad">

<form name="f2" method="post" action="{sessionurl file='organizer.calendar.php' params="action={if !empty($eDate)}saveDate&id={$eDate.id}{if !empty($smarty.get.jumpbackDate)}&jumpbackDate={text value=$smarty.get.jumpbackDate allowEmpty=true}{/if}{else}createDate{/if}"}" onsubmit="return(checkCalendarDateForm(this));">
	{csrffield}
	<table class="listTable">
		<tr>
			<th class="listTableHead" colspan="2"> {if !empty($eDate)}{lng p="editdate"}{else}{lng p="adddate"}{/if}</th>
		</tr>
		
		<tr>
			<td class="listTableLeftDesc"><i class="fa fa-calendar" aria-hidden="true"></i></td>
			<td class="listTableRightDesc">{lng p="common"}</td>
		</tr>
		<tr>
			<td class="listTableLeft">* <label for="title">{lng p="title"}:</label></td>
			<td class="listTableRight">
				<input type="text" name="title" id="title" value="{if isset($eDate.title)}{text value=$eDate.title allowEmpty=true}{/if}" size="34" style="width:100%;" />
			</td>
		</tr>
		<tr>
			<td class="listTableLeft"><label for="location">{lng p="location"}:</label></td>
			<td class="listTableRight">
				<input type="text" name="location" id="location" value="{if isset($eDate.location)}{text value=$eDate.location allowEmpty=true}{/if}" size="34" style="width:60%;" />
			</td>
		</tr>
		<tr>
			<td class="listTableLeft"><label for="text">{lng p="text"}:</label></td>
			<td class="listTableRight">
				<textarea style="width:100%;height:100px;" name="text" id="text">{if isset($eDate.text)}{text value=$eDate.text allowEmpty=true}{/if}</textarea>
			</td>
		</tr>
		
		<tr>
			<td class="listTableLeftDesc"><i class="fa fa-calendar-o" aria-hidden="true"></i></td>
			<td class="listTableRightDesc">{lng p="date"}</td>
		</tr>
		<tr>
			<td class="listTableLeft">&nbsp;</td>
			<td class="listTableRight">
				<label style="margin-right:1em;">
					<input type="radio" name="wholeDay" id="wholeDay0" value="0"{if !((isset($eDate.flags) && $eDate.flags&1) || (empty($eDate) && !empty($preWholeDay)))} checked="checked"{/if} onchange="toggleWholeDay(this);" />
					{lng p="duration"}
				</label>
				<label>
					<input type="radio" name="wholeDay" id="wholeDay1" value="1"{if (isset($eDate.flags) && $eDate.flags&1) || (empty($eDate) && !empty($preWholeDay))} checked="checked"{/if} onchange="toggleWholeDay(this);" />
					{lng p="wholeday"}
				</label>
			</td>
		</tr>
		<tr>
			<td class="listTableLeft">* {lng p="begin"}:</td>
			<td class="listTableRight" id="startdateWrap">
				<input type="date" id="startdate_date" value="{$startDateISO}" onchange="syncSmartyDate('startdate');" required />
				<input type="time" class="bm-organizer-datetime-time" id="startdate_time" value="{$startTimeISO}" onchange="syncSmartyDate('startdate');" />
			</td>
		</tr>
		<tr>
			<td class="listTableLeft">* {lng p="end"}:</td>
			<td class="listTableRight" id="enddateWrap">
				<input type="date" id="enddate_date" value="{$endDateISO}" onchange="syncSmartyDate('enddate');" required />
				<input type="time" class="bm-organizer-datetime-time" id="enddate_time" value="{$endTimeISO}" onchange="syncSmartyDate('enddate');" />
			</td>
		</tr>
		<tr style="display:none;">
			<td colspan="2">
				<input type="hidden" name="startdateDay"    id="startdateDay"    value="{$startTime|date_format:"%d"}" />
				<input type="hidden" name="startdateMonth"  id="startdateMonth"  value="{$startTime|date_format:"%m"}" />
				<input type="hidden" name="startdateYear"   id="startdateYear"   value="{$startTime|date_format:"%Y"}" />
				<input type="hidden" name="startdateHour"   id="startdateHour"   value="{$startTime|date_format:"%H"}" />
				<input type="hidden" name="startdateMinute" id="startdateMinute" value="{$startTime|date_format:"%M"}" />
				<input type="hidden" name="enddateDay"      id="enddateDay"      value="{$endTime|date_format:"%d"}" />
				<input type="hidden" name="enddateMonth"    id="enddateMonth"    value="{$endTime|date_format:"%m"}" />
				<input type="hidden" name="enddateYear"     id="enddateYear"     value="{$endTime|date_format:"%Y"}" />
				<input type="hidden" name="enddateHour"     id="enddateHour"     value="{$endTime|date_format:"%H"}" />
				<input type="hidden" name="enddateMinute"   id="enddateMinute"   value="{$endTime|date_format:"%M"}" />
			</td>
		</tr>
		
		<tr>
			<td class="listTableLeftDesc"><i class="fa fa-calendar-plus-o" aria-hidden="true"></i></td>
			<td class="listTableRightDesc">{lng p="repeatoptions"}</td>
		</tr>
		<tr>
			<td class="listTableLeft"><label for="repeating">{lng p="repeating"}?</td>
			<td class="listTableRight">
				<input type="checkbox" name="repeating" id="repeating"{if isset($eDate.repeating)} checked="checked"{/if} onclick="toggleRepeatingDiv(this)" />
				<label for="repeating">{lng p="repeating"}</label>
			</td>
		</tr>
		<tbody id="repeatingDiv" style="display:{if !$eDate.repeating}none{/if};">
		<tr>
			<td class="listTableLeft"><label for="repeatCount">{lng p="repeatcount"}:</label></td>
			<td class="listTableRight">
				<table>
					<tr>
						<td><input type="radio" name="repeat_until" id="repeat_until_endless" value="endless"{if empty($eDate)||(isset($eDate.repeat_flags) && $eDate.repeat_flags&1)} checked="checked"{/if} /></td>
						<td><label for="repeat_until_endless">{lng p="endless"}</label></td>
					</tr>
					<tr>
						<td><input type="radio" name="repeat_until" id="repeat_until_count" value="count"{if isset($eDate.repeat_flags) && $eDate.repeat_flags&2} checked="checked"{/if} /></td>
						<td><input type="text" size="4" name="repeat_until_count" value="{if isset($eDate)&&$eDate.repeat_flags&2}{$eDate.repeat_times}{else}5{/if}" /> <label for="repeat_until_count">{lng p="times"}</label></td>
					</tr>
					<tr>
						<td><input type="radio" name="repeat_until" id="repeat_until_date" value="date"{if isset($eDate.repeat_flags) && $eDate.repeat_flags&4} checked="checked"{/if} /></td>
						<td><label for="repeat_until_date">{lng p="until"}</label>
						{if isset($eDate)&&$eDate.repeat_flags&4}
							{html_select_date prefix="repeat_until_date" time=$eDate.repeat_times field_order="DMY" start_year="-5" end_year="+5" field_separator="."},
							{html_select_time prefix="repeat_until_date" time=$eDate.repeat_times minute_interval=5 display_seconds=false}
						{else}
							{html_select_date prefix="repeat_until_date" field_order="DMY" start_year="-5" end_year="+5" field_separator="."},
							{html_select_time prefix="repeat_until_date" minute_interval=5 display_seconds=false}
						{/if}</td>
					</tr>
				</table>
			</td>
		</tr>
		<tr>
			<td class="listTableLeft"><label for="repeatCount">{lng p="interval"}:</label></td>
			<td class="listTableRight">
				<table>
					<tr>
						<td valign="top"><input type="radio" name="repeat_interval" id="repeat_interval_daily" value="daily"{if empty($eDate)||(isset($eDate.repeat_flags) && $eDate.repeat_flags&8)} checked="checked"{/if} /></td>
						<td><label for="repeat_interval_daily">{lng p="every"}</label>
							<input type="text" name="repeat_interval_daily" value="{if isset($eDate)&&$eDate.repeat_flags&8}{$eDate.repeat_value}{else}1{/if}" size="4" />
							{lng p="days"}<br />
							{lng p="besides"}
							{foreach from=$weekDays item=weekDay key=weekDayID}
							<input type="checkbox" name="repeat_daily_exceptions[]"{if isset($eDate)&&$eDate.repeat_flags&8&&$repeatExtraDays[$weekDayID]} checked="checked"{/if} value="{$weekDayID}" id="rd_ex_{$weekDayID}" />
							<label for="rd_ex_{$weekDayID}">{$weekDay}</label>
							{/foreach}
						</td>
					</tr>
					<tr>
						<td valign="top"><input type="radio" name="repeat_interval" id="repeat_interval_weekly" value="weekly"{if isset($eDate.repeat_flags) && $eDate.repeat_flags&16} checked="checked"{/if} /></td>
						<td><label for="repeat_interval_weekly">{lng p="every"}</label>
							<input type="text" name="repeat_interval_weekly" value="{if isset($eDate)&&$eDate.repeat_flags&16}{$eDate.repeat_value}{else}1{/if}" size="4" />
							{lng p="weeks"}</td>
					</tr>
					<tr>
						<td valign="top"><input type="radio" name="repeat_interval" id="repeat_interval_monthly_mday" value="monthly_mday"{if isset($eDate.repeat_flags) && $eDate.repeat_flags&32} checked="checked"{/if} /></td>
						<td><label for="repeat_interval_monthly_mday">{lng p="every"}</label>
							<input type="text" name="repeat_interval_monthly_mday" value="{if isset($eDate)&&$eDate.repeat_flags&32}{$eDate.repeat_value}{else}1{/if}" size="4" />
							{lng p="months"} {lng p="at"}
							<input type="text" name="repeat_interval_monthly_mday_extra1" value="{if isset($eDate)&&$eDate.repeat_flags&32}{$eDate.repeat_extra1}{else}1{/if}" size="4" />.
							{lng p="ofthemonth"}</td>
					</tr>
					<tr>
						<td valign="top"><input type="radio" name="repeat_interval" id="repeat_interval_monthly_wday" value="monthly_wday"{if isset($eDate.repeat_flags) && $eDate.repeat_flags&64} checked="checked"{/if} /></td>
						<td><label for="repeat_interval_monthly_wday">{lng p="every"}</label>
							<input type="text" name="repeat_interval_monthly_wday" value="{if isset($eDate)&&$eDate.repeat_flags&64}{$eDate.repeat_value}{else}1{/if}" size="4" />
							{lng p="months"} {lng p="at"}
							<select name="repeat_interval_monthly_wday_extra1">
								<option value="0"{if isset($eDate)&&$eDate.repeat_flags&64&&$eDate.repeat_extra1==0} selected="selected"{/if}>{lng p="first"}</option>
								<option value="1"{if isset($eDate)&&$eDate.repeat_flags&64&&$eDate.repeat_extra1==1} selected="selected"{/if}>{lng p="second"}</option>
								<option value="2"{if isset($eDate)&&$eDate.repeat_flags&64&&$eDate.repeat_extra1==2} selected="selected"{/if}>{lng p="third"}</option>
								<option value="3"{if isset($eDate)&&$eDate.repeat_flags&64&&$eDate.repeat_extra1==3} selected="selected"{/if}>{lng p="fourth"}</option>
								<option value="4"{if isset($eDate)&&$eDate.repeat_flags&64&&$eDate.repeat_extra1==4} selected="selected"{/if}>{lng p="last"}</option>
							</select>
							<select name="repeat_interval_monthly_wday_extra2">
							{foreach from=$weekDays item=weekDay key=weekDayID}
								<option value="{$weekDayID}"{if isset($eDate)&&$eDate.repeat_flags&64&&$eDate.repeat_extra2==$weekDayID} selected="selected"{/if}>{$weekDay}</option>
							{/foreach}
							</select>
							{lng p="ofthemonth"}</td>
					</tr>
					<tr>
						<td valign="top"><input type="radio" name="repeat_interval" id="repeat_interval_yearly" value="yearly"{if isset($eDate.repeat_flags) &&$eDate.repeat_flags&128} checked="checked"{/if} /></td>
						<td><label for="repeat_interval_yearly">{lng p="every"}</label>
							<input type="text" name="repeat_interval_yearly" value="{if isset($eDate)&&(isset($eDate.repeat_flags) && $eDate.repeat_flags&128)}{$eDate.repeat_value}{else}1{/if}" size="4" />
							{lng p="years"}</td>
					</tr>
				</table>
			</td>
		</tr>
		</tbody>
		
		<tr>
			<td class="listTableLeftDesc"><i class="fa fa-calendar-o" aria-hidden="true"></i></td>
			<td class="listTableRightDesc">{lng p="misc"}</td>
		</tr>
		<tr>
			<td class="listTableLeft"><label for="calendar">{lng p="calendar"}:</label></td>
			<td class="listTableRight">
				<select name="calendar" id="calendar" onchange="filterCalendarGroups();">
				{foreach from=$writableCalendars key=calID item=cal}
					<option value="{$calID}"{if (!$eDate && $calID==$eventCalendarID) || (isset($eDate.calendar_id) && $eDate.calendar_id==$calID)} selected="selected"{/if}>{text value=$cal.title}</option>
				{/foreach}
				</select>
			</td>
		</tr>
		<tr>
			<td class="listTableLeft"><label for="group">{lng p="group"}:</label></td>
			<td class="listTableRight">
				<select name="group" id="group">
				{foreach from=$groups item=group key=groupID}
					<option value="{$groupID}"{if (!$eDate&&$groupID==-1) || ($eDate&&$eDate.group==$groupID)} selected="selected"{/if} data-calendar="{if $groupID>0}{$group.calendar_id}{else}0{/if}">{text value=$group.title}</option>
				{/foreach}
				</select>
			</td>
		</tr>
		<tr>
			<td class="listTableLeft">{lng p="reminder"}:</td>
			<td class="listTableRight">
				<table>
					<tr>
						<td>
							<input type="checkbox" name="reminder_notify" id="reminderNotify"{if !$eDate||($eDate.flags&8)} checked="checked"{/if} /> 
								<label for="reminderNotify">{lng p="bynotify"}</label><br />
							{if $pushEnabled}
							<input type="checkbox" name="reminder_push" id="reminderPush"{if isset($eDate) && $eDate.flags&16} checked="checked"{/if} /> 
								<label for="reminderPush">{lng p="bypush"}</label><br />
							{/if}
							<input type="checkbox" name="reminder_email" id="reminderEMail"{if isset($eDate)&& $eDate.flags&2} checked="checked"{/if} /> 
								<label for="reminderEMail">{lng p="byemail"}</label><br />
							{if $smsEnabled}<input type="checkbox" name="reminder_sms" id="reminderSMS"{if isset($eDate)&& $eDate.flags&4} checked="checked"{/if} />
								<label for="reminderSMS">{lng p="bysms"}</label>{/if}
						</td>
						<td width="20">
							&nbsp;
						</td>
						<td>
							<fieldset>
								<legend>{lng p="timeframe"}</legend>
								<select name="reminder">
									<optgroup label="{lng p="minutes"}">
										<option value="5"{if !$eDate||$eDate.reminder/60==5} selected="selected"{/if}>5 {lng p="minutes"}</option>
										<option value="15"{if isset($eDate.reminder) && $eDate.reminder/60==15} selected="selected"{/if}>15 {lng p="minutes"}</option>
										<option value="30"{if isset($eDate.reminder) && $eDate.reminder/60==30} selected="selected"{/if}>30 {lng p="minutes"}</option>
										<option value="45"{if isset($eDate.reminder) && $eDate.reminder/60==45} selected="selected"{/if}>45 {lng p="minutes"}</option>
									</optgroup>
									
									<optgroup label="{lng p="hours"}">
										<option value="60"{if isset($eDate.reminder) && $eDate.reminder/60==60} selected="selected"{/if}>1 {lng p="hours"}</option>
										<option value="120"{if isset($eDate.reminder) && $eDate.reminder/60==120} selected="selected"{/if}>2 {lng p="hours"}</option>
										<option value="240"{if isset($eDate.reminder) && $eDate.reminder/60==240} selected="selected"{/if}>4 {lng p="hours"}</option>
										<option value="480"{if isset($eDate.reminder) && $eDate.reminder/60==480} selected="selected"{/if}>8 {lng p="hours"}</option>
										<option value="720"{if isset($eDate.reminder) && $eDate.reminder/60==720} selected="selected"{/if}>12 {lng p="hours"}</option>
									</optgroup>
									
									<optgroup label="{lng p="days"}">
										<option value="1440"{if isset($eDate.reminder) && $eDate.reminder/60==1440} selected="selected"{/if}>1 {lng p="days"}</option>
										<option value="2880"{if isset($eDate.reminder) && $eDate.reminder/60==2880} selected="selected"{/if}>2 {lng p="days"}</option>
										<option value="5760"{if isset($eDate.reminder) && $eDate.reminder/60==5760} selected="selected"{/if}>4 {lng p="days"}</option>
										<option value="8640"{if isset($eDate.reminder) && $eDate.reminder/60==8640} selected="selected"{/if}>6 {lng p="days"}</option>
									</optgroup>
									
									<optgroup label="{lng p="weeks"}">
										<option value="10080"{if isset($eDate.reminder) && $eDate.reminder/60==10080} selected="selected"{/if}>1 {lng p="weeks"}</option>
										<option value="20160"{if isset($eDate.reminder) && $eDate.reminder/60==20160} selected="selected"{/if}>2 {lng p="weeks"}</option>
										<option value="30240"{if isset($eDate.reminder) && $eDate.reminder/60==30240} selected="selected"{/if}>3 {lng p="weeks"}</option>
										<option value="40320"{if isset($eDate.reminder) && $eDate.reminder/60==40320} selected="selected"{/if}>4 {lng p="weeks"}</option>
									</optgroup>
								</select>
								<label for="reminder">{lng p="timebefore"}</label>
							</fieldset>
						</td>
					</tr>
				</table>
			</td>
		</tr>
		<tr>
			<td class="listTableLeft">{lng p="attendees"}:</td>
			<td class="listTableRight">
				<input type="hidden" name="attendees" value="{if isset($attendees)}{text value=$attendees allowEmpty=true}{/if}" id="attendees" />
				<div id="attendeeList"></div>
				<div>
					<a href="javascript:addAttendee('{$sid}')"><i class="fa fa-calendar-plus-o" aria-hidden="true"></i> {lng p="add"}</a>
				</div>
				<p style="margin:0.75em 0 0;">
					<label>
						<input type="checkbox" name="sendInvites" id="sendInvites" value="1" checked="checked" />
						{lng p="mail_att_send_invites"}
					</label>
					<br /><small>{lng p="mail_att_send_invites_d"}</small>
				</p>
				{if $attendees}
				<script>
				<!--
					registerLoadAction('generateAttendeeList()');
				//-->
				</script>
				{/if}
			</td>
		</tr>
		
		<tr>
			<td class="listTableLeft">&nbsp;</td>
			<td class="listTableRight">
				<input type="submit" class="primary" value="{lng p="ok"}" />
				<input type="reset" value="{lng p="reset"}" />
			</td>
		</tr>
	</table>
</form>

<script>
<!--
	if(typeof filterCalendarGroups === 'function')
		filterCalendarGroups();
	if(typeof toggleWholeDay === 'function' && document.getElementById('wholeDay'))
		toggleWholeDay(document.getElementById('wholeDay'));
//-->
</script>

</div></div>

<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once '../../function-includes/init.php';
include_once '../../function-includes/genericfunctions.php';
include_once '../../function-includes/DBHelper.php';
include_once '../../function-includes/DB_Functions.php';
include_once '../../function-includes/rota_functions.php';

$intAreaID = $_SESSION['user']['AreaID'];
$intStaffID = $_SESSION['user']['StaffID'];
$intUserID = isset($_SESSION['user']['UserID']) && !empty($_SESSION['user']['UserID']) ? $_SESSION['user']['UserID'] : $_COOKIE['editWeeklyUserId'];
$rsRotas = ListAllRotas($intAreaID);

$intRotaID = $_REQUEST["id"];
$intShowTemplates = $_REQUEST["showtemplates"];
if (!(isset($intShowTemplates))) {
  $intShowTemplates = 0;
}
$intShowAll = $_REQUEST["showall"];
if (!(isset($intShowAll))) {
  $intShowAll = 0;
}
$strEffDate = $_REQUEST["effdate"];
if (!(isset($strEffDate))) {
  $strEffDate = date("d/m/Y");
}

$intRotaTab = ($_COOKIE['rotatabs']!='' ? $_COOKIE['rotatabs'] : 0);

$intWeeksInRota = 0;
$dtRotaStartDate = '';
$intType = 0;
$intTeamID = 0;

if ($intRotaTab > 0) {
  $intShowTemplates = 2;
  $intShowAll = 0;
}

$rsRotaDetails = GetRotaDutiesDetails($intRotaID, $strEffDate); 
if (isset($rsRotaDetails)) {
  while ($row = mssql_fetch_array($rsRotaDetails)) {
    $intWeeksInRota = $row['WeeksInRota'];
    $dtRotaStartDate = $row['RotaStartDate'];
    $intTeamID = $row['TeamID'];
    $intWeekInRota = $row['CurrentWeekInRota'];
    $intBBCStartWeek = $row['BBCStartWeek'];
  }
}


$rsRota = GetRotaDuties($intRotaID, $intShowTemplates, $intShowAll, $strEffDate);  
if (isset($rsRota)) {
  while ($row = mssql_fetch_array($rsRota)) {
    
    $arrRota[$row['RotaWeek']][$row['DayOfRota']][$row['RotaDutyID']]['dutyid'] = $row['DutyID'];
    $arrRota[$row['RotaWeek']][$row['DayOfRota']][$row['RotaDutyID']]['rotadutyid'] = $row['RotaDutyID'];
    $arrRota[$row['RotaWeek']][$row['DayOfRota']][$row['RotaDutyID']]['dutytypeid'] = $row['DutyTypeID'];
    $arrRota[$row['RotaWeek']][$row['DayOfRota']][$row['RotaDutyID']]['dutyname'] = $row['DutyName'];
    $arrRota[$row['RotaWeek']][$row['DayOfRota']][$row['RotaDutyID']]['startdate'] = $row['RotaDutyStartDate'];
    $arrRota[$row['RotaWeek']][$row['DayOfRota']][$row['RotaDutyID']]['enddate'] = $row['RotaDutyEndDate'];
    $arrRota[$row['RotaWeek']][$row['DayOfRota']][$row['RotaDutyID']]['backcolour'] = $row['ColourBackground'];
    $arrRota[$row['RotaWeek']][$row['DayOfRota']][$row['RotaDutyID']]['fontcolour'] = $row['ColourFont'];
    $arrRota[$row['RotaWeek']][$row['DayOfRota']][$row['RotaDutyID']]['duration'] = $row['Duration'];
    $arrRota[$row['RotaWeek']][$row['DayOfRota']][$row['RotaDutyID']]['isassigned'] = $row['IsAssigned'];
    
  }
}

$rsUserTeams = GetUserAreaTeamsListByFormId ($intUserID, 0, $pageid);
$TeamOptions = PopulateTeamsDropDown ($rsUserTeams, $intTeamID, 0);


$rsRotaCounts = GetRotaDutyCounts($intRotaID, 1, $strEffDate);  

echo '<div id="rotadetailstopdiv" style="width:100%;">';
echo '<table id="rotadetails" class="stripe bluetable" width="100%">';
echo '<thead>';
echo '<tr>';
echo '<th colspan="7">Showing Rota :  ';
echo '<select class="chosen-select" name="ddlRotaName" id="ddlRotaName" style="background-color:white; width:250px;" onchange="ShowRotaDetails(this.value, 1);">';  
  if ($intRotaID == 0) {
    echo '<option value="0" selected>Select Rota Pattern</option>';
  }
  else {
    echo '<option value="0">Select Rota Pattern</option>';
  }
if (isset($rsRota)) {
  while ($row = mssql_fetch_array($rsRotas)) {
    if ($row['rotaid'] == $intRotaID) {
      echo '<option value="'.$row['rotaid'].'" selected>'.$row['RotaName'].'</option>';
    }
    else {
      echo '<option value="'.$row['rotaid'].'">'.$row['RotaName'].'</option>';
    }
  }  
}
echo '</select>';  
echo '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';
if ($intRotaTab > 0) {
  //nothing
}
else if ($intRotaID == 0) {
  echo '<img id="imgEditRota" name="imgEditRota" border="0" src="images/edit_disabled.png" width="18px" height="17px"> Edit Rota';
}
else {
  echo '<img id="imgEditRota" name="imgEditRota" class="handcursor" border="0" src="images/edit.png" width="18px" height="17px" onclick=\'javascript:EditRota()\';> Edit Rota';
}
echo '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';
if ($intRotaTab > 0) {
  //nothing
}
else if ($intRotaID == 0) {
  echo '<img id="imgCopyRota" name="imgCopyRota" border="0" src="images/copy_disabled.png" width="18px" height="17px"> Copy Rota';
}
else {
  echo '<img id="imgCopyRota" name="imgCopyRota" class="handcursor" border="0" src="images/copy.png" width="18px" height="17px" onclick=\'javascript:CopyRota()\';> Copy Rota';
}
echo '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';
if ($intRotaTab == 0) {
  echo '<img id="imgNewRota" name="imgNewRota" class="handcursor" border="0" src="images/add.png" width="18px" height="18px" onclick=\'javascript:NewRota()\';> New Rota';
}
echo '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';
echo '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Team: ';
if ($intRotaTab > 0) {
  echo '<select disabled class="chosen-select" name="ddlRotaTeam" id="ddlRotaTeam" style="background-color:white; width:140px; height:20px;" >';  
}
else {
  echo '<select disabled class="chosen-select" name="ddlRotaTeam" id="ddlRotaTeam" style="background-color:white; width:140px; height:20px;" >';  
}
echo ''.$TeamOptions.'';
echo '</select>'; 
echo '</th>';
echo '<th colspan="4">';
if ($intRotaTab > 0) {
  echo '<select disabled class="chosen-select" name="ddlViewTemplate" id="ddlViewTemplate" style="background-color:white; width:140px; height:20px;" onchange=\'javascript:ShowTemplateView('.$intRotaID.',this.value)\';>';  
}
else if ($intRotaID == 0) {
  echo '<select disabled class="chosen-select" name="ddlViewTemplate" id="ddlViewTemplate" style="background-color:white; width:140px; height:20px;" onchange=\'javascript:ShowTemplateView('.$intRotaID.',this.value)\';>';  
}
else {
  echo '<select class="chosen-select" name="ddlViewTemplate" id="ddlViewTemplate" style="background-color:white; width:140px; height:20px;" onchange=\'javascript:ShowTemplateView('.$intRotaID.',this.value)\';>';  
}
if ($intShowTemplates == 0) {
  echo '<option value="0" selected>Duty View</option>';
}
else {
  echo '<option value="0">Duty View</option>';
}
if ($intShowTemplates == 1) {
  echo '<option value="1" selected>Template View</option>';
}
else {
  echo '<option value="1">Template View</option>';
}
if ($intShowTemplates == 2) {
  echo '<option value="2" selected>Combined View</option>';
}
else {
  echo '<option value="2">Combined View</option>';
}
echo '</select>'; 
echo '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';
if ($intRotaTab > 0) {
  echo '<select disabled class="chosen-select" name="ddlViewAll" id="ddlViewAll" style="background-color:white; width:120px; height:20px;">';  
}
else if ($intRotaID == 0) {
  echo '<select disabled class="chosen-select" name="ddlViewAll" id="ddlViewAll" style="background-color:white; width:120px; height:20px;">';  
}
else {
  echo '<select class="chosen-select" name="ddlViewAll" id="ddlViewAll" style="background-color:white; width:120px; height:20px;" onchange=\'javascript:ShowAll('.$intRotaID.',this.value)\';>';  
}
if ($intShowAll == 0) {
  echo '<option value="0" selected>View for Date</option>';
}
else {
  echo '<option value="0">View for Date</option>';
}
if ($intShowAll == 1) {
  echo '<option value="1" selected>View All</option>';
}
else {
  echo '<option value="1">View All</option>';
}
echo '</select>'; 
echo '&nbsp;';
if ($intRotaID == 0) {
  echo '<input disabled class="chosen-input" id="effectivedate" name="effectivedate" type="text" size="9" value="'.$strEffDate.'" />';
}
else {
  echo '<input class="chosen-input" id="effectivedate" name="effectivedate" type="text" size="9" value="'.$strEffDate.'" onchange=\'javascript:ChangeDate('.$intRotaID.',this.value)\'; />';
}
echo '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';
echo 'Include Breaks ';
if ($intRotaTab > 0) {
  echo '<select disabled class="chosen-select" name="ddlRotaBreaks" id="ddlRotaBreaks" style="background-color:white; width:70px; height:20px;">';  
}
else if ($intRotaID == 0) {
  echo '<select disabled class="chosen-select" name="ddlRotaBreaks" id="ddlRotaBreaks" style="background-color:white; width:70px; height:20px;">';  
}
else {
  echo '<select class="chosen-select" name="ddlRotaBreaks" id="ddlRotaBreaks" style="background-color:white; width:70px; height:20px;" onchange="ShowRotaBreaks(this.value);">';  
}
echo '<option value="0">NO</option>';
echo '<option value="1" selected>YES</option>';
echo '</select>';
echo '</th>';
echo '</tr>';


echo '<tr>';
if (isset($rsRotaCounts)) {
  while ($row = mssql_fetch_array($rsRotaCounts)) {
    echo '<th style="background-color:#99DDFF;" colspan="2" >Start Date: ';
    echo $dtRotaStartDate;
    echo '</th>';
    echo '<th style="background-color:#99DDFF;" >Rota Weeks: ';
    echo $intWeeksInRota;
    echo '</th>';
    echo '<th style="background-color:#99DDFF;" >Allocated Days: ';
    echo $row['AllocatedDays'];
    echo '</th>';
    echo '<th style="background-color:#99DDFF;" >Empty Days: ';
    echo $row['UnAllocatedDays'];
    echo '</th>';
    echo '<th style="background-color:#99DDFF;" >Master Duties: ';
    echo $row['Masters'];
    echo '</th>';
    echo '<th style="background-color:#99DDFF;" >Templates: ';
    echo $row['Templates'];
    echo '</th>';
    echo '<th style="background-color:#99DDFF;" >Unknowns: ';
    echo $row['Unknowns'];
    echo '</th>';
    echo '<th style="background-color:#99DDFF;" >Absences: ';
    echo $row['Absences'];
    echo '</th>';
    echo '<th style="background-color:#99DDFF;" >Rota EFT: ';
    echo $row['EFT'];
    echo '</th>';
    echo '<th style="background-color:#99DDFF;" >Hours: ';
    echo $row['Hours'];
    echo '</th>';
  }
}
else {
  echo '<th colspan="11">&nbsp;</th>';
}
echo '</tr>';
echo '</thead>';
echo '</div>';

$rsPeople = GetRotaPeople($intRotaID, $strEffDate);  
if (isset($rsPeople)) {
  while ($row = mssql_fetch_array($rsPeople)) {
    $intWeeksInRota = $row['WeeksInRota'];
    $dtRotaStartDate = $row['RotaStartDate'];
    $arrPeople['name'] = $row['RotaName'];
    $arrPeople['weeksinrota'] = $row['WeeksInRota'];
    $arrPeople[$row['RotaWeek']]['staffid'] = $row['TeamworkStaffID'];
    $arrPeople[$row['RotaWeek']]['rotapeopleid'] = $row['RotaPeopleID'];
    $arrPeople[$row['RotaWeek']]['forename'] = $row['Forename'];
    $arrPeople[$row['RotaWeek']]['surname'] = $row['Surname'];
    $arrPeople[$row['RotaWeek']]['fullname'] = $row['Forename'].' '.$row['Surname'];
    $arrPeople[$row['RotaWeek']]['startdate'] = $row['RotaPersonStartDate'];
    $arrPeople[$row['RotaWeek']]['enddate'] = $row['RotaPersonEndDate'];
    $arrPeople[$row['RotaWeek']]['eft'] = $row['EFT'];
  }
}


echo '<div id="rotapeoplelist0" style="position:relative; width:40%;" >';
echo '<table id="rotapeopledetails" class="stripe bluetable" style="width:100%;">';
echo '<thead>';
echo '<tr>';
echo '<th colspan="5">Showing People on this Rota Pattern';
echo '</th>';
echo '</tr>';


echo '<tr>';
echo '<th style="border-top:2px solid #000000;" width="12%">Line</th>';
echo '<th style="border-top:2px solid #000000;" width="22%">Name</th>';
echo '<th style="border-top:2px solid #000000;" width="22%">Start Date</th>';
echo '<th style="border-top:2px solid #000000;" width="22%">End Date</th>';
echo '<th style="border-top:2px solid #000000;" width="22%">EFT</th>';
echo '</tr>';
echo '</thead>';
echo '<tbody>';

if ($intWeeksInRota > 0) {
  for ($intWeek = 1; $intWeek <= $intWeeksInRota; $intWeek++) {
    if (isset($arrPeople[$intWeek]['staffid'])) {
	$intRotaPersonID = $arrPeople[$intWeek]['rotapeopleid'];
	$intStaffID = $arrPeople[$intWeek]['staffid'];
	$strPersonName = $arrPeople[$intWeek]['fullname'];
	$strStartDate = $arrPeople[$intWeek]['startdate'];
	$strEndDate = $arrPeople[$intWeek]['enddate'];
	$strEFT = $arrPeople[$intWeek]['eft'];
      }
      else {
	$intRotaPersonID = 0;
	$intStaffID = 0;
	$strPersonName = '';
	$strStartDate = '';
	$strEndDate = '';
	$strEFT = '-';
      }
    
    echo '<tr class="rotapeople-context-menu" rotapeopleid="'.$intScheduledPersonID.'" staffid="'.$intStaffID.'" rotaid="'.$intRotaID.'" lastmoddate="">';
    echo '<td class="rotapeopletabledroppable">';
    echo $intWeek;
    echo '</td>';   
      
    echo '<td class="rotapeopletabledroppable" id="w'.strval($intWeek).'" staffid="'.$intStaffID.'" rotaid="'.$intRotaID.'" weekid="'.$intWeek.'" >';
	echo $strPersonName;    
    echo '</td>'; 
    echo '<td class="rotapeopletabledroppable" id="w'.strval($intWeek).'" staffid="'.$intStaffID.'" rotaid="'.$intRotaID.'" weekid="'.$intWeek.'" >';
	echo $strStartDate;    
    echo '</td>'; 
    echo '<td class="rotapeopletabledroppable" id="w'.strval($intWeek).'" staffid="'.$intStaffID.'" rotaid="'.$intRotaID.'" weekid="'.$intWeek.'" >';
	echo $strEndDate;    
    echo '</td>'; 
    echo '<td class="rotapeopletabledroppable" id="w'.strval($intWeek).'" staffid="'.$intStaffID.'" rotaid="'.$intRotaID.'" weekid="'.$intWeek.'" >';
	echo $strEFT;    
    echo '</td>'; 
    echo '</tr>'; 
  }
}

echo '</tbody>';
echo '</table>';
echo '</div>';


echo '<div id="rotadutieslist0"  style="overflow:scroll; margin-top:0px; position:relative; clear:left; clear:right; width:99%;">';
echo '<table id="rotadetails2" class="stripe bluetable" style="width:100%; margin-bottom: 0px;position: relative;">';
echo '<thead>';

echo '<tr>';
echo '<th style="border-top:2px solid #000000;" width="3%">Line</th>';
echo '<th style="border-top:2px solid #000000;" width="4%">Week</th>';
echo '<th style="border-top:2px solid #000000;" width="5%">Date</th>';
echo '<th style="border-top:2px solid #000000;" width="12%">Saturday</th>';
echo '<th style="border-top:2px solid #000000;" width="12%">Sunday</th>';
echo '<th style="border-top:2px solid #000000;" width="12%">Monday</th>';
echo '<th style="border-top:2px solid #000000;" width="12%">Tuesday</th>';
echo '<th style="border-top:2px solid #000000;" width="12%">Wednesday</th>';
echo '<th style="border-top:2px solid #000000;" width="12%">Thursday</th>';
echo '<th style="border-top:2px solid #000000;" width="12%">Friday</th>';
echo '<th style="border-top:2px solid #000000;" width="4%">Hours</th>';
echo '</tr>';
echo '</thead>';
echo '<tbody>';

if ($intWeeksInRota > 0) {
  for ($intWeek = 1; $intWeek <= $intWeeksInRota; $intWeek++) {
    $bbcrotaweek = addweeks($intBBCStartWeek, ($intWeek-1));
    
    if ($intWeekInRota == $intWeek) {
      echo '<tr style="background-color:#99FFFF;">';
    }
    else {
      echo '<tr>';
    }
    echo '<td class="rotatabledroppable">';
    echo $intWeek;
    echo '</td>';
    echo '<td class="rotatabledroppable">';
    echo spinweek($bbcrotaweek); 
    echo '</td>';
    echo '<td class="rotatabledroppable">';
    echo datefromweek($bbcrotaweek, 0);
    echo '</td>';
    
    $dblDuration = 0;
    
    
    for ($intDay = 0; $intDay <= 6; $intDay++) {
      $intDayOfRota = ($intWeek * 7) + $intDay;
            
      if (isset($arrRota[$intWeek][$intDay])) {
	echo '<td id="w'.strval($intWeek).'d'.strval($intDay).'" dayofrota="'.$intDay.'" rotaid="'.$intRotaID.'" weekid="'.$intWeek.'" style="padding:0px;">';
	echo '<table width="100%">';
      
	foreach ($arrRota[$intWeek][$intDay] as $arrRotaRecords) {
	  if (isset($arrRotaRecords['dutyid'])) {
	    $intRotaDutyID = $arrRotaRecords['rotadutyid'];
	    $intDutyID = $arrRotaRecords['dutyid'];
	    $intDutyTypeID = $arrRotaRecords['dutytypeid'];
	    $strDutyName = $arrRotaRecords['dutyname'];
	    $strBackColour = $arrRotaRecords['backcolour'];
	    $strFontColour = $arrRotaRecords['fontcolour'];
	    $strStartDate = $arrRotaRecords['startdate'];
	    $strEndDate = $arrRotaRecords['enddate'];
	    if ($intShowBreaks == 1) {
	      $intDuration = $arrRotaRecords['duration'];
	    }
	    else {
	      $intDuration = $arrRotaRecords['durationexc'];
	    }
	    $thisDuration = round($intDuration/3600, 2);
	    $intAssigned = $arrRotaRecords['isassigned'];
	    $strStartTime = FormatTime($arrRotaRecords['starttime']);
	    $strEndTime = FormatTime($arrRotaRecords['endtime']);
	  }
	  else {
	    $intRotaDutyID = 0;
	    $intDutyID = 0;
	    $intDutyTypeID = 0;
	    $strDutyName = '';
	    $strBackColour = '';
	    $strFontColour = '';
	    $strStartDate = '';
	    $strEndDate = '';
	    $intDuration = 0;
	    $thisDuration = 0;
	    $strStartTime = '';
	    $strEndTime = '';
	  }
	
	  $dblDuration = $dblDuration + $intDuration;
      
	  echo '<tr>';	
	  echo '<td class="rotatabledroppable" id="'.$intRotaDutyID.'" dayofrota="'.$intDay.'" dutyid="'.$intDutyID.'" dutytypeid="'.$intDutyTypeID.'" dayofrota="'.$intDay.'" rotaid="'.$intRotaID.'" weekid="'.$intWeek.'" style="background-color:#'.strval($strBackColour).'"; color:#'.strval($strFontColour).';">';
	  
	  if ($intRotaTab > 0) {
	    echo '<div rotadutyid="'.$intRotaDutyID.'" dutyid="'.$intDutyID.'" rotaid="'.$intRotaID.'" lastmoddate="" style="padding:0px; height:25px;">';
	  }
	  else {
	    echo '<div class="rotaselectedduty-context-menu" rotadutyid="'.$intRotaDutyID.'" dutyid="'.$intDutyID.'" rotaid="'.$intRotaID.'" lastmoddate="" style="padding:0px; height:25px;">';
	  }
	  if ($intShowAll == 1) {
	    if (($strStartDate != '') && ($intDuration > 0)) {
	      echo $strDutyName.'</br>  ('.$strStartDate.' - '.$strEndDate.')';    
	    }
	    else {
	      echo $strDutyName;    
	    }
	  }
	  else if (($strStartDate != '') && ($intDuration > 0)) {
	      echo $strDutyName.'</br>'.$thisDuration.' Hours ('.$strStartTime.' - '.$strEndTime.')';    
	  }
	  else {
	    echo $strDutyName;    
	  }    
	  echo '</div>';
	  echo '</td>'; 
	  echo '</tr>'; 
	}
	echo '</table>'; 
	echo '</td>'; 
      }
      else {
	$intRotaDutyID = 0;
	$intDutyID = 0;
	$intDutyTypeID = 0;
	$strDutyName = '';
	$strBackColour = '';
	$strFontColour = '';
	$strStartDate = '';
	$strEndDate = '';
	$intDuration = 0;
      
	  
	  echo '<td class="rotatabledroppable" id="'.$intRotaDutyID.'" dayofrota="'.$intDay.'" dutyid="'.$intDutyID.'" dutytypeid="'.$intDutyTypeID.'" dayofrota="'.$intDay.'" rotaid="'.$intRotaID.'" weekid="'.$intWeek.'" style="background-color:#'.strval($strBackColour).'"; color:#'.strval($strFontColour).';">';
	  
	  if ($intRotaTab > 0) {
	    echo '<div rotadutyid="'.$intRotaDutyID.'" dutyid="'.$intDutyID.'" rotaid="'.$intRotaID.'" lastmoddate="" style="padding:0px;height:25px;">';
	  }
	  else {
	    echo '<div class="rotaselectedduty-context-menu" rotadutyid="'.$intRotaDutyID.'" dutyid="'.$intDutyID.'" rotaid="'.$intRotaID.'" lastmoddate="" style="padding:0px;height:25px;">';
	  }
	  
	  echo $strDutyName;    
	  
	  echo '</div>';
	  echo '</td>';
      }
      
    }
  
    $dblDuration = round(($dblDuration/3600), 2);
    echo '<td class="rotatabledroppable">';
    if ($intShowAll == 1) {
      echo '&nbsp;';
    }
    else {
      echo $dblDuration;
    }
    echo '</td>';
    echo '</tr>';
  
  }
}

echo '</tbody>';
echo '</table>';
echo '</div>'; 

?>


<script type="text/javascript"> 

$(document).ready(function(){ 
  
    $( "#effectivedate" ).datepicker({
      changeMonth: true,
      changeYear: true,
      showButtonPanel: true,
      dateFormat: "dd/mm/yy"
    });
    
    var showall = $("#ddlViewAll option:selected").attr("value");
    if (showall > 0) {
      $('#effectivedate').hide();
    }
    else {
      $('#effectivedate').show();
    }
    
  });
  
  var tabCookieName = "rotatabs";
  var tabID = ($.cookie(tabCookieName) || 0);
  var rotaid = <?=$intRotaID?>;
  
   
  if (tabID == 0) {
      
    $( "td.rotatabledroppable" ).droppable({
      tolerance: "pointer",
      over: function(event, ui) {
	$(this).addClass('highlighted');
      },
      out: function(event, ui) {
	$(this).removeClass('highlighted');
      },
      drop: function( event, ui ) {
	$(this).removeClass('highlighted');
	var dutyid = ui.draggable.attr("dutyid");
	var dutyname = ui.draggable.attr("dutyname");
	var dutytypeid = ui.draggable.attr("dutytypeid");
	var dutybackcolour = ui.draggable.css("background-color");
	var dutyforecolour = ui.draggable.css("color");
	var dayofrota = $(this).attr("dayofrota");
	var dropdutyid = $(this).attr("dutyid");
	var dropdutytypeid = $(this).attr("dutytypeid");
	var dropisassigned = $(this).attr("isassigned");
	var rotaid = $(this).attr("rotaid");
	var weekid = $(this).attr("weekid");
	var blUpdate = 0;
	var blnoreplace = 0;
	
	var isassigned;
	var istemplate;
	
	switch (dutytypeid) {
	case "1":
	  isassigned = 1;
	  istemplate = 0;
	  break;
	  
	case "2":
	  isassigned = 0;
	  istemplate = 1;
	  break;
	  
	case "3":
	  isassigned = 0;
	  istemplate = 1;            
	  break;
	  
	case "4":
	  isassigned = 1;
	  istemplate = 0;
	  break;
	  
	case "5":
	  isassigned = 1;
	  istemplate = 0;           
	  break;
	}

	if (dropdutyid != 0) {
	  if (confirm ('There is already a Duty on this day.\nWould you like to select the Start and End Date for this Duty ?')) {
	    blUpdate = 1;
	    blreplace = 1;
	  }
	  else {
	    blnoreplace = 1;
	  }
	}
	else {
	  blUpdate = 1;
	}
    if (blUpdate != 0) {
        $.ajax({
                url: "page-includes/rotas/dropduty.php",
                type: "POST",
		        dataType: "json",
                data: {
                    'DutyID': dutyid,
		            'DutyTypeID': dutytypeid,
		            'RotaID': rotaid,
                    'DayOfRota': dayofrota,
                    'WeekID': weekid,
                    'IsAssigned': isassigned,
                    'IsTemplate': istemplate
                },
                success: function(data) {
                    if (data.status == 'success') {
                      ShowRotaDetails(rotaid);
                    }
                    else {
                      customAlert(data.status);
                    }
                },
                error:function(x,e) {
                    if (x.status==0) {
                    customAlert('You are offline!!<br/> Please Check Your Network.');
                    } else if(x.status==404) {
                    customAlert('Requested URL not found.');
                    } else if(x.status==500) {
                    customAlert('Internel Server Error.');
                    } else if(e=='parsererror') {
                    customAlert('Error.<br/>Parsing JSON Request failed.');
                    } else if(e=='timeout'){
                    customAlert('Request Time out.');
                    } else {
                    customAlert('Unknow Error.<br/>'+x.responseText);
                    }
                }
            });
      }
      else if (blnoreplace == 1) {
	//Person doesn't want to replace Duty
      }
      else {
	    customAlert('Please ensure you drop the Duty on a valid Rota Pattern position');
      }
    
    }
    });
  }
  
  
  $(".chosen-select").chosen({no_results_text: "Oops, nothing found!"});
    $(function() {
      $("button")
	.button()
    });


  $(function() {
    $( ".selector" ).selectmenu({
      change: function( event, ui ) {
	var value = $(this).val();
	ShowRotaDetails(value);
      }
    });
    
});

function NewRota() {
    $.ajax({
        type: 'POST',
        url: "page-includes/rotas/edit-rota.php",
        data: {
            "id": 0,
            "task": 0
        },
        success: function (data) {
            $.facebox(data);
        }
    });
}

function EditRota() {
  var id = $("#ddlRotaName option:selected").attr("value");
    $.ajax({
        type: 'POST',
        url: "page-includes/rotas/edit-rota.php",
        data: {
            "id": id,
            "task": 1
        },
        success: function (data) {
            $.facebox(data);
        }
    });
}

function CopyRota() {
  var id = $("#ddlRotaName option:selected").attr("value");
    $.ajax({
        type: 'POST',
        url: "page-includes/rotas/edit-rota.php",
        data: {
            "id": id,
            "task": 2
        },
        success: function (data) {
            $.facebox(data);
        }
    });
}
 
function ShowTemplateView(rotaid, showtemplates) {
  var tabCookieName = "rotashowtemplates";
  $.cookie(tabCookieName, showtemplates, { expires: 1 });
  ShowRotaDetails(rotaid);
}

function ShowAll(rotaid, showall) {
  var tabCookieName = "rotashowall";
  $.cookie(tabCookieName, showall, { expires: 1 });
  if (showall > 0) {
    $('#effectivedate').hide();
  }
  else {
    $('#effectivedate').show();
  }
  ShowRotaDetails(rotaid);
}

function ChangeDate(rotaid, selecteddate) {  
    
  var tabCookieName = "rotapeopleeffdate";
  $.cookie(tabCookieName, selecteddate, { expires: 1 });
  
  ShowRotaDetails(rotaid);
}  

function EditDuty(rotadutyid, rotaid, dutyid) {
  if (rotadutyid > 0) {
      $.ajax({
          type: 'POST',
          url: "page-includes/rotas/edit-duty.php",
          data: {
              "rotadutyid": rotadutyid,
              "rotaid": rotaid,
              "dutyid": dutyid
          },
          success: function (data) {
              $.facebox(data);
          }
      });
  }
}

$(function(){
  $.contextMenu({
    selector: '.rotaselectedduty-context-menu', 
    items: { 
    "edit": {
        name: "Edit Duty",
        icon: "edit",
          // superseeds "global" callback
          callback: function(key, options) {
          var rotadutyid =  options.$trigger.attr("rotadutyid");
          var rotaid =  options.$trigger.attr("rotaid");
          var dutyid =  options.$trigger.attr("dutyid");
          EditDuty(rotadutyid, rotaid, dutyid);
        }
      }, 
    "delete": {
        name: "Delete Duty",
        icon: "delete",
          // superseeds "global" callback
          callback: function(key, options) {
          var dutyid =  options.$trigger.attr("dutyid");
          var lastmoddate = options.$trigger.attr("lastmoddate");
          DeleteRotaDuty(dutyid, lastmoddate);
        }
      },
   }})});
   
   $(function(){
  $.contextMenu({
    selector: '.rotapeople-context-menu', 
    items: { 
    "edit": {
        name: "Edit Duty",
        icon: "edit",
          // superseeds "global" callback
          callback: function(key, options) {
          var rotadutyid =  options.$trigger.attr("rotadutyid");
          var rotaid =  options.$trigger.attr("rotaid");
          var dutyid =  options.$trigger.attr("dutyid");
          EditDuty(rotadutyid, rotaid, dutyid);
        }
      }, 
    "delete": {
        name: "Delete Duty",
        icon: "delete",
          // superseeds "global" callback
          callback: function(key, options) {
          var dutyid =  options.$trigger.attr("dutyid");
          var lastmoddate = options.$trigger.attr("lastmoddate");
          DeleteRotaDuty(dutyid, lastmoddate);
        }
      },
   }})});
  
</script>


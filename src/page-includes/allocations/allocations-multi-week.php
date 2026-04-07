<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set('UTC');
require_once '../../vendor/autoload.php';
include_once '../../function-includes/init.php';
include_once '../../function-includes/genericfunctions.php';
include_once '../../function-includes/allocationsfunctions.php';
include_once '../../function-includes/allocationsfunctionsfiltering.php';
include_once '../../function-includes/skillsfunctions.php';
include_once '../../function-includes/leavefunctions.php';
include_once '../../page-includes/allocations/weekly/service/AllocationService.php';
include_once '../../page-includes/allocations/weekly/service/AllocationViewService.php';
include_once '../../function-includes/common/classCommonDBFunctions.php';
include_once '../../page-includes/allocations/weekly/filters/filters-script.php';
use Symfony\Component\HttpFoundation\Request;
$request = Request::createFromGlobals();

$strUser = isset($_SESSION['user']['user']) && !empty($_SESSION['user']['user']) ?  $_SESSION['user']['user'] : $_COOKIE['editWeeklyUserNetLogin'];
$userId = isset($_SESSION['user']['UserID']) && !empty($_SESSION['user']['UserID']) ? $_SESSION['user']['UserID'] : $_COOKIE['editWeeklyUserId'];
$service = new AllocationService();
$Vservice = new AllocationViewService();
$commonObj = new classCommonDBFunctions();
$isFreelencer =  $commonObj->GetIsFreelencerByNetlogin($strUser);
$schedulingPersonId = GetScheduledPersonIdbyUserId($userId);
$_SESSION['user']["isFreelance"] = !empty($isFreelencer) ? 1 : 0;
$filterName = 'Filters';
$screenName = 'MultiWeek';

if (isset($_REQUEST['teamId'])) {
    $intTeamID = $_REQUEST['teamId'];
} else {
    $intTeamID = GetDefaultSchedulingTeamIdByLogin($userId);
}

if($request->get('type') == ''){
    $getSetFilterId = GetCurrentSetMultiWeekFilter($screenName, $intTeamID);
    if($getSetFilterId > 0){
        echo '<script type="text/javascript">applyViewFilter("'.$screenName.'",'.$getSetFilterId.')</script>';
    }
}

$validDateNo =  strtotime('-7 year', strtotime(date('Y-m-d')));
$validDate= date('jS F Y',$validDateNo);

$filterQuery = '';
if($request->get('queryStr') != ''){
  $filterQuery = " AND " .$request->get('queryStr');
}
$filterQuery2 = $intTeamID;
if($request->get('queryStr2') != ''){
  $filterQuery2 = $request->get('queryStr2');
  preg_match_all('!\d+!', $filterQuery2, $matches);
  $addteam=implode(",",$matches[0]);
  $addteam=$addteam.",".$intTeamID;
  $filterQuery2 = $addteam;
}

$filterQuery3 = '';
if($request->get('queryStr3') != ''){
  $filterQuery3 = $request->get('queryStr3');
}
$filterOrderStr = '';
if($request->get('orderStr') != ''){
  $filterOrderStr = $request->get('orderStr');
}
$selFilterType = '';
if($request->get('selFilterType') != ''){
  $selFilterType = $request->get('selFilterType');
}
$selFilterId = '';
if($request->get('selFilterId') != ''){
  $selFilterId = $request->get('selFilterId');
}
$skillFilterDaily ='';
if ($request->get('skillFilterDaily') != '') {
  $skillFilterDaily = $request->get('skillFilterDaily');
}
$dutyFilterDaily ='';
if ($request->get('dutyFilterDaily') != '') {
  $dutyFilterDaily = $request->get('dutyFilterDaily');
}

echo '<input type="hidden" name="selFilterType" id="selFilterType" value="'.$selFilterType.'">';
echo '<input type="hidden" name="selFilterId" id="selFilterId" value="'.$selFilterId.'">';
// Set a few variable for the cell sizes.....
$intDateHeight = 30;
$intStatusHeight= 10;
$rowheight = 56;
$dutywidth = 75;
$nameswidth = 250;
$topheight = 0;
$intWeeksCount = 4;
$arrDepDefaults = GetTeamDefaults($userId, $intTeamID);
$arrStaffOptions = GetStaffOtionsByTeam($strUser, $intTeamID, $userId);
$arrUser = GetScheduledPersonTeamDetails($schedulingPersonId);
$strUserLogin = $arrUser[$intTeamID]['Login'] ?? '';
if (strtolower($strUserLogin) == strtolower($strUser)) {
  $intThisIsMe = 1;
} else {
  $intThisIsMe = 0;
}
// Restrict View for freelancers....
$intFreelanceMaskDays = $arrStaffOptions[$intTeamID]['FLMaskAfter'];
$strMyStaffNumber = $arrStaffOptions[$intTeamID]['StaffNumber'];
$selSchPersonId = $arrStaffOptions[$intTeamID]['ScheduledPersonID'];

$isShiftleader = 1;
if (($arrStaffOptions[$intTeamID]['isSeniorScheduler'] == 1) || ($arrStaffOptions[$intTeamID]['isScheduler'] == 1) || ($arrStaffOptions[$intTeamID]['isTeamAdmin'] == 1) || ($arrStaffOptions[$intTeamID]['isManager'] == 1)) {
  $isShiftleader = 0;
}

if ($arrStaffOptions[$intTeamID]['isAdmin'] == 1 || $arrStaffOptions[$intTeamID]['isManager'] == 1 || $arrStaffOptions[$intTeamID]['isScheduler'] == 1 || $arrStaffOptions[$intTeamID]['isTeamAdmin'] == 1 ||  $arrStaffOptions[$intTeamID]['isSeniorScheduler']==1  || $arrStaffOptions[$intTeamID]['isShiftLeader'] == 1) {
  $intCanViewComments = 1;
  $intSignInAll = 1;
}
else {
  $intCanViewComments = 0;
  $intSignInAll = 0;
} 

if ($arrStaffOptions[$intTeamID]['isManager'] == 1 || $arrStaffOptions[$intTeamID]['isScheduler'] == 1 || $arrStaffOptions[$intTeamID]['isTeamAdmin'] == 1 ||  $arrStaffOptions[$intTeamID]['isSeniorScheduler']==1) {
  $dteFirstDate = date("Y-m-d", strtotime("-$intAdminViewYears years"));
} else if(($arrStaffOptions[$intTeamID]['isShiftLeader'] == 1 && $intThisIsMe == 1) || ($arrStaffOptions[$intTeamID]['isSchedulingTeamViewer'] == 1 && $intThisIsMe == 1) || ($intThisIsMe == 1)) {
  $dteFirstDate = date("Y-m-d", strtotime("-$intAdminViewYears years"));
}
else {
  $dteFirstDate = date("Y-m-d", strtotime("-$intViewYears years"));
}

$intAllowInBuilding = $arrDepDefaults[$intTeamID]['AllowInBuilding'];
$intSignInDays = $arrDepDefaults[$intTeamID]['SignInDays'];
$intConfirmedDays = $arrDepDefaults[$intTeamID]['ConfirmedDays'];
$intMaskDays = $arrDepDefaults[$intTeamID]['MaskAfter'];
$intMaskType = $arrDepDefaults[$intTeamID]['MaskType'];
$strteamName = $arrDepDefaults[$intTeamID]['Description'];
$intColourWeek = $arrDepDefaults[$intTeamID]['ColourWeek'];
$intWeeklyFilterOption = $arrStaffOptions[$intTeamID]["WeeklyFilterOption"];
$myschdeullingPersonID = $arrStaffOptions[$intTeamID]['ScheduledPersonID'];

if($commonObj->getMultiWeekSeetmgByTeam($intTeamID)!==false) {
  if(!is_null($commonObj->getMultiWeekSeetmgByTeam($intTeamID))) {
  $intWeeksCount = $commonObj->getMultiWeekSeetmgByTeam($intTeamID);
  }else{
    $intWeeksCount =4; 
  }
}else{
  $intWeeksCount =4;
}

if (isset($_REQUEST['week'])) {
  // Passed a week Number?
  $intWeekNumber = $_REQUEST['week'];
}
else {
  if (isset($_SESSION["allocations"]["WeekNumber"])) {
    // Is the session set?
    $intWeekNumber = $_SESSION["allocations"]["WeekNumber"];    
  }
  else {
    $bbcweeknumberArray =  $commonObj->GetWeekNoAndIDayByDateFromTimeDim(date("Y-m-d"));
    $intWeekNumber = $bbcweeknumberArray['ixYearWeek'] ?? 0;
  }
}

$datefromweek =$commonObj->GetWeekStartDateByWeekNoFromTimeDim($intWeekNumber,'ByweeknoOnly',NULL);

$dteStartDate = $datefromweek['dDateTime'];
$dteEndtDate = date('Y-m-d', strtotime($dteStartDate. ' + 4 weeks'));
$intPreviousWeekArray = $commonObj->GetWeekNoAndIDayByDateFromTimeDim(date('Y-m-d', strtotime($dteStartDate. ' - 7 days')));
$intPreviousWeek = $intPreviousWeekArray['ixYearWeek'];
$nextweekinList =$intWeeksCount+1;

$intNextWeekArray = $commonObj->GetWeekNoAndIDayByDateFromTimeDim(date('Y-m-d', strtotime($dteStartDate. ' + '.$nextweekinList.' weeks')));
$intNextWeek = $intNextWeekArray['ixYearWeek'];

$intSchNextWeekArray = $commonObj->GetWeekNoAndIDayByDateFromTimeDim(date('Y-m-d', strtotime($dteStartDate. ' + '.$nextweekinList.' weeks'.'-1 days')));
$intSchNextWeek = $intSchNextWeekArray['ixYearWeek'];

$_SESSION["allocations"]["WeekNumber"] = $intWeekNumber;

$arrHolidays = calculateBankHolidays(date("Y", strtotime($dteStartDate))); 
$arrHiddenDays = ReadHiddenDays($intTeamID, $dteStartDate, $dteEndtDate);

// ################################################################################ Is there a filter set?
$strSkillFilter = ''; 
$strDutyNameFilter = '';
$strPresetFilterFilter = '';
$strSortCodeFilter = '';
$strNameCodeFilter  = '';
$strPresetFilterDesc = '';
$intIsFreelance = $_SESSION['user']["isFreelance"];

if (strpos($arrStaffOptions[$intTeamID]['CurrentFilter'], ',')) {
  // 10 and greater are across weeks and days views.....
  // 0 means a preset filter  str set later
  // 11 means a skills filter
  // 12 means Duty Filter
  // 13 Means Name/Sort Code Filter
  // 10 Personal Filter
  $arrCurrentFilter = explode(",", $arrStaffOptions[$intTeamID]['CurrentFilter']);
  switch ($arrCurrentFilter[0]) {
    case 11:
      $strSkillFilter = GetSkillNameFromID($arrCurrentFilter[1]); 
      break;
    case 12:
      $strDutyNameFilter = $arrCurrentFilter[1]; 
      break; 
    case 13:
      $strSortCodeFilter = $arrCurrentFilter[1]; 
    break;
    case 14:
      $strNameCodeFilter = $arrCurrentFilter[1]; 
    break;      
    case 10:
      // Preset filter
      $strPresetFilterDesc = GetGroupNameFromID($arrCurrentFilter[1]); 
      break;
  }
}
else {
  $arrCurrentFilter = array(-1, 0);
}
$intSkillsCount = CountJobSkillsInDepartment($intTeamID);
$arrFilters = GetDutyFiltersByDepartment($intTeamID);
// ################################################################################ END Is there a filter set?
$intTeamIDs = $intTeamID;
// We need to get the sort order for the filter
if ($arrCurrentFilter[0] != 0) {
  $intSortOrder = 0;
}
else {
  $intSortOrder = $arrFilters[0][$arrCurrentFilter[1]]['SortOrder'];
  if (isset($arrFilters[0][$arrCurrentFilter[1]]['ExtraDepartments'])) {
    $intTeamIDs = implode(',', $arrFilters[0][$arrCurrentFilter[1]]['ExtraDepartments']);
    $intTeamIDs = $intTeamIDs.','.$intTeamID;
  }   
}
    $weekstatus = $Vservice->checkWeekPublishStatus($intTeamID,$intWeekNumber);
    if($weekstatus > 0) {
        $intIgnoreRota=1;//Check Week here
    }else{
        $intIgnoreRota=0;//Check Week here
    }
$arrAllocations = ReadMultiWeekAllocations($intWeekNumber, $intNextWeek, $intTeamIDs, $intConfirmedDays, $intMaskDays, $intMaskType, $intCanViewComments, $intIgnoreRota, $intSortOrder, $intFreelanceMaskDays, $intIsFreelance, $strMyStaffNumber,$intColourWeek,$filterQuery,$filterQuery2,$filterQuery3,$filterOrderStr,$selSchPersonId='', $isShiftleader,0, 0,0,$skillFilterDaily,$dutyFilterDaily); 

  if ($arrCurrentFilter[0] != -1) {
    // index zero:
    // 0 means a preset filter
    // 11 means a skills filter
    // 2 means Duty Filter
    // 3 Means Name/Sort Code Filter
    // 10 Personal Filter
    $arrAllocations = ApplyFilter ($arrAllocations, $arrCurrentFilter, $arrFilters, $intWeekNumber, $intTeamID, $intWeeklyFilterOption);
  }
$arredp = readedp($dteStartDate, $dteEndtDate);

$intTeamDetails = getSchedulingTeamDetails($intTeamID);

// When do we restrict the text from?
$maskfrom = date("Y-m-d", strtotime("+".$intMaskDays." days"));

// First the header
echo '<table class="tablegreysmallnoborder" width="100%">';
//echo '<table border="1" width="100%">';
echo '<tr height="38px">';
echo '<td class="medtextbold handcursor" valign="center" nowrap="nowrap"><span onclick=\'javascript:ShowAllocationsMulti('.$intTeamID.',"'.$intPreviousWeek.'")\';>&nbsp;&lt;&lt; Week '.spinweek($intPreviousWeek).'</span></td>';
echo '<td class="medtextbold handcursor" valign="center" nowrap="nowrap" align="right"><span onclick=\'javascript:ShowAllocationsMulti('.$intTeamID.',"'.$intNextWeek.'")\';>Week '.spinweek($intNextWeek).'&nbsp;&gt;&gt;</span></td>';

echo '<td class="lightcell medtextbold" align="right">Choose Date</td>';
echo '<td class="lightcell medtextbold handcursor" align="center"><input type="hidden" id="multidatepicker"></td>';
echo '<td align="center" class="medtextbold">';
echo '</td>';

// #################################################################################### Filters here   
  echo '<td valign="top" class="multiweekFiltertd">';
  echo '<select name="teamId" id="teamId" onchange="allocationViewByTeam(this.value,'.$intNextWeek.')" class="chosen-select">';
  echo '<option value="" selected>Select a Team</option>';
      if(!empty($service->getUserTeamsData())) { 
          foreach($service->getUserTeamsData() as $teamIdKey => $teamdata) {
            if((strtolower($teamdata['schedulingTeamName']) != 'freelancers') && (strtolower($teamdata['schedulingTeamName']) != 'other bbc') && (strtolower($teamdata['schedulingTeamName']) != 'archive') )  {
              if($request->get("teamId") == $teamIdKey) {
                  echo '<option value="'.$teamIdKey.'" selected="selected">'.$teamdata["schedulingTeamName"].'</option>';
              } else {
                  echo '<option value="'.$teamIdKey.'">'.$teamdata["schedulingTeamName"].'</option>';
              }
            }
          }
      } else {
          echo '<option value="">No Team Assigned</option>';
      }
  echo '</select>';
        echo '<div class="multiweekfilter">';
        include(__DIR__ . '/../../components/filters/filters.php');
        echo '</div>';
    
        echo '</div>'; 
    echo '</td>';
// #################################################################################### END Filters

echo '<td class="lightcell medtextbold" align="right">';
echo 'Currently showing '.($intWeeksCount + 1).' Weeks';
echo '</td>';
echo '<td class="lightcell medtextbold handcursor" align="right">';
echo '<img border="0" src="images/up.png" width="15px" height="15px"';
if ($intWeeksCount <= 20) {
  echo ' onclick="javascript:ChangeWeeks(1)"';
}
echo '></td>';
echo '<td class="lightcell medtextbold handcursor">';
echo '<img border="0" src="images/down.png" width="15px" height="15px"';
if ($intWeeksCount > 1) {
  echo ' onclick="javascript:ChangeWeeks(-1)"';
}
echo '></td>';
echo '<td align="center" valign="top">';
  switch ($arrCurrentFilter[0]) {
    case 0:
      echo '<br><font color="#990000">Filtering by Preset \''.$strPresetFilterFilter.'\'.</font>';
      break;
    case 11:
      echo '<br><font color="#990000">Filtering by skill \''.$strSkillFilter.'\'.</font>';    
      break;
    case 12:
      echo '<br><font color="#990000">Filtering duties by Name \''.$strDutyNameFilter.'\'.</font>';    
      break;
    case 13:
      echo '<br><font color="#990000">Filtering Staff by Sort Code \''.$strSortCodeFilter.'\'.</font>';    
      break;
    case 14:
      echo '<br><font color="#990000">Filtering Staff by Name \''.$strNameCodeFilter.'\'.</font>';    
      break;  
    case 10:
      echo '<br><font color="#990000">You are Filtering by your Group \''.$strPresetFilterDesc.'\'</font>';
      break;
  } 
echo '</td>';
  // Clear Filter here
  if ($arrCurrentFilter[0] != -1) {
    echo '<td valign="middle" align="right">';  
    echo '<br>Clear Filter';
    echo '</td>'; 
    echo '<td valign="middle">'; 
    echo '<br>&nbsp;&nbsp;<img class="handcursor" onclick="javascript:SetFilter(-1, 0, '.$intTeamID.', 2);" border="0" src="../images/red_cross.png" width="12px" height="12px">';  
    echo '</td>';
  } 
  else {
    echo '<td></td>';      
  }
echo '</tr>';
echo '</table>';

// End the header

//have we any allocations to show?
if (isset($arrAllocations) && !empty($arrAllocations)) {
  // The holder 
  echo '<div style="position: relative">';
  // The top Left Corner
  echo '<div style="position: absolute; width:'.($nameswidth - 4).'px; height:'.($intDateHeight * 2 + $intStatusHeight).'px; left:0px; top:0px" id="fixed"  class="dotw">';
  echo 'Weeks: '.spinweek($intWeekNumber).' to '.spinweek($intSchNextWeek);
  echo '</div>';
  // END the holder

  // The weeks holder
  echo '<div style="overflow: hidden; position: absolute; width:900px; height:'.($intDateHeight * 2 + $intStatusHeight).'px; left:'.$nameswidth.'px; top:0px" id="multiweektop">';
  for ($i = 0; $i <= $intWeeksCount; $i++) {
    $WeekNumber = addweeks($intWeekNumber, $i);
    echo '<div class="dotwcentre handcursor" style="overflow: hidden; position: absolute; width:'.($dutywidth * 7).'px; height:'.($intDateHeight -1).'px; left:'.($dutywidth * 7 * $i).'px; top:0px" onclick=\'javascript:ShowAllocations('.$intTeamID.', "'.$WeekNumber.'")\';>';
    echo spinweek($WeekNumber);
    echo '</div>';
    // The days of the week....
    for ($ii = 0; $ii <=6; $ii++) {
      $addeddays = ($i * 7) + $ii;
      $strCurrDate = date("Y-m-d", strtotime("+".$addeddays." days", strtotime($dteStartDate)));
      if (isset($arrHolidays[$strCurrDate])) {
        echo '<div title="'.$arrHolidays[$strCurrDate].'" style="width:'.$dutywidth.'px; position:absolute; left:'.($addeddays * $dutywidth).'px; top:'.$intDateHeight.'px; height:'.($intDateHeight - 1).'px" class="dotw handcursor date-comment" data-date-comment-date="' . $strCurrDate . '" data-date-comment-team-id="' . $intTeamID . '" onclick=\'javascript:ShowDailyAllocations('.$intTeamID.', "'.$strCurrDate.'")\';>';
      } else {
        echo '<div style="width:'.$dutywidth.'px; position:absolute; left:'.($addeddays * $dutywidth).'px; top:'.$intDateHeight.'px; height:'.($intDateHeight - 1).'px" class="dotw handcursor date-comment" data-date-comment-date="' . $strCurrDate . '" data-date-comment-team-id="' . $intTeamID . '" onclick=\'javascript:ShowDailyAllocations('.$intTeamID.', "'.$strCurrDate.'")\';>';
      }
      echo $invdowMap[$ii];
      if (isset($arrHolidays[$strCurrDate])) {
        echo " *";
      }
      echo '<br>'.spindate($strCurrDate);
      echo '<span class="date-commment-info-icon" style="cursor: pointer; float:right;position: absolute; padding: 5px; top: 8px; right: -4px;"></span>';  
      echo '</div>';
     
            $strStatusClass = GetDayStatus($strCurrDate, $intCanViewComments, $intMaskDays, @$arrHiddenDays[$intTeamID]);
            echo '<div pageid="2" date="' . $strCurrDate . '" team="' . $intTeamID . '" style="width:' . $dutywidth . 'px; position:absolute; left:' . ($addeddays * $dutywidth) . 'px; top:' . ($intDateHeight * 2) . 'px; height:' . $intStatusHeight . 'px" class="' . $strStatusClass . ' handcursor" onclick=\'javascript:ShowDailyAllocations(' . $intTeamID . ', "' . $strCurrDate . '")\';>';
            echo '</div>';
        
    }
  }
  echo '</div>';
  // END the days of the week....

// ################################################################################## The names down the left side
  echo '<div style="overflow: scroll; position: absolute; width:'.$nameswidth.'px; height:400px; left:0px; top:'.($intDateHeight * 2 + $intStatusHeight).'px" class="whitebackground" id="multiweeknames">';
    $counter = 0;
    foreach ($arrAllocations as $sn => $value) { 
      $TextColour = $value["StaffTextColour"];
      $BackColour = $value["StaffBackColour"];
      echo '<div class="names handcursor" style="position: absolute; width:100%; height:'.($rowheight - 1).'px; left:0px; top:'.($counter * $rowheight).'px;background-color:'.$BackColour.'" onclick=\'javascript:ShowRota("'.$dteStartDate.'","'.$sn.'",'.$intTeamID.')\';>';
      if(isset($value["FullName"]))echo '<b><font color="'.$TextColour.'">'.$value["FullName"];
      echo '</b><br>';
      if(isset($value["SortCode"]))echo $value["SortCode"];
      echo '</font></div>';
      $counter++;
    }
  echo '</div>';
// ############################################################################### End the names

// The Duties
// The duties in the div
echo '<div style="overflow: scroll; position: absolute; width:900px; height:400px; left:'.$nameswidth.'px; top:'.($intDateHeight * 2 + $intStatusHeight).'px" id="multiweekduties" class="whitebackground">';
$counter = 0;

foreach ($arrAllocations as $sn => $value) {
  for ($wc = 0; $wc <= $intWeeksCount; $wc++) {
    $WeekNumber = addweeks($intWeekNumber, $wc);
    $weekleftoffset = $wc * $dutywidth * 7;
    for ($i = 0; $i <= 6; $i++) {
      $currdate = datefromweek($WeekNumber, $i);
      $strMaskClass = GetDayStatus($currdate, $intCanViewComments, $intMaskDays,isset($arrHiddenDays[$intTeamID])?$arrHiddenDays[$intTeamID]:'');
      $backColor  ='';
      $fontColor ='';
      $fontStyle = ''; 
      $jobs = [];
      if (isset($arrHiddenDays[$intTeamID][$currdate]) && $intCanViewComments == 0 || $dteFirstDate > $currdate) {
        echo '<div style="width:'.($dutywidth - 1).'px; position:absolute; left:'.($weekleftoffset + ($i * $dutywidth)).'px; top:'.($counter * $rowheight).'px; height:'.($rowheight - 1).'px" class="DutyCellNotWorking handcursor">';
         echo '';
         echo '</div>';
      }
      else {
       // may not have an entry here.....
        if (isset($value[$WeekNumber][$i])) {
          if ($intColourWeek == 1) {
              if (is_array($value[$WeekNumber][$i]["Duty"])) {
                if (sizeof($value[$WeekNumber][$i]["Duty"])>1) { 
                  $dutyKeys =array_keys($value[$WeekNumber][$i]["Duty"]);
                  sort($dutyKeys);
                  $backColor  =$value[$WeekNumber][$i]["Duty"][$dutyKeys[0]]["BackColour"];
                  $fontColor =$value[$WeekNumber][$i]["Duty"][$dutyKeys[0]]["FontColour"];
                  $fontStyle = getFontStyle($value[$WeekNumber][$i]["Duty"][$dutyKeys[0]]['display_priority'] ?? 0,
                      $intTeamDetails['colourWeek'],
                      $intTeamID,
                      $value[$WeekNumber][$i]["Duty"][$dutyKeys[0]]['TeamID'],
                      $value[$WeekNumber][$i]["Duty"][$dutyKeys[0]]['LeaveType'] ?? $value[$WeekNumber][$i]["Duty"][$dutyKeys[0]]['Duty'],
                      $value[$WeekNumber][$i]["Duty"][$dutyKeys[0]]
                  );
                  $CellClass = $value[$WeekNumber][$i]["Duty"][$dutyKeys[0]]["CellClass"];
                  $Dutyid = $value[$WeekNumber][$i]["Duty"][$dutyKeys[0]]["Dutyid"];
                  $jobs = $value[$WeekNumber][$i]["Duty"][$dutyKeys[0]]["Jobs"] ?? [];
                  if ($value[$WeekNumber][$i]["Duty"][$dutyKeys[0]]["Dutycomments"] != 0) {
                    $hascomments = 1;
                  }
                  if ($intCanViewComments == 1 && $value[$WeekNumber][$i]["Duty"][$dutyKeys[0]]["personcomments"] != 0) {
                    $hascomments = 1;
                  }
                } else {
                    foreach ($value[$WeekNumber][$i]["Duty"] as $dutyData) {
                      $backColor  = $dutyData["BackColour"]; 
                      $fontColor  = $dutyData["FontColour"];
                      $fontStyle = getFontStyle($dutyData['display_priority'] ?? 0,
                          $intTeamDetails['colourWeek'],
                          $intTeamID,
                          $dutyData['TeamID'],
                          $dutyData['LeaveType'] ?? $dutyData['Duty'],
                          $dutyData
                      );
                      $CellClass = $dutyData["CellClass"];
                      $Dutyid = $dutyData["Dutyid"];
                      $hascomments = $dutyData["personcomments"];
                      $jobs = $dutyData["Jobs"] ?? [];
                    }
                  }
              } else {
                  $CellClass = isset($value[$intWeekNumber][$i]["Duty"][0]["CellClass"])?$value[$intWeekNumber][$i]["Duty"][0]["CellClass"]:'';
                  $backColor = $value[$WeekNumber][$i]["BackColour"];
                  $fontColor = $value[$WeekNumber][$i]["FontColour"];
              }
              echo '<div style="background-color:'.$backColor.'; width:'.($dutywidth - 1).'px; position:absolute; left:'.($weekleftoffset + ($i * $dutywidth)).'px; top:'.($counter * $rowheight).'px; height:'.($rowheight - 1).'px" class="'.$CellClass.' handcursor">';
              echo '<font color="'. $fontColor.'" style="' . $fontStyle . '">';
            }
            else {
              if (is_array($value[$WeekNumber][$i]["Duty"])) {
                if (sizeof($value[$WeekNumber][$i]["Duty"])>1) { 
                  $dutyKeys =array_keys($value[$WeekNumber][$i]["Duty"]);
                  sort($dutyKeys);
                  if($value[$WeekNumber][$i]["Duty"][$dutyKeys[0]]["Duration"]>0) {
                    $CellClass = 'DutyCellWorking';
                  } else {
                    $CellClass = 'DutyCellNotWorking';   
                  }
                  $backColor = $value[$WeekNumber][$i]["Duty"][$dutyKeys[0]]["BackColour"];
                  $fontColor = $value[$WeekNumber][$i]["Duty"][$dutyKeys[0]]["FontColour"];
                  $fontStyle = getFontStyle($value[$WeekNumber][$i]["Duty"][$dutyKeys[0]]['display_priority'] ?? 0,
                      $intTeamDetails['colourWeek'],
                      $intTeamID,
                      $value[$WeekNumber][$i]["Duty"][$dutyKeys[0]]['TeamID'],
                      $value[$WeekNumber][$i]["Duty"][$dutyKeys[0]]['LeaveType'] ?? $value[$WeekNumber][$i]["Duty"][$dutyKeys[0]]['Duty'],
                      $value[$WeekNumber][$i]["Duty"][$dutyKeys[0]]
                  );
                  $Dutyid = $value[$WeekNumber][$i]["Duty"][$dutyKeys[0]]["Dutyid"];
                  $jobs = $value[$WeekNumber][$i]["Duty"][$dutyKeys[0]]["Jobs"] ?? [];
                  if ($value[$WeekNumber][$i]["Duty"][$dutyKeys[0]]["Dutycomments"] != 0) {
                    $hascomments = 1;
                  }
                  if ($intCanViewComments == 1 && $value[$WeekNumber][$i]["Duty"][$dutyKeys[0]]["personcomments"] != 0) {
                    $hascomments = 1;
                  }
                } else {
                    foreach ($value[$WeekNumber][$i]["Duty"] as $dutyData) {
                      if($dutyData["Duration"]>0) {
                        $CellClass = 'DutyCellWorking';
                      } else {
                        $CellClass = 'DutyCellNotWorking';
                      }
                      $backColor = $dutyData["BackColour"];
                      $fontColor = $dutyData["FontColour"];
                      $fontStyle = getFontStyle($dutyData['display_priority'] ?? 0,
                          $intTeamDetails['colourWeek'],
                          $intTeamID,
                          $dutyData['TeamID'],
                          $dutyData['LeaveType'] ?? $dutyData['Duty'],
                          $dutyData
                      );
                      $Dutyid = $dutyData["Dutyid"];
                      $hascomments = $dutyData["personcomments"];
                      $jobs = $dutyData["Jobs"] ?? [];
                    }
                  }
              } else {
                $CellClass = isset($value[$WeekNumber][$i]['Duty'][0]["CellClass"])?$value[$WeekNumber][$i]['Duty'][0]["CellClass"]:'';
                $backColor = $value[$WeekNumber][$i]["BackColour"];
                $fontColor = $value[$WeekNumber][$i]["FontColour"];
              }
              echo '<div style="background-color:'.$backColor.'; width:'.($dutywidth - 1).'px; position:absolute; left:'.($weekleftoffset + ($i * $dutywidth)).'px; top:'.($counter * $rowheight).'px; height:'.($rowheight - 1).'px" class="'.$CellClass.' handcursor">';
              echo '<font color="'.$fontColor.'" style="' . $fontStyle . '">';
            }

// If Rota Duties
if(is_array($value[$WeekNumber][$i]["Duty"])) {
  if(sizeof($value[$WeekNumber][$i]["Duty"])>1) {
      foreach($value[$WeekNumber][$i]["Duty"] as $key=>$DutyData) {
        if($key==0) {
          if(($DutyData["display_priority"] == 2) && ($strMaskClass == 'daynotfixed' || $strMaskClass == 'daynotfixed allocations-hideday-menu')) {
            if((strtolower($DutyData['LeaveType']) == 'leave' || strtolower($DutyData['LeaveType']) == 'off leave')) {
              echo '<font ><b>'.$DutyData['LeaveType'].'</b></font><br> ' . (!empty($DutyData['Duty']) ? '<font style="color:' . ($intTeamDetails['colourWeek'] == 0 && $DutyData['display_priority'] == 2  ? 'blueviolet' : ($intTeamDetails['colourWeek'] == 1 ? $fontColor : '')) . '">Was: '. $DutyData['Duty'] . '</font>' : '');
            } else {
              if($DutyData['IsPublished'] == 0){
                echo '<i>'.$DutyData['Duty'].'</i>';
              } else {
                echo $DutyData['Duty'];
              }
            }
          } else if((strtolower($DutyData['LeaveType']) == 'leave' || strtolower($DutyData['LeaveType']) == 'off leave')) {
            echo '<font ><b>'.$DutyData['LeaveType'].'</b></font><br> ' . (!empty($DutyData['Duty']) ? '<font style="color:' . ($intTeamDetails['colourWeek'] == 0 && $DutyData['display_priority'] == 2  ? 'blueviolet' : ($intTeamDetails['colourWeek'] == 1 ? $fontColor : '')) . '">Was: '. $DutyData['Duty'] . '</font>' : '');
          } else {
            if($DutyData['IsPublished'] == 0){
              echo '<i>'.$DutyData['Duty'].'</i>';
            } else {
              echo $DutyData['Duty'];
            }
          }
          
          if ($DutyData['IsTemplate'] != 0 && $DutyData['Duration'] > 0 && $DutyData['isEditable']==1) {
            $intendHour = number_format((float)($DutyData['Duration'] / 3600), 2, '.', '');
            if($DutyData['Duty']!='U') {
              echo "<br>".$intendHour ." Hours";
            }
          } else {
              if((strtolower($DutyData["Duty"])!='sick') && (strtolower($DutyData["Duty"])!='u-sick') && (strtolower($DutyData["Duty"])!='-sick')){
                  if(($DutyData["StartTime"] < $DutyData["EndTime"])|| ($DutyData["StartTime"] > $DutyData["EndTime"]) && is_null($DutyData['LeaveType'])) {
                    echo "<br>".$DutyData["StartTime"].'-'.$DutyData["EndTime"];
                    if (($DutyData['pdlStartTime'] != 0) || ($DutyData['pdlEndTime'] != 0)) {
                      $pdlStartTime = (int) $DutyData["pdlStartTime"];
                      $pdlEndTime = (int) $DutyData['pdlEndTime'];
                      if ($pdlStartTime > $pdlEndTime) {
                          $pdlEndTime = (86400 + $pdlEndTime);
                      }
                      $pdlTitle = 'PDL: ' . $service->convertSecondsIntoTime($pdlStartTime, ':', 'No') . '-' . $service->convertSecondsIntoTime($pdlEndTime, ':', 'No') . ' | ' . $service->convertSecondsIntoTime(($pdlEndTime - $pdlStartTime), '.', 'Yes');
                      echo '<br><span style="color:#109146;">[L]</span>';
                    }
                  } else {
                      if ($DutyData['Duration'] > 0 && is_null($DutyData['LeaveType'])) {
                          $intendHour = number_format((float)($DutyData['Duration'] / 3600), 2, '.', '');
                          echo "<br>".$intendHour ." Hours";
                      }
                  }
              }
            // Only Do SignIn if there is a start 
            if(($intSignInDays > 0) && ($DutyData["StartTime"] !='00:00') && $currdate >= date("Y-m-d") && (strtotime($currdate) <= strtotime("+".$intSignInDays." days", strtotime(date("Y-m-d")))) && strtoupper($DutyData["Duty"])!='U' && ($DutyData["Duty"] != "") && (strtoupper($DutyData["Duty"])!='ABSENT' && strtoupper($DutyData["Duty"])!='LEAVE' && strtoupper($DutyData["Duty"]!='SICK')) && ($DutyData["isEditable"]==1) && ($DutyData["display_priority"] == 1)) {
              $js = '';
              
              if (!isset($DutyData["signin"])) {
                $img = 'red_cross.png';
                $action = 1;
              } else {
                  switch ($DutyData["signin"]) {
                    case 1:
                        if ($DutyData["inbuilding"] == 1) {
                            // Signed in OK
                            $img = 'blue_tick.png';
                            $action = 0;
                        }
                        else {
                            // Signed in OK
                            $img = 'green_tick.png';
                            $action = 0;
                        }
                        break;
                    // Signed in NOT OK
                    case 2:
                        $img = 'messagebox_warning.png';
                        $action = 1;
                        break;
                    default:
                          // Not signed in
                          //$flashit = '';
                          $img = 'red_cross.png';
                          $action = 1;
                          break;
                  } //Switch End
                  if ($currdate == date("Y-m-d") && $intAllowInBuilding == 1) {
                    if ($intSignInAll == 1) {
                      $js = ' onclick=\'javascript:MultiWeekSignInToDay("'.$currdate.'",'.$action.',"'.$sn.'" , '.$intTeamID.', "'.$DutyData["Dutyid"].'")\';';
                    } else {
                      if($myschdeullingPersonID == $value["SchedulingPersonID"])  {
                        $js = ' onclick=\'javascript:MultiWeekSignInToDay("'.$currdate.'",'.$action.',"'.$sn.'" , '.$intTeamID.', "'.$DutyData["Dutyid"].'")\';';
                      } else {
                        $js = '';
                      }
                    }
                  } 
                  else {
                    if ($intSignInAll == 1) {
                      $js = ' onclick=\'javascript:MultiWeekSignInDay("'.$currdate.'",'.$action.',"'.$sn.'" , '.$intTeamID.', "'.$DutyData["Dutyid"].'")\';';
                    }
                    else {
                      if($myschdeullingPersonID == $DutyData["SchedulingPersonID"])  {
                        $js = ' onclick=\'javascript:MultiWeekSignInDay("'.$currdate.'",'.$action.',"'.$sn.'" , '.$intTeamID.', "'.$DutyData["Dutyid"].'")\';';
                      }
                      else {
                        $js = '';
                      }
                    }
                  } //For Other Dates
              } //Else Close when Sign is set
              
              echo '<div dutyId = "'.$DutyData["Dutyid"].'" date="'.$currdate.'" ScheduledPerson="'.$sn.'" teamid="'.$intTeamID.'"  class="handcursor signedtip WeekDutyCellTopRight" '.$js.'>';
              echo '<img src="images/'.$img.'" border="0" height="12px" width="12px">';
              echo '</div>';
          } //Conditinal check for Is Editable Entry only
        }//Else Close if Check for template Type
      } //Only one Entry Display Check
    } //Foreach End
  } else {
      foreach($value[$WeekNumber][$i]["Duty"] as $DutyData) {
        if(($DutyData["display_priority"] == 2) && ($strMaskClass == 'daynotfixed' || $strMaskClass == 'daynotfixed allocations-hideday-menu')) {
          if((strtolower($DutyData['LeaveType']) == 'leave' || strtolower($DutyData['LeaveType']) == 'off leave')) {
            echo '<font ><b>'.$DutyData['LeaveType'].'</b></font><br> ' . (!empty($DutyData['Duty']) ? '<font style="color:' . ($intTeamDetails['colourWeek'] == 0 && $DutyData['display_priority'] == 2  ? 'blueviolet' : ($intTeamDetails['colourWeek'] == 1 ? $fontColor : '')) . '">Was: '. $DutyData['Duty'] . '</font>' : '');
          } else {
            if($DutyData['IsPublished'] == 0){
              echo '<i>'.$DutyData['Duty'].'</i>';
            } else {
              echo $DutyData['Duty'];
            }
          }          
        } else if((strtolower($DutyData['LeaveType']) == 'leave' || strtolower($DutyData['LeaveType']) == 'off leave')) {
          echo '<font ><b>'.$DutyData['LeaveType'].'</b></font><br> ' . (!empty($DutyData['Duty']) ? '<font style="color:' . ($intTeamDetails['colourWeek'] == 0 && $DutyData['display_priority'] == 2  ? 'blueviolet' : ($intTeamDetails['colourWeek'] == 1 ? $fontColor : '')) . '">Was: '. $DutyData['Duty'] . '</font>' : '');
        } else {
          if($DutyData['IsPublished'] == 0){
            echo '<i>'.$DutyData['Duty'].'</i>';
          } else {
            echo $DutyData['Duty'];
          }
        }
        
        if($DutyData['IsTemplate'] != 0 && $DutyData['Duration']>0 && $DutyData['isEditable']==1) {
            $intendHour = number_format((float)($DutyData['Duration'] / 3600), 2, '.', '');
            if($DutyData['Duty']!='U') {
            echo "<br>".$intendHour ." Hours";
            }
        } else {
            if((strtolower($DutyData["Duty"])!='sick') && (strtolower($DutyData["Duty"])!='u-sick') && (strtolower($DutyData["Duty"])!='-sick')){
                if(($DutyData["StartTime"] < $DutyData["EndTime"])|| ($DutyData["StartTime"] > $DutyData["EndTime"]) && is_null($DutyData['LeaveType'])) {
                  echo "<br>". '<font style="color:' . ($intTeamDetails['colourWeek'] == 0 && $DutyData['display_priority'] == 2  ? 'blueviolet' : ($intTeamDetails['colourWeek'] == 1 ? $fontColor : '')) . ';">' . $DutyData["StartTime"].'-'.$DutyData["EndTime"] . '</font>';
                  if (($DutyData['pdlStartTime'] != 0) || ($DutyData['pdlEndTime'] != 0)) {
                    $pdlStartTime = (int) $DutyData["pdlStartTime"];
                    $pdlEndTime = (int) $DutyData['pdlEndTime'];
                    if ($pdlStartTime > $pdlEndTime) {
                        $pdlEndTime = (86400 + $pdlEndTime);
                    }
                    $pdlTitle = 'PDL: ' . $service->convertSecondsIntoTime($pdlStartTime, ':', 'No') . '-' . $service->convertSecondsIntoTime($pdlEndTime, ':', 'No') . ' | ' . $service->convertSecondsIntoTime(($pdlEndTime - $pdlStartTime), '.', 'Yes');
                    echo '<br><span style="color:#109146;" title="'.$pdlTitle.'">[L]</span>';
                  }
                } else {
                    if ($DutyData['Duration'] > 0 && is_null($DutyData['LeaveType'])) {
                        $intendHour = number_format((float)($DutyData['Duration'] / 3600), 2, '.', '');
                        echo "<br>".$intendHour ." Hours";
                    }
                }
            }

          //# Only Do SignIn if there is a start
          if (($intSignInDays > 0) && ($DutyData["StartTime"] !='00:00') && $currdate >= date("Y-m-d") && (strtotime($currdate) <= strtotime("+".$intSignInDays." days", strtotime(date("Y-m-d")))) && strtoupper($DutyData["Duty"])!='U' && !empty($DutyData["Duty"]) &&(strtoupper($DutyData["Duty"])!='ABSENT' && strtoupper($DutyData["Duty"])!='LEAVE' && strtoupper($DutyData["Duty"]!='SICK')) && ($DutyData["isEditable"]==1) && ($DutyData["display_priority"] == 1)) {
            $js = '';

            if (!isset($DutyData["signin"])) {
                $img = 'red_cross.png';
                $action = 1;
            } 
            else {
                switch ($DutyData["signin"]) {
                    case 1:
                        if ($DutyData["inbuilding"] == 1) {
                        // Signed in OK
                        $img = 'blue_tick.png';
                        $action = 0;
                        } else {
                            // Signed in OK
                            $img = 'green_tick.png';
                            $action = 0;
                        }
                    break;
                    // Signed in NOT OK
                    case 2:
                        $img = 'messagebox_warning.png';
                        $action = 1;
                    break;
                    default:
                        // Not signed in           
                        $img = 'red_cross.png';
                        $action = 1;
                    break;
                }//Switch Close
                if ($currdate == date("Y-m-d") && $intAllowInBuilding == 1) {
                    if ($intSignInAll == 1) {
                        $js = ' onclick=\'javascript:MultiWeekSignInToDay("'.$currdate.'",'.$action.',"'.$sn.'" , '.$intTeamID.', "'.$DutyData["Dutyid"].'")\';';
                    } else {
                        if ($myschdeullingPersonID == $value["SchedulingPersonID"]) {
                            $js = ' onclick=\'javascript:MultiWeekSignInToDay("'.$currdate.'",'.$action.',"'.$sn.'" , '.$intTeamID.', "'.$DutyData["Dutyid"].'")\';';
                            } else {
                                $js = '';
                            }
                    }
                } else {
                    if ($intSignInAll == 1) {
                        $js = ' onclick=\'javascript:MultiWeekSignInDay("'.$currdate.'",'.$action.',"'.$sn.'" , '.$intTeamID.', "'.$DutyData["Dutyid"].'")\';';
                    } else {
                        if($myschdeullingPersonID == $value["SchedulingPersonID"]) {
                            $js = ' onclick=\'javascript:MultiWeekSignInDay("'.$currdate.'",'.$action.',"'.$sn.'" , '.$intTeamID.', "'.$DutyData["Dutyid"].'")\';';
                        } else {
                            $js = '';
                        }
                    }
                }
            } //When isset is set
            echo '<div dutyId = "'.$DutyData["Dutyid"].'" date="'.$currdate.'" ScheduledPerson="'.$sn.'" teamid="'.$intTeamID.'"  class="handcursor signedtip WeekDutyCellTopRight" '.$js.'>';
            echo '<img src="images/'.$img.'" border="0" height="12px" width="12px">';
            echo '</div>';
        } //Check close of Sign days condition
      }
    }
  }
} else {
            echo  str_replace('--', '-', $value[$WeekNumber][$i]["Duty"]);
      }
            echo '</font>';
            if(is_array($jobs) && count($jobs) > 0 && $arrDepDefaults[$intTeamID]['HasJobsInWeeklyView'] == 1) {
                $jobData = [];
                foreach($jobs as $job) {
                    if(($job['JobBackColour'] == '#ffffff' && $job['JobFontColour'] == '#000000') ||
                    ($job['JobBackColour'] == '#fff' && $job['JobFontColour'] == '#000')
                    ) {
                        continue;
                    }
                    $jobData[] = [
                        'jobName' => $job['JobName'],
                        'jobStartTime' => gmdate("H:i", (intval($job['JobStartTime']))),
                        'jobEndTime' => gmdate("H:i", (intval($job['JobEndTime'])))
                    ];
                }
                if(!empty($jobData)) {
                  echo '<span class="view-job-details-icon" data-job-detail=\'' . json_encode($jobData) . '\' style="float:right; position: absolute; top: 42px; right: 0px;"><i class="fa fa-circle" style="color: blueviolet;margin-right: 5px;" aria-hidden="true"></i></span>';  
                }  
            }
            echo '</div>';
    } else {
           echo '<div style="width:'.($dutywidth - 1).'px; position:absolute; left:'.($weekleftoffset + ($i * $dutywidth)).'px; top:'.($counter * $rowheight).'px; height:'.($rowheight - 1).'px" class="DutyCellNotWorking handcursor">';
           echo '';
           echo '</div>';
         }
      }
    }
  }
  $counter++;
 }
echo '</div>';

}
else {
  echo '<br>';
  echo '<div class="tableheadersmall bigtextboldcentre" style="width:100%">';
  echo '<br><br>';
  echo 'There are no Allocations for this period';
  echo '<br></br><br>';
  echo '</div>';
}

?>
<script type="text/javascript" src="js/allocations/weekly/weekly-jobs-view.js?v=<?php echo time(); ?>"></script>
<script language="JavaScript" type="text/javascript">
$(function() {
  dateCommentOptionsSet(0, 'fa-1x', 'lightblue');
  initializeDateCommentViewIcon();
});
function allocationViewByTeam(teamId,weekno) {
  ShowAllocationsMulti(teamId,weekno);
}

function MultiWeekSignInToDay(date, action, SchedulingPersonID, team, dutyId) {
  $( "#dialog-sign-in" ).dialog({
    width:600,
    open: function() {
      $(this).siblings('.ui-dialog-buttonpane').find('button:eq(1)').focus();
    },
    buttons: {
      "Sign-In / Un-Sign In": function() {
        $('*').qtip('hide');
        $.post("page-includes/allocations/allocations-weekly-signin-day.php", {
          sdate: date,
          SchedulingPersonID: SchedulingPersonID,
          action: action,
          teamId: team,
          dutyId: dutyId,
          screenType: '1'
        },
        function(data,status) {
          {
            ShowAllocationsMulti(<?php echo $intTeamID?>,<?php echo $intWeekNumber?>)
          }
        });
        $( this ).dialog( "close" );
      },
      "Mark As In Building": function() {
        $('*').qtip('hide');
        $.post("page-includes/allocations/allocations-weekly-signin-day.php", {
          sdate: date,
          SchedulingPersonID: SchedulingPersonID,
          action: 2,
          teamId: team,
          dutyId: dutyId,
          screenType: '1'
        },
        function(data,status){
          {
            if (data == 0) {
              $("#dialog-noinbuilding").dialog({
                title: "Alert!!",
                resizable: false,
                height:160,
                width:600,
                modal: true,
                buttons: {
                  OK: function() {
                    $( this ).dialog( "close" );
                  }
                }
              });
            }
            else {
              ShowAllocationsMulti(<?php echo $intTeamID?>,<?php echo $intWeekNumber?>)
            }
          }
        });
        $( this ).dialog( "close" );
      },
      "Cancel": function() {
        $( this ).dialog( "close" );
      }
    }
  });
}

function MultiWeekSignInDay(date, action, SchedulingPersonID, teamId, dutyId) {
  $('*').qtip('hide');
  $.post("page-includes/allocations/allocations-weekly-signin-day.php", {
    sdate: date,
    SchedulingPersonID: SchedulingPersonID,
    action: action,
    teamId: teamId,
    dutyId: dutyId,
    screenType: '1'
  },
  function(data,status) {
    {
      ShowAllocationsMulti(<?php echo $intTeamID?>,<?php echo $intWeekNumber?>)
    }
  }
  );
}
$(document).ready(function() {
	<?php if($validDateNo > strtotime($dteStartDate)){
			$bbcweeknumberArray =  $commonObj->GetWeekNoAndIDayByDateFromTimeDim(date("Y-m-d"));
			$_SESSION["allocations"]["WeekNumber"] = $bbcweeknumberArray['ixYearWeek'] ?? 0;
			?>
			customAlert("Allocate cannot open a Week older than seven years. Please select another Week.");
				 ShowAllocationsMulti('<?php echo $intTeamID?>',<?php echo $intWeekNumber?>);
			<?php } ?>

  $(".chosen-select").chosen({
    no_results_text: "Oops, nothing found!",
    width: "160px"
  });

  $(function() {
    $( "#accordion" ).accordion({
      heightStyle: "content",
      collapsible: true,
      active: false,
      beforeActivate: function( event, ui ) {
        $('*').qtip('hide');
      }      
    });
    $('.ui-accordion-content').css({
      "padding":"2px",
      "width":"500px"
    });
    $('.accordiontop').css({
      "width":"250px"
    });    
  });

  $('.signedtip').each(function() {
    $(this).qtip({
      content: {
        text: function(event, api) {
          $.ajax({
              url: 'page-includes/allocations/allocations-signedin-info.php',
              type: 'POST',
              data: {
                dutyId: api.elements.target.attr('dutyid'),
                rolePermission: 0
              }
          })
          .then(function(content) {
              // Set the tooltip content upon successful retrieval
              api.set('content.text', content);
          },
          function(xhr, status, error) {
              // Upon failure... set the tooltip content to error
              api.set('content.text', status + ': ' + error);
          });
          return 'Loading...'; // Set some initial text
        }
      },
      position: {
          viewport: $(window)
      },
      style: 'qtip-rounded qtip-shadow qtip-light'
    });
  });
  
  
  $(document).click(function (event) {
    if(!$(event.target).closest('#accordion').length) {//if you clicked outside of the accordion
      $("#accordion").accordion({active: false});//collapse all the panels
    }
  });

  var widowwidth = $(window).width() - 24 - <?php echo $nameswidth?>;
  var widowheight = $(window).height() - $("#multiweektop").height() - 98;

  $("#multiweekduties").width(widowwidth + 20).height(widowheight);
  $("#multiweeknames").height(widowheight);
  $("#multiweektop").width(widowwidth);
  	// If cookie is set, scroll to the position saved in the cookie.
	if ( $.cookie("vscroll") !== null ) {
    $("#multiweeknames").scrollTop( $.cookie("W-vscroll") );
    $("#multiweeknames").scrollTop( $.cookie("W-vscroll") );
    $("#multiweekduties").scrollLeft( $.cookie("W-hscroll") );
  }

	    // When scrolling happens....
	$("#multiweekduties").on("scroll", function() {
    // Set a cookie that holds the scroll position.
    $.cookie("W-vscroll", $("#multiweekduties").scrollTop() );
    $.cookie("W-hscroll", $("#multiweekduties").scrollLeft() );
  });

  $('[title]').qtip({
        position: {
        viewport: $(window)
      },
    style: { classes: 'qtip-rounded qtip-shadow qtip-light'}
  });    
});

$('#multiweekduties').on('scroll', function () {
    $('#multiweeknames').scrollTop($(this).scrollTop());
    $('#multiweektop').scrollLeft($(this).scrollLeft());

});

$('#multiweeknames').on('scroll', function () {
    $('#multiweekduties').scrollTop($(this).scrollTop());
});

$(window).resize(function() {
  var widowwidth = $(window).width() - 24 - <?php echo $nameswidth?>;
  var widowheight = $(window).height() - $("#multiweektop").height() - 98;
  $("#multiweekduties").width(widowwidth + 20).height(widowheight);
  $("#multiweeknames").height(widowheight);
  $("#multiweektop").width(widowwidth);
})

$(function() {
  $( "#multidatepicker" ).datepicker({
    showOn: "button",
    buttonImage: "images/calendar.gif",
    buttonImageOnly: true,
    showOtherMonths: 'true',
    selectOtherMonths: 'true',
    firstDay: '6',
    gotoCurrent: 'true',
    dateFormat: "yy-mm-dd",
    defaultDate: "<?php echo $dteStartDate?>" ,
    onSelect: function (dateText, inst) {
      var currentdate = dateText;
      $.post("page-includes/allocations/allocations-set-week-from-date.php", {
        date: currentdate
      },
      function(data,status){{
        ShowAllocationsMulti('<?php echo $intTeamID?>',data)
      }});
    }    
  });
});
$(function() {
  $( "#skill" ).autocomplete({
    source: "page-includes/allocations/allocations-returnstaffwithskills.php?department=<?php echo $intTeamID?>",
    minLength: 1,
    select: function( event, ui ) {
    SetFilter('11', ui.item.id, <?php echo $intTeamID?>, 2)
    }
  })
  .on('mouseup', function() {
    $(this).select();
  });;
});
$('#FormDutyName').validate({
  rules:{
    "filter":{
      required:true,
    },
  },
  submitHandler: function(form) {
    $.ajax({type:'POST', url: 'page-includes/allocations/allocations-setfilter.php', data:$('#FormDutyName').serialize(), success: function(data) {
    ShowAllocationsMulti('<?php echo $intTeamID?>',<?php echo $intWeekNumber?>);
    }});
  }
})

$('#FormSortCode').validate({
  rules:{
    "filter":{
      required:true,
    },
  },
  submitHandler: function(form) {
    $.ajax({type:'POST', url: 'page-includes/allocations/allocations-setfilter.php', data:$('#FormSortCode').serialize(), success: function(data) {
    ShowAllocationsMulti('<?php echo $intTeamID?>',<?php echo $intWeekNumber?>);
    }});
  }
})
$('#FormNameFilter').validate({
  rules:{
    "filter":{
      required:true,
    },
  },
  submitHandler: function(form) {
    $.ajax({type:'POST', url: 'page-includes/allocations/allocations-setfilter.php', data:$('#FormNameFilter').serialize(), success: function(data) {
    ShowAllocationsMulti('<?php echo $intTeamID;?>',<?php echo $intWeekNumber?>);
    }});
  }
})

function ChangeWeeks(action) {
  $.post("page-includes/allocations/allocations-change-mult-iweeks.php", {
    action: action,TeamId:<?php echo $intTeamID;?>
  });
  ShowAllocationsMulti('<?php echo $intTeamID;?>',<?php echo $intWeekNumber?>)

}

<?php if(empty($service->getUserTeamsData())) { ?>
    customAlertByModel('Your session has been interrupted. Please reload the week.');
<?php }?>
</script>
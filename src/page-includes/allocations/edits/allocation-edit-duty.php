<?php
if (session_status() == PHP_SESSION_NONE) {
	session_start();
}
use Symfony\Component\HttpFoundation\Request;

include_once '../../../function-includes/init.php';
include_once '../../../function-includes/helpers.php';
include_once '../../../function-includes/DBHelper.php';
include_once '../../../function-includes/AllocationsFunctionsEditing.php';
include_once '../../../page-includes/allocations/weekly/service/AllocationRepository.php';

$request = Request::createFromGlobals();
$repository = new AllocationRepository();
if (!empty($_REQUEST['submit'])) {
	if (isset($_REQUEST["StartTime"])){
		$intStartTime = seconds_from_time($_REQUEST["StartTime"]);
	} else {
		$intStartTime = seconds_from_time('00');
	}	
	if (isset($_REQUEST["EndTime"])){
		$intEndTime = seconds_from_time($_REQUEST["EndTime"]);
	} else {
		$intEndTime = seconds_from_time('00');
	}	
    $dutyName = str_replace("'","''",$_REQUEST["eDutyname"]);
	if ((isset($_REQUEST["breakTimeHour"])) && (isset($_REQUEST["breakTimeMinute"]))){
		$BreakTime = $_REQUEST["breakTimeHour"].':'.$_REQUEST["breakTimeMinute"];
	} else {
		$BreakTime =  '0';
	}	
	$breakTimeSec = seconds_from_time($BreakTime);
	$duration = seconds_from_time($_REQUEST["dutyduration"]);
	$colorID = isset($_REQUEST['ddldutycolour'])?$_REQUEST['ddldutycolour']: 0;
    $labelId1 = $_REQUEST['labelIds'][0] ?? 0;
	$labelId2 = $_REQUEST['labelIds'][1] ?? 0;
	$labelId3 = $_REQUEST['labelIds'][2] ?? 0;
	$labelId4 = $_REQUEST['labelIds'][3] ?? 0;
	$labelId5 = $_REQUEST['labelIds'][4] ?? 0;
	$labelId6 = $_REQUEST['labelIds'][5] ?? 0;
  
    $team_id = $_REQUEST["scheduling_team"];
    $role = $_REQUEST['role']??0;
    $parentId = $_REQUEST["parentId"];
    $DutyID = $_REQUEST["dutyId"];
    $WeekNumber = $_REQUEST["WeekNumber"];
    $iDay = $_REQUEST["iDay"];
    $SchedulingPersonID = $_REQUEST['SchedulingPersonID'];
    $aftermidnight = 0;
	$isNeedCovering =  $_REQUEST['isNeedCovering'] == 'on' ? 0 : 1;
	$isOverrideOver12 =  $_REQUEST['isOverrideOver12'] == 'on' ? 0 : 1;
	if (($intStartTime==0) && ($intEndTime==0) && (($duration+$breakTimeSec)==86400)){
			$intEndTime=86400;
	}

	if($DutyID != 0 && !empty($DutyID) != 0) {
		$request->request->set('id', $DutyID);
		$repository->addCommentsToAllocations($request);
	}
	
    if($_REQUEST["dutyId"]==0){
		$TaskType = 'addDutyfromEdit';
        $StartDate = $_REQUEST["currDate"].' '.$_REQUEST['StartTime'].':'.'00';
        $EndDate = $_REQUEST["currDate"].' '.$_REQUEST['EndTime'].':'.'00';
        $DutyDate = $_REQUEST["currDate"].' '.'00'.':'.'00';
		echo EditAllocatedDuty($DutyID,$dutyName, $intStartTime, $intEndTime, $team_id, $TaskType,$WeekNumber,$iDay,$breakTimeSec,$colorID,$labelId1,$StartDate,$EndDate,$DutyDate,$SchedulingPersonID,$aftermidnight,$role,$duration,$labelId2,$labelId3,$labelId4,$labelId5,$labelId6,$isNeedCovering,$isOverrideOver12);
    }else{
        $TaskType = 'updateDuty';
        $StartDate = $_REQUEST['StartDate']; 
        $EndDate = $_REQUEST['EndDate'];
        $DutyDate = $_REQUEST['DutyDate'];
	    echo EditAllocatedDuty($DutyID,$dutyName, $intStartTime, $intEndTime, $team_id, $TaskType,$WeekNumber,$iDay,$breakTimeSec,$colorID,$labelId1,$StartDate,$EndDate,$DutyDate,$SchedulingPersonID,$aftermidnight,$role,$duration,$labelId2,$labelId3,$labelId4,$labelId5,$labelId6,$isNeedCovering,$isOverrideOver12);
    }
	
}

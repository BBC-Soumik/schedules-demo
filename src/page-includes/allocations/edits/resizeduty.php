<?php
if (session_status() == PHP_SESSION_NONE) {
	session_start();
}
date_default_timezone_set('Europe/London');
include_once '../../../function-includes/init.php';
include_once '../../../function-includes/leavefunctions.php';
include_once '../../../function-includes/genericfunctions.php';
include_once '../../../function-includes/allocationsfunctions.php';
include_once '../../../function-includes/AllocationsFunctionsEditing.php';
include_once '../../../function-includes/DBHelper.php';

$dutyid = $_POST['dutyid'];
$OrigLeft =  $_POST['OrigLeft'];
$OrigWidth = $_POST['OrigWidth'];
$NewLeft = $_POST['NewLeft'];
$NewWidth = $_POST['NewWidth'];
$isShiftleader = $_POST['isShiftleader'];
$time = time();

  $pdo = OpenDBLinkA7();
  $strQuery = "SELECT  AllocationID, DutyName, Duration, WeekNumber, iDay, StartTime, EndTime, SchedulingTeamId,SchedulingPersonID,DutyDate,StartDate,EndDate,dutyProgramId,dutyBreakTime,dutyColorId,DutyProgramId2,DutyProgramId3,DutyProgramId4,DutyProgramId5,DutyProgramId6,IsNeedCovering,IsOverrideOver12 FROM  Allocations WHERE (ID = $dutyid)";
  $stmt = $pdo->prepare($strQuery);
  $stmt->execute();
  $row = $stmt->fetch(PDO::FETCH_ASSOC);

$allocationId = $row['AllocationID'];
$DutyName = $row['DutyName'];
$Duration = $row['Duration'];
$WeekNumber = $row['WeekNumber'];
$iDay = $row['iDay'];
$StartTime = intval($row['StartTime']);
$EndTime = intval($row['EndTime']);

$SchedulingTeamId = $row['-'] ?? 0;
$SchedulingPersonID = $row['SchedulingPersonID'];
$DutyDate = $row['DutyDate'];
$StartDate = $row['StartDate'];
$EndDate = $row['EndDate'];
$dutyProgramId = $row['dutyProgramId'];
$dutyProgramId2 = $row['DutyProgramId2'];
$dutyProgramId3 = $row['DutyProgramId3'];
$dutyProgramId4 = $row['DutyProgramId4'];
$dutyProgramId5 = $row['DutyProgramId5'];
$dutyProgramId6 = $row['DutyProgramId6'];
$dutyBreakTime = $row['dutyBreakTime'];
$dutyColorId = $row['dutyColorId'];
$isNeedCovering = $row['IsNeedCovering'];
$isOverrideOver12 = $row['IsOverrideOver12'];
  $OrigStart = intval($row['StartTime']);
  $OrigEnd = intval($row['EndTime']);
  if ($OrigStart >= $OrigEnd){
    $OrigEnd =$OrigEnd + 86400;
  }
  $OrigDur = abs($OrigEnd - $OrigStart);
  if ($OrigEnd==$OrigStart){
	  $OrigDur=86400;
  }	  
  // How many seconds for the width
  $SecsPerPixel = $OrigDur / $OrigWidth ;
  $NewDur = $SecsPerPixel * $NewWidth;

  if ($OrigLeft == $NewLeft) {
    $NewStart = $OrigStart;
    $NewEnd = RoundFifteenMins($OrigStart + $NewDur);
    $dblStart = $NewStart;
    $dblEnd = $NewEnd;
  }else{
	if ($NewLeft<0){
		 $OrigEnd=$OrigEnd+86400;
	}	
    $NewStart = RoundFifteenMins($OrigEnd - $NewDur);
    $NewEnd = $OrigEnd;
    $dblStart = $NewStart;
    $dblEnd = $NewEnd;
	$Duration =$NewDur;
  }
  $countendtime = $dblEnd;
   if($dblEnd >86400) {
	$dblEnd=$dblEnd-86400;
  } 
  $TaskType = 'updateDuty';

  $jobsrow = AllocationJobsCount($dutyid,$countendtime,$allocationId);
  
  if ($jobsrow['CountJobs'] != 0) {
	$finalArray = array("strstatus"=>2,"strsmsg"=>'You cannot resize a duty to times less than the Jobs within it. Please remove the Jobs first!.');
  } else {
    $aftermidnight=0;
	if ($NewLeft<0){
		 $aftermidnight=1;
	}	
    if ($NewDur>86400){
		$finalArray = array("strstatus"=>1,"strsmsg"=>'You cannot extend duty greater than 24 Hours!.');
	} else if ($NewStart>=86400){
		$finalArray = array("strstatus"=>1,"strsmsg"=>'You cannot resize duty after 24 Hours!.');	
	} else {
		$response=EditAllocatedDuty($dutyid,$DutyName, $dblStart, $dblEnd, $SchedulingTeamId, $TaskType,$WeekNumber,$iDay,$dutyBreakTime,$dutyColorId,$dutyProgramId,$StartDate,$EndDate,$DutyDate,$SchedulingPersonID,$aftermidnight,$isShiftleader,$Duration,$dutyProgramId2,$dutyProgramId3,$dutyProgramId4,$dutyProgramId5,$dutyProgramId6,$isNeedCovering,$isOverrideOver12);
		$response = json_decode($response,true);
		$finalArray = array("strstatus"=>$response['intstatus'],"strsmsg"=>$response['strstatus']);
	}	
  }
   echo json_encode($finalArray);
   die();
<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start(); 
}

include_once '../../../function-includes/init.php';
include_once '../../../function-includes/genericfunctions.php';
include_once '../../../function-includes/allocationsfunctionsday.php';
include_once '../../../function-includes/AllocationsFunctionsEditing.php';

  $jobid = $_POST['jobid'];
  $OrigLeft =  $_POST['OrigLeft'];
  $OrigWidth = $_POST['OrigWidth'];
  $NewLeft = $_POST['NewLeft'];
  $NewWidth = $_POST['NewWidth'];
  $dutyid = $_POST['dutyid']?? 0;
  if (isset($_POST['ForceUpdate'])) {
    $ForceUpdate =$_POST['ForceUpdate'];
  }
  else {
    $ForceUpdate = 0;
  }
  $role = $_POST['role'];
  $pdo = OpenDBLinkA7();  
  // Edited job
      
  $strQuery = "SELECT AJ.JobName, AJ.StartTime, AJ.EndTime, AJ.JobBackColour, AJ.JobFontColour, AJ.Programme, AJ.WeekNumber,AJ.iday,A.ID as AllocationID,A.isEdited as DutyEdited,A.StartTime AS DutyStartTime,A.EndTime as DutyEndTime,A.aftermidnight as Dutymidnight,AJ.aftermidnight as Jobmidnightflag  FROM  Allocations_jobs AJ INNER JOIN Allocations A  ON A.ID = AJ.AllocationID  WHERE (AJ.ID = $jobid)";
  
  $intDutyID = $dutyid;
  $stmt = $pdo->prepare($strQuery);
  $stmt->execute();
  $row = $stmt->fetch(PDO::FETCH_ASSOC);
  $midnightflag = 0;
  $OrigStart = intval($row['StartTime']);
  $OrigEnd = intval($row['EndTime']);
  $DutyStartTime = intval($row['DutyStartTime']);
  $DutyEndTime = intval($row['DutyEndTime']);
  $Dutymidnight = intval($row['Dutymidnight']);
  //$midnightflag= intval($row['Jobmidnightflag']);
  $OrigDur = $OrigEnd - $OrigStart;
  
  if ($OrigStart>$OrigEnd){
	  $OrigDur = ($OrigEnd+86400) - $OrigStart; 
  } 
  
  // How many seconds for the width
  $SecsPerPixel = $OrigDur/ $OrigWidth ;
  $NewDur = $SecsPerPixel * $NewWidth;

  if ($OrigLeft == $NewLeft) {
	$NewStart = $OrigStart;
	$NewEnd = RoundFifteenMins($OrigStart + $NewDur);
} else {
	if ($OrigStart>$OrigEnd){
	  $OrigEnd = $OrigEnd+86400; 
	  $midnightflag = 1;
	}
    $NewEnd = $OrigEnd;
 	$NewStart = RoundFifteenMins($OrigEnd - $NewDur);
	if (($OrigEnd - $NewDur)<0){
		$NewStart = RoundFifteenMins(($OrigEnd+86400) - $NewDur);
	}	
}	

if ($NewEnd>86400){
	$NewEnd=$NewEnd-86400;
	$midnightflag = 1;
}
if ($NewStart>$NewEnd){
	$midnightflag = 1;
}
 
 if (($NewEnd>$NewStart) && ($DutyStartTime>$DutyEndTime) && (($NewStart<$DutyStartTime) && ($NewEnd<$DutyEndTime)))     {
	$midnightflag = 1;
 }
 
 if (($DutyStartTime>$DutyEndTime)&& ($NewEnd<$DutyStartTime) )  {
	$midnightflag = 1;
 }
 if ($NewStart>86400){
	$NewStart=$NewStart-86400;
}
  $WeekNumber = $row["WeekNumber"];
  $iday = $row["iday"];

  $dblStart = $NewStart;
  $dblEnd =  $NewEnd;
  if (!empty($intDutyID)){
	$willfit =  checkJobOverlap($jobid,$intDutyID, $dblStart, $dblEnd);
	  if ($willfit == 0) {
		// Do we need to extend the duty?
		$DutyExtend = DutyExtend($jobid, $dblStart, $dblEnd);
		
		if ($DutyExtend == 1 && $ForceUpdate == 0) {
		  $willfit = 2;
		}else {
		   $result = MoveJobToNewDuty ($jobid, $intDutyID, $dblStart,  $dblEnd, $midnightflag,$role,'resize');
		   $result=json_decode($result,true);
		   $willfit = 0;
		 }
	  }
  } else {
	 $midnightflag= intval($row['Jobmidnightflag']);
	 $result = MoveJobToNewDuty ($jobid, $intDutyID, $dblStart,  $dblEnd, $midnightflag,$role,'resize');
	 $result=json_decode($result,true);
	 $willfit = 0;
  }  
echo $willfit;
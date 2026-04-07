<?php
session_start();

include_once '../../function-includes/genericfunctions.php';
include_once '../../function-includes/DBHelper.php';
include_once '../../function-includes/DB_Functions.php';

include_once '../../function-includes/init.php';
include_once '../../function-includes/masterduty_functions.php';
include_once '../../function-includes/master-jobs-functions.php';
include_once '../../class-includes/pageperms.php';

//Check User Authentication
$pageid = 4;
$perms = unserialize($_SESSION['areaperms']);
$perms = $perms[$pageid];
$canview = $perms->get_canview();
$canmodify = $perms->get_canmodify();
$canviewextended = $perms->get_isviewextended();
$canmodifyextended = $perms->get_ismodifyextended();
$candelete = $perms->get_isdelete();


$intDutyID = $_REQUEST['DutyID'];
$strDutyLastModDate = $_REQUEST['DutyLastModDate'];
$intJobID = $_REQUEST['JobID'];  
$strJobLastModDate = $_REQUEST['JobLastModDate'];  

$intDutyTypeID = 1;
$intAreaID = $_SESSION['user']['AreaID'];

$strErrorMessage = '';

//Get Duty details
$rsDuty = GetDutyJobDetailsByID($intDutyID);

if (isset($rsDuty)) {
  while ($row = mssql_fetch_array($rsDuty)) {  
    $intDutyStartTime = $row['StartTime'];
    $intDutyEndTime = $row['EndTime'];
    $strDutyName = $row['DutyName'];
    $strDutyModDate = $row['LastModDate'];
    
    $arrDuties[$row['id']]['DutyName'] = $row['DutyName'];
    if (!is_null($row['JobID'])) {
      $arrDuties[$row['id']]['jobs'][$row['JobID']]['JobTypeID'] = $row['JobTypeID'];
      $arrDuties[$row['id']]['jobs'][$row['JobID']]['Job'] = $row['Job'];
      $arrDuties[$row['id']]['jobs'][$row['JobID']]['JobStartTime'] = $row['JobStartTime'];
      $arrDuties[$row['id']]['jobs'][$row['JobID']]['JobEndTime'] = $row['JobEndTime'];
    }    
  }
}
else {
  $strErrorMessage = "Couldn't find the Duty";
}

 
//Get Job Details
$rsJob = GetMasterJobByID($intJobID, $intAreaID);
$strJob = '';
if (isset($rsJob)) {
  while ($row = mssql_fetch_array($rsJob)) {
    $strJob = $row['Job'];
    $intJobStartTime = $row['StartTime'];
    $intJobEndTime = $row['EndTime'];
    //$intJobJobType = $row['JobType'];
    //$intJobInactive = $row['Inactive'];
    $strJobModDate = $row['LastModDate'];
  }
}
else {
  $strErrorMessage = "Couldn't find the Job";
}
  
if ($strErrorMessage == '') {
  //check if job overlaps other jobs
    if ($strJobModDate != $strJobLastModDate) {
      $strErrorMessage = "The Job has been modified by another person. Please try again.";
    }
}
  
if ($strErrorMessage == '') {
  //check if job fits in duty
    if ($strDutyModDate != $strDutyLastModDate) {
      $strErrorMessage = "The Duty has been modified by another person. Please try again.";
    }
    if ($intDutyStartTime > $intJobStartTime) {
      $strErrorMessage = "The Job starts before the Duty starts. Please modify the Duty Start Time and try again."; //.$intDutyStartTime." - ".$intJobStartTime;
    }
    if ($intDutyEndTime < $intJobEndTime) {
      $strErrorMessage = "The Job ends after the Duty ends. Please modify the Duty End Time and try again.";
    }
  foreach ($arrDuties as $intDutyID => $arrDuty) { 
    if(isset($arrDuty['jobs'])) {
	foreach ($arrDuty['jobs'] as $intthisJobID => $arrJob) {
	  if ((($intJobStartTime < $arrJob['JobEndTime'] && $intJobEndTime > $arrJob['JobStartTime'])) || (($intJobStartTime == $arrJob['JobStartTime']) && ($intJobEndTime == $arrJob['JobEndTime']))) {
	    $strErrorMessage = "Warning: The Job you are trying to add will conflict with the existing job ".$arrJob['Job'].".";
	  }
	}
      }
    
  }
}
 

if ($strErrorMessage == '') {
  //All good - commit the change
    $strHistory = ' -- Job '.$strJob.' added to Duty '.$strDutyName;
    list($intStatus, $strNewLastModDate) = InsUpdMasterDutyJob($intDutyID, $intJobID, $strDutyLastModDate, $strHistory);
    
    $response_array = array('status' => 'success', 'sqlstatus' => $intStatus, 'lastmoddate' => $strNewLastModDate); 
    header('Content-type: application/json');
    echo json_encode($response_array);
}
else {
    $response_array = array('status' => $strErrorMessage);
    header('Content-type: application/json');
    echo json_encode($response_array);
}
?>
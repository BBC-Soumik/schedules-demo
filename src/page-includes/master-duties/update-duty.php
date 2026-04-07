<?php
session_start();

include_once '../../function-includes/genericfunctions.php';
include_once '../../function-includes/DBHelper.php';
include_once '../../function-includes/DB_Functions.php';
include_once '../../function-includes/datetimefunctions.php';
include_once '../../function-includes/init.php';
include_once '../../function-includes/masterduty_functions.php';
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
    
  $strSessionAdditionalFields = 'JobsUserFields';
  $windowheightoffset = 280;
  $intHourWidth = 80;
  $intDutyHeight = 30;
  $currenttop = 50;
  $earlieststart = 0;
  $lateststart = 24;

  $intDutyTypeID = 1;


  $rsDuties = GetDutyJobDetailsByID($intDutyID);

  $earlieststart = 24;
  $lateststart = 0;

  if ($canmodify == 1) {
    if (isset($rsDuties)) {
      while ($row = mssql_fetch_array($rsDuties)) {  
	$intThisEnd = ceil($row['EndTime'] / 3600);
	if ($intThisEnd > $lateststart) {
	  $lateststart = $intThisEnd;    
	}
	$intThisStart = floor($row['StartTime'] / 3600);
	if ($intThisStart < $earlieststart) {
	  $earlieststart = $intThisStart;    
	}  
	$arrDuties[$row['id']]['DutyName'] = $row['DutyName'];
	$arrDuties[$row['id']]['StartTime'] = $row['StartTime']; 
	$arrDuties[$row['id']]['EndTime'] = $row['EndTime'];
	$arrDuties[$row['id']]['Duration'] = $row['Duration'];
	$arrDuties[$row['id']]['WindowDuration'] = $row['WindowDuration'];
	$arrDuties[$row['id']]['StartDate'] = $row['StartDate']; 
	$arrDuties[$row['id']]['EndDate'] = $row['EndDate'];
	$arrDuties[$row['id']]['backcolour'] = $row['ColourBackground'];
	$arrDuties[$row['id']]['forecolour'] = $row['ColourFont'];
	$arrDuties[$row['id']]['dotw'] = $row['dotw'];
	$arrDuties[$row['id']]['lastmoddate'] = $row['LastModDate'];
	
	if (!is_null($row['JobID'])) {
	  $arrDuties[$row['id']]['jobs'][$row['JobID']]['JobTypeID'] = $row['JobTypeID'];
	  $arrDuties[$row['id']]['jobs'][$row['JobID']]['Job'] = $row['Job'];
	  $arrDuties[$row['id']]['jobs'][$row['JobID']]['JobStartTime'] = $row['JobStartTime'];
	  $arrDuties[$row['id']]['jobs'][$row['JobID']]['JobEndTime'] = $row['JobEndTime'];
	  if (is_null($row['JobBackColour'])) {
	    $arrDuties[$row['id']]['jobs'][$row['JobID']]['JobBackColour'] = '#dddddd';
	  }
	  else {      
	    $arrDuties[$row['id']]['jobs'][$row['JobID']]['JobBackColour'] = $row['JobBackColour'];    
	  }      
	  $arrDuties[$row['id']]['jobs'][$row['JobID']]['JobForeColour'] = $row['JobForeColour'];       
	}    
      }
    }
  
    foreach ($arrDuties as $intDutyID => $arrDuty) {
      $intWidth = (($arrDuty['EndTime'] - $arrDuty['StartTime']) / 3600) * $intHourWidth;
      $left = ($arrDuty['StartTime'] / 3600) * $intHourWidth;
//      echo '<div class="dutydroppable" dutyid="'.$intDutyID.'" id="'.$intDutyID.'" lastmoddate="'.$arrDuty['lastmoddate'].'" style="width: '.$intWidth.'px; height:'.($intDutyHeight - 8).'px; position:absolute; left:'.$left.'px; top:4px; background-color:#'.$arrDuty['backcolour'].'">';
      
	if(isset($arrDuty['jobs'])) {
	  foreach ($arrDuty['jobs'] as $intJobID => $arrJob) {
	      $intJobWidth = (($arrJob['JobEndTime'] - $arrJob['JobStartTime'])  / 3600) * $intHourWidth;
	      $intJobLeft = (($arrJob['JobStartTime']  / 3600) * $intHourWidth) - $left;
	      echo '<div class="dutyjob-context-menu" dutyid="'.$intDutyID.'" jobid="'.$intJobID.'" id="d'.strval($intDutyID).'j'.strval($intJobID).'" lastmoddate="'.$arrDuty['lastmoddate'].'" style="overflow:hidden; width:'.$intJobWidth.'px; height:'.($intDutyHeight - 15).'px; position:absolute; left:'.$intJobLeft.'px; top:3px; background-color:'.$arrJob['JobBackColour'].'">';
	      echo $arrJob['Job'];            
	      echo '</div>'; 
	    }
	}     
//      echo '</div>';
    }
  }
?>
   

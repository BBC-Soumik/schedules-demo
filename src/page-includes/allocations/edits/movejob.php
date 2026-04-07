<?php
if (session_status() == PHP_SESSION_NONE) {
	session_start();
}
ini_set("zlib.output_compression", 1);
include_once '../../../function-includes/init.php';
include_once '../../../function-includes/genericfunctions.php';
include_once '../../../function-includes/AllocationsFunctionsEditing.php';  

// The duty we are dropping on
$intDutyID = $_REQUEST['dutyid'];
$intJobID = $_REQUEST['jobid'];
$intDrpoPos = $_REQUEST['droppos'];
$role = empty($_REQUEST["role"]) ? 0 : $_REQUEST["role"];

$arrCanDrop = candropjob ($intDutyID, $intJobID, $intDrpoPos);

if ($arrCanDrop['Success'] == 0) {
  // Now assign the job to the new duty ($intDestEditedDutyID)
  // Get the new ID of the job (edited)
  // Chage the allocation ID, Staff Number over
 $result = MoveJobToNewDuty ($intJobID, $intDutyID, $arrCanDrop['StartTime'], $arrCanDrop['EndTime'], $arrCanDrop['aftermidnight'],$role,'move');
 $response = json_decode($result);
}    
if(!empty($response)){
$finalArray = array("strstatus"=>$response->intstatus,"strsmsg"=>$response->strstatus,"candropstatus"=>$arrCanDrop['Success']);
}else{
  $finalArray = array("strstatus"=>NULL,"strsmsg"=>NULL,"candropstatus"=>$arrCanDrop['Success']);
}
echo json_encode($finalArray);
die();

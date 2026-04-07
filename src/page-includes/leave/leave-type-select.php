<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
include_once '../../function-includes/init.php';
include_once '../../function-includes/leavefunctions.php';
include_once '../../function-includes/genericfunctions.php';
include_once '../../function-includes/userfunctions.php';
include_once __DIR__.'/../../function-includes/common/classCommonDBFunctions.php';

$commonDbobj = new classCommonDBFunctions();
$intLeaveGroup = $_REQUEST['leavegroup'] ?? 0;
$selectedUser = $_REQUEST['userNetlogin'];
$adminUser = GetUserLogon();
  $arrUserSettings = json_decode($commonDbobj->userLeaveRequestByNetLoginandRequesterID($adminUser, $selectedUser),true);
  foreach ($arrUserSettings['LeaveRequests'] as $intGroupID => $arrGroup) {
    $arrGroupsCanRequest[$intGroupID] = $arrGroup; 
  } 
  echo '<select size="1" name="leavetype" id="leavetype">';
  foreach ($arrUserSettings['LeaveRequests'][$intLeaveGroup]['LeaveTypes'] as $intTypeID => $strType) {
    echo '<option value="'.$intTypeID.'">'.$strType.'</option>';
  }
  echo '</select>';

<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start(); 
}
ini_set("zlib.output_compression", 1);
date_default_timezone_set('Europe/London');
include_once '../../function-includes/init.php';
include_once '../../function-includes/genericfunctions.php';
include_once '../../function-includes/allocationsfunctionsday.php';
include_once '../../function-includes/DBHelper.php';

$strUser = isset($_SESSION['user']['user']) && !empty($_SESSION['user']['user']) ?  $_SESSION['user']['user'] : $_COOKIE['editWeeklyUserNetLogin'];
$UserID = isset($_SESSION['user']['UserID']) && !empty($_SESSION['user']['UserID']) ? $_SESSION['user']['UserID'] : $_COOKIE['editWeeklyUserId'];

$curdate = $_REQUEST['sdate'];
$SchedulingPersonID = $_REQUEST['SchedulingPersonID'];
$action = $_REQUEST['action'];
$teamId = $_REQUEST['teamId'];
$screenType = $_REQUEST['screenType']; //0 is Allocation , 1 is published
$dutyId = $_REQUEST['dutyId'];

$weekinfor = GetAllocationWeekandDay($curdate);
$week = $weekinfor['ixYearWeek'];
$day = intval($weekinfor['ixDayInWeek']);

$strFullName = escapeSingleQuotes(GetFullNameFromLogin($strUser));
$pdo = OpenDBLinkA7();

$strQuery = "exec [dbo].[usp_GET_AllocationSign] $dutyId, $SchedulingPersonID, $teamId, $screenType";

$stmt = $pdo->prepare($strQuery);
$stmt->execute();
$allocresult = $stmt->fetch(PDO::FETCH_ASSOC);

$dutyname = $allocresult['DutyName'];
$starttimesecs = $allocresult['StartTime'];
$endtimesecs = $allocresult['EndTime'];

$startdate = date('Y-m-d',strtotime($curdate));

$intstartHour = intval($starttimesecs / 3600);

$intstartHour = strlen(trim($intstartHour))== 1 ? "0".$intstartHour : $intstartHour;
$intstartMinute = intval(($starttimesecs % 3600) / 60);
$intstartMinute = strlen(trim($intstartMinute))== 1 ? "0".$intstartMinute : $intstartMinute;
$signstarttime = $intstartHour . ':' . $intstartMinute;

$intendHour = intval($endtimesecs / 3600);
$intendHour = strlen(trim($intendHour))== 1 ? "0".$intendHour : $intendHour;
$intendMinute = intval(($endtimesecs % 3600) / 60);
$intendMinute = strlen(trim($intendMinute))== 1 ? "0".$intendMinute : $intendMinute;
$signendtime = $intendHour . ':' . $intendMinute;

$intAllowSecs = (date("H") * 3600) +  (date("i") * 60) + 3600;
$allowInBuilding = 1;
if ($action == 2) {
  if (($starttimesecs >= $intAllowSecs) || $startdate != date('Y-m-d')) {
    $allowInBuilding = 0;
  }
}
$pdo = OpenDBLinkA7();
try {
  $strQuery = "exec [dbo].[usp_GET_SigninDetailsBySchedulingPersonId] ?,?,?";
  $stmt = $pdo->prepare($strQuery);
  $stmt->bindParam(1, $SchedulingPersonID, PDO::PARAM_INT);
  $stmt->bindParam(2, $week, PDO::PARAM_INT);
  $stmt->bindParam(3, $day, PDO::PARAM_INT);
  $stmt->execute();
  $allocations = $stmt->fetch(PDO::FETCH_ASSOC);
} catch(Exception $e) {
  logger()->critical('DB Error', (array) $e);
}
// Row Not returned
if (empty($allocations)) {
  if ($allowInBuilding == 1) {
    if ($action == 2) {
      $history = '<font color="#00FF00">Signed in for:<br><b>'. $dutyname.'</b> ('.$signstarttime .'-'.$signendtime
                 .')<br>Also marked as in the building.<br>By '.$strFullName.' on '. date("d/m/y") .' at '.date("H:i").'</font>';
      $inBuilding = 1;
    }
    else {
      $history = '<font color="#00FF00">Signed in for:<br><b>'. $dutyname.'</b> ('.$signstarttime .'-'.$signendtime
                 .')<br>By '.$strFullName.' on '. date("d/m/y") .' at '.date("H:i").'</font>';
      $inBuilding = 0;
    }
    $pdo = OpenDBLinkA7();
    try {
      $TaskType ='InsertSignIn';
      $SignInID ='';
      $active = 1;
      $strQuery = "exec [dbo].[usp_mod_SigninDetails] ?,?,?,?,?,?,?,?,?,?,?";
      $stmt = $pdo->prepare($strQuery);
      $stmt->bindParam(1, $SchedulingPersonID, PDO::PARAM_INT);
      $stmt->bindParam(2, $week, PDO::PARAM_INT);
      $stmt->bindParam(3, $day, PDO::PARAM_INT);
      $stmt->bindParam(4, $inBuilding, PDO::PARAM_INT);
      $stmt->bindParam(5, $starttimesecs, PDO::PARAM_INT);
      $stmt->bindParam(6, $endtimesecs, PDO::PARAM_INT);
      $stmt->bindParam(7, $history, PDO::PARAM_STR);
      $stmt->bindParam(8, $active, PDO::PARAM_INT);
      $stmt->bindParam(9, $TaskType, PDO::PARAM_STR);
      $stmt->bindParam(10, $UserID, PDO::PARAM_INT);
      $stmt->bindParam(11, $SignInID, PDO::PARAM_INT);
      $stmt->execute();
    } catch(Exception $e) {
      logger()->critical('DB Error', (array) $e);
    }
  }
}
else {
  if ($allowInBuilding == 1) {
    switch ($action) {
      case 1:
        $history = '<font color="#00FF00">Re-Signed in for:<br><b>'. $dutyname.'</b> ('.$signstarttime .'-'.$signendtime.')
        <br>By '.$strFullName.' on '. date("d/m/y") .' at '.date("H:i").'</font><hr>';
        $active = 1;
        $inBuilding = 0;
        break;
      case 0:
        $history = '<font color="#FF0000">Marked as not signed in
        <br>By '.$strFullName.' on '. date("d/m/y") .' at '.date("H:i").'</font><hr>';
        $active = 0;
        $inBuilding = 0;
        break;
      case 2:
        $history = '<font color="#00FF00">Marked as in the building
        <br>By '.$strFullName.' on '. date("d/m/y") .' at '.date("H:i").'</font><hr>';
        $active = 1;
        $inBuilding = 1;
        break;
    }
    $pdo = OpenDBLinkA7();
    try {
      $TaskType ='';
      $SignInID = $allocations['id'];
      $strQuery = "exec [dbo].[usp_mod_SigninDetails] ?,?,?,?,?,?,?,?,?,?,?";
      
      $stmt = $pdo->prepare($strQuery);
      $stmt->bindParam(1, $SchedulingPersonID, PDO::PARAM_INT);
      $stmt->bindParam(2, $week, PDO::PARAM_INT);
      $stmt->bindParam(3, $day, PDO::PARAM_INT);
      $stmt->bindParam(4, $inBuilding, PDO::PARAM_INT);
      $stmt->bindParam(5, $starttimesecs, PDO::PARAM_INT);
      $stmt->bindParam(6, $endtimesecs, PDO::PARAM_INT);
      $stmt->bindParam(7, $history, PDO::PARAM_STR);
      $stmt->bindParam(8, $active, PDO::PARAM_INT);
      $stmt->bindParam(9, $TaskType, PDO::PARAM_STR);
      $stmt->bindParam(10, $UserID, PDO::PARAM_INT);
      $stmt->bindParam(11, $SignInID, PDO::PARAM_INT);
      $stmt->execute();
    } catch(Exception $e) {
      logger()->critical('DB Error', (array) $e);
    }
  }
}

echo  $allowInBuilding; 

?>

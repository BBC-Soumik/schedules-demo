<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
include_once '../../function-includes/init.php';
include_once '../../function-includes/genericfunctions.php';

$dteDate = $_REQUEST['dutydate'];
$schPersonId = $_REQUEST['schPersonId'];
$teamId = $_REQUEST['teamId']; 

$getWeekandDayArr = GetAllocationWeekandDay($dteDate);
$intWeek = $getWeekandDayArr['ixYearWeek'];
$intDay = (int)$getWeekandDayArr['ixDayInWeek'];

$pdo = OpenDBLinkA7();
try {
  $sql = "exec [dbo].[usp_GET_ManualOTDetails] '".$intWeek."', '".$intDay."', '".$teamId."', '".$schPersonId."'";
  
  $stmt = $pdo->prepare($sql);
  $stmt->execute();
  $row = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    logger()->critical('db error', (array)$e);
}

$mannualothr = $row['MannualOThours'] == 0 || $row['MannualOThours'] == '' ? number_format((float)0, 2, '.', '') : number_format((float)($row['MannualOThours'] / 3600), 2, '.', ''); 
if (isset($row['TeamName'])) {
echo'<table class="tabletidy" width="350px">';
  echo'<tr>';
  echo'<td valign="top" width="125px">Scheduling Team</td>';
  echo'<td valign="top">'.$row['TeamName'].'</td>';
  echo'</tr>';
}
  
  if (!is_null($row['Grade'])) {
    echo'<tr>';
    echo'<td valign="top" width="125px">Acting Grade</td>';
    echo'<td valign="top">'.$row['Grade'].'</td>';
    echo'</tr>';
  }
  if ($row['MarkedOvertime'] != 0) {
    echo'<tr>';
    echo'<td valign="top" width="125px">Marked Overtime</td>';
    echo'<td valign="top">'.$mannualothr.' Hours</td>';
    echo'</tr>';
  }
  if ($row['MarkedCompLeave'] == 1) {
    echo'<tr>';
    echo'<td colspan="2" valign="top">Marked Comp Leave</td>';
    echo'</tr>';
  }
echo'</table>';

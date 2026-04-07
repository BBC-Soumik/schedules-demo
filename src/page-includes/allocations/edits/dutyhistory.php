<?php
if (session_status() == PHP_SESSION_NONE) {
	session_start();
}
date_default_timezone_set('Europe/London');
include_once '../../../function-includes/init.php';
include_once '../../../function-includes/leavefunctions.php';
include_once '../../../function-includes/genericfunctions.php';
include_once '../../../function-includes/DB_Functions.php';
  $allocationId = $_REQUEST['id'];
  $moduleName = 'AllocationDuty';
  $pdo = OpenDBLinkA7();
  // Edited Duty
  $query = "SELECT DutyName, isEdited FROM  dbo.Allocations WHERE ID = :allocationId";
  $stmt = $pdo->prepare($query);
  $stmt->bindValue(':allocationId', $allocationId, PDO::PARAM_INT);
  $stmt->execute();
  $result = $stmt->fetch(PDO::FETCH_ASSOC);
  $dutyName = trim($result['DutyName']);
 
  $historyResults = json_decode(getHistoryLists($moduleName,$allocationId), true);
  echo '<table class="tablesmalltidy" width="600px">';
  echo '<tr height="30px">';
  echo '<th>History for Duty '.$dutyName.'</th>';
  echo '</tr>';

  echo '<tr>';
  echo '<td>';
  echo '<hr>';
  echo '</td>';
  echo '</tr>';
  echo '<tr>';
  echo '<td class="historyholder  scrollbar-history-td">';
  if (count($historyResults) > 0) {
    foreach($historyResults as $key => $value) {
      echo '<div style="white-space: pre-wrap;">';
	    $historydata=str_replace("<br>", "", $value['History']);
      if (strpos($historydata, '<hr>') !== false) {	  
      echo $historydata;
      } else  {
        echo $historydata."<hr>";
      }	  
      echo '</div>';
    }
  } else {
    echo '<div>';
    echo 'There is no History for this Duty yet!';
    echo '</div>';
  }
  echo '</td>';
  echo '</tr>';
  
  echo '<tr>';
  echo '<td align="center">';
  echo '<input type="button" value="Done" onclick="cancel()">';
  echo '</td>';  
  echo '</tr>';
  echo '</table>';
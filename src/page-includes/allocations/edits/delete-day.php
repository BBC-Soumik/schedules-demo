<?php
session_start();
include_once '../../../function-includes/init.php';
include_once '../../../function-includes/genericfunctions.php';
include_once '../../../function-includes/allocationsfunctionsday.php';
include_once '../../../function-includes/AllocationsFunctionsEditing.php';

$intTeamID = $_REQUEST['teamId'];
$date = $_REQUEST['date'];

$week = bbcweeknumber($date);
$day = getdayofweek($date);

$pdo = OpenDBLinkA7();

// Lock the day for this Team.
 
try {
    $query = "UPDATE Allocations
    SET isEdited = 0
    WHERE (WeekNumber = ?)
    AND (iDay = ?) 
    AND (SchedulingTeamId = ?)
    AND isEdited = 1";
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(1, $week, PDO::PARAM_INT);
	  $stmt->bindParam(2, $day, PDO::PARAM_INT);
	  $stmt->bindParam(3, $intTeamID, PDO::PARAM_INT);
    $stmt->execute(); 
} catch (PDOException $e) {
    logger()->critical('DB Error', (array) $e);
  }
//accept all edits

try {
  $updatePublish="UPDATE Allocations_publish
  SET isEdited = 0
  WHERE (WeekNumber = ?)
  AND (iDay = ?) 
  AND (SchedulingTeamId = ?)
  AND isEdited = 1";
  $stmt = $pdo->prepare($updatePublish);
  $stmt->bindParam(1, $week, PDO::PARAM_INT);
  $stmt->bindParam(2, $day, PDO::PARAM_INT);
  $stmt->bindParam(3, $intTeamID, PDO::PARAM_INT);
  $stmt->execute();
} catch (PDOException $e) {
    logger()->critical('DB Error', (array) $e);
  }

	
?>
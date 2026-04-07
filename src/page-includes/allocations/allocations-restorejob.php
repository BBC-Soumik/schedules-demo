<?php
session_start();
include_once '../../function-includes/init.php';
include_once '../../function-includes/genericfunctions.php';

$strUser = isset($_SESSION['user']['user']) && !empty($_SESSION['user']['user']) ?  $_SESSION['user']['user'] : $_COOKIE['editWeeklyUserNetLogin'];
$intjobid = $_REQUEST['jobid'];
$pdo = OpenDBLinkA7();
$query = "SELECT ID as AllocationID, SchedulingTeamId
            FROM Allocations_jobs
            WHERE (ID = $intjobid)";
	$stmt = $pdo->prepare($query);
    $stmt->bindParam(1, $intDutyID, PDO::PARAM_INT);
    $stmt->execute();             
    $rsAllocations = $stmt->fetchall(PDO::FETCH_ASSOC);	
    foreach ($rsAllocations as $row ) {
	$intAllocationID = $row['AllocationID'];
	$intTeamID = $row['SchedulingTeamId'];
    }
$jobhistory= 'This Job was restored because the underlying Duty was also restored by '.$_SESSION['user']['FullName'].' on '.date("jS M Y").' at '.date("H:i").'<hr>';
$jobhistory = escapeSingleQuotes($jobhistory); 

    $query = "UPDATE Allocations_jobs SET isActive = 1 WHERE (ID = $intjobid)";         
    $stmt = $pdo->prepare($query);
    $stmt->execute();
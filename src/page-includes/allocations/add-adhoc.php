<?php 
if (session_status() == PHP_SESSION_NONE) {
	session_start();
}
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Symfony\Component\HttpFoundation\Request;
ini_set("zlib.output_compression", 1);
include_once '../../function-includes/DBHelper.php';
include_once '../../function-includes/helpers.php';
include_once '../../function-includes/DB_Functions.php';
include_once '../../function-includes/genericfunctions.php';
include_once  'weekly/service/AllocationRepository.php';
 
$repository = new AllocationRepository();
$request = Request::createFromGlobals();

if($_REQUEST['task'] == 'addAdhocJob') { 
	$StaffID = trim($_REQUEST["StaffID"]); 
	$StartDate = trim($_REQUEST["StartDate"]);
	$StartDate = (new Carbon( $StartDate));
	$EndDate = trim($_REQUEST["EndDate"]);
	$EndDate = (new Carbon( $EndDate));
	$StartTime = $_REQUEST["StartTime"];
	$EndTime = $_REQUEST["EndTime"];	
	$Dutyname = trim($_REQUEST["DutyName"]);
	$SchedulingTeamID = trim($_REQUEST["SchedulingTeamID"]);
	$dutyColorId = trim($_REQUEST["DutyColorID"]);
	$Comment = ($_REQUEST["Comment"] != '') ? trim($_REQUEST["Comment"]) : NULL;
	$breakTimeHour = $_REQUEST["breakTimeHour"];
    $breakTimeMinute = $_REQUEST["breakTimeMinute"];
	$isNeedCovering =  $_REQUEST['isNeedCovering'];
    $strBreakTime = (($breakTimeHour * 3600) + ($breakTimeMinute * 60));

	if($StartTime < $EndTime) {
		$duration = $EndTime - $StartTime;
	} else {
		$duration = (86400 - $StartTime) + $EndTime;
	}

	if($StartTime == 0 && $EndTime == 0) {
		$EndTime = 86400;
	}
	
	$pdo = OpenDBLinkA7();
    $current_User = isset($_SESSION['user']['UserID']) && !empty($_SESSION['user']['UserID']) ? $_SESSION['user']['UserID'] : $_COOKIE['editWeeklyUserId'];
	if($strBreakTime > $duration) {
		$resultJson = "BreakTime-Error";
		echo $resultJson;
		return;
	}

	//Validation: -	Adhoc Duty with same name cannot be created for a person if that person already has an adhoc duty with same name for a day/days.
	try{
		$sql = "SELECT count(AdhocID) as totaladhocduty FROM adhoc_duty WHERE 
				SchedulingTeamID= :SchedulingTeamID 
				AND StaffID = :StaffID 
				AND StartDate >= :StartDate 
				AND EndDate <= :EndDate";
		$stmt = $pdo->prepare($sql);
		$stmt->bindValue(':SchedulingTeamID', $SchedulingTeamID, PDO::PARAM_INT);
        $stmt->bindValue(':StaffID', $StaffID, PDO::PARAM_INT);
		$stmt->bindValue(':StartDate', $StartDate, PDO::PARAM_STR);
		$stmt->bindValue(':EndDate', $EndDate, PDO::PARAM_STR);
		
	    $stmt->execute();
		$row = $stmt->fetch(PDO::FETCH_ASSOC);
		if(isset($row['totaladhocduty']) && ($row['totaladhocduty'] > 0)){
			$resultJson = "StaffID-DutyName-Error";
			echo $resultJson;
			return;
		}
	} catch(PDOException $e) {
		$resultJson = $e->getMessage();
		echo $resultJson;
		return;
	}
	
	//Validation: Adhoc duty cannot be created if the week is already created for the selected team.
	try {
		$sql = "SELECT DISTINCT WeekNumber from Allocations_published_weeks AP
		INNER JOIN TimeDimension td ON td.ixYearWeek = ap.WeekNumber WHERE ap.SchedulingTeamID = ? and td.ddatetime between Convert(datetime,?, 101) and Convert(datetime, ?, 101)";

		$stmt = $pdo->prepare($sql);
		$stmt->bindParam(1, $SchedulingTeamID, PDO::PARAM_INT);
        $stmt->bindParam(2, $StartDate, PDO::PARAM_STR);
		$stmt->bindParam(3, $EndDate, PDO::PARAM_STR);
		
	    $stmt->execute();
		$result = $stmt->fetchAll(PDO::FETCH_ASSOC);
		
		if(count($result) > 0 ){
			$resultJson = "Allocations-Exist-Error";
			echo $resultJson;
			return;
		}
	} catch(PDOException $e) {
		$resultJson = $e->getMessage();
		echo $resultJson;
		return;
	}
	$sessUserId = isset($_SESSION['user']['UserID']) && !empty($_SESSION['user']['UserID']) ? $_SESSION['user']['UserID'] : $_COOKIE['editWeeklyUserId'];

	// Creating transaction per day for the selected range and inserting into adhoc_duty.
	try{
		$pdo->beginTransaction();
		$period = new CarbonPeriod($StartDate,$EndDate);
		foreach($period->toArray() as $date) {
			
			$sql = "INSERT INTO adhoc_duty
				(
				StaffID,
				StartDate,
				EndDate,
				StartTime,
				EndTime,
				DutyName,
				SchedulingTeamID,
				Comment,
				UpdatedBy,
				UpdatedDate,
				DutyColourID,
				BreakTime,
				Duration,
				CreatedDate,
				CreatedBy,
				IsNeedCovering
				)
				values ('".$StaffID."','".$date."' ,'".$date."','".$StartTime."', '".$EndTime."', '".$Dutyname."', '".$SchedulingTeamID."',:Comment, '".$current_User."',GETUTCDATE(), '".$dutyColorId."', '".$strBreakTime."', '".$duration."',GETUTCDATE(),'".$current_User."', " . $isNeedCovering . ")";
			$stmt = $pdo->prepare($sql);
			$stmt->bindValue(':Comment', $Comment, PDO::PARAM_STR);
			if($stmt->execute()){
				$strQueryLastId = "SELECT TOP 1 AdhocID FROM adhoc_duty (NOLOCK) ORDER BY AdhocID DESC";
		        $stmtLastId = $pdo->prepare($strQueryLastId);
		        $stmtLastId->execute();
		        $resLastId = $stmtLastId->fetch(PDO::FETCH_ASSOC);
		        $lastAhdutyId = $resLastId['AdhocID'];
		        
				$ah_history = 'Created at '.date("H:i").' On '.date("d/m/Y").' by '.$_SESSION['user']['FullName']. '. Ad Hoc Duty : '.$Dutyname;
				$request->request->set('attributeId', $lastAhdutyId);
				$request->request->set('historyType', 11);
				$request->request->set('userId', $sessUserId);
				$request->request->set('message', $ah_history);
				$historyLog = $repository->addAllocationHistory($request);
			}
		}
		$pdo->commit();
		$resultJson =   'SUCCESS';
	}
	catch(PDOException $e){
		$pdo->rollBack();
		$resultJson = $e->getMessage();
	}
	echo  $resultJson;
	return;

}

if($_REQUEST['task'] == 'getStaffTeam') {
	
	$startdate = trim($_REQUEST["startDate"]); 
	$enddate = trim($_REQUEST["endDate"]);
	$team_id = trim($_REQUEST["schedulingTeamId"]);	
	try{
		$pdo = OpenDBLinkA7();
			$sql = "SELECT DISTINCT spl.ScheduledPersonID, CASE WHEN (sp.DisplayName IS NULL) THEN CASE WHEN (sd.PreferredForename IS NULL or sd.PreferredForename = '')
			THEN (sd.Forename + '' + sd.Surname) ELSE (sd.PreferredForename + '' + sd.Surname) END
			ELSE sp.DisplayName END AS FullName 
			FROM ScheduledPersonTeam_LINK as spl WITH (NOLOCK)
			INNER JOIN ScheduledPeople as sp WITH (NOLOCK) ON sp.ScheduledPersonID = spl.ScheduledPersonID
			LEFT JOIN StaffDetails sd ON sp.StaffDetailsID = sd.StaffID
				WHERE  spl.TeamID = '".$team_id."' 
				AND (spl.StartDate <= CONVERT(DATETIME, '".$startdate."', 102)) 
				AND (spl.EndDate >= CONVERT(DATETIME, '".$enddate."', 102))
				AND spl.IsHomeTeam = 1 AND spl.scheduledType = 1
				ORDER BY FullName";
		$stmt = $pdo->prepare($sql);
		$stmt->execute();
		$result = $stmt->fetchAll(PDO::FETCH_ASSOC);
		$response_array = array('status' => 'success', 'result' => (array)$result);
		header('Content-type: application/json');
		echo json_encode($response_array);
	}
	catch(PDOException $e) {
		logger()->critical('DB Error', (array) $e);
   }
}

if($_REQUEST['task'] == 'adGetWeekNumber') {
	$selDate = $_REQUEST['seldate'];
	$getWeekandDayArr = GetAllocationWeekandDay($selDate);
	if($getWeekandDayArr) {
		$ixWeek = str_pad( (int) $getWeekandDayArr['ixWeekInYear'], 2, '0', STR_PAD_LEFT);
		$getWeekandDayArr['weekNumber'] = $ixWeek."/".(int) $getWeekandDayArr['ixYear'];
		$getWeekandDayArr['sDayName'] = $getWeekandDayArr['sDayName'];
	} else {
		$getWeekandDayArr['weekNumber'] = '';
		$getWeekandDayArr['sDayName'] = '';
	}
	echo json_encode($getWeekandDayArr);
}
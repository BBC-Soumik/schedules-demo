<?
session_start();
include_once '../../function-includes/gcommon-tw/enericfunctions.php';
include_once '../../function-includes/DB_Functions.php';
include_once '../../function-includes/rota_functions.php';

$intDutyID = $_REQUEST['DutyID'];
$intDutyTypeID = $_REQUEST['DutyTypeID'];
$intRotaID = $_REQUEST['RotaID'];
$intDayOfRota = $_REQUEST['DayOfRota'];
$intWeekID = $_REQUEST['WeekID'];
$intAssigned = $_REQUEST['IsAssigned'];
$intTemplate = $_REQUEST['IsTemplate'];


    $intStatus = DropDutyOnRota($intDutyID, $intRotaID, $intDayOfRota, $intWeekID, $intAssigned, $intTemplate);
    $response_array = array('status' => 'success', 'sqlstatus' => $intStatus); 
    header('Content-type: application/json');
    echo json_encode($response_array);



<?
session_start();

include_once '../../function-includes/genericfunctions.php';
include_once '../../function-includes/DBHelper.php';
include_once '../../function-includes/DB_Functions.php';
include_once '../../function-includes/rota_functions.php';

$intAreaID = $_SESSION['user']['AreaID'];
$rsRotas = ListAllRotas($intAreaID);  

$intRotaID = $_REQUEST["id"];

?>


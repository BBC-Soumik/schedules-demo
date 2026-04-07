<?php
 session_start();
require_once '../../vendor/autoload.php';
$intOrder = $_REQUEST['order'];
$_SESSION['dailyorder'] = $intOrder;                        
?>
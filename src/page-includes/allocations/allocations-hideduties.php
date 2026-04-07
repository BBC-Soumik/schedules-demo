<?php
session_start();
$action = $_REQUEST["action"];
$_SESSION['hideduties'] = $action;

?>
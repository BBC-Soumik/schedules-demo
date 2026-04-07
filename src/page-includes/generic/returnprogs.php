<?php

include_once '../../function-includes/genericfunctions.php';
include_once '../../function-includes/DB_Functions.php';
$strTerm = $_REQUEST['term'];

$rs = GetAllProgrammesBySearchTerm($strTerm);
$intCount = 0;
while ($row=mssql_fetch_assoc($rs)) {
  $arrProgs[$intCount]['id'] = $row['ID'];
  $arrProgs[$intCount]['value'] = $row['Programme'];
  $intCount++;
}
if (isset($arrProgs)) {
  $encoded = json_encode($arrProgs); 
  if ($encoded!='[false]') {
    echo $encoded;
  }
}
 
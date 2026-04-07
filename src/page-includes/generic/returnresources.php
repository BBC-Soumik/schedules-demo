<?php

include_once '../../function-includes/genericfunctions.php';
include_once '../../function-includes/DB_Functions.php';
$strTerm = $_REQUEST['term'];

$rs = GetAllResourcesBySearchTerm($strTerm);

$intCount = 0;
while ($row=mssql_fetch_assoc($rs)) {
  $arrResources[$intCount]['id'] = $row['id'];
  $arrResources[$intCount]['value'] = $row['ResourceName'];
  $intCount++;
}
if (isset($arrResources)) {
  $encoded = json_encode($arrResources); 
  if ($encoded!='[false]') {
    echo $encoded;
  }
}
 
<?php

include_once '../../function-includes/genericfunctions.php';

$strTerm = $_REQUEST['term'];
// Open the database
$link = OpenDBLink();
// Set the statement to use
$stmt = mssql_init('usp_get_SAPChargeCodes', $link);
// The parameters
mssql_bind($stmt, '@Term',  $strTerm,   SQLVARCHAR,  false,  false,  60);
//Do it
$rs = mssql_execute($stmt);

$intCount = 0;
while ($row=mssql_fetch_assoc($rs)) {
  $arrStaff[$intCount]['id'] = $intCount;
  $arrStaff[$intCount]['value'] = $row['sap_charge_code'];
  $intCount++;
}

$encoded = json_encode($arrStaff); 
if ($encoded!='[false]') {
  echo $encoded;
}

 
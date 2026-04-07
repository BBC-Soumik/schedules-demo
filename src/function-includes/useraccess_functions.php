<?php

function GetUserAccessPerms ($intUserID, $intAreaID, $intAdmin) {
  // ##########################################################################################################################
  // ################### Function to get all the User Form Info                   #############################################
  // ################### Requires User ID                                         #############################################
  // ################### Returns All fields related                               #############################################
  // ###################                                                          #############################################
  // ########################################################################################################################## 

  $intFormID = 0;
  
  // Open the database
  $link = OpenDBLinkA7();
  // Set the statement to use
  $stmt = mssql_init('usp_get_UserPerms', $link);
  // The parameters
  mssql_bind($stmt, '@staffid', $intUserID, SQLINT4,  false,  false,  60);
  mssql_bind($stmt, '@areaid', $intAreaID, SQLINT4,  false,  false,  60);
  mssql_bind($stmt, '@formid', $intFormID, SQLINT4,  false,  false,  60);
  mssql_bind($stmt, '@isadmin', $intAdmin, SQLINT4,  false,  false,  60);
  //Do it
  $rsUserPerms = mssql_execute($stmt);
  return($rsUserPerms);
} 

function CheckUserAccessPerms ($intFormID) {
  // ##########################################################################################################################
  // ################### Function to get all the User Form Info                   #############################################
  // ################### Requires User ID                                         #############################################
  // ################### Returns All fields related                               #############################################
  // ###################                                                          #############################################
  // ########################################################################################################################## 

  $intUserID = isset($_SESSION['user']['UserID']) && !empty($_SESSION['user']['UserID']) ? $_SESSION['user']['UserID'] : $_COOKIE['editWeeklyUserId'];
  $strCurrUser = $_SESSION['user']['FullName'];
  $intAreaID = $_SESSION['user']['AreaID'];
  $intAdmin = 0;
  
  // Open the database
  $link = OpenDBLinkA7();
  // Set the statement to use
  $stmt = mssql_init('usp_check_UserPerms', $link);
  // The parameters
  mssql_bind($stmt, '@staffid', $intUserID, SQLINT4,  false,  false,  60);
  mssql_bind($stmt, '@areaid', $intAreaID, SQLINT4,  false,  false,  60);
  mssql_bind($stmt, '@formid', $intFormID, SQLINT4,  false,  false,  60);
  mssql_bind($stmt, '@isadmin', $intAdmin, SQLINT4,  false,  false,  60);
  //Do it
  $rsUserPerms = mssql_execute($stmt);
  return($rsUserPerms);
}

function GetPagePerms($intUserID, $intAreaID, $intAdmin) {
    // Open the database
    $pdo = OpenDBLinkA7();
    // Set the statement to use
    $sql = "exec [dbo].[usp_get_UserPerms] ?,?,?,?";
    $stmt = $pdo->prepare($sql );
    $stmt->bindParam(1, $intUserID, PDO::PARAM_INT);
    $stmt->bindParam(2, $intAreaID, PDO::PARAM_INT);
    $stmt->bindParam(3, $intFormID, PDO::PARAM_INT);
    $stmt->bindParam(4, $intAdmin, PDO::PARAM_INT);
    $stmt->execute();
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $results = json_encode($result);
    return $results;
}



?>
<?php
function ListAllUsers($intUserID = 0, $strLogon = '') {
  // ##########################################################################################################################
  // ################### Function to return one or more users from the user table #############################################
  // ################### Not passing any parameters will return all users         #############################################
  //#################### Passing a UserID will return one user                    #############################################
  //#################### Passing a Netwotk Logon will return one user             #############################################
  // ##########################################################################################################################

  $link = OpenDBLink();                               // Open the database
  $stmt = mssql_init('usp_get_userdetails', $link);         // Set the statement to use
  // The parameters
  mssql_bind($stmt, '@Login',  $strLogon,      SQLVARCHAR,  false,  false,  60);
  mssql_bind($stmt, '@UserID',    $intUserID,     SQLINT4,     false,  false,  60);    

  //Do it
  $rsUsers = mssql_execute($stmt);
  return($rsUsers);
}

function GetUserDefaults($strUser) {
  // ##########################################################################################################################
  // ################### Function to get the information on a user                #############################################
  // ################### Requires Nework Logon                                    #############################################
  // ################### Returns User ID, Staff Number, Forename, Surname        #############################################
  // ################### The Default Area ID, The Default Area Name               #############################################
  // ##########################################################################################################################
  
  // Open the database
  $link = OpenDBLink();
  // Set the statement to use
  $stmt = mssql_init('usp_get_UserDefaultsByNetLogon', $link);
  // The parameters
  mssql_bind($stmt, '@netlogon',  $strUser,   SQLVARCHAR,  false,  false,  20);
  //Do it
  $rsUser = mssql_execute($stmt);

return ($rsUser);
}    

function GetFullNameFromID($intUserID) {
  // ##########################################################################################################################
  // ################### Function to get the information on a user                #############################################
  // ################### Requires Nework Logon                                    #############################################
  // ################### Returns User ID, Staff Number, Forename, Surname        #############################################
  // ################### The Default Area ID, The Default Area Name               #############################################
  // ##########################################################################################################################
  
  // Open the database
  $link = OpenDBLink();
  // Set the statement to use
  $stmt = mssql_init('usp_get_FullNameFromID', $link);
  // The parameters
  mssql_bind($stmt, '@staffid',  $intUserID,   SQLVARCHAR,  false,  false,  20);
  //Do it
  $rsUser = mssql_execute($stmt);
  $row = mssql_fetch_array($rsUser); 
  $strName = $row['Forename'].' '.$row['Surname'];
  
  return ($strName);
} 
function AddStaffToArea ($intStaffID, $intArea, $intDefault) {
  // Open the database
  $link = OpenDBLink();
   
  // Set the statement to use
  $stmt = mssql_init('usp_INS_AddStaffToArea', $link);
  // The parameters
  mssql_bind($stmt, '@staffid',     $intStaffID,    SQLINT4,  false,  false,  60);
  mssql_bind($stmt, '@areaid',      $intArea,       SQLINT4,  false,  false,  60);
  mssql_bind($stmt, '@default',     $intDefault,    SQLINT4,  false,  false,  60);

 //Do it
  mssql_execute($stmt); 
  
}
function AddStaffMember ($intStaffID, $intArea) {
  // Open the database
  $link = OpenDBLink();
  // Get the info from Team Pay   
  // Set the statement to use
  $stmt = mssql_init('usp_GET_StaffDetailsFromTeamPay', $link);
  mssql_bind($stmt, '@staffid',     $intStaffID,    SQLINT4,  false,  false,  60);
  $rsStaff = mssql_execute($stmt);
  $row = mssql_fetch_array($rsStaff); 
   
  $strNetLogin = $row['NetLogin'];
  $strStaffNumber = $row['StaffNumber'];
  $strEmpNumber = $row['EmpNumber'];
  $strSurname = $row['Surname'];
  $strForename = $row['Forename'];
  $strPreferredForename = $row['PreferredForename'];
  mssql_free_statement($stmt);
  //Now Insert the record and get the returned New ID

  $strFullName = $_SESSION['user']['FullName'];
  $strHistory = 'Added on '.date("jS F Y").' at '.date("H:i").' by '.$strFullName.'<br>';

  $stmt = mssql_init('usp_INS_StaffMember', $link);
  mssql_bind($stmt, '@TeamPayStaffID',      $intStaffID,            SQLINT4,  false,  false,  60);
  mssql_bind($stmt, '@EmpNumber',           $strEmpNumber,          SQLINT4,  false,  false,  60);
  mssql_bind($stmt, '@StaffNumber',         $strStaffNumber,        SQLVARCHAR,  false,  false,  7);  
  mssql_bind($stmt, '@Surname',             $strSurname,            SQLVARCHAR,  false,  false,  50); 
  mssql_bind($stmt, '@Forename',            $strForename,           SQLVARCHAR,  false,  false,  50); 
  mssql_bind($stmt, '@PrefForename',        $strPreferredForename,  SQLVARCHAR,  false,  false,  50); 
  mssql_bind($stmt, '@NetLogin',            $strNetLogin,           SQLVARCHAR,  false,  false,  10); 
  mssql_bind($stmt, '@History',             $strHistory,            SQLVARCHAR,  false,  false,  1000); 
  
  $rsStaffID = mssql_execute($stmt);
  $row = mssql_fetch_array($rsStaffID); 

  $intTeamWorkID = $row['computed'];
  AddStaffToArea ($intTeamWorkID, $intArea, 1);    
  
}

function GetStaffAndTeam($strUser) {

  // ##########################################################################################################################
  // ################### Function to get the information on a user                #############################################
  // ################### Requires Nework Logon                                    #############################################
  // ################### Returns Staff ID, Staff Number, Forename, Surname        #############################################
  // ################### The Default Area ID, The Default Area Name               #############################################
  // ##########################################################################################################################
  // Open the database
  $pdo = OpenDBLinkA7();
  
  // Set the statement to use
  $sql = "exec [dbo].[USP_Get_UserRolePermission] ?";
  $stmt = $pdo->prepare($sql);
  $stmt->bindParam(1, $strUser, PDO::PARAM_STR);
  $stmt->execute();
  $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
  $results = json_encode($result);
  return $results;
}



function GetAllJobTypes () {
  $rsJobTypes = array();
  // Open the database
  $pdo = OpenDBLinkA7();

  // Set the statement to use
  $sql = "exec [dbo].[usp_get_AllJobTypes]";
  $stmt = $pdo->prepare($sql);
  // The parameters
  //None
    $stmt->execute();
  $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
  $rsJobTypes = json_encode($result);
   return $rsJobTypes;
}

function GetAllProgrammesBySearchTerm ($strTerm) {
  // ##########################################################################################################################
  // ################### Function to Get A list of all programmes                 #############################################
  // ################### No Parameters                                            #############################################
  // ################### Returns Programme ID                                     #############################################
  // ################### and Programme Name                                       #############################################
  // ########################################################################################################################## 
  // Open the database
  $link = OpenDBLink();
  // Set the statement to use
  $stmt = mssql_init('usp_GET_AllProgrammes_BySearchTerm', $link);
  // The parameters
  mssql_bind($stmt, '@term',  $strTerm,   SQLVARCHAR,  false,  false,  60);
  //Do it
  $rsProgrammes = mssql_execute($stmt);

  return ($rsProgrammes);

} 
 

function  GetProgrammesList($strTerm = null, $intProgID = 0) {
  // ##########################################################################################################################
  // ################### Function to List Programmes                              #############################################
  // ################### Parameters: If term is set returns wildcard match        #############################################
  // ################### against programme. If ID is set returns 1 record         #############################################
  // ###################                                                          #############################################
  // ########################################################################################################################## 
  $link = OpenDBLink();                                                           // Open the database                                                                                
  $stmt = mssql_init('usp_GET_ProgrammeList', $link);
  
  // The parameters 
  mssql_bind($stmt, '@Term',  $strTerm,         SQLVARCHAR,  false,  false,  60);
  mssql_bind($stmt, '@ProgID', $intProgID,      SQLINT4,     false,  false,  4);      
  //Do it
  $rsProgs = mssql_execute($stmt);

  return($rsProgs); 
}

function  GetUserFields($intTableID) {
  // ##########################################################################################################################
  // ################### Function to get User Fields                              #############################################
  // ################### Returns the Item (ID) and  label                         #############################################
  // ################### Then sets the session variable                           #############################################
  // ###################                                                          #############################################
  // ##########################################################################################################################
  $intAreaID = $_SESSION['user']['AreaID'];
  // Open the database
  $pdo = OpenDBLinkA7();
  // Set the statement to use
  $sql = "exec [dbo].[usp_GET_AdditionalFields] ?,?";
  $stmt = $pdo->prepare($sql);
  // The parameters
  $stmt->bindParam(1, $intTableID, PDO::PARAM_INT);
  $stmt->bindParam(2, $intAreaID, PDO::PARAM_INT);
  $stmt->execute();
  $arrSession = $stmt->fetchAll(PDO::FETCH_ASSOC);

  $arrtables = array("1" => "JobsUserFields" );
  if(!empty($arrSession)) {
    $rowcount = count($arrSession);
  }
  else{
    $rowcount = 1;
  }
  for($row = 0; $row < $rowcount; $row++) {
    if (isset($arrSession)) {
      $_SESSION[$arrtables[$intTableID]] = $arrSession[$row];
    } else {                   // Set a default (0) to stop thos being called again!!
      $_SESSION[$arrtables[$intTableID]] = null;
    }
  }
}

function GetAllResourcesBySearchTerm ($strTerm) {
  // ##########################################################################################################################
  // ################### Function to Get A list of all resources                 #############################################
  // ################### No Parameters                                            #############################################
  // ################### Returns Programme ID                                     #############################################
  // ################### and Programme Name                                       #############################################
  // ########################################################################################################################## 
  // Open the database
  $link = OpenDBLink();
  // Set the statement to use
  $stmt = mssql_init('usp_GET_AllResourcesBySearchTerm', $link);
  // The parameters
  mssql_bind($stmt, '@term',  $strTerm,   SQLVARCHAR,  false,  false,  60);
  //Do it
  $rsResources = mssql_execute($stmt);

  return ($rsResources);

} 
function ListAllMasterDuties ($intAreaID, $intDutyTypeID, $intArchived, $teamIds = null, $strsearch = '')  {
  // ##########################################################################################################################
  // ################### List all Master Duties by Area                           #############################################
  // ################### Parameters: Area ID                                      #############################################
  // ################### Returns Master Duties                                    #############################################
  // ###################                                                          #############################################
  // ########################################################################################################################## 
  // Open the database
  $pdo = OpenDBLinkA7();
  // Set the statement to use
  $sql = "exec [dbo].[usp_GET_MasterDutiesReal] ?,?,?,?,?";
  $stmt = $pdo->prepare($sql);
  // The parameters
  $stmt->bindParam(1, $intAreaID, PDO::PARAM_INT);
  $stmt->bindParam(2, $intDutyTypeID, PDO::PARAM_INT);
  $stmt->bindParam(3, $intArchived, PDO::PARAM_INT);
  $stmt->bindParam(4, $teamIds, PDO::PARAM_STR);
  $stmt->bindParam(5, $strsearch, PDO::PARAM_STR);

  $stmt->execute();
  $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
  $jsonresult = json_encode($result);
  return $jsonresult;
}

function ListAllMasterDutiesIntoArray ($intAreaID, $intDutyTypeID)  {
$rsDuties = ListAllMasterDuties($intAreaID, $intDutyTypeID);

if (isset($rsDuties)) {

  while ($row = mssql_fetch_array($rsDuties)) {  
    $arrDuties[$row['id']]['DutyName'] = $row['DutyName'];
    $arrDuties[$row['id']]['StartTime'] = $row['StartTime']; 
    $arrDuties[$row['id']]['EndTime'] = $row['EndTime'];
    $arrDuties[$row['id']]['Duration'] = $row['Duration'];
    $arrDuties[$row['id']]['WindowDuration'] = $row['WindowDuration'];
    $arrDuties[$row['id']]['StartDate'] = $row['StartDate']; 
    $arrDuties[$row['id']]['EndDate'] = $row['EndDate'];
    $arrDuties[$row['id']]['backcolour'] = $row['ColourBackground'];
    $arrDuties[$row['id']]['forecolour'] = $row['ColourFont'];
    $arrDuties[$row['id']]['dotw'] = $row['dotw'];
    $arrDuties[$row['id']]['lastmoddate'] = $row['LastModDate'];
    $arrDuties[$row['id']]['dutyhasjobs'] = 1;
    $arrDuties[$row['id']]['d0'] = $row['Sat'];
    $arrDuties[$row['id']]['d1'] = $row['Sun'];
    $arrDuties[$row['id']]['d2'] = $row['Mon'];
    $arrDuties[$row['id']]['d3'] = $row['Tue'];
    $arrDuties[$row['id']]['d4'] = $row['Wed'];
    $arrDuties[$row['id']]['d5'] = $row['Thu'];
    $arrDuties[$row['id']]['d6'] = $row['Fri'];

    
    if (!is_null($row['JobID'])) {
      $arrDuties[$row['id']]['jobs'][$row['JobID']]['JobTypeID'] = $row['JobTypeID'];
      $arrDuties[$row['id']]['jobs'][$row['JobID']]['Job'] = $row['Job'];
      $arrDuties[$row['id']]['jobs'][$row['JobID']]['JobStartTime'] = $row['JobStartTime'];
      $arrDuties[$row['id']]['jobs'][$row['JobID']]['JobEndTime'] = $row['JobEndTime'];
      if (is_null($row['JobBackColour'])) {
        $arrDuties[$row['id']]['jobs'][$row['JobID']]['JobBackColour'] = 'dddddd';
      }
      else {      
        $arrDuties[$row['id']]['jobs'][$row['JobID']]['JobBackColour'] = $row['JobBackColour'];    
      } 
      if (is_null($row['JobBackColour'])) {
        $arrDuties[$row['id']]['jobs'][$row['JobID']]['JobForeColour'] = '000000';
      }
      else {      
        $arrDuties[$row['id']]['jobs'][$row['JobID']]['JobForeColour'] = $row['JobForeColour'];       
      }
    }
    else {
      $arrDuties[$row['id']]['dutyhasjobs'] = 0;
    }
  }
}

 return($arrDuties);

}



function ListAllMasterDutiesForRota ($intAreaID, $intDutyTypeID, $intArchived, $strSearchText, $strTeams)  {
  // ##########################################################################################################################
  // ################### List all Master Duties by Area                           #############################################
  // ################### Parameters: Area ID                                      #############################################
  // ################### Returns Master Duties                                    #############################################
  // ###################                                                          #############################################
  // ########################################################################################################################## 
  // Open the database
  $pdo = OpenDBLinkA7();
  // Set the statement to use
  $sql = "exec [dbo].[usp_GET_RotaMasterDuties] ?,?,?,?,?";
  $stmt = $pdo->prepare($sql);
  // The parameters
  $stmt->bindParam(1, $intAreaID, PDO::PARAM_INT);
  $stmt->bindParam(2, $intDutyTypeID, PDO::PARAM_INT);
  $stmt->bindParam(3, $intArchived, PDO::PARAM_INT);
  $stmt->bindParam(4, $strSearchText, PDO::PARAM_STR);
  $stmt->bindParam(5, $strTeams, PDO::PARAM_STR);
  $stmt->execute();
  $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
  $jsonresult = json_encode($result);
  return $jsonresult;
}

function ListAllMiscDuties ($intAreaID)  {
  // ##########################################################################################################################
  // ################### List all Master Duties by Area                           #############################################
  // ################### Parameters: Area ID                                      #############################################
  // ################### Returns Master Duties                                    #############################################
  // ###################                                                          #############################################
  // ########################################################################################################################## 
  $intUserID = isset($_SESSION['user']['UserID']) && !empty($_SESSION['user']['UserID']) ? $_SESSION['user']['UserID'] : $_COOKIE['editWeeklyUserId'];
  $link = OpenDBLink();                                                           // Open the database                                                                                  
  $stmt = mssql_init('usp_GET_MasterDutiesMisc', $link);
  // The parameters 
  mssql_bind($stmt, '@areaid', $intAreaID,     SQLINT4,     false,  false,  60);   
  //Do it
  $rsMiscDuties = mssql_execute($stmt);

  return ($rsMiscDuties);
}

function ListAllAreasAtoZ () { 
  // Open the database
  $link = OpenDBLink();
  // Set the statement to use                                    Gat a list of all areas....
  $stmt = mssql_init('usp_get_AllAreasAtoZ', $link);
  // The parameters
  // None in this case
  //Do it
  $rs = mssql_execute($stmt);
  return ($rs);
}

function GetAreasByStaffID ($intStaffID, $intDefault = 0) {
  // get the staff areas
  // Open the database
  $link = OpenDBLink();
  // Set the statement to use                                    Gat a list of all areas....
  $stmt = mssql_init('usp_GET_Areas_by_StaffID', $link);
  // The parameters
  mssql_bind($stmt, '@staffid',  $intStaffID,   SQLINT2,  false,  false,  60);
  mssql_bind($stmt, '@default',  $intDefault,   SQLINT2,  false,  false,  60);
  //Do it
  $rs = mssql_execute($stmt);
  return ($rs);

}

function GetUserAreaList ($intType, $intUserID) {
  // ##########################################################################################################################
  // ################### Function to get all the Areas                            #############################################
  // ################### Requires no parameters                                   #############################################
  // ################### Returns All fields related                               #############################################
  // ###################                                                          #############################################
  // ##########################################################################################################################

  // Open the database
  $pdo = OpenDBLinkA7();
  // Set the statement to use
  $sql = "exec [dbo].[usp_get_UserAreaList] ?,?";
  $stmt = $pdo->prepare($sql);
  $stmt->bindParam(1, $intType, PDO::PARAM_INT);
  $stmt->bindParam(2, $intUserID, PDO::PARAM_INT);
  $stmt->execute();
  $result = $stmt->fetchall(PDO::FETCH_ASSOC);
  if(count($result) == 1){
    $results = $result[0];
  }
  else {
    $results = $result;
  }
  return $results;
}

function PopulateAreasDropDown ($rs, $intAreaID = 0) {
    $area_options="";
    $countrow = count($rs);
    for($row = 0; $row < $countrow; $row++){

        $intID = $rs[$row]["ID"];
        $intAreaID = $rs[$row]["AreaName"];
        if ($intID == $intAreaID) {
          $area_options.='<option value="'.$intID.'" selected>'.$intAreaID.'</option>';
        }
        else {
          $area_options.='<option value="'.$intID.'">'.$intAreaID.'</option>';
        }
    }
    if (isset($area_options)) {
        return($area_options);
    }
}

function GetUserAreaTeamsList ($intUserID, $intRoleId = 0) {
  // ##########################################################################################################################
  // ################### Function to get all the Teams for an Area                #############################################
  // ################### Requires no parameters                                   #############################################
  // ################### Returns All fields related                               #############################################
  // ###################                                                          #############################################
  // ########################################################################################################################## 
  // Open the database
  $pdo = OpenDBLinkA7();
  // Set the statement to use
  $sql = "exec [dbo].[usp_get_GetUserTeamList] ?,?";
  $stmt = $pdo->prepare($sql);
  $stmt->bindParam(1, $intUserID, PDO::PARAM_INT);
  $stmt->bindParam(2, $intRoleId, PDO::PARAM_INT);
//  $stmt->bindParam(2, $intType, PDO::PARAM_INT);
  $stmt->execute();
  $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
  $jsonresult = json_encode($result);
  return $jsonresult;
}

function GetUserAreaTeamsListByFormId ($intUserID, $intRoleId = 0, $FormId) {
  
  // ##########################################################################################################################
  // ################### Function to get all the Teams for an Area                #############################################
  // ################### Requires no parameters                                   #############################################
  // ################### Returns All fields related                               #############################################
  // ###################                                                          #############################################
  // ##########################################################################################################################
  // Open the database
  $pdo = OpenDBLinkA7();
  // Set the statement to use
  $sql = "exec [dbo].[usp_get_GetUserTeamList_ByFormId] ?,?,?";
  $stmt = $pdo->prepare($sql);
  
  $stmt->bindParam(1, $intUserID, PDO::PARAM_INT);
  $stmt->bindParam(2, $intRoleId, PDO::PARAM_INT);
  $stmt->bindParam(3, $FormId, PDO::PARAM_INT);
  $stmt->execute();
  $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
  
  $jsonresult = json_encode($result);
  return $jsonresult;
}

function GetPersonAreaTeamsList ($intPersonID, $intAreaID) {
  // ##########################################################################################################################
  // ################### Function to get all the Teams for an Area                #############################################
  // ################### Requires no parameters                                   #############################################
  // ################### Returns All fields related                               #############################################
  // ###################                                                          #############################################
  // ########################################################################################################################## 

  // Open the database
  $pdo = OpenDBLinkA7();
  // Set the statement to use
  $sql = "exec [dbo].[usp_get_TeamsByStaffID] ?,?,?";
  $stmt = $pdo->prepare($sql);
  // The parameters
  $stmt->bindParam(1, $intPersonID, PDO::PARAM_INT);
  $stmt->bindParam(2, $intAreaID, PDO::PARAM_INT);
  $stmt->bindParam(3, $intType, PDO::PARAM_INT);
  $stmt->execute();
  $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
  $jsonresult = json_encode($result);
  return $jsonresult;
}

function GetPersonAreaLeaveTeamsList ($intPersonID, $intAreaID) {
  // ##########################################################################################################################
  // ################### Function to get all the Leave Teams for a Person         #############################################
  // ################### Requires no parameters                                   #############################################
  // ################### Returns All fields related                               #############################################
  // ###################                                                          #############################################
  // ########################################################################################################################## 
  // Open the database
  $pdo = OpenDBLinkA7();
  // Set the statement to use
  $sql = "exec [dbo].[usp_GET_LeaveTeamsByStaffID] ?,?";
  $stmt = $pdo->prepare($sql);
  $stmt->bindParam(1, $intPersonID, PDO::PARAM_INT);
  $stmt->bindParam(2, $intAreaID, PDO::PARAM_INT);
  $stmt->execute();
  $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
  $jsonresult = json_encode($result);
  return $jsonresult;
}

function GetAreaLeaveTeamsList ($intType, $intUserID, $intAreaID) {
  // ##########################################################################################################################
  // ################### Function to get all the Leave Teams for a Person         #############################################
  // ################### Requires no parameters                                   #############################################
  // ################### Returns All fields related                               #############################################
  // ###################                                                          #############################################
  // ########################################################################################################################## 

  // Open the database
  $pdo = OpenDBLinkA7();
  // Set the statement to use
  $sql = "exec [dbo].[usp_GET_AllLeaveTeamsByArea] ?";
  $stmt = $pdo->prepare($sql);
//  $stmt->bindParam(1, $intType, PDO::PARAM_INT);
//  $stmt->bindParam(2, $intUserID, PDO::PARAM_INT);
  $stmt->bindParam(1, $intAreaID, PDO::PARAM_INT);
  $stmt->execute();
  $result = $stmt->fetch(PDO::FETCH_ASSOC);
  $jsonresult = json_encode($result);
  return $jsonresult;
}

function AreaTeamsListToArray ($rsJson) {
    $rs = json_decode($rsJson,true);
    $arrTeams[$rs['id']]['areaid'] = $rs['AreaID'];
    $arrTeams[$rs['id']]['teamname'] = $rs['TeamName'];

    if (isset($arrTeams)) {
      return($arrTeams);
    }
}


function PopulateTeamsDropDown ($rsJson, $intTeamID = 0, $intShowAll = 1) {
  $rs = json_decode($rsJson,true);
  $team_options="";
  
  if ($intShowAll == 0) {
    if ($intTeamID == 0) {
      $team_options.='<option value="" selected>Select The Team</option>';
    }
    else {
      $team_options.='<option value="">Select The Team</option>';
    }
  }
  else {
    if ($intTeamID == 0) {
      $team_options.='<option value="0" selected>All Teams</option>';
    }
    else {
      $team_options.='<option value="0">All Teams</option>';
    }
  }
  if(!empty($rs)){
    $arraySize = count($rs);
  }
  else{
    $arraySize = 1;
  }
   for($row = 0; $row < $arraySize; $row++) {
    if ($rs[$row]["TeamID"] == $intTeamID) {
      $team_options.='<option value="'.$rs[$row]["TeamID"].'" title="'.$rs[$row]["TeamName"].'" defaultrotaweek="'.$rs[$row]["defaultNumberweeksRotaPattern"].'" selected>'.substr($rs[$row]["TeamName"],0,25).'</option>';
    }
    else {
      $team_options.='<option value="'.$rs[$row]["TeamID"].'" title="'.$rs[$row]["TeamName"].'" defaultrotaweek="'.$rs[$row]["defaultNumberweeksRotaPattern"].'">'.substr($rs[$row]["TeamName"],0,25).'</option>';
    }
  }

  if (isset($team_options)) {
    return($team_options);
  }
}


function GetUserAreaPeopleList ($intuserid,$TeamId) {
  // ##########################################################################################################################
  // ################### Function to get all the People for an Area               #############################################
  // ################### Requires no parameters                                   #############################################
  // ################### Returns All fields related                               #############################################
  // ###################                                                          #############################################
  // ########################################################################################################################## 
  $rsPeopleList = array();
  $rsPeopleListJson = null;
  // Open the database
  $pdo = OpenDBLinkA7();
  // Set the statement to use
  $sql = "exec [dbo].[usp_get_AllPeopleByArea] ?,?";
  $stmt = $pdo->prepare($sql);
  // The parameters
  $stmt->bindParam(1, $intuserid, PDO::PARAM_INT);
  $stmt->bindParam(2, $TeamId, PDO::PARAM_INT);
  $stmt->execute();
  $rsPeopleList = $stmt->fetchAll(PDO::FETCH_ASSOC);
  $rsPeopleListJson = json_encode($rsPeopleList);
  return $rsPeopleListJson;
}

function GetUserTeamPeopleList ($intType, $intUserID, $intTeamID, $StaffFlag) {
  // ##########################################################################################################################
  // ################### Function to get all the People for a Team                #############################################
  // ################### Requires no parameters                                   #############################################
  // ################### Returns All fields related                               #############################################
  // ###################                                                          #############################################
  // ########################################################################################################################## 

  // Open the database
  $pdo = OpenDBLinkA7();
  // Set the statement to use
  $sql = "exec [dbo].[usp_get_AllPeopleByTeamIdRota] ?,?";
  $stmt = $pdo->prepare($sql);
  // The parameters
  $stmt->bindParam(1, $intTeamID, PDO::PARAM_INT);
  $stmt->bindParam(2, $StaffFlag, PDO::PARAM_INT);
  $stmt->execute();
  $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
  $jsonresult = json_encode($result);
  return $jsonresult;
}

function PopulatePeopleDropDown ($rs, $intPersonID = 0) {
  $people_options="";
  
  if ($intPersonID == 0) {
    $people_options.='<option value="0" selected>All People</option>';
  }
  else {
    $people_options.='<option value="0">All People</option>';
  }
  
   while ($row = mssql_fetch_array($rs)) {
    $intID=$row["id"];
    $strPerson=$row["FullName"];
    if ($intID == $intPersonID) {
      $people_options.='<option value="'.$intID.'" selected>'.$strPerson.'</option>';
    }
    else {
      $people_options.='<option value="'.$intID.'">'.$strPerson.'</option>';
    }
  }

  if (isset($people_options)) {
    return($people_options);
  }
}

function PopulateYesNoDropDown ($intDefault = 0) {
  $yesno_options="";
  
    if ($intDefault == 0) {
      $yesno_options.='<option value="0" selected>NO</option>';
    }
    else {
      $yesno_options.='<option value="0">NO</option>';
    }
  
   if ($intDefault == 1) {
      $yesno_options.='<option value="1" selected>YES</option>';
    }
    else {
      $yesno_options.='<option value="1">YES</option>';
    }

  if (isset($yesno_options)) {
    return($yesno_options);
  }
}


function GetAreaNameFromID ($intAreaID) {
  // ##########################################################################################################################
  // ################### Function to get The Area Name from an AreaID              #############################################
  // ################### Requires Area ID                                          #############################################
  // ################### Returns All fields related                               #############################################
  // ###################                                                          #############################################
  // ########################################################################################################################## 
  // Open the database
  $pdo = OpenDBLinkA7();
  // Set the statement to use
  $sql = "exec [dbo].[usp_GET_AreaNameFromID] ?";
  $stmt = $pdo->prepare($sql);
  $stmt->bindParam(1, $intAreaID, PDO::PARAM_INT);
  $stmt->execute();
  $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
  if(count($result) == 1){
    $results = json_encode($result[0]);
  }
  else{
    $results = json_encode($result);
  }

  return $results;
}


function GetLeaveTeamsByAreaID ($intAreaID) {

  // Open the database
  $pdo = OpenDBLinkA7();
  // Set the statement to use
  $sql = "exec [dbo].[usp_GET_LeaveTeamsByAreaID] ?";
  $stmt = $pdo->prepare($sql);
  $stmt->bindParam(1, $intAreaID, PDO::PARAM_INT);
  $stmt->execute();
  $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
  if(!empty($result)){
      $ArraySize = count($result);
  }
  else{
    $ArraySize = 1;
  }
  for($row = 0; $row < $ArraySize; $row++) {
    $arrLeaveTeams[$result[$row]['id']]['description'] = $result[$row]['description'];
    $arrLeaveTeams[$result[$row]['id']]['ExtraClicks'] = $result[$row]['ExtraClicks'];
    $arrLeaveTeams[$result[$row]['id']]['SummerOver'] = $result[$row]['SummerOver'];
    $arrLeaveTeams[$result[$row]['id']]['Provisional'] = $result[$row]['Provisional'];
    $arrLeaveTeams[$result[$row]['id']]['Pending'] = $result[$row]['Pending'];
    $arrLeaveTeams[$result[$row]['id']]['Refuse'] = $result[$row]['Refuse'];
    $arrLeaveTeams[$result[$row]['id']]['DefaultLeaveTypeID'] = $result[$row]['DefaultLeaveTypeID'];
    if (!is_null($result[$row]['LeaveAllocationTypesID'])) {
      $arrLeaveTeams[$result[$row]['id']]['Types'][$result[$row]['LeaveAllocationTypesID']] = $result[$row]['CountRequests'];
    }
  }
  $jsonresult = json_encode($arrLeaveTeams);
  return $jsonresult;
}

function InsUpdLeaveTeam($intID, $strDescription, $intExtraClicks, $intSummerOver, $intProvisional, $intPending, $intRefuse, $DefaultLeaveTypeID) { 
  // ##########################################################################################################################
  // ################### Function to Update a Leave Team                          #############################################
  // ################### intID = 0: Insert New Othewise update existing           #############################################
  // ################### description - Leave Team Name                            #############################################  
  // ################### Also updates History and History Table                   #############################################
  // ################### Returns Nothing                                          #############################################
  // ##########################################################################################################################  
  $intUserID = isset($_SESSION['user']['UserID']) && !empty($_SESSION['user']['UserID']) ? $_SESSION['user']['UserID'] : $_COOKIE['editWeeklyUserId'];
  $intAreaID = $_SESSION['user']['AreaID'];
  // Open the database
  $link = OpenDBLink();
  // Set the statement to use
  $stmt = mssql_init('usp_UPDINS_LeaveTeam', $link);
  // The parameters
  mssql_bind($stmt, '@id',          $intID,           SQLINT4,      false,  false,  false);
  mssql_bind($stmt, '@Areaid',      $intAreaID,       SQLINT4,      false,  false,  false);
  mssql_bind($stmt, '@ExtraClicks', $intExtraClicks,  SQLINT4,      false,  false,  false);  
  mssql_bind($stmt, '@SummerOver',  $intSummerOver,   SQLINT4,      false,  false,  false);    
  mssql_bind($stmt, '@Provisional', $intProvisional,  SQLINT4,      false,  false,  false);   
  mssql_bind($stmt, '@Pending',     $intPending,      SQLINT4,      false,  false,  false);   
  mssql_bind($stmt, '@Refuse',      $intRefuse,       SQLINT4,      false,  false,  false);       
  mssql_bind($stmt, '@Refuse',      $intRefuse,       SQLINT4,      false,  false,  false);  

  
  mssql_bind($stmt, '@Description', $strDescription,               SQLVARCHAR,   false,  false,  50);  
  mssql_bind($stmt, '@DefaultLeaveTypeID',  $DefaultLeaveTypeID,      SQLINT4,      false,  false,  false);  
 
  mssql_execute($stmt);
}



function UpdateInsLeaveCategory ($intID, $intLeaveTeamID, $strDescription, $strDefaultMmounts, $intAttributes, $intSNStarts, $intLeaveStarts, $intLeaveEnds, $intDefaultHours ) {
  // ##########################################################################################################################
  // ################### Function to Update a Leave Type                          #############################################
  // ################### intID = 0: Insert New Othewise update existing           #############################################
  // ################### description - Leave Type Name                            ############################################# 
  // ################### Attributes and default amounts                           #############################################
  // ################### Also updates History and History Table                   #############################################  
  // ################### Also updates History and History Table                   #############################################
  // ################### Returns Nothing                                          #############################################
  // ##########################################################################################################################  
  $intUserID = isset($_SESSION['user']['UserID']) && !empty($_SESSION['user']['UserID']) ? $_SESSION['user']['UserID'] : $_COOKIE['editWeeklyUserId'];
  echo $intUserID;
  // Open the database
  $link = OpenDBLink();
  // Set the statement to use
  $stmt = mssql_init('usp_UPDINS_LeaveType', $link);
  // The parameters
  mssql_bind($stmt, '@id',              $intID,              SQLINT4,      false,  false,  false);
  mssql_bind($stmt, '@LeaveteamID',     $intLeaveTeamID,     SQLINT4,      false,  false,  false);
  mssql_bind($stmt, '@attributes',      $intAttributes,      SQLINT4,      false,  false,  false);
  mssql_bind($stmt, '@SNStarts',        $intSNStarts,        SQLINT4,      false,  false,  false);
  mssql_bind($stmt, '@LeaveStarts',     $intLeaveStarts,     SQLINT4,      false,  false,  false);                                       
  mssql_bind($stmt, '@LeaveEnds',       $intLeaveEnds,       SQLINT4,      false,  false,  false);  
  mssql_bind($stmt, '@DefaultDuration', $intDefaultHours,    SQLINT4,      false,  false,  false); 
  mssql_bind($stmt, '@Description',     $strDescription,     SQLVARCHAR,   false,  false,  50);
  mssql_bind($stmt, '@defaultamounts',  $strDefaultMmounts,  SQLVARCHAR,   false,  false,  50);
  mssql_bind($stmt, '@CurrUserID',      $intUserID,          SQLINT4,      false,  false,  false);  
 
  mssql_execute($stmt);
}

function UpdateInsLeaveAmount ($intTypeID, $dteDate, $intAmount ) {
  // ##########################################################################################################################
  // ################### Function to Update Leave amounts                          #############################################
  // ################### description - Leave Type Name                            ############################################# 
  // ################### Attributes and default amounts                           #############################################
  // ################### Type ID, Date and Amount                                 #############################################  
  // ################### Also updates History and History Table                   #############################################
  // ################### Returns Nothing                                          #############################################
  // ##########################################################################################################################  
  $intUserID = isset($_SESSION['user']['UserID']) && !empty($_SESSION['user']['UserID']) ? $_SESSION['user']['UserID'] : $_COOKIE['editWeeklyUserId'];

  // Open the database
  $link = OpenDBLink();
  // Set the statement to use
  $stmt = mssql_init('usp_UPDINS_Default_LeaveAmount', $link);
  // The parameters
  mssql_bind($stmt, '@typeid',          $intTypeID,   SQLINT4,      false,  false,  false);
  mssql_bind($stmt, '@thisdate',        $dteDate,     SQLVARCHAR,   false,  false,  false);
  mssql_bind($stmt, '@amount',          $intAmount,   SQLINT4,      false,  false,  false);                                   
  mssql_bind($stmt, '@CurrUserID',      $intUserID,   SQLINT4,      false,  false,  false);  
 
  mssql_execute($stmt);
}

function GetLeaveAvailable ($intTypeID, $dteStartDate, $dteEndDate ) {
  // ##########################################################################################################################
  // ################### Function to Update Leave amounts                          #############################################
  // ################### description - Leave Type Name                            ############################################# 
  // ################### Attributes and default amounts                           #############################################
  // ################### Type ID, Date and Amount                                 #############################################  
  // ################### Also updates History and History Table                   #############################################
  // ################### Returns Nothing                                          #############################################
  // ##########################################################################################################################  

  // Open the database
  $link = OpenDBLink();
  // Set the statement to use
  $stmt = mssql_init('usp_GET_LeaveAvailabilityByTypeID', $link);
  // The parameters
  mssql_bind($stmt, '@typeid',          $intTypeID,        SQLINT4,      false,  false,  false);
  mssql_bind($stmt, '@startdate',       $dteStartDate,     SQLVARCHAR,   false,  false,  false);
  mssql_bind($stmt, '@enddate',         $dteEndDate,       SQLVARCHAR,      false,  false,  false);                                   
  $rsLeaveAmounts = mssql_execute($stmt);
  return($rsLeaveAmounts);
}
function GETLeaveByCategoryAndDate ($intTypeID, $dteStartDate, $dteEndDate) {
  // Open the database
  $link = OpenDBLink();
  // Set the statement to use
  $stmt = mssql_init('usp_GET_LeaveByCategoryAndDate', $link);
  // The parameters
  mssql_bind($stmt, '@catid',          $intTypeID,        SQLINT4,      false,  false,  false);
  mssql_bind($stmt, '@StartDate',       $dteStartDate,     SQLVARCHAR,   false,  false,  false);
  mssql_bind($stmt, '@EndDate',         $dteEndDate,       SQLVARCHAR,      false,  false,  false);                                   
  $rsLeave = mssql_execute($stmt);
  return($rsLeave);

 

}






function GetLeaveTeamsFromStaffID ($intStaffID) {
  // Open the database
  $link = OpenDBLink();
  // Set the statement to use
  $stmt = mssql_init('usp_GET_LeaveTeamFromStaffID', $link);  
  
  // The parameters  
  mssql_bind($stmt, '@staffid',    $intStaffID,     SQLINT4,     false,  false,  60);    
  
  //Do it
  $rsLeaveTeams = mssql_execute($stmt);
  return ($rsLeaveTeams);  
}






function UpdateStaffLeaveType ($intStaffID, $intLeaveTypeID, $intAction ) {
  // ##########################################################################################################################
  // ################### Function to Update a Leave Type                          #############################################
  // ################### intID = 0: Insert New Othewise update existing           #############################################
  // ################### description - Leave Type Name                            ############################################# 
  // ################### Action: 0 = Delete, 1 = Add                              #############################################
  // ################### Also updates History and History Table                   #############################################
  // ################### Returns Nothing                                          #############################################
  // ##########################################################################################################################  
  $intUserID = isset($_SESSION['user']['UserID']) && !empty($_SESSION['user']['UserID']) ? $_SESSION['user']['UserID'] : $_COOKIE['editWeeklyUserId'];
  // Open the database
  $link = OpenDBLink();
  // Set the statement to use
  $stmt = mssql_init('usp_UPD_StaffLeaveTeam', $link);
  // The parameters
  mssql_bind($stmt, '@staffid',         $intStaffID,         SQLINT4,      false,  false,  false);
  mssql_bind($stmt, '@leaveteamid',     $intLeaveTypeID,     SQLINT4,      false,  false,  false);
  mssql_bind($stmt, '@action',          $intAction,          SQLINT4,      false,  false,  false);
  mssql_bind($stmt, '@CurrUserID',      $intUserID,          SQLINT4,      false,  false,  false);  
 
  mssql_execute($stmt);
}

function GetLeaveAllocationForYearByStaffID ($intStaffID, $intYear) {

  // Open the database
  $link = OpenDBLink();
  // Set the statement to use
  $stmt = mssql_init('usp_GET_LeaveAllocationForYearByStaffID', $link);  
  // The parameters
  mssql_bind($stmt, '@staffid',  $intStaffID,  SQLINT4,      false,  false,  false);
  mssql_bind($stmt, '@year',     $intYear,     SQLINT4,      false,  false,  false);

    //Do it
  $rsLeaveAllocation = mssql_execute($stmt);
  
  return($rsLeaveAllocation);
}
function GetLeaveAllocationTypes() {
  // Open the database
  $link = OpenDBLink();
  // Set the statement to use
  $stmt = mssql_init('usp_GET_LeaveAllocationTypes', $link);  
    //Do it
  $rsLeaveAllocationTypes = mssql_execute($stmt);

  while ($row = mssql_fetch_assoc($rsLeaveAllocationTypes)) {
    $arrLeaveAllocationTypes[$row['id']]['desc'] = $row['LeaveTypeDesc'];
    $arrLeaveAllocationTypes[$row['id']]['ExpiresMonths'] = $row['ExpiresMonths'];    
    $arrLeaveAllocationTypes[$row['id']]['CanCredit'] = $row['CanCredit'];      
    

  }  
  return($arrLeaveAllocationTypes);





}



function GetHelpByID ($intID) {

  // Open the database
  $link = OpenDBLink();
  // Set the statement to use
  $stmt = mssql_init('usp_GET_HelpByID', $link);  
  
  // The parameters  
  mssql_bind($stmt, '@id',    $intID,     SQLINT4,     false,  false,  60);    
  
  //Do it
  $rsLeaveTypes = mssql_execute($stmt);
  return($rsLeaveTypes);
}


function GetBuildingsList ($intType) {
  // ##########################################################################################################################
  // ################### Function to get all the Buildings                        #############################################
  // ################### Requires no parameters                                   #############################################
  // ################### Returns All fields related                               #############################################
  // ###################                                                          #############################################
  // ########################################################################################################################## 
  
  // Open the database
  $link = OpenDBLink();
  // Set the statement to use
  $stmt = mssql_init('usp_get_REF_BuildingList', $link);  
  
  // The parameters  
  mssql_bind($stmt, '@Type',    $intType,     SQLINT4,     false,  false,  60);    
  
  //Do it
  $rsBuildingsList = mssql_execute($stmt);
  return($rsBuildingsList);
}

function PopulateBuildingsDropDown ($rs, $intBuildingID = 0) {
  $building_options="";
  
  if ($intBuildingID == 0) {
    $building_options.='<option value="0" selected>Select Building</option>';
  }
  else {
    $building_options.='<option value="0">Select Building</option>';
  }
  
   while ($row = mssql_fetch_array($rs)) {
    $intID=$row["Basecode"];
    $strBuilding=$row["BuildingName"];
    if ($intID == $intBuildingID && $intBuildingID != 0) {
      $building_options.='<option value="'.$intID.'" selected>'.$strBuilding.'</option>';
    }
    else {
      $building_options.='<option value="'.$intID.'">'.$strBuilding.'</option>';
    }
  }

  if (isset($building_options)) {
    return($building_options);
  }
}


function PopulateNumberDropDown ($intDefault, $intLowest, $intHighest) {
  $number_options = '';
  
  for ($i = $intLowest; $i <= $intHighest; $i++) {
    if ($i == $intDefault) {
      $number_options.='<option value="'.$i.'" selected>'.$i.'</option>';         
    }
    else {
      $number_options.='<option value="'.$i.'">'.$i.'</option>';         
    }
    
  }

  if (isset($number_options)) {
    return($number_options);
  }
}

function getTeamWorkData(){
  $pdo =OpenDBLinkA7();
  // Set the statement to use
 $user_login=getenv('TEAMWORK_DB_USER');
 $user= explode('_',$user_login);
 $net_login=$user[0];
 
 $stmt = $pdo->prepare("SELECT TeamWorkStaffID
 FROM Staff WHERE NetLogin=?");
 $stmt->execute([$net_login]); 
 $row = $stmt->fetch();
$team_work_staff_id=$row['TeamWorkStaffID'];

$stmt = $pdo->prepare("SELECT distinct([AreaID])
 FROM Staff_User_Access WHERE TeamworkStaffID=?");
 $stmt->execute([$team_work_staff_id]); 
 $area = $stmt->fetch();
 $areaId=$area['AreaID'];
 $data=array('TemaWorkStaffID'=>$team_work_staff_id,'AreaID'=>$areaId);
return $data;
}

function ListAllStaffAreasAndTeams($intAreaID) {

  // Open the database
  $pdo = OpenDBLinkA7();
  // Set the statement to use
  $sql = "exec [dbo].[usp_get_AllStaffAndAreasAndTeams]";
  $stmt = $pdo->prepare($sql);
  $stmt->execute();
  $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
  if(!empty($result)){
      $ArraySize = count($result);
  }
  else{
      $ArraySize = 1;
  }
  for($row = 0; $row < $ArraySize; $row++) {
    $staffID = $result[$row]['TeamworkStaffID'];
    $arrStaff[$staffID]['fullname'] = $result[$row]['Surname'] . ', ' . $result[$row]['Forename'];
    if ($result[$row]['DefaultArea'] == 1) {
      $arrStaff[$staffID]['DefaultArea']['areaid'] = $result[$row]['AreaID'];
      $arrStaff[$staffID]['DefaultArea']['areaname'] = $result[$row]['AreaName'];
      if (!is_null($result[$row]['TeamID'])) {
        $arrStaff[$staffID]['DefaultArea']['teams'][$result[$row]['TeamID']] = $result[$row]['TeamName'];
      }
    } else {
      $arrStaff[$staffID]['ExtraAreas'][$result[$row]['AreaID']] = $result[$row]['AreaName'];
    }
  }
  $jsonresult = json_encode($arrStaff);
  return $jsonresult;
}


function GetHighestRoleIdByForm($formid) {

  // ##########################################################################################################################
  // ################### Function to get the information on a highest role of user#############################################
  // ################### Requires user id form id  #############################################
  // ################### Returns highest role      #############################################
  // ###################                #############################################
  // ##########################################################################################################################
  // Open the database
  $pdo = OpenDBLinkA7();
  
  // Set the statement to use
  $sql = "exec [dbo].[usp_get_highestWaitUserRole] ?,?";
  $stmt = $pdo->prepare($sql);
  $stmt->bindParam(1,$_SESSION['user']["UserID"], PDO::PARAM_INT);
  $stmt->bindParam(2, $formid, PDO::PARAM_INT);
  $stmt->execute();
  $result = $stmt->fetch(PDO::FETCH_ASSOC);
  return $result['HighestRole'];
}
/*
* @Description : get history of division record
* @access : Public
* @global : Not Applicable
* @param  : $params
* @return : string
*/
function getHistoryLists($modulename,$attributeid)
{
    try {
        $status = $returnstring = '';
        // Open the database
        $pdo = OpenDBLinkA7();
        // Set the statement to use
        $sql = "exec [dbo].[usp_GET_Historydata] ?,?";
        $stmt = $pdo->prepare($sql);
        // The parameters
        $stmt->bindParam(1, $modulename, PDO::PARAM_STR);
        $stmt->bindParam(2, $attributeid, PDO::PARAM_STR);
        $stmt->execute();
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $resultjson = json_encode($result);
        return $resultjson;

    } catch (PDOException $e) {
        echo $e->getMessage();
    }
}

/*
* @Description : get roles 
* @access : Public
* @global : Not Applicable
* @param  : $params
* @return : string
*/
function getRoleLists($action='',$roletype= '')
{
    try {
        $status = $returnstring = '';
        // Open the database
        $pdo = OpenDBLinkA7();
        // Set the statement to use
        $sql = "exec [dbo].[usp_get_rolesList] ?,?";
        $stmt = $pdo->prepare($sql);
        // The parameters
        $stmt->bindParam(1, $action, PDO::PARAM_STR);
        $stmt->bindParam(2, $roletype, PDO::PARAM_STR);
        $stmt->execute();
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $resultjson = json_encode($result);
        return $resultjson;

    } catch (PDOException $e) {
        echo $e->getMessage();
    }
}

/*
* @Description : Get  User team dropdown
* @access : Public
* @global : Not Applicable
* @param  :
* @return : Return the result which seearch by param
*/
function getUserAllTeamsLists()
{
  $roleId = '';
  $userID= $_SESSION['user']["UserID"];
  $maxAllowedRoleId = 6;	//only schedular[role id:6] and above can access team list
    $pdo = OpenDBLinkA7();
    // Set the statement to use
    $sql = "exec [dbo].[usp_get_GetUserTeamList] ?,?,?";
    $stmt = $pdo->prepare($sql);
    // The parameters
    $stmt->bindParam(1, $userID, PDO::PARAM_INT);
    $stmt->bindParam(2, $roleId, PDO::PARAM_INT);
    $stmt->bindParam(3, $maxAllowedRoleId, PDO::PARAM_INT);
    $stmt->execute();
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $jsonresult = json_encode($result);
    return $jsonresult;
}


/*
   * @Description : Check user Team ROLE
   * @access : Public
   * @global : Not Applicable
   * @param  : N/A
   * @return : JSON output
   */
  function getUserTeamRole($userid,$teamid,$roletype,$action= '')
  {
      try {
          // Open the database
          $pdo = OpenDBLinkA7();
          $sql = "exec [dbo].[usp_get_userTeamRoleList] ?,?,?,?";
          $stmt = $pdo->prepare($sql);
          $stmt->bindParam(1, $teamid, PDO::PARAM_INT);
          $stmt->bindParam(2, $userid, PDO::PARAM_INT);
          $stmt->bindParam(3, $roletype, PDO::PARAM_STR);
          $stmt->bindParam(4, $action, PDO::PARAM_STR);
          $stmt->execute();
          $resultUserRoles = $stmt->fetchAll(PDO::FETCH_ASSOC);
          if(!empty($resultUserRoles)){
            return $resultUserRoles = json_encode($resultUserRoles[0]['RoleID']);
          }else{
            return $resultUserRoles = false;
          }
         

      } catch (PDOException $e) {
          echo $e->getMessage();
      }
  }


  function getStaffUserNetLogin($netlogin){
    try {
      // Open the database
      $pdo = OpenDBLinkA7();
      $sql = "exec [dbo].[usp_get_usersByNetlogin] ?";
      $stmt = $pdo->prepare($sql);
      $stmt->bindParam(1, $netlogin, PDO::PARAM_STR);
      $stmt->execute();
      $resultUseresult = $stmt->fetchAll(PDO::FETCH_ASSOC);
      return $resultUseresult = json_encode($resultUseresult);

  } catch (PDOException $e) {
      echo $e->getMessage();
  }
  }

  /*
* @Description : get history of division record
* @access : Public
* @global : Not Applicable
* @param  : $params
* @return : string
*/
function getAdditioanlHistoryLists($modulename,$attributeid,$attributeid2)
{
    try {
        $status = $returnstring = '';
        // Open the database
        $pdo = OpenDBLinkA7();
        // Set the statement to use
        $sql = "exec [dbo].[usp_GET_AdditionalPermissionHistoryData] ?,?,?";
        $stmt = $pdo->prepare($sql);
        // The parameters
        $stmt->bindParam(1, $modulename, PDO::PARAM_STR);
        $stmt->bindParam(2, $attributeid, PDO::PARAM_INT);
        $stmt->bindParam(3, $attributeid2, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $resultjson = json_encode($result);
        return $resultjson;

    } catch (PDOException $e) {
        echo $e->getMessage();
    }


}

 /*
* @Description : get All Peopleby TeamId 
* @access : Public
* @global : Not Applicable
* @param  : $params
* @return : string
*/

function getAllPeoplebyTeamId($teamid)
{
    try {
        $status = $returnstring = '';
        // Open the database
        $pdo = OpenDBLinkA7();
        // Set the statement to use
        $sql = "exec [dbo].[usp_get_AllPeoplebyTeamId] ?";
        $stmt = $pdo->prepare($sql);
        // The parameters
        $stmt->bindParam(1, $teamid, PDO::PARAM_STR);
       
        $stmt->execute();
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $resultjson = json_encode($result);
        return $resultjson;

    } catch (PDOException $e) {
        echo $e->getMessage();
    }
}



function GetUserAreaTeamsListTeamWork ($intType, $intUserID, $intAreaID) {
  // ##########################################################################################################################
  // ################### Function to get all the Teams for an Area                #############################################
  // ################### Requires no parameters                                   #############################################
  // ################### Returns All fields related                               #############################################
  // ###################                                                          #############################################
  // ########################################################################################################################## 

  // Open the database

  $pdo = OpenDBLinkTeamWork();
  // Set the statement to use
  $sql = "exec [dbo].[usp_get_AllTeamsByArea] ?,?";
  $stmt = $pdo->prepare($sql);
  $stmt->bindParam(1, $intAreaID, PDO::PARAM_INT);
  $stmt->bindParam(2, $intType, PDO::PARAM_INT);
  $stmt->execute();
  $result = $stmt->fetch(PDO::FETCH_ASSOC);
  $jsonresult = json_encode($result);
  return $jsonresult;

}

function showPublishHistory($teamId,$weekNo)
{
    try {
        $status = $returnstring = '';
        // Open the database
        $pdo = OpenDBLinkA7();
        // Set the statement to use
        $sql = "select History from History H inner join Allocations_published_weeks ap on ap.AllocationID = h.AttributeID inner join  historytypes ht ON ht.id = h.historyType where ht.HistoryType ='PublishWeek' and ap.WeekNumber = ? and ap.SchedulingTeamID = ? order by [datetime] desc";
        $stmt = $pdo->prepare($sql);
        // The parameters
        $stmt->bindParam(1, $weekNo, PDO::PARAM_INT);
        $stmt->bindParam(2, $teamId, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $resultjson = json_encode($result);
        return $resultjson;
    } catch (PDOException $e) {
        echo $e->getMessage();
    }
}

function getLeaveRequesyHistoryLists($modulename,$netlogin)
{
    try {
        $status = $returnstring = '';
        // Open the database
        $pdo = OpenDBLinkA7();
        // Set the statement to use
        $sql = "exec [dbo].[usp_GET_LeaveRequestHistorydata] ?,?";
        $stmt = $pdo->prepare($sql);
        // The parameters
        $stmt->bindParam(1, $modulename, PDO::PARAM_STR);
        $stmt->bindParam(2, $netlogin, PDO::PARAM_STR);
        $stmt->execute();
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $resultjson = json_encode($result);
        return $resultjson;

    } catch (PDOException $e) {
        echo $e->getMessage();
    }
}

function getDayIndicatorData($teamId, $sDate, $eDate)  
{
  $pdo = OpenDBLinkA7();
  $sql = "SELECT TD.dDateTime, 
       CASE WHEN AHD.[isRestricted] = 1 
	        THEN 'P'
			WHEN TD.dDateTime <= getdate() + 14 
			THEN 'G'
	        WHEN TD.dDateTime <= getdate() + isnull(ST.maskafter,999) AND TD.dDateTime <= getdate() + 14 
			THEN 'G'
	        WHEN TD.dDateTime <= getdate() + isnull(ST.maskafter,999) AND TD.dDateTime >= getdate() + 14 
			THEN 'Y'
	   ELSE 'B' END AS BandColour
  FROM TimeDimension TD (NOLOCK) 
  INNER JOIN schedulingTeams ST (NOLOCK) ON 1=1 
  LEFT JOIN AllocationsHiddenDays AHD (NOLOCK) ON AHD.dDate = TD.dDateTime AND AHD.schedulingTeamId=ST.schedulingTeamId WHERE td.dDateTime between CONVERT(DATETIME,'$sDate',101) AND CONVERT(DATETIME,'$eDate',101)
   AND ST.schedulingTeamId = $teamId";
  $stmt = $pdo->prepare($sql);
  /*$stmt->bindParam(1, $sDate, PDO::PARAM_STR);
  $stmt->bindParam(2, $eDate, PDO::PARAM_STR);
  $stmt->bindParam(3, $teamId, PDO::PARAM_INT);*/
  $stmt->execute();
  $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
  return $result;
}
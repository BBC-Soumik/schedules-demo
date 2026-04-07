<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
include_once 'DBHelper.php';
include_once 'helpers.php';
include_once __DIR__ . '/common/classCommonDBFunctions.php';
include_once __DIR__ . '/../page-includes/users/process/classUserSetup.php';

// ####################################################### A few variables
$intFixedDays = 14;
$intStaffCostPerHour = 25;
$intFreelanceCostPerHour = 25;
$intNightStartMins = 1140;

// ####################################################### New Code
$intViewYears = 4;
$intAdminViewYears = 7;
$arrMapping = array();
$arrRotaHide = array (
  0 => 'Show',
  1 => 'Hide',
  2 => 'Leave'
);

$arrColours[0]['back'] = 'eeeeee';
$arrColours[0]['fore'] = '000000';
$arrColours[1]['back'] = '009000';
$arrColours[1]['fore'] = 'ffffff';
$arrColours[2]['back'] = 'B06C02';
$arrColours[2]['fore'] = 'ffffff';

function GetStaffNumberFromLogin ($strLogin) {
  $db = OpenDatabase();
  $strQuery = "SELECT     StaffNumber
               FROM       Staff
               GROUP BY   StaffNumber, Login
               HAVING     (Login = N'$strLogin')";

  $rsUser = sqlsrv_query($db, $strQuery);

  $row = sqlsrv_fetch_array($rsUser);

  return ($row['StaffNumber']);

}

function GetStaffWebConfigData ($strLogin) {
  $db = OpenDatabase();

  $strQuery = "SELECT     ProdDayCount,ProdStartDay
               FROM       Staff_Web_Config
               where     (Login = N'$strLogin')";

  $rsUser = sqlsrv_query($db, $strQuery);

  $row = sqlsrv_fetch_array($rsUser);

  return $row;

}

function GetCurrentFilterData ($strLogin,$schedulingTeamId) {
  $db = OpenDatabase();

  $strQuery = "SELECT     CurrentFilter,CurrentDailyFilter
               FROM       Staff_Web_Config_Departments_Link
               where  schedulingTeamId=$schedulingTeamId  and  (Login = N'$strLogin')";

  $rsUser = sqlsrv_query($db, $strQuery);

  $row = sqlsrv_fetch_array($rsUser);

  return $row;

}

/**
  * Get the BBC Email from staffDetails table
  * @param  $strLogin contains netlogin
  * @return array BBC Email 
  */
function GetEmailFromLogin ($strLogin) {

    $pdo = OpenDBLinkA7();

    $sql = "exec [dbo].[usp_get_StaffDetailByUserLogon] ?";

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(1,$strLogin, PDO::PARAM_STR);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
     
        if(count($row)>0 && isset($row['InternalEmail']) && !empty(trim($row['InternalEmail']))) {
          $strEmail = $row['InternalEmail'];
        } else {
          $arrUser = bbc_GetFromLDAPFull($strLogin);
          $strEmail = $arrUser["email"];
        }
      return ($strEmail);
    } 
    catch(Exception $e) {
      logger()->critical('DB Error', (array) $e);
  }
}

function GetDepartmentNameFromID ($intID) {
  $pdo = OpenDBLinkA7();
  $strQuery = "select schedulingTeamName from schedulingTeams where schedulingTeamId = :intTeamID";
  $stmt = $pdo->prepare($strQuery);
  $stmt->bindParam(':intTeamID', $intID, PDO::PARAM_INT);
  $stmt->execute();
  $result = $stmt->fetch(PDO::FETCH_ASSOC);
  return ($result['schedulingTeamName']);

}

function GetTeamNameFromID ($intTeamID) {

  $pdo = OpenDBLinkA7();

  $strQuery = "SELECT schedulingTeamName
               FROM  schedulingTeams
               WHERE (schedulingTeamId = :intTeamID)";
  $stmt = $pdo->prepare($strQuery);
  $stmt->bindParam(':intTeamID', $intTeamID, PDO::PARAM_INT);
  $stmt->execute();
  $result = $stmt->fetch(PDO::FETCH_ASSOC);
   if(isset($result['schedulingTeamName'])) {
    return $result['schedulingTeamName'];
   } else {
     return '';
   }
}

function GetDefaultTeamByLogin ($strLogin) {

  $pdo = OpenDBLinkA7();

  $strQuery = "SELECT       DepartmentID
                FROM         Staff_Web_Config_Departments_Link
                WHERE        (Login = N'$strLogin') AND (isDefault = 1)";

  $stmt = $pdo->prepare($strQuery);
  $stmt->execute();
  $result = $stmt->fetch(PDO::FETCH_ASSOC);
  if(is_null($result['DepartmentID'])) {
    return (0);
  }
  else {
    return ($result['DepartmentID']);
  }
}


/**
  * Get the weeknumber and Day from date in daily Allocation
  * @param  $date date passed from daily allocation
  * @return array
  */
function GetAllocationWeekandDay ($date) {

  $pdo = OpenDBLinkA7();
  
  try {
        $strQuery = "exec usp_get_DailyAllocationWeekandDay ?";
        $stmt = $pdo->prepare($strQuery);
        $stmt->bindParam(1, $date, PDO::PARAM_STR);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result;

  } catch(Exception $e) {
       logger()->critical('DB Error', (array) $e);
  }
}

function GetDefaultSchedulingTeamIdByLogin ($userId) {

  $pdo = OpenDBLinkA7();

  $strQuery = "exec usp_GET_UserDefaultTeam ?";

  $stmt = $pdo->prepare($strQuery);
  $stmt->bindParam(1, $userId, PDO::PARAM_INT);
  $stmt->execute();
  $result = $stmt->fetch(PDO::FETCH_ASSOC);

  if(isset($result['TeamID'])) {
    return $result['TeamID'];
  } else {
    return 0;
  }
}

function GetStaffDetailsByLogon($strLogin) {
  
    $pdo = OpenDBLinkA7();

    $sql = "exec [dbo].[usp_get_StaffScheduledPersonByUserLogon] ?";
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(1,$strLogin, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
      
    }catch (\Exception $e){
        echo $e->getMessage();
    }
}

/**
 * @deprecated in Allocated7
 * @param $strLogin
 * @return int|mixed
 */
function GetStaffNumberFromLogon($strLogin) {

  $pdo = OpenDBLinkA7();

    $strQuery = "SELECT     StaffNumber
               FROM        StaffDetails
               WHERE       (NetLogin = '$strLogin')";


    $stmt = $pdo->prepare($strQuery);
   $stmt->execute();
   $result = $stmt->fetch(PDO::FETCH_ASSOC);

   return $result['StaffNumber'] ?? 0;
}

/**
* This function is used to get the scheduledPerson details from SchedulePeople table.
*
* @param $UserId This param contains the UserId.
*
* @return array Returns the scheduledPersonId.
*/
function GetScheduledPersonIdbyUserId($UserId) {

  $pdo = OpenDBLinkA7();

    $strQuery = "select ScheduledPersonID,DisplayName from ScheduledPeople (nolock)
               WHERE       (UserId = '$UserId')";

    $stmt = $pdo->prepare($strQuery);
   $stmt->execute();
   $result = $stmt->fetch(PDO::FETCH_ASSOC);

   return $result['ScheduledPersonID'] ?? 0;
}

function GetUserIdbyNetlogin($login) {

  $pdo = OpenDBLinkA7();
   
  $strQuery = "select UserID from Users (nolock) where NetLogin='$login'";
  $stmt = $pdo->prepare($strQuery);
  $stmt->execute();
  $result = $stmt->fetch(PDO::FETCH_ASSOC);

   return $result['UserID'] ?? 0;
}

function GetNameAndEFT ($strLogin, $intDepartmentID) {
  $db = OpenDatabase();
  $strQuery = "SELECT               Staff.Forename + ' ' + Staff.Surname AS Fullname, ISNULL(Staff_Web_Config_Departments_Link.EFT, 1) AS EFT
               FROM                 Staff 
               LEFT OUTER JOIN      Staff_Web_Config_Departments_Link ON Staff.Login = Staff_Web_Config_Departments_Link.Login 
               AND                  Staff.DepartmentID = Staff_Web_Config_Departments_Link.DepartmentID
               WHERE               (Staff.Login = N'$strLogin') AND (Staff.DepartmentID = $intDepartmentID)";


  $rsStaff = sqlsrv_query($db, $strQuery);

  $row = sqlsrv_fetch_array($rsStaff);

  $arrEFT['FullName'] = $row['Fullname'];
  $arrEFT['EFT'] = $row['EFT'];
  return ($arrEFT);
}

function GetNameAndEFTFromStaffNumber ($strScheduledPersonId, $intTeamID) {
  $pdo = OpenDBLinkA7();
  $arrEFT =false;
  $strQuery = "exec usp_GetNameAndEFTFromStaffNumber ?, ?";
  $stmt = $pdo->prepare($strQuery);
    $stmt->bindValue(1, $strScheduledPersonId, PDO::PARAM_INT);
    $stmt->bindValue(2, $intTeamID, PDO::PARAM_INT);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $arrEFT['FullName'] = isset($result['Fullname']) ? $result['Fullname'] : '';
    $arrEFT['EFT'] = isset($result['EFT']) ? $result['EFT'] : '';
    return ($arrEFT);

}

/**
* This function is used to get the email address based on Team ID.
*
* @param $intTeamID This param contains the Team ID.
*
* @return array Returns the email address from the DB as per the scheduling teams ID
*/
function GetTeamEmail($intTeamID) {
  try {
    $pdo= OpenDBLinkA7();
    $strQuery = "SELECT Email FROM schedulingTeams WHERE schedulingTeamId=?";
    $stmt = $pdo->prepare($strQuery);
    $stmt->bindParam(1,$intTeamID, PDO::PARAM_INT);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    if(!is_null($result['Email'])) {
      return ($result['Email']);
    } else {
      return null;
    }
  } catch(Exception $e) {
    logger()->critical('DB Error', (array) $e);
  }
  return false;
}
function GetAllTeams()
{
  $strQuery = "SELECT schedulingTeamId ID, schedulingTeamName FullName FROM schedulingTeams WHERE isActive = 1 ORDER BY FullName";
  $pdo= OpenDBLinkA7();
  $stmt = $pdo->prepare($strQuery);
  $stmt->execute();
  $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
  foreach($result as $row) {
    $arrDepartments[$row["ID"]]  = $row["FullName"];
  }
  if (isset($arrDepartments)) {
    return ($arrDepartments);
  }
}

function GetSortCodeMappingByTeam ($intDepartmentID = 0) {
   $strQuery = "SELECT           SortCodeMapping.ID, SortCodeMapping.BaseCodesID, SortCodeMapping.Abbreviated, SortCodeMapping.Description, 
                                 SortCodeMapping.DepartmentID, SortCodeMapping.Role,
                                 SortCodeMapping.ChargeCode, 
                                 SortCodeMapping.ManagerLogon, 
                                 SortCodeMapping.Manager,
                                 SortCodeMapping.SchedulerLogon, 
                                 SortCodeMapping.Scheduler, 
                                 SortCodeMapping.SmartBookUserLogon,
                                 SortCodeMapping.SmartBookUser,
                                 SortCodeMapping.HourlyRate, 
                                 Departments.FullName, BaseCodes.BaseDescription
                FROM             SortCodeMapping 
                LEFT OUTER JOIN  BaseCodes ON SortCodeMapping.BaseCodesID = BaseCodes.BaseCodeID 
                LEFT OUTER JOIN  Departments ON SortCodeMapping.DepartmentID = Departments.ID";

   if ($intDepartmentID != 0 ) {
     $strQuery.= " WHERE   (SortCodeMapping.DepartmentID = $intDepartmentID)";
   }
  $strQuery.= " ORDER BY         SortCodeMapping.Description";

  $db = OpenDatabase();
  $rsMapping = sqlsrv_query($db, $strQuery);
  while ($row = sqlsrv_fetch_array($rsMapping)) {
    $arrMapping[$row["ID"]]["Abbreviated"]  = $row["Abbreviated"];
    $arrMapping[$row["ID"]]["Description"]  = $row["Description"];
    $arrMapping[$row["ID"]]["BaseCodesID"]  = $row["BaseCodesID"];
    $arrMapping[$row["ID"]]["BaseDescription"]  = $row["BaseDescription"];
    $arrMapping[$row["ID"]]["DepartmentID"]  = $row["DepartmentID"];
    $arrMapping[$row["ID"]]["DepartmentName"]  = $row["FullName"];
    $arrMapping[$row["ID"]]["ChargeCode"]  = $row["ChargeCode"];
    $arrMapping[$row["ID"]]["Manager"]  = $row["Manager"];
    $arrMapping[$row["ID"]]["ManagerLogon"]  = $row["ManagerLogon"];
    $arrMapping[$row["ID"]]["Scheduler"]  = $row["Scheduler"];
    $arrMapping[$row["ID"]]["SchedulerLogon"]  = $row["SchedulerLogon"];
    $arrMapping[$row["ID"]]["SmartBookUserLogon"]  = $row["SmartBookUserLogon"];
    $arrMapping[$row["ID"]]["SmartBookUser"]  = $row["SmartBookUser"];
    $arrMapping[$row["ID"]]["Role"]  = $row["Role"];
    $arrMapping[$row["ID"]]["HourlyRate"]  = $row["HourlyRate"];

  }
  if (isset($arrMapping)) {
    return ($arrMapping);
  }
}

function GetSortCodeMappingForReport ($intDepartmentID) {

   $strQuery = "SELECT    ID, Abbreviated, Description, DepartmentID
                FROM      SortCodeMapping
                WHERE    (DepartmentID = $intDepartmentID)";
  $db = OpenDatabase();
  $rsMapping = sqlsrv_query($db, $strQuery);
  if(sqlsrv_has_rows($rsMapping)){
      while ($row = sqlsrv_fetch_array($rsMapping)) {
          $arrMapping[$row["Abbreviated"]]  = $row["Description"];
      }
  }
  else{
      $arrMapping = array(""=>"");
  }
  return $arrMapping;
}

function GetSortCodeMappingForReportINV ($intDepartmentID) {

   $strQuery = "SELECT    ID, Abbreviated, Description, DepartmentID
                FROM      SortCodeMapping
                WHERE    (DepartmentID = $intDepartmentID)";
  $db = OpenDatabase();
  $rsMapping = sqlsrv_query($db, $strQuery);
  while ($row = sqlsrv_fetch_array($rsMapping)) {
    $arrMapping[$row["Description"]]  = $row["Abbreviated"];
  }
  if (isset($arrMapping)) {
    return ($arrMapping);
  }
}

function GetSupportDepartmentsByLogin ($strLogin) {
  $strQuery = "SELECT      Staff_Web_Config_Departments_Link.DepartmentID, Staff_Web_Config_Departments_Link.isDefault, Departments.FullName,
               Staff_Web_Config_Departments_Link.isAdmin, Staff_Web_Config_Departments_Link.isScheduler
               FROM        Staff_Web_Config_Departments_Link 
               INNER JOIN  Departments ON Staff_Web_Config_Departments_Link.DepartmentID = Departments.ID
               WHERE       (Staff_Web_Config_Departments_Link.Login = N'$strLogin') AND (Staff_Web_Config_Departments_Link.isAdmin = 1) 
               OR          (Staff_Web_Config_Departments_Link.Login = N'$strLogin') AND (Staff_Web_Config_Departments_Link.isScheduler = 1)
               ORDER BY    Staff_Web_Config_Departments_Link.isDefault DESC, Departments.FullName";

  $db = OpenDatabase();
  $rsUsers = sqlsrv_query($db, $strQuery);
  while ($row = sqlsrv_fetch_array($rsUsers)) {
    $arrDepartments[$row["DepartmentID"]]['DepartmentName']  = $row["FullName"];
    $arrDepartments[$row["DepartmentID"]]['isScheduler']  = $row["isScheduler"];
    $arrDepartments[$row["DepartmentID"]]['isAdmin']  = $row["isAdmin"];
  }
  if (isset($arrDepartments)) {
    return ($arrDepartments);
  }
}

function GetBreakTypeByStaffNumber ($strStaffNumbers, $intDepartmentID = 0) {

 if ($intDepartmentID == 0) {
   $strQuery = "SELECT              ISNULL(Staff.BreaksType, 0) AS BreaksType, Staff.DepartmentID, ISNULL(BreaksTableTypes.ID, 0) AS DefaultBreaksType
                FROM                Staff 
                LEFT OUTER JOIN     BreaksTableTypes ON Staff.DepartmentID = BreaksTableTypes.DefaultDepartment
                WHERE               (StaffNumber IN ('$strStaffNumbers')) AND (Staff.DepartmentID <> 255)";
 }
 else {
   $strQuery = "SELECT              ISNULL(Staff.BreaksType, 0) AS BreaksType, Staff.DepartmentID, ISNULL(BreaksTableTypes.ID, 0) AS DefaultBreaksType
                FROM                Staff 
                LEFT OUTER JOIN     BreaksTableTypes ON Staff.DepartmentID = BreaksTableTypes.DefaultDepartment
                WHERE               (StaffNumber IN ('$strStaffNumbers')) AND (Staff.DepartmentID = $intDepartmentID)";

 }

  $db = OpenDatabase();
  $rsUser = sqlsrv_query($db, $strQuery);
  $row = sqlsrv_fetch_array($rsUser);
  if ($row['BreaksType'] == 0) {
    $intBreakType =  $row['DefaultBreaksType'];
  }
  else {
   $intBreakType = $row['BreaksType'];
  }
  return ($intBreakType);
}

function GetBreaksByDepartent($intDepartmentID) {
  $db = OpenDatabase();
  $strQuery = "SELECT           Staff.StaffNumber, ISNULL(Staff.BreaksType, 0) AS BreaksTypeID, ISNULL(BreaksTableTypes.ID, 0) AS DefaultID
               FROM             Staff 
               LEFT OUTER JOIN  BreaksTableTypes ON Staff.DepartmentID = BreaksTableTypes.DefaultDepartment";
  if ($intDepartmentID != 0) {
    $strQuery.= " WHERE           (Staff.DepartmentID = $intDepartmentID)";
  }
  else {
    $strQuery.= " WHERE           (Staff.DepartmentID <> 255)";
  }
  $rsStaff = sqlsrv_query($db, $strQuery);

  while($row = sqlsrv_fetch_array($rsStaff)){
    if ($row['BreaksTypeID'] == 0) {
      $arrStaff[$row['StaffNumber']] = $row['DefaultID'];
    }
    else {
      $arrStaff[$row['StaffNumber']] = $row['BreaksTypeID'];
    }
  }
  if (isset($arrStaff)) {
    return ($arrStaff);

  }
}

function GetBreaksTypes() {

  $pdo = OpenDBLinkA7();

  $strQuery = "SELECT BreaksTableTypes.ID, BreaksTableTypes.Description, schedulingTeams.schedulingTeamName
                FROM            BreaksTableTypes 
                LEFT OUTER JOIN schedulingTeams ON schedulingTeams.schedulingTeamId = BreaksTableTypes.schedulingTeamId
                ORDER BY        BreaksTableTypes.Description";


  $stmt = $pdo->prepare($strQuery);
  $stmt->execute();
  $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

  $arrBreaks = array();

  foreach($result as $row) {
    $arrBreaks[$row["ID"]]["Description"] = $row["Description"];
    $arrBreaks[$row["ID"]]["TeamName"] = $row["schedulingTeamName"];
  }

  return $arrBreaks;
}

function GetBreakAvailableDepartments($intTypeID) {
  // Retrn all the departments with nodefault


  $strQuery = "SELECT           Departments.ID, Departments.FullName
               FROM             Departments 
               LEFT OUTER JOIN  BreaksTableTypes ON Departments.ID = BreaksTableTypes.DefaultDepartment
               WHERE           (BreaksTableTypes.Description IS NULL) AND (Departments.retiredFlg = 0) 
               OR              (Departments.ID = $intTypeID)
               ORDER BY        Departments.FullName";

  //echo $strQuery;

  $db = OpenDatabase();
  $rsDepartments = sqlsrv_query($db, $strQuery);
  while ($row = sqlsrv_fetch_array($rsDepartments)) {
    $arrDepartments[$row["ID"]] = $row["FullName"];
  }
  if (isset($arrDepartments)) {
    return ($arrDepartments);
  }
}

function GetDefaultBreakByDepartment($intDepartmentID) {
  $strQuery = "SELECT    ID
               FROM      BreaksTableTypes
               WHERE    (DefaultDepartment = $intDepartmentID)";

  $db = OpenDatabase();
  $rsBreaks = sqlsrv_query($db, $strQuery);

  $row = sqlsrv_fetch_array($rsBreaks);
  if (is_null($row["ID"])) {
    $intDefault = 0;
  }
  else {
    $intDefault = $row["ID"];
  }
  return ($intDefault);
}

function GetStaffInMySchedulingDepartments($strUser) {

$strQuery = "SELECT        Staff.Surname + ', ' + Staff.Forename as FullName, Staff.StaffNumber, Staff.DepartmentID, Staff_Web_Config_Departments_Link.Login, 
                           Staff_Web_Config_Departments_Link.isScheduler, Departments.FullName as DepartmentFullName
             FROM          Staff 
             INNER JOIN    Staff_Web_Config_Departments_Link ON Staff.DepartmentID = Staff_Web_Config_Departments_Link.DepartmentID 
             INNER JOIN    Departments ON Staff.DepartmentID = Departments.ID
             WHERE         (Staff_Web_Config_Departments_Link.Login = N'$strUser') AND (Staff_Web_Config_Departments_Link.isScheduler = 1)
             ORDER BY Staff.Surname, Staff.Forename";

  $db = OpenDatabase();
  $rsUsers = sqlsrv_query($db, $strQuery);
  while ($row = sqlsrv_fetch_array($rsUsers)) {
    $arrStaff[$row["StaffNumber"]]  = $row["FullName"].' ('.$row["DepartmentFullName"].')';

  }
  if (isset($arrStaff)) {
    return ($arrStaff);
  }
}


function GetAdminDepartmentsByLogin ($strLogin) {
  $strQuery = "SELECT      Staff_Web_Config_Departments_Link.DepartmentID, Staff_Web_Config_Departments_Link.isDefault, Departments.FullName
               FROM        Staff_Web_Config_Departments_Link 
               INNER JOIN  Departments ON Staff_Web_Config_Departments_Link.DepartmentID = Departments.ID
               WHERE       (Staff_Web_Config_Departments_Link.Login = N'$strLogin') AND (Staff_Web_Config_Departments_Link.isAdmin = 1) 
               ORDER BY    Staff_Web_Config_Departments_Link.isDefault DESC, Departments.FullName";

  $db = OpenDatabase();
  $rsUsers = sqlsrv_query($db, $strQuery);
  while ($row = sqlsrv_fetch_array($rsUsers)) {
    $arrDepartments[$row["DepartmentID"]]  = $row["FullName"];
  }
  if (isset($arrDepartments)) {
    return ($arrDepartments);
  }
}
function GetDepartmentAccessByLogin ($strLogin, $intDepartmentID) {
  $strQuery = "SELECT       ISNULL(isAdmin, 0) AS Admin, ISNULL(isScheduler, 0) AS isScheduler
               FROM         Staff_Web_Config_Departments_Link
               WHERE        (Login = N'$strLogin') 
               AND          (DepartmentID = $intDepartmentID)";
  $db = OpenDatabase();
  $rsUsers = sqlsrv_query($db, $strQuery);
  $row = sqlsrv_fetch_array($rsUsers);

  if (isset($row["isScheduler"])) {
    $arrDepartment["isScheduler"]  = $row["isScheduler"];
    $arrDepartment["isAdmin"]  = $row["Admin"];
  }
  else {
    $arrDepartment["isScheduler"]  = 0;
    $arrDepartment["isAdmin"]  = 0;
  }
  if (!isset($arrDepartments)) {
    return ($arrDepartment);
  }

}




function GetReportsDepartmentsByLogin ($strLogin, $intNoNeg = 0, $intAdmin = 0) {
  $strQuery = "SELECT        Staff_Web_Config_Departments_Link.DepartmentID, Staff_Web_Config_Departments_Link.isDefault, Departments.FullName
               FROM          Staff_Web_Config_Departments_Link 
               INNER JOIN    Departments ON Staff_Web_Config_Departments_Link.DepartmentID = Departments.ID
               WHERE         (Staff_Web_Config_Departments_Link.Login = N'$strLogin') AND (Staff_Web_Config_Departments_Link.ShowReports = 1)";
  if ($intNoNeg == 1) {
    $strQuery.= " AND Staff_Web_Config_Departments_Link.DepartmentID > 0";
  }
  if ($intAdmin == 1) {
    $strQuery.= "  AND (Staff_Web_Config_Departments_Link.isAdmin = 1)";
  }

  $strQuery.= " ORDER BY      Staff_Web_Config_Departments_Link.isDefault DESC, Departments.FullName";

  $db = OpenDatabase();
  $rsUsers = sqlsrv_query($db, $strQuery);
  while ($row = sqlsrv_fetch_array($rsUsers)) {
    $arrDepartments[$row["DepartmentID"]]  = $row["FullName"];
  }
  if (isset($arrDepartments)) {
    return ($arrDepartments);
  }
}

function GetSchedulerDepartmentsByLogin ($strLogin, $intNoNeg = 0, $intAdmin = 0) {
  $strQuery = "SELECT        Staff_Web_Config_Departments_Link.DepartmentID, Staff_Web_Config_Departments_Link.isDefault, Departments.FullName
               FROM          Staff_Web_Config_Departments_Link 
               INNER JOIN    Departments ON Staff_Web_Config_Departments_Link.DepartmentID = Departments.ID
               WHERE         (Staff_Web_Config_Departments_Link.Login = N'$strLogin') AND (Staff_Web_Config_Departments_Link.IsScheduler = 1)";
  if ($intNoNeg == 1) {
    $strQuery.= " AND Staff_Web_Config_Departments_Link.DepartmentID > 0";
  }
  if ($intAdmin == 1) {
    $strQuery.= "  AND (Staff_Web_Config_Departments_Link.isAdmin = 1)";
  }

  $strQuery.= " ORDER BY      Staff_Web_Config_Departments_Link.isDefault DESC, Departments.FullName";

  $db = OpenDatabase();
  $rsUsers = sqlsrv_query($db, $strQuery);
  while ($row = sqlsrv_fetch_array($rsUsers)) {
    $arrDepartments[$row["DepartmentID"]]  = $row["FullName"];
  }
  if (isset($arrDepartments)) {
    return ($arrDepartments);
  }
}

function GetCountSchedulerDepartments($strLogin) {

  $db = OpenDatabase();
  $strQuery = "SELECT        COUNT(id) AS CountDepts
               FROM            Staff_Web_Config_Departments_Link
               WHERE        (Login = N'$strLogin') AND (isScheduler = 1)";
  $rsUser = sqlsrv_query($db, $strQuery);

  $row = sqlsrv_fetch_array($rsUser);

  return ($row['CountDepts']);

}
function GetDefaultBreakID($intDeptID) {
  $db = OpenDatabase();
  $strQuery = "SELECT          ISNULL(ID, 0) AS DefaultID, DefaultDepartment
               FROM            BreaksTableTypes
               WHERE          (DefaultDepartment = $intDeptID)";
  $rsBreak = sqlsrv_query($db, $strQuery);

  $row = sqlsrv_fetch_array($rsBreak);
  if (is_null($row['DefaultID'])) {
    $intBreakID = 0;
  }
  else {
    $intBreakID = $row['DefaultID'];
  }
  return ($intBreakID);
}
/*
This function is  replacement of GetStaffOtionsByDepartment()
*/
function GetStaffOtionsByTeam($strUser = '', $intTeamID = 0, $userID = 0) {

  $pdo = OpenDBLinkA7();
  $sql = "exec [dbo].[usp_get_MySetUp] ?,?";
  $stmt = $pdo->prepare($sql);
  // The parameters
  $stmt->bindParam(1, $userID, PDO::PARAM_INT);
  $stmt->bindParam(2, $strUser, PDO::PARAM_STR);
  $stmt->execute();
  $resultUserSetup = $stmt->fetchAll(PDO::FETCH_ASSOC);

  $arrStaff = array();
  foreach ($resultUserSetup as $row) {
    $arrStaff[$row["schedulingTeamId"]]["TeamName"] = $row["schedulingTeamName"];
    $arrStaff[$row["schedulingTeamId"]]["StaffNumber"] = $row["StaffNumber"];

    if ((isset($row["System Admin"]) && $row["System Admin"]>0)) { 
      $SysAdmin = 1;
    } else { 
      $SysAdmin = 0;
    }
    $arrStaff[$row["schedulingTeamId"]]["isAdmin"] = $SysAdmin;

    if ((isset($row["Scheduling Team Admin"]) && $row["Scheduling Team Admin"]>0)) { 
      $TeamSysAdmin = 1;
    }else { 
      $TeamSysAdmin = 0;
    }
    $arrStaff[$row["schedulingTeamId"]]["isTeamAdmin"] = $TeamSysAdmin;

    $arrStaff[$row["schedulingTeamId"]]["isDefault"] = $row["isDefault"];
    if ((isset($row["Shift Leader"]) && $row["Shift Leader"]>0)) { 
      $ShiftLeader = 1;
    } else { 
      $ShiftLeader = 0;
    }
    $arrStaff[$row["schedulingTeamId"]]["isShiftLeader"] = $ShiftLeader;
    if ((isset($row["Scheduler"]) && $row["Scheduler"]>0)) 
    { 
      $Scheduler = 1;
    } else { 
      $Scheduler = 0; 
    }
    $arrStaff[$row["schedulingTeamId"]]["isScheduler"] = $Scheduler;
    
    if ((isset($row["Scheduling Team Viewer"]) && $row["Scheduling Team Viewer"] > 0)) { 
      $SchedulingTeamViewer = 1;
    } else { 
      $SchedulingTeamViewer = 0;
    }
    $arrStaff[$row["schedulingTeamId"]]["isSchedulingTeamViewer"] = $SchedulingTeamViewer;
	
	if ((isset($row["Team Leader"]) && $row["Team Leader"] > 0)) { 
      $SchedulingTeamLeader= 1;
    } else { 
      $SchedulingTeamLeader = 0;
    }
    $arrStaff[$row["schedulingTeamId"]]["isTeamLeader"] = $SchedulingTeamLeader;
	
    if ((isset($row["Manager"]) && $row["Manager"]>0)) { 
      $Manager = 1;
    } else { $Manager = 0; 
    }
    $arrStaff[$row["schedulingTeamId"]]["isManager"] = $Manager;
    $arrStaff[$row["schedulingTeamId"]]["CurrentFilter"] = "";
    $arrStaff[$row["schedulingTeamId"]]["CurrentDailyFilter"] = "";
    $arrStaff[$row["schedulingTeamId"]]["HourWidth"] = "75";
    $arrStaff[$row["schedulingTeamId"]]["WeeklyFilterOption"] = "";
    $arrStaff[$row["schedulingTeamId"]]["HideRota"] = $row["rota"];
    $arrStaff[$row["schedulingTeamId"]]["ProdDayCount"] = "";
    $arrStaff[$row["schedulingTeamId"]]["ProdStartDay"] = "";
    $arrStaff[$row["schedulingTeamId"]]["RestictView"] = "";
    $arrStaff[$row["schedulingTeamId"]]["FLMaskAfter"] = $row["maskAfter"];
    $arrStaff[$row["schedulingTeamId"]]["ScheduledPersonID"] = $row["ScheduledPersonID"];
    if ((isset($row["Senior Scheduler"]) && $row["Senior Scheduler"]>0)) { 
      $SrScheduler = 1;
    } else { $SrScheduler = 0; 
    }
    $arrStaff[$row["schedulingTeamId"]]["isSeniorScheduler"] = $SrScheduler;
    if ((isset($row["scheduledType"]) && $row["scheduledType"] == 1)) { $Scheduled_Person = 1;
    } else { $Scheduled_Person = 0; 
    }
    $arrStaff[$row["schedulingTeamId"]]["isScheduledPerson"] = $Scheduled_Person;

    if ((isset($row["showProductionView"]) && $row["showProductionView"]>0)) { $Is_Production_view = 1;
    } else { $Is_Production_view = 0; 
    }
    $arrStaff[$row["schedulingTeamId"]]["HasDutiesView"] = $Is_Production_view;
    $arrStaff[$row["schedulingTeamId"]]["HasJobsInWeeklyView"] = $row["ShowJobsInWeeklyView"];
    $arrStaff[$row["schedulingTeamId"]]["Basic Reports"] = $row["Basic Reports"];
    $arrStaff[$row["schedulingTeamId"]]["Advanced Reports"] = $row["Advanced Reports"];
  }

  return $arrStaff;
}

function GetStaffOtionsByDepartment($strUser, $intDepartmentID = 0) {
  $db = OpenDatabase();
  // Get any Scheduled departments.....


  $strQuery = "SELECT        Staff.DepartmentID, Departments.FullName
               FROM          Staff 
               INNER JOIN    Departments ON Staff.DepartmentID = Departments.ID
               WHERE         (Staff.Login = N'$strUser') AND (Staff.DepartmentID <> 255)";

  $rsStaff = sqlsrv_query($db, $strQuery);
  while ($row = sqlsrv_fetch_array($rsStaff)) {

    $arrStaff[$row["DepartmentID"]]["DepartmentName"] = $row["FullName"];
    $arrStaff[$row["DepartmentID"]]["StaffNumber"] = 0;
    $arrStaff[$row["DepartmentID"]]["isAdmin"] = 0;
    $arrStaff[$row["DepartmentID"]]["isDefault"] = 0;
    $arrStaff[$row["DepartmentID"]]["isShiftLeader"] = 0;
    $arrStaff[$row["DepartmentID"]]["isScheduler"] = 0;
    $arrStaff[$row["DepartmentID"]]["isShiftLeader"] = 0;
    $arrStaff[$row["DepartmentID"]]["isManager"] = 0;
    $arrStaff[$row["DepartmentID"]]["CurrentFilter"] = 0;
    $arrStaff[$row["DepartmentID"]]["CurrentDailyFilter"] = 0;
    $arrStaff[$row["DepartmentID"]]["HourWidth"] = 75;
    $arrStaff[$row["DepartmentID"]]["WeeklyFilterOption"] = 0;
    $arrStaff[$row["DepartmentID"]]["HideRota"] = 0;
    $arrStaff[$row["DepartmentID"]]["RestictView"] = 0;
    $arrStaff[$row["DepartmentID"]]["FLMaskAfter"] = 999;
  }

  $strQuery = "SELECT   Staff_Web_Config_Departments_Link.DepartmentID, ISNULL(Staff.StaffNumber, N'0') AS StaffNumber, ISNULL(Staff_Web_Config_Departments_Link.isAdmin, 0) AS isAdmin, 
                  ISNULL(Staff_Web_Config_Departments_Link.isDefault, 0) AS isDefault, ISNULL(Staff_Web_Config_Departments_Link.isShiftLeader, 0) AS isShiftLeader, 
                  ISNULL(Staff_Web_Config_Departments_Link.isScheduler, 0) AS isScheduler, ISNULL(Staff_Web_Config_Departments_Link.CurrentFilter, N'0') AS CurrentFilter, 
                  ISNULL(Staff_Web_Config_Departments_Link.CurrentDailyFilter, N'0') AS CurrentDailyFilter, ISNULL(Staff_Web_Config_Departments_Link.HideRota, N'0') AS HideRota, 
                  ISNULL(Staff_Web_Config.HourWith, 100) AS HourWidth, ISNULL(Staff_Web_Config.WeeklyFilterOption, 0) AS WeeklyFilterOption, ISNULL(Staff_Web_Config.MultiWeeks, 4) 
                  AS MultiWeeks, ISNULL(Staff_Web_Config.HourWith, 90) AS HourWidth, ISNULL(Staff_Web_Config.ProdDayCount, 7) AS ProdDayCount, ISNULL(Staff_Web_Config.ProdStartDay, 0) 
                  AS ProdStartDay, Departments.FullName, ISNULL(Staff_Web_Config_Departments_Link.isManager, 0) AS isManager, Staff_Web_Config_Departments_Link.ContractTypeID, 
                  ISNULL(ContractTypes.RestictView, 0) AS RestictView, Departments.FLMaskAfter
               FROM      Staff_Web_Config_Departments_Link INNER JOIN
                Departments ON Staff_Web_Config_Departments_Link.DepartmentID = Departments.ID LEFT OUTER JOIN
                ContractTypes ON Staff_Web_Config_Departments_Link.ContractTypeID = ContractTypes.id LEFT OUTER JOIN
                Staff_Web_Config ON Staff_Web_Config_Departments_Link.Login = Staff_Web_Config.Login LEFT OUTER JOIN
                Staff ON Staff_Web_Config_Departments_Link.DepartmentID = Staff.DepartmentID AND Staff_Web_Config_Departments_Link.Login = Staff.Login
               WHERE             (Staff_Web_Config_Departments_Link.Login = N'$strUser')";
               if ($intDepartmentID != 0 ) {
                 $strQuery.= "AND (Staff_Web_Config_Departments_Link.DepartmentID = $intDepartmentID)";
               }
  $rsStaff = sqlsrv_query($db, $strQuery);
  while ($row = sqlsrv_fetch_array($rsStaff)) {
    $arrStaff[$row["DepartmentID"]]["DepartmentName"] = $row["FullName"];
    $arrStaff[$row["DepartmentID"]]["StaffNumber"] = $row["StaffNumber"];
    $arrStaff[$row["DepartmentID"]]["isAdmin"] = $row["isAdmin"];
    $arrStaff[$row["DepartmentID"]]["isDefault"] = $row["isDefault"];
    $arrStaff[$row["DepartmentID"]]["isShiftLeader"] = $row["isShiftLeader"];
    $arrStaff[$row["DepartmentID"]]["isScheduler"] = $row["isScheduler"];
    $arrStaff[$row["DepartmentID"]]["isShiftLeader"] = $row["isShiftLeader"];
    $arrStaff[$row["DepartmentID"]]["isManager"] = $row["isManager"];
    $arrStaff[$row["DepartmentID"]]["CurrentFilter"] = $row["CurrentFilter"];
    $arrStaff[$row["DepartmentID"]]["CurrentDailyFilter"] = $row["CurrentDailyFilter"];
    $arrStaff[$row["DepartmentID"]]["HourWidth"] = $row["HourWidth"];
    $arrStaff[$row["DepartmentID"]]["WeeklyFilterOption"] = $row["WeeklyFilterOption"];
    $arrStaff[$row["DepartmentID"]]["MultiWeeks"] = $row["MultiWeeks"];
    $arrStaff[$row["DepartmentID"]]["HourWidth"] = $row["HourWidth"];
    $arrStaff[$row["DepartmentID"]]["HideRota"] = $row["HideRota"];
    $arrStaff[$row["DepartmentID"]]["ProdDayCount"] = $row["ProdDayCount"];
    $arrStaff[$row["DepartmentID"]]["ProdStartDay"] = $row["ProdStartDay"];
    $arrStaff[$row["DepartmentID"]]["RestictView"] = $row["RestictView"];
    $arrStaff[$row["DepartmentID"]]["FLMaskAfter"] = $row["FLMaskAfter"];
  }
  if (isset($arrStaff)) {
    return ($arrStaff);

  }
}

// ####################################################### END New Code


function GetWeeksFromDate ($strStartDate, $strEndDate) {
      $strLoopDate = $strStartDate;
      while (strtotime($strLoopDate) <= strtotime($strEndDate)) {
        $arrDateWeeks[$strLoopDate] = bbcweeknumber($strLoopDate);
	      $strLoopDate = date ("Y-m-d", strtotime("+1 day", strtotime($strLoopDate)));
      }
    return($arrDateWeeks);
}

Function ShowRotaAsWell($date, $intConfirmedDays)    {
  $intConfirmedUnixDate = strtotime("+$intConfirmedDays Days");
  if (strtotime($date) >= $intConfirmedUnixDate) {
    $intShowRotasAsWell = 1;
  }
  else {
    $intShowRotasAsWell = 0;
  }
  return ($intShowRotasAsWell);
}

function SetRotaDutyClass($isworking)    {
  if ($isworking == 0 ) {
    $cellclass = "NotFixedOFF";
  }
  else {
     $cellclass = "NotFixedON ";
  }
  return ($cellclass);
}

Function SetDutyClass($date, $intMaskDays, $intMaskType, $intIsWorking)    {
  $intConfirmedUnixDate = strtotime("+$intMaskDays Days");
  if (strtotime($date) >= $intConfirmedUnixDate) {
    if ($intMaskType == 1) {
      $cellclass = "DutyCellNotWorking";
    }
    else {
      if ($intIsWorking == 0 ) {
        $cellclass = "DutyCellNotWorking";
      }
      else {
        $cellclass = "DutyCellWorking";
      }
    }
  }
  else {
    if ($intIsWorking == 0 ) {
      $cellclass = "DutyCellNotWorking";
    }
    else {
      $cellclass = "DutyCellWorking";
    }
  }
  return ($cellclass);
}

Function SetDutyClassRota($dutyname, $isworking, $upa1)    {
  if ($isworking == 0 ) {
    $cellclass = "NotFixedOFF";
  }
  else {
     $cellclass = "NotFixedON ";
  }
  return ($cellclass);
}


function getupa ($sortcode) {
  if (strpos($sortcode, "U1") === false) {
    $upa = 0;
  }
  else {
    $upa = 1;
  }
  return ($upa);
}

function validateDate($date)
{
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') == $date;
}

function spindate($thisdate) {
  // Returns a date in the format d/m/y
    if(!is_object($thisdate))
    {
      $thisdate = new DateTime($thisdate);
    }
    $thisdate = $thisdate->format('d/m/y');
    return $thisdate;
}

function SpinWeekOrMonth($value) {
  $year = substr($value, 0, 4);
  $month = substr($value, 4, 2);
  return $month.'/'.$year;
}

/**
* This function is used to get the Scheduled Person Team details of a paticular scheduled person.
*
* @param $scheduledPersonId This param contains the ScheduledPersonId.
*
* @return $arrName array Returns the Details of Scheduled Person.
*/
function GetScheduledPersonTeamDetailsNew($scheduledPersonId){

  $pdo = OpenDBLinkA7();

    $strQuery = "exec [dbo].[usp_get_Monthly_SchedulePersonTeamsDetails] ?";
  
    $stmt = $pdo->prepare($strQuery);
    $stmt->bindParam(1, $scheduledPersonId, PDO::PARAM_INT);
    $stmt->execute();
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
  
    $arrName = [];
    foreach ($result as $row) {
        $arrName[$row['TeamID']]['FullName'] = $row['DisplayName'];
        $arrName[$row['TeamID']]['Login'] = $row['NetLogin'];
        $arrName[$row['TeamID']]['StaffNumber'] = $row['StaffNumber'];
        $arrName[$row['TeamID']]['isDefault'] = $row['isDefault'];
        $arrName[$row['TeamID']]['IsHomeTeam'] = $row['IsHomeTeam'];
        $arrName[$row['TeamID']]['Email'] = $row['InternalEmail'];
		    $arrName[$row['TeamID']]['ScheduledPersonID'] = $row['ScheduledPersonID'];
        $arrName[$row['TeamID']]['TeamName'] = $row['TeamName'];  
        if ($row['isDefault'] == 1) {
          $arrName['defaultSchedulingTeamId'] = $row['TeamID'];
        }
        if ($row['IsHomeTeam'] == 1) {
          $arrName['homeTeamId'] = $row['TeamID'];
        }
    }
    return ($arrName);
}

function GetScheduledPersonTeamDetails($scheduledPersonId){

  $pdo = OpenDBLinkA7();

    $strQuery = "exec [dbo].[usp_get_Schedulepersonteamsdetails] ?";
  
    $stmt = $pdo->prepare($strQuery);
    $stmt->bindParam(1, $scheduledPersonId, PDO::PARAM_INT);
    $stmt->execute();
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
  
    $arrName = [];
    foreach ($result as $row) {
        $arrName[$row['TeamID']]['FullName'] = $row['DisplayName'];
        $arrName[$row['TeamID']]['Login'] = $row['NetLogin'];
        $arrName[$row['TeamID']]['StaffNumber'] = $row['StaffNumber'];
        $arrName[$row['TeamID']]['isDefault'] = $row['isDefault'];
        $arrName[$row['TeamID']]['IsHomeTeam'] = $row['IsHomeTeam'];
        $arrName[$row['TeamID']]['Email'] = $row['InternalEmail'];
		    $arrName[$row['TeamID']]['ScheduledPersonID'] = $row['ScheduledPersonID'];

        if ($row['isDefault'] == 1) {
          $arrName['defaultSchedulingTeamId'] = $row['TeamID'];
        }
        if ($row['IsHomeTeam'] == 1) {
          $arrName['homeTeamId'] = $row['TeamID'];
        }
    }
    return ($arrName);
}

function GetUserandFullNameFromStaffNumber($ScheduledPersonID) {
    $pdo = OpenDBLinkA7();
    $strQuery = "exec [dbo].[usp_get_SchedulePersonByStaffNumber] ?";
    $stmt = $pdo->prepare($strQuery);
    $stmt->bindParam(1, $ScheduledPersonID, PDO::PARAM_STR);
    $stmt->execute();
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $arrName = [];
    foreach ($result as $row) {
        $arrName[$row['schedulingTeamId']]['FullName'] = $row['DisplayName'];
        $arrName[$row['schedulingTeamId']]['Login'] = $row['NetLogin'];
        $arrName[$row['schedulingTeamId']]['StaffNumber'] = $row['StaffNumber'];
        $arrName[$row['schedulingTeamId']]['Email'] = $row['Email'];
        $arrName[$row['schedulingTeamId']]['isDefault'] = $row['isDefault'];
		$arrName[$row['schedulingTeamId']]['ScheduledPersonID'] = $row['ScheduledPersonID'];

        if($row['isDefault'] == 1)
          $arrName['defaultSchedulingTeamId'] = $row['schedulingTeamId'];
    }
  
    return ($arrName);
}
/**
  * Get the allocation details of that allocation
  * @param  $allocationId AllocationId of Allocations tbl
  * @return array
  */
function GetAllocationsDetailsByAllocationId($allocationId,$isEdited) {
  $pdo = OpenDBLinkA7();
  try {
    $strQuery = "exec [dbo].[usp_get_AllocationsDetailsByAllocationId] ?,?";
    $stmt = $pdo->prepare($strQuery);
    $stmt->bindParam(1, $allocationId, PDO::PARAM_INT);
    $stmt->bindParam(2, $isEdited, PDO::PARAM_INT);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result;
  } catch(Exception $e) {
    logger()->critical('DB Error', (array) $e);
  }
}

function GetDutyByDayAndTeam($intWeek, $intDay, $intTeamID, $selectedDate,$strDayName) { 
  $pdo = OpenDBLinkA7();
  try {
    $strQuery = "exec [dbo].[usp_get_DutiesByDayAndTeam] ?,?,?,?";
    $stmt = $pdo->prepare($strQuery);
    $stmt->bindParam(1, $intWeek, PDO::PARAM_INT);
    $stmt->bindParam(2, $intDay, PDO::PARAM_INT);
    $stmt->bindParam(3, $intTeamID, PDO::PARAM_INT);
    $stmt->bindParam(4, $selectedDate, PDO::PARAM_STR);
    $stmt->execute();
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if(!empty($result)){
      $response['success'] = true;
      $response['result'] = $result;
      $response['weekNo'] = $strDayName.', '.'Week  '.substr($intWeek,4,2);
  }else{
      $response['success'] = false;
  }
  return json_encode($response);
  } catch(Exception $e) {
    logger()->critical('DB Error', (array) $e);
    echo $e->getMessage();
  } 
}

 /**
  * Get the staff belong to this team and for this day
  * @param  $intWeek WeekNumber of Allocation
  * @param  $intDay iDay of Allocation
  * @param  $intTeamID SchedulingTeamId of Allocation
  * @param  $selectedDate selected date of session allocationdates
  * @return array
  */
function GetStaffDetailsByDayAndTeam($intWeek, $intDay, $intTeamID, $selectedDate, $isShiftleader = '') {
  $pdo = OpenDBLinkA7();
  try {
    $strQuery = "exec [dbo].[usp_get_StaffDetailsByDayAndTeam] ?,?,?,?,?";
    $stmt = $pdo->prepare($strQuery);
    $stmt->bindParam(1, $intWeek, PDO::PARAM_INT);
    $stmt->bindParam(2, $intDay, PDO::PARAM_INT);
    $stmt->bindParam(3, $intTeamID, PDO::PARAM_INT);
    $stmt->bindParam(4, $selectedDate, PDO::PARAM_STR);
    $stmt->bindParam(5, $isShiftleader, PDO::PARAM_INT);
    $stmt->execute();
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    return $result;
  } catch(Exception $e) {
    logger()->critical('DB Error', (array) $e);
  }
}

/**
  * Get the unallocated details by allocationId
  * @param  $allocationId Allocation id
  * @param  $isEdited isedited flag
  * @return array
  */
function getUnallocatedDetailsByAllocationId($allocationId, $isEdited) {
  $pdo = OpenDBLinkA7();
  try {
    if($isEdited != 1) {
      $query = "SELECT ID, DutyName, WeekNumber, iDay, SchedulingTeamId 
                FROM  Allocations
                WHERE ID = :allocationId";
    } else {
      $query = "SELECT ID, DutyName, WeekNumber, iDay, SchedulingTeamId 
                FROM  Allocations_edit
                WHERE AllocationID = :allocationId";
    }

    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':allocationId', $allocationId, PDO::PARAM_INT);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result;
  } catch(Exception $e) {
    logger()->critical('DB Error', (array) $e);
  }
}

function GetStaffScheduledDepartments($strLogin) {
   $db = OpenDatabase();

   $strSQL = "SELECT        Staff.DepartmentID, Staff.Login, Departments.FullName AS DepartmentFullName
              FROM          Staff 
              INNER JOIN    Departments ON Staff.DepartmentID = Departments.ID
              WHERE         (Staff.Login = N'$strLogin') AND (Staff.DepartmentID <> 255)
              ORDER BY      DepartmentFullName";

  $rsUser = sqlsrv_query($db, $strSQL);
  while ($row = sqlsrv_fetch_array($rsUser)) {
    $arrDepartments[$row['DepartmentID']] = $row['DepartmentFullName'];

  }
  if (isset($arrDepartments)) {
    return $arrDepartments;
  }



}


function GetUserDetailsFromStaffNumber ($staffnumber) {
  $db = OpenDatabase();
  $sql = "SELECT        Staff.DepartmentID,Staff.Forename + N' ' + Staff.Surname AS fullname, Staff.Login, Departments.FullName AS DepartmentName
          FROM          Staff
          INNER JOIN    Departments ON Staff.DepartmentID = Departments.ID
          WHERE        (Staff.StaffNumber = '$staffnumber') and Departments.ID<> 255";


  $user = sqlsrv_query($db, $sql);
  $row = sqlsrv_fetch_array($user);

  $arrUser['FullName'] = $row['fullname'];
  $arrUser['DepartmentID'] = $row['DepartmentID'];
  $arrUser['DepartmentName'] = $row['DepartmentName'];
  $arrUser['Login'] = $row['Login'];
  return ($arrUser);
}

/**
  * Get the fulName from staffDetails table
  * @param  $strLogin contains netlogin
  * @return array Fullname 
  */
function GetFullNameFromLogin ($strLogin) {
  
  $pdo = OpenDBLinkA7();
  
  try {
    $strQuery = "exec [dbo].[usp_get_StaffDetailByUserLogon] ?";
    $stmt = $pdo->prepare($strQuery);
    $stmt->bindParam(1, $strLogin, PDO::PARAM_STR);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!empty($result) && isset($result['userDisplayName'])) {
      return $result['userDisplayName'];
    }
  } catch(Exception $e) {
    logger()->critical('DB Error', (array) $e);
  }
  
}

function StaffNumbersInFavGroup ($intID) {
  $db = OpenDatabase();
  $strSQL = "SELECT        staffnumber
             FROM          user_favourites_staff_link
             WHERE         (userfavouriteid = $intID)";

  $rsUsers = sqlsrv_query($db, $strSQL);
  while ($row = sqlsrv_fetch_array($rsUsers)) {
    $arrUsers[$row['staffnumber']] = $intID;

  }
  if (isset($arrUsers)) {
    return($arrUsers);

  }
}
/**
 * Description : use to given Full anem and sort code by team id and ScheduledPersion ID wise
 * @param:$ScheduledPersonID int ,  $schedulingTeamId int
 * return []
 */

function getusernameandsortcode($ScheduledPersonID, $schedulingTeamId) {
  $pdo = OpenDBLinkA7();
  $strQuery = "[dbo].[usp_fetch_fullNameandsortCode_ByScheduledPer_Team] ?,?";
  $stmt = $pdo->prepare($strQuery);
  $stmt->bindParam(1, $ScheduledPersonID, PDO::PARAM_INT);
  $stmt->bindParam(2, $schedulingTeamId, PDO::PARAM_INT);
  $stmt->execute();
  $result = $stmt->fetch(PDO::FETCH_ASSOC);
  $ret[0] = $result['fullname'] ?? '';
  $ret[1] = $result['SortCode'] ?? '';
  return ($ret);
}

function GetLastPublish ($intWeek, $intTeamID) {

  $pdo = OpenDBLinkA7();

  $strQuery = "SELECT UpdatedDate as LastUpdate
              FROM Allocations_published_weeks
              WHERE  (WeekNumber = N'$intWeek') AND (SchedulingTeamId = $intTeamID) AND IsPublished=1";

   $stmt = $pdo->prepare($strQuery);
   $stmt->execute();
   $result = $stmt->fetch(PDO::FETCH_ASSOC);

   if(isset($result['LastUpdate'])) {
    return strtotime($result['LastUpdate']);
   } else {
     return 0;
   }
}

function GetLastEditUTC ($intWeek, $intTeamID) {
  $pdo = OpenDBLinkA7();

  $strQuery = "SELECT        MAX(Teampay_Aux.dbo.SchedJobs.LastModDateTimeUTC) AS MaxLastMod
  FROM            Teampay_Aux.dbo.SchedStaff INNER JOIN
              StaffDetails ON Teampay_Aux.dbo.SchedStaff.ExtStaffNumber = StaffDetails.StaffNumber INNER JOIN
        ScheduledPeople ON ScheduledPeople.StaffDetailsID = StaffDetails.StaffID INNER JOIN
        ScheduledPersonTeam_LINK ON ScheduledPersonTeam_LINK.ScheduledPersonID = ScheduledPeople.ScheduledPersonID INNER JOIN
              Teampay_Aux.dbo.SchedJobs ON Teampay_Aux.dbo.SchedStaff.SchedStaffID = Teampay_Aux.dbo.SchedJobs.SchedResID INNER JOIN
              Teampay_Aux.dbo.TimeDimension ON Teampay_Aux.dbo.SchedJobs.JobDate = Teampay_Aux.dbo.TimeDimension.dDateTime
                WHERE        (Teampay_Aux.dbo.TimeDimension.ixYearWeek = $intWeek) AND (ScheduledPersonTeam_LINK.TeamID = $intTeamID)";

  $stmt = $pdo->prepare($strQuery);
  $stmt->execute();
  $result = $stmt->fetch(PDO::FETCH_ASSOC);

  if(isset($result['MaxLastMod'])) {
    return $result['MaxLastMod'];
  } else {
    return 0;
  }
}





function getdayofweek ($date) {
  $dowMap = array(
      "Sat"  => 0,
      "Sun"  => 1,
      "Mon"  => 2,
      "Tue"  => 3,
      "Wed"  => 4,
      "Thu"  => 5,
      "Fri"  => 6
  );
  return $dowMap[date('D', strtotime($date))];
}
function getbst ($date) {
  date_default_timezone_set('Europe/London');
  return date("I", strtotime($date." 03:00"));
}
/* strpos that takes an array of values to match against a string
 * note the stupid argument order (to match strpos)
 */
function strpos_arr_reverse($haystack, $needle) {
    if(!is_array($needle)) $needle = array($needle);
    foreach($needle as $what) {
        if(($pos = stripos($haystack, $what))!==false) return 1;
    }
    return 0;
}

/* strpos that takes an array of values to match against a string
 * note the stupid argument order (to match strpos)
 */
function strpos_arr($haystack, $needle) {
    if(!is_array($needle)) $needle = array($needle);
    foreach($needle as $what) {
        if(($pos = stripos($haystack, $what))!==false) return $pos;
    }
    return false;
}

/* Similar to strpos_arr except matches the start ONLY */
function strpos_arr_start($haystack, $needle) {
  $haystack = strtoupper($haystack);
  foreach($needle as $what) {
    $what = strtoupper($what);
    if($what == substr($haystack, 0, strlen($haystack))) return 1;
  }
  return false;
}

function timetohours ($duration) {
  $arrdur = explode(":", $duration);
  $hours = (($arrdur[0] * 60) + $arrdur[1]) / 60;
  return $hours;
}
function timetoseconds ($duration) {
  $arrdur = explode(":", $duration);
  $seconds = (($arrdur[0] * 3600) + ($arrdur[1] * 60));
  return $seconds;
}

function doubletoseconds ($double) {
    if(!isset($double) || $double == '')
        $double = 0;
  $time = ($double * 86400) + 1;
  // Round to the nearest minute
  $time = round($time/60)*60;
  return $time;
}

function escapeSingleQuotes($string){
    //escapse single quotes
    $singQuotePattern = "/'/i";
    $singQuoteReplace = "''";
    return(stripslashes(preg_replace($singQuotePattern, $singQuoteReplace, $string)));
}

function escapeSingleQuotesEregiReplace($string){
  //escapse single quotes
  $singQuotePattern = "'";
  $singQuoteReplace = "''";
  return(stripslashes(eregi_replace($singQuotePattern, $singQuoteReplace, $string)));
}

function GetMenuItems () {
  try {
    $pdo = OpenDBLinkA7();
     $strQuery = "SELECT ID, Description, URL
                  FROM   HomeMenuShortcuts
                  ORDER BY Description";
      $stmt = $pdo->prepare($strQuery);
      $stmt->execute();
      $rsMenus = $stmt->fetchAll(PDO::FETCH_ASSOC);
      
      $arrMenuItems = array();
    if(count($rsMenus)>0){
      foreach($rsMenus as $row){
            $arrMenuItems[$row['ID']]['Description'] = $row['Description'];
            $arrMenuItems[$row['ID']]['URL'] = $row['URL'];
          }
      }
      return ($arrMenuItems);
  } 
  catch(Exception $e) {
    logger()->critical('DB Error', (array) $e);
  }

}

function countallocations($arrAllocations, $StartWeek, $EndWeek){
  for ($currweek = $StartWeek; $currweek <= $EndWeek; $currweek = addweeks($currweek, 1)) {
    for ($i=0; $i <= 6; $i++) {
      $dutycount[$currweek][$i]['working'] = 0;
      $dutycount[$currweek][$i]['notworking'] = 0;
    }
  }
  foreach ($arrAllocations as $value) {

    if (isset($value["fullname"])) {
      $thissn = $value["staffnumber"];
      for ($currweek = $StartWeek; $currweek <= $EndWeek; $currweek = addweeks($currweek, 1)) {
        for ($i=0; $i <= 6; $i++) {
          if (isset($value[$currweek][$i]["isworking"])) {
            if ($value[$currweek][$i]["isworking"] == 1) {
              $dutycount[$currweek][$i]['working'] = $dutycount[$currweek][$i]['working'] + 1;
            }
          }
        }
      }
    }
  }
  return ($dutycount);
}

function setdutycounter() {
  $db = OpenDatabase();
  $query = "SELECT description, DepartmentID, id, isworking, textcolour
            FROM  workingdays";

  $working = sqlsrv_query($db, $query);
  while($row = sqlsrv_fetch_array($working)){
    if ($row['isworking'] == 0) {
      $arrsession[$row['DepartmentID']]["notworking"][$row['id']] = $row['description'];
      $arrsession[$row['DepartmentID']]["textcolour"][$row['id']] = $row['textcolour'];
    }
    else {
      $arrsession[$row['DepartmentID']]["working"][$row['id']] = $row['description'];
    }
  }

  $_SESSION['counter'] = $arrsession;
}

function GetStaffInTeamSimple ($teamId, $sDate, $eDate) {
  $intNoLogin = 0;
  $pdo = OpenDBLinkA7();
  $query = "EXEC Usp_GetStaffInTeam ?, ?, ?, ?";
  $stmt = $pdo->prepare($query);
  $stmt->bindParam(1, $teamId, PDO::PARAM_INT);
  $stmt->bindParam(2, $intNoLogin, PDO::PARAM_STR);
  $stmt->bindParam(3, $sDate, PDO::PARAM_STR);
  $stmt->bindParam(4, $eDate, PDO::PARAM_STR);
  $stmt->execute();
  $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
  foreach($result as $row){
      $arrstaff[$row['ScheduledPersonID']] = $row['fullname'];
  }

  return ($arrstaff);
}
/**
 * Decription : Get Username Where logged user is Scheduler or above 
 * @param :$strUserID int,
 * @param :$intWeekNumber int,
 * @param : $intDay int
 * return [];
 * 
 */
function GetStaffInTeamWithAllocation($strUserID, $intWeekNumber, $intDay) {
 $pdo = OpenDBLinkA7();
 try { 
    $strQuery = "exec [dbo].[usp_get_GetStaffInTeamWithAllocation] :intDay,:strUserID,:intWeekNumber";
    $stmt = $pdo->prepare($strQuery);
    $stmt->bindParam(':intDay',$intDay, PDO::PARAM_INT);
    $stmt->bindParam(':strUserID',$strUserID, PDO::PARAM_INT);//Admin User
    $stmt->bindParam(':intWeekNumber',$intWeekNumber, PDO::PARAM_INT);
    $stmt->execute();
    $staff = $stmt->fetchAll(PDO::FETCH_ASSOC);
  } catch(Exception $e) {
    logger()->critical('DB Error', (array) $e);
  }
    if (!empty($staff)) {
    foreach ($staff as $row)
    { 
      if(!empty($row['Netlogin'])) {
        $arrstaff[$row['ScheduledPersonID'].'_'.$row['Netlogin']] = $row['fullname'].' {'.$row['TeamFullName'].'}';
      }
    }
  }
  if (isset($arrstaff)) {
    return ($arrstaff);
  } else {
    return [];
  }
}
function GetStaffInDepartmentWithRota ($intTeamID, $intNoLogin = 0) {
  $pdo = OpenDBLinkA7();

  $query = "exec usp_GetStaffInTeamWithRota ?";
  $stmt = $pdo->prepare($query);
    $stmt->bindValue(1, $intTeamID, PDO::PARAM_INT);
    $stmt->execute();
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
	$arrstaff[0] = 'Select person';
  foreach($result as $row){
      $arrstaff[$row['ScheduledPersonID']] = $row['fullname'];
  }
  if (isset($arrstaff)) {
    return ($arrstaff);
  }
}

function countrequiredshifts($intDepartmentID) {
$db = OpenDatabase();
  $query = "SELECT        COUNT(skills_duties.ID) AS countduties, skills_duties.BST, skills_duties_days.dotw
            FROM          skills_duties 
            INNER JOIN    skills_duties_days ON skills_duties.ID = skills_duties_days.duty_id 
            GROUP BY skills_duties.BST, skills_duties.DepartmentID, skills_duties_days.dotw
            HAVING        (skills_duties.DepartmentID = $intDepartmentID)
            ORDER BY skills_duties.BST, skills_duties_days.dotw";

  $requiredcount = sqlsrv_query($db, $query);
  while($row = sqlsrv_fetch_array($requiredcount)){
    $arrreq[$row['BST']][$row['dotw']] = $row['countduties'];
  }
  if (isset($arrreq)) {
    return ($arrreq);
  }
}


function gettextcolour($dutyname, $arrTextColours) {
  $textcolour = '#330066';
  $dutyname = strtoupper($dutyname);
  if (isset($arrTextColours)) {
    foreach($arrTextColours as $id => $arrTextColour) {
      $strDescription = strtoupper($arrTextColour['Description']);
     if($strDescription == substr($dutyname, 0, strlen($dutyname))) {
        $textcolour = $arrTextColour['TextColour'];
        break;
      }
    }
  }
  return $textcolour;
}

function intotohex($int) {

  $hex = dechex($int);
  if ($int < 0) {
   $colour = '#0080D0';
  }
  else {

  switch (strlen($hex)) {
    case 0:
      $colour = '#000000';
      break;
    case 2:
      $colour = '#'.$hex.'0000';
      break;

    case 4:
      $colour = '#'.substr($hex, 2, 2).substr($hex, 0, 2).'00';
      break;
    case 6:
      $colour = '#'.substr($hex, 4, 2).substr($hex, 2, 2).substr($hex, 0, 2);
      break;
    default:
      $colour = '#0000DD';
      break;
  }
  }
   return ($colour);
}
/**
 * Description :  get Admin statsus in slectedLeave Group
 * @param :$strLogin str
 * @param :$intGroupID int
 */
function GetAdminLeaveRequestGroupsAdminFromLogin ($strLogin, $intGroupID) {
  $pdo = OpenDBLinkA7();
  try {
    $strQuery ="exec [dbo].[usp_fetchAdminStatusfromLeaveRequestGroups] :strLogin,:intGroupID"; 
    $stmt = $pdo->prepare($strQuery);
    $stmt->bindParam(':strLogin', $strLogin, PDO::PARAM_STR);
    $stmt->bindParam(':intGroupID', $intGroupID, PDO::PARAM_INT);
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
  } catch(Exception $e) {
    logger()->critical('DB Error', (array) $e);
   }
   if (!isset($row) || !isset($row['Admin']) || is_null($row['Admin'])) {
     return(2);
   } else {
     return ($row['Admin']);
   }
}
/**
 * Dscription -GetLeaveRequestGroupsFromLogin
 * @param : $strLogin str,
 * @param : $isDivisionalAdmin str ,
 * @param : $systemAdmin str,
 * return []
 * 
 */
function GetAdminLeaveRequestGroupsFromLogin ($strLogin,$isDivisionalAdmin = 0) {

  $pdo = OpenDBLinkA7();
  try {
    $systemAdmin = isset($_SESSION['user']['SysAdmin']) ? $_SESSION['user']['SysAdmin'] :'0';
    $strQuery ="exec [dbo].[usp_GetAdminLeaveRequestGroupsFromLogin] :strLogin,:isDivisionalAdmin,:systemAdmin";  
    $stmt = $pdo->prepare($strQuery);
    $stmt->bindParam(':strLogin', $strLogin, PDO::PARAM_STR);
    $stmt->bindParam(':isDivisionalAdmin', $isDivisionalAdmin, PDO::PARAM_STR);
    $stmt->bindParam(':systemAdmin', $systemAdmin, PDO::PARAM_STR);
    $stmt->execute();
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
  } catch(Exception $e) {
    logger()->critical('DB Error', (array) $e);
   }
  if (!empty($result)) {
    foreach($result as $row) {
      $arrGroups[$row['ID']]['Admin'] = $row['Admin'];
      $arrGroups[$row['ID']]['Description'] = $row['Description'];
      $arrGroups[$row['ID']]['HoursPerLeaveDay'] = $row['HoursPerLeaveDay'];
      $arrGroups[$row['ID']]['ShowLeaveOverLimit'] = $row['ShowLeaveOverLimit'];
      $arrGroups[$row['ID']]['SummerLeaveOverLimit'] = $row['SummerLeaveOverLimit'];
      $arrGroups[$row['ID']]['ExtraLeaveClicks'] = $row['ExtraLeaveClicks'];
      $arrRequestsAllowed = explode(',' , $row['RequestsAllowedMonthly']);
      $arrGroups[$row['ID']]['RequestsAllowedYearly'] = $row['RequestsAllowedYearly'];
      foreach ($arrRequestsAllowed as $intMonth => $intNumAllowed) {
        $arrGroups[$row['ID']]['RequestsAllowedMonthly'][$intMonth] = $intNumAllowed;
      }
      $arrGroups[$row['ID']]['email'] = $row['email'];
      $arrGroups[$row['ID']]['emailcopiesto'] = $row['emailcopiesto'];
	  /* Allow Part Days of Leave Request - Start */
      $arrGroups[$row['ID']]['IsPartDayLeaveAllowed'] = $row['IsPartDayLeaveAllowed'];   
      $arrGroups[$row['ID']]['ID'] = $row['ID'];
	  /* Allow Part Days of Leave Request - End */
      $arrGroups[$row['ID']]['DivisionID'] = $row['DivisionID'];
      $arrGroups[$row['ID']]['DivisionName'] = $row['DivisionName'];
	  $arrGroups[$row['ID']]['AllowEmails'] = $row['allowEmails'];
    }
  }
    if (isset($arrGroups)) {
      return ($arrGroups);
    } else{
      return [];
    }
  
}


function GetSiteIsDown(){
  $intIsDown=0;
  $row ='';
  $casevar ='FETCH';
  $rowID =null;
  $strStartTime ='';
  $strEndTime='';
  $pdo = OpenDBLinkA7();
  $strQuery = "exec [dbo].[usp_SystestemDownTime] :casevar ,:rowID ,:strStartTime, :strEndTime";
  $stmt = $pdo->prepare($strQuery);
  $stmt->bindParam(':casevar', $casevar, PDO::PARAM_STR);
  $stmt->bindParam(':rowID', $rowID, PDO::PARAM_INT);
  $stmt->bindParam(':strStartTime', $strStartTime, PDO::PARAM_STR);
  $stmt->bindParam(':strEndTime', $strEndTime, PDO::PARAM_STR);
  $stmt->execute();
  $row = $stmt->fetch(PDO::FETCH_ASSOC);
  if (!empty($row)) {
    $SavedstartTime = strtotime($row['StartTime']);
    $Savedendtime = strtotime($row['EndTime']);
   if ($SavedstartTime < time() && $Savedendtime > time()) {
      $intIsDown = 1;
    }
  }
 return ($intIsDown);
}





/**
  * Store or Update EDP overtime volunteers details
  * @param  $dteStartDate startdate of Edp
  * @param  $dteEndDate enddate of Edp
  * @param  $schedulingTeamId of Edp
  * @param  $schedulingPersonId of Edp
  * @return array
  */
function readedp($dteStartDate, $dteEndDate, $schedulingPersonId = 0, $schedulingTeamId = 0) 
{
  $pdo = OpenDBLinkA7();
  if (($schedulingPersonId!=0) && ($schedulingTeamId!=0)) {
    $query = "SELECT id, SchedulingPersonId, ddate, SchedulingTeamId, history
              FROM  edp
              WHERE (ddate >= CONVERT(DATETIME, :dteStartDate, 102))
              AND (ddate <= CONVERT(DATETIME, :dteEndDate, 102))
              AND (SchedulingPersonId = :schedulingPersonId)";
    $stmt = $pdo->prepare($query);
    $stmt->bindValue(':dteStartDate', $dteStartDate, PDO::PARAM_STR);
    $stmt->bindValue(':dteEndDate', $dteEndDate, PDO::PARAM_STR);
    $stmt->bindValue(':schedulingPersonId', $schedulingPersonId, PDO::PARAM_INT);
  } else {
    $query = "SELECT id, SchedulingPersonId, ddate, SchedulingTeamId, history
              FROM  edp
              WHERE (ddate >= CONVERT(DATETIME, :dteStartDate, 102))
              AND (ddate <= CONVERT(DATETIME, :dteEndDate, 102))";
    $stmt = $pdo->prepare($query);
    $stmt->bindValue(':dteStartDate', $dteStartDate, PDO::PARAM_STR);
    $stmt->bindValue(':dteEndDate', $dteEndDate, PDO::PARAM_STR);
  }
  $stmt->execute();
  $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
  
  foreach($result as $row) {
    $ddate = date("Y-m-d", strtotime($row['ddate']));
    $arrEDP[$row['SchedulingPersonId']][$ddate] = 1;
  }  
  if (isset($arrEDP)) {
    return ($arrEDP);
  }
}

/*
*    Function to calculate which days are British bank holidays (England & Wales) for a given year.
*
*    Created by David Scourfield, 07 August 2006, and released into the public domain.
*    Anybody may use and/or modify this code.
*
*    USAGE:
*
*    array calculateBankHolidays(int $yr)
*
*    ARGUMENTS
*
*    $yr = 4 digit numeric representation of the year (eg 1997).
*
*    RETURN VALUE
*
*    Returns an array of strings where each string is a date of a bank holiday in the format "yyyy-mm-dd".
*
*    See example below
*
*/

function calculateBankHolidays($yr) {
    $bankHols = Array();

    // New year's:
    switch ( date("w", strtotime("$yr-01-01 12:00:00")) ) {
        case 6:
            $bankHols["$yr-01-03"] = "New Year's Day (*)";
            break;
        case 0:
            $bankHols["$yr-01-02"] = "New Year's Day (*)";
            break;
        default:
            $bankHols["$yr-01-01"] = "New Year's Day";
    }

    // Good friday:
    $bankHols[date("Y-m-d", strtotime( "+".(easter_days($yr) - 2)." days", strtotime("$yr-03-21 12:00:00")))] = "Good Friday";

    // Easter Monday:
    $bankHols[date("Y-m-d", strtotime( "+".(easter_days($yr) + 1)." days", strtotime("$yr-03-21 12:00:00")))] = "Easter Monday";

    // May Day:
    if ($yr == 1995) {
        $bankHols["1995-05-08"] = "May Day"; // VE day 50th anniversary year exception
    } elseif ($yr == 2020) {
        $bankHols["2020-05-08"] = "May Day"; // VE day 50th anniversary year exception
      }
      else {
        switch (date("w", strtotime("$yr-05-01 12:00:00"))) {
            case 0:
                $bankHols["$yr-05-02"] = "May bank holiday";
                break;
            case 1:
                $bankHols["$yr-05-01"] = "May bank holiday";
                break;
            case 2:
                $bankHols["$yr-05-07"] = "May bank holiday";
                break;
            case 3:
                $bankHols["$yr-05-06"] = "May bank holiday";
                break;
            case 4:
                $bankHols["$yr-05-05"] = "May bank holiday";
                break;
            case 5:
                $bankHols["$yr-05-04"] = "May bank holiday";
                break;
            case 6:
                $bankHols["$yr-05-03"] = "May bank holiday";
                break;
        }
    }

    // Whitsun:
    if ($yr == 2002) { // exception year
        $bankHols["2002-06-03"] ="Queen Elizabeth's Golden Jubilee";
        $bankHols["2002-06-04"] = "Spring Bank";;
    } else {
        switch (date("w", strtotime("$yr-05-31 12:00:00"))) {
            case 0:
                $bankHols["$yr-05-25"] = "Spring Bank";
                break;
            case 1:
                $bankHols["$yr-05-31"] = "Spring Bank";
                break;
            case 2:
                $bankHols["$yr-05-30"] = "Spring Bank";
                break;
            case 3:
                $bankHols["$yr-05-29"] = "Spring Bank";
                break;
            case 4:
                $bankHols["$yr-05-28"] = "Spring Bank";
                break;
            case 5:
                $bankHols["$yr-05-27"] = "Spring Bank";
                break;
            case 6:
                $bankHols["$yr-05-26"] = "Spring Bank";
                break;
        }
    }

    // Summer Bank Holiday:
    switch (date("w", strtotime("$yr-08-31 12:00:00"))) {
        case 0:
            $bankHols["$yr-08-25"] = "Summer bank holiday";
            break;
        case 1:
            $bankHols["$yr-08-31"] = "Summer bank holiday";
            break;
        case 2:
            $bankHols["$yr-08-30"] = "Summer bank holiday";
            break;
        case 3:
            $bankHols["$yr-08-29"] = "Summer bank holiday";
            break;
        case 4:
            $bankHols["$yr-08-28"] = "Summer bank holiday";
            break;
        case 5:
            $bankHols["$yr-08-27"] = "Summer bank holiday";
            break;
        case 6:
            $bankHols["$yr-08-26"] = "Summer bank holiday";
            break;
    }

    // Christmas:
    switch ( date("w", strtotime("$yr-12-25 12:00:00")) ) {
        case 5:
            $bankHols["$yr-12-25"] = "Christmas Day";
            $bankHols["$yr-12-28"] = "Boxing Day (*)";
            break;
        case 6:
            $bankHols["$yr-12-27"] = "Christmas Day (*)";
            $bankHols["$yr-12-28"] = "Boxing Day (*)";
            break;
        case 0:
            $bankHols["$yr-12-26"] = "Boxing Day";
            $bankHols["$yr-12-27"] = "Christmas Day (*)";
            break;
        default:
            $bankHols["$yr-12-25"] = "Christmas Day";
            $bankHols["$yr-12-26"] = "Boxing Day";
    }

    // Millenium eve
    if ($yr == 1999) {
        $bankHols["1999-12-31"] = "Millenium Bank Holiday";
    }
    return $bankHols;
}

function calculateBankHolidayst($yr) {
  $bankHols = Array();
  try {
    $pdo = OpenDBLinkA7();
    $sql = "SELECT ixDayInMonth, ixMonthInYear, sEvent
            FROM TimeDimension 
            WHERE fHolidayFlag = 1 AND ixYear = $yr";

    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $rsBankHolidays = $stmt->fetchAll(PDO::FETCH_ASSOC);
  }
  catch (PDOException $e) {
    logger()->critical('db error', (array) $e);
  }

  // $bankHols["1999-12-31"] = "Millenium Bank Holiday";
  foreach($rsBankHolidays as $rbh) {
    $intDate = (int)$rbh['ixDayInMonth'];
    $intDate = strlen(trim($intDate)) == 1 ? "0".$intDate : $intDate;

    $intMonth = (int)$rbh['ixMonthInYear'];
    $intMonth = strlen(trim($intMonth)) == 1 ? "0".$intMonth : $intMonth;

    $rbhdate = $yr.'-'.$intMonth.'-'.$intDate;
    $bankHols[$rbhdate] = $rbh['sEvent'];
  }

  // New year's:
  switch ( date("w", strtotime("$yr-01-01 12:00:00")) ) {
    case 6:
      $bankHols["$yr-01-03"] = "New Year's Day (*)";
      break;
    case 0:
      $bankHols["$yr-01-02"] = "New Year's Day (*)";
      break;
    default:
      $bankHols["$yr-01-01"] = "New Year's Day";
  }

  // Christmas:
  switch ( date("w", strtotime("$yr-12-25 12:00:00")) ) {
    case 5:
      $bankHols["$yr-12-25"] = "Christmas Day";
      $bankHols["$yr-12-28"] = "Boxing Day (*)";
      break;
    case 6:
      $bankHols["$yr-12-27"] = "Christmas Day (*)";
      $bankHols["$yr-12-28"] = "Boxing Day (*)";
      break;
    case 0:
      $bankHols["$yr-12-26"] = "Boxing Day";
      $bankHols["$yr-12-27"] = "Christmas Day (*)";
      break;
    default:
      $bankHols["$yr-12-25"] = "Christmas Day";
      $bankHols["$yr-12-26"] = "Boxing Day";
  }
  return ($bankHols);
}
// ########################################## Get the week day number from a week and date
function dayofweek($date, $intWeek) {
  for ($i=0; $i < 7; $i++ ) {
    if (datefromweek($intWeek, $i) == $date) {
      break;
    }
  }
  return $i;
}


function calcmonthdiff($startdate, $enddate) {
  $uStart = strtotime($startdate);
  $uEnd = strtotime($enddate);
  $diff = ((date("Y", $uEnd) * 12) + date("n", $uEnd)) - ((date("Y", $uStart) * 12) + date("n", $uStart));

  if ($diff < 0) {
    $diff = 0;
  }
  if ($diff > 12) {
    $diff = 12;
  }
  return $diff;
}

function ExplodeStringToArray ($strToExplode) {

    $arrTemp = explode(",", $strToExplode);
    foreach ($arrTemp as $key) {
      $key = trim($key);
      $arrReturn[$key] = $key;
    }

  if (isset($arrReturn)) {
    return ($arrReturn);
  }
}

function RoundFifteenMins ($seconds) {
  $rounded_seconds = floor($seconds / (15 * 60)) * (15 * 60);
  return ($rounded_seconds);
}


function GetTimeInDutyFromOffset ($intDutyID, $offset) {

    $query = "SELECT ID,StartTime,EndTime FROM  Allocations WHERE (ID = $intDutyID)";

      $pdo = OpenDBLinkA7();
      $stmt = $pdo->prepare($query);
      $stmt->execute();
      $row = $stmt->fetch(PDO::FETCH_ASSOC);
      
      $dutyStartTime = intval($row['StartTime']);
      $dutyEndTime = intval($row['EndTime']);

      $intStartTime = intval($row['StartTime']);
      $intEndTime = intval($row['EndTime']);
      $intDuration = $intEndTime - $intStartTime;
      if($intStartTime>$intEndTime){
        $intEndTime= $intEndTime+86400;
      }
      $intStartTime = RoundFifteenMins($intStartTime + (($intEndTime - $intStartTime) * $offset));
      $result['StartTime'] =  $intStartTime;
      $result['dutyStartTime'] =  $dutyStartTime;
      $result['dutyEndTime'] =  $dutyEndTime;
      return $result;
}

function floorToFraction($number, $denominator = 1)
{
    $x = floor($number * $denominator)/$denominator;
    return $x;
}

function CheckisEdited($intTeamID, $intWeek, $day) {
    /* REM: NOT adding InstanceID in where clause as departmentid is coming on the basis of instanceid*/
  $pdo = OpenDBLinkA7();
  $day = intval($day);
  $query = "SELECT       isEdited
            FROM         DayIsEdited
            WHERE        (SchedulingTeamId = $intTeamID)
            AND          (WeekNumber = $intWeek)
            AND          (iDay = $day)";

    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
  
  if(!empty($row))
  {
      $intIsEdited = $row['isEdited'];
  }
  else{
      $intIsEdited = 0;
  }
  return ($intIsEdited);
}

function CheckisEditedPeriod($intTeamId, $intStartWeek, $intEndWeek) {
  $commonObj = new classCommonDBFunctions();
  try {
    $pdo = OpenDBLinkA7();
    $strQuery = "SELECT isEdited, WeekNumber, iDay FROM DayIsEdited WHERE (SchedulingTeamId = ?)
    AND (WeekNumber >= ?) AND (WeekNumber <= ?)";
    $stmt = $pdo->prepare($strQuery);
    $stmt->bindValue(1, $intTeamId, PDO::PARAM_INT);
    $stmt->bindValue(2, $intStartWeek, PDO::PARAM_INT);
    $stmt->bindValue(3, $intEndWeek, PDO::PARAM_INT);
    $stmt->execute();
    $QueryData = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if(!empty($QueryData)) {
      foreach($QueryData as $row) {
        $datefromweek =$commonObj->GetWeekStartDateByWeekNoFromTimeDim($row['WeekNumber'],'ByweeknoAndIDayOnly',$row['iDay']);
        $strCurrentDate = substr($datefromweek['dDateTime'],0,10);
        $arrIsEdited[$strCurrentDate] = $row['isEdited'];
      }
    }
    if(isset($arrIsEdited)) {
      return ($arrIsEdited);
    } else{
      return false;
    }  
  } catch (PDOException $e) {
    logger()->critical('DB Error', (array) $e);
  }
return false;

}
function GetMessage($intMessageID) {
  $strMessage = '';
  $pdo = OpenDBLink();
  $strQuery = "SELECT messagecontent FROM messages WHERE messsageid = $intMessageID";
  $stmt = $pdo->prepare($strQuery);
  $stmt->bindValue(1, $intMessageID, PDO::PARAM_INT);
  $stmt->execute();
  $QueryData = $stmt->fetch(PDO::FETCH_ASSOC);
  $strMessage = nl2br($QueryData['messagecontent']);
  return($strMessage);
}

//function to get lock and unloack day for daily allocation screen based on Scheduling Team
function LockUnlockDay ($strDate, $intSchedulingTeamId, $intAction) {

  switch ($intAction) {
    case 0;
      $history = '<hr>Day marked as Locked by '.$_SESSION['user']['FullName'].' at '.date("H:i").' on '.date("d/m/Y");
      break;
    case 1;
      $history = '<hr>Day marked as Un-Locked by '.$_SESSION['user']['FullName'].' at '.date("H:i").' on '.date("d/m/Y");
      break;
    case 2;
      $history = '<hr>Day marked as Auto-Lock by '.$_SESSION['user']['FullName'].' at '.date("H:i").' on '.date("d/m/Y");
      break;
  }
  $history = escapeSingleQuotes($history);
  $strDate = $strDate . " 00:00:00";

try{
	$pdo = OpenDBLinkA7();
	$strQuery = "exec usp_LockUnlockDay ?, ?, ?, ?";
	$stmt = $pdo->prepare($strQuery);
	$stmt->bindParam(1, $history, PDO::PARAM_STR);
	$stmt->bindParam(2, $strDate, PDO::PARAM_STR);
	$stmt->bindParam(3, $intSchedulingTeamId, PDO::PARAM_INT);
	$stmt->bindParam(4, $intAction, PDO::PARAM_INT);
	return (bool)$stmt->execute();
  } catch (PDOException $e) {
		logger()->critical('db error', (array) $e);
		echo $e->getMessage();
        }
}

/**
 * Description : GetLeaveRequest Decription By ID
 * @param : $intGroupID int
 * return []
 */
function GetLeaveRequestDescFromID ($intGroupID) {
  try {
  $pdo = OpenDBLinkA7();
  $query = "SELECT Description FROM LeaveRequestGroups WHERE (id = :intGroupID)";
  $stmt = $pdo->prepare($query);
  $stmt->bindParam(':intGroupID', $intGroupID, PDO::PARAM_INT);
  $stmt->execute();
  $row = $stmt->fetch(PDO::FETCH_ASSOC);
  } catch(Exception $e) {
  logger()->critical('DB Error', (array) $e);
 }
  if (!empty($row)) {
  $LeaveRequestGroupDesc = $row['Description'];
  } else {
    $LeaveRequestGroupDesc=''; 
  }
  return ($LeaveRequestGroupDesc);
}

function GetLeaveRequestGroups () {
  $db = OpenDatabase();

  $query = "SELECT    id, Description
            FROM      LeaveRequestGroups
            ORDER BY  Description";

  $rsGroups = sqlsrv_query($db, $query);

  while($row = sqlsrv_fetch_array($rsGroups)){
    $arrGroup[$row['id']] = $row['Description'];
  }
  return ($arrGroup);
}

function GetFilterOptions($intFilterID) {
  $db = OpenDatabase();
  $query = "SELECT      Description, SortOrder, DepartmentID
            FROM        AutoPagesFilters
            WHERE       (id = $intFilterID)";

  $rsFilter = sqlsrv_query($db, $query);

  $row = sqlsrv_fetch_array($rsFilter);
  $arrFilter['Description'] = $row['Description'];
  $arrFilter['DepartmentID'] = $row['DepartmentID'];
  $arrFilter['SortOrder'] = $row['SortOrder'];
  if (isset($arrFilter)) {
    return ($arrFilter);
  }

}


function GetSkillNameFromID($id) {
  $db = OpenDatabase();
  $strSQL = "SELECT      programmename
             FROM        skills_programmes
             WHERE      (ID = $id)";
  $rsSkill = sqlsrv_query($db, $strSQL);
  $row = sqlsrv_fetch_array($rsSkill);
  return ($row['programmename']);

}

function GetGroupNameFromID($id) {
  $db = OpenDatabase();
  $strSQL = "SELECT        description
             FROM          user_favourites
             WHERE         (ID = $id)";
  $rsGroup = sqlsrv_query($db, $strSQL);
  $row = sqlsrv_fetch_array($rsGroup);
  return ($row['description']);

}

function GetNameColours() {
  $db = OpenDatabase();
  $strSQL = "SELECT     ID, HexColour
             FROM       StaffTextColours";

  $rsColours = sqlsrv_query($db, $strSQL);

  while($row = sqlsrv_fetch_array($rsColours)){
    $arrColours[$row['ID']] = $row['HexColour'];
  }
  if (isset($arrColours)) {
    return ($arrColours);
  }
}


function GetContractTypes() {
  $db = OpenDatabase();
  $strSQL = "SELECT        id, ContractType
             FROM          ContractTypes
             ORDER BY      ContractType";

  $rsContracts = sqlsrv_query($db, $strSQL);

  while($row = sqlsrv_fetch_array($rsContracts)){
    $arrContracts[$row['id']] = $row['ContractType'];
  }
  if (isset($arrContracts)) {
    return ($arrContracts);
  }
}


function ShowInfoHistory ($strLogin) {
      echo '<img border="0" onclick="javascript:ShowUserInfo(\''.$strLogin.'\');" src="../images/info.png" width="12px" height="12px">';
      echo '&nbsp;&nbsp;&nbsp;<img border="0" onclick="javascript:ShowUserHistory(\''.$strLogin.'\');" src="../images/history.png" width="12px" height="12px">';
}

function GetIsSysAdmin($strUser) {
  if (isset($_SESSION['user']['SysAdmin'])) {
    $intSysAdmin = $_SESSION['user']['SysAdmin'];
  }
  else {
    $db = OpenDatabase();
    $strQuery = "SELECT     SysAdmin
                 FROM       Staff_Web_Config
                 WHERE      (Login = N'$strUser')";
    $rsAdmin = sqlsrv_query($db, $strQuery);
    $row = sqlsrv_fetch_array($rsAdmin);
    if (is_null($row['SysAdmin'])) {
      $intSysAdmin = 0;
    }
    else {
      $intSysAdmin = $row['SysAdmin'];
    }
  }
  return ($intSysAdmin);
}

function GetDepartmentFiltersByLogin ($strLogin) {
  $db = OpenDatabase();
$strQuery = "SELECT         Staff_Web_Config_Departments_Link.DepartmentID, Departments.FullName, AutoPagesFilters.Description, AutoPagesFilters.FilterType, 
                            AutoPagesFilters.id AS FilterID
             FROM           Staff_Web_Config_Departments_Link 
             INNER JOIN     Departments ON Staff_Web_Config_Departments_Link.DepartmentID = Departments.ID 
             INNER JOIN     AutoPagesFilters ON Departments.ID = AutoPagesFilters.DepartmentID
             WHERE          (Staff_Web_Config_Departments_Link.Login = N'$strLogin') AND (AutoPagesFilters.FilterType = 1)
             ORDER BY       Departments.FullName, AutoPagesFilters.Description";

  $rsFilters = sqlsrv_query($db, $strQuery);

  while ($row = sqlsrv_fetch_array($rsFilters)) {
    $arrFilters[$row['DepartmentID']]['DepartmentName'] = $row['FullName'];
    $arrFilters[$row['DepartmentID']]['Filters'][$row['FilterID']] = $row['Description'];
  }
  if (isset($arrFilters)) {
    return ($arrFilters);
  }
}

function GetRotaPaternsMatch ($intDepartmentID) {
  $db = OpenDatabase();

  $query = "SELECT        Saturday, Sunday, Monday, Tuesday, Wednesday, Thursday, Friday
            FROM          Rotas
            WHERE        (DepartmentID = $intDepartmentID)";
   $rsRotas = sqlsrv_query($db, $query);
   while ($row = sqlsrv_fetch_array($rsRotas)) {
     $arrRotas[trim($row['Saturday'])] = 1;
     $arrRotas[trim($row['Sunday'])] = 1;
     $arrRotas[trim($row['Monday'])] = 1;
     $arrRotas[trim($row['Tuesday'])] = 1;
     $arrRotas[trim($row['Wednesday'])] = 1;
     $arrRotas[trim($row['Thursday'])] = 1;
     $arrRotas[trim($row['Friday'])] = 1;
   }
   $i = -1;

   if (isset($arrRotas)) {
     foreach ($arrRotas as $strRotaName => $Nothing){
       $arrPatterns[$strRotaName]['ID'] = $i;
       $arrPatterns[$strRotaName]['Hours'] = '';
       $arrPatterns[$strRotaName]['isNight'] = 0;
       $arrPatterns[$strRotaName]['InRota'] = 1;
       $i--;
     }

    $query = "SELECT        id, DepartmentID, Match, Hours, isnull(isNight, 0) as isNight
              FROM          RotaHoursMatch
              WHERE         (DepartmentID = $intDepartmentID)
              ORDER BY      { fn LENGTH(Match) } DESC";
    $rsPatternMatch = sqlsrv_query($db, $query);

    while ($row = sqlsrv_fetch_array($rsPatternMatch)) {
      $arrPatterns[$row['Match']]['ID'] = $row['id'];
      $arrPatterns[$row['Match']]['Hours'] = $row['Hours'];
      $arrPatterns[$row['Match']]['isNight'] = $row['isNight'];
    }

    if (isset($arrPatterns)) {
      return ($arrPatterns);
    }
  }
}

function GetMatchHours($strDuty, $arrPatterns) {
  $intHours = 0;
  if (isset($arrPatterns)) {
    foreach ($arrPatterns as $strPatternName => $arrPattern) {
      if ($arrPattern['Hours'] != '') {
        if ($strPatternName == $strDuty) {
          $intHours =  $arrPattern['Hours'];
          break;
        }
      }
    }
  }
  return ($intHours);
}

function GetMatchIsNight($strDuty, $arrPatterns) {
  $intisNight = 0;
  if (isset($arrPatterns)) {
    foreach ($arrPatterns as $strPatternName => $arrPattern) {
        if ($strPatternName == $strDuty) {
          $intisNight =  $arrPattern['isNight'];
          break;
        }
    }
  }
  return ($intisNight);
}

function GetBreaksByType($intTypeID = 0) {
  $pdo = OpenDBLinkA7();

  $strQuery = "SELECT          ID, FromDate, TypeID, Hours, BreakTime
               FROM            BreaksTable (nolock)";
  if ($intTypeID !=0) {
    $strQuery.= " WHERE           (TypeID = $intTypeID)";
  }
  $strQuery.= " ORDER BY        Hours";
  $stmt = $pdo->prepare($strQuery);
  $stmt->execute();
  $rsBreaks = $stmt->fetchAll(PDO::FETCH_ASSOC);
  foreach  ($rsBreaks as $row) {
    $intCurrTypeID = $row['TypeID'];
    $arrBreaks[$intCurrTypeID][$row['ID']]['StartDate'] = date("Y-m-d",strtotime($row['FromDate']));
    $arrBreaks[$intCurrTypeID][$row['ID']]['Hours'] = $row['Hours'];
    $arrBreaks[$intCurrTypeID][$row['ID']]['BreakTime'] = $row['BreakTime'];
  }
  if (isset($arrBreaks)) {
    return ($arrBreaks);
  }
}


function GetBreakTypeDesc ($intID) {

  $pdo = OpenDBLinkA7();

  $strQuery = "SELECT       Description, schedulingTeamId
                FROM         BreaksTableTypes (nolock)
                WHERE        (ID = $intID)";

  $stmt = $pdo->prepare($strQuery);
  $stmt->execute();
  $result = $stmt->fetch(PDO::FETCH_ASSOC);

  $arrBreak['Description'] = $result['Description'];
  $arrBreak['DefaultTeam'] = $result['schedulingTeamId'];
  return $arrBreak;
}

function GetMealTime($intDur, $strStartDate, $intBreakID, $arrBreaks) {
  $intDur = $intDur/ 100;
  $intBreakTime = 0;
  if (isset($arrBreaks[$intBreakID])) {
    foreach ($arrBreaks[$intBreakID] as $intID => $arrBreak) {
      if (strtotime($strStartDate) >= strtotime($arrBreak['StartDate']) && $intDur >= ($arrBreak['Hours'])) {
        $intBreakTime = $arrBreak['BreakTime'];
      }
    }
  }
  return ($intBreakTime);

}





function bbc_GetFromLDAPFull($username='') {
	$G_AppConfig = [];

	$G_AppConfig["servers"]['core.bbc.co.uk'] = [
												"username" => getenv('AD_CORE_UID'),
												"password" => getenv('AD_CORE_PWD'),
											];

	$G_AppConfig["servers"]['worldwide.bbc.co.uk'] = [
												"username" => getenv('AD_WORLDWIDE_UID'),
												"password" => getenv('AD_WORLDWIDE_PWD'),
											];

	$G_AppConfig["servers"]['global.mon.bbc.co.uk'] = [
												"username" => getenv('AD_GLOBAL_UID'),
												"password" => getenv('AD_GLOBAL_PWD'),
											];

	#
	# prepend $info values with @ to protect in the event of param not defined in AD
	#
	$ldap = [];
	foreach ($G_AppConfig["servers"] as $ldap_server=>$ldap_auth) {
		unset($con);
		if ($con=ldap_connect($ldap_server, 3268)) {
			ldap_set_option($con, LDAP_OPT_PROTOCOL_VERSION, 3);
			if ($bind=@ldap_bind($con, $ldap_auth["username"], $ldap_auth["password"])) {
				if ($srch=@ldap_search($con, 'dc=bbc,dc=co,dc=uk', "sAMAccountName=$username")) {
					if ($info=ldap_get_entries($con, $srch)) {
						$ldap['email']=@$info[0]['mail'][0];
						$ldap['fullname']=@$info[0]['cn'][0];
            			$ldap['lastname']=@$info[0]['sn'][0];
            			$ldap['firstname']=@$info[0]['givenname'][0];
						break;
					}
				}
			}
		}
	}
	if (isset($ldap) && !empty($ldap)){
		return($ldap);
	}
	return false;
}
// ****************************************************************************************************************'


function getContrastColor($hexColor) {

        // hexColor RGB
        $R1 = hexdec(substr($hexColor, 1, 2));
        $G1 = hexdec(substr($hexColor, 3, 2));
        $B1 = hexdec(substr($hexColor, 5, 2));

        // Black RGB
        $blackColor = "#000000";
        $R2BlackColor = hexdec(substr($blackColor, 1, 2));
        $G2BlackColor = hexdec(substr($blackColor, 3, 2));
        $B2BlackColor = hexdec(substr($blackColor, 5, 2));

         // Calc contrast ratio
         $L1 = 0.2126 * pow($R1 / 255, 2.2) +
               0.7152 * pow($G1 / 255, 2.2) +
               0.0722 * pow($B1 / 255, 2.2);

        $L2 = 0.2126 * pow($R2BlackColor / 255, 2.2) +
              0.7152 * pow($G2BlackColor / 255, 2.2) +
              0.0722 * pow($B2BlackColor / 255, 2.2);

        $contrastRatio = 0;
        if ($L1 > $L2) {
            $contrastRatio = (int)(($L1 + 0.05) / ($L2 + 0.05));
        } else {
            $contrastRatio = (int)(($L2 + 0.05) / ($L1 + 0.05));
        }

        // If contrast is more than 5, return black color
        if ($contrastRatio > 5) {
            return '#000000';
        } else {
            // if not, return white color.
            return '#FFFFFF';
        }
}
function GetReportsConfig ($intShowNull = 1) {
  $strQuery = "SELECT     schedulingTeamId as DepartmentID, schedulingTeamName FullName, staffAvailabilityReportStartDate ReportsStart, defaultDutyDuration DefaultShiftLength
               FROM       schedulingTeams
               WHERE      (isActive = 1)";
  if ($intShowNull == 0) {
    $strQuery.= " AND (NOT (staffAvailabilityReportStartDate IS NULL))";
  }

  $strQuery.= " ORDER BY schedulingTeamName";

  $pdo = OpenDBLinkA7();
  $stmt = $pdo->prepare($strQuery);
  $stmt->execute();
  $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
  $arrDepartments[0]['DepartmentName']  = "All Departments";
  $arrDepartments[0]['ReportsStart']  = '204001';
  $arrDepartments[0]['DefaultShiftLength']  = 10;

  foreach ($result as $row) {
    $arrDepartments[$row["DepartmentID"]]['DepartmentName']  = $row["FullName"];
    $arrDepartments[$row["DepartmentID"]]['ReportsStart']  = bbcweeknumber(date('Y-m-d', strtotime($row["ReportsStart"])));
    $arrDepartments[$row["DepartmentID"]]['DefaultShiftLength']  = $row["DefaultShiftLength"];
  }
  if (isset($arrDepartments)) {
    return ($arrDepartments);
  }
}
function GetAllocateHelpDescriptions() {
  $pdo = OpenDBLinkA7();
  $arrAllocateHelp =$rsAllocateHelp = [];
  
  $strQuery = "SELECT    ID, Description
  FROM      AllocateDocuments
  ORDER BY Description";
  $stmt = $pdo->prepare($strQuery);
  $stmt->execute();
  $rsAllocateHelp = $stmt->fetchAll(PDO::FETCH_ASSOC);
  if(!empty($rsAllocateHelp)){
      foreach ($rsAllocateHelp as $row ) {
        $arrAllocateHelp[$row["ID"]] = $row["Description"];
      }
  }
  return ($arrAllocateHelp);
}


function GetAllocateHelpDetail($intID) {
  $db = OpenDatabase();

  $strQuery = "SELECT    ID, Description, ContentText
               FROM      AllocateDocuments
               WHERE     (ID = $intID)";
  $rsAllocateHelp = sqlsrv_query($db, $strQuery);
  $row = sqlsrv_fetch_array($rsAllocateHelp);
    $arrAllocateHelp['Description'] = $row["Description"];
    $arrAllocateHelp['Content'] = $row["ContentText"];
  return ($arrAllocateHelp);
}
function GetIsFreelance($strUser) {
    $db = OpenDatabase();

    $strQuery = "SELECT      ISNULL(MAX(CAST(ContractTypes.isFreelance AS int)), 0) AS isFreelance
                 FROM        Staff 
                 INNER JOIN  Staff_Web_Config_Departments_Link ON Staff.Login = Staff_Web_Config_Departments_Link.Login AND Staff.schedulingTeamId = Staff_Web_Config_Departments_Link.SchedulingTeamId
                 INNER JOIN  ContractTypes ON Staff_Web_Config_Departments_Link.ContractTypeID = ContractTypes.id
                 WHERE       (Staff.Login = N'$strUser')";
    $rsFL = sqlsrv_query($db, $strQuery);
    $row = sqlsrv_fetch_array($rsFL);
    $intIsFreelance = $row['isFreelance'];
    $_SESSION['isFreelance'] = $intIsFreelance;
    return ($intIsFreelance);

}
function GetBaseCodes () {
  $db = OpenDatabase();
  $strQuery = "SELECT     MIN(BaseCodeID) AS ID, BaseDescription
               FROM       BaseCodes
               GROUP BY   BaseDescription
               ORDER BY   BaseDescription";

  $rsCodes = sqlsrv_query($db, $strQuery);
  // Bodge Locks per week is used for the day the daily view becomes hidden

  while ($row = sqlsrv_fetch_array($rsCodes)) {
    $arrBaseCodes[$row['ID']] = $row['BaseDescription'];
 }

 return ($arrBaseCodes);
}

function GetUserLogon () {
  if (isset($_SESSION['user']['user'])) {
    $strUser = $_SESSION['user']['user'];
  }
  else {
    $strUser = authUser();
    $_SESSION['user']['user'] = $strUser;
  }
  return ($strUser);
}

function GetContactInfo($intDepartmentID) {

$strQuery = "SELECT     Forename + N'  ' + Surname AS FullName, UserPhone, PersonalEmail, ISNULL(Login, N'') AS Login
             FROM       Staff
             WHERE      (DepartmentID = $intDepartmentID) 
             AND        (ISNULL(Login, N'') <> N'')
             ORDER BY   FullName";

  $db = OpenDatabase();
  $rsUsers = sqlsrv_query($db, $strQuery);
  while ($row = sqlsrv_fetch_array($rsUsers)) {
    $arrStaff[$row["Login"]]['FullName']  = $row["FullName"];
    $arrStaff[$row["Login"]]['UserPhone']  = $row["UserPhone"];
    $arrStaff[$row["Login"]]['PersonalEmail']  = $row["PersonalEmail"];
  }
  if (isset($arrStaff)) {
    return ($arrStaff);
  }
}
function GetNightHours ($strDate, $intStartMins, $intEndMins, $arrNightPayments) {
 //Low night hours: mins > 1440
 // Low night hours end 1680
 // High Nights > 1680
 // Ends  1800
  if ($intEndMins > 1440) {
    // Low
    if ($intEndMins >= 1680) {
      $arrHours['LowDur'] = 240;
    }
    else {
      $arrHours['LowDur'] = $intEndMins - 1440;
    }
  }
  if ($intEndMins > 1680) {
    // Hight
    if ($intEndMins >= 1800) {
      $arrHours['HighDur'] = 120;
    }
    else {
      $arrHours['HighDur'] = $intEndMins - 1680;
    }
  }

 if ($intStartMins < 360) {
   if ($intStartMins < 240) {
     // before 0400
     $arrHours['HighDur'] = 240;
     // Do the Low hours
     $arrHours['LowDur'] = 240 - $intStartMins;
   }
   else {
     $arrHours['HighDur'] = 360 - $intStartMins;
   }
 }

  foreach ($arrNightPayments as $strLoopDate => $arrNightPayment) {
    if ($strDate >= $strLoopDate) {
      if (isset($arrHours['LowDur'])) {
        $arrHours['LowCost'] = ($arrHours['LowDur'] / 60) * $arrNightPayment['LowRate'];
      }
      if (isset($arrHours['HighDur'])) {
        $arrHours['HighCost'] = ($arrHours['HighDur'] / 60) * $arrNightPayment['HighRate'];
      }
    }
  }
  if (isset($arrHours)) {
    return $arrHours;
  }
}

function GetNightAmounts() {

  $strQuery = "SELECT    EffectiveFrom, LowNight, HighNight
               FROM      NightPay
               ORDER BY  EffectiveFrom";


  $db = OpenDatabase();
  $rsNight = sqlsrv_query($db, $strQuery);
  while ($row = sqlsrv_fetch_array($rsNight)) {
    $arrNights[$row['EffectiveFrom']->format('Y-m-d')]['LowRate'] = $row['LowNight'];
    $arrNights[$row['EffectiveFrom']->format('Y-m-d')]['HighRate'] = $row['HighNight'];                             ;
  }
  return ($arrNights);
}

function GetLNEMT ($intStartMins, $intEndMins) {
 // after   1365
 // Before  390
  $intLNEMT = 0;
  //after 22:45
  if ($intStartMins >= 1365) {
    $intLNEMT = 1;
  }

  if ($intEndMins > 1365 && $intEndMins <= 1830) {
    $intLNEMT = 1;
  }

  if ($intStartMins < 390) {
    $intLNEMT = 1;
  }
  return ($intLNEMT);
}

function GetStaffDetailsByTeamId ($schedulingTeamId,$type='')
{
  $pdo = OpenDBLinkA7();
  $strQuery = "exec usp_GET_ScheduledPersonListByTeam ?";
  $stmt = $pdo->prepare($strQuery);
  $stmt->bindParam(1, $schedulingTeamId, PDO::PARAM_INT);
  $stmt->execute();
  $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
  
  $arrstaff = array();
  foreach($result as $row )
  {
    $arrstaff[$row['ScheduledPersonID']] = $row['FullName'];
  }

  return ($arrstaff);
}

function GetStaffDetailsByTeamIdMonthly ($schedulingTeamId,$type='')
{
  $pdo = OpenDBLinkA7();
  $strQuery = "exec usp_get_MonthlySchedulepersonDropDownList ?";
  $stmt = $pdo->prepare($strQuery);
  $stmt->bindParam(1, $schedulingTeamId, PDO::PARAM_INT);
  $stmt->execute();
  $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
  
  $arrstaff = array();
  foreach($result as $row )
  {
    $arrstaff[$row['ScheduledPersonID']] = $row['FullName'];
  }

  return ($arrstaff);
}


function GetTeamsFiltersByLogin ($strLogin) {
  $db = OpenDBLinkA7();
  $query = "SELECT      DISTINCT   apf.SchedulingTeamId, st.schedulingTeamName as FullName, apf.Description, apf.isPublic,apf.id AS FilterID
            FROM           Users u 
            INNER JOIN     UserTeamRole_LINK utl ON utl.UserID = u.UserID 
            INNER JOIN     schedulingTeams st ON st.schedulingTeamId = utl.TeamID
            INNER JOIN     AutoPagesFilters apf ON apf.SchedulingTeamId = st.schedulingTeamId AND apf.isPublic = 1
            WHERE          u.NetLogin = :strLogin and utl.StartDate <= convert(datetime,convert(varchar(10),getdate(),110),110)
				and isnull(utl.EndDate,'9999-12-01') >= convert(datetime,convert(varchar(10),getdate(),110),110)
            ORDER BY       st.schedulingTeamName, apf.Description";
  $stmt = $db->prepare($query);
  $stmt->bindValue(':strLogin', $strLogin, PDO::PARAM_STR);
  $stmt->execute();
  $data =  $stmt->fetchAll(PDO::FETCH_ASSOC);
  foreach($data as $k => $v){
    $arrFilters[$v['SchedulingTeamId']]['TeamName'] = $v['FullName'];
    $arrFilters[$v['SchedulingTeamId']]['Filters'][$v['FilterID']] = $v['Description'];
  }
  if (isset($arrFilters)) {
    return ($arrFilters);
  }
}

// Function to fetch HourWidth from  User Web Config Details Based on Login
function GetUserWebConfigByUserLogin($strLogin) {
	$result  = "Error";
	$message = "";
	$response_array = array();
	try {
		  $pdo = OpenDBLinkA7();
		  $sql = "exec [dbo].[usp_get_UserWebConfigByUserLogon] ?";
		  $stmt = $pdo->prepare($sql);
		  // The parameters
		  $stmt->bindParam(1, $strLogin, PDO::PARAM_STR);
		  $stmt->execute();
		  $resultArr = $stmt->fetchAll(PDO::FETCH_ASSOC);
		  $response_array ['status'] = "Success";
		  $response_array ['result'] = $resultArr;
	} catch (PDOException $e) {
			$response_array ['message'] =$e->getMessage();
            logger()->critical('db error', (array) $e);
      }
		return ($response_array);
}

// update and insert HourWidth in User_Web_Config
function UpdateHourWidthByUserLogin($strLogin, $HourWidth,$teamId){
	$result  = "Error";
	$message = "";
	$response_array = array();
    try {
          // Open the database
          $pdo = OpenDBLinkA7();
          // Set the statement to use
          //$sql = "exec [dbo].[usp_UpdateUserWebConfigHourWidth] ?,?";
		  $sql = "exec [dbo].[usp_UpdateUserWebConfigHourWidth] '".$strLogin."','".$HourWidth."',".$teamId;
          $stmt = $pdo->prepare($sql);
          // The parameters
		  $response_array ['result'] = (bool)$stmt->execute();
		  $response_array ['status'] = "Success";
    } catch (PDOException $e) {
			$response_array ['message'] =$e->getMessage();
            logger()->critical('db error', (array) $e);
        }
		return ($response_array);
    }

function drawtimecells ($date, $earlieststart, $lateststart, $hourwidth, $height, $dark = 0,$redlineval=0) {
  for ($hr = 0; $hr < $lateststart; $hr = $hr + 0.25) {
    if ($dark == 1) {
      if ($hr == intval($hr)) {
        $class = 'dayholderdarkhour';
      }
      else {
        $class = 'dayholderdarkparthour';
      }
    }
    else {
      if ($hr == intval($hr)) {
        $class = 'dayholderhour';
      }
      else {
        $class = 'dayholderparthour';
      }
    }
    echo '<div class="'.$class.'" style="width:'.floor($hourwidth / 4).'px; height: '.($height).'px; position: absolute; left:'.$hourwidth * $hr.'px; top:0px"></div>';
    if (strtotime($date) == strtotime(date("Y-m-d"))) {
      //date_default_timezone_set('Europe/London');
      $now = date("H") + (date("i") / 60);
      // and a line at the current time (ish)
      $currtime = round(($now - $earlieststart) * $hourwidth);
	  if ($redlineval==1){
		echo '<div class="highlightedtransparent" style="width:2px; height: '.($height).'px; position: absolute; left:'.$currtime.'px; top:0px"></div>';
	  }
    }
  }
}

function drawtimecellsdaily ($date, $earlieststart, $lateststart, $hourwidth, $height, $dark = 0,$redlineval=0,$j=0) {
  for ($hr = 0; $hr < $lateststart; $hr = $hr + 0.25) {
    if ($dark == 1) {
      if ($hr == intval($hr)) {
        $class = 'dayholderdarkhour';
      }
      else {
        $class = 'dayholderdarkparthour';
      }
    }
    else {
      if ($hr == intval($hr)) {
        $class = 'dayholderhour';
      }
      else {
        $class = 'dayholderparthour';
      }
    }
	
    echo '<div class="'.$class.'" style="width:'.($hourwidth / 4).'px; height: '.$height.'; position: absolute; left:'.$hourwidth * $hr.'px; top:0px;min-height:100%"></div>';
    if (strtotime($date) == strtotime(date("Y-m-d"))) {
      //date_default_timezone_set('Europe/London');
      $now = date("H") + (date("i") / 60);
      // and a line at the current time (ish)
      $currtime = round(($now - $earlieststart) * $hourwidth);
	  if ($redlineval==1){
		echo '<div class="highlightedtransparent" style="width:2px; height: '.$height.'; position: absolute; left:'.$currtime.'px; top:0px"></div>';
	  }
    }
  }
}

function drawtimecellsMasterJobs ($date, $earlieststart, $lateststart, $hourwidth, $height,$intDutyID,$dutyStartTime,$dutyEndTime,$teamid,$dark = 0) {
	echo '<div class="drawTimePlaceHolder dropeventscall" style="width:'.floor($hourwidth) * $lateststart.'px; height: '.($height).'px; position: absolute;" dutyteamid="'.$teamid.'" dutystart="'.$dutyStartTime.'" duty_end ="'.$dutyEndTime.'" dutyid ="'.$intDutyID.'" ondrop="drop(event)">';
  for ($hr = 0; $hr < $lateststart; $hr = $hr + 24) {
    if ($dark == 1) {
      if ($hr == intval($hr)) {
        $class = 'dayholderdarkhour';
      }
      else {
        $class = 'dayholderdarkparthour';
      }
    }
    else {
      if ($hr == intval($hr)) {
        $class = 'dayholderhour';
      }
      else {
        $class = 'dayholderparthour';
      }
    }
    echo '<div
            class="'.$class.' jobslineonTimeCells TimeCellBackImage" style="width:'.floor($hourwidth * 24).'px; height: '.($height).'px; position: absolute;
            left:'.$hourwidth * $hr.'px; top:0px;" dutyteamid="'.$teamid.'" dutystart="'.$dutyStartTime.'"
            duty_end ="'.$dutyEndTime.'"  dutyid ="'.$intDutyID.'"></div>';
    if (strtotime($date) == strtotime(date("Y-m-d"))) {
      $now = date("H") + (date("i") / 60);
      // and a line at the current time (ish)
      $currtime = round(($now - $earlieststart) * $hourwidth);
      echo '<div class="highlightedtransparent" style="width:2px; height: '.($height).'px; position: absolute; left:'.$currtime.'px; top:0px"></div>';
    }
  }
  echo '</div>';
}

/**
 * Description : This Function gives Color Id By Name From Master Duty Color
 * e.g(Absent,Leave,Sick,Mark Request,UnMark Request) 
 * @param $Colorname str
 * return int MasterColorID
 */
function GetColorIdByName($Colorname) 
{
  try{
    $pdo = OpenDBLinkA7();
    $strQuery = "exec usp_GET_ColorID_ByName ?";
    $stmt = $pdo->prepare($strQuery);
    $stmt->bindParam(1, $Colorname, PDO::PARAM_STR);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    if(isset($result['MasterDutyColourID'])) {
      return $result['MasterDutyColourID'];
    } else {
      return 0;
    }
  } catch(PDOException $e) {
    logger()->critical('DB error', (array) $e);
    return false;
  }
}

/**
 * Description : This Function gives User Team Roles based on Team ID and User ID
 *  
 * @param $schedulingTeamId
 * return User Team Roles 
 */
function GetUserTeamRoleLink($schedulingTeamId) 
{
	$result = array();
  try{
  $pdo = OpenDBLinkA7();
  $strQuery = "exec usp_GetUserTeamRoleLink ?";
  $stmt = $pdo->prepare($strQuery);
  $stmt->bindParam(1, $schedulingTeamId, PDO::PARAM_INT);
  $stmt->execute();
  $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
  return $result;
   }
    catch(PDOException $e) {
    logger()->critical('DB error', (array) $e);
    return $result ;
}
}

/**
* Store or Update EDP overtime volunteers details
* @param  $edpId Id of Edp
* @param  $ddate current date of Edp
* @param  $teamId of Edp
* @param  $schedulingPersonId of Edp
* @param  $comments of overtime volunteers
* @param  $action of SP insert, update, delete
* @return string
*/
function saveEdpOvertimeVolunteers($edpId = 0, $ddate, $teamId, $schedulingPersonId, $comments = NULL, $action)
{
  $pdo = OpenDBLinkA7();
  try {
    $status = 1;
    $returnstr = 'success';
    $userId = isset($_SESSION['user']['UserID']) && !empty($_SESSION['user']['UserID']) ? $_SESSION['user']['UserID'] : $_COOKIE['editWeeklyUserId'];
    $username = $_SESSION['user']['FullName'];
    $sql = "exec [dbo].[usp_mod_edpOvertimeVolunteers] ?,?,?,?,?,?,?,?,?,?";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(1, $edpId, PDO::PARAM_INT);
    $stmt->bindParam(2, $ddate, PDO::PARAM_STR);
    $stmt->bindParam(3, $teamId, PDO::PARAM_INT);
    $stmt->bindParam(4, $schedulingPersonId, PDO::PARAM_INT);
    $stmt->bindParam(5, $comments, PDO::PARAM_STR);
    $stmt->bindParam(6, $userId, PDO::PARAM_INT);
    $stmt->bindParam(7, $username, PDO::PARAM_STR);
    $stmt->bindParam(8, $action, PDO::PARAM_STR);
    $stmt->bindParam(9, $status, PDO::PARAM_INT);
    $stmt->bindParam(10, $returnstr, PDO::PARAM_STR);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return json_encode($result);
  } catch(PDOException $e) {
      logger()->critical('DB error', (array) $e);
  }
}

/**
* Get EDP comments and team
* @param  $ddate current date of Edp
* @param  $schedulingPersonId of Edp
* @return array
*/
function getEdpComments($schedulingPersonId, $ddate)
{
  $pdo = OpenDBLinkA7();
  try {
    $query = "SELECT e.ID, e.comments 
          FROM edp e
          WHERE e.SchedulingPersonId = :schedulingPersonId
          AND e.ddate = CONVERT(DATETIME, :ddate, 102)
          ORDER BY e.ID DESC";
    $stmt = $pdo->prepare($query);

    $stmt->bindValue(':schedulingPersonId', $schedulingPersonId, PDO::PARAM_INT);
    $stmt->bindValue(':ddate', $ddate, PDO::PARAM_STR);
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row;
  } 
  catch(PDOException $e) {
    logger()->critical('DB error', (array) $e);
  }
}

/**
* Get EDP overtime volunteers 
* @param  $ddate current date of Edp
* @param  $teamId of Edp
* @return array
*/
function getOvertimeVolunteers($ddate, $teamId)
{
  $pdo = OpenDBLinkA7();
  try {
    $query = "select comments, FullName
              from 
              (
              select ddate, 
                      id,
                  comments,
                  FullName,
                   ROW_NUMBER() over (partition by ddate,fullname order by fullname,comments desc, id desc) as rownum
                from 
              (
              SELECT e.ddate, e.id, 
              e.comments,
                CASE WHEN (sp.DisplayName IS NULL) THEN CASE WHEN (sd.PreferredForename IS NULL or sd.PreferredForename = '') 
              THEN (sd.Forename + '' + sd.Surname) ELSE (sd.PreferredForename + '' + sd.Surname) END ELSE sp.DisplayName END AS FullName
              FROM edp e 
              INNER JOIN ScheduledPeople sp ON e.SchedulingPersonId = sp.ScheduledPersonID 
              INNER JOIN ScheduledPersonTeam_LINK spTeamLink ON spTeamLink.ScheduledPersonID = sp.ScheduledPersonID 
              LEFT JOIN StaffDetails sd ON sd.StaffID = sp.StaffDetailsID 
              WHERE e.ddate = CONVERT(DATETIME, :ddate, 102) AND spTeamLink.TeamID = :teamId
              AND spTeamLink.ScheduledType = 1
              AND CONVERT(DATETIME, :ddate2, 102) BETWEEN spTeamLink.startdate AND spTeamLink.enddate
              ) fd
              ) EDP where rownum = 1 order by id";
    $stmt = $pdo->prepare($query);
    $stmt->bindValue(':ddate', $ddate, PDO::PARAM_STR);
    $stmt->bindValue(':ddate2', $ddate, PDO::PARAM_STR);
    $stmt->bindValue(':teamId', $teamId, PDO::PARAM_INT);
    $stmt->execute();
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    return $result;
  }
  catch(PDOException $e) {
    logger()->critical('DB error', (array) $e);
  }
}

/**
  * Get the staff belong to this team and for this day
  * @param  $intWeek WeekNumber of Allocation
  * @param  $intDay iDay of Allocation
  * @param  $intTeamID SchedulingTeamId of Allocation
  * @param  $selectedDate selected date of session allocationdates
  * @return array
  */
  function GetAvailableStaffListtByDayAndTeam($intWeek, $intDay, $intTeamID, $selectedDate) {
    $pdo = OpenDBLinkA7();
    try {
      $strQuery = "exec [dbo].[usp_get_AvailableStaffNAmeByDayAndTeam] ?,?,?,?";
      $stmt = $pdo->prepare($strQuery);
      $stmt->bindParam(1, $intWeek, PDO::PARAM_INT);
      $stmt->bindParam(2, $intDay, PDO::PARAM_INT);
      $stmt->bindParam(3, $intTeamID, PDO::PARAM_INT);
      $stmt->bindParam(4, $selectedDate, PDO::PARAM_STR);
      $stmt->execute();
      return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(Exception $e) {
      logger()->critical('DB Error', (array) $e);
    }
  }

   /**
  * Get the allocation details of By ID
  * @param  $allocationId AllocationId of Allocations tbl
  * @return array
  */
  function GetAllocationsById($allocationId) {
    $pdo = OpenDBLinkA7();
    try {
      $strQuery = "exec [dbo].[usp_FetchAllocatioByID] ?";
      $stmt = $pdo->prepare($strQuery);
      $stmt->bindParam(1, $allocationId, PDO::PARAM_INT);
      $stmt->execute();
      return $stmt->fetch(PDO::FETCH_ASSOC);   
    } catch(Exception $e) {
      logger()->critical('DB Error', (array) $e);
    }
  }

  /**
  * Description: This function gives color value by colorId 
  * @param  $colorId colorId of masterDutyColour tbl
  * @return array
  */
  function getColorValueByColorId($colorId) {
    $pdo = OpenDBLinkA7();
    try {
      $query = "exec usp_getMasterColorValueByColorId ?";
      $stmt = $pdo->prepare($query);
      $stmt->bindParam(1, $colorId, PDO::PARAM_INT);   
      $stmt->execute();
      $result = $stmt->fetch(PDO::FETCH_ASSOC);
      return $result;
    } catch(Exception $e) {
      logger()->critical('DB Error', (array) $e);
    }
    
  }

function GetHolidaysByYear($intYear) {
  $pdo = OpenDBLinkA7();
  $query = "SELECT dDateTime, sEvent, ID FROM TimeDimension WHERE (ixLeaveYear = :intYear) AND (ISNULL(sEvent, N'') <> N'') ORDER BY dDateTime";
  $stmt = $pdo->prepare($query);
  $stmt->bindParam(':intYear', $intYear, PDO::PARAM_INT);   
  $stmt->execute();
  $row = $stmt->fetchAll(PDO::FETCH_ASSOC);
  foreach($row as $k => $v){
    $arrEvents[$v['ID']]['Date'] = date('Y-m-d',strtotime($v['dDateTime']));
    $arrEvents[$v['ID']]['Event'] = $v['sEvent'];
  }
  if (isset($arrEvents)) {
    return ($arrEvents);
  }
}

function GetLeaveCreditsByHolidays($intTeamID, $intLeaveYear, $strFieldName, $intTimeDemensionID = 0,$intActiveLeaveYear=0) {
  $activeScheduledPeople = (isset($_COOKIE["activescheduledpeoplePHL_".$intTeamID]) && ($intActiveLeaveYear == $intLeaveYear)) ? $_COOKIE["activescheduledpeoplePHL_".$intTeamID] : 0;
   
    $pdo = OpenDBLinkA7();
    $query = "exec [dbo].[usp_GET_LeaveCreditByHolidays] ?,?,?,?";
    $stmt = $pdo->prepare($query);
    $stmt->bindValue(1, $intTeamID, PDO::PARAM_INT);
    $stmt->bindValue(2, $intLeaveYear, PDO::PARAM_INT);
    $stmt->bindValue(3, $intTimeDemensionID, PDO::PARAM_INT);
    $stmt->bindParam(4, $activeScheduledPeople, PDO::PARAM_INT);
    $stmt->execute();
    $row = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if(!empty($row)){
        foreach($row as $key => $val){
            $arrLeave[$val['ScheduledPersonID']]['Name'] = $val['FullName'];
            $arrLeave[$val['ScheduledPersonID']]['SortCode'] = utf8_encode($val['SortCode']);
            $arrLeave[$val['ScheduledPersonID']]['Login'] = $val['NetLogin'];
            $arrLeave[$val['ScheduledPersonID']]['PHLLeaveAmount'] = $val['PHLLeaveAmount'];
            $arrLeave[$val['ScheduledPersonID']]['StaffNumber'] = $val['StaffNumber'];
            if($intTimeDemensionID != 0 && $val['TDID']==$intTimeDemensionID)
            {
              $arrLeave[$val['ScheduledPersonID']]['TimeDemensionID'] = $intTimeDemensionID;
            }else if(!isset($arrLeave[$val['ScheduledPersonID']]['TimeDemensionID']) && $arrLeave[$val['ScheduledPersonID']]['TimeDemensionID']== 0){
              $arrLeave[$val['ScheduledPersonID']]['TimeDemensionID'] = 0;
            }
        }
    }

    if ($intTimeDemensionID != 0) {
        $query = "exec [dbo].[usp_GET_AllocationByTimeDimesionID] ?,?";
        $stmt = $pdo->prepare($query);
        $stmt->bindValue(1, $intTeamID, PDO::PARAM_INT);
        $stmt->bindValue(2, $intTimeDemensionID, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if(!empty($row)){
            foreach($row as $key => $val){
                if (isset($arrLeave[$val['SchedulingPersonID']])) {
                    $arrLeave[$val['SchedulingPersonID']]['AllocateID'] = $val['ID'];
                    $arrLeave[$val['SchedulingPersonID']]['DutyName'] = $val['DutyName'];
                    $arrLeave[$val['SchedulingPersonID']]['Duration'] = ($val['Duration'] - $val['dutyBreakTime']);
                }
            }
        }
    }
    if (isset($arrLeave)) {
        return ($arrLeave);
    }
  }

function getIDofAllocation($dutyDate,$schedulingPersonID)
{
  $pdo = OpenDBLinkA7();
  try {
    
    $sql = "select TOP 1 ID from Allocations (nolock)
    where DutyDate = CONVERT(DATETIME, '".$dutyDate."', 102) 
    and SchedulingPersonID='".$schedulingPersonID."' and isActive=1 and IsHomeTeam=1";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if(!empty($result)) {
      return $result['ID'];
    } else {
      return 0;
    }
  } catch (PDOException $e) {
    logger()->critical('DB Error', (array) $e);
  }
}

  /**
  * Description: This function gives auto pages filter details by ID
  * @param  $intFilterID This param contains the filterID information
  * @return array
  */
  function GetFilterDataOptions($intFilterID) {
    $pdo = OpenDBLinkA7();
    try {
        $strQuery = "SELECT Description,SortOrder,SchedulingTeamId FROM AutoPagesFilters WHERE (id = ?)";
        $stmt = $pdo->prepare($strQuery);
        $stmt->bindParam(1, $intFilterID, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        if(!empty($result)){
          $arrFilter['Description'] = $result['Description'];
          $arrFilter['DepartmentID'] = $result['SchedulingTeamId'];
          $arrFilter['SortOrder'] = $result['SortOrder'];
          if (isset($arrFilter)) {
            return ($arrFilter);
          }
        }
    } catch(Exception $e) {
        logger()->critical('DB Error', (array) $e);
    }
  }

/**
* Description: This function gives scheduled person name by ID
* @param  $schpersonId This param contains the scheduled person Id information
* @return array
*/
function GetScheduledPersonDetailsById($schPersonId)
{
  $pdo = OpenDBLinkA7();
  try {
    $strQuery = "SELECT sp.ScheduledPersonID, CASE WHEN (sp.DisplayName IS NULL) THEN CASE WHEN (sd.PreferredForename IS NULL or sd.PreferredForename = '')
  THEN (sd.Forename + '' + sd.Surname) ELSE (sd.PreferredForename + '' + sd.Surname)    END  ELSE sp.DisplayName END AS FullName
            FROM StaffDetails sd
            RIGHT JOIN ScheduledPeople sp on sp.StaffDetailsID = sd.StaffID
            WHERE sp.ScheduledPersonID = ?";
    $stmt = $pdo->prepare($strQuery);
    $stmt->bindParam(1, $schPersonId, PDO::PARAM_INT);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return $result;
  } catch(Exception $e) {
    logger()->critical('DB Error', (array) $e);
  }
}

 /*
  * @Description :get date range spliited
	* @access : Public
	* @global : Not Applicable
	* @param  :$dates
	* @return :array result
  */

function getDateRangeSplitted($dates)
{
    sort($dates);
    $count = count($dates);
    $startDate  = $dates[0];
    $finishDate = $dates[$count-1];
    // walk through the dates, breaking at gaps
    foreach ($dates as $key => $date){
        if (($key > 0) && (strtotime($date)-strtotime($dates[$key-1]) > 99999)) 
        {
            $result[] = array($startDate,$dates[$key-1]);
            $startDate = $date;
        }
    }
    // force the end
    $result[] = array($startDate,$finishDate);
    return $result;
}

/*
  * @Description :get leave year
	* @access : Public
	* @global : Not Applicable
	* @param  :$dates
	* @return :array result
  */

  function getLeaveYearOfCell($celldate,$isDivisionalAdmin,$isSysAdmin,$isSchedulingTeamAdmin)
  {
    $status='yes';
    $currentDate = date("Y-m-d");
    $currentYear = date("Y");
    
      if($currentDate <= $currentYear."-06-30"){
        
        $newYear = $currentYear - 1; 
      }else{
        $newYear = $currentYear;
      }
     
      if($isDivisionalAdmin == 1 || $isSysAdmin == 1 || $isSchedulingTeamAdmin==1){
        $status='yes';
      }else{
        if($celldate < $newYear."-04-01"){
          $status='no'; 
        }
      }
      return $status;  
  }

  /**
 * Description :Function to Get Schedulled Person ID By NetloginId
 * @param : netlogin str
 * return int 
 */

function getScheduledPersonIDByNetLoginID($loginID)
{
  $pdo = OpenDBLinkA7();
  try {
    $sql = "SELECT ScheduledPeople.ScheduledPersonID FROM ScheduledPeople (Nolock)
    INNER JOIN StaffDetails (Nolock) ON StaffDetails.StaffID = ScheduledPeople.StaffDetailsID
    WHERE StaffDetails.NetLogin =?";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(1, $loginID, PDO::PARAM_STR);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    if(!empty($result)) {
      return $result['ScheduledPersonID'];
    } else {
      return 0;
    }
  } catch (PDOException $e) {
    logger()->critical('DB Error', (array) $e);
  }
}

/**
 * Description :Function to Get Assign Team and their emailId
 * @param : loginID int
 * return [] 
 */

function getAssignTeamEmailByNetLoginID($scheduledPersonId)
{
  $pdo = OpenDBLinkA7();
  try {
    $sql = "exec [dbo].[usp_getAssignTeamEmailByNetLoginID] :scheduledPersonId";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':scheduledPersonId', $scheduledPersonId, PDO::PARAM_INT);
    $stmt->execute();
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if(!empty($result)) {
      return $result;
    } else {
      return [];
    }
  } catch (PDOException $e) {
    logger()->critical('DB Error', (array) $e);
  }
}

/**
 * Description :Get break by team
 * @param : teamid int
 * return [] 
 */

function GetBreaksByTeam($intTeamID) {
  $pdo = OpenDBLinkA7();
  try {
    $sql = "exec [dbo].[usp_get_BreaksByTeam] ?";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(1, $intTeamID, PDO::PARAM_INT);
    $stmt->execute();
    $rsStaff = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if(!empty($rsStaff)) {
      foreach($rsStaff as $row ){
        $arrStaff[$row['StaffNumber']] = $row['BreaksTypeID'];
      }
      return ($arrStaff);
    } else {
      return [];
    }
  } catch (PDOException $e) {
    logger()->critical('DB Error', (array) $e);
  }
  
}

 /**
  * Get the fulName from staffDetails table
  * @param  $ScheduledPersonId int
  * @return [] 
  */
  function GetFullNameFromScheduledPersonId($ScheduledPersonId) {
    $pdo = OpenDBLinkA7();  
    try {
      $strQuery = "exec [dbo].[usp_get_StaffDetailsByscheduledPersonID] :ScheduledPersonId";
      $stmt = $pdo->prepare($strQuery);
      $stmt->bindParam(':ScheduledPersonId', $ScheduledPersonId, PDO::PARAM_STR);
      $stmt->execute();
      return $stmt->fetch(PDO::FETCH_ASSOC);   
    } catch(Exception $e) {
      logger()->critical('DB Error', (array) $e);
    }
    
  }
/*
This function is  replacement of GetStaffOtionsByDepartment()
*/
function getTeamsAndShowReportFlag() {
  $sessUserNetLogin = isset($_SESSION['user']['user']) && !empty($_SESSION['user']['user']) ?  $_SESSION['user']['user'] : $_COOKIE['editWeeklyUserNetLogin'];
  $sessUserId = isset($_SESSION['user']['UserID']) && !empty($_SESSION['user']['UserID']) ? $_SESSION['user']['UserID'] : $_COOKIE['editWeeklyUserId'];
  $pdo = OpenDBLinkA7();
  $sql = "exec [dbo].[usp_get_MySetUp] ?,?";
  $stmt = $pdo->prepare($sql);
  // The parameters
  $stmt->bindParam(1, $sessUserId, PDO::PARAM_INT);
  $stmt->bindParam(2, $sessUserNetLogin, PDO::PARAM_STR);
  $stmt->execute();
  $resultUserSetup = $stmt->fetchAll(PDO::FETCH_ASSOC);
  return $resultUserSetup;
}

  /**
  * Get the scheduling team by person id
  * @param  $ScheduledPersonId int
  * @return [] 
  */
  function GetSchedulingTeamIdByPersonID ($scheduledPersonId,$startDate) {
      try{
          $pdo = OpenDBLinkA7();
          $strQuery = "exec usp_get_SchedulingTeamIdByPersonID ?,?";
          $stmt = $pdo->prepare($strQuery);
          $stmt->bindParam(1, $startDate, PDO::PARAM_STR);
          $stmt->bindParam(2, $scheduledPersonId, PDO::PARAM_INT);
          $stmt->execute();
          $result = $stmt->fetch(PDO::FETCH_ASSOC);
          return $result;
      } catch(Exception $e) {
          logger()->critical('DB Error', (array) $e);
      }
  }

  /**
* This function is used to get the Scheduled Person Team details of a paticular scheduled person.
*
* @param $scheduledPersonId This param contains the ScheduledPersonId.
*
* @return $arrName array Returns the Details of Scheduled Person.
*/
function GetScheduledPersonTeamDetailsByUserID($userID){

  $pdo = OpenDBLinkA7();

    $strQuery = "exec [dbo].[usp_get_SchedulepersonteamsdetailsByUserID] ?";
  
    $stmt = $pdo->prepare($strQuery);
    $stmt->bindParam(1, $userID, PDO::PARAM_INT);
    $stmt->execute();
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
  
    $arrName = [];
    if(!empty($result)){
      $arrName['ScheduledPersonID']= $result[0]['ScheduledPersonID'];
    foreach ($result as $row) {
        $arrName[$row['TeamID']]['FullName'] = $row['DisplayName'];
        $arrName[$row['TeamID']]['Login'] = $row['NetLogin'];
        $arrName[$row['TeamID']]['StaffNumber'] = $row['StaffNumber'];
        $arrName[$row['TeamID']]['isDefault'] = $row['isDefault'];
        $arrName[$row['TeamID']]['IsHomeTeam'] = $row['IsHomeTeam'];
        $arrName[$row['TeamID']]['Email'] = $row['InternalEmail'];
		    $arrName[$row['TeamID']]['ScheduledPersonID'] = $row['ScheduledPersonID'];

        if ($row['isDefault'] == 1) {
          $arrName['defaultSchedulingTeamId'] = $row['TeamID'];
        }
        if ($row['IsHomeTeam'] == 1) {
          $arrName['homeTeamId'] = $row['TeamID'];
        }
    }
  }
    return ($arrName);
}

function checkScheduledOrNonScheduled($strStaffLogin,$intGroupID){
  
  $pdo = OpenDBLinkA7();
  try {
        $strQuery = "exec usp_checkScheduledOrNonScheduled ?,?";
        $stmt = $pdo->prepare($strQuery);
        $stmt->bindParam(1, $intGroupID, PDO::PARAM_INT);
        $stmt->bindParam(2, $strStaffLogin, PDO::PARAM_STR);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['schedulingTeamId'];

  } catch(Exception $e) {
       logger()->critical('DB Error', (array) $e);
  }
}

function GetPersonNamebyUserId($UserId)
{
   $pdo = OpenDBLinkA7();
   $strQuery = "select ScheduledPersonID,DisplayName from ScheduledPeople (nolock) WHERE (UserId = '$UserId')";
   $stmt = $pdo->prepare($strQuery);
   $stmt->execute();
   $result = $stmt->fetch(PDO::FETCH_ASSOC);
   return $result;
}

function getYearLastWeekNumber ($year=0) {
    $pdo = OpenDBLinkA7();
    $strQuery = "SELECT max(ixWeekInYear) as maxweek FROM TimeDimension (nolock) WHERE ixYear=?";
    $stmt = $pdo->prepare($strQuery);
    $stmt->bindParam(1, $year, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function getSchedulingTeamDetails ($teamId) {
  $pdo = OpenDBLinkA7();
  $strQuery = "exec [dbo].[usp_get_ScheduleTeamsdetails] ?";
  $stmt = $pdo->prepare($strQuery);
  $stmt->bindParam(1, $teamId, PDO::PARAM_INT);
  $stmt->execute();
  return $stmt->fetch(PDO::FETCH_ASSOC);
}

function spoofUserSendEmailSecurity($actualUser = '', $spoofUser = '', $spoofSecurityEmail = ''){
  $mail = new PHPMailer\PHPMailer\PHPMailer();

  $mail->isSMTP();
  $mail->SMTPDebug = 0;
  $mail->Host = getenv('SMTP_HOST');
  $mail->Port = 25;
  $mail->setFrom('noreply@bbc.co.uk', 'Allocate');
  $mail->addAddress($spoofSecurityEmail);
  $mail->Subject = "Allocate - Security Alert";
  $mail->AddEmbeddedImage(getenv('PO_BANNER'), 'pobanner', 'po_banner.png');
  $mail->AddEmbeddedImage(getenv('BBC_LOGO'), 'bbclogo', 'bbc_logo.png');
  $html = '<style>' . file_get_contents(getenv('EMAIL_CSS')) . '</style>
      <body>
      <img alt="Banner" src="cid:pobanner" /><br><br>';

  $html .= '<p>'.$actualUser.' is trying to access account of '.$spoofUser.'. Please connect and check for reason.</p>';

  $html .= '<br><br><br><br><p align="center"><img alt="BBC" src="cid:bbclogo" /><br><font size="1">BBC ' . romanNumerals(date("Y")) . '<font></p>';
  $html .= '</body></html>';
  $mail->msgHTML($html);
  if (!$mail->send()) {
      $emailSentLogMessage = $mail->ErrorInfo;
  } else {
      $emailSentLogMessage = "Email sent for security alert";
  }

  logger('Impersonate_User/impersonate_user')->CRITICAL($emailSentLogMessage);
}
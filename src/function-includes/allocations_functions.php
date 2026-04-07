<?php

// Generic variables ...................
$nameswidth = 200;
$scwidth = 150;
$rowheight = 45;
$intDayWidth = 150;
$intDayCount = 10;
$datesheight = 20;

function GetAllTeams($intType, $intAreaID, $intTeamTypeID) {
    // ##########################################################################################################################
    // ################### Function to get the Teams                                #############################################
    // ################### No Parameters                                            #############################################
    // ################### Returns All fields related                               #############################################
    // ###################                                                          #############################################
    // ##########################################################################################################################
    /*
     // Open the database
     $link = OpenDBLink();
     // Set the statement to use
     $stmt = mssql_init('usp_get_Teams', $link);
     $intTeamID = 0;
     // The parameters
     mssql_bind($stmt, '@type', 	    $intType,        SQLINT4,  false,  false,  60);
     mssql_bind($stmt, '@areaid',      $intAreaID,      SQLINT4,  false,  false,  60);
     mssql_bind($stmt, '@teamid',      $intTeamID,      SQLINT4,  false,  false,  60);
     mssql_bind($stmt, '@teamtypeid',  $intTeamTypeID,  SQLINT4,  false,  false,  60);
     // Do it
     $rsTeams = mssql_execute($stmt); */


//Open the database
    $pdo = OpenDBLinkTeamWork();

// Set the statement to use
    $sql = "exec [dbo].[usp_get_Teams] ?,?,?,?";
    $stmt = $pdo->prepare($sql);

    $stmt->bindParam(1, $intType, PDO::PARAM_INT);
    $stmt->bindParam(2, $intAreaID, PDO::PARAM_INT);
    $stmt->bindParam(3, $intTeamID, PDO::PARAM_STR);
    $stmt->bindParam(4, $intTeamTypeID, PDO::PARAM_STR);
    $stmt->execute();
    $rsTeams = $stmt->fetchall(PDO::FETCH_ASSOC);
    if (isset($rsTeams)) {
        return ($rsTeams);
    }
}

function GetAllocationsUnallocatedByDate($dteStartWeek, $intAreaID) {

  // ##########################################################################################################################
  // ################### Function to get all duties unallocated between 2 dates   #############################################
  // ################### AreaID, Start Date and End Date required                 #############################################
  // ##########################################################################################################################
   
  $pdo = OpenDBLinkA7();

// Set the statement to use
    $sql = "exec [dbo].[usp_GET_AllocationsUnallocatedByDate] ?,?,?,?";

    $sql = "
        SELECT      ID, DutyName, Duration, StartTime, EndTime, BackColour, FontColour
        FROM        Allocations
        WHERE       (WeekNumber = ?) 
				AND  (StaffNUmber IS NULL)
        AND (DepartmentID IS NULL OR DepartmentID IN (SELECT value FROM STRING_SPLIT(?, ',')))
	      ORDER BY DutyName";


    $stmt = $pdo->prepare($sql);
    $dteStartWeek = "202105";
    $stmt->bindParam(1, $dteStartWeek, PDO::PARAM_INT);
    $stmt->bindParam(2, $intAreaID, PDO::PARAM_STR);
    $stmt->execute();
    $rsUnalloc = $stmt->fetchall(PDO::FETCH_ASSOC);

    foreach ($rsUnalloc as $row) {
        if ($row['Duration'] != 0) {
          $dteDutyDate = date("Y-m-d", strtotime($row['DutyDate']));

          $arrUnalloc[$row['DutyName']][$dteDutyDate]['id'] = $row['ID'];
          $arrUnalloc[$row['DutyName']][$dteDutyDate]['StartTime'] = $row['StartTime'];
          $arrUnalloc[$row['DutyName']][$dteDutyDate]['EndTime'] = $row['EndTime'];
          if (is_null($row['BackColour'])) {
            $arrUnalloc[$row['DutyName']][$dteDutyDate]['BackColour'] = 'eeeeee';
          }
          else {
            $arrUnalloc[$row['DutyName']][$dteDutyDate]['BackColour'] = $row['BackColour'];
          }
          if (is_null($row['FontColour'])) {
            $arrUnalloc[$row['DutyName']][$dteDutyDate]['FontColour'] = '000000';
          }
          else {
            $arrUnalloc[$row['DutyName']][$dteDutyDate]['FontColour'] = $row['FontColour'];
          }
          if (isset($arrUnalloc[$row['DutyName']][$dteDutyDate]['Count'])) {
            $arrUnalloc[$row['DutyName']][$dteDutyDate]['Count'] = $arrUnalloc[$row['DutyName']][$dteDutyDate]['Count'] + 1;
          }
          else {
            $arrUnalloc[$row['DutyName']][$dteDutyDate]['Count'] = 1;
          }
        }
      }

  if (isset($arrUnalloc)) {
    return($arrUnalloc);
  }
}
function GetAllocationsCreatedAreaAndDate($dteStartDate, $dteEndDate, $intAreaID) {


    //Open Database
    $pdo = OpenDBLinkTeamWork();
// Set the statement to use
    $dteStartDate = date("Y-d-m", strtotime($dteStartDate));
    $dteEndDate = date("Y-d-m", strtotime($dteEndDate));
//$dteStartDate =  "2021-04-08";$dteEndDate =  "2021-14-08";

    $sql = "exec [dbo].[usp_GET_AllocationsCreatedByDate] ?,?,?";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(1, $intAreaID, PDO::PARAM_INT);
    $stmt->bindParam(2, $dteStartDate, PDO::PARAM_STR);
    $stmt->bindParam(3, $dteEndDate, PDO::PARAM_STR);

    //Do it
    $stmt->execute();
    $rsCreated = $stmt->fetchAll(PDO::FETCH_ASSOC);

    /*$link = OpenDBLinkTeamWork();                               // Open the database
    $stmt = mssql_init('usp_GET_AllocationsCreatedByDate', $link);         // Set the statement to use
    // The parameters
    mssql_bind($stmt, '@StartDate', $dteStartDate,   SQLVARCHAR,  false,  false,  30);
    mssql_bind($stmt, '@EndDate',   $dteEndDate,   SQLVARCHAR,  false,  false,  30);
    mssql_bind($stmt, '@AreaID',    $intAreaID,     SQLINT4,     false,  false,  60);
    $rsCreated = mssql_execute($stmt);*/

    foreach ($rsCreated as $row) {

        $arrCreated[date("Y-m-d", strtotime($row['AllocationsDate']))] = $row['Created'];
    }
    if(isset($arrCreated)) {
        return($arrCreated);
    }
}

function GetAllocationsByAreaAndDate($dteStartDate, $dteEndDate, $intAreaID, $intFilter = 0, $intDoLeave = 1) {

  // ##########################################################################################################################
  // ################### Function to get all duties allocated between 2 dates     #############################################
  // ################### AreaID, Start Date and End Date required                 #############################################
  // ##########################################################################################################################
  global $arrColours;
  $link = OpenDBLinkTeamWork();                               // Open the database
  $stmt = mssql_init('usp_GET_AllocationsByAreaAndDate', $link);         // Set the statement to use
  // The parameters
  mssql_bind($stmt, '@StartDate', $dteStartDate,   SQLVARCHAR,  false,  false,  30);
  mssql_bind($stmt, '@EndDate',   $dteEndDate,   SQLVARCHAR,  false,  false,  30);
  mssql_bind($stmt, '@AreaID',    $intAreaID,     SQLINT4,     false,  false,  60);  
  mssql_bind($stmt, '@intFilter', $intFilter,     SQLINT4,     false,  false,  60);  

    //Do it
  $rsAlloc = mssql_execute($stmt);
  
  while ($row = mssql_fetch_array($rsAlloc)) {
    $arrAlloc[$row['TeamWorkStaffID']]['Name'] = $row['Surname'].', '.$row['Forename'];
    if (!is_null($row['TeamID'])) {
      $arrAlloc[$row['TeamWorkStaffID']]['Teams'][$row['TeamID']] = $row['TeamName'];
    }
    if (!is_null($row['DutyDate'])) {
      $dteDutyDate = date("Y-m-d", strtotime($row['DutyDate']));
      $arrAlloc[$row['TeamWorkStaffID']]['Dates'][$dteDutyDate]['id'] = $row['ID'];
      $arrAlloc[$row['TeamWorkStaffID']]['Dates'][$dteDutyDate]['StartTime'] = $row['StartTime'];    
      $arrAlloc[$row['TeamWorkStaffID']]['Dates'][$dteDutyDate]['EndTime'] = $row['EndTime'];      
      $arrAlloc[$row['TeamWorkStaffID']]['Dates'][$dteDutyDate]['Duration'] = $row['Duration'];     
      $arrAlloc[$row['TeamWorkStaffID']]['Dates'][$dteDutyDate]['DutyName'] = $row['DutyName'];
      $arrAlloc[$row['TeamWorkStaffID']]['Dates'][$dteDutyDate]['AreaID'] = $row['AreaID'];    
      if ($row['EditStatus']  == 0) {
        if (is_null($row['BackColour'])) {
          $arrAlloc[$row['TeamWorkStaffID']]['Dates'][$dteDutyDate]['BackColour'] = 'eeeeee';
        }
        else {
          $arrAlloc[$row['TeamWorkStaffID']]['Dates'][$dteDutyDate]['BackColour'] = $row['BackColour'];
        }
        if (is_null($row['ForeColour'])) {
          $arrAlloc[$row['TeamWorkStaffID']]['Dates'][$dteDutyDate]['ForeColour'] = '000000';
        }
        else {
          $arrAlloc[$row['TeamWorkStaffID']]['Dates'][$dteDutyDate]['ForeColour'] = $row['ForeColour'];
        } 
      }
      else {
        $arrAlloc[$row['TeamWorkStaffID']]['Dates'][$dteDutyDate]['BackColour'] = $arrColours[$row['EditStatus']]['back'];
        $arrAlloc[$row['TeamWorkStaffID']]['Dates'][$dteDutyDate]['ForeColour'] = $arrColours[$row['EditStatus']]['fore'];
      }   
    }
  }
  mssql_free_statement ($stmt);
  
  if ($intDoLeave == 1) {
  // Now get the leacve requests...
  $stmt = mssql_init('usp_GET_LeaveRequestsByAreaAndDate', $link);         // Set the statement to use
  // The parameters
  mssql_bind($stmt, '@StartDate', $dteStartDate,   SQLVARCHAR,  false,  false,  30);
  mssql_bind($stmt, '@EndDate',   $dteEndDate,   SQLVARCHAR,  false,  false,  30);
  mssql_bind($stmt, '@areaid',    $intAreaID,     SQLINT4,     false,  false,  60);  


    //Do it
  $rsLeave = mssql_execute($stmt);
  
  while ($row = mssql_fetch_array($rsLeave)) {  
    $dteDutyDate = date("Y-m-d", strtotime($row['dDate']));
    $arrAlloc[$row['TeamWorkStaffID']]['Dates'][$dteDutyDate]['Leave']['LeaveCatagory'] = $row['LeaveCatagory'];
    $arrAlloc[$row['TeamWorkStaffID']]['Dates'][$dteDutyDate]['Leave']['LeaveStatus'] = $row['LeaveStatus'];
    $arrAlloc[$row['TeamWorkStaffID']]['Dates'][$dteDutyDate]['Leave']['LeaveStatusDesc'] = $row['StatusDesc'];
    $arrAlloc[$row['TeamWorkStaffID']]['Dates'][$dteDutyDate]['Leave']['LeaveOK'] = $row['isOK'];     
  }  
  }
  if (isset($arrAlloc)) {
    return($arrAlloc);
  }
}


function GetAllocationsCountByAreaAndDate($dteStartDate, $dteEndDate, $intAreaID) {

  // ##########################################################################################################################
  // ################### Function to get all duties allocated between 2 dates     #############################################
  // ################### AreaID, Start Date and End Date required                 #############################################
  // ##########################################################################################################################
  global $arrColours;
  $link = OpenDBLinkTeamWork();                               // Open the database
  $stmt = mssql_init('usp_GET_AllocationsCountByAreaAndDate', $link);         // Set the statement to use
  // The parameters
  mssql_bind($stmt, '@StartDate', $dteStartDate,   SQLVARCHAR,  false,  false,  30);
  mssql_bind($stmt, '@EndDate',   $dteEndDate,   SQLVARCHAR,  false,  false,  30);
  mssql_bind($stmt, '@AreaID',    $intAreaID,     SQLINT4,     false,  false,  60);  

    //Do it
  $rsAlloc = mssql_execute($stmt);
  
  while ($row = mssql_fetch_array($rsAlloc)) {

    $arrAlloc[$row['TeamWorkStaffID']]['CountDuties'] = $row['CountDuties'];  
    $arrAlloc[$row['TeamWorkStaffID']]['SumDuration'] = $row['SumDuration'];
  }  
  //echo '<pre>';
  //print_r($arrAlloc);
  //die;
  if (isset($arrAlloc)) {
    return($arrAlloc);
  }
}

function GetAllocationsCountAllAreasDate($dteStartDate, $dteEndDate) {

  // ##########################################################################################################################
  // ################### Function to get all duties allocated between 2 dates     #############################################
  // ################### AreaID, Start Date and End Date required                 #############################################
  // ##########################################################################################################################
  global $arrColours;
  $link = OpenDBLinkTeamWork();                               // Open the database
  $stmt = mssql_init('usp_GET_AllocationsCountAllAreasAndDate', $link);         // Set the statement to use
  // The parameters
  mssql_bind($stmt, '@StartDate', $dteStartDate,   SQLVARCHAR,  false,  false,  30);
  mssql_bind($stmt, '@EndDate',   $dteEndDate,   SQLVARCHAR,  false,  false,  30);

    //Do it
  $rsAlloc = mssql_execute($stmt);
  
  while ($row = mssql_fetch_array($rsAlloc)) {
  //echo '<pre>';
  //print_r($row);
    if (!is_null($row['EditStatus'])) {
      $arrAlloc[$row['AreaID']]['AreaName'] = $row['AreaName'];
      $arrAlloc[$row['AreaID']][$row['EditStatus']]['CountDuties'] = $row['CountDuties'];  
      $arrAlloc[$row['AreaID']][$row['EditStatus']]['SumDuration'] = $row['SumDuration'];
      
    }
  }  
  if (isset($arrAlloc)) {
    return($arrAlloc);
  }
}



function GetAllocationsByDate($dteStartDate, $dteEndDate, $intAreaID, $intStaffID = 0) {

  // ##########################################################################################################################
  // ################### Function to get all duties allocated between 2 dates     #############################################
  // ################### AreaID, Start Date and End Date required                 #############################################
  // ##########################################################################################################################
    $pdo = OpenDBLinkTeamWork();
// Set the statement to use
    $sql = "exec [dbo].[usp_GET_AllocationsByDate] ?,?,?";
    $stmt = $pdo->prepare($sql);
    $dteStartDate =  date("Y-d-m",strtotime($dteStartDate));
    $dteEndDate =  date("Y-d-m",strtotime($dteEndDate));

    $stmt->bindParam(1, $intAreaID, PDO::PARAM_INT);
    $stmt->bindParam(2, $dteStartDate, PDO::PARAM_STR);
    $stmt->bindParam(3, $dteEndDate, PDO::PARAM_STR);
    $stmt->execute();
    $rsAlloc = $stmt->fetchall(PDO::FETCH_ASSOC);
  //echo '<pre>';
  foreach ($rsAlloc as $row ) {
  
  
    $dteDutyDate = date("Y-m-d", strtotime($row['DutyDate']));
    $intTeamworkID = $row['TeamworkID'];
    
    $arrAlloc[$intTeamworkID]['Name'] = $row['Surname'].', '.$row['Forename'];
    $arrAlloc[$intTeamworkID]['StaffNumber'] = $row['StaffNumber'];
    $arrAlloc[$intTeamworkID]['IsDefaultArea'] = $row['IsDefaultArea'];
    $arrAlloc[$intTeamworkID]['DefaultArea'] = $row['AreaName'];
    
    
    if (!is_null($row['SchedTeamIDList'])) {
      $arrSchedTeamIDList = ExplodeStringToArray($row['SchedTeamIDList']);
      $arrAlloc[$intTeamworkID]['SchedTeamIDs'] = $arrSchedTeamIDList;
      $arrAlloc[$intTeamworkID]['SchedTeamsNames'] = $row['SchedTeamNameList'];
    }
    
    
    
    if(isset($arrAlloc[$intTeamworkID]['Dates'][$dteDutyDate]['Duties'])) {
      $intDutyCount = count($arrAlloc[$intTeamworkID]['Dates'][$dteDutyDate]['Duties']);
    }
    else {
      $intDutyCount = 0;   
    }
    if (is_null($row['ID'])) {
      $arrAlloc[$intTeamworkID]['Dates'][$dteDutyDate]['Duties'][$intDutyCount]['id'] = 0;
    }
    else {
      $arrAlloc[$intTeamworkID]['Dates'][$dteDutyDate]['Duties'][$intDutyCount]['id'] = $row['ID'];
    }
    $arrAlloc[$intTeamworkID]['Dates'][$dteDutyDate]['Duties'][$intDutyCount]['StartTime'] = $row['StartTime'];    
    $arrAlloc[$intTeamworkID]['Dates'][$dteDutyDate]['Duties'][$intDutyCount]['EndTime'] = $row['EndTime'];      
    $arrAlloc[$intTeamworkID]['Dates'][$dteDutyDate]['Duties'][$intDutyCount]['Duration'] = $row['Duration'];     
    $arrAlloc[$intTeamworkID]['Dates'][$dteDutyDate]['Duties'][$intDutyCount]['DutyName'] = $row['DutyName'];
    $arrAlloc[$intTeamworkID]['Dates'][$dteDutyDate]['Duties'][$intDutyCount]['AreaID'] = $row['AreaID'];
    $arrAlloc[$intTeamworkID]['Dates'][$dteDutyDate]['Duties'][$intDutyCount]['IsRota'] = $row['IsRota'];
    $arrAlloc[$intTeamworkID]['Dates'][$dteDutyDate]['Duties'][$intDutyCount]['EditStatus'] = $row['EditStatus'];  
    $arrAlloc[$intTeamworkID]['Dates'][$dteDutyDate]['Duties'][$intDutyCount]['DutyTypeID'] = $row['DutyTypeID'];
    //$arrAlloc[$intTeamworkID]['Dates'][$dteDutyDate]['Duties'][$intDutyCount]['CommentsPerson'] = $row['CommentsPerson'];
    $arrAlloc[$intTeamworkID]['Dates'][$dteDutyDate]['Duties'][$intDutyCount]['CommentsDuty'] = $row['CommentsDuty'];    
    $arrAlloc[$intTeamworkID]['Dates'][$dteDutyDate]['Duties'][$intDutyCount]['TeamID'] = $row['TeamID'];
    
    $arrAlloc[$intTeamworkID]['Dates'][$dteDutyDate]['Duties'][$intDutyCount]['MarkRequest'] = $row['MarkRequest'];
    $arrAlloc[$intTeamworkID]['Dates'][$dteDutyDate]['Duties'][$intDutyCount]['MarkAttention'] = $row['MarkAttention'];
    $arrAlloc[$intTeamworkID]['Dates'][$dteDutyDate]['Duties'][$intDutyCount]['MarkOvertime'] = $row['MarkOvertime'];
    $arrAlloc[$intTeamworkID]['Dates'][$dteDutyDate]['Duties'][$intDutyCount]['MarkPTExtraDay'] = $row['MarkPTExtraDay'];
    $arrAlloc[$intTeamworkID]['Dates'][$dteDutyDate]['Duties'][$intDutyCount]['MarkCompLeave'] = $row['MarkCompLeave'];
    $arrAlloc[$intTeamworkID]['Dates'][$dteDutyDate]['Duties'][$intDutyCount]['MarkCharging'] = $row['MarkCharging'];
    
        
    if (is_null($row['BackColour'])) {
      $arrAlloc[$intTeamworkID]['Dates'][$dteDutyDate]['Duties'][$intDutyCount]['BackColour'] = 'eeeeee';
    }
    else {
      $arrAlloc[$intTeamworkID]['Dates'][$dteDutyDate]['Duties'][$intDutyCount]['BackColour'] = $row['BackColour'];
    }
    if (is_null($row['ForeColour'])) {
      $arrAlloc[$intTeamworkID]['Dates'][$dteDutyDate]['Duties'][$intDutyCount]['ForeColour'] = '000000';
    }
    else {
      $arrAlloc[$intTeamworkID]['Dates'][$dteDutyDate]['Duties'][$intDutyCount]['ForeColour'] = $row['ForeColour'];
    }    
  }

  $stmt->closeCursor();
  $intDoLeave = 1;
  if ($intDoLeave == 1) {
      // Now get the leacve requests..
      $pdo = OpenDBLinkTeamWork();
// Set the statement to use
      $sql = "exec [dbo].[usp_GET_LeaveRequestsByAreaAndDate] ?,?,?";
      $stmt = $pdo->prepare($sql);

      $dteStartDate =  date("Y-d-m", strtotime($dteStartDate));
      $dteEndDate =  date("Y-d-m", strtotime($dteEndDate));

      $stmt->bindParam(1, $intAreaID, PDO::PARAM_INT);
      $stmt->bindParam(2, $dteStartDate, PDO::PARAM_STR);
      $stmt->bindParam(3, $dteEndDate, PDO::PARAM_STR);
      
      $stmt->execute();
      $rsLeave = $stmt->fetchall(PDO::FETCH_ASSOC);
      foreach ($rsLeave as $row) {
          $dteDutyDate = date("Y-m-d", strtotime($row['dDate']));
          $arrAlloc[$row['TeamWorkStaffID']]['Dates'][$dteDutyDate]['Leave']['LeaveCatagory'] = $row['LeaveCatagory'];
          $arrAlloc[$row['TeamWorkStaffID']]['Dates'][$dteDutyDate]['Leave']['LeaveStatus'] = $row['LeaveStatus'];
          $arrAlloc[$row['TeamWorkStaffID']]['Dates'][$dteDutyDate]['Leave']['LeaveStatusDesc'] = $row['StatusDesc'];
          $arrAlloc[$row['TeamWorkStaffID']]['Dates'][$dteDutyDate]['Leave']['LeaveOK'] = $row['isOK'];
    }  
  }

  if (isset($arrAlloc)) {
    return($arrAlloc);
  }
}

function GetAllocationsEditStatusByStaffIDAndDates ($intStaffID, $dteStartDate, $dteEndDate) { 

  $link = OpenDBLinkTeamWork();                               // Open the database
  $stmt = mssql_init('usp_GET_AllocationsEditStatusByStaffIDAndDates', $link);         // Set the statement to use
  // The parameters
  mssql_bind($stmt, '@StartDate',     $dteStartDate,   SQLVARCHAR,  false,  false,  30);
  mssql_bind($stmt, '@EndDate',       $dteEndDate,     SQLVARCHAR,  false,  false,  30);
  mssql_bind($stmt, '@StaffID',       $intStaffID,      SQLINT4,     false,  false,  60);
  
  $rsAlloc = mssql_execute($stmt);
  
   while ($row = mssql_fetch_array($rsAlloc)) { 
    $dteDutyDate = date("Y-m-d", strtotime($row['DutyDate']));
    $arrAlloc[$dteDutyDate]['Duty'] = $row['DutyName'];
    $arrAlloc[$dteDutyDate]['EditStatus'] = $row['EditStatus'];    
  }
  if (isset($arrAlloc)) {
    return ($arrAlloc);
  
  }
}


function UnallocToAlloc ($intSourceID, $intDestStaffidID, $intDate) {

    $dteDate = date("Y-m-d", $intDate);

    $pdo = OpenDBLinkTeamWork();

    $sql = "exec [dbo].[usp_UPD_AllocationsUnallocToAlloc] ?,?,?";
    $stmt = $pdo->prepare($sql);

    $stmt->bindParam(1, $intSourceID, PDO::PARAM_INT);
    $stmt->bindParam(2, $intDestStaffidID, PDO::PARAM_INT);
    $stmt->bindParam(3, $dteDate, PDO::PARAM_STR);
    $stmt->execute();
}

function AllocToUnalloc ($intDutyID) {
  $intUserID = isset($_SESSION['user']['UserID']) && !empty($_SESSION['user']['UserID']) ? $_SESSION['user']['UserID'] : $_COOKIE['editWeeklyUserId'];
  /*
  $link = OpenDBLink();                               // Open the database
  $stmt = mssql_init('usp_UPDINS_AllocationToUnallocated', $link);         // Set the statement to use
  // The parameters
  mssql_bind($stmt, '@id',      $intDutyID,   SQLINT4,     false,  false,  60); 
  //mssql_bind($stmt, '@UserID',      $intUserID,   SQLINT4,     false,  false,  60);
   
  //Do it
  mssql_execute($stmt);*/
  $pdo = OpenDBLinkTeamWork();
  $sql = "exec [dbo].[usp_UPDINS_AllocationToUnallocated] ?";
    $stmt = $pdo->prepare($sql);

    $stmt->bindParam(1, $intDutyID, PDO::PARAM_INT);
    
    $stmt->execute();

}



function AllocToAlloc ($dteDate, $intSourceDutyID, $intSourceStaffID, $intDestDutyID, $intDestStaffID) {
  $intUserID = isset($_SESSION['user']['UserID']) && !empty($_SESSION['user']['UserID']) ? $_SESSION['user']['UserID'] : $_COOKIE['editWeeklyUserId'];
  $link = OpenDBLink();                               // Open the database
  $stmt = mssql_init('usp_UPD_AllocationsAllocToAlloc', $link);         // Set the statement to use
  // The parameters
  
  mssql_bind($stmt, '@DutyDate',        $dteDutyDate,        SQLVARCHAR,  false,  false,  10);  
  mssql_bind($stmt, '@sourcedutyid',    $intSourceDutyID,    SQLINT4,     false,  false,  60); 
  mssql_bind($stmt, '@sourcestaffid',   $intSourceStaffID,   SQLINT4,     false,  false,  60); 
  mssql_bind($stmt, '@destdutyid',      $intDestDutyID,      SQLINT4,     false,  false,  60); 
  mssql_bind($stmt, '@deststaffid',     $intDestStaffID,     SQLINT4,     false,  false,  60); 
  mssql_bind($stmt, '@UserID',      $intUserID,   SQLINT4,     false,  false,  60);
    //Do it
  $rsAlloc = mssql_execute($stmt);
}

function MarkAllocationAsDeleted ($intID) {
  $link = OpenDBLink();                               // Open the database
  $stmt = mssql_init('usp_AllocationMarkDeleted', $link);         // Set the statement to use
  // The parameters
  mssql_bind($stmt, '@id',    $intID,     SQLINT4,     false,  false,  60); 
    //Do it
  mssql_execute($stmt);
}

function GetAllocationByStaffIDAndDate ($intStaffID, $dteDutyDate, $intDutyID = 0) {
if (is_numeric($dteDutyDate)) {
  $dteDutyDate = date("Y-m-d", $dteDutyDate);
}

//  $dteDutyDate = date("Y-m-d", $dteDutyDate);
  $link = OpenDBLink();                               // Open the database
  $stmt = mssql_init('usp_GET_AllocationByDateAndStaffID', $link);         // Set the statement to use
  // The parameters
  mssql_bind($stmt, '@TeamworkID',    $intStaffID,     SQLINT4,     false,  false,  60); 
  mssql_bind($stmt, '@DutyDate',      $dteDutyDate,    SQLVARCHAR,  false,  false,  10);
  mssql_bind($stmt, '@DutyID',        $intDutyID,      SQLINT4,     false,  false,  60);   
  
  
    //Do it
  $rsAlloc = mssql_execute($stmt);
  if (mssql_num_rows($rsAlloc) > 0) {
    $row = mssql_fetch_array($rsAlloc);
    $arrDuty['ID'] = $row['ID'];
    $arrDuty['DutyName'] = $row['DutyName'];
    $arrDuty['DutyDate'] = $row['DutyDate'];    
    $arrDuty['Duration'] = $row['Duration'];    
    $arrDuty['StartTime'] = $row['StartTime'];     
    $arrDuty['EndTime'] = $row['EndTime']; 
    $arrDuty['BackColour'] = $row['BackColour']; 
    $arrDuty['ForeColour'] = $row['ForeColour'];         
    $arrDuty['EditStatus'] = $row['EditStatus'];     
    $arrDuty['PersonComments'] = $row['PersonComments'];
    $arrDuty['SicknessID'] = $row['SicknessID'];    
     

    return($arrDuty);  
  }
}

function GetAllocationByID ($intID) {

  $link = OpenDBLink();                               // Open the database
  $stmt = mssql_init('usp_GET_AllocationByid', $link);         // Set the statement to use
  // The parameters
  mssql_bind($stmt, '@id',    $intID,     SQLINT4,     false,  false,  60); 

    //Do it
  $rsAlloc = mssql_execute($stmt);

  return($rsAlloc);
}

function GetDateCellClassByDate ($dteDate) {
  $intDate = strtotime($dteDate);
  if (date("w", $intDate) == 6 || date("w", $intDate) == 0) {
    $strClass = 'allocationdatecelldark'; 
  }
  else {
    $strClass = 'allocationdatecell';     
  }
  return($strClass);

}


function GetDutyHistory($intStaffID, $dteDate) {
  $link = OpenDBLink();                               // Open the database
  $stmt = mssql_init('usp_GET_AllocationDutyHistory', $link);         // Set the statement to use
  // The parameters
  mssql_bind($stmt, '@staffid',    $intStaffID,     SQLINT4,     false,  false,  60); 
  mssql_bind($stmt, '@Date',       $dteDate,        SQLVARCHAR,  false,  false,  30);
    //Do it
  $rsHist = mssql_execute($stmt);
  
  $row = mssql_fetch_array($rsHist);
  
  $arrHist['DutyHistory'] = $row['DutyHistory'];
  $arrHist['StaffHistory'] = $row['StaffHistory']; 
  $arrHist['DutyName'] = $row['DutyName'];  
    
  return($arrHist);
}

function GetDutyComments($intID) {
  $link = OpenDBLink();                               // Open the database
  $stmt = mssql_init('usp_GET_AllocationDutyComments', $link);         // Set the statement to use
  // The parameters
  mssql_bind($stmt, '@id',    $intID,     SQLINT4,     false,  false,  60); 

    //Do it
  $rsHist = mssql_execute($stmt);
  
  $row = mssql_fetch_array($rsHist);
  
  $arrHist['DutyComments'] = $row['DutyComments'];
  $arrHist['StaffComments'] = $row['StaffComments']; 
  $arrHist['DutyName'] = $row['DutyName'];  
    
  return($arrHist);
}

function GetAllocationsFromRotaByStaffIDAndDate($intStaffID, $dteDate) {
  $link = OpenDBLink();                               // Open the database
  $stmt = mssql_init('usp_GET_AllocationsFromRotaByStaffIDAndDate', $link);         // Set the statement to use
  // The parameters
  mssql_bind($stmt, '@staffid',    $intStaffID,     SQLINT4,     false,  false,  60); 
  mssql_bind($stmt, '@date',       $dteDate,        SQLVARCHAR,  false,  false,  30);
    //Do it
  $rsAllocation = mssql_execute($stmt);

  echo 'here';



    while ($row = mssql_fetch_array($rsAllocation)) {
    print_r($rsAllocation);
    
    }






}

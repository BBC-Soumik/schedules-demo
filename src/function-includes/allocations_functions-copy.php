<?php

// Generic variables ...................
$nameswidth = 200;
$rowheight = 40;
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

function GetAllocationsUnallocatedByDate($dteStartDate, $dteEndDate, $intAreaID, $intShowDeleted = 0) {

  // ##########################################################################################################################
  // ################### Function to get all duties unallocated between 2 dates   #############################################
  // ################### AreaID, Start Date and End Date required                 #############################################
  // ##########################################################################################################################

//Open the database
    $pdo = OpenDBLinkTeamWork();
   
// Set the statement to use
    $sql = "exec [dbo].[usp_GET_AllocationsUnallocatedByDate] ?,?,?,?";
    $stmt = $pdo->prepare($sql);
    $dteStartDate =  date("Y-d-m",strtotime($dteStartDate));
    $dteEndDate =  date("Y-d-m",strtotime($dteEndDate));
    $stmt->bindParam(1, $intAreaID, PDO::PARAM_INT);
    $stmt->bindParam(2, $intShowDeleted, PDO::PARAM_INT);
    $stmt->bindParam(3, $dteStartDate, PDO::PARAM_STR);
    $stmt->bindParam(4, $dteEndDate, PDO::PARAM_STR);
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
      if (is_null($row['ForeColour'])) {
        $arrUnalloc[$row['DutyName']][$dteDutyDate]['ForeColour'] = '000000';
      }
      else {
        $arrUnalloc[$row['DutyName']][$dteDutyDate]['ForeColour'] = $row['ForeColour'];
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

function GetAllocationsByAreaAndDate($dteStartDate, $dteEndDate, $intAreaID) {

  // ##########################################################################################################################
  // ################### Function to get all duties allocated between 2 dates     #############################################
  // ################### AreaID, Start Date and End Date required                 #############################################
  // ##########################################################################################################################
  global $arrColours;
    $pdo = OpenDBLinkTeamWork();
// Set the statement to use
    $sql = "exec [dbo].[usp_GET_AllocationsByAreaAndDate] ?,?,?";
    $stmt = $pdo->prepare($sql);

    $stmt->bindParam(1, $intAreaID, PDO::PARAM_INT);
    $stmt->bindParam(2, $dteStartDate, PDO::PARAM_STR);
    $stmt->bindParam(3, $dteEndDate, PDO::PARAM_STR);

    $stmt->execute();
    $rsAlloc = $stmt->fetchall(PDO::FETCH_ASSOC);

    foreach ($rsAlloc as $row ) {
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

  $stmt->closeCursor();
  // Now get the leacve requests..
    $pdo = OpenDBLinkTeamWork();
// Set the statement to use
    $sql = "exec [dbo].[usp_GET_LeaveRequestsByAreaAndDate] ?,?,?";
    $stmt = $pdo->prepare($sql);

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

  if (isset($arrAlloc)) {
    return($arrAlloc);
  }
}

function GetAllocationsByDate($dteStartDate, $dteEndDate, $intAreaID) {

  // ##########################################################################################################################
  // ################### Function to get all duties allocated between 2 dates     #############################################
  // ################### AreaID, Start Date and End Date required                 #############################################
  // ##########################################################################################################################
//Open the Database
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
    //print_r($rsAlloc);exit();
    foreach ($rsAlloc as $row ) {
    $dteDutyDate = date("Y-m-d", strtotime($row['DutyDate']));
    $arrAlloc[$row['TeamworkID']]['Name'] = $row['Surname'].', '.$row['Forename'];
    $arrAlloc[$row['TeamworkID']]['Dates'][$dteDutyDate]['id'] = $row['ID'];
    $arrAlloc[$row['TeamworkID']]['Dates'][$dteDutyDate]['StartTime'] = $row['StartTime'];    
    $arrAlloc[$row['TeamworkID']]['Dates'][$dteDutyDate]['EndTime'] = $row['EndTime'];      
    $arrAlloc[$row['TeamworkID']]['Dates'][$dteDutyDate]['Duration'] = $row['Duration'];     
    $arrAlloc[$row['TeamworkID']]['Dates'][$dteDutyDate]['DutyName'] = $row['DutyName'];
    $arrAlloc[$row['TeamworkID']]['Dates'][$dteDutyDate]['AreaID'] = $row['AreaID'];    
    
    if (is_null($row['BackColour'])) {
      $arrAlloc[$row['TeamworkID']]['Dates'][$dteDutyDate]['BackColour'] = 'eeeeee';
    }
    else {
      $arrAlloc[$row['TeamworkID']]['Dates'][$dteDutyDate]['BackColour'] = $row['BackColour'];
    }
    if (is_null($row['ForeColour'])) {
      $arrAlloc[$row['TeamworkID']]['Dates'][$dteDutyDate]['ForeColour'] = '000000';
    }
    else {
      $arrAlloc[$row['TeamworkID']]['Dates'][$dteDutyDate]['ForeColour'] = $row['ForeColour'];
    }    
  }

  if (isset($arrAlloc)) {
    return($arrAlloc);
  }
}
function GetAllocationsEditStatusByStaffIDAndDates ($intStaffID, $dteStartDate, $dteEndDate) {
 //Open The Database
    $pdo = OpenDBLinkTeamWork();
// Set the statement to use
    $sql = "exec [dbo].[usp_GET_AllocationsEditStatusByStaffIDAndDates] ?,?,?";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(1, $intStaffID, PDO::PARAM_INT);
    $stmt->bindParam(2, $dteStartDate, PDO::PARAM_STR);
    $stmt->bindParam(3, $dteEndDate, PDO::PARAM_STR);
    $stmt->execute();
    $rsAlloc = $stmt->fetchall(PDO::FETCH_ASSOC);
    foreach ($rsAlloc as $row ) {
    $dteDutyDate = date("Y-m-d", strtotime($row['DutyDate']));
    $arrAlloc[$dteDutyDate]['Duty'] = $row['DutyName'];
    $arrAlloc[$dteDutyDate]['EditStatus'] = $row['EditStatus'];    
  }
  if (isset($arrAlloc)) {
    return ($arrAlloc);
  }
}

function SwapDutiesForPeriod ($intID1, $intID2) {

  $pdo = OpenDBLinkTeamWork();  
  $sql = "exec [dbo].[usp_UPD_AllocationsSwapDuties] ?,?";
  $stmt = $pdo->prepare($sql);                           // Open the database
  //$stmt = mssql_init('usp_UPD_AllocationsSwapDuties', $link);         // Set the statement to use
  // The parameters
  $stmt->bindParam(1, $intID1, PDO::PARAM_INT);
    $stmt->bindParam(2, $intID2, PDO::PARAM_INT);
  //mssql_bind($stmt, '@id1',    $intID1,     SQLINT4,     false,  false,  60); 
  //mssql_bind($stmt, '@id2',    $intID2,     SQLINT4,     false,  false,  60); 
  $stmt->execute();
    //Do it
  //$rsAlloc = mssql_execute($stmt);
}

function MarkAllocationAsDeleted ($intID) {
  $pdo = OpenDBLinkTeamWork(); 
  $sql = "exec [dbo].[usp_AllocationMarkDeleted] ?";
  $stmt = $pdo->prepare($sql);                            // Open the database
  //$stmt = mssql_init('usp_AllocationMarkDeleted', $link);         // Set the statement to use
  // The parameters
  $stmt->bindParam(1, $intID, PDO::PARAM_INT);
  //mssql_bind($stmt, '@id',    $intID,     SQLINT4,     false,  false,  60); 
    //Do it
    $stmt->execute();
  //mssql_execute($stmt);
}




function MoveDutyToUnallocated ($intID) {
  $link = OpenDBLinkTeamWork();                               // Open the database
  $stmt = mssql_init('usp_UPDINS_AllocationToUnallocated', $link);         // Set the statement to use
  // The parameters
  mssql_bind($stmt, '@id',    $intID,     SQLINT4,     false,  false,  60); 
    //Do it
  $rsAllocID = mssql_execute($stmt);
  $row = mssql_fetch_array($rsAllocID); 

  $intAllocID = $row['computed'];
  return ($intAllocID);
}

function GetAllocationByStaffIDAndDate ($intStaffID, $dteDutyDate) {

  //Open Database
    $pdo = OpenDBLinkTeamWork();
// Set the statement to use
    $sql = "exec [dbo].[usp_GET_AllocationByDateAndStaffID] ?,?";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(1, $intStaffID, PDO::PARAM_INT);
    $stmt->bindParam(2, $dteDutyDate, PDO::PARAM_STR);
    //Do it
    $stmt->execute();
     $rsAlloc = $stmt->fetch(PDO::FETCH_ASSOC);

  if (!empty($rsAlloc)) {
    $arrDuty['ID'] = $rsAlloc['ID'];
    $arrDuty['DutyName'] = $rsAlloc['DutyName'];
    $arrDuty['Duration'] = $rsAlloc['Duration'];
    $arrDuty['StartTime'] = $rsAlloc['StartTime'];
    $arrDuty['EndTime'] = $rsAlloc['EndTime'];
    $arrDuty['BackColour'] = $rsAlloc['BackColour'];
    $arrDuty['ForeColour'] = $rsAlloc['ForeColour'];
    $arrDuty['EditStatus'] = $rsAlloc['EditStatus'];
    $arrDuty['PersonComments'] = $rsAlloc['PersonComments'];
    $arrDuty['SicknessID'] = $rsAlloc['SicknessID'];
     

    return($arrDuty);  
  }
}

function GetAllocationByID ($intID) {

  //Open Database
  $pdo = OpenDBLinkTeamWork();
// Set the statement to use
  $sql = "exec [dbo].[usp_GET_AllocationByid] ?";
  $stmt = $pdo->prepare($sql);
  $stmt->bindParam(1, $intID, PDO::PARAM_INT);
  //Do it
  $stmt->execute();
   $rsAlloc = $stmt->fetch(PDO::FETCH_ASSOC);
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


function GetDutyHistory($intID) {
  $link = OpenDBLinkTeamWork();                               // Open the database
  $stmt = mssql_init('usp_GET_AllocationDutyHistory', $link);         // Set the statement to use
  // The parameters
  mssql_bind($stmt, '@id',    $intID,     SQLINT4,     false,  false,  60); 

    //Do it
  $rsHist = mssql_execute($stmt);
  
  $row = mssql_fetch_array($rsHist);
  
  $arrHist['DutyHistory'] = $row['DutyHistory'];
  $arrHist['StaffHistory'] = $row['StaffHistory']; 
  $arrHist['DutyName'] = $row['DutyName'];  
    
  return($arrHist);
}

function GetDutyComments($intID) {
  $link = OpenDBLinkTeamWork();                               // Open the database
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
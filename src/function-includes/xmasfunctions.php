<?php
// This function returns all the allocations berween the 2 weeks passed
function ReadStaffForXmas($intDepartmentID) {
  $query = "SELECT Surname + N', ' + Forename AS fullname, StaffNumber
            FROM  dbo.Staff
            WHERE (DepartmentID = $intDepartmentID)
            ORDER BY Surname + N', ' + Forename";


  $db = OpenDatabase();
  $rsstaff = sqlsrv_query($db, $query);
  while($row = sqlsrv_fetch_array($rsstaff)){
    $arrStaff[$row['StaffNumber']]['name'] = $row['fullname'];
  }
  return ($arrStaff);
}

function GetAdditionalChristmasPoints($year, $intDepartmentID, $arrStaff) {
  $db = OpenDatabase();
  $query = "SELECT        DescXmasPoints.StaffNumber, DescXmasPoints.points, DescXmasPoints.notes, Staff.DepartmentID
            FROM          DescXmasPoints 
            INNER JOIN    Staff ON DescXmasPoints.StaffNumber = Staff.StaffNumber
            WHERE         (DescXmasPoints.year = $year) 
            AND           (Staff.DepartmentID = $intDepartmentID)";

  $rsadditional = sqlsrv_query($db, $query);
  while($row = sqlsrv_fetch_array($rsadditional)){
    $staffnumber = $row['StaffNumber'];
    if (isset($arrStaff[$staffnumber])) {
      $arrStaff[$staffnumber]['additional'][$year]['points'] = $row['points'];
      $arrStaff[$staffnumber]['additional'][$year]['notes'] = htmlspecialchars($row['notes']);
    }
  }
  return ($arrStaff);
}

function GetLeaveChristmas($year, $intDepartmentID, $arrStaff) {

  $query = "SELECT        Leave.StaffNumber, CONVERT(DATETIME, Leave.StartingDate - 2, 102) AS StartingDate, CONVERT(DATETIME, Leave.EndingDate - 2, 102) AS EndingDate, 
                          Leave.CreatedDate, Staff.DepartmentID
            FROM          Leave 
            INNER JOIN    Staff ON Leave.StaffNumber = Staff.StaffNumber
            WHERE         (Staff.DepartmentID = $intDepartmentID) 
            AND           (CONVERT(DATETIME, Leave.StartingDate - 2, 102) >= CONVERT(DATETIME, '$year-12-24 00:00:00', 102)) 
            AND           (CONVERT(DATETIME,  Leave.EndingDate - 2, 102) <= CONVERT(DATETIME, '".($year + 1)."-01-01 00:00:00', 102))";



  $db = OpenDatabase();
  $rsleave = sqlsrv_query($db, $query);
  
  while($row = sqlsrv_fetch_array($rsleave)){
  
      $strStartDate = $row['StartingDate'] ->format("Y-m-d");
      $strLoopDate = $strStartDate;
      $strEndDate = $row['EndingDate'] ->format("Y-m-d");
      if (is_null($row['CreatedDate'])) {
        $strCreatedDate = '';
      }
      else {
        $strCreatedDate = $row['CreatedDate'] ->format("Y-m-d");
      }
      
      $sn = $row['StaffNumber'];
      //echo $strLoopDate;
      //echo $strEndDate;

      while (strtotime($strLoopDate) <= strtotime($strEndDate)) {
      //echo $strLoopDate.'<br>';

       if (isset($arrStaff[$sn]['dates'][$strLoopDate])) {
       
       
         if (strtotime("+ 7 days", strtotime($strCreatedDate)) > strtotime($strLoopDate)) {
           // Less than a week
           $arrStaff[$sn]['dates'][$strLoopDate]['duty'] = "Leave (Points)";
         }
         else {
           $arrStaff[$sn]['dates'][$strLoopDate]['duty'] = "Leave (No Points)";
           $arrStaff[$sn]['dates'][$strLoopDate]['duration'] = 0;
         }
         if ($strCreatedDate != '') {
           $arrStaff[$sn]['dates'][$strLoopDate]['comments'] = 'Created '. date("d/m/Y", strtotime($strCreatedDate));
         }
       }

      $strLoopDate = date ("Y-m-d", strtotime("+1 day", strtotime($strLoopDate)));
    }

  }

  return $arrStaff;
}
function SaveXmasPoints ($SchedulingTeamId, $arrText) {
  try{ 
        // Open the database
        $pdo = OpenDBLinkA7();
        // Delete the existing
          $strQuery = "DELETE FROM     XmasPoints 
          WHERE          (SchedulingTeamId = $SchedulingTeamId)";
          $stmt = $pdo->prepare($strQuery);
          $stmt->execute();

        $count = 1;
        if( !empty($arrText)){
            $strQueryinsert = "INSERT INTO XmasPoints(SchedulingTeamId, ScheduledPersonID, Points)
                          VALUES ";
            foreach ($arrText as $ScheduledPersonID => $intPoints) {
              if(count($arrText) != $count ){
                $strQueryinsert .= "($SchedulingTeamId, $ScheduledPersonID, $intPoints),";
              }else{
                $strQueryinsert .= "($SchedulingTeamId, $ScheduledPersonID, $intPoints)";
              }
              $count++;
            } 
        $stmt2 = $pdo->prepare($strQueryinsert);
        $stmt2->execute();
      }
    } catch (PDOException $e) {
        echo $e->getMessage();
    }
}  

function GetXmasPointsByDepartment($intDepartmentID) {
  $db = OpenDatabase();
  // Delete the existing
  
  $strQuery = "SELECT          XmasPointsByDepartment.ID, XmasPointsByDepartment.MonthDay, XmasPointsByDepartment.BasicPoints, XmasPointsByDepartment.Limit, 
                                XmasPointsByDepartmentLink.ID AS LinkID, XmasPointsByDepartmentLink.StartTime, XmasPointsByDepartmentLink.EndTime, XmasPointsByDepartmentLink.Points
               FROM            XmasPointsByDepartment 
               LEFT OUTER JOIN XmasPointsByDepartmentLink ON XmasPointsByDepartment.ID = XmasPointsByDepartmentLink.XmasPointsByDepartmentID
               WHERE           (XmasPointsByDepartment.DepartmentID = $intDepartmentID)
               ORDER BY        XmasPointsByDepartmentLink.StartTime";

  $rsPoints = sqlsrv_query($db, $strQuery);
  
  while($row = sqlsrv_fetch_array($rsPoints)){
    $arrPoints[$row['MonthDay']]['Basic'] = $row['BasicPoints'];
    $arrPoints[$row['MonthDay']]['Limit'] = $row['Limit'];
    if (!is_null($row['LinkID'])) {
      $arrPoints[$row['MonthDay']]['Times'][$row['LinkID']]['StartTime'] = $row['StartTime'];
      $arrPoints[$row['MonthDay']]['Times'][$row['LinkID']]['EndTime'] = $row['EndTime'];
      $arrPoints[$row['MonthDay']]['Times'][$row['LinkID']]['Points'] = $row['Points'];
    }
    
      
  }
  if (isset($arrPoints)) {
    return ($arrPoints);
  }
  
  
  
}

  
function GetXmasAmounts() {
$amounts = array(
  '24' => array (
    'basic' => 1,
    'limit' => 4,
    'times' => array (
      '1' => array (
        'start'  => 50460,   // 14:01
        'end'    => 61200,   // 17:00
        'amount' => 1
      ),
      '2' => array (
        'start'  => 61260,   // 17:01
        'end'    => 72000,   // 20:00
        'amount' => 1
      ),
      '3' => array (
        'start'  => 72060,   // 20:01
        'end'    => 79200,   // 22:00
        'amount' => 1
      ),
      '4' => array (
        'start'  => 79260,   // 22:01
        'end'    => 86400,   // 24:00
        'amount' => 1
      ),
      '5' => array (
        'start'  => 86460,   // 24:01
        'end'    => 97200,   // 27:00 (03:00)
        'amount' => 1
      ),
      '6' => array (
        'start'  => 97260,   // 27:01 (03:01)
        'end'    => 108000,  // 30:00 (06:00)
        'amount' => 1
      ),
      '7' => array (
        'start'  => 129660,   // 36:01 (12:01)
        'end'    => 136800,   // 38:00 (14:00)
        'amount' => 2
      ),
      '8' => array (
        'start'  => 151260,   // 42:01 (18:01)
        'end'    => 158400,   // 44:00 (20:00)
        'amount' => 2
      )

    )
  ),
  '25' => array (
    'basic' => 2,
    'limit' => 4,
    'times' => array (
      '1' => array (
        'start'  => 60,       // 00:01
        'end'    => 10800,    // 03:00
        'amount' => 1
      ),
      '2' => array (
        'start'  => 10860,    // 03:01
        'end'    => 21600,    // 06:00
        'amount' => 1
      ),
      '3' => array (
        'start'  => 43260,      // 12:01
        'end'    => 50400,      // 14:00
        'amount' => 2
      ),
      '4' => array (
        'start'  => 64860,      // 18:01
        'end'    => 72000,      // 20:00
        'amount' => 2
      ),
      '5' => array (
        'start'  => 86460,   // 24:01
        'end'    => 97200,   // 27:00 (03:00)
        'amount' => 1
      ),
      '6' => array (
        'start'  => 97260,   // 27:01 (03:01)
        'end'    => 108000,  // 30:00 (06:00)
        'amount' => 1
      ),
      '7' => array (
        'start'  => 129660,   // 36:01 (12:01)
        'end'    => 136800,   // 38:00 (14:00)
        'amount' => 2
      ),
      '8' => array (
        'start'  => 151260,   // 42:01 (18:01)
        'end'    => 158400,   // 44:00 (20:00)
        'amount' => 2
      )
    )
  ),
  '26' => array (
    'basic' => 2,
    'limit' => 4,
    'times' => array (
      '1' => array (
        'start'  => 60,       // 00:01
        'end'    => 10800,    // 03:00
        'amount' => 1
      ),
      '2' => array (
        'start'  => 10860,    // 03:01
        'end'    => 21600,    // 06:00
        'amount' => 1
      ),
      '3' => array (
        'start'  => 43260,      // 12:01
        'end'    => 50400,      // 14:00
        'amount' => 2
      ),
      '4' => array (
        'start'  => 64860,      // 18:01
        'end'    => 72000,      // 20:00
        'amount' => 2
      )
    )
  ),
  '27' => array (
    'basic' => 1,
    'limit' => 4
  ),
  '28' => array (
    'basic' => 1,
    'limit' => 4
  ),
  '29' => array (
    'basic' => 1,
    'limit' => 4
  ),
  '30' => array (
    'basic' => 1,
    'limit' => 4
  ),
  '31' => array (
    'basic' => 1,
    'limit' => 5,
    'times' => array (
      '1' => array (
        'start'  => 61260,   // 17:01
        'end'    => 68400,   // 19:00
        'amount' => 1
      ),
      '2' => array (
        'start'  => 68460,   // 19:01
        'end'    => 73800,   // 20:30',
        'amount' => 1
      ),
      '3' => array (
        'start'  => 73860,   // 20:31
        'end'    => 79200,   // 22:00
        'amount' => 1
      ),
      '4' => array (
        'start'  => 79260,   // 22:01
        'end'    => 82800,   // 23:00
        'amount' => 1
      ),
      '5' => array (
        'start'  => 82860,   // 23:01
        'end'    => 86400,   // 24:00
        'amount' => 1
      ),
      '6' => array (
        'start'  => 97260,   // 27:01 (03:01)
        'end'    => 108000,  // 30:00 (06:00)
        'amount' => 2
      ),
      '7' => array (
        'start'  => 108060,   // 30:01 (06:01)
        'end'    => 115200,   // 32:00 (08:00)
        'amount' => 2
      ),
      '8' => array (
        'start'  => 129660,   // 36:01 (12:01)
        'end'    => 136800,   // 38:00 (14:00)
        'amount' => 1
      ),
      '9' => array (
        'start'  => 151260,   // 42:01 (18:01)
        'end'    => 158400,   // 44:00 (20:00)
        'amount' => 1
      )
    )
  ),

  '01' => array (
    'basic' => 2,
    'limit' => 4,
    'times' => array (
      '1' => array (
        'start'  => 60,       // 00:01
        'end'    => 10800,    // 03:00
        'amount' => 2
      ),
      '2' => array (
        'start'  => 10860,    // 03:01
        'end'    => 21600,    // 06:00
        'amount' => 2
      ),
      '3' => array (
        'start'  => 21660,    // 06:01
        'end'    => 28800,    // 08:00
        'amount' => 2
      ),
      '4' => array (
        'start'  => 43260,      // 12:01
        'end'    => 50400,      // 14:00
        'amount' => 1
      ),
      '5' => array (
        'start'  => 64860,      // 18:01
        'end'    => 72000,      // 20:00
        'amount' => 1
      )
    )
  ),
);

return($amounts);
}


/*
  * @Description : Get XmasPoints By Scheduling Team.
  * @access : Public
  * @global : Not Applicable
  * @param  : $intUserId
  * @return : JSON Output
*/
function getXmasPointByTeam($teamID) {
      try{ 
      // Open the database
      $pdo = OpenDBLinkA7();
      // Set the statement to use
      $sql = "exec [dbo].[usp_get_XmasPointByTeam] ?";
      $stmt = $pdo->prepare($sql);
      // The parameters
      $stmt->bindParam(1, $teamID, PDO::PARAM_INT);
      $stmt->execute();
      $resultXmasPoint = $stmt->fetchAll(PDO::FETCH_ASSOC);
      $arrPoints = array();
      if (!empty($resultXmasPoint)) {
      foreach($resultXmasPoint as $row){
          $arrPoints[$row['MonthDay']]['Basic'] = $row['BasicPoints'];
          $arrPoints[$row['MonthDay']]['Limit'] = $row['Limit'];
          if (!is_null($row['LinkID'])) {
              $arrPoints[$row['MonthDay']]['Times'][$row['LinkID']]['StartTime'] = $row['StartTime'];
              $arrPoints[$row['MonthDay']]['Times'][$row['LinkID']]['EndTime'] = $row['EndTime'];
              $arrPoints[$row['MonthDay']]['Times'][$row['LinkID']]['Points'] = $row['Points'];
          }
      } 
      }
      return json_encode($arrPoints);
      } catch (PDOException $e) {
          echo $e->getMessage();
      }
      
}


/**
     * get scheduled team record of user
     *@param  $teamID
     * @return array
     */
    function getScheduleTeamsdetailsByID($teamID)
    {
        try{
            $pdo = OpenDBLinkA7();
            // Set the statement to use
            $sql = "exec [dbo].[usp_get_ScheduleTeamsdetails] ?";
            $stmt = $pdo->prepare($sql);
            // The parameters
            $stmt->bindParam(1, $teamID, PDO::PARAM_INT);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $resultjson = json_encode($result);
            return $resultjson;
        } catch (PDOException $e) {
          echo $e->getMessage();
      }
        
    }
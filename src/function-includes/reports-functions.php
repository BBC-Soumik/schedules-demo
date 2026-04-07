<?php

function GetCollatedSick($sdate, $edate, $scheduledPersonID = 0, $teamId = 0, $strSortcodeFilter = '') {
  $pdo = OpenDBLinkA7();
  $intStartWeek = bbcweeknumber($sdate);
  $intEndWeek = bbcweeknumber($edate);
  
  $intStartDay = getdayofweek($sdate);
  $intEndDay = getdayofweek($edate);
  
  // First get the worked days for everyone
  $intDutyCount = 0;
  $intStaffCount = 0;
  $squery = "exec [dbo].[usp_getSicknessCounts] ?, ?, ?, ?, ?, ?";
  $stmt = $pdo->prepare($squery);
  $stmt->bindParam(1, $teamId, PDO::PARAM_INT);
  $stmt->bindParam(2, $scheduledPersonID, PDO::PARAM_INT);
  $stmt->bindParam(3, $intStartWeek, PDO::PARAM_INT);
  $stmt->bindParam(4, $intEndWeek, PDO::PARAM_INT);
  $stmt->bindParam(5, $intStartDay, PDO::PARAM_INT);
  $stmt->bindParam(6, $intEndDay, PDO::PARAM_INT);
  $stmt->execute();
  $result = $stmt->fetchAll(PDO::FETCH_ASSOC); 
  foreach($result as $row){
    $sn =  $row['ScheduledPersonID']; 
    $arrSick[$sn]['workeddays'] = $row['CountWorkedDays'];
    $arrSick[$sn]['hidestats'] = $row['HideStats'];
    $arrSick[$sn]['LastOccurence'] = 0;
    
    if ($row['HideStats'] == 0) {
      $intDutyCount = $intDutyCount + $row['CountWorkedDays'];
      $intStaffCount = $intStaffCount + 1;
    }
  }                          
  if (!isset($arrSick)) {
    $arrSick[$scheduledPersonID]['workeddays'] = 0;
    $arrSick[$scheduledPersonID]['hidestats'] = 0;
    $arrSick[$scheduledPersonID]['LastOccurence'] = 0;  
  }                 
  $intTotalHoursSick = 0;
  $intDaysHoursSick = 0;

  $squery = "exec [dbo].[usp_getSicknessDetails] ?, ?, ?, ?, ?, ?";
  $stmt = $pdo->prepare($squery);
  $stmt->bindParam(1, $teamId, PDO::PARAM_INT);
  $stmt->bindParam(2, $scheduledPersonID, PDO::PARAM_INT);
  $stmt->bindParam(3, $intStartWeek, PDO::PARAM_INT);
  $stmt->bindParam(4, $intEndWeek, PDO::PARAM_INT);
  $stmt->bindParam(5, $intStartDay, PDO::PARAM_INT);
  $stmt->bindParam(6, $intEndDay, PDO::PARAM_INT);
  $stmt->execute();
  $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
  
  foreach($result as $row){
    $scheduledPersonID =  $row['ScheduledPersonID'];
    $intHideStats = $row['HideStats'];

    $arrSick[$scheduledPersonID]['hidestats'] = $intHideStats;
    $currdate = datefromweek($row['WeekNumber'], $row['iDay']);
    if (strtotime($currdate) >= strtotime($sdate) && strtotime($currdate) <= strtotime($edate)){
      $arrSick[$scheduledPersonID]['name'] = $row['FullName'];
      $arrSick[$scheduledPersonID]['SortCode'] = $row['SortCode'];
      $arrSick[$scheduledPersonID]['TeamName'] = $row['TeamName'];
      
      
      if (!isset($arrSick[$scheduledPersonID]['workeddays'])) {
        $arrSick[$scheduledPersonID]['workeddays'] = 0;      
      }
      $arrSick[$scheduledPersonID]['ManagerName'] = $row['ManagerName'];      
      $arrSick[$scheduledPersonID]['dates'][$currdate] = $row['Duration'];
      if ($intHideStats == 0) {
        $intTotalHoursSick =   $intTotalHoursSick  +  $row['Duration'] ;
        $intDaysHoursSick = $intDaysHoursSick + 1;
      }  
      if (isset($arrSick[$scheduledPersonID]['LastOccurence'])) {
        if (strtotime($currdate) > $arrSick[$scheduledPersonID]['LastOccurence']) {
          $arrSick[$scheduledPersonID]['LastOccurence'] = strtotime($currdate);
        }
      }
      else {
          $arrSick[$scheduledPersonID]['LastOccurence'] = strtotime($currdate);                
      }
      
    }
  }
  if (isset($arrSick)) {
    // Now collate it......
    foreach ($arrSick as $sn => $person) {
      if(isset($person['name']) && isset($person['workeddays'])) {
        $lastdate = $sdate;
        $arrcollated['Staff'][$sn]['name'] = $person['name'];
        $arrcollated['Staff'][$sn]['SortCode'] = $person['SortCode'];
        $arrcollated['Staff'][$sn]['TeamName'] = $person['TeamName'];
        $arrcollated['Staff'][$sn]['ManagerName'] = $person['ManagerName'];        
        $arrcollated['Staff'][$sn]['hidestats']  = $person['hidestats'];
        $arrcollated['Staff'][$sn]['workeddays'] = $person['workeddays'];
        $arrcollated['Staff'][$sn]['consec'] = 0;
        $arrcollated['Staff'][$sn]['LastOccurence'] = $person['LastOccurence'];        
        $intMaxConsec = 1;
        $arrcollated['Staff'][$sn]['maxconsec'] = 1;

        $arrdates = $person['dates'];
        foreach ($arrdates as $date => $duration) {
          if (strtotime($date) >= strtotime($sdate) && strtotime($date) <= strtotime($edate)){
            if (!isset($arrcollated['Staff'][$sn]['count'])) {
              $arrcollated['Staff'][$sn]['count'] = 1;
            }
            else {
              $arrcollated['Staff'][$sn]['count'] = $arrcollated['Staff'][$sn]['count'] + 1;
            }

            if (!isset($arrcollated['Staff'][$sn]['duration'])) {
              $arrcollated['Staff'][$sn]['duration'] = $duration;
            }
            else {
              $arrcollated['Staff'][$sn]['duration'] = $arrcollated['Staff'][$sn]['duration'] + $duration;
            }

            if (strtotime($date) != strtotime("+1 day", strtotime($lastdate))) {
              if (isset($arrcollated['Staff'][$sn]['consec'])) {
                $arrcollated['Staff'][$sn]['consec'] = $arrcollated['Staff'][$sn]['consec'] + 1;
              }
              else {
                $arrcollated['Staff'][$sn]['consec'] = 1;
              }
              if ($arrcollated['Staff'][$sn]['maxconsec'] < $intMaxConsec) {
                $arrcollated['Staff'][$sn]['maxconsec'] = $intMaxConsec;
              }
              $intMaxConsec = 1;
            }
            else {
              $intMaxConsec = $intMaxConsec + 1;
            }
            $lastdate = $date;
          }

        }
        if (isset($arrcollated['Staff'][$sn]['consec'])) {
          if ($arrcollated['Staff'][$sn]['consec'] == 0) {
            $arrcollated['Staff'][$sn]['consec'] = 1;
          }
        }
      }
    }
  }
  if (isset($arrcollated)) {
  
    $arrcollated['StaffCount'] = $intStaffCount;  
    $arrcollated['TotalDaysSick'] = $intDaysHoursSick;
    $arrcollated['TotalHoursSick'] = $intTotalHoursSick;
    $arrcollated['TotalDutyCount'] = $intDutyCount;
    
    return ($arrcollated);
  }
}


function ReadAllocationsIndividualForSick($strStartDate, $strEndDate, $SchedulingPersonID) {
  $db = OpenDatabase();
  $intStartWeek = bbcweeknumber($strStartDate);
  $intEndWeek = bbcweeknumber($strEndDate);
  
  //$intStartDay = getdayofweek($strStartDate);
  //$intEndDay = getdayofweek($strEndDate);

  $strQuery = "SELECT       DutyName, Duration, WeekNumber, iDay
               FROM         Allocations
               WHERE        (SchedulingPersonID = N'$SchedulingPersonID')
               AND          (DutyName LIKE N'%sick%') 
               AND          (WeekNumber >= $intStartWeek) 
               AND          (WeekNumber <= $intEndWeek)";

  $rsAllocations = sqlsrv_query($db, $strQuery);

  while($row = sqlsrv_fetch_array($rsAllocations)){
    $intCurrWeek = $row['WeekNumber'];
    $intCurrDay = $row['iDay'];
    $arrAllocations[$intCurrWeek][$intCurrDay]['Duty'] = $row['DutyName']; 
    $arrAllocations[$intCurrWeek][$intCurrDay]['Duration'] = $row['Duration']; 
  }
  if (isset($arrAllocations)) {
    return $arrAllocations;
  }
}




function CountStaffInDepartment ($intDepartmentID) {
  $strQuery = "exec [dbo].[Usp_CountStaffInTeam] ?";
  $pdo = OpenDBLinkA7();
  $stmt = $pdo->prepare($strQuery);
  $stmt->bindParam(1, $intDepartmentID, PDO::PARAM_INT);
  $stmt->execute();
  $result = $stmt->fetch(PDO::FETCH_ASSOC);
  return ($result['CountStaff']);
}

function CountStaffInDepartmentWithSkill ($intDepartmentID) {
  $strQuery = "SELECT        COUNT(DISTINCT StaffDetailsID) AS CountStaff
               FROM          ScheduledPeople 
			   INNER JOIN ScheduledPersonTeam_LINK ON ScheduledPersonTeam_LINK.ScheduledPersonID = ScheduledPeople.ScheduledPersonID
               INNER JOIN    skills_programmes_staff_link ON ScheduledPeople.StaffDetailsID = skills_programmes_staff_link.staff_id 
               INNER JOIN    skills_programmes ON skills_programmes_staff_link.programmes_id = skills_programmes.ID 
			   AND ScheduledPersonTeam_LINK.TeamID = skills_programmes.TeamID
               WHERE         (ScheduledPersonTeam_LINK.TeamID = ?) 
               AND (skills_programmes.TeamID = ?)";
  $pdo = OpenDBLinkA7();
  $stmt = $pdo->prepare($strQuery);
  $stmt->bindParam(1, $intDepartmentID, PDO::PARAM_INT);
  $stmt->bindParam(2, $intDepartmentID, PDO::PARAM_INT);
  $stmt->execute();
  $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
  return ($result[0]['CountStaff']);
}

function CountProgrammesInDepartment ($intDepartmentID) {
  $strQuery = "SELECT COUNT(programmename) AS CountProgs
            FROM  skills_programmes
            WHERE (TeamId = $intDepartmentID)";

  $db = OpenDatabase();
  $rscountprogs = sqlsrv_query($db, $strQuery);
  $row = sqlsrv_fetch_array($rscountprogs);

  return ($row['CountProgs']);

}
function CountDutiesInDepartment ($intDepartmentID, $intBST) {
  if ($intBST == 1) {
    $strQuery = "SELECT        COUNT(ID) AS CountDuties
              FROM          skills_duties
              WHERE         (BST = 1) 
              AND           (TeamId = $intDepartmentID)";
  }
  else {
    $strQuery = "SELECT        COUNT(ID) AS CountDuties
              FROM          skills_duties
              WHERE         (GMT = 1) 
              AND           (TeamId = $intDepartmentID)";   
  }          
  //echo $strQuery;
  $db = OpenDatabase();
  $rscountprogs = sqlsrv_query($db, $strQuery);
  $row = sqlsrv_fetch_array($rscountprogs);

  return ($row['CountDuties']);

}



function GetSkillsCountByDepartment($intDepartmentID) {
  $pdo = OpenDBLinkA7();
  $strQuery = "exec [dbo].[usp_GetSkillsCountByTeam] ?";
  $stmt = $pdo->prepare($strQuery);
  $stmt->bindParam(1, $intDepartmentID, PDO::PARAM_INT);
  $stmt->execute();
  $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
  foreach ($result as $row) {
    $arrStaff[$row['StaffNumber']]['name'] = $row['FullName'];
    if ($row['TeamID'] == $intDepartmentID) {
      $arrStaff[$row['StaffNumber']][$row['TeamID']] = $row['skillscount'];
    }
    else {
      $arrStaff[$row['StaffNumber']]['AdditionalDepartments'][$row['TeamID']] = $row['skillscount'].' ('.$row['DepartmentName'].')';  
    }
  }
  if (isset($arrStaff)) {
    return ($arrStaff);
  }
  
}

function GetSickHoursPeriod($sdate, $edate, $thisbase) {
  $intStartWeek = bbcweeknumber($sdate);
  $intEndWeek = bbcweeknumber($edate);
  $strQuery = "SELECT
        SUM(dbo.Allocations.Duration) AS HoursSick
FROM
        dbo.Allocations
INNER JOIN
        dbo.Staff
ON
        dbo.Allocations.StaffNumber  = dbo.Staff.StaffNumber
AND     dbo.Staff.AllocateInstanceID = dbo.Allocations.AllocateInstanceID
WHERE
        (
                dbo.Allocations.WeekNumber >= N'$intStartWeek')
AND     (
                dbo.Allocations.WeekNumber <= N'$intEndWeek')
AND     (
                dbo.Allocations.DutyName LIKE N'%sick%')
AND     (
                dbo.Staff.RadioBase = $thisbase)
AND     Staff.AllocateInstanceID = " . getCurrentInstanceId() . "
AND     (
                dbo.Staff.HideStats = 0)";

  $db = OpenDatabase();
  $rscounthours = sqlsrv_query($db, $strQuery);
  $row = sqlsrv_fetch_array($rscounthours);

  return ($row['HoursSick']);
}

function GetStaffAllowedOnAttachment($intDepartmentID) {
  $db = OpenDatabase();

    $query = "SELECT        Value3, Value4
              FROM          ReportsConfig
              WHERE         (Value1 = $intDepartmentID) AND (Value2 = $intDepartmentID)";


    $rsAttachments = sqlsrv_query($db, $query); 
    $row = sqlsrv_fetch_array($rsAttachments);
    if (is_null($row['Value3'])) {
      $arrAllowedAttachments[1] = 0;
    }
    else {
      $arrAllowedAttachments[1] = $row['Value3'];
    }
    if (is_null($row['Value4'])) {
      $arrAllowedAttachments[2] = 0;
    }
    else {
      $arrAllowedAttachments[2] = $row['Value4'];
    }    

  if (isset($arrAllowedAttachments)) {
    return ($arrAllowedAttachments);
  }
}
/*
#################### Dead Functions
function GetStaffOnAttachment($intDepartmentID, $strDate) {
  $db = OpenDatabase();
  $strDate = date("Y-m-15", strtotime($strDate));

  for ($i = 0; $i <12; $i++) {

    $query = "SELECT        COUNT(staff_status.ID) AS CountAttachees, staff_status.IsOnAttach, Staff.DepartmentID
              FROM          staff_status 
              INNER JOIN    Staff ON staff_status.Login = Staff.Login
              WHERE         (staff_status.AttachStartDate <= CONVERT(DATETIME, '$strDate 00:00:00', 102)) 
              AND           (staff_status.AttachEndDate >= CONVERT(DATETIME, '$strDate 00:00:00', 102))
              GROUP BY       staff_status.IsOnAttach, Staff.DepartmentID
              HAVING        (staff_status.IsOnAttach <> 0) AND (Staff.DepartmentID = $intDepartmentID)";

    $rsAttachments = sqlsrv_query($db, $query); 
    while ($row = sqlsrv_fetch_array($rsAttachments)) {
      $arrAttachments[$i][$row['IsOnAttach']]= $row['CountAttachees'];
    }

    $strDate = date("Y-m-d", strtotime("+1 month", strtotime($strDate)));
  }

  if (isset($arrAttachments)) {
    return ($arrAttachments);
  }
}

function GetStaffOnAttachmentByDate($intDepartmentID, $strDate) {
  $db = OpenDatabase();
  $strDate = date("Y-m-01", strtotime($strDate));
  $strEndDate = date('Y-m-d', strtotime($strDate. ' +1 month'));


    $query = "SELECT        Staff.Forename + N' ' + Staff.Surname AS FullName, Staff.Login, Staff.Designation, Staff.Email1, staff_status.AttachStartDate, staff_status.AttachEndDate, 
                            staff_status.IsOnAttach
              FROM          Staff 
              INNER JOIN    staff_status ON Staff.Login = staff_status.Login
              WHERE         (Staff.DepartmentID = $intDepartmentID) 
              AND           (staff_status.AttachEndDate >= CONVERT(DATETIME, '$strDate 00:00:00', 102)) 
              AND           (staff_status.AttachStartDate <= CONVERT(DATETIME, '$strEndDate 00:00:00', 102))
              ORDER BY      Staff.Surname, Staff.Forename";


    $rsAttachments = sqlsrv_query($db, $query); 
    while ($row = sqlsrv_fetch_array($rsAttachments)) {
      $arrAttachments[$row['IsOnAttach']][$row['Login']]['Name'] = $row['FullName'];
      $arrAttachments[$row['IsOnAttach']][$row['Login']]['StartDate'] = $row['AttachStartDate']->format('D jS F Y');
      $arrAttachments[$row['IsOnAttach']][$row['Login']]['EndDate'] = $row['AttachEndDate']->format('D jS F Y');      
    }


  if (isset($arrAttachments)) {
    return ($arrAttachments);
  }
}

*/
function GetStaffOnAttachment($intDepartmentID) {
  $db = OpenDatabase();
  $strSQL = "SELECT         Staff.Forename + ' ' + Staff.Surname as FullName, Staff.DepartmentID, Staff.Login, ISNULL(staff_status.IsOnAttach, 0) AS IsOnAttach, staff_status.AttachStartDate, 
                           staff_status.AttachEndDate
             FROM          Staff 
             INNER JOIN    staff_status ON Staff.Login = staff_status.Login
             WHERE         (Staff.DepartmentID = $intDepartmentID) 
             AND           (NOT (staff_status.AttachStartDate IS NULL)) 
             AND           (NOT (staff_status.AttachEndDate IS NULL)) 
             AND           (ISNULL(staff_status.IsOnAttach, 0) <> 0)
             ORDER BY       Staff.Surname, Staff.Forename";
  $rsAttachments = sqlsrv_query($db, $strSQL); 
  while ($row = sqlsrv_fetch_array($rsAttachments)) {
    $arrAttachments[$row['IsOnAttach']][$row['Login']]['FullName'] = $row['FullName'];
    $strStartDate = $row['AttachStartDate']->format('Y-m-d');
    $strEndDate = $row['AttachEndDate']->format('Y-m-d');
    
    
    $arrAttachments[$row['IsOnAttach']][$row['Login']]['StartDate'] = strtotime($strStartDate);
    $arrAttachments[$row['IsOnAttach']][$row['Login']]['EndDate'] = strtotime($strEndDate);
          
  }


  if (isset($arrAttachments)) {
    return ($arrAttachments);
  }
  
}
  
  
function GetAllocationsForExtras ($intTeamId, $intStartWeek, $intEndWeek, $strSortcodeFilter) {
  $pdo = OpenDBLinkA7();
  $strSQL = "SELECT         WeekNumber, iDay, SUM(CASE WHEN NOT (StartTime IS NULL) AND NOT (StaffNumber IS NULL) THEN 1 ELSE 0 END) AS WorkingCount, 
                            SUM(CASE WHEN NOT (StartTime IS NULL) AND NOT (StaffNumber IS NULL) THEN Duration ELSE 0 END) AS WorkingDuration,
                            SUM(CASE WHEN DutyName LIKE N'[a-z]%9%' AND NOT (StaffNumber IS NULL) THEN 1 ELSE 0 END) AS TrainingCount, 
                            SUM(CASE WHEN DutyName LIKE N'[a-z]%9%' AND NOT (StaffNumber IS NULL) THEN Duration ELSE 0 END) AS TrainingDuration,
                                                         
                            SUM(CASE WHEN DutyName LIKE N'[a-z][0-7]%' AND NOT (StaffNumber IS NULL) THEN 1 ELSE 0 END) AS MasterCount, 
                            SUM(CASE WHEN DutyName LIKE N'[a-z][0-7]%' AND NOT (StaffNumber IS NULL) THEN Duration ELSE 0 END) AS MasterDuration
             FROM           Allocations
             WHERE          (schedulingTeamId = ?)";
             if ($strSortcodeFilter != '') {           
               $strSQL.= " AND (REPLACE(DutyName, ' ', '') LIKE N'%|$strSortcodeFilter%')";
             }             
             
  $strSQL.= " GROUP BY       WeekNumber, iDay
              HAVING         (WeekNumber >= ?) 
              AND            (WeekNumber <= ?)     
              ORDER BY       WeekNumber, iDay";
  $stmt = $pdo->prepare($strSQL);
  $stmt->bindParam(1, $intTeamId, PDO::PARAM_INT);
  $stmt->bindParam(2, $intStartWeek, PDO::PARAM_INT);
  $stmt->bindParam(3, $intEndWeek, PDO::PARAM_INT);
  $stmt->execute();
  $result = $stmt->fetchAll(PDO::FETCH_ASSOC); 
  foreach($result as $row)
  {
    $arrAllocations[$row['WeekNumber']]['Days'][$row['iDay']]['WorkingCount'] = $row['WorkingCount'];  
    $arrAllocations[$row['WeekNumber']]['Days'][$row['iDay']]['WorkingDuration'] = $row['WorkingDuration'] - $row['WorkingCount'];     
    $arrAllocations[$row['WeekNumber']]['Days'][$row['iDay']]['TrainingCount'] = $row['TrainingCount'];  
    $arrAllocations[$row['WeekNumber']]['Days'][$row['iDay']]['TrainingDuration'] = $row['TrainingDuration'] - $row['TrainingCount'];    
    $arrAllocations[$row['WeekNumber']]['Days'][$row['iDay']]['MasterCount'] = $row['MasterCount'];      
    $arrAllocations[$row['WeekNumber']]['Days'][$row['iDay']]['MasterDuration'] = $row['MasterDuration'] - $row['MasterCount'];      
    
    if (isset($arrAllocations[$row['WeekNumber']]['Totals']['WorkingCount'])) {
      $arrAllocations[$row['WeekNumber']]['Totals']['WorkingCount'] = $arrAllocations[$row['WeekNumber']]['Totals']['WorkingCount'] + $row['WorkingCount']; 
    }
    else {
      $arrAllocations[$row['WeekNumber']]['Totals']['WorkingCount'] = $row['WorkingCount']; 
    }

    if (isset($arrAllocations[$row['WeekNumber']]['Totals']['WorkingDuration'])) {
      $arrAllocations[$row['WeekNumber']]['Totals']['WorkingDuration'] = $arrAllocations[$row['WeekNumber']]['Totals']['WorkingDuration'] + $row['WorkingDuration']; 
    }
    else {
      $arrAllocations[$row['WeekNumber']]['Totals']['WorkingDuration'] = $row['WorkingDuration']; 
    }

    if (isset($arrAllocations[$row['WeekNumber']]['Totals']['TrainingCount'])) {
      $arrAllocations[$row['WeekNumber']]['Totals']['TrainingCount'] = $arrAllocations[$row['WeekNumber']]['Totals']['TrainingCount'] + $row['TrainingCount']; 
    }
    else {
      $arrAllocations[$row['WeekNumber']]['Totals']['TrainingCount'] = $row['TrainingCount']; 
    }

    if (isset($arrAllocations[$row['WeekNumber']]['Totals']['TrainingDuration'])) {
      $arrAllocations[$row['WeekNumber']]['Totals']['TrainingDuration'] = $arrAllocations[$row['WeekNumber']]['Totals']['TrainingDuration'] + $row['TrainingDuration']; 
    }
    else {
      $arrAllocations[$row['WeekNumber']]['Totals']['TrainingDuration'] = $row['TrainingDuration']; 
    }
    
    if (isset($arrAllocations[$row['WeekNumber']]['Totals']['MasterCount'])) {
      $arrAllocations[$row['WeekNumber']]['Totals']['MasterCount'] = $arrAllocations[$row['WeekNumber']]['Totals']['MasterCount'] + $row['MasterCount']; 
    }
    else {
      $arrAllocations[$row['WeekNumber']]['Totals']['MasterCount'] = $row['MasterCount']; 
    }

    if (isset($arrAllocations[$row['WeekNumber']]['Totals']['MasterDuration'])) {
      $arrAllocations[$row['WeekNumber']]['Totals']['MasterDuration'] = $arrAllocations[$row['WeekNumber']]['Totals']['MasterDuration'] + $row['MasterDuration']; 
    }
    else {
      $arrAllocations[$row['WeekNumber']]['Totals']['MasterDuration'] = $row['MasterDuration']; 
    }
  }
  if (isset($arrAllocations)) {
    return($arrAllocations);
  }
}  

function ReadStaffForReports ($teamId, $intIsAdmin = 1)
{
  $pdo = OpenDBLinkA7();  
  $strSQL = "exec ReadStaffForReports ?";
  $stmt = $pdo->prepare($strSQL);
  $stmt->bindParam(1, $teamId, PDO::PARAM_INT);
  $stmt->execute();
  $result = $stmt->fetchAll(PDO::FETCH_ASSOC); 
  foreach($result as $row){
    $arrStaff[$row['StaffNumber']]['Name'] = $row['FullName'];
    $arrStaff[$row['StaffNumber']]['SortCode'] = $row['SortCode'];
    $arrStaff[$row['StaffNumber']]['SortCodeExpanded'] = $row['SortCode'];
    $arrStaff[$row['StaffNumber']]['Login'] = $row['Login'];
    $arrStaff[$row['StaffNumber']]['Designation'] = $row['Designation'];
    $arrStaff[$row['StaffNumber']]['HidePerson'] = $row['HidePerson'];
    $arrStaff[$row['StaffNumber']]['EFT'] = $row['EFT'];
    $arrStaff[$row['StaffNumber']]['Team'] = $row['TeamDescription'];
    $arrStaff[$row['StaffNumber']]['Manager'] = $row['Manager'];
    $arrStaff[$row['StaffNumber']]['Scheduler'] = $row['Scheduler'];
    $arrStaff[$row['StaffNumber']]['HideStaffList'] = $row['HideStaffList'];   
    $arrStaff[$row['StaffNumber']]['ContractType'] = $row['ContractType'];
  }
  
  if (isset($arrStaff)) {
    return($arrStaff);
  }
}


function GetSkillsCountByYear ($intDepartment) {
  $db = OpenDatabase();
  // Get the number of GMT/BST days
  $intLastYear = strtotime("-1 year", time());
  $strStartDate = date("Y-m-d", $intLastYear);
  $strEndDate = date("Y-m-d");

  while (strtotime($strStartDate) < strtotime($strEndDate)) {
    $intDotw = getdayofweek($strStartDate); 
    if (isset($arrBSTGMTCount[date("I", strtotime($strStartDate))][$intDotw])) {
      $arrBSTGMTCount[date("I", strtotime($strStartDate))][$intDotw]++;
    }
    else {
      $arrBSTGMTCount[date("I", strtotime($strStartDate))][$intDotw] = 1;
    }
    $strStartDate = date ("Y-m-d", strtotime("+1 day", strtotime($strStartDate)));
	}
  $arrBreaks = GetBreaksByType();



  $strSQL = "SELECT        skills_duties_days.dotw, COUNT(skills_duties.DurationWith) AS CountDuties, skills_duties.DurationWith
                    FROM          skills_duties 
                    INNER JOIN    skills_duties_days ON skills_duties.ID = skills_duties_days.duty_id
                    WHERE         (skills_duties.DepartmentID = $intDepartment) AND (skills_duties.GMT = 1)
                    GROUP BY      skills_duties_days.dotw, skills_duties.DurationWith";

  $rsGMTSkills = sqlsrv_query($db, $strSQL); 
  
  $intGMTDutyCount = 0;
  $intBSTDutyCount = 0;
  
  while ($row = sqlsrv_fetch_array($rsGMTSkills)) {
    $arrSkills['Durations'][$row['DurationWith'] * 100] = 0;
    $arrSkills['GMT'][$row['dotw']][$row['DurationWith'] * 100] = $row['CountDuties'];
    $intGMTDutyCount = $intGMTDutyCount + $row['CountDuties'];
  }
  
  $strSQL = "SELECT        skills_duties_days.dotw, COUNT(skills_duties.DurationWith) AS CountDuties, skills_duties.DurationWith
                    FROM          skills_duties 
                    INNER JOIN    skills_duties_days ON skills_duties.ID = skills_duties_days.duty_id
                    WHERE         (skills_duties.DepartmentID = $intDepartment) AND (skills_duties.BST = 1)
                    GROUP BY      skills_duties_days.dotw, skills_duties.DurationWith";

  $rsGMTSkills = sqlsrv_query($db, $strSQL); 
  while ($row = sqlsrv_fetch_array($rsGMTSkills)) {
    $arrSkills['Durations'][$row['DurationWith'] * 100] = 0;
    $arrSkills['BST'][$row['dotw']][$row['DurationWith'] * 100] = $row['CountDuties'];
    $intBSTDutyCount = $intBSTDutyCount + $row['CountDuties'];
    
  }
  if (isset($arrSkills)) {   
    // Update the array with the hours to debit for meals
    foreach ($arrSkills['Durations'] as $intCurrDur => $intValue) {
      $intMealTime = GetMealTime($intCurrDur, $strStartDate, $intDepartment, $arrBreaks);
      $arrSkills['Durations'][$intCurrDur] = $intMealTime;  
    }
  
    $arrSkills['DutyCount'][0] = $intGMTDutyCount;
    $arrSkills['DutyCount'][1] = $intBSTDutyCount;
  }
  
  // Loop though the skills and multiply by the days.....
  $GlobalTotalHours = 0; 
  if (isset($arrSkills['GMT'])) { 
    foreach ($arrSkills['GMT'] as $intDOTW => $arrSkill) {
     //The number of occurances of this day
     $intCountDays = $arrBSTGMTCount[0][$intDOTW];
     
       foreach ($arrSkill as $intDurTimesTen => $intCountDuties) {
         //The Meal Break times to subtract
         $intDurWithMeals = ($intDurTimesTen / 100) * $intCountDuties * $arrBSTGMTCount[0][$intDOTW];
         $intMeals =  $arrSkills['Durations'][$intDurTimesTen] * $intCountDuties * $arrBSTGMTCount[0][$intDOTW];
         //echo $intDurTimesTen.' '.$intDurWithMeals.' '.$intMeals.'<br>';
         $GlobalTotalHours = $GlobalTotalHours + $intDurWithMeals - $intMeals;
      }
    }
  }
  if (isset($arrSkills['BST'])) {   
   foreach ($arrSkills['BST'] as $intDOTW => $arrSkill) {
     //The number of occurances of this day
     $intCountDays = $arrBSTGMTCount[1][$intDOTW];
     foreach ($arrSkill as $intDurTimesTen => $intCountDuties) {
       $GlobalTotalHours = $GlobalTotalHours + (($intDurTimesTen / 100) * $intCountDuties * $arrBSTGMTCount[1][$intDOTW]);
     }
    }
  }

//echo '<pre>';
//print_r($arrSkills);
  
//print_r($arrBreaks);
if (isset($arrSkills['DutyCount'])) {
$intDutyCount = $arrSkills['DutyCount'];
}  
else {
$intDutyCount = 0;
}
 return array($GlobalTotalHours,$intDutyCount); 
}

function ReadMasterDuties($intDepartmentID, $intStartWeekNumber, $intEndWeekNumber) {
  global $intNightStartMins;
  $pdo = OpenDBLinkA7();
  $intCountWeekNumber = $intStartWeekNumber;
  while ($intCountWeekNumber <= $intEndWeekNumber) {
    $arrWeeks[$intCountWeekNumber] = spinweek($intCountWeekNumber);
    $intCountWeekNumber = addweeks($intCountWeekNumber, 1);
  }
	$strSQL = "exec [dbo].[usp_ReadMasterDuties] ?, ?, ?";
	$stmt = $pdo->prepare($strSQL);
	$stmt->bindParam(1, $intDepartmentID, PDO::PARAM_INT);
	$stmt->bindParam(2, $intStartWeekNumber, PDO::PARAM_INT);
	$stmt->bindParam(3, $intEndWeekNumber, PDO::PARAM_INT);
	$stmt->execute();
	$result = $stmt->fetchAll(PDO::FETCH_ASSOC);
	
	///////////////////////////Fetch night code rate starts//////////////////////////////////////
	$strSQL1 = "SELECT  top 1 * FROM NightPay ORDER BY  EffectiveFrom";
	$stmt1 = $pdo->prepare($strSQL1);
	$stmt1->execute();
	$nightRateArr = $stmt1->fetch(PDO::FETCH_ASSOC);
	///////////////////////////Fetch night code rate ends//////////////////////////////////////
	
  foreach($result as $row) {
    foreach ($arrWeeks as $intCurrWeek => $strCurrWeek) {
      $intDoIt = 0;
      for ($iDay = 0; $iDay <=6; $iDay++) {
        if ($row[$iDay] != 0) {
          $intDoIt = 1;
        }
      }
      
      if ($intStartWeekNumber <= $row['WeekNumber'] && $intEndWeekNumber >= $row['WeekNumber'] && $intDoIt == 1) {
        // Do it....
        // Only if one day isn't zero
        $arrMasterDuties['Weeks'][$intCurrWeek][$row['AllocMasterDutyID']]['DutyName'] = trim($row['DutyName']);
        $arrMasterDuties['Weeks'][$intCurrWeek][$row['AllocMasterDutyID']]['DutyDesc'] = trim($row['TeamDesc']);    
        $arrMasterDuties['Weeks'][$intCurrWeek][$row['AllocMasterDutyID']]['BaseName'] = trim($row['BaseName']);
		if($row["EndTime"] > 86400)
		{
			$row["EndTime"] = $row["EndTime"] - 86400;
		}
		$startTimeHr	=	intval($row["StartTime"]/ 3600);
		$startTimeMin	=	intval(($row["StartTime"] % 3600) / 60);
		$endTimeHr		=	intval($row["EndTime"]/ 3600);
		$endTimeMin		=	intval(($row["EndTime"] % 3600) / 60);
		$startTimeHr    = 	(strlen($startTimeHr) == 2) ? $startTimeHr : '0'.$startTimeHr;
		$startTimeMin   = 	(strlen($startTimeMin) == 2) ? $startTimeMin : '0'.$startTimeMin;
		$endTimeHr	    = 	(strlen($endTimeHr) == 2) ? $endTimeHr : '0'.$endTimeHr;
		$endTimeMin	    = 	(strlen($endTimeMin) == 2) ? $endTimeMin : '0'.$endTimeMin;
        $arrMasterDuties['Weeks'][$intCurrWeek][$row['AllocMasterDutyID']]['StartMinutes'] = $startTimeHr.':'.$startTimeMin;
        $arrMasterDuties['Weeks'][$intCurrWeek][$row['AllocMasterDutyID']]['EndMinutes'] = $endTimeHr.':'.$endTimeMin;
        
        if (($row['StartTime'] >= 68400) || ($row['StartTime'] <= 10800)) {
          $arrMasterDuties['Weeks'][$intCurrWeek][$row['AllocMasterDutyID']]['isNight'] = 1;        
        }
        else {
          $arrMasterDuties['Weeks'][$intCurrWeek][$row['AllocMasterDutyID']]['isNight'] = 0; 
        }        
			$intDuration = $row['DutyDuration'];   
        $arrMasterDuties['Weeks'][$intCurrWeek][$row['AllocMasterDutyID']]['DutyDuration'] = number_format(($intDuration / 3600), 2, '.', '');

        $intMealBreak = $row['BreakTime'];
        $arrMasterDuties['Weeks'][$intCurrWeek][$row['AllocMasterDutyID']]['DutyDurationLessMeal'] =  number_format(($intDuration - $intMealBreak) / 3600, 2, '.', '');
        // Loop throught the days
		$arrMasterDuties['Weeks'][$intCurrWeek][$row['AllocMasterDutyID']]['WeekCount'] = 0;
        for ($iDay = 0; $iDay <=6; $iDay++) {
          if (isset($arrMasterDuties['Weeks'][$intCurrWeek][$row['AllocMasterDutyID']]['WeekCount'])) {
            $arrMasterDuties['Weeks'][$intCurrWeek][$row['AllocMasterDutyID']]['WeekCount'] = $arrMasterDuties['Weeks'][$intCurrWeek][$row['AllocMasterDutyID']]['WeekCount'] + $row[$iDay];
          } 
          else {
            $arrMasterDuties['Weeks'][$intCurrWeek][$row['AllocMasterDutyID']]['WeekCount'] = $row[$iDay];
          }    

          if (isset($arrMasterDuties['Weeks'][$intCurrWeek][$row['AllocMasterDutyID']]['WeekHours'])) {
            $arrMasterDuties['Weeks'][$intCurrWeek][$row['AllocMasterDutyID']]['WeekHours'] = $arrMasterDuties['Weeks'][$intCurrWeek][$row['AllocMasterDutyID']]['WeekHours'] + ($intDuration - $intMealBreak) * $row[$iDay];
          } 
          else {
            $arrMasterDuties['Weeks'][$intCurrWeek][$row['AllocMasterDutyID']]['WeekHours'] = ($intDuration - $intMealBreak) * $row[$iDay];
          } 
               
			$nightCostHigh = 0;
			$nightCostLow = 0;
			if(($row["StartTime"] + $row["EndTime"]) > 0)
			{
				if($row["StartTime"] <= $row["EndTime"])
				{
					//logic for same day duty
					//21600 = 06:00 AM, 14400 = 04:00 AM
					if(($row["EndTime"] >= 21600) && ($row["StartTime"] <= 14400))
					{
						$nightCostHigh	=	(2 * $nightRateArr['HighNight']) + (((14400 - $row["StartTime"]) / 3600) * $nightRateArr['LowNight']);
					}
					if(($row["EndTime"] >= 21600) && ($row["StartTime"] > 14400) && ($row["StartTime"] <= 21600))
					{
						$nightCostHigh	=	((21600 - $row["StartTime"]) / 3600) * $nightRateArr['HighNight'];
					}
					if(($row["EndTime"] < 21600) && ($row["StartTime"] > 14400))
					{
						$nightCostHigh	=	(($row["EndTime"] - $row["StartTime"]) / 3600) * $nightRateArr['HighNight'];
					}
					if(($row["EndTime"] < 21600) && ($row["StartTime"] <= 14400) && ($row["EndTime"] > 14400))
					{
						$nightCostHigh	=	(($row["EndTime"] - 14400) / 3600) * $nightRateArr['HighNight'];
					}
					if(($row["EndTime"] >= 14400) && ($row["StartTime"] == 0))
					{
						$nightCostLow	=	4 * $nightRateArr['LowNight'];
					}
					if(($row["EndTime"] < 14400) && ($row["StartTime"] == 0))
					{
						$nightCostLow	=	(($row["EndTime"] - $row["StartTime"]) / 3600) * $nightRateArr['LowNight'];
					}
					if(($row["EndTime"] >= 14400) && ($row["StartTime"] > 0) && ($row["EndTime"] <= 21600))
					{
						$nightCostLow	=	((14400 - $row["StartTime"]) / 3600) * $nightRateArr['LowNight'];
					}
					if(($row["EndTime"] <= 14400) && ($row["StartTime"] > 0) && ($row["StartTime"] < $row["EndTime"]))
					{
						$nightCostLow	=	(($row["EndTime"] - $row["StartTime"]) / 3600) * $nightRateArr['LowNight'];
					}
					$arrMasterDuties['Weeks'][$intCurrWeek][$row['AllocMasterDutyID']]['NightCostLow'] = abs($nightCostLow);
					$arrMasterDuties['Weeks'][$intCurrWeek][$row['AllocMasterDutyID']]['NightCostHigh'] = abs($nightCostHigh);
				}else
				{//logic for mid-night duty
					if($row["EndTime"] >= 21600)
					{
						$nightCostHigh	=	2 * $nightRateArr['HighNight'];
					}
					if(($row["EndTime"] < 21600) && ($row["EndTime"] >= 14400))
					{
						$nightCostHigh	=	(($row["EndTime"] - 14400) / 3600) * $nightRateArr['HighNight'];
					}
					if($row["EndTime"] >= 14400)
					{
						$nightCostLow	=	4 * $nightRateArr['LowNight'];
					}
					if($row["EndTime"] < 14400)
					{
						$nightCostLow	=	(($row["EndTime"]) / 3600) * $nightRateArr['LowNight'];
					}
					$arrMasterDuties['Weeks'][$intCurrWeek][$row['AllocMasterDutyID']]['NightCostLow'] = abs($nightCostLow);
					$arrMasterDuties['Weeks'][$intCurrWeek][$row['AllocMasterDutyID']]['NightCostHigh'] = abs($nightCostHigh);
				}
			}
          $intIsLNEMT = GetLNEMT($row['StartMinutes'], $row['EndMinutes']);
          $arrMasterDuties['Weeks'][$intCurrWeek][$row['AllocMasterDutyID']]['LNEMT'] = $intIsLNEMT;
          
          
           
          $arrMasterDuties['Weeks'][$intCurrWeek][$row['AllocMasterDutyID']][$iDay] = $row[$iDay];
        }
      }
    }
  }
  if (isset($arrMasterDuties)) {
    return ($arrMasterDuties);
  }

}

function ReadAllMasterDuties($intDepartmentID) {

  $pdo = OpenDBLinkA7();
  
  if (isset($_SESSION["allocations"]["WeekNumber"])) {
    // Is the session set?
    $intWeekNumber = $_SESSION["allocations"]["WeekNumber"];    
  }
  else {
    $intWeekNumber = bbcweeknumber(date("Y-m-d"));  
  }
$strSQL = "exec [dbo].[usp_GETAllMasterDuties] ?, ?";
  $stmt = $pdo->prepare($strSQL);
  $stmt->bindParam(1, $intDepartmentID, PDO::PARAM_INT);
  $stmt->bindParam(2, $intWeekNumber, PDO::PARAM_STR);
  $stmt->execute();
  $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
  foreach($result as $row) {
    $intID = $row['AllocMasterDutyID'];
    $arrMasterDuties[$intID]['DutyName'] = trim($row['DutyName']);
    $arrMasterDuties[$intID]['DutyDesc'] = trim($row['TeamDesc']);    
    $arrMasterDuties[$intID]['BaseName'] = trim($row['BaseName']);
    $arrMasterDuties[$intID]['StartWeek'] = $row['StartWeek'];    
    $arrMasterDuties[$intID]['EndWeek'] = $row['EndWeek'];     
    for ($iDay = 0; $iDay <=6; $iDay++) {
      $arrMasterDuties[$intID][$iDay] = $row[$iDay];           
   }    
   $startTimeHr	=	intval($row["StartTime"]/ 3600);
	$startTimeMin	=	intval(($row["StartTime"] % 3600) / 60);
	$endTimeHr		=	intval($row["EndTime"]/ 3600);
	$endTimeMin		=	intval(($row["EndTime"] % 3600) / 60);
	$startTimeHr    = 	(strlen($startTimeHr) == 2) ? $startTimeHr : '0'.$startTimeHr;
	$startTimeMin   = 	(strlen($startTimeMin) == 2) ? $startTimeMin : '0'.$startTimeMin;
	$endTimeHr	    = 	(strlen($endTimeHr) == 2) ? $endTimeHr : '0'.$endTimeHr;
	$endTimeMin	    = 	(strlen($endTimeMin) == 2) ? $endTimeMin : '0'.$endTimeMin;
   $arrMasterDuties[$intID]['StartTime'] = $startTimeHr.':'.$startTimeMin; 
   $arrMasterDuties[$intID]['EndTime'] = $endTimeHr.':'.$endTimeMin;                                
   $arrMasterDuties[$intID]['IsHidden'] = $row['isHidden'];    
   
    
  }
  if (isset($arrMasterDuties)) {
    return ($arrMasterDuties);
  }

}
function GetGlobalSick ($intStartWeek, $intEndWeek) {
  $pdo= OpenDBLinkA7();
  $loggedInUserTeamDetails = getTeamsAndShowReportFlag();
  $sessUserId = isset($_SESSION['user']['UserID']) && !empty($_SESSION['user']['UserID']) ? $_SESSION['user']['UserID'] : $_COOKIE['editWeeklyUserId'];
  $teamId = [];
  foreach($loggedInUserTeamDetails as $data) {
    $teamId[] = $data['schedulingTeamId'];
  } 
  $strSQL = "SELECT COUNT(DutyName) AS CountSickDays, SchedulingTeamId DepartmentID, WeekNumber, SUM(Duration) AS HourSum FROM Allocations
  JOIN UserTeamRole_LINK UL ON UL.TeamID = Allocations.SchedulingTeamId 
	JOIN REF_Roles RR ON UL.RoleID = RR.RoleID 
  WHERE UL.UserID = ? AND UL.EndDate > GETDATE() AND RR.RoleName IN ('Advanced Reports','Basic Reports') AND (WeekNumber >= ?) AND (WeekNumber <= ?) AND (DutyName LIKE N'%sick%') AND SchedulingTeamId IN (" . implode(',', $teamId) . ") GROUP BY SchedulingTeamId, WeekNumber ORDER BY WeekNumber";
  $intTotalCount = 0;
  $intTotalHours = 0;
  $stmt = $pdo->prepare($strSQL);
  $stmt->bindParam(1,$sessUserId, PDO::PARAM_INT);
  $stmt->bindParam(2,$intStartWeek, PDO::PARAM_INT);
  $stmt->bindParam(3,$intEndWeek, PDO::PARAM_INT);
  $stmt->execute();
  $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
  foreach($result as $row){
    $arrSick['Weeks'][$row['DepartmentID']][$row['WeekNumber']]['Count'] = $row['CountSickDays'];    
    $arrSick['Weeks'][$row['DepartmentID']][$row['WeekNumber']]['Hours'] = $row['HourSum']; 
    $intTotalCount = $intTotalCount + $row['CountSickDays'];
    $intTotalHours = $intTotalHours + $row['HourSum'];
    if (isset($arrSick['Totals']['Weeks'][$row['WeekNumber']]['Count'])) {
      $arrSick['Totals']['Weeks'][$row['WeekNumber']]['Count'] = $arrSick['Totals']['Weeks'][$row['WeekNumber']]['Count'] + $row['CountSickDays'];
    }
    else {
      $arrSick['Totals']['Weeks'][$row['WeekNumber']]['Count'] = $row['CountSickDays'];
    }
    if (isset($arrSick['Totals']['Weeks'][$row['WeekNumber']]['Hours'])) {
      $arrSick['Totals']['Weeks'][$row['WeekNumber']]['Hours'] = $arrSick['Totals']['Weeks'][$row['WeekNumber']]['Hours'] + $row['HourSum'];
    }
    else {
      $arrSick['Totals']['Weeks'][$row['WeekNumber']]['Hours'] = $row['HourSum'];
    }        
  }
  
  $arrSick['Totals']['Count'] = $intTotalCount;
  $arrSick['Totals']['Hours'] = $intTotalHours;
  
  
if (isset($arrSick)) {
  return ($arrSick);

}
}

function ReadAllocationsCapacity($intWeekNumber)
{
  $pdo = OpenDBLinkA7();
  $strQuery = "SELECT StaffDetails.StaffID,
                 ( CASE
                     WHEN ( ScheduledPeople.displayname IS NULL ) THEN
                       CASE
                         WHEN ( StaffDetails.preferredforename IS NULL
                                 OR StaffDetails.preferredforename = ' ' ) THEN (
                         StaffDetails.forename + ' '
                         + StaffDetails.surname )
                         ELSE ( StaffDetails.preferredforename + ' '
                                + StaffDetails.surname )
                       END
                     ELSE ScheduledPeople.displayname
                   END )                            AS FullName,
                 SchedulingTeams.schedulingTeamId   AS StaffDepartmentID,
                 StaffDetails.StaffNumber, 
                 StaffDetails.NetLogin,
                 Allocations.WeekNumber,
                 Allocations.iDay,
                 Allocations.ID                     AS DutyID,
                 Allocations.schedulingTeamId       AS AllocationDepartmentID,
                 Allocations.DutyName,
                 Allocations.StartTime,
                 Allocations.EndTime,
                 Allocations.Duration,
                 Allocations.BaseCode,
                 SchedulingTeams.schedulingTeamName AS DepartmentName
              FROM   Allocations
              INNER JOIN ScheduledPeople On ScheduledPeople.ScheduledPersonID = Allocations.SchedulingPersonID
              INNER JOIN SchedulingTeams ON SchedulingTeams.schedulingTeamId = case when DutyTeamID > 0 then DutyTeamID else Allocations.schedulingTeamId end
              LEFT JOIN StaffDetails ON StaffDetails.StaffID = ScheduledPeople.StaffDetailsId
              WHERE  ( Allocations.WeekNumber = ? )
              AND ( 
                ( Allocations.DutyName LIKE '_8%' )
                OR ( Allocations.DutyName LIKE '_ %' ) 
              )
              AND ( Allocations.Duration <> 0 )
              and IsHomeTeam = 1
              ORDER  BY StaffDetails.Surname,
              StaffDetails.Forename,
              Allocations.WeekNumber,
              Allocations.iDay";
  $stmt = $pdo->prepare($strQuery);
  $stmt->bindParam(1, $intWeekNumber, PDO::PARAM_INT);
  $stmt->execute();
  $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

  foreach($result as $row){  
    $intStaffID = $row["StaffID"];
    $strCurrentStaffNumber = $row["StaffNumber"];
    $strCurrentWeek = $row["WeekNumber"];
    $strCurrentDay = $row["iDay"];
    $thisdate = datefromweek($strCurrentWeek, $strCurrentDay);
      $arrAllocations[$strCurrentStaffNumber]["StaffNumber"] = $strCurrentStaffNumber;
      $arrAllocations[$strCurrentStaffNumber]["Login"] = $row["NetLogin"];      
      $arrAllocations[$strCurrentStaffNumber]["DepartmentID"] = $row["StaffDepartmentID"];
      $arrAllocations[$strCurrentStaffNumber]["FullName"] = $row["FullName"];
      $arrAllocations[$strCurrentStaffNumber]["SortCode"] = $row["SortCode"];
      $strDutyname = $row["DutyName"];

      $duration = round($row["Duration"], 2, PHP_ROUND_HALF_UP);
      if ($duration == 0) {
        $isworking = 0;
      }
      else {
        if (isset($arrTextColours)) {
          $isworking = GetIsNotWorking($strDutyname, $arrTextColours);
        }
        else {
          $isworking = 1;        
        } 
      }
      $arrAllocations[$strCurrentStaffNumber][$strCurrentWeek][$strCurrentDay]["isworking"] = $isworking;
      $CellClass = SetDutyClass($thisdate, 999, 0, $isworking);
      $arrAllocations[$strCurrentStaffNumber][$strCurrentWeek][$strCurrentDay]["CellClass"] = $CellClass;
      $arrAllocations[$strCurrentStaffNumber][$strCurrentWeek][$strCurrentDay]["Dutyid"] = $row["DutyID"];
      $arrAllocations[$strCurrentStaffNumber][$strCurrentWeek][$strCurrentDay]["BaseCode"] = $row["BaseCode"];      
      $arrAllocations[$strCurrentStaffNumber][$strCurrentWeek][$strCurrentDay]["DepartmentID"] = $row["AllocationDepartmentID"];
      $arrAllocations[$strCurrentStaffNumber][$strCurrentWeek][$strCurrentDay]["DepartmentName"] = $row["DepartmentName"];       
      $arrAllocations[$strCurrentStaffNumber][$strCurrentWeek][$strCurrentDay]["Duty"] = $strDutyname;
      if (!((is_null($row["StartTime"]) && is_null($row["EndTime"])) || ($row["StartTime"] === 0 && $row["EndTime"] === 0))) {
          $arrAllocations[$strCurrentStaffNumber][$strCurrentWeek][$strCurrentDay]["starttime"] = $row["StartTime"];
          $arrAllocations[$strCurrentStaffNumber][$strCurrentWeek][$strCurrentDay]["endtime"] = $row["EndTime"];
      }
      $arrAllocations[$strCurrentStaffNumber][$strCurrentWeek][$strCurrentDay]["duration"] = $duration;
    }



    if (isset($arrAllocations)) {      
     return ($arrAllocations);
    }    
}

function getSicknessReport($teamId, $sDate, $eDate, $schedulePersonId = null)
{
  $pdo = OpenDBLinkA7();  
  $squery = "exec usp_sickness_report ?, ?, ?, ?";
  $stmt = $pdo->prepare($squery);
  $stmt->bindParam(1, $teamId, PDO::PARAM_INT);
  $stmt->bindParam(2, $sDate, PDO::PARAM_STR);
  $stmt->bindParam(3, $eDate, PDO::PARAM_STR);
  $stmt->bindParam(4, $schedulePersonId, PDO::PARAM_STR);
  $stmt->execute();
  return $result = $stmt->fetchAll(PDO::FETCH_ASSOC); 
  
}

function getSicknessByPerson($sDate, $eDate, $ScheduledPersonID, $teamId)
{
	$pdo = OpenDBLinkA7();  
	$squery = "select distinct DutyDate, WeekNumber, iDay, DutyName, Duration from Allocations where SchedulingPersonID = ? and DutyName in('Sick', 'U-Sick', '-Sick') and DutyDate between ? and ? order by DutyDate ASC";
	$stmt = $pdo->prepare($squery);
	$stmt->bindParam(1, $ScheduledPersonID, PDO::PARAM_INT);
	$stmt->bindParam(2, $sDate, PDO::PARAM_STR);
	$stmt->bindParam(3, $eDate, PDO::PARAM_STR);
	$stmt->execute();
	return $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getSicknessOccurrencesReport($teamId)
{
  $pdo = OpenDBLinkA7();  
  $squery = "exec usp_Sickness_Occurences_Report ?, ?, ?";
  $stmt = $pdo->prepare($squery);
  $stmt->bindParam(1, $teamId, PDO::PARAM_INT);
  $stmt->bindParam(2, date('Y-m-d', strtotime('-1 year', time()) ), PDO::PARAM_STR);
  $stmt->bindParam(3, date('Y-m-d'), PDO::PARAM_STR);
  $stmt->execute();
  return $result = $stmt->fetchAll(PDO::FETCH_ASSOC); 
  
}

?>
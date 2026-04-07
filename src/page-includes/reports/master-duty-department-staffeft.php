<?php
session_start();
include_once '../../function-includes/init.php';
include_once '../../function-includes/genericfunctions.php';
include_once '../../function-includes/allocationsfunctionsstaffing.php';
include_once '../../function-includes/reports-functions.php';
$intDepartmentID  = $_REQUEST['department'];
$intWeekNumber = $_REQUEST['weeknumber'];
$strFilter = $_REQUEST['filter'];
$strFilter1 = $_REQUEST['filter1'];
$intRequiredEFT = $_REQUEST['requiredeft'];

// The Staff EFT needs to come from the team.....

if ($strFilter1 == '')
{
 $strQuery = "select sum(scp.EFT) AS SumEFT from ScheduledPeople sp inner join ScheduledPersonTeam_LINK sptl on sptl.ScheduledPersonID = sp.ScheduledPersonID inner join StaffConfig_Processed scp on scp.StaffID = sp.StaffDetailsID inner join Users u on u.UserID = sp.UserID where GETDATE() between sptl.StartDate and sptl.EndDate and sptl.IsHomeTeam =1 and sptl.TeamID = $intDepartmentID and sptl.scheduledType = 1 AND GETDATE() between scp.StartDate and scp.EndDate AND NOT EXISTS(SELECT 1 from User_Web_Config uwc WHERE uwc.Login = u.NetLogin AND uwc.SchedulingTeamId = sptl.TeamID and uwc.HideStaffList = 1)";
  $pdo  = OpenDBLinkA7();
  $stmt = $pdo->prepare($strQuery);
  $stmt->execute();
  $row = $stmt->fetch(PDO::FETCH_ASSOC);
  
  //FOR Adhoc/Train EFT
  $strQuery1 = "SELECT SUM(Al.Duration - ISNULL(dutyBreakTime, 0)) ADHOCEFT FROM Allocations Al
WHERE AL.SchedulingTeamId = $intDepartmentID  
AND ((isNull(AL.MasterDutyId, 0) = 0 AND (isNull(AL.StartTime, 0) > 0 OR isNull(AL.EndTime, 0) > 0)) OR (isNull(AL.StartTime, 0) = 0 AND isNull(AL.EndTime, 0)  = 0 AND Al.Duration > 0))
AND (isNull(AL.DutyTeamID, AL.SchedulingTeamId) = $intDepartmentID OR AL.DutyTeamID = 0) 
AND DutyName not in('Leave', 'Sick')
AND AL.WeekNumber between $intWeekNumber AND $intWeekNumber AND Al.SchedulingPersonID > 0";
  $pdo  = OpenDBLinkA7();
  $stmt1 = $pdo->prepare($strQuery1);
  $stmt1->execute();
  $row1 = $stmt1->fetch(PDO::FETCH_ASSOC);
  
  //FOR Free EFT
  $strQuery2 = "SELECT SUM(AL.Duration - isNull(AL.dutyBreakTime, 0)) AS FreeEft 
FROM Allocations AL 
Inner Join TimeDimension td on al.WeekNumber = td.ixYearWeek and al.iDay = td.ixDayInWeek
Inner Join ScheduledPersonTeam_LINK sl 
ON sl.ScheduledPersonID = al.SchedulingPersonID 
inner join schedulingTeams st ON sl.TeamID = st.schedulingTeamId AND st.schedulingTeamName = 'Freelancers' 
WHERE td.ixYearWeek = $intWeekNumber 
AND AL.Duration <> 0 
AND td.dDateTime between sl.StartDate AND sl.EndDate 
AND sl.scheduledType = 1 AND sl.IsHomeTeam = 1 
AND al.SchedulingTeamId = $intDepartmentID 
AND isNull(AL.dutyteamid, 0) in($intDepartmentID, 0)";
  $pdo2  = OpenDBLinkA7();
  $stmt2 = $pdo2->prepare($strQuery2);
  $stmt2->execute();
  $row2 = $stmt2->fetch(PDO::FETCH_ASSOC);

  $intTotalFreelanceEFT = number_format(($row2['FreeEft']/3600) / 28, 1, '.', ''); 
  
echo '<table class="medtextbold">';
echo '<tr>';
echo '<td style="color:#990000" width="150px">';
echo 'Required EFT '.$intRequiredEFT;
echo '<br>AdHoc/Train EFT '.number_format((float)(($row1['ADHOCEFT']/3600)/28), 1, '.', '')."&nbsp;&nbsp;";
echo '<br>Total EFT '.number_format(((float)$intRequiredEFT + (float)(($row1['ADHOCEFT']/3600)/28)), 1, '.', '');
echo '</td>';
echo '<td>';
echo 'Staff EFT '.number_format($row['SumEFT'], 1, '.', '');  
echo '<br>Freelance Equiv EFT '.$intTotalFreelanceEFT."&nbsp;&nbsp;";
echo '<br>Total '.number_format(((float)$row['SumEFT'] + (float)$intTotalFreelanceEFT), 1, '.', '');
echo '</td>';   
echo '</tr>'; 
echo '</table>';  
}
else {
  echo 'Please clear the Names filter to get summaries.';
}     



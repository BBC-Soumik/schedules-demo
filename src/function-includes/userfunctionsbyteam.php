<?php
include_once "DBHelper.php";

function GetUserSettingsByTeam($strLogin) {
  $db = OpenDatabase();    
  
  $strQuery = "SELECT        COUNT(skills_programmes_staff_link.programmes_id) AS CountSkills
              FROM          skills_programmes_staff_link
              INNER JOIN    StaffDetails ON skills_programmes_staff_link.staff_id = StaffDetails.StaffID
              WHERE         (StaffDetails.NetLogin = N'$strLogin')";
                                  
  $rsSkillCount = sqlsrv_query($db, $strQuery);
  $row = sqlsrv_fetch_array($rsSkillCount);
  $arrUser["SkillsCount"] = $row["CountSkills"];
  
  return ($arrUser);
}
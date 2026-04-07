<?php
session_start();
include_once '../../function-includes/init.php';
include_once '../../function-includes/adminfunctions.php';
$strUser = isset($_SESSION['user']['user']) && !empty($_SESSION['user']['user']) ?  $_SESSION['user']['user'] : $_COOKIE['editWeeklyUserNetLogin'];
$UserID = isset($_SESSION['user']['UserID']) && !empty($_SESSION['user']['UserID']) ? $_SESSION['user']['UserID'] : $_COOKIE['editWeeklyUserId'];

if (isset($_REQUEST['hideheader'])) {
  $intHideHeader = $_REQUEST['hideheader'];
}
else{
  $intHideHeader = 0;
}
$arrTeams = GetTeamAdmins();
echo '<div style="width:80%; margin:0 auto; position:relative;">';
if ($intHideHeader == 0) {
  echo '<div class="tableheadersmall bigtextboldcentre" style="width:100%"><br>Scheduling Team Administrators<br>Should you require access to a Team you are not scheduled in please contact the Scheduling Team Administrator/s.<br><br></div><br>';
}
echo '<table class="tablesmall" width="100%"><tr>';  
  
$i = 0; 
foreach ($arrTeams as $intTeamID => $arrTeam) {
   if ($i == 4) {   
     echo '<tr><td class="tablesmallgrey" colspan="4" height="5px"></td></tr><tr>';        
     $i = 0;
   }
    echo '<td valign="top"><table class="tablesmallgrey" width="100%"><tr><th>';    
    echo $arrTeam['Team'];
    echo '</th></tr><tr><td>'; 
    foreach ($arrTeam['Users'] as $strUserLogin => $strUserFullName) {
      echo $strUserFullName.'<br>';
    }
    echo '</td></tr></table>';
 
    echo '</td>';
    if ($i == 3) {  
      echo '</tr>';  
    }
    $i++;     
  }
echo '</table>';    
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
  }

include_once '../function-includes/init.php';
include_once '../function-includes/genericfunctions.php';
include_once '../function-includes/userfunctions.php';
include_once '../function-includes/userfunctionsbyteam.php';
include_once '../function-includes/DB_Functions.php';
include_once 'users/process/classUserSetup.php';
include_once '../function-includes/common/classCommonDBFunctions.php';
?>
<!-- SmartMenus jQuery plugin -->
<script type="text/javascript" src="js/jquery.smartmenus.min.js?v=<?php echo time(); ?>"></script>
<script src="js/localStorage.js"></script>
<script type="text/javascript">
    $('.drop').hover(function (event) {
            $('body').toggleClass('scroll-position');
        });
    	$(function() {
    		$('#main-menu').smartmenus({
    			subMenusSubOffsetX: 1,
    			subMenusSubOffsetY: -8
    		});
    	});	
		$( document ).ready(function() {
			$(".rightmenuBar").click(function(){
			$(".right-menu").toggleClass("sliderMenu");
			});
		});
</script>
<?php
$setupObj = new classUserSetup();
$commonObj = new classCommonDBFunctions();
$strUser = isset($_SESSION['user']['user']) && !empty($_SESSION['user']['user']) ?  $_SESSION['user']['user'] : $_COOKIE['editWeeklyUserNetLogin'];
$intSysAdmin =  isset($_SESSION['user']['SysAdmin']) ? $_SESSION['user']['SysAdmin'] :0 ;
$arrUserSettingsByTeam = GetUserSettingsByTeam($strUser);
$arrUserLeaveSetting=   json_decode($commonObj->userLeaveRequestByNetLogin($strUser, 0),true);
$intIsFreelance =  isset($_SESSION['user']["isFreelance"]) ? $_SESSION['user']["isFreelance"] :0;
$arrMenuItems = GetMenuItems();
$intSchedulingTeamID = 0;
$userDivisionsList = json_decode($setupObj->getUserDivisions(), true);

/* new data  team wise*/
$arrUsersTeamdata = json_decode($setupObj->getUserSetupByIdNetlogin($type='menu'), true);
echo '<input type="checkbox" id="menu_checkbox" class="rightmenuBar">';
echo ' <label for="menu_checkbox" class="hamburgerMenu">';
  echo '<div></div>';
  echo '<div></div>';
  echo '<div></div>';
echo '</label>';
echo '<nav id="main-nav" class="right-menu" data-accordion-menu>';
echo '<ul id="main-menu" class="sm sm-clean nav bbcMenu">';

echo "<li class='drop' onmouseover=\"hidecustomLeaveToolTip();\"><a class='main down' href='index.php'><b>Home</b></a>\n";
echo "<ul>\n";
echo "<li><a href='index.php'><b>Allocations Home</b></a></li>\n";
if (isset($arrMenuItems))  {
    foreach ($arrMenuItems as $intID => $arrMenuItem) {
        echo "<li><a target='_blank' href='".$arrMenuItem['URL']."'><b>".$arrMenuItem['Description']."</b></a></li>\n";
    }
}
echo "</ul>\n";
echo "</li>\n";

  //Start - Forward Planning
  if ( (isset($arrUsersTeamdata["Teams"])) && (($arrUsersTeamdata["isSchedulingTeamAdmin"] == 1) || ($arrUsersTeamdata["isSeniorScheduler"] == 1) || ($arrUsersTeamdata["isScheduler"] == 1)))
   {
    echo "<li class='drop' onmouseover=\"hidecustomLeaveToolTip();\"><a class='main down' href='#'><b>Forward Planning</b></a>\n";
    echo "<ul>\n";
    echo "<li onclick='javascript:ShowMasterJobs()'><a href='#'><b>Duties & Jobs</b></a></li>\n";
    echo "<li onclick='javascript:ShowRotas()'><a href='#'><b>Rota Patterns</b></a></li>\n";
    echo "<li onclick='javascript:ShowMasterDutiesFilter()';><a href='#'><b>Duties Filter</b></a></li>\n";
    echo "</ul>\n";
    echo "</li>" ;
	}
  //End - Forward Planning
$intTeamID = ($arrUsersTeamdata["DefaultTeam"]) ?? 0;
$AdvancedReports = 0;
$BasicReports = 0;
$areaReport = $setupObj->isAreaReportUser();
if (isset($arrUsersTeamdata["Teams"])) { 
    echo "<li class='drop' onmouseover=\"hidecustomLeaveToolTip();\"><a class='main down' href='#'><b>Allocations</b></a>\n";
    echo "<ul>\n"; 
	if($arrUsersTeamdata['isScheduler'] == 1 || $arrUsersTeamdata['isSeniorScheduler'] == 1 || $arrUsersTeamdata['isSchedulingTeamAdmin'] == 1 ){
	//Ad Hoc Duty 
	 echo "<li onclick='javascript:showadhocduty()';><a href='#'><b>Ad Hoc Duty</b></a></li>\n";
	 }
    if ($arrUsersTeamdata['isScheduledPerson'] == 1) {
        // ############################################################### Let the person go to their defaults.....
        // Get the user favourites for later...
        $arrFavs = GetUserFavourites($strUser);
        $arrFavsGroups = json_decode($commonObj->GetUserFavouritesGroup($strUser), true);
        // Move this function later for network login

        echo "<li onclick='javascript:ShowDailyRota()';><a href='#'><b>My Daily Allocations</b></a></li>\n";
        echo "<li onclick='javascript:ShowRota()';><a href='#'><b>My Monthly Allocations</b></a></li>\n";
        echo "<li onclick='javascript:ShowYearAllocations()';><a href='#'><b>My Yearly Allocations</b></a></li>\n";
    }
	
	if(($arrUsersTeamdata['Teams'][$intTeamID]['Scheduler'] == 1) || ($arrUsersTeamdata['Teams'][$intTeamID]['SeniorScheduler'] == 1) || ($arrUsersTeamdata['Teams'][$intTeamID]['SchedulingTeamAdmin'] == 1) || ($arrUsersTeamdata['Teams'][$intTeamID]['isTeamLeader'] == 1) ){
        echo "<li onclick='EditAllocations($intTeamID)';><a href='#'><b>Edit Weekly Allocations</b></a></li>\n";
    }
	if (isset($arrUsersTeamdata['Teams'][$intTeamID]['HasDutiesView']) && $arrUsersTeamdata['Teams'][$intTeamID]['HasDutiesView'] == 1) {
            echo "<li onclick='ShowAllocationsDuties($intTeamID)';><a href='#'><b>Production View</b></a></li>\n";
        }
    if ($intTeamID != 0) {
        echo "<li onclick='javascript:ShowDailyAllocations($intTeamID, \"".date("Y-m-d",strtotime("-1 day"))."\")';><a href='#'><b>Yesterday's Grid</b></a></li>\n";
        echo "<li onclick='javascript:ShowDailyAllocations($intTeamID, \"".date("Y-m-d")."\")';><a href='#'><b>Today's Grid</b></a></li>\n";
        echo "<li onclick='javascript:ShowDailyAllocations($intTeamID, \"".date("Y-m-d",strtotime("+1 day"))."\")';><a href='#'><b>Tomorrow's Grid</b></a></li>\n";
        echo "<li onclick='javascript:ShowStudioUsage($intTeamID)';><a href='#'><b>Allocations by Studio</b></a></li>\n";
        echo "<li onclick='javascript:ShowAllocations($intTeamID)';><a href='#'><b>Weekly Allocations</b></a></li>\n";
    }
    // Now the options this person can see.....
    $bbcweeknumberArray =  $commonObj->GetWeekNoAndIDayByDateFromTimeDim(date("Y-m-d"));
    $intWeekNumber = $bbcweeknumberArray['ixYearWeek'] ?? 0;
   foreach ($arrUsersTeamdata['Teams'] as $keyTeamID => $arrTeam ) {
	if($arrTeam['AdvancedReports'])
	{
		$AdvancedReports	=	$arrTeam['AdvancedReports'];
	}
	if($arrTeam['BasicReports'])
	{
		$BasicReports	=	$arrTeam['BasicReports'];
	}
    if(($keyTeamID != '') && ((strtolower($arrTeam["schedulingTeamName"]) != "freelancers") && (strtolower($arrTeam['schedulingTeamName']) != "other bbc") && (strtolower($arrTeam['schedulingTeamName']) != "archive"))) {
        
            echo "<li class='fly'><a class='main' href='#'><b>".$arrTeam["schedulingTeamName"]."</b></a>\n";
    	    echo "<ul>\n";
    	        echo "<li onclick='ShowDailyAllocations($keyTeamID,\"\",\"\",1)';><a href='#'><b>Daily Allocations</b></a></li>\n";
                echo "<li onclick='ShowAllocations($keyTeamID, $intWeekNumber,\"\",\"\",1)';><a href='#'><b>Weekly Allocations</b></a></li>\n";
                if(($arrTeam['Scheduler'] == 1) || ($arrTeam['SeniorScheduler'] == 1) || ($arrTeam['SchedulingTeamAdmin'] == 1) || ($arrTeam['TeamLeader'] == 1) ){
                    echo "<li onclick='EditAllocations($keyTeamID)';><a href='#'><b>Edit Weekly Allocations</b></a></li>\n";
                    if($arrTeam['ShowEditYearly'] == 1) {
                        echo "<li onclick='ShowSchedulingTeamYearAllocations($keyTeamID)';><a href='#'><b>Edit Yearly Allocations</b></a></li>\n";
                    }                    
                }
                if (isset($arrTeam['HasDutiesView']) && $arrTeam['HasDutiesView'] == 1) {
                    echo "<li onclick='ShowAllocationsDuties($keyTeamID)';><a href='#'><b>Production View</b></a></li>\n";
                }
                echo "<li onclick='ShowAllocationsMulti($keyTeamID, $intWeekNumber)';><a href='#'><b>Multi Week Allocations</b></a></li>\n";
            echo "</ul>\n";
        echo "</li>\n";
        
    }
  }
  // Do any Favourite groups
  echo "</ul>\n";
  echo "</li>\n" ;
}
// ################################################################## End of the Allocations



// ################################################################## Show Leave?
// Temp Code
    if (((!empty($arrUserLeaveSetting)) && (($arrUserLeaveSetting["HasLeaveAdmin"] == 1) || ($arrUserLeaveSetting["HasLeave"] == 1))) || ( (isset($arrUsersTeamdata['Teams'])) &&(($arrUsersTeamdata["HasXmasPoints"]==1) || ($arrUsersTeamdata['HomeTeam'] == 1)))) {
            echo "<li class='drop' onmouseover=\"hidecustomLeaveToolTip();\"><a class='main down' href='#'><b>Leave</b></a>";
            echo "<ul>\n";
            if (isset($arrUsersTeamdata['HomeTeam']) && $arrUsersTeamdata['HomeTeam']== 1) {
                echo "<li onclick='javascript:ShowAllocateLeave(" . date("Y", strtotime("-3 months")) . ")';><a href='#'><b>My Leave Record</b></a></li>\n";
            }
            if ( isset($arrUserLeaveSetting["HasLeave"]) && $arrUserLeaveSetting["HasLeave"] == 1) {
                echo "<li onclick='javascript:ShowLeave(" . date("Y", strtotime("-3 months")) . ")';><a href='#'><b>My Leave Requests</b></a></li>\n";
                echo "<li onclick='javascript:ShowLeaveWeekly()';><a href='#'><b>My Leave By Week</b></a></li>\n";
            }

            if (isset($arrUserLeaveSetting["HasLeaveAdmin"]) && $arrUserLeaveSetting["HasLeaveAdmin"] == 1) {
                echo "<li onclick='javascript:AdminShowLeaveWeekly()';><a href='#'><b>Leave By Week (Admin)</b></a></li>\n";
                echo "<li onclick='javascript:ShowLeaveAdmin()';><a href='#'><b>Leave Admin</b></a></li>\n";
            }

            // The Xmas Points
            if (isset($arrUsersTeamdata['HasXmasPoints']) && $arrUsersTeamdata["HasXmasPoints"] == 1) {
                $hasValidTeams = false;
                foreach ($arrUsersTeamdata["Teams"] as $keyTeamID => $arrTeam) {
                    if ($arrTeam['hasXmasPoints'] == 1 && (($arrTeam['ShiftLeader'] == 1) || ($arrTeam['Scheduler'] == 1) || ($arrTeam['SeniorScheduler'] == 1) || ($arrTeam['SchedulingTeamAdmin'] == 1))) {
                        if (!$hasValidTeams) {
                            echo "<li class='fly'><a class='main' href='#'><b>Christmas Points</b></a>\n";
                            echo "<ul>\n";
                            $hasValidTeams = true;
                        }
                        echo "<li onclick='javascript:ShowXmasPoints($keyTeamID,0)';><a href='#'><b>" . $arrTeam["schedulingTeamName"] . "</b></a></li>\n";
                    }
                }
                if ($hasValidTeams) {
                    echo "</ul>\n";
                    echo "</li>";
                }
            }            
            echo "</ul>\n";
            echo "</li>";
       
    }

// ################################################################## END Show Leave?

// ##################################################################  Show Requests?
if (!empty($arrUserLeaveSetting) && ($arrUserLeaveSetting["HasRequests"] == 1 || $arrUserLeaveSetting["HasRequestsAdmin"] == 1)) {
    echo "<li class='drop' onmouseover=\"hidecustomLeaveToolTip();\"><a class='main down' href='#'><b>Requests & Locks</b></a>\n";
    echo "<ul>\n";
    if (isset($arrUserLeaveSetting["HasRequests"]) && $arrUserLeaveSetting["HasRequests"] == 1) {
        echo "<li onclick='javascript:ShowRequests()';><a href='#'><b>My Requests & Locks</b></a></li>\n";
        echo "<li onclick='javascript:ShowWeeklyRequests()';><a href='#'><b>My Requests By Week</b></a></li>\n";
    }
    if ($arrUserLeaveSetting["HasRequestsAdmin"] == 1) {
        echo "<li onclick='javascript:ShowRequestsAdmin()';><a href='#'><b>Requests Admin</b></a></li>\n";
        echo "<li onclick='javascript:AdminShowWeeklyRequests()';><a href='#'><b>Requests By Week <br> (Admin)</b></a></li>\n";
        echo "<li onclick='javascript:ShowLocksAdmin()';><a href='#'><b>Locks Admin</b></a></li>\n";
    }
    echo "</ul>\n";
    echo "</li>" ;
}

// ##################################################################  END Show Requests?
// Show Skills menu?

if (  (isset($arrUsersTeamdata['isSkillsAdmin']) && $arrUsersTeamdata["isSkillsAdmin"] == 1) || ($arrUserSettingsByTeam['SkillsCount'] > 0)){
  echo "<li class='drop' onmouseover=\"hidecustomLeaveToolTip();\"><a class='main down' href='#'><b>Skills</b></a>\n";

    echo "<ul>\n";
    if (($arrUserSettingsByTeam['SkillsCount'] > 0) && (isset($arrUsersTeamdata['isScheduledPerson']) && $arrUsersTeamdata['isScheduledPerson'] == 1)) {
        echo "<li onclick='javascript:ShowAllTeamSkills()';><a href='#'><b>My Skills</b></a></li>\n";
    }
    if ((isset($arrUsersTeamdata['isSkillsAdmin']) && $arrUsersTeamdata["isSkillsAdmin"] == 1)) {
        if ($intTeamID != 0 && (($arrUsersTeamdata["HasTeamAdmin"] == 1) || ($arrUsersTeamdata["isSeniorScheduler"] == 1) ||($arrUsersTeamdata["isScheduler"] == 1))) {
            echo "<li onclick='javascript:ShowAllocateHelper($intTeamID)';><a href='#'><b>Allocate Helper</b></a></li>\n";
        }
         echo "<li onclick='javascript:ShowSkillsAdmin()';><a href='#'><b>Skills Admin</b></a></li>\n";
    }
    echo "</ul>\n";
    echo "</li>" ;
}

if ($AdvancedReports == 1 || $BasicReports == 1 || $areaReport != 0 || $intSysAdmin == 1) {
    echo "<li class='drop' onmouseover=\"hidecustomLeaveToolTip();\"><a class='main down' href='#'><b>Management Info</b></a>\n";
		echo "<ul>\n";
            if($AdvancedReports == 1 || $BasicReports == 1) {
                echo "<li onclick='javascript:ShowAllocationsUsageSched()'><a href='#'><b>Freelance Usage</b></a></li>\n";
                echo "<li onclick='ShowLeaveReports(0)'><a href='#'><b>Leave</b></a></li>";
                echo "<li class='fly'><a class='main' href='#'><b>Sickness</b></a>\n";
                    echo '<ul>';
                        echo "<li onclick='javascript:ShowSicknessReports()';><a href='#'><b>Reports</b></a></li>\n";
                        echo "<li onclick='javascript:ShowSicknessReportsGlobal()'><a href='#'><b>Team Summary</b></a></li>\n";
                    echo '</ul>';
                echo '</li>';
            }
            if($AdvancedReports == 1) {
                echo "<li onclick='javascript:actionHandler(".'"dutyExtractReport"'.")'><a href='#'><b>Duty Extract</b></a></li>\n";
                echo "<li onclick='javascript:actionHandler(".'"showLeaveSummary"'.")'><a href='#'><b>Leave Details</b></a></li>\n";
                echo "<li class='fly'><a class='main' href='#'><b>Master Duties</b></a>\n";
                    echo '<ul>';
                        echo "<li onclick='javascript:ShowMasterDutiesWeekly()';><a href='#'><b>Weekly</b></a></li>\n";
                        echo "<li onclick='javascript:ShowMasterDutiesSummary()';><a href='#'><b>Summary</b></a></li>\n";
                    echo '</ul>';
                echo '</li>';
                echo "<li onclick='javascript:ShowRotasReports()'><a href='#'><b>Rota Patterns</b></a></li>\n";
                echo "<li onclick='javascript:ShowSkillsReports()';><a href='#'><b>Skills</b></a></li>\n";
                echo "<li onclick='javascript:ShowAllocationsCapacity()';><a href='#'><b>Spare Capacity</b></a></li>\n";
                echo "<li onclick='javascript:actionHandler(".'"staffExtractReport"'.")'><a href='#'><b>Staff Extract</b></a></li>\n";
                echo "<li onclick='javascript:actionHandler(".'"weeklyChargingSummary"'.")'><a href='#'><b>Weekly Charging Summary</b></a></li>\n";
                echo "<li onclick='javascript:actionHandler(".'"WTDSummary"'.")'><a href='#'><b>WTD Report</b></a></li>\n";
            }
            if($areaReport != 0 || $intSysAdmin == 1) {
                echo "<li class='fly'><a class='main' href='#'><b>Area Reports</b></a>\n";
				echo '<ul>';
                    echo "<li onclick='javascript:ShowAllocationsUsageArea()';><a href='#'><b>Freelance Usage by Area</b></a></li>\n";
					echo "<li onclick='javascript:ShowLeaveByAreaReport()';><a href='#'><b>Leave by Area</b></a></li>\n";
                    echo "<li onclick='javascript:ShowSicknessByAreaReports()';><a href='#'><b>Sickness by Area</b></a></li>\n";
				echo '</ul>';
			    echo '</li>';
            }
            
		echo '</ul>';
	echo '</li>';
}
// End Management Info

// Start of Admin Menu
echo "<li class='drop' onmouseover=\"hidecustomLeaveToolTip();\"><a class='main down' href='#'><b>Admin</b></a>\n";
  echo "<ul>\n";
  if (isset($arrUsersTeamdata["Teams"]) && !empty($arrUsersTeamdata["Teams"])) {
    echo "<li onclick='javascript:ShowMySetUpOptions()';><a href='#'><b>My Setup</b></a></li>\n";
    echo "<li onclick='javascript:ShowUserContacts()';><a href='#'><b>My Contact Details</b></a></li>\n";
    //echo "<li onclick='javascript:ShowPayrollClose()';><a href='#'><b>Payroll Close Dates</b></a></li>\n";//Payroll Close Dates menu is striked out from A7. Please refer ALLOCATERES-2329.
  }  
  if ((isset($arrUsersTeamdata['Teams']) && ($arrUsersTeamdata["isShiftLeader"] == 1 || $arrUsersTeamdata["isScheduler"] == 1 || $arrUsersTeamdata["isManager"] == 1 || $arrUsersTeamdata["isAdmin"] == 1 || $arrUsersTeamdata["isSeniorScheduler"] == 1 || $arrUsersTeamdata["isDivisionalAdmin"] == 1)) || $intSysAdmin == 1) { 

    echo "<li onclick='javascript:ShowTeamContacts()';><a href='#'><b>Team Contact Details</b></a></li>\n";      
  }
  echo "<li onclick='javascript:ShowDepartmentAdmins()';><a href='#'><b>Team Administrators</b></a></li>\n";

  $arrAllocateHelp = GetAllocateHelpDescriptions();
  $arrUsersTeamdata["isScheduler"] = isset($arrUsersTeamdata["isScheduler"]) ? $arrUsersTeamdata["isScheduler"] : '';
  $arrUsersTeamdata["HasTeamAdmin"] = isset($arrUsersTeamdata["HasTeamAdmin"]) ? $arrUsersTeamdata["HasTeamAdmin"] : '';
	
	echo "<li class='fly'><a class='main' href='#'><b>Allocate Help</b></a>";
	echo "<ul>";
	foreach ($arrAllocateHelp as $intHelpID => $strHelpDesc) {
		echo "<li onclick='javascript:ShowAllocateHelp($intHelpID)';><a href='#'><b>$strHelpDesc</b></a></li>";
	}
	echo "</ul>";
	echo "</li>";

	echo "<li onclick='javascript:ShowVersion()';><a href='#'><b>Website Version</b></a></li>\n";
/*
//Attachments and Website Tracking menu is striked out from A7. Please refer ALLOCATERES-2329.
if (isset($arrUsersTeamdata["Teams"])) {
    echo "<li class='fly'><a class='main' href='#'><b>Attachments</b></a>\n";
    echo "<ul>\n";

    foreach ($arrUsersTeamdata["Teams"] as $intDepID => $arrDept ) {
        echo "<li onclick='javascript:ShowAttachments($intDepID)';><a href='#'><b>".$arrDept["schedulingTeamName"]."</b></a></li>\n";
    }
    echo "</ul>\n";
    echo "</li>\n";
}
if ($arrUsersTeamdata["isScheduler"] == 1 || $arrUsersTeamdata["HasTeamAdmin"] == 1 || $intSysAdmin == 1) {
    echo "<li class='fly'><a class='main' href='#'><b>Tracking</b></a>\n";
    echo "<ul>\n";
    echo "<li onclick='javascript:ShowWebSuggestions(1)';><a href='#'><b>Website Tracking</b></a></li>\n";     
    echo "</ul>\n";
    echo "</li>" ;
}*/
// Shiftleader options
if (isset($arrUsersTeamdata['Teams']) && $arrUsersTeamdata["isShiftLeader"] == 1 && $intTeamID != 0) {
    echo "<li class='fly'><a class='main' href='#'><b>Shiftleaders</b></a>\n";
    echo "<ul>";
    if ($arrUsersTeamdata["HasHandovers"] == 1) {
        echo "<li onclick='javascript:ShowHandovers()';><a href='#'><b>Handovers</b></a></li>\n";
    }
    echo "<li class='fly'><a class='main' href='#'><b>Turnaround Checks</b></a>\n";
    echo "<ul>\n";
    echo "<li onclick='javascript:ShowGridChecks($intTeamID,1)';><a href='#'><b>Tomorrow</b></a></li>\n";
    echo "<li onclick='javascript:ShowGridChecks($intTeamID,8)';><a href='#'><b>7 Days</b></a></li>\n";
    echo "<li onclick='javascript:ShowGridChecks($intTeamID,15)';><a href='#'><b>14 Days</b></a></li>\n";
    echo "<li onclick='javascript:ShowGridChecks($intTeamID,22)';><a href='#'><b>21 Days</b></a></li>\n";
    echo "</ul>\n";
    echo "</li>" ;
    echo "<li onclick='javascript:ShowSkillsShiftleaders()';><a href='#'><b>Skills</b></a></li>\n";
    echo "<li onclick='javascript:ShowAllocationsNoCanDo($intTeamID)';><a href='#'><b>Shifts To Check</b></a></li>\n";
    echo "</ul>";
    echo "</li>";
}

if ((isset($arrUsersTeamdata["HasTeamAdmin"]) && $arrUsersTeamdata["HasTeamAdmin"] == 1) || $intSysAdmin == 1 || $arrUserLeaveSetting["HasLeaveAdmin"] == 1  || !empty($userDivisionsList) || $arrUsersTeamdata["isSystemAdmin"] == 1 || !empty($userDivisionsList) || (isset($arrUsersTeamdata['isSchedulingTeamAdmin']) && ($arrUsersTeamdata["isSchedulingTeamAdmin"] == 1)) || (isset($arrUsersTeamdata['isSeniorScheduler']) && $arrUsersTeamdata["isSeniorScheduler"] == 1) || (isset($arrUsersTeamdata['isScheduler']) && $arrUsersTeamdata["isScheduler"] == 1)) {
    echo "<li class='fly'><a class='main' href='#'><b>Setup</b></a>\n";
    echo "<ul>";

    if ($arrUsersTeamdata["isSystemAdmin"] == 1 || !empty($userDivisionsList) || (isset($arrUsersTeamdata['isSchedulingTeamAdmin']) && ($arrUsersTeamdata["isSchedulingTeamAdmin"] == 1)) || (isset($arrUsersTeamdata['isSeniorScheduler']) && $arrUsersTeamdata["isSeniorScheduler"] == 1) || (isset($arrUsersTeamdata['isScheduler']) && $arrUsersTeamdata["isScheduler"] == 1))
    {
        echo "<li onclick='javascript:ShowAllocateUsers()'><a href='#'><b>Allocate Users</b></a></li>\n"; 
        echo "<li onclick='javascript:ShowScheduledPerson()'><a href='javascript:void(0)'><b>Scheduled People</b></a></li>\n";        
    } 
    if ((isset($arrUserLeaveSetting["HasLeaveAdmin"]) && $arrUserLeaveSetting["HasLeaveAdmin"] == 1) || $intSysAdmin == 1 || $arrUsersTeamdata["DivisionalAdmin"] == 1) {
        echo "<li onclick='javascript:ShowConfigLeave()';><a href='#'><b>Leave & Request Groups</b></a></li>\n";
    }
    if ($arrUsersTeamdata["isSystemAdmin"] == 1 || !empty($userDivisionsList) || (isset($arrUsersTeamdata['isSchedulingTeamAdmin']) && ($arrUsersTeamdata["isSchedulingTeamAdmin"] == 1)) || (isset($arrUsersTeamdata['isSeniorScheduler']) && $arrUsersTeamdata["isSeniorScheduler"] == 1))
    {   
        echo "<li  onclick='javascript:showSchedulingTeamUI()';><a  href='javascript:void(0)'><b>Scheduling Teams</b></a></li>\n";
    }    

    // Start menu User and Permissions Tabs 
    if ($arrUsersTeamdata["isSystemAdmin"] == 1 || !empty($userDivisionsList) || (isset($arrUsersTeamdata['isSchedulingTeamAdmin']) && ($arrUsersTeamdata["isSchedulingTeamAdmin"] == 1)) || (isset($arrUsersTeamdata['isSeniorScheduler']) && $arrUsersTeamdata["isSeniorScheduler"] == 1) || (isset($arrUsersTeamdata['isScheduler']) && $arrUsersTeamdata["isScheduler"] == 1))
    {
        //Start - Charging
        //From below list ony first two menu will be visible for scheduler and above. And apart from that will be visible for system admin and divisional admin only
        echo "<li class='fly'><a class='main' href='#'><b>Charging</b></a>\n";
        echo "<ul>\n";
        echo "<li onclick='javascript:actionHandler(".'"listChargeCode"'.")';><a href='#'><b>Charge Codes</b></a></li>\n";
        echo "<li onclick='javascript:actionHandler(".'"listWbsCode"'.")';><a href='#'><b>WBS Codes</b></a></li>\n";
        if( ($arrUsersTeamdata["isSystemAdmin"] == 1) || !empty($userDivisionsList) )
        {
            echo "<li onclick='javascript:actionHandler(".'"activityCodesConfig"'.")'><a href='#'><b>Activity Codes</b></a></li>\n"; 
            echo "<li onclick='javascript:actionHandler(".'"listActivityChargeMapping"'.")';><a href='#'><b>Activity-Charge Mapping</b></a></li>\n";
            echo "<li onclick='javascript:actionHandler(".'"sendChargingToFinance"'.")';><a href='#'><b>Send Charging to Finance </b></a></li>\n";
        }
        echo "</ul>";
        echo "</li>";
        //End - Charging
    }

    /*if (isset($arrUsersTeamdata['Teams'] ) && $arrUsersTeamdata["isScheduler"] == 1) { 
      echo "<li onclick='javascript:ShowUserStatus()';><a href='#'><b>Moves, FTCs & FWAs</b></a></li>\n";    
    }*/
    
    echo "</ul>";
    echo "</li>";
  }

  // Start menu User and Permissions Tabs 
  if (($intSysAdmin == 1) || (!empty($userDivisionsList)) || ($arrUsersTeamdata["isSchedulingTeamAdmin"] == 1))
  {
    //Start - Admin
    //From below list ony first two menu will be visible for scheduler and above. And apart from that will be visible for system admin and divisional admin only
    echo "<li class='fly'><a class='main' href='#'><b>Admin</b></a>\n";
    echo "<ul>\n";
     // End menu User& permissions
    if (($intSysAdmin == 1) || (!empty($userDivisionsList)) || ($arrUsersTeamdata["isSchedulingTeamAdmin"] == 1))
    {
        echo "<li onclick='javascript:actionHandler(".'"teamPayIntegration"'.");'><a  href='javascript:void(0)'><b>TeamPay Integration</b></a></li>\n";
    }
    if (isset($arrUsersTeamdata['Teams']) && $arrUsersTeamdata["isSchedulingTeamAdmin"] == 1) {
        echo "<li onclick='javascript:ShowConfigLeaveCredits()';><a href='#'><b>Leave Credits</b></a></li>\n";
    }    
    if ($intSysAdmin || !empty($userDivisionsList)) {  
        echo "<li onclick='javascript:ConfigureMasterDutyColors()'><a href='#'><b>Master Duty Colours</b></a></li>\n";   
    }
    if ($intSysAdmin == 1 ||  !empty($userDivisionsList)) {
        echo "<li onclick='javascript:ShowSystemAdmin()';><a href='#'><b>System</b></a></li>\n";
    }
    echo "</ul>";
    echo "</li>";
    //End - Admin
  }
   

  echo "</ul>\n";
  echo "</li>" ;

// End Admin
echo "</ul>\n";
echo "</nav>\n";
?>

<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
include_once '../../function-includes/init.php';
include_once '../../function-includes/leavefunctions.php';
include_once '../../function-includes/genericfunctions.php';
include_once '../../function-includes/userfunctions.php';

$arrReportTeams = getTeamsAndShowReportFlag($strUser);
echo '<div class="tableheadersmall medtextboldcentre" style="position: relative; width:100%">';
echo '<br>Leave Reports<br><br><br>';
echo '</div>';

if (!isset($arrReportTeams)) {
  // No request groups defined
  echo '<div class="tableheadersmall medtextboldcentre" style="width: 1375px">';
  echo '<br>You do not have any Leave groups defined!<br>Please contact your Departmental administrator to get these assigned.<br><br>';
  echo '</div>';
  die;
}


echo '<div id="LeaveReportTabsDepts">
Scheduling Team <select id="schedulingTeamSelect" class="chosen-select selectDesign" onChange="GetTabContent(this.value);" >';
foreach ($arrReportTeams as $strTeam) {
	if($strTeam['isDefault'])
	{
		$isSelected = 'selected="selected"';
	}else
	{
		$isSelected = '"';
	}
	if (($strTeam['Basic Reports']>0) || ($strTeam['Advanced Reports']>0)){
      echo '<option value="'.$strTeam['schedulingTeamId'].'" '.$isSelected.'>'.$strTeam['schedulingTeamName'].'</option>';
}}
echo '</select>
<div id="LeaveReportTabs">
	<div>
	  <div class="LeaveReportTabs">
		<ul>
		  <li><a href="#LeaveReportTabs-0">Leave Remaining</a></li>
		  <li><a href="#LeaveReportTabs-1">Percentage Leave Utilisation</a></li>
		  <li><a href="#LeaveReportTabs-2">Leave Summary</a></li>
		  <li><a href="#LeaveReportTabs-3">Allocate Leave Balance</a></li>
		  <li><a href="#LeaveReportTabs-4">Leave Requests</a></li>
		</ul>
		<div id="LeaveReportTabs-0">
		</div> 
		<div id="LeaveReportTabs-1">
		</div> 
		<div id="LeaveReportTabs-2">
		</div> 
		<div id="LeaveReportTabs-3">
		</div> 
		<div id="LeaveReportTabs-4">
		</div> 
	  </div>
	</div>  
</div>
</div>';

?>
<script type="text/javascript">
$(document).ready(function(){
  $(function() {
    $("#LeaveReportTabsDepts").tabs({
      activate : function( event, ui ) {
        var SelectedTab = $("#LeaveReportTabsDepts").tabs( "option", "active" );
         GetTabContent($('#schedulingTeamSelect').val(), SelectedTab); 
          adjustTablesAfterPageShow(ui.newPanel);
      }
    });
  });

 $(function() {
    $("#LeaveReportTabs").tabs({ 
      disabled: [3]      
    });
  });
  setTimeout(function(){ GetTabContent ($('#schedulingTeamSelect').val(), 0); }, 1000);
});

function adjustTablesAfterPageShow(container) {
      $(container)
          .find('table.dataTable')
          .each(function () {
              if ($.fn.DataTable.isDataTable(this)) {
                  $(this).DataTable().columns.adjust();
              }
          });
  }

function GetTabContent (teamID, SelectedTab) {
	SelectedTab = SelectedTab ? SelectedTab : $("#LeaveReportTabs").tabs( "option", "active" );
  switch (SelectedTab) {
  case 0:
   ShowLeaveToDate(teamID);
   break;
  case 1:
   ShowLeaveUtilisation(teamID);
   break;  
  case 4:
   ShowLeaveReportRequests(teamID);
   break;
  case 2:
    ShowLeaveReportBalances(teamID);
    break; 
  }
}

function ShowLeaveToDate(teamID, year) {
  $.ajax({
        type: 'POST',
        url: "page-includes/reports/leave-report-to-date.php",
        data: {
            'teamID': teamID,
            'year' :year
        },
        success: function (data) {
          $('#LeaveReportTabs-0').html(data); 
        },
        error:function (data) {
            alert('some error found in leave-report call.');
        }
    });
}

function ShowLeaveUtilisation(teamID, year) {
  $.ajax({
        type: 'POST',
        url: "page-includes/reports/leave-report-utilisation.php",
        data: {
            'teamID': teamID,
            'year':year
        },
        success: function (data) {
          $('#LeaveReportTabs-1').html(data);
        },
        error:function (data) {
            alert('some error found in leave-report call.');
        }
    });
}

function ShowLeaveReportRequests(teamID) {
  $.ajax({
        type: 'POST',
        url: "page-includes/reports/leave-report-requests.php",
        data: {
            'teamID': teamID
        },
        success: function (data) {
          $('#LeaveReportTabs-4').html(data);
        },
        error:function (data) {
            alert('some error found in leave-report call.');
        }
    });
}

function ShowLeaveBalances(login, year, teamID) {
  $.ajax({
        type: 'POST',
        url: "page-includes/leave/leave-allocate.php",
        data: {
            'user': login,
            'year': year,
            'teamID':teamID
        },
        success: function (data) {
          $('#LeaveReportTabs').tabs( "enable", 3 );
          $('#LeaveReportTabs').tabs( "option", "active", 3 );
          $('#LeaveReportTabs-3').html(data);
        },
        error:function (data) {
            alert('some error found in leave-report call.');
        }
    });
}

function ShowLeaveReportBalances(teamID, year) {
  $.ajax({
        type: 'POST',
        url: "page-includes/reports/leave-report-allocate-balances.php",
        data: {
            'teamID': teamID,
            'year': year
        },
        success: function (data) {
          $('#LeaveReportTabs-2').html(data);;
        },
        error:function (data) {
            alert('some error found in leave-report call.');
        }
    });
}
$("#schedulingTeamSelect").chosen();

<?php 
if (empty($_REQUEST['teamID'])) {
	echo "GetTabContent(0)";
}
?>
</script>



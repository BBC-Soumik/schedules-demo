<?php
 session_start();
include_once '../../function-includes/init.php';
include_once '../../function-includes/genericfunctions.php';
include_once '../../function-includes/leavefunctions.php';
include_once '../../function-includes/allocationsfunctions.php';
include_once '../../function-includes/reports-functions.php';

$intTeamID = $_REQUEST['departmentid'];

if (isset($_REQUEST['sDate'])) {
  $strStartDate = $_REQUEST['sDate'];
}
else {
  $strStartDate = date ("Y-m-d");
}
if (isset($_REQUEST['Period'])) {
  $thisperiod = $_REQUEST['Period'];
}
else {
  $thisperiod = 21;
}

$intStartWeek = bbcweeknumber($strStartDate);
$intEndWeek = addweeks($intStartWeek, $thisperiod);

//$arrMasterDuties = ReadMasterDuties($intTeamID, $intStartWeek, $intEndWeek);

$strQuery = "exec usp_ReadMasterDuties $intTeamID, $intStartWeek, $intEndWeek";

$pdo  = OpenDBLinkA7();
$stmt = $pdo->prepare($strQuery);
$stmt->execute();
$row = $stmt->fetchAll(PDO::FETCH_ASSOC);//echo "<pre>";print_r($row);die;
foreach($row as $rowVal)
{
	$result[$rowVal['WeekNumber']]['sat'] += $rowVal[0];
	$result[$rowVal['WeekNumber']]['sun'] += $rowVal[1];
	$result[$rowVal['WeekNumber']]['mon'] += $rowVal[2];
	$result[$rowVal['WeekNumber']]['tue'] += $rowVal[3];
	$result[$rowVal['WeekNumber']]['wed'] += $rowVal[4];
	$result[$rowVal['WeekNumber']]['thu'] += $rowVal[5];
	$result[$rowVal['WeekNumber']]['fri'] += $rowVal[6];
	$result[$rowVal['WeekNumber']]['weekCount'] += $rowVal[0] + $rowVal[1] + $rowVal[2] + $rowVal[3] + $rowVal[4] + $rowVal[5] + $rowVal[6];
	$result[$rowVal['WeekNumber']]['hours'] += ($rowVal['DutyDuration'] - $rowVal['BreakTime']);
	$result[$rowVal['WeekNumber']]['eft'] += ($rowVal[0] + $rowVal[1] + $rowVal[2] + $rowVal[3] + $rowVal[4] + $rowVal[5] + $rowVal[6]) * (($rowVal['DutyDuration'] - $rowVal['BreakTime'])/3600);
}
//echo "<pre>";print_r($result);die;

echo '<form id="mdsummform'.$intTeamID.'">';
echo '<table class="tablesmall" width="100%">';
echo '<tr>';
echo '<th colspan="7">';
echo '<br>Master Duties for <br><br>';
echo '</th>';
echo '</tr>';
echo '<tr>';
echo '<th width="100px" height="30px">Start Date</th>';
echo '<th align="right" width="100px"><input type="hidden" name="sDate" id="md-report-datepicker'.$intTeamID.'" value="'.$strStartDate.'" required/></th>';
echo '<td class="thBackGround" width="250px"><input type="text" id="slrralternate'.$intTeamID.'" size="30" value="'.date("l, j F, Y", strtotime($strStartDate)).'"></td>';
echo '<th width="200px">';
echo 'Period';
echo '</th>';
echo '<th width="250px">';
echo '<select class="chosen-select" name="Period">';
for ($i = 0; $i <= 52; $i++) {
  if ($thisperiod == $i) {
    echo '<option selected value="'.$i.'">'.$i.' Weeks</option>';
  }
  else {
    echo '<option value="'.$i.'">'.$i.' Weeks</option>';
  }
}
echo '</select>';

echo '</th>';
echo '<th><input id="submit" type="submit" value=" Go " name="Update"></th>';
echo '</tr>';
echo '</table>';
echo '<input type="hidden" name="departmentid" value="'.$intTeamID.'">';
echo '</form>';
echo '<br>';





  echo '<table id="mdsumm-'.$intTeamID.'" class="tablesmall compact stripe">';
  echo '<thead>';
  echo '<tr>';
  echo '<th>Week</th>';   
  echo '<th>EFT</th>';  
  echo '<th>Sat</th>';
  echo '<th>Sun</th>';
  echo '<th>Mon</th>';
  echo '<th>Tue</th>';
  echo '<th>Wed</th>';
  echo '<th>Thu</th>';
  echo '<th>Fri</th>';
  echo '<th>Week Count</th>';
  echo '<th>Week Hours</th>'; 
  echo '</tr>';
  echo '</thead>';
  echo '<tbody>';
  $i=999;
  foreach ($result as $intWeek => $arrMasterDutiesWeek) {//echo "<pre>";print_r($arrMasterDutiesWeek);die;
    echo '<tr>';
    echo '<td>';
	$i++;
	echo '<span style="color:transparent;">'.$i.'</span>  ';
    echo spinweek($intWeek);
    echo '</td>';   
    echo '<td>';
    echo number_format((($arrMasterDutiesWeek['eft'] * 52) / 1456), 1, '.', '');//number_format(($arrMasterDutiesWeek['hours']/3600) / 28, 3, '.', '');
     
    echo '</td>'; 
    
	echo '<td>';
	echo $arrMasterDutiesWeek['sat'];
	echo '</td>';
	echo '<td>';
	echo $arrMasterDutiesWeek['sun'];
	echo '</td>';
	echo '<td>';
	echo $arrMasterDutiesWeek['mon'];
	echo '</td>';
	echo '<td>';
	echo $arrMasterDutiesWeek['tue'];
	echo '</td>';
	echo '<td>';
	echo $arrMasterDutiesWeek['wed'];
	echo '</td>';
	echo '<td>';
	echo $arrMasterDutiesWeek['thu'];
	echo '</td>';
	echo '<td>';
	echo $arrMasterDutiesWeek['fri'];
	echo '</td>';   
    echo '<td>';
    echo $arrMasterDutiesWeek['weekCount'];
    echo '</td>';    
    echo '<td>';
    echo number_format($arrMasterDutiesWeek['hours']/3600, 2, '.', '');
    
    
    
    echo '</td>';     
      
  
    echo '</tr>';  
  
  }
  echo '</tbody>';  
  echo '</table>';
?>
<script type="text/javascript">
$(document).ready(function(){
  $(".chosen-select").chosen({
    no_results_text: "Oops, nothing found!",
    width: "200px"
  });
  

  
  var table = $("#mdsumm-<?php echo $intTeamID?>").DataTable({
    paging: false,
    scrollY: 400,
    scrollCollapse: true,
    info:     false,
    stateSave: true,
    deferRender: true,
    order: [[ 0, "asc" ]]
  });  
  yadcf.init(table, [
    {column_number: 0,
      filter_type: 'text'
    },
  ]);
  if ( $.cookie("#mdsumm-<?php echo $intTeamID?>") !== null ) {
    scrollPos = $.cookie("#mdsumm-<?php echo $intTeamID?>");
    $("#mdsumm-<?php echo $intTeamID?>").closest('.dataTables_scrollBody').scrollTop(scrollPos);      
  };  
   
  
  
  $(function() {
    $( "#md-report-datepicker<?php echo $intTeamID?>" ).datepicker({
      changeMonth: true,
      changeYear: true,
      showOn: "button",
      firstDay: '6',
      buttonImage: "images/calendar.gif",
      buttonImageOnly: true,
      dateFormat: 'yy-mm-dd',
      altField: "#slrralternate<?php echo $intTeamID?>",
      altFormat: "DD, d MM, yy"
    });
  });

 
    
}) 
$("#mdsumm-<?php echo $intTeamID?>").closest('.dataTables_scrollBody').on('scroll', function() { 
  var currpos = $("#mdsumm-<?php echo $intTeamID?>").closest('.dataTables_scrollBody').scrollTop();
  $.cookie("#mdsumm-<?php echo $intTeamID?>", currpos);
});


 
  $('#mdsummform<?php echo $intTeamID?>').validate({
    submitHandler: function(form) {
      $.ajax({type:'POST', url: 'page-includes/reports/master-duties-summary.php', data:$('#mdsummform<?php echo $intTeamID?>').serialize(), success: function(data) {
        $('#MasterDutiesReportTabsSumm').html(data);
      }});
    }
  }) 
  </script>
<style>
	.thBackGround{
		background-color:#DDDDDD;
	}
</style>
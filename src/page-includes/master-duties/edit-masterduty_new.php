<?php
session_start();
include_once '../../function-includes/genericfunctions.php';

include_once '../../function-includes/DBHelper.php';

include_once '../../function-includes/init.php';
include_once '../../function-includes/DB_Functions.php';
include_once '../../function-includes/masterduty_functions.php';

$intID = $_REQUEST["id"];
$intDutyType = $_REQUEST["dutytype"];
$intDBDutyType = ($intDutyType + 1);
$intUserID = isset($_SESSION['user']['UserID']) && !empty($_SESSION['user']['UserID']) ? $_SESSION['user']['UserID'] : $_COOKIE['editWeeklyUserId'];
$intAreaID = $_SESSION['user']['AreaID'];
$intType = 0;
$intShowForm = 1;


//check if we show the form
  if ($intID > 0) {
    $rsDuty = GetDutyDetailsByID($intID);
    $row = mssql_fetch_array($rsDuty);
    
    echo '<div style="width: 600px">';
    echo '<form id="neweditduty">';
    echo '<table id="dutynewedittable" class="smalltable bluetable" width="100%">';
    echo '<thead>';
    echo '<tr>';
    echo '<th colspan="4">Editing Duty...</th>';

    echo '</tr>';
    echo '</thead>';
    echo '<tbody>';

    echo '<tr>';
    echo '<td class="lightblue">Duty Name</td>';
    echo '<td colspan="3">';
    echo '<input id="dutyname" name="dutyname" type="text" size="60" value="'.$row['DutyName'].'" />';
    echo '</td>';
    echo '</tr>';
    
    echo '</tbody>';
    echo '</table>';
    
    echo '<div id="editdutytabs">';
      echo '<ul>';
	echo '<li onclick=\'javascript:ListDutyDates(0, 0)\';><a href="#editdutylistdiv" id="dutydates">Duty Dates</a></li>';
	echo '<li onclick=\'javascript:ListDutyDates(0, 1)\';><a href="#editdutylistdiv" id="dutydetails">Duty Details</a></li>';
      echo '</ul>';
      
    echo '<div id="editdutylistdiv">';
    echo '</div>';

    echo '</div>';
    
											      
    echo '</tbody>';
    echo '</table>';
    echo '<input type="hidden" name="id" value="'.$intID.'">';
    echo '<input type="hidden" name="oldDuty" value="'.$oldDuty.'">';
    echo '<input type="hidden" name="dutytype" value="'.$intDutyType.'">';
    //echo '<input type="hidden" name="oldForename" value="'.$oldDutyForename.'">';
    //echo '<input type="hidden" name="oldSurname" value="'.$oldDutySurname.'">';
    //echo '<input type="hidden" name="oldNotes" value="'.$oldNotes.'">';
    //echo '<input type="hidden" name="LastModDate" value="'.$strLastMod.'">';
    //echo '<input type="hidden" name="listtype" value="'.$intType.'">';
  }
  else {

    echo '<div style="width: 600px">';
    echo '<form id="neweditduty">';
    echo '<table id="dutynewedittable" class="smalltable bluetable" width="100%">';
    echo '<thead>';
    echo '<tr>';
    echo '<th colspan="4">New Duty...</th>';

    echo '</tr>';
    echo '</thead>';
    echo '<tbody>';

    echo '<tr>';
    echo '<td class="lightblue">Duty Name</td>';
    echo '<td colspan="4">';
    echo '<input id="dutyname" name="dutyname" type="text" size="60" value="" />';
    echo '</td>';
    echo '</tr>';
    
    echo '<tr>';  
    echo '<td></td>';
    echo '<td colspan="3"><input name="submit" type="submit" value="Submit"></input>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<input name="submit" type="submit" value="Cancel"></input></td>';
    echo '</tr>';
											      
    echo '</tbody>';
    echo '</table>';
    echo '<input type="hidden" name="id" value="0">';
    echo '<input type="hidden" name="oldDuty" value="">';
    echo '<input type="hidden" name="oldNotes" value="">';
    echo '<input type="hidden" name="LastModDate" value="">';
    echo '<input type="hidden" name="dutytype" value="'.$intDutyType.'">';
  }
    echo '</form>';  
    echo '</div>';


  ?>

  <script type="text/javascript">

  $(document).ready(function(){ 
  
    $('#neweditduty').validate({
      debug: true,
      rules:{
	"dutyname":{
	  required:true,
	} 
      },
	messages:{
	  "dutyname":{
	    required:"<img id='exclamation' src='images/critical.png' width='16' height='16' title='Please enter a Duty Name.' />"
	  }
	},
	submitHandler: function(form) {
	  $.ajax({type:'POST', url: 'page-includes/master-duties/edit-masterduty.php', data:$('#neweditduty').serialize(), success: function(data) {
	  ListMasterDuties(<?=$intDutyType?>, 0); 
	  $.facebox.close(); 
	  }});
	}
      });
  });
  
  $(".chosen-select").chosen({no_results_text: "Oops, nothing found!"});
   $(function() {
    $( "button" )
      .button()
  });
  
  
    
    
    
  </script>

<?php
}
else {
?>

<script type="text/javascript">  
    ListMasterDuties(<?=$intDutyType?>, 0); 
</script>

<?php
}
?>



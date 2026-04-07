<?php
session_start();
include_once '../../function-includes/genericfunctions.php';

include_once '../../function-includes/init.php';
include_once '../../function-includes/DB_Functions.php';
include_once '../../function-includes/rota_functions.php';

$intAreaID = $_SESSION['user']['AreaID'];
$intStaffID = $_SESSION['user']['StaffID'];
$intID = $_REQUEST["id"];
$intTask = $_REQUEST["task"];
$intType = 0;
$intShowForm = 1;
$intTeamID = 0;

if (isset($_POST["submit"])) {            //Update the Rotas
  if ($_POST["submit"] == 'Submit') {   
    $strRotaName = $_REQUEST["RotaName"];
    $strRotaNotes = $_REQUEST["RotaNotes"]; 
    $strRotaStart = $_REQUEST["startdate"]; 
    $strRotaWeeks = $_REQUEST["rotaweeks"]; 
    $intTeamID = $_REQUEST["ddlRotaTeam"]; 
    
    $stroldRotaName = $_REQUEST["oldRota"];
    $stroldRotaNotes = $_REQUEST["oldNotes"]; 
    $stroldRotaWeeks = $_REQUEST["oldWeeks"]; 
    $stroldRotaStart = $_REQUEST["oldStart"]; 
    $strUser = $_SESSION['user']['FullName'];
    $strLastMod = $_REQUEST["LastModDate"];
    $strHistory = '';
    
    $intStartWeek = bbcweeknumber($strRotaStart);
    
    if ($intTask == 1) {
      if ($stroldRotaName != $strRotaName) {
	$strHistory .= PHP_EOL .'-- Rota Name changed from ['.$stroldRotaName.'] to ['.$strRotaName.']';
      }
      if ($stroldRotaNotes != $strRotaNotes) {
	  $strHistory .= PHP_EOL . '-- Rota Notes changed from ['.$stroldRotaNotes.'] to ['.$strRotaNotes.']';
      }
      if ($stroldRotaStart != $strRotaStart) {
	  $strHistory .= PHP_EOL . '-- Rota Start Date changed from ['.$stroldRotaStart.'] to ['.$strRotaStart.']';
      }
      if ($stroldRotaWeeks != $strRotaWeeks) {
	  $strHistory .= PHP_EOL . '-- Rota Weeks changed from ['.$stroldRotaWeeks.'] to ['.$strRotaWeeks.']';
      }
    }
    
    $IntStatus = InsUpdRotaName($intID, $intTask, $intAreaID, $intTeamID, $strRotaName, $strRotaNotes, $strRotaStart, $intStartWeek, $strRotaWeeks, $strLastMod, $strUser, $strHistory);

    $intShowForm = 0;
  
  }
  
  else {
    $intShowForm = 2;
  }
};


//check if we show the form

if ($intShowForm == 1) {
  if ($intTask == 2) {
    $rsRota = GetRotaDetailsByID ($intType, $intAreaID, $intID);
    $row = mssql_fetch_array($rsRota);
    
    $Date1 = $row['RotaStartDate'];
    if ($Date1 == '') {
      $Date1 = '01/01/1994';
    }

    $WeeksOptions = PopulateNumberDropDown (intval($row['WeeksInRota']), 0, 52);
    
    $intTeamID = $row['TeamID'];
    $rsUserTeams = GetUserAreaTeamsList(1, $intStaffID, $intAreaID);
    $TeamOptions = PopulateTeamsDropDown ($rsUserTeams, $intTeamID);
    
    echo '<div style="width: 600px">';
    echo '<form id="neweditrota">';
    echo '<table id="rotanewedittable" class="smalltable bluetable" width="100%">';
    echo '<thead>';
    echo '<tr>';
    echo '<th colspan="5">Copy Rota...</th>';

    echo '</tr>';
    echo '</thead>';
    echo '<tbody>';

    echo '<tr>';
    echo '<td class="lightblue">New Rota Name</td>';
    echo '<td colspan="3">';
    echo '<input id="RotaName" name="RotaName" type="text" size="50" value="" />';
    echo '</td>';
    echo '</tr>';

    echo '<tr>';
    echo '<td class="lightblue">New Rota Team</td>';
    echo '<td colspan="3">';
    echo '<select class="chosen-select" name="ddlRotaTeam" id="ddlRotaTeam" style="background-color:white; width:140px; height:20px;">';  
    echo ''.$TeamOptions.'';
    echo '</select>';
    echo '</td>';
    echo '</tr>';
    
    echo '<tr>';
    echo '<td>New Rota Notes</td>';
    echo '<td colspan="3">';
    echo '<textarea rows="4" name="RotaNotes" cols="50"></textarea>';
    echo '</td>';
    echo '</tr>';
    
    echo '<tr>';
    echo '<td class="lightblue" width="15%">Start Date</td>';
    echo '<td width="35%">';
    echo '<input id="startdate" name="startdate" type="text" size="15" value="'.$Date1.'" />';
    echo '</td>';
    echo '<td class="lightblue" width="15%">Weeks In Rota</td>';
    echo '<td width="35%">';
    echo '   <select class="chosen-select" name="rotaweeks" style="background-color: white; width: 100%;">';
    echo ''.$WeeksOptions.'';
    echo '   </select>';
    echo '</td>';
    echo '</tr>';

    echo '<tr>';  
    echo '<td></td>';
    echo '<td colspan="3"><input name="submit" type="submit" value="Submit"></input>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<input name="submit" type="submit" value="Cancel"></input></td>';
    echo '</tr>';
											      
    echo '</tbody>';
    echo '</table>';
    echo '<input type="hidden" name="id" value="'.$intID.'">';
    echo '<input type="hidden" name="task" value="'.$intTask.'">';
    echo '<input type="hidden" name="oldRota" value="">';
    echo '<input type="hidden" name="oldNotes" value="">';
    echo '<input type="hidden" name="oldStart" value="">';
    echo '<input type="hidden" name="oldWeeks" value="">';
    echo '<input type="hidden" name="LastModDate" value="">';
    echo '<input type="hidden" name="listtype" value="'.$intType.'">';
  }
  else if ($intTask == 1) {
    $rsRota = GetRotaDetailsByID ($intType, $intAreaID, $intID);
    $row = mssql_fetch_array($rsRota);
    
    $oldRota = $row['RealRotaName'];
    $oldNotes = $row['RotaNotes'];
    $oldWeeks = $row['WeeksInRota'];
    $strLastMod = $row['LastModDate'];
    
    $Date1 = $row['RotaStartDate'];
    if ($Date1 == '') {
      $Date1 = '01/01/1994';
    }
    $oldStart = $Date1;

    $WeeksOptions = PopulateNumberDropDown (intval($row['WeeksInRota']), 0, 52);
    
    $intTeamID = $row['TeamID'];
    $rsUserTeams = GetUserAreaTeamsList(1, $intStaffID, $intAreaID);
    $TeamOptions = PopulateTeamsDropDown ($rsUserTeams, $intTeamID);
    
    echo '<div style="width: 600px">';
    echo '<form id="neweditrota">';
    echo '<table id="rotanewedittable" class="smalltable bluetable" width="100%">';
    echo '<thead>';
    echo '<tr>';
    echo '<th colspan="5">Editing Rota...</th>';

    echo '</tr>';
    echo '</thead>';
    echo '<tbody>';

    echo '<tr>';
    echo '<td class="lightblue">Rota</td>';
    echo '<td colspan="3">';
    echo '<input id="RotaName" name="RotaName" type="text" size="50" value="'.$row['RealRotaName'].'" />';
    echo '</td>';
    echo '</tr>';

    echo '<tr>';
    echo '<td class="lightblue">New Rota Team</td>';
    echo '<td colspan="3">';
    echo '<select class="chosen-select" name="ddlRotaTeam" id="ddlRotaTeam" style="background-color:white; width:140px; height:20px;">';  
    echo ''.$TeamOptions.'';
    echo '</select>';
    echo '</td>';
    echo '</tr>';
    
    echo '<tr>';
    echo '<td>Notes</td>';
    echo '<td colspan="3">';
    echo '<textarea rows="4" name="RotaNotes" cols="50">'.$row['RotaNotes'].'</textarea>';
    echo '</td>';
    echo '</tr>';
    
    echo '<tr>';
    echo '<td class="lightblue" width="15%">Start Date</td>';
    echo '<td width="35%">';
    echo '<input id="startdate" name="startdate" type="text" size="15" value="'.$Date1.'" />';
    echo '</td>';
    echo '<td class="lightblue" width="15%">Weeks In Rota</td>';
    echo '<td width="35%">';
    echo '   <select class="chosen-select" name="rotaweeks" style="background-color: white; width: 100%;">';
    echo ''.$WeeksOptions.'';
    echo '   </select>';
    echo '</td>';
    echo '</tr>';

    echo '<tr>';  
    echo '<td></td>';
    echo '<td colspan="3"><input name="submit" type="submit" value="Submit"></input>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<input name="submit" type="submit" value="Cancel"></input></td>';
    echo '</tr>';
											      
    echo '</tbody>';
    echo '</table>';
    echo '<input type="hidden" name="id" value="'.$intID.'">';
    echo '<input type="hidden" name="task" value="'.$intTask.'">';
    echo '<input type="hidden" name="oldRota" value="'.$oldRota.'">';
    echo '<input type="hidden" name="oldNotes" value="'.$oldNotes.'">';
    echo '<input type="hidden" name="oldStart" value="'.$oldStart.'">';
    echo '<input type="hidden" name="oldWeeks" value="'.$oldWeeks.'">';
    echo '<input type="hidden" name="LastModDate" value="'.$strLastMod.'">';
    echo '<input type="hidden" name="listtype" value="'.$intType.'">';
  }
  else {
    $Date1 = '01/01/1994';
    $WeeksOptions = PopulateNumberDropDown (16, 0, 52);
    
    $rsUserTeams = GetUserAreaTeamsList(1, $intStaffID, $intAreaID);
    $TeamOptions = PopulateTeamsDropDown ($rsUserTeams, $intTeamID);
    
    echo '<div style="width: 600px">';
    echo '<form id="neweditrota">';
    echo '<table id="rotanewedittable" class="smalltable bluetable" width="100%">';
    echo '<thead>';
    echo '<tr>';
    echo '<th colspan="5">New Rota...</th>';

    echo '</tr>';
    echo '</thead>';
    echo '<tbody>';

    echo '<tr>';
    echo '<td class="lightblue">Rota</td>';
    echo '<td colspan="3">';
    echo '<input id="RotaName" name="RotaName" type="text" size="50" value="" />';
    echo '</td>';
    echo '</tr>';
    
    echo '<tr>';
    echo '<td class="lightblue">New Rota Team</td>';
    echo '<td colspan="3">';
    echo '<select class="chosen-select" name="ddlRotaTeam" id="ddlRotaTeam" style="background-color:white; width:140px; height:20px;">';  
    echo ''.$TeamOptions.'';
    echo '</select>';
    echo '</td>';
    echo '</tr>';

    echo '<tr>';
    echo '<td>Notes</td>';
    echo '<td colspan="3">';
    echo '<textarea rows="4" name="RotaNotes" cols="50"></textarea>';
    echo '</td>';
    echo '</tr>';

    echo '<tr>';
    echo '<td class="lightblue" width="15%">Start Date</td>';
    echo '<td width="35%">';
    echo '<input id="startdate" name="startdate" type="text" size="15" value="'.$Date1.'" />';
    echo '</td>';
    echo '<td class="lightblue" width="15%">Weeks In Rota</td>';
    echo '<td width="35%">';
    echo '   <select class="chosen-select" name="rotaweeks" style="background-color: white; width: 100%;">';
    echo ''.$WeeksOptions.'';
    echo '   </select>';
    echo '</td>';
    echo '</tr>';
    
    echo '<tr>';  
    echo '<td></td>';
    echo '<td colspan="3"><input name="submit" type="submit" value="Submit"></input>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<input name="submit" type="submit" value="Cancel"></input></td>';
    echo '</tr>';
											      
    echo '</tbody>';
    echo '</table>';
    echo '<input type="hidden" name="id" value="0">';
    echo '<input type="hidden" name="task" value="'.$intTask.'">';
    echo '<input type="hidden" name="oldRota" value="">';
    echo '<input type="hidden" name="oldNotes" value="">';
    echo '<input type="hidden" name="oldStart" value="">';
    echo '<input type="hidden" name="oldWeeks" value="">';
    echo '<input type="hidden" name="LastModDate" value="">';
    echo '<input type="hidden" name="listtype" value="'.$intType.'">';
  }
    echo '</form>';  
    echo '</div>';


  ?>

  <script type="text/javascript">

  $(document).ready(function(){ 

    $( "#startdate" ).datepicker({
      changeMonth: true,
      changeYear: true,
      showButtonPanel: true,
      dateFormat: "dd/mm/yy"
    });
  
    $('#neweditrota').validate({
      debug: true,
      rules:{
	"RotaName":{
	  required:true,
	},             
	"RotaNotes":{
	  required:true,
	}  
      },
	messages:{
	  "RotaName":{
	    required:"<img id='exclamation' src='images/critical.png' width='16' height='16' title='Please enter a Rota Name.' />"
	  },        
	  "RotaNotes":{
	    required:"<img id='exclamation' src='images/critical.png' width='16' height='16' title='Please enter some notes for the Rota.' />"
	  },          
	},
	submitHandler: function(form) {
	  $.ajax({type:'POST', 
		  url: 'page-includes/rotas/edit-rota.php', 
		  data:$('#neweditrota').serialize(), 
		  success: function(data) {
		        alert(<?=$intShowForm?>);
		      ShowRotaDetails(0);
		      $.facebox.close(); 
		      }
		});
	}
      });
      
  });

  </script>

<?
}

?>



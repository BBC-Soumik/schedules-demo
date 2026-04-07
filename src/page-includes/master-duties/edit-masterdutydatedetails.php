<?php
session_start();

include_once '../../function-includes/genericfunctions.php';
include_once '../../function-includes/DBHelper.php';

include_once '../../function-includes/init.php';
include_once '../../function-includes/DB_Functions.php';
include_once '../../function-includes/masterduty_functions.php';
include_once '../../class-includes/pageperms.php';

$intDutyDateID = $_REQUEST["id"];
$intDutyID = $_REQUEST["dutyid"];
$intDutyType = $_REQUEST["dutytypeid"];
$intIsRota = $_SESSION['isrota'];
if (!(isset($intIsRota))) {
  $intIsRota = 1;
  $_SESSION['isrota'] = 1;
}
$intDBDutyType = ($intDutyType + 1);
$intStaffID = $_SESSION['user']['StaffID'];
$intAreaID = $_SESSION['user']['AreaID'];
$intType = 0;
$intShowForm = 1;

//Check User Authentication
if ($intIsRota == 1) {
    $pageid = 6;
    $perms = $_SESSION['areaperms'];
    for($ArraySeq = 0; $ArraySeq < count($perms); $ArraySeq++){
        if($perms[$ArraySeq]["formid"] == $pageid){
            $canview = $perms[$ArraySeq]["isview"];
            $canmodify = 0;
            $canviewextended = $perms[$ArraySeq]["isviewextended"];
            $canmodifyextended = 0;
            $candelete = 0;
        }
    }
}
else {
    $pageid = 4;
    $perms = $_SESSION['areaperms'];
    for($ArraySeq = 0; $ArraySeq < count($perms); $ArraySeq++){
        if($perms[$ArraySeq]["formid"] == $pageid){
            $canview = $perms[$ArraySeq]["isview"];
            $canmodify = $perms[$ArraySeq]["ismodify"];;
            $canviewextended = $perms[$ArraySeq]["isviewextended"];
            $canmodifyextended = $perms[$ArraySeq]["ismodifyextended"];;
            $candelete = $perms[$ArraySeq]["isdelete"];;
        }
    }
}

$strReadOnly = '';
if ($canmodify == 1) {
  $strReadOnly = 'disabled';
}

//check if we show the form
if ($canview == 1) {
  if ($intDutyDateID > 0) {
    $rsDuty = GetDutyDateDetailsByID($intDutyDateID);
    $row = mssql_fetch_array($rsDuty);
    
    $Date1 = $row['StartDate'];
    $Date2 = $row['EndDate'];
    
    if ($Date1 == '') {
      $Date1 = date("d/m/Y");
    }
    if ($Date2 == '') {
      $Date2 = date('d/m/Y', strtotime('+5 years'));
    }


    echo '<div style="width: 100%">';
    echo '<form id="neweditdutydate">';
    echo '<table id="dutynewedittable" class="smalltable bluetable" width="100%">';
    echo '<thead>';
    echo '<tr>';
    if ($canmodify == 1) {
      echo '<th colspan="4">Editing Duty Date Range...</th>';
    }
    else {
      echo '<th colspan="4">Duty Date Range...</th>';
    }

    echo '</tr>';
    echo '</thead>';
    echo '<tbody>';
    
    echo '<tr>';
    echo '<td class="lightblue" width="15%">Available From</td>';
    echo '<td width="35%">';
    echo '<input class="chosen-input" id="startdate" name="startdate" type="text" size="15" value="'.$Date1.'" '.$strReadOnly.' />';
    echo '</td>';
    echo '<td class="lightblue" width="15%">Available Until </td>';
    echo '<td width="35%">';
    echo '<input class="chosen-input" id="enddate" name="enddate" type="text" size="15" value="'.$Date2.'" '.$strReadOnly.' />';
    echo '</td>';
    echo '</tr>';

    echo '<tr>';  
    echo '<td></td>';
    echo '<td colspan="4"><input name="submit" type="submit" value="Submit" '.$strReadOnly.'></input></td>';
    echo '</tr>';
											      
    echo '</tbody>';
    echo '</table>';
    echo '<input type="hidden" name="id" id="id" value="'.$intDutyDateID.'">';
    echo '<input type="hidden" name="dutyid" id="dutyid" value="'.$intDutyID.'">';
    echo '<input type="hidden" name="dutytypeid" id="dutytypeid" value="'.$intDutyType.'">';
    //echo '<input type="hidden" name="oldForename" value="'.$oldDutyForename.'">';
    //echo '<input type="hidden" name="oldSurname" value="'.$oldDutySurname.'">';
    //echo '<input type="hidden" name="oldNotes" value="'.$oldNotes.'">';
    //echo '<input type="hidden" name="LastModDate" value="'.$strLastMod.'">';
    //echo '<input type="hidden" name="listtype" value="'.$intType.'">';
  }
  else if ($canmodify == 1) {
    
    //$Date1 = '01/01/2016';
      $Date1 = date("d/m/Y");
      $Date2 = date('d/m/Y', strtotime('+5 years'));
    //$Date2 = '31/12/2020';
    
    //$oldDutyForename = $row['DutyForename'];
    //$oldDutySurname = $row['DutySurname'];
    //$oldNotes = $row['DutyNotes'];
    //$strLastMod = $row['LastModDate'];

    echo '<div style="width: 100%">';
    echo '<form id="neweditdutydate">';
    echo '<table id="dutynewedittable" class="smalltable bluetable" width="100%">';
    echo '<thead>';
    echo '<tr>';
    echo '<th colspan="4">New Duty Date Range...</th>';

    echo '</tr>';
    echo '</thead>';
    echo '<tbody>';
    
    echo '<tr>';
    echo '<td class="lightblue" width="15%">Available From</td>';
    echo '<td width="35%">';
    echo '<input class="chosen-input" id="startdate" name="startdate" type="text" size="15" value="'.$Date1.'" />';
    echo '</td>';
    echo '<td class="lightblue" width="15%">Available Until </td>';
    echo '<td width="35%">';
    echo '<input class="chosen-input" id="enddate" name="enddate" type="text" size="15" value="'.$Date2.'" />';
    echo '</td>';
    echo '</tr>';
    
    echo '<tr>';  
    echo '<td></td>';
    echo '<td colspan="3"><input name="submit" type="submit" value="Submit"></input></td>';
    echo '</tr>';
											      
    echo '</tbody>';
    echo '</table>';
    echo '<input type="hidden" name="id" id="id" value="0">';
    echo '<input type="hidden" name="dutyid" id="dutyid" value="'.$intDutyID.'">';
    echo '<input type="hidden" name="dutytypeid" id="dutytypeid" value="'.$intDutyType.'">';
  }
  else {
    echo '<div style="width: 100%">';
    echo '<form id="neweditdutydate">';
    echo '<table id="dutynewedittable" class="smalltable bluetable" width="100%">';
    echo '<thead>';
    echo '<tr>';
    echo '<th colspan="4">You do not have the privilege to Add Master duty Date Ranges</th>';
    echo '</tr>';
    echo '</thead>';
    echo '<tbody>';
  }
    echo '</form>';  
    echo '</div>';
}

?>

<script type="text/javascript">

$(document).ready(function(){ 
  if (<?php echo empty($canview) ? 0:$canview ?> == 0) {
    customAlert('You do not have modify privileges for this form.');
  }
  else {
    $( "#startdate" ).datepicker({
      changeMonth: true,
      changeYear: true,
      showButtonPanel: true,
      dateFormat: "dd/mm/yy",
      yearRange : "2021:3000"

    });
    
    $( "#enddate" ).datepicker({
      changeMonth: true,
      changeYear: true,
      showButtonPanel: true,
      dateFormat: "dd/mm/yy",
      yearRange : "2021:3000"
    });
    
    //var $tabs = $('#masterdutiestabs').tabs();
    //var selected = $tabs.tabs('option', 'active');
  
    $('#neweditdutydate').validate({
      //debug: true,
      rules:{
	"startdate":{
	  required:true,
	} 
      },
	messages:{
	  "startdate":{
	    required:"<img id='exclamation' src='images/critical.png' width='16' height='16' title='Please enter a Start Date.' />"
	  }
	},
	submitHandler: function(form) {
	  var dutydateid = form.elements["id"].value;
	  var dutyid = form.elements["dutyid"].value;
	  var dutytypeid = form.elements["dutytypeid"].value;
	  var startdate = form.elements["startdate"].value;
	  var enddate = form.elements["enddate"].value;
	  var blDatesOK = 1;

	  if (Date.parse(startdate)) {

	    if (Date.parse(enddate)) {

	      var tmpStart = new Date(startdate);
	      var tmpEnd = new Date(enddate);
	      if (tmpStart > tmpEnd) {
		customAlertByModel('Please ensure the End Date is greater than the Start Date.');
		blDatesOK = 0;
	      }
	    }
	    else {
	      customAlertByModel('Please enter a valid End Date.');
	      blDatesOK = 0;
	    }
	  }
	  else {
	    customAlertByModel('Please enter a valid Start Date.');
	    blDatesOK = 0;
	  }

	    let strHistory = '';
        let strInput = '';

      
	  //var droplastmoddate = $(this).attr("lastmoddate");
	  if (blDatesOK = 1) {
	      $.ajax({ 
		      url: "page-includes/master-duties/save-dutydate.php",
		      type: "POST",
		      dataType: "json", 
		      data: {
			  'DutyDateID': dutydateid,
			  'DutyID': dutyid,
			  'DutyTypeID': dutytypeid,
			  'History': strHistory,
			  'startdate': startdate,
			  'enddate': enddate
		      },
		      success: function(data) {
			  if (data.status == 'success') {
			    if (data.sqlstatusstring == 'success') {
			      //all good
			      ListDutyDetails(1, dutyid, dutytypeid, strInput);
			    }
			    else {
			      customAlertByModel(data.sqlstatusstring);
			    }
			  }
			  else {
			    customAlertByModel(data.sqlstatusstring);
			  }
		      },
		      error:function(x,e) {
			  if (x.status==0) {
			      customAlert('You are offline!!<br/> Please Check Your Network.');
			  } else if(x.status==404) {
			      customAlert('Requested URL not found.');
			  } else if(x.status==500) {
			      customAlert('Internel Server Error.');
			  } else if(e=='parsererror') {
			      customAlert('Error.<br/>Parsing JSON Request failed.');
			  } else if(e=='timeout'){
			      customAlert('Request Time out.');
			  } else {
			      customAlert('Unknown Error.<br/>'+x.responseText);
			  }
		      }
      
		  });
	      }
	   }
    });
  
  
    $(".chosen-select").chosen({no_results_text: "Oops, nothing found!"});
    $(function() {
      $( "button" )
	.button()
    });
  }
});
    
</script>




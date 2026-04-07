<?
session_start();

include_once '../../function-includes/genericfunctions.php';
include_once '../../function-includes/DBHelper.php';
include_once '../../function-includes/DB_Functions.php';

include_once '../../function-includes/init.php';
include_once '../../function-includes/masterduty_functions.php';


if (isset($_REQUEST["id"])) {
  $currid = $_REQUEST["id"];
}
else {
  $currid = 0;
}
if (isset($_REQUEST["listtype"])) {
  $intListType = $_REQUEST["listtype"];
}
else {
  $intListType = 0;
}

$intRecordHeight = 30;
$intAreaID = $_SESSION['user']['AreaID'];

$rsPeople = GetUserAreaPeopleList(0, 0, $intAreaID);

if (isset($rsPeople)) {

  while ($row = mssql_fetch_array($rsPeople)) {  
    $arrPeople[$row['TeamworkStaffID']]['PersonName'] = $row['Fullname'];
    $arrPeople[$row['TeamworkStaffID']]['ForeName'] = $row['Forename'];
    $arrPeople[$row['TeamworkStaffID']]['SurName'] = $row['Surname'];
    $arrPeople[$row['TeamworkStaffID']]['EFT'] = $row['EFT'];
  }
}

echo '<div style="width:70%;">';
echo '<table id="teampeoplelist" class="stripe bluetable" style="width:100%;">';
echo '<thead>';
echo '<tr>';
echo '<th colspan="2">People in the Team (drag left onto a Rota line)';
echo '</th>';
echo '</tr>';

echo '<tr>';
echo '<th style="border-top:2px solid #000000;" width="70%">Name</th>';
echo '<th style="border-top:2px solid #000000;" width="30%">EFT</th>';
echo '</tr>';
echo '</thead>';
echo '<tbody>';
    
    
if (isset($arrPeople)) {    
  foreach ($arrPeople as $intPersonID => $arrPerson) {
    $strName = $arrPerson['PersonName'];
    $strEFT = $arrPerson['EFT'];
      
    echo '<tr personid="'.$intPersonID.'" lastmoddate="">';
    echo '<td class="teampeopledraggable" id="'.$intPersonID.'" staffid="'.$intPersonID.'" >';
	echo $strName;    
    echo '</td>'; 
    echo '<td class="teampeopledraggable" id="'.$intPersonID.'" staffid="'.$intPersonID.'" >';
	echo $strEFT;    
    echo '</td>'; 
    echo '</tr>'; 
  
  }
}

echo '</tbody>';
echo '</table>';
echo '</div>';

echo '<div id="drag_helper" style="width:50px;"></div>';

?>

<script type="text/javascript">

$(document).ready(function(){
  $("#rotadutieslist").DataTable({
    paging: false,
    scrollY: 400, 
    info:     false,
    stateSave: true,
    "initComplete": function( settings, json ) {
    }
  });
});

$(function() {
  $(".teampeopledraggable" ).draggable({
    cursor: "move",
    appendTo: '#drag_helper',
    revert: "invalid",
    containment: "document",
    helper: "clone",
    zIndex: 100,
    cursorAt: {left:40, top:25}, 
    onStartDrag:function(){
      $(this).draggable('options').cursor = 'not-allowed';
      $(this).draggable('proxy').css('z-index',10);      
    },
    onStopDrag:function(){
        $(this).draggable('options').cursor='move';
    }
  });
});

</script>      

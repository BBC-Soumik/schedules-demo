<?php
session_start();
include_once '../../function-includes/init.php';
include_once '../../function-includes/genericfunctions.php';
include_once '../../function-includes/xmasfunctions.php';
$intDepartmentID = $_REQUEST["departmentid"];
$db = OpenDatabase();
$strDepartmentName = GetDepartmentNameFromID($intDepartmentID);
$arrPoints = GetXmasPointsByDepartment($intDepartmentID);
$arrDates = array('23','24', '25', '26', '27', '28', '29', '30', '31', '1');
//echo '<pre>';
//print_r($arrPoints);

echo '<div class="tableheadersmall medtextboldcentre" style="position: relative; width:100%">';
echo '<br>Christmas Points for '.$strDepartmentName.'<br>';
echo '<br>Double-Click on the Date to set Basic Points.<br>';
echo 'Double-Click on the Start Time to edit a Time Window.<br>';
echo 'Click on the icon to add a Time Window.<br><br>';

echo '</div>';
echo '<br>';

echo '<table class="tablesmallgrey" id="xmaspoints" min-width="100%">';
echo '<thead>';
echo '<tr>';
echo '<th width="200px">';
echo 'Date';
echo '</th>';
echo '<th width="200px">';
echo 'Basic Points';
echo '</th>';
echo '<th width="200px">';
echo 'Limit';
echo '</th>';
echo '<th width="200px">';
echo 'Start Time';
echo '</th>';
echo '<th width="200px">';
echo 'End Time';
echo '</th>';
echo '<th width="200px">';
echo 'Points';
echo '</th>';
echo '<th width="70px">';
echo 'Delete';
echo '</th>';
echo '<th width="75px">';
echo 'Add';
echo '</th>';
echo '</tr>';
echo '</thead>';
echo '<tbody>';
foreach ($arrDates as $intArrID => $intDOTW) {
  if (isset($arrPoints[$intDOTW]['Times'])) {
    $intRowCount = count($arrPoints[$intDOTW]['Times']);
  }
  else {
    $intRowCount = 1;
  }
  echo '<tr>';
  
  echo '<td rowspan="'.$intRowCount.'" class="handcursor" ondblclick="javascript:EditXmasPointsDay('.$intDOTW.', '.$intDepartmentID.')";>';
  echo $intDOTW;
  echo '</td>';
  echo '<td rowspan="'.$intRowCount.'">';
  if (isset($arrPoints[$intDOTW])) {
    echo $arrPoints[$intDOTW]['Basic'];
  }
  echo '</td>';
  echo '<td rowspan="'.$intRowCount.'">';
  if (isset($arrPoints[$intDOTW])) {
    echo $arrPoints[$intDOTW]['Limit'];
  }
  echo '</td>';
  if (!isset($arrPoints[$intDOTW]['Times'])) {
    echo '<td>';
    echo '</td>';
    echo '<td>';
    echo '</td>';
    echo '<td>';
    echo '</td>';    
    echo '<td>';
    echo '</td>';
  }
  else {
    $intFirstArray = key($arrPoints[$intDOTW]['Times']);
    echo '<td class="handcursor" ondblclick="javascript:EditXmasPointsSub('.$intFirstArray.', '.$intDOTW.', '.$intDepartmentID.')";>';
    echo gmdate("H:i", $arrPoints[$intDOTW]['Times'][$intFirstArray]['StartTime']);
    if($arrPoints[$intDOTW]['Times'][$intFirstArray]['StartTime'] >= 86400) {
      echo '*';
    }    
    echo '</td>';
    echo '<td>';
    echo gmdate("H:i", $arrPoints[$intDOTW]['Times'][$intFirstArray]['EndTime']);
    echo '</td>';
    echo '<td>';
    echo $arrPoints[$intDOTW]['Times'][$intFirstArray]['Points'];
    echo '</td>';    
    echo '<td align="center" class="handcursor" onclick="javascript:DeleteHours('.$intFirstArray.')";>';
    echo '<img border="0" src="images/delete.gif" width="16" height="16">';          
    echo '</td>'; 

  }
  echo '<td align="center" rowspan="'.$intRowCount.'">';
  if (isset($arrPoints[$intDOTW])) {  
    echo '<img class="handcursor" border="0" src="images/add.png" width="16" height="16" Style="cursor: pointer" onclick="javascript:EditXmasPointsSub(0, '.$intDOTW.', '.$intDepartmentID.')";>';
  }
  echo '</td>';  
  
  
  
  echo '</tr>';
  if (isset($arrPoints[$intDOTW]['Times'])) {
    foreach ($arrPoints[$intDOTW]['Times'] as $intRecID => $arrTimes) {
      if ($intRecID != $intFirstArray) {
        echo '<tr>';
        echo '<td class="handcursor" ondblclick="javascript:EditXmasPointsSub('.$intRecID.', '.$intDOTW.', '.$intDepartmentID.')";>';
        echo gmdate("H:i", $arrTimes['StartTime']);
        if($arrTimes['StartTime'] >= 86400) {
          echo '*';
        }
        echo '</td>';
        echo '<td>';
        echo gmdate("H:i", $arrTimes['EndTime']);
        echo '</td>';
        echo '<td>';
        echo $arrTimes['Points'];
        echo '</td>';
        echo '<td align="center" class="handcursor" onclick="javascript:DeleteHours('.$intRecID.')";>';
        echo '<img border="0" src="images/delete.gif" width="16" height="16">';          
        echo '</td>';        
        echo '</tr>';
      }
    }
  
  }
echo '<tr>';
echo '<th height="2px" colspan= "8"';
echo '</th>';
echo '</tr>';
}
echo '</tbody>';
echo '</table>';

?>
<div id="dialog-del-hours" title="Delete A Lock" style="display:none;">
<p><span class="ui-icon ui-icon-alert" style="float:left; margin:0 7px 50px 0;"></span>Are you sure you want to Delete this Entry?.</p>
</div>

<script type="text/javascript">


function EditXmasPointsSub (id, day, departmentid) {
  $.post("page-includes/admin/xmas-points-edit-sub.php", {
    id: id,
    day: day,
    departmentid: departmentid
  },
  function(data,status){
	  $.facebox(data);            
  })  
}


function EditXmasPointsDay (day, departmentid) {
  $.post("page-includes/admin/xmas-points-edit-day.php", {
    day: day,
    departmentid: departmentid
  },
  function(data,status){
	  $.facebox(data);            
  })  
}
 
function DeleteHours(id) {
  $( "#dialog-del-hours" ).dialog({
    width:600,
    buttons: {
    "Yes": function() {
      $( this ).dialog( "close" );
      $.post("page-includes/admin/xmas-hours-delete.php", {
      id: id
    },
    function(data,status){
      ShowXmasPointsAdmin(<?php echo $intDepartmentID?>);
    });
    },
    "No": function() {
      $( this ).dialog( "close" );
    },
    }
  });
}

</script>
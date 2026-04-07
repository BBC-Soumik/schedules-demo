<?php
session_start();
include_once '../../function-includes/init.php';
include_once '../../function-includes/genericfunctions.php';
$intDepartmentID = $_REQUEST["departmentid"];
$db = OpenDatabase();
$strDepartmentName = GetDepartmentNameFromID($intDepartmentID);
$intFirstYear = date("Y") - 3;

$query = "SELECT         DescXmasPoints.id, DescXmasPoints.StaffNumber, DescXmasPoints.year, DescXmasPoints.points, DescXmasPoints.notes, 
                         Staff.Surname + N', ' + Staff.Forename AS FullName
          FROM           DescXmasPoints 
          INNER JOIN     Staff ON DescXmasPoints.StaffNumber = Staff.StaffNumber
          WHERE          (Staff.DepartmentID = $intDepartmentID) AND year >= $intFirstYear
          ORDER BY       DescXmasPoints.year DESC, Staff.Surname, Staff.Forename";
$rsXmas = sqlsrv_query($db, $query);

echo '<div class="tableheadersmall medtextboldcentre" style="position: relative; width:100%">';
echo '<br>Extra Christmas Points for '.$strDepartmentName.'<br>You can add discretionary points for people here.<br><br>';
echo '<div class="DutyCellBottomLeft" onclick="javascript:EditXmasPoints(0, '.$intDepartmentID.')";>';
echo '<table>';
echo '<tr>';
echo '<td align="right">&nbsp;&nbsp;Add New&nbsp;</td>';
echo '<td>';
echo '<img border="0" src="images/button_add.png" width="30px" height="30px"></img>';
echo '</td>';
echo '</tr>';
echo '</table>';
echo '</div>';
echo '</div>';
echo '<br>';

echo '<table class="tablesmall compact stripe" id="xmaslist" min-width="100%">';
echo '<thead>';
echo '<tr>';
echo '<th>';
echo 'Name';
echo '</th>';
echo '<th>';
echo 'Year';
echo '</th>';
echo '<th>';
echo 'Points';
echo '</th>';
echo '<th>';
echo 'Notes';
echo '</th>';
echo '<th>';
echo '</th>';
echo '</tr>';
echo '</thead>';
echo '<tbody>';
while ($row = sqlsrv_fetch_array($rsXmas)) {
  echo '<tr id="tr'.$row['id'].'">';
  echo '<td class="handcursor" ondblclick="javascript:EditXmasPoints('.$row['id'].', '.$intDepartmentID.')";>';
  echo $row['FullName'];
  echo '</td>';
  echo '<td class="handcursor" ondblclick="javascript:EditXmasPoints('.$row['id'].', '.$intDepartmentID.')";>';
  echo $row['year'];
  echo '</td>';
  echo '<td class="handcursor" ondblclick="javascript:EditXmasPoints('.$row['id'].', '.$intDepartmentID.')";>';
  echo $row['points'];
  echo '</td>';
  echo '<td class="handcursor" ondblclick="javascript:EditXmasPoints('.$row['id'].', '.$intDepartmentID.')";>';
  echo $row['notes'];
  echo '</td>';
  echo '<td align="center" class="handcursor" onclick="javascript:DeleteXmasPoints('.$row['id'].')";>';
  echo '<img border="0" src="images/delete.gif" width="16" height="16">';
  echo '</td>';
  echo '</tr>';
}
echo '</tbody>';
echo '</table>';

?>
<div id="dialog-del-points" title="Delete A Lock" style="display:none;">
<p><span class="ui-icon ui-icon-alert" style="float:left; margin:0 7px 50px 0;"></span>Are you sure you want to Delete this Entry?.</p>
</div>

<script type="text/javascript">
$(document).ready(function(){

  var table = $("#xmaslist").DataTable({
    paging: false,
    scrollY: 400,
    info:     false,
    stateSave: true,
    deferRender: true,
    scrollCollapse: true,
    "initComplete": function( settings, json ) {
    }
  });
  yadcf.init(table, [
    {column_number: 0,
      filter_type: 'text'
    },
    {column_number: 1,
      filter_type: 'text'
    },
  ]);
  $('#xmaslist tbody').on( 'click', 'tr', function () {
    if ( $(this).hasClass('selected') ) {
      $(this).removeClass('selected');
    }
    else {
      table.$('tr.selected').removeClass('selected');
      $(this).addClass('selected');
    }
  });
  if ( $.cookie("xmaslist") !== null ) {
    scrollPos = $.cookie("xmaslist");
    $('#xmaslist').closest('.dataTables_scrollBody').scrollTop(scrollPos);      
  };  
});

$('#xmaslist').closest('.dataTables_scrollBody').on('scroll', function() { 
  var currpos = $('#xmaslist').closest('.dataTables_scrollBody').scrollTop();
  $.cookie("xmaslist", currpos);
});


function EditXmasPoints (id, departmentid) {
  $.post("page-includes/admin/depts-xmas-points-edit.php", {
    id: id,
    departmentid: departmentid
  },
  function(data,status){
	  $.facebox(data);            
  })  
}
 
function DeleteXmasPoints(id) {
  $( "#dialog-del-points" ).dialog({
    width:600,
    buttons: {
    "Yes": function() {
      $( this ).dialog( "close" );
      $.post("page-includes/admin/depts-xmas-points-delete.php", {
      id: id
    },
    function(data,status){
    ShowXmasPointsExtra(<?php echo $intDepartmentID?>);
    });
    },
    "No": function() {
      $( this ).dialog( "close" );
    },
    }
  });
}


</script>
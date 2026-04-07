<?php
session_start();
include_once '../../function-includes/init.php';
include_once '../../function-includes/genericfunctions.php';
$intDepartmentID = $_REQUEST["departmentid"];

$arrPatterns = GetRotaPaternsMatch($intDepartmentID);

echo '<div class="tableheadersmall medtextboldcentre" style="position: relative; width:100%">';
echo '<br>When viewing the Underlying Rotas for a Department you can specify the Hours by matching the Duty Name with this list.<br>The match is set by the longest description first.<br><br>';
echo '</div>';
echo '<br>';
echo '<div style="width:800px; margin:0 auto; position:relative;">';
echo '<table class="tablesmall compact stripe" id="patternhours">';
echo '<thead>';
echo '<tr>';
echo '<th>';
echo 'Match';
echo '</th>';
echo '<th>';
echo 'Hours';
echo '</th>';
 echo '<th>';
echo 'Night Shit';
echo '</th>';
echo '<th>';
echo 'No Longer In Any Rota Pattern';
echo '</th>';
echo '</tr>';
echo '</thead>';
echo '<tbody>';
if (isset($arrPatterns)) {
  foreach ($arrPatterns as $strRotaName => $arrPattern) {
    echo '<tr id="tr'.$arrPattern['ID'].'">';
    echo '<td class="handcursor" ondblclick="javascript:EditPatternHours('.$arrPattern['ID'].', '.$intDepartmentID.',\''.$strRotaName.'\')";>';
    echo $strRotaName;
    echo '</td>';
    echo '<td class="handcursor" ondblclick="javascript:EditPatternHours('.$arrPattern['ID'].', '.$intDepartmentID.',"\''.$strRotaName.'\')";>';
    echo $arrPattern['Hours'];
    echo '</td>';
    echo '<td align="center" class="handcursor" ondblclick="javascript:EditPatternHours('.$arrPattern['ID'].', '.$intDepartmentID.',"\''.$strRotaName.'\')";>';
    echo '<span style="display:none">'.$arrPattern['isNight'].'</span>';
    if ($arrPattern['isNight'] == 1) {
      echo '<img border="0" src="images/green_tick.png" width="12px" height="12px">';
    }
    else {
      echo '<img border="0" src="images/red_cross.png" width="12px" height="12px">';    
    } 
    echo '</td>';    
    if (!isset($arrPattern['InRota'])) {
      echo '<td align="center" class="handcursor" onclick="javascript:DeletePatternHours('.$arrPattern['ID'].')";>';
      echo '<img border="0" src="images/delete.gif" width="16" height="16">';
    }
    else {
      echo '<td>';    
    }
    echo '</td>';
    echo '</tr>';
  }
}
echo '</tbody>';
echo '</table>';
echo '</div>';

?>
<div id="dialog-del-pattern" title="Delete A Lock" style="display:none;">
<p><span class="ui-icon ui-icon-alert" style="float:left; margin:0 7px 50px 0;"></span>Are you sure you want to Delete this Entry?.</p>
</div>

<script type="text/javascript">
$(document).ready(function(){

  var table = $("#patternhours").DataTable({
    paging: false,
    scrollY: 500,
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

  if ( $.cookie("patternhours") !== null ) {
    scrollPos = $.cookie("patternhours");
    $('#patternhours').closest('.dataTables_scrollBody').scrollTop(scrollPos);      
  };  
});

$('#patternhours').closest('.dataTables_scrollBody').on('scroll', function() { 
  var currpos = $('#patternhours').closest('.dataTables_scrollBody').scrollTop();
  $.cookie("patternhours", currpos);
});


function EditPatternHours (id, departmentid, rotaname) {
  $.post("page-includes/admin/depts-pattern-edit.php", {
    id: id,
    departmentid: departmentid,
    rotaname: rotaname
  },
  function(data,status){
	  $.facebox(data);            
  })  
}
 
function DeletePatternHours(id) {
  $( "#dialog-del-pattern" ).dialog({
    width:600,
    buttons: {
    "Yes": function() {
      $( this ).dialog( "close" );
      $.post("page-includes/admin/depts-pattern-delete.php", {
      id: id
    },
    function(data,status){
    ShowPatternHours(<?php echo $intDepartmentID?>);
    });
    },
    "No": function() {
      $( this ).dialog( "close" );
    },
    }
  });
}


</script>
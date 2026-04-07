<?php
session_start();
include_once '../../function-includes/init.php';
include_once '../../function-includes/adminfunctions.php';

$strUser = isset($_SESSION['user']['user']) && !empty($_SESSION['user']['user']) ?  $_SESSION['user']['user'] : $_COOKIE['editWeeklyUserNetLogin'];
$intDeptID = $_REQUEST['id'];

echo'<div id="filtertabs" style="width:100%">';
echo'<ul>';
echo'<li><a href="#filtertabs-1">Allocation Filters</a></li>';
echo'<li><a href="#filtertabs-2">Production View Groups</a></li>';
echo'</ul>';

echo'<div id="filtertabs-1"></div>';
echo'<div id="filtertabs-2"></div>';
echo'</div>';

?>
<div id="dialog-filter-delete" title="Information!" style="display:none;">
<p><span class="ui-icon ui-icon-alert" style="float:left; margin:0 7px 20px 0;"></span>Do you wish to delete this Filter?<br>It will also Delete the Allocate Auto View.</span></p>
</div>
<div id="dialog-group-delete" title="Information!" style="display:none;">
<p><span class="ui-icon ui-icon-alert" style="float:left; margin:0 7px 20px 0;"></span>Do you wish to delete this Group?</span></p>
</div>

<script type="text/javascript">
$(document).ready(function(){
  $(function() {
    $( "#filtertabs" ).tabs({ 
      activate : function( event, ui ) {
        var active = $( "#filtertabs" ).tabs( "option", "active" );
        switch (active) {
        case 0:
          ShowFilters(<?php echo $intDeptID?>);
          break;          
        case 1:
          ShowProdGroups(<?php echo $intDeptID?>);
          break;   
        }
      }
    });
  });

});
ShowFilters(<?php echo $intDeptID?>);

function ShowProdGroups (id) {
  $.post("page-includes/admin/deptsprodgroups.php", {
  id: id
  },
  function(data,status){
    $('#filtertabs-2').html(data);
   }
  )
}

function ShowFilters (id) {
  $.post("page-includes/admin/deptsfilters.php", {
  id: id
  },
  function(data,status){
    $('#filtertabs-1').html(data);
   }
  )
}

function getTeamFiltersList(id){
  ShowFilters(id);
}

function AddEditFilter(id, filtertype, deptid) {
  $.post("page-includes/admin/deptaddeditfilter.php", {
    id: id,
    filtertype: filtertype,
    deptid: deptid 
  },
  function(data,status){
	  $.facebox(data);
  })
}

function DeleteCombFilters(id, teamid) {
  $( "#dialog-filter-delete" ).dialog(
    {
      width:400,
      buttons: {
        "Yes": function() {
          $( this ).dialog( "close" );
            $.post("page-includes/admin/depts-delete-filter.php", {
              id: id
            },
            function(data,status){
              ShowFilters (teamid);
            });
        },
        "No": function() {
          $( this ).dialog( "close" );
        },
      }
    }
  );
}

function DeleteGroup(id, deptid) {
  $( "#dialog-group-delete" ).dialog(
    {
      width:400,
      buttons: {
        "Yes": function() {
          $( this ).dialog( "close" );
            $.post("page-includes/admin/depts-delete-group.php", {
              id: id
            },
            function(data,status){
              ShowProdGroups (deptid);
            });
        },
        "No": function() {
          $( this ).dialog( "close" );
        },
      }
    }
  );
}
 
function AddEditGroup(id, teamid) {
  $.post("page-includes/admin/deptaddeditgroup.php", {
    id: id,
    teamid: teamid 
  },
  function(data,status){
	  $.facebox(data);
  })
}

function MoveGroupPosition (id, action, deptid) {
  $.post("page-includes/admin/movegroupposition.php", {
    id: id,
    action: action
  },
  function(data,status){
    ShowProdGroups (deptid);
  })
}

function getTeamProductionFiltersList(id){
  ShowProdGroups(id);
}
</script>
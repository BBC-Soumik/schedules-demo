<?php
session_start();
include_once '../../function-includes/init.php';
include_once '../../function-includes/genericfunctions.php';

$intID = $_REQUEST['id'];
$arrHelper = GetAllocateHelpDetail ($intID);
$strUser = isset($_SESSION['user']['user']) && !empty($_SESSION['user']['user']) ?  $_SESSION['user']['user'] : $_COOKIE['editWeeklyUserNetLogin'];
$intSysAdmin = GetIsSysAdmin($strUser);

echo '<div style="width:80%; margin:0 auto; padding: 20px;  position:relative;" class="LightGrey">';
echo '<table class="tablesmallgrey" width="100%">';
echo '<tr>';
echo '<th>';
echo '<br><font size=4">Allocate Help \''.$arrHelper['Description'].'\'</font>';
echo '</th>';
if ($intSysAdmin == 1) {
  echo '<th>';
  echo '<img border="0" src="images/edit.gif" width="16" height="16" Style="cursor: pointer" onclick="javascript:EditHelper('.$intID.')";>&nbsp;&nbsp;&nbsp;';
  echo '<img border="0" src="images/add.png" width="16" height="16" Style="cursor: pointer" onclick="javascript:EditHelper(0)";>&nbsp;&nbsp;&nbsp;';
  echo '<img border="0" src="images/delete.png" width="16" height="16" Style="cursor: pointer" onclick="javascript:DeleteHelper('.$intID.')";>';
  echo '</th>';
}
echo '</tr>';
echo '</table>';
echo '<br>'.$arrHelper['Content'];   
echo '</div>';



?>

<div id="dialog-delete-helper" title="Information!" style="display:none;">
<p><span class="ui-icon ui-icon-alert" style="float:left; margin:0 7px 20px 0;"></span>Do you wish to delete this Helper?</p>
</div>


<script type="text/javascript">
function EditHelper(id) {
  $.post("page-includes/admin/system-allocate-help.php", {
    id: id  
  },
  function(data,status){
    {
      $('#content').html(data);
    }
  });
}

function DeleteHelper(id) {
  $( "#dialog-delete-helper" ).dialog(
  {
    width: 600, 
    buttons: {
      "Yes": function() {
        $( this ).dialog( "close" );
        $.post("page-includes/admin/delete-allocate-help.php", {
        id: id
      },
      function(data,status){
        FillMenu();
        location = 'index.php';
      });
      },
      "No": function() {
       $( this ).dialog( "close" );
      },
      }
    }
  );
}
</script>

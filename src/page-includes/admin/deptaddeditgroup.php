<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start(); 
}
include_once '../../function-includes/init.php';
include_once '../../function-includes/DBHelper.php';
include_once '../users/process/classUserSetup.php';
$pdo = OpenDBLinkA7();
$intID = $_POST['id'];
$intTeamID = $_POST['teamid'];

$setupObj = new classUserSetup();
$arrStaffTeams=[];
$arrUsersTeamdata = json_decode($setupObj->getUserSetupByIdNetlogin($type='menu'), true);
if (isset($arrUsersTeamdata["Teams"])) {
  $arrStaffTeams = $arrUsersTeamdata["Teams"];
}

if (isset($_POST['Update'])) {
  $strDescription = $_POST['description'];
  $strFilter = $_POST['filter'];
  $intSchedulingTeamId = $_POST['SchedulingTeamId'];
 
  $strQuery = "exec [dbo].[usp_mod_Prodviewgroups] ?,?,?,?";
  $stmt = $pdo->prepare($strQuery);
  $stmt->bindParam(1, $intID, PDO::PARAM_INT);
  $stmt->bindParam(2, $intSchedulingTeamId, PDO::PARAM_INT);
  $stmt->bindParam(3, $strDescription, PDO::PARAM_STR);
  $stmt->bindParam(4, $strFilter, PDO::PARAM_STR);
  $stmt->execute();
  $row = $stmt->fetch(PDO::FETCH_ASSOC);
}
else {
  if ($intID == 0) {
    $strDescription = '';
    $strFilter = '';
    $intSchedulingTeamId  = '';
  }
  else {

    $strQuery = "exec [dbo].[usp_get_Prodviewgroups] ?";
    $stmt = $pdo->prepare($strQuery);
    $stmt->bindParam(1, $intID, PDO::PARAM_INT);
 
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    $strDescription = $row['Description'];
    $strFilter  = $row['Filter'];
    $intSchedulingTeamId  = $row['SchedulingTeamId'];
  }


  echo '<form id="neweditgroup">';
  echo '<table width="700px" class="tablesmalltidy">';
  echo '<tr>';   
  if ($intID == 0) {
    echo '<td colspan="4" class="tableheadersmall smalltextbold"><br>New Group<br><br></td>';
  }
  else {
      echo '<td colspan="4" class="tableheadersmall smalltextbold"><br>Editing Group<br><br></td>';  
  }

  echo '</tr>';  
  
  echo '<tr>';
  echo '<th width="250px">Scheduling Team</th>';
  echo '<td>';
  echo '<select name="SchedulingTeamId">';
  echo '<option value="">Select Scheduling Team</option>';
  if(!empty($arrStaffTeams)){
    foreach($arrStaffTeams as $teamIdKey => $teamIdVal){
      if($teamIdVal['SchedulingTeamAdmin'] == 1 ){
        if($intTeamID == $teamIdKey){
          echo '<option value="'.$teamIdKey.'" selected="selected">'.$teamIdVal['schedulingTeamName'].'</option>';
        } else {
          echo '<option value="'.$teamIdKey.'">'.$teamIdVal['schedulingTeamName'].'</option>';
        }
      }
    }
  }
  echo '</select>';
  echo '</td>';
  echo '</tr><tr>';
  echo '<th width="250px">Description</th>';
  echo '<td><input type="text" name="description" size="50" value="'.$strDescription.'"></td></tr>';
  
  echo '<tr><th>Duty Contains</th>';  
  echo '<td><input type="text" name="filter" size="50" value="'.$strFilter.'"></td></tr>';
 
  echo '<tr><td>&nbsp;</td>';
  echo '<td><input type="submit" value="Update" name="Update">';
  echo '&nbsp;&nbsp;<input type="button" value="Cancel" onclick="cancel()"></td></tr>';
  echo '</table>';
  echo '<input type="hidden" name="id" value="'.$intID.'">';
  echo '<input type="hidden" name="deptid" value="'.$intTeamID.'">';
  echo '</form> ';
?>

<script type="text/javascript">
  $('document').ready(function(){
    $('#neweditgroup').validate({
      rules:{
        "description":{
          required:true,
        },
        "filter":{
          required:true,
        },
      },
        submitHandler: function(form) {
          $('input[type="submit"]').prop('disabled', true);
          $.ajax({type:'POST', url: 'page-includes/admin/deptaddeditgroup.php', data:$('#neweditgroup').serialize(), success: function(data) {
            $.facebox.close();
            ShowProductionViewGroupFilters(<?php echo $intTeamID?>);         
          }});
        }   
    })
  });

</script>
<?php
 }
?>
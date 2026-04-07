<?php
include_once '../../function-includes/init.php';
include_once '../../function-includes/genericfunctions.php';

$db = OpenDatabase(); 
$intID = $_REQUEST['id'];




if (isset($_REQUEST['submit'])) {
  $strSubmitMessage = escapeSingleQuotes(htmlspecialchars_decode($_REQUEST['message']));
  $strSubmitDescription = $_REQUEST['description'];
  if ($intID == 0) {
  $strQuery = "INSERT INTO    AllocateDocuments
                              (Description, ContentText)
               VALUES         ('$strSubmitDescription', '$strSubmitMessage');
               SELECT         SCOPE_IDENTITY() as computed";
      $results = sqlsrv_query($db, $strQuery);
      $intID = sql_last_insert_id($results);  
  }
  else {
   $strQuery = "UPDATE     AllocateDocuments
                SET        Description = '$strSubmitDescription', 
                           ContentText = '$strSubmitMessage'
                WHERE   (ID = $intID)";
                
    sqlsrv_query($db, $strQuery);              
  }

  
  echo $intID;
}
else {
  $arrHelper = GetAllocateHelpDetail ($intID);
  
  echo '<div class="tableheadersmall medtextboldcentre" style="position: relative; width:100%">'; 
  echo '<br>Allocate Help <br><br>';
  echo '</div>';
  
  echo '<br>';
    
  echo '<form id="allocatehelp">'; 
  echo '<input type="hidden" name="id" value="'.$intID.'">';  
  echo '<table class="tablesmalltidy" width="100%">';
  echo '<tr>';
  echo '<td>';
  echo 'Description (appears on Menu)';
  echo '</td>';
  echo '<td>';
  echo '<input id="Title" id="description" name="description" type="text" size="40" value="'.$arrHelper['Description'].'" />';
  echo '</td>';
  echo '</tr>';
  
  
  echo '<tr>';
  echo '<td colspan="2">';
  echo '<textarea rows="12" id="message" name="message" cols="60">'.$arrHelper['Content'].'</textarea>';
  echo '</td>';
  echo '</tr>';
  echo '<tr>';
  echo '<td>';
  echo '<input name="submit" type="submit" value="Update">';
  echo '</td>';
  echo '</tr>';
  
  echo '</table>';
  

  echo '</form>'; 

?>

<script type="text/javascript">
$('document').ready(function(){
  $('#allocatehelp').validate({
    rules:{
      "description":{
        required:true,
      }
    },
    submitHandler: function(form) {
      $.ajax({type:'POST', url: 'page-includes/admin/system-allocate-help.php', data:$('#allocatehelp').serialize(), success: function(data) {
         FillMenu();
         ShowAllocateHelp(1)
      }});
    }
  })
});

$('#message').jqte();

</script>
<style>
.jqte_editor{height:350px;max-height:500px;}
</style>
<?php
}
?>
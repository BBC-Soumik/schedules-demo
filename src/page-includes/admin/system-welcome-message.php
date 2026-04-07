<?php
include_once '../../function-includes/init.php';
include_once '../../function-includes/genericfunctions.php';

$db = OpenDatabase(); 
if (isset($_REQUEST['submit'])) {
  $strSubmitMessage = $_REQUEST['message'];
  if ($strSubmitMessage == '') {
    $strQuery = "UPDATE        messages
                 SET           messagecontent = NULL
                 WHERE        (messsageid = 1)";  
  
  }
  else {
    $strQuery = "UPDATE        messages
                 SET           messagecontent = '$strSubmitMessage'
                 WHERE        (messsageid = 1)";
  
  }
 
sqlsrv_query($db, $strQuery);
}

  $strQuery = "SELECT messagecontent FROM messages WHERE messsageid = 1";
  $rsEdited = sqlsrv_query($db, $strQuery);

  if (sqlsrv_has_rows($rsEdited)) {
    $row = sqlsrv_fetch_array($rsEdited);
    $strMessage = $row['messagecontent'];
  }
  else {
    $strMessage = '';
  }

echo '<div class="tableheadersmall medtextboldcentre" style="position: relative; width:100%">'; 
echo '<br>Welcome Message.<br>The Welcome message appears when someone visits this site<br><br>';
echo '</div>';

echo '<br>';
  
echo '<form id="welcome">';  
echo '<table class="tablesmalltidy" width="100%">';
echo '<tr>';
echo '<th valign="top" width="150px">';
echo 'Current Message';
echo '</th>';
echo '<td>';
echo nl2br($strMessage);
echo '</td>';
echo '</tr>';

echo '<tr>';
echo '<th valign="top" width="150px">';
echo 'Change Message';
echo '</th>';
echo '<td>';
echo '<textarea rows="4" name="message" cols="60">'.$strMessage.'</textarea>';
echo '</td>';
echo '</tr>';

echo '<tr>';
echo '<td>';
echo '</td>';
echo '<td>';
echo '<input name="submit" type="submit" value="Update">';
echo '</td>';
echo '</tr>';

echo '</table>'; 
echo '</form>'; 



?>

<script type="text/javascript">
$('document').ready(function(){
  $('#welcome').validate({
    submitHandler: function(form) {
      $.ajax({type:'POST', url: 'page-includes/admin/system-welcome-message.php', data:$('#welcome').serialize(), success: function(data) {
        $('#systemoptiontabs-7').html(data);
      }});
    }
  })
});


</script>
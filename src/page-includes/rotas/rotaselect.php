<?
session_start();

include_once '../../function-includes/genericfunctions.php';
include_once '../../function-includes/DBHelper.php';
include_once '../../function-includes/DB_Functions.php';
$intAreaID = $_SESSION['user']['AreaID'];
$rsRotas = ListAllRotas($intAreaID);  


echo '<br>';
echo '<table border="0">';
echo '<tr>';
echo '<td width="250px">Rota Patterns</td>';
echo '<td width="300px" align="right">Please Choose a Rota</td>';
echo '<td width="100px">';
echo '<select name="RotaName" id="SelRotaName">';  
while ($row = mssql_fetch_array($rsRotas)) {
  echo '<option onclick="javascript:ShowRotaDetails('.$row['id'].', 1)" value="'.$row['id'].'">'.$row['RotaName'].'</option>';
}  
echo '</select>';    
echo '</td>';
echo '</tr>';
echo '</table>';
echo '<br>';
?>



<script type="text/javascript"> 
$(function() {
  $( ".selector" ).selectmenu({
    change: function( event, ui ) {
      var value = $(this).val();
      ShowRotaDetails(value, 1);
    }
  });
})




</script>


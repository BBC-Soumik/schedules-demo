<?
session_start();

include_once '../../function-includes/genericfunctions.php';
include_once '../../function-includes/DBHelper.php';
include_once '../../function-includes/DB_Functions.php';
$intAreaID = $_SESSION['user']['AreaID'];
$rsPeople = GetUserAreaPeopleList($intAreaID);  


echo '<br>';
echo '<table border="0">';
echo '<tr>';
echo '<td width="250px">Rota Patterns</td>';
echo '<td width="300px" align="right">Please Choose a Person</td>';
echo '<td width="100px">';
echo '<select name="PersonName" id="SelPersonName">';  
while ($row = mssql_fetch_array($rsPeople)) {
  echo '<option onclick="javascript:ShowPersonDetails('.$row['TeamworkStaffID'].')" value="'.$row['TeamworkStaffID'].'">'.$row['Fullname'].'</option>';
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
	ShowPersonDetails(value);
      }
    });
  });

</script>


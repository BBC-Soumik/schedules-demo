<?php
if (session_status() == PHP_SESSION_NONE) {
  session_start(); 
}
date_default_timezone_set('UTC');
include_once '../../../function-includes/init.php';
include_once '../../../function-includes/genericfunctions.php';
include_once '../../../function-includes/AllocationsFunctionsEditing.php';
include_once '../weekly/service/AllocationService.php';
$allocService = new AllocationService();
$pdo = OpenDBLinkA7();
$strUser = isset($_SESSION['user']['user']) && !empty($_SESSION['user']['user']) ?  $_SESSION['user']['user'] : $_COOKIE['editWeeklyUserNetLogin'];
$username = $_SESSION['user']['FullName'];
$allocationId = $_POST['dutyid'];
$teamId = $_POST['teamId']?? 0;
$callerpagename = $_POST['pagename'] ?? 'daily';
$curdate =$strCurrentDate?? 0;
$isShiftleader = $_POST['isShiftleader'];   
$arr = GetAllocationsDetailsByAllocationId($allocationId, 0);
$week = $arr['WeekNumber'];

echo '<div class="ui-dialog ui-widget ui-widget-content ui-corner-all ui-front ui-dialog-buttons ui-draggable" style="display: block; height: auto; width: 400px; z-index: 101;" >
    <div class="ui-dialog-titlebar ui-widget-header ui-corner-all ui-helper-clearfix">
    <span id="ui-id-5" class="ui-dialog-title">Please Confirm</span>
    </div>
    <div style=" overflow:hidden; width: auto; min-height: 0px; max-height: none; height: 58px;" class="ui-dialog-content ui-widget-content">
    <p><span class="ui-icon ui-icon-alert" style="float:left; margin:0 7px 20px 0;"></span>
    Are you sure that you want to unassign this duty and associated jobs?</p>
    <input type="hidden" name="callerpagename" id="callerpagename" value="'.$callerpagename .'" readonly>
  </div>
  <div class="ui-dialog-buttonpane ui-widget-content ui-helper-clearfix">
    <div class="ui-dialog-buttonset">
      <input type="button" value="Unassign" onclick="confirm()">
      <input type="button" value="Cancel" onclick="cancel()">
    </div>
  </div>
</div>';
?>
<script>
function confirm() {
	 $.ajax({
        type: 'POST',
        url: 'page-includes/allocations/edits/unassign-alloc-duty.php',
        data: {
            'dutyid':  <?php echo $allocationId?>,
			'teamId': <?php echo $teamId?>,
			'action': 1,
			'isShiftleader': <?php echo $isShiftleader;?>
        },
        success: function (data,status) {
            $.facebox.close();
            if ($('#callerpagename').val() == 'production') {
              ShowAllocationsDuties(<?php echo $teamId?>, $('#strCurrentDate').val());
            } else {
              ShowDailyAllocations(<?php echo $teamId ?>, $('#strCurrentDate').val());
            }
	    },
        error:function (data) {
        }
    });
}

function cancel() {
  $.facebox.close();
}
</script>

<?php

if ($_REQUEST['action'] == 1) {
  try {
	$allocationInfor=[];
	if ($allocationId !=0)  {
		$allocationInfor = getAssignUserInformation($allocationId);
	}
	$assigned_allocationInfor=[];
	$unassigned_allocationInfor=[];
	if (!empty($allocationInfor)) {
		foreach ($allocationInfor as $key => $rowData) {
				$unassigned_allocationInfor = $rowData;
		}
	}
	$query1 = "select ChargingDutyDate, DisplayFirstname, DisplayLastname, DutyName, EstablishCode, EstablishCodeDescription, IsActual, ActivityCodeName, AC.Description, UnitPrice, ChargeWbsCodeName, EstablishCode, EstablishCodeDescription, Comments, Contact, Telephone, Quantity from ChargingDutyMapping_Link cdml INNER JOIN EstablishCode EC ON EC.EstablishCodeId = cdml.EstabCodeId INNER JOIN ActivityCode AC ON AC.ActivityCodeId = cdml.ActivityCodeId INNER JOIN ChargeWbsCode CWC ON CWC.ChargeWbsCodeId = cdml.ChargeCodeId INNER JOIN Allocations AL ON AL.ID = cdml.AllocationId INNER JOIN ScheduledPeople SP ON SP.ScheduledPersonID = cdml.PersonId where cdml.AllocationId = $allocationId";
	$stmt1 = $pdo->prepare($query1);
	$stmt1->execute();
	$chargingResult = $stmt1->fetchAll(PDO::FETCH_ASSOC);
    $sql = "exec [dbo].[usp_Edit_Allocations] ?,?,?, @IsShiftleader=".$_REQUEST['isShiftleader'];
	$stmt = $pdo->prepare($sql);
    $stmt->bindValue(1, 'UNASSIGN', PDO::PARAM_STR);
    $stmt->bindValue(2, $strUser, PDO::PARAM_STR);
	$stmt->bindValue(3, $allocationId, PDO::PARAM_INT);
    $result = $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
	if ($_REQUEST['isShiftleader']==1){
		/* publish  allocation by shiftleadeer */
		$query = "exec [dbo].[usp_mod_PublishIndividulAllocations] ?,?,?";
		$stmt = $pdo->prepare($query);
		$stmt->bindValue(1, $week, PDO::PARAM_INT);
		$stmt->bindValue(2, $_REQUEST['teamId'], PDO::PARAM_INT);
		$stmt->bindValue(3, $allocationId, PDO::PARAM_INT);
		$stmt->execute();
	}
	
	  if((empty($result['errorMessage'])) && (count($chargingResult) > 0) && ($_REQUEST['isShiftleader']=="1"))
	  {
			$chargingDate = date('d/m/Y', strtotime($chargingResult[0]['ChargingDutyDate']));
			$query2 = "select Email, schedulingTeamName from schedulingTeams where schedulingTeamId = $teamId";
			$stmt2 = $pdo->prepare($query2);
			$stmt2->execute();
			$emailResult = $stmt2->fetch(PDO::FETCH_ASSOC);
			$chargingResult1 = $chargingResult[0];
			$mail = new PHPMailer\PHPMailer\PHPMailer();
			$mail->isSMTP();
			$mail->SMTPDebug = 0;
			$mail->Host = getenv('SMTP_HOST');
			$mail->Port = 25;
			$mail->setFrom('noreply@bbc.co.uk', 'Allocate');
			$mailAdd = $emailResult['Email'];
			$schedulingTeamName = $emailResult['schedulingTeamName'];
			$arrMailAdd = explode(";", $mailAdd);
			for($intCount = 0; $intCount < count($arrMailAdd); $intCount++)
			{
			  $mail->addAddress($arrMailAdd[$intCount ]);
			}
			$mail->Subject = "Charging on $chargingDate for $schedulingTeamName has been deleted because a Shiftleader swapped or unassigned a duty";
			$dutyName = $unassigned_allocationInfor['DutyName'];
			require_once 'ChargingEmail.php';
			$mail->AddEmbeddedImage(getenv('PO_BANNER'), 'pobanner', 'po_banner.png');
            $mail->AddEmbeddedImage(getenv('BBC_LOGO'), 'bbclogo', 'bbc_logo.png');
            $htmlStr = '<style>'.file_get_contents(getenv('EMAIL_CSS')).'</style>
            <body><img alt="Banner" src="cid:pobanner" /><br><br>'.$html;
			$mail->msgHTML($htmlStr);
			$mail->send();
	  }
	require_once 'emailNotificationOnAssign.php';
    return json_encode($result);
  } catch(Exception $e) {
    logger()->critical('DB error', (array) $e);
  }
}
?>


 <?php
include_once '../../../function-includes/helpers.php';
include_once '../../../function-includes/allocationsfunctions.php';
include_once '../../../function-includes/leavefunctions.php';
include_once '../../../function-includes/genericfunctions.php';
include_once '../../../function-includes/AllocationsFunctionsEditing.php';
include_once '../../../function-includes/common/classCommonDBFunctions.php';
include_once '../weekly/service/AllocationService.php';
$allocService = new AllocationService();
$commonObj = new classCommonDBFunctions();
$allocationId = $_POST['allocationId'] ?? 0;
$intReason = $_POST['action'];
$isEdited = $_POST['isEdited'] ?? 0;
$teamId = $_POST['teamId'] ?? 0;
$isShiftleader = $_POST['isShiftleader'] ?? 0;
$Allocationinfo = getAssignUserInformation($allocationId);
$Allocation_and_staff_info = $Allocationinfo[0] ?? '';
$Allocation_and_staff_info['type'] = 'absent';

$row = GetAllocationsById($allocationId);//publish
$week = $row['WeekNumber'];
$editype='MARKABSENT';
//MarkAbsent
$markdutyabsent = makeDutyAbsentSickLeave($allocationId,$teamId,$week,$isShiftleader,$editype);
echo $markdutyabsent ;
$checkResult = json_decode($markdutyabsent, true);
if ($checkResult['strstatus'] == '1') {
	include_once 'emailNotificationOnAbsent.php';
}
<?php
include_once '../../../function-includes/allocationsfunctions.php';
include_once '../../../function-includes/genericfunctions.php';
include_once '../../../function-includes/AllocationsFunctionsEditing.php';
include_once '../weekly/service/AllocationService.php';
$allocService = new AllocationService();
$oldAllocationId = $_POST['oldAllocationId'] ?? 0;
$scheduledPerson = $_POST['scheduledPerson'] ?? 0;
$swapAllocationID = $_POST['swapAllocationId'] ?? 0;
$intTeamID = $_POST['intTeamID'] ?? 0;
$allocationsIDs = $oldAllocationId .", ".$swapAllocationID;
$allocationInfor=[];
if (($oldAllocationId !=0) && ($swapAllocationID != 0)) {
    $allocationInfor = getAssignUserInformation($allocationsIDs);
}
$assigned_allocationInfor=[];
$unassigned_allocationInfor=[];
if (!empty($allocationInfor)) {
    foreach ($allocationInfor as $key => $rowData) {
        if ($rowData['ID'] == $oldAllocationId) {
            $rowData['isSwap'] = 1;
            $unassigned_allocationInfor = $rowData;
        }
        if ($rowData['ID'] == $swapAllocationID) {
            $assigned_allocationInfor = $rowData;
        }
    }
}
echo markAllocationCover($oldAllocationId, $scheduledPerson, $swapAllocationID, $intTeamID);
require_once 'emailNotificationOnAssign.php';
<?php
date_default_timezone_set('UTC');
if (session_status() == PHP_SESSION_NONE) {
	session_start();
}
ini_set("zlib.output_compression", 1);
include_once '../../../function-includes/init.php';
include_once '../../../function-includes/genericfunctions.php';

$pdo = OpenDBLinkA7();
$allocationId = $_REQUEST['dutyid'];
$isAttention = $_REQUEST['isAttention'];
$isEdited = $_REQUEST['isEdited'];
$parentAllocId = $_REQUEST['parentId'];

$isAttention = ($isAttention == 0) ? 1 : 0;

try {
    $userId = isset($_SESSION['user']['UserID']) && !empty($_SESSION['user']['UserID']) ? $_SESSION['user']['UserID'] : $_COOKIE['editWeeklyUserId'];
    $username = $_SESSION['user']['FullName'];
    $status = 1;
    $strstatus = 'success';
    $sql = "exec [dbo].[usp_mod_MarkUnmarkAttentionAllocation] ?,?,?,?,?,?";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(1, $allocationId, PDO::PARAM_INT);
    $stmt->bindValue(2, $isAttention, PDO::PARAM_INT);
    $stmt->bindParam(3, $userId, PDO::PARAM_INT);
    $stmt->bindParam(4, $username, PDO::PARAM_STR);
    $stmt->bindParam(5, $status, PDO::PARAM_INT);
    $stmt->bindParam(6, $strstatus, PDO::PARAM_STR);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo json_encode($result);
} catch(PDOException $e) {
    logger()->critical('DB error', (array) $e);
}


  


  
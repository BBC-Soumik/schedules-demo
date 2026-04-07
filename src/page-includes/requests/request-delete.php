<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start(); 
}
include_once '../../function-includes/init.php';
include_once '../../function-includes/genericfunctions.php';
$id = $_REQUEST['id'] ?? 0;
$strHistory = escapeSingleQuotes("<hr>Deleted on ".date("jS M Y \a\t H:i")." by ".$_SESSION['user']['FullName']);
try {
    $pdo = OpenDBLinkA7();
    $query = "UPDATE Requests SET Approved = 0, Deleted = 1,History = CONCAT(ISNULL(History,''), '$strHistory'), unlikely = 0 WHERE (ID = :ID)";
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':ID', $id, PDO::PARAM_INT);
    $stmt->execute();
} catch(Exception $e) {
    logger()->critical('DB Error', (array) $e);
}
?>
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start(); 
  }
include_once '../../function-includes/init.php';
include_once '../../function-includes/genericfunctions.php';
$intID = $_REQUEST['id'];
$pdo = OpenDBLinkA7();
$strHistory = "<hr>Lock deleted on ".date("jS M Y \a\t H:i")." by ".$_SESSION['user']['FullName'].".<br>";

$strHistory = escapeSingleQuotes($strHistory);  

$strQuery = "UPDATE   LockRequests
             SET      deleted = 1, 
                      History = CONCAT(ISNULL(History,''), :strHistory)
             WHERE    (ID = :intID)";
try { 
   $stmt = $pdo->prepare($strQuery);
   $stmt->bindParam(':strHistory',$strHistory, PDO::PARAM_STR);
   $stmt->bindParam(':intID',$intID, PDO::PARAM_INT); 
   $stmt->execute();
  } catch(Exception $e) {
    logger()->critical('DB Error', (array) $e);
   }          
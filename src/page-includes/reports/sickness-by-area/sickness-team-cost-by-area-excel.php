<?php
if (session_status() === PHP_SESSION_NONE) {
	session_start();
}
require_once '../../../function-includes/PHPExcel/classes/PHPExcel.php';
$colName = ['A','B','C','D'];

$objPHPExcel = new PHPExcel();
$objPHPExcel->getActiveSheet()->setCellValue('A1', 'Area');
$objPHPExcel->getActiveSheet()->setCellValue('B1', 'Home Scheduling Team');
$objPHPExcel->getActiveSheet()->setCellValue('C1', 'Sickness Percentage');
$objPHPExcel->getActiveSheet()->setCellValue('D1', 'Sickness Cost');
foreach($colName as $name) {
	$objPHPExcel->getActiveSheet()->getColumnDimension($name)->setAutoSize(true);
}
$objPHPExcel->getActiveSheet()->getStyle("A1:D1")->getFont()->setBold(true);

$rowCounter = 2;
foreach(json_decode($_REQUEST['exportData'], true) ?? [] as $exportData) {
	$objPHPExcel->getActiveSheet()->setCellValue('A' . $rowCounter, html_entity_decode($exportData[0]));
	$objPHPExcel->getActiveSheet()->setCellValue('B' . $rowCounter, $exportData[1]);
	$objPHPExcel->getActiveSheet()->setCellValue('C' . $rowCounter, strip_tags($exportData[2]));
	$objPHPExcel->getActiveSheet()->setCellValue('D' . $rowCounter, $exportData[3]);
	$objPHPExcel->getActiveSheet()
    ->getStyle('C' . $rowCounter . ':' . 'D' . $rowCounter)
    ->getAlignment()
    ->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_RIGHT);
	$rowCounter++;
}

header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment;filename="SicknessTeamCostByAreaReport.xls"');
header('Cache-Control: max-age=0');
// If you're serving to IE 9, then the following may be needed
header('Cache-Control: max-age=1');

// If you're serving to IE over SSL, then the following may be needed
header('Expires: Mon, 26 Jul 1997 05:00:00 GMT'); // Date in the past
header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT'); // always modified
header('Cache-Control: cache, must-revalidate');
header('Pragma: public'); // HTTP/1.0

$objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel5');
$objWriter->save('php://output');
?>
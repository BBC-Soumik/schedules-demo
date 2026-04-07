<?php
 session_start();
include_once '../../function-includes/init.php';
include_once '../../function-includes/genericfunctions.php';
include_once '../../function-includes/leavefunctions.php';
include_once '../../function-includes/allocationsfunctions.php';
include_once '../../function-includes/reports-functions.php';
require_once '../../function-includes/PHPExcel/classes/PHPExcel.php';
$intTeamID = $_REQUEST['teamId'];
$strStartDate = $_REQUEST['sDate'];
$strEndDate = $_REQUEST['eDate'];
if (isset($_SESSION["reports"]["sortcodesick$intTeamID"])) {
  // Is the session set?
  $strSortcodeFilter = $_SESSION["reports"]["sortcodesick$intTeamID"];    
}
else {
  $strSortcodeFilter = '';  
}
$strDepartmentName = GetDepartmentNameFromID($intTeamID);
$strTeam = '';

$arrCollated = getSicknessReport($intTeamID, $strStartDate, $strEndDate);

  if(isset($arrCollated)) {
    $intLine = 0;
    foreach ($arrCollated as $sn => $record) {
      if ($record['DaysUnavailable'] > 0) {
        $arrLines[$intLine][0] = $record['DisplayName'];
        $arrLines[$intLine][1] = $strDepartmentName;
        $arrLines[$intLine][2] = $record['DaysUnavailable'];
        $arrLines[$intLine][3] = $record['WeeksSick'];        
        $arrLines[$intLine][4] = $record['Occurrences'];
        $arrLines[$intLine][5] = round($record['TotalHoursSick']/3600, 2);
        $arrLines[$intLine][6] = $record['TotalDaysWorked'];
        $percent = $record['Percentage'];
        $arrLines[$intLine][7] = $percent.'%';        
        $arrLines[$intLine][8] = date("jS F Y", strtotime($record['MaxDutyDate']));

        $intLine++;
      }
      
    }
  }

$objPHPExcel = new PHPExcel();
$strHeader = "Sickness Report for $strDepartmentName";
// Set document properties
$objPHPExcel->getProperties()->setCreator("Allocate")
							 ->setLastModifiedBy("Allocate")
							 ->setTitle($strHeader);

$objPHPExcel->setActiveSheetIndex(0);

$objPHPExcel->getActiveSheet()
->getStyle('A1:J1')
->applyFromArray (
    array(
        'fill' => array(
            'type' => PHPExcel_Style_Fill::FILL_SOLID,
            'color' => array('rgb' => 'AD0102')
        )
        
    )
);

$objPHPExcel->getActiveSheet()
->getStyle('A2:J2')
->applyFromArray (
    array(
        'fill' => array(
            'type' => PHPExcel_Style_Fill::FILL_SOLID,
            'color' => array('rgb' => 'EEEEEE')
        )
        
    )
);

$objPHPExcel->getActiveSheet()
->getStyle('A1:I1000')
->applyFromArray(
    array(
       'alignment' => array(
        'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_LEFT,
        'vertical' => PHPExcel_Style_Alignment::VERTICAL_TOP,
        'wrap' => true
        )
        
    )
);

$objPHPExcel->getActiveSheet()
->getStyle('J1:I1000')
->applyFromArray(
    array(
       'alignment' => array(
        'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_RIGHT,
        'vertical' => PHPExcel_Style_Alignment::VERTICAL_TOP,
        'wrap' => true
        )
        
    )
);

// The Names
$strEndCell = 'C'.(count($arrLines) + 2);
$objPHPExcel->getActiveSheet()
->getStyle("A3:$strEndCell")
->applyFromArray (
    array(
        'fill' => array(
            'type' => PHPExcel_Style_Fill::FILL_SOLID,
            'color' => array('rgb' => 'EEEEEE')
        ),
        'font'  => array(
            'color' => array('rgb' => '000000')
        ),
       'alignment' => array(
           'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_LEFT,
           'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER
        ),
        'borders' => array(
            'allborders' => array(
                'style' => PHPExcel_Style_Border::BORDER_THIN,
                'color' => array('rgb' => 'FFFFFF')
            )                         
         )
    )
);


//Foramt ColJ as text....
$strEndCell = 'J'.(count($arrLines) + 2);
$objPHPExcel->getActiveSheet()
    ->getStyle("J3:$strEndCell")
    ->getNumberFormat()    
    ->setFormatCode(
        PHPExcel_Style_NumberFormat::FORMAT_TEXT
    );

$styleArray = array(
    'font'  => array(
        'bold'  => true,
        'color' => array('rgb' => 'FFFFFF'),
        'size'  => 10,
        'name'  => 'Verdana'        
    )    
);
if ($strTeam != '') {
 $strHeader.= " and Team '$strTeam'";
}
$strHeader.= "\nBetween Dates ".date("jS F Y", strtotime($strStartDate))."-".date("jS F Y", strtotime($strEndDate));
 
$objPHPExcel->getActiveSheet()->getStyle('A1')->applyFromArray($styleArray);
$objPHPExcel->getActiveSheet()->getStyle('A1')->getAlignment()->setWrapText(true);
$objPHPExcel->getActiveSheet()->mergeCells('A1:J1');
$objPHPExcel->getActiveSheet()->getRowDimension('1')->setRowHeight(40);
$objPHPExcel->getActiveSheet()->setCellValue('A1', $strHeader);

// Set The widths
$objPHPExcel->getActiveSheet()->getStyle("A1")->getFont()->setSize(12);

$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setWidth(25);
$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setWidth(25);
$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setWidth(25);
$objPHPExcel->getActiveSheet()->getColumnDimension('D')->setWidth(20);
$objPHPExcel->getActiveSheet()->getColumnDimension('E')->setWidth(20);
$objPHPExcel->getActiveSheet()->getColumnDimension('F')->setWidth(20);
$objPHPExcel->getActiveSheet()->getColumnDimension('G')->setWidth(20);
$objPHPExcel->getActiveSheet()->getColumnDimension('H')->setWidth(20);
$objPHPExcel->getActiveSheet()->getColumnDimension('I')->setWidth(30);
// Do the Days and dates
$objPHPExcel->getActiveSheet()->setCellValue('A2', 'Name');
$objPHPExcel->getActiveSheet()->setCellValue('B2', 'Team');
$objPHPExcel->getActiveSheet()->setCellValue('C2', 'Days Unavailable/Sick');
$objPHPExcel->getActiveSheet()->setCellValue('D2', 'Weeks Sick');
$objPHPExcel->getActiveSheet()->setCellValue('E2', 'Occurences');
$objPHPExcel->getActiveSheet()->setCellValue('F2', 'Hours');
$objPHPExcel->getActiveSheet()->setCellValue('G2', 'Worked Days');
$objPHPExcel->getActiveSheet()->setCellValue('H2', 'Percentage');
$objPHPExcel->getActiveSheet()->setCellValue('I2', 'Most Recent');

$activeSheet = $objPHPExcel->getActiveSheet();
$activeSheet->fromArray($arrLines, NULL, 'A3');


// Redirect output to a client’s web browser (Excel5)
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment;filename="TeamSicknessReport.xls"');
header('Cache-Control: max-age=0');
// If you're serving to IE 9, then the following may be needed
header('Cache-Control: max-age=1');

// If you're serving to IE over SSL, then the following may be needed
header ('Expires: Mon, 26 Jul 1997 05:00:00 GMT'); // Date in the past
header ('Last-Modified: '.gmdate('D, d M Y H:i:s').' GMT'); // always modified
header ('Cache-Control: cache, must-revalidate'); // HTTP/1.1
header ('Pragma: public'); // HTTP/1.0

$objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel5');
$objWriter->save('php://output');

?>



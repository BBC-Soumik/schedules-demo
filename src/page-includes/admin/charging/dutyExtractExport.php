<?php
$pageid = 19;
session_start();
include_once '../../../function-includes/testaccess.php';
require_once '../../../function-includes/DBHelper.php';
require_once '../../../function-includes/PHPExcel/classes/PHPExcel.php';
require_once '../../allocations/weekly/service/AllocationService.php';
$pdo = OpenDBLinkA7();

$userID = isset($_SESSION['user']['UserID']) && ($_SESSION['user']['UserID'] != '') ? $_SESSION['user']['UserID'] :  $_COOKIE['editWeeklyUserId'];
$service = new AllocationService();
if (!empty($_GET['schedulingTeam']))
{
    $schedulingTeam         = $_GET['schedulingTeam'];
    $weekFrom               = $_GET['weekFrom'];
    $weekTo                 = $_GET['weekTo'];
    $ExtractDays            = $_GET['ExtractDays'];
    $extractFilter          = $_GET['extractFilter'];
    $includeLeave           = $_GET['includeLeave'];
    $includeJobData         = $_GET['includeJobData'];
    $reportType             = $_GET['reportType'];
    $extractGroup1          = $_GET['extractGroup1'];
    $extractGroup2          = $_GET['extractGroup2'];
    $staffNumber            = $_GET['staffNumber'];
    $staffNumberVal         = $_GET['staffNumberVal'];
    $extractJob             = $_GET['extractJob'];
    $extractJobVal          = trim($_GET['extractJobVal']);
    $extractProgramme       = $_GET['extractProgramme'];
    $extractProgrammeVal    = $_GET['extractProgrammeVal'];
    $extractContact         = $_GET['extractContact'];
    $extractContactVal      = $_GET['extractContactVal'];
    $extractLocation        = $_GET['extractLocation'];
    $extractLocationVal     = $_GET['extractLocationVal'];
    $extractDuty            = $_GET['extractDuty'];
    $extractDutyVal         = $_GET['extractDutyVal'];
    $extractFilterBy        = $_GET['extractFilterBy'];
    $extractFilterByCond    = $_GET['extractFilterByCond'];
    $extractFilterByCondVal = $_GET['extractFilterByCondVal'];
    $extractHistoryData     = $_GET['extractHistoryData'];
    $extractJobProgramme    = $_GET['extractJobProgramme'];
    $extractJobProgrammeVal = $_GET['extractJobProgrammeVal'];
    $orderByStr = base64_decode($_GET['orderBy']);
    $orderByArr = explode(',', $orderByStr);
    $sortingType = $orderByArr[1] ? $orderByArr[1] : 'asc';
    switch ($orderByArr[0]) {
        case 0 :
            $sortingCol = 'DisplayName';
            break;
        case 1 :
            $sortingCol = 'StaffNumber';
            break;
        case 2 :
            $sortingCol = 'sortcode';
            break;
        case 3 :
            $sortingCol = 'DutyDate';
            break;
        case 4 :
            $sortingCol = 'WeekNumber';
            break;
        case 5 :
            $sortingCol = 'iDay';
            break;
        case 6 :
            $sortingCol = 'Programme';
            break;
        case 7 :
            $sortingCol = 'DutyName';
            break;
        case 8 :
            $sortingCol = 'StartTime';
            break;
        case 9 :
            $sortingCol = 'EndTime';
            break;
        case 10 :
            $sortingCol = 'Duration';
            break;
        case 11 :
            $sortingCol = 'JobName';
            break;
        case 12 :
            $sortingCol = 'Location';
            break;
        case 13 :
            $sortingCol = 'JobProgramme';
            break;
        case 14 :
            $sortingCol = 'Contact';
            break;
        case 15 :
            $sortingCol = 'DutyComments';
            break;
        case 16 :
            $sortingCol = 'PersonComments';
            break;
        default :
            $sortingCol = 'DisplayName';
            break;
    }
    if (strpos($chargeCodeContainer, ',') === false) {
        $chargeCodeContainerStr = "'" . $chargeCodeContainer . "'";
    } else {
        $chargeCodeContainerArr = explode(',', $chargeCodeContainer);
        $chargeCodeContainerArr = array_filter($chargeCodeContainerArr);
        $chargeCodeContainerStr = "'" . implode("','", $chargeCodeContainerArr) . "'";
    }
    $summaryReport_q = "exec usp_getDutyExtractReportDetails ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, @userID = ?";
    $summaryReport_r = $pdo->prepare($summaryReport_q);
    $summaryReport_r->execute(array($weekFrom, $weekTo, $ExtractDays, $extractFilter, $includeLeave, $includeJobData, $reportType, $extractGroup1, $extractGroup2, $staffNumber, $staffNumberVal, $extractJob, $extractJobVal, $extractProgramme, $extractProgrammeVal, $extractContact, $extractContactVal, $extractLocation, $extractLocationVal, $extractDuty, $extractDutyVal, $extractFilterBy, $extractFilterByCond, $extractFilterByCondVal, $extractHistoryData, $schedulingTeam, $extractJobProgramme, $extractJobProgrammeVal, $sortingCol, $sortingType, $userID));
    $summaryReport_f = $summaryReport_r->fetchAll(PDO::FETCH_ASSOC);

    if (!empty($summaryReport_f)) {
        $newResultSet = [];
        foreach ($summaryReport_f as $dataValues) {
            $key = $dataValues['DutyDate'] . '|' . $dataValues['WeekNumber'] . '|' . $dataValues['iDay'] . '|' . $dataValues['DutyName'] . '|' . $dataValues['StaffNumber'];
            $jobEntry = [];
            if (!empty($dataValues['JobName'])) {
                $jobStartTime = $dataValues['JobStartTime'];
                $jobEndTime = $dataValues['JobEndTime'];
                $jobDuration = ($jobEndTime - $jobStartTime);
                if ($jobStartTime > $jobEndTime) {
                    $jobDuration = ((86400 + $jobEndTime) - $jobStartTime);
                }
                $jobEntry = [
                    'JobStartTime' => $service->convertSecondsIntoTime($jobStartTime, ':', 'No'),
                    'JobEndTime' => $service->convertSecondsIntoTime($jobEndTime, ':', 'No'),
                    'JobDuration' => $service->convertSecondsIntoTime($jobDuration, ':', 'No'),
                    'JobName' => $dataValues['JobName'],
                    'JobLabel' => $dataValues['JobLabel'],
                    'JobLocation' => $dataValues['Location'],
                    'JobContact' => $dataValues['Contact'],
                ];
            }
            if (!isset($newResultSet[$key])) {
                $newResultSet[$key] = $dataValues;
                $newResultSet[$key]['jobdata'] = [];
                $newResultSet[$key]['DisplayAllocName'] = !empty($dataValues['DisplayAllocName']) ? [$dataValues['DisplayAllocName']] : [];
                if (!empty($jobEntry)) {
                    $newResultSet[$key]['jobdata'][] = $jobEntry;
                }
                unset($newResultSet[$key]['JobName']);
                unset($newResultSet[$key]['JobStartTime']);
                unset($newResultSet[$key]['JobEndTime']);
                unset($newResultSet[$key]['JobLabel']);
                unset($newResultSet[$key]['Location']);
                unset($newResultSet[$key]['Contact']);
            } else {
                if (!empty($jobEntry)) {
                    $isDuplicate = false;
                    foreach ($newResultSet[$key]['jobdata'] as $existingJob) {
                        if (
                            ($existingJob['JobName'] === $jobEntry['JobName']) &&
                            ($existingJob['JobStartTime'] === $jobEntry['JobStartTime']) &&
                            ($existingJob['JobEndTime'] === $jobEntry['JobEndTime'])
                        ) {
                            $isDuplicate = true;
                            break;
                        }
                    }
                    if (!$isDuplicate) {
                        $newResultSet[$key]['jobdata'][] = $jobEntry;
                    }
                }
                if (!empty($dataValues['DisplayAllocName']) && !in_array($dataValues['DisplayAllocName'], $newResultSet[$key]['DisplayAllocName'])) {
                    $newResultSet[$key]['DisplayAllocName'][] = $dataValues['DisplayAllocName'];
                }
            }
        }
        foreach ($newResultSet as &$entry) {
            $entry['DisplayAllocName'] = implode(', ', $entry['DisplayAllocName']);
        }
        $newResultSet = array_values($newResultSet);
    }

    usort($newResultSet, function($a, $b) use($sortingType) {
        if ($sortingType == 'asc') {
            $dateComparison = strtotime($a['DutyDate']) - strtotime($b['DutyDate']);
            if ($dateComparison !== 0) {
                return $dateComparison;
            }
            return $a['StartTime'] - $b['StartTime'];
        } else {
            $dateComparison = strtotime($b['DutyDate']) - strtotime($a['DutyDate']);
            if ($dateComparison !== 0) {
                return $dateComparison;
            }
            return $b['StartTime'] - $a['StartTime'];
        }
    }); 

    $objPHPExcel = new PHPExcel();
    $styleArray = array(
        'borders' => array(
            'allborders' => array(
                'style' => PHPExcel_Style_Border::BORDER_THIN
            )
        )
    );
    // Set document properties
    $objPHPExcel->getProperties()->setCreator("Allocate7")->setLastModifiedBy("Allocate7")->setTitle("BBC Allocate");
    $objPHPExcel->setActiveSheetIndex(0);
    $objPHPExcel->getActiveSheet()->getStyle('A1:W1')->applyFromArray($styleArray);
    $objPHPExcel->getActiveSheet()->getStyle('A1:W1')->getFont()->setBold(true);
    $objPHPExcel->getActiveSheet()->mergeCells('A1:W1');
    $objPHPExcel->getActiveSheet()->setCellValue('A1', 'BBC Allocate');

    $objPHPExcel->getActiveSheet()->getStyle('A2:W2')->applyFromArray($styleArray);
    $objPHPExcel->getActiveSheet()->mergeCells('A2:W2');
    $objPHPExcel->getActiveSheet()->getStyle('A2:W2')->getFont()->setBold(true);
    $objPHPExcel->getActiveSheet()->getRowDimension('2')->setRowHeight(30);
    $objPHPExcel->getActiveSheet()->setCellValue('A2', "- Weeks Extract from Week $weekFrom to $weekTo");
    $objPHPExcel->getActiveSheet()->getStyle('A2')->getAlignment()->setWrapText(true);

    // Set excel header
    $objPHPExcel->getActiveSheet()->getStyle('A3:W3')->getFont()->setBold(true);
    $objPHPExcel->getActiveSheet()->getStyle('A3:W3')->applyFromArray($styleArray);
    $objPHPExcel->getActiveSheet()->setCellValue('A3', 'Scheduling Team');
    $objPHPExcel->getActiveSheet()->setCellValue('B3', 'Name');
    $objPHPExcel->getActiveSheet()->setCellValue('C3', 'Staff Number');
    $objPHPExcel->getActiveSheet()->setCellValue('D3', 'Sort Code');
    $objPHPExcel->getActiveSheet()->setCellValue('E3', 'Date');
    $objPHPExcel->getActiveSheet()->setCellValue('F3', 'Week');
    $objPHPExcel->getActiveSheet()->setCellValue('G3', 'Day');
    $objPHPExcel->getActiveSheet()->setCellValue('H3', 'Duty Label');
    $objPHPExcel->getActiveSheet()->setCellValue('I3', 'Duty Name');
    $objPHPExcel->getActiveSheet()->setCellValue('J3', 'Start');
    $objPHPExcel->getActiveSheet()->setCellValue('K3', 'End');
    $objPHPExcel->getActiveSheet()->setCellValue('L3', 'Duration');
    $objPHPExcel->getActiveSheet()->setCellValue('M3', 'Job Name');
    $objPHPExcel->getActiveSheet()->setCellValue('N3', 'Job Start');
    $objPHPExcel->getActiveSheet()->setCellValue('O3', 'Job End');
    $objPHPExcel->getActiveSheet()->setCellValue('P3', 'Job Duration');
    $objPHPExcel->getActiveSheet()->setCellValue('Q3', 'Job Label');
    $objPHPExcel->getActiveSheet()->setCellValue('R3', 'Job Location');
    $objPHPExcel->getActiveSheet()->setCellValue('S3', 'Job Contact');
    $objPHPExcel->getActiveSheet()->setCellValue('T3', 'Duty Comments');
    $objPHPExcel->getActiveSheet()->setCellValue('U3', 'Person Comments');
    $objPHPExcel->getActiveSheet()->setCellValue('V3', 'Leave Type');
    if($extractHistoryData)
    {
        $objPHPExcel->getActiveSheet()->setCellValue('W3', 'History');
    }
    // Set column width
    $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setWidth(30);
    $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setWidth(10);
    $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setWidth(10);
    $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setWidth(15);
    $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setWidth(15);
    $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setWidth(20);
    $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setWidth(10);
    $objPHPExcel->getActiveSheet()->getColumnDimension('H')->setWidth(20);
    $objPHPExcel->getActiveSheet()->getColumnDimension('I')->setWidth(10);
    $objPHPExcel->getActiveSheet()->getColumnDimension('J')->setWidth(10);
    $objPHPExcel->getActiveSheet()->getColumnDimension('K')->setWidth(10);
    $objPHPExcel->getActiveSheet()->getColumnDimension('L')->setWidth(10);
    $objPHPExcel->getActiveSheet()->getColumnDimension('M')->setWidth(10);
    $objPHPExcel->getActiveSheet()->getColumnDimension('N')->setWidth(10);
    $objPHPExcel->getActiveSheet()->getColumnDimension('O')->setWidth(10);
    $objPHPExcel->getActiveSheet()->getColumnDimension('P')->setWidth(10);
    $objPHPExcel->getActiveSheet()->getColumnDimension('Q')->setWidth(10);
    $objPHPExcel->getActiveSheet()->getColumnDimension('R')->setWidth(10);
    $objPHPExcel->getActiveSheet()->getColumnDimension('S')->setWidth(15);
    $objPHPExcel->getActiveSheet()->getColumnDimension('T')->setWidth(15);
    $objPHPExcel->getActiveSheet()->getColumnDimension('U')->setWidth(20);
    $objPHPExcel->getActiveSheet()->getColumnDimension('V')->setWidth(10);
    if($extractHistoryData)
    {
        $objPHPExcel->getActiveSheet()->getColumnDimension('W')->setWidth(50);
    }
    $iDayTxtArr =   array('Saturday', 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday');
    $i = 4;
    foreach ($newResultSet as $summaryReport_d){
        $objPHPExcel->getActiveSheet()->getStyle("A$i:W$i")->applyFromArray($styleArray);
        $objPHPExcel->getActiveSheet()->setCellValue('A' . $i, $summaryReport_d['HomeTeam']); 
        $objPHPExcel->getActiveSheet()->setCellValue('B' . $i, $summaryReport_d['DisplayName']);
        $objPHPExcel->getActiveSheet()->setCellValue('C' . $i, $summaryReport_d['StaffNumber']);
        $objPHPExcel->getActiveSheet()->setCellValue('D' . $i, $summaryReport_d['sortcode']);
        if (!empty($summaryReport_d['DutyDate'])) {
            $excelDate = PHPExcel_Shared_Date::PHPToExcel(new DateTime($summaryReport_d['DutyDate']));
            $objPHPExcel->getActiveSheet()->setCellValue('E' . $i, $excelDate);
            $objPHPExcel->getActiveSheet()->getStyle('E' . $i)
                ->getNumberFormat()
                ->setFormatCode('dd/mm/yyyy');
        } else {
            $objPHPExcel->getActiveSheet()->setCellValue('E' . $i, 'NA');
        }
        $objPHPExcel->getActiveSheet()->setCellValue('F' . $i, $summaryReport_d['WeekNumber']);
        $objPHPExcel->getActiveSheet()->setCellValue('G' . $i, $iDayTxtArr[$summaryReport_d['iDay']]);
        $objPHPExcel->getActiveSheet()->setCellValue('H' . $i, implode(', ', array_filter([$summaryReport_d['Programme'], $summaryReport_d['DutyLabel2'], $summaryReport_d['DutyLabel3'], $summaryReport_d['DutyLabel4'], $summaryReport_d['DutyLabel5'], $summaryReport_d['DutyLabel6']])));
        $objPHPExcel->getActiveSheet()->setCellValue('I' . $i, $summaryReport_d['DutyName']);
        $objPHPExcel->getActiveSheet()->setCellValue('J' . $i, gmdate("H:i", $summaryReport_d['StartTime']));
        $objPHPExcel->getActiveSheet()->setCellValue('K' . $i, gmdate("H:i", $summaryReport_d['EndTime']));
        $durationSeconds = $summaryReport_d['Duration'];
        $dutyBreakTimeSeconds = $summaryReport_d['dutyBreakTime'];
        $totalDurationSeconds = $durationSeconds - $dutyBreakTimeSeconds;
        $totalDuration = $service->convertSecondsIntoTime($totalDurationSeconds, '.', 'No');
        $objPHPExcel->getActiveSheet()->setCellValue('L' . $i, $totalDuration);
        $objPHPExcel->getActiveSheet()->setCellValue('M' . $i, (!empty($summaryReport_d['jobdata']) && isset($summaryReport_d['jobdata'][0]['JobName'])) ? $summaryReport_d['jobdata'][0]['JobName'] : '');
        $objPHPExcel->getActiveSheet()->setCellValue('N' . $i, (!empty($summaryReport_d['jobdata']) && isset($summaryReport_d['jobdata'][0]['JobStartTime'])) ? $summaryReport_d['jobdata'][0]['JobStartTime'] : '');
        $objPHPExcel->getActiveSheet()->setCellValue('O' . $i, (!empty($summaryReport_d['jobdata']) && isset($summaryReport_d['jobdata'][0]['JobEndTime'])) ? $summaryReport_d['jobdata'][0]['JobEndTime'] : '');
        $objPHPExcel->getActiveSheet()->setCellValue('P' . $i, (!empty($summaryReport_d['jobdata']) && isset($summaryReport_d['jobdata'][0]['JobDuration'])) ? $summaryReport_d['jobdata'][0]['JobDuration'] : '');
        $objPHPExcel->getActiveSheet()->setCellValue('Q' . $i, (!empty($summaryReport_d['jobdata']) && isset($summaryReport_d['jobdata'][0]['JobLabel'])) ? $summaryReport_d['jobdata'][0]['JobLabel'] : '');
        $objPHPExcel->getActiveSheet()->setCellValue('R' . $i, (!empty($summaryReport_d['jobdata']) && isset($summaryReport_d['jobdata'][0]['JobLocation'])) ? $summaryReport_d['jobdata'][0]['JobLocation'] : '');
        $objPHPExcel->getActiveSheet()->setCellValue('S' . $i, (!empty($summaryReport_d['jobdata']) && isset($summaryReport_d['jobdata'][0]['JobContact'])) ? $summaryReport_d['jobdata'][0]['JobContact'] : '');
        $objPHPExcel->getActiveSheet()->setCellValueExplicit('T' . $i,$summaryReport_d['DutyComments'],  PHPExcel_Cell_DataType::TYPE_STRING);   
        $objPHPExcel->getActiveSheet()->setCellValueExplicit('U' . $i, $summaryReport_d['PersonComments'], PHPExcel_Cell_DataType::TYPE_STRING); 
        if ((stripos($summaryReport_d['jobdata'][0]['JobName'], 'leave') !== false) || (stripos($summaryReport_d['DutyName'], 'leave') !== false)) {
            $objPHPExcel->getActiveSheet()->setCellValue('V' . $i, $summaryReport_d['DisplayAllocName']);
        } else {
            $objPHPExcel->getActiveSheet()->setCellValue('V' . $i, '');
        }
        if($extractHistoryData)
        {
            $objPHPExcel->getActiveSheet()->setCellValue('W' . $i, $summaryReport_d['History']);
        }
        $i++;

        if(count($summaryReport_d['jobdata']) > 1){
            for($c=1; $c<count($summaryReport_d['jobdata']); $c++){
                $objPHPExcel->getActiveSheet()->getStyle("A$i:W$i")->applyFromArray($styleArray);
                $objPHPExcel->getActiveSheet()->setCellValue('A' . $i, $summaryReport_d['HomeTeam']);
                $objPHPExcel->getActiveSheet()->setCellValue('B' . $i, $summaryReport_d['DisplayName']);
                $objPHPExcel->getActiveSheet()->setCellValue('C' . $i, $summaryReport_d['StaffNumber']);
                $objPHPExcel->getActiveSheet()->setCellValue('D' . $i, $summaryReport_d['sortcode']);
                if (!empty($summaryReport_d['DutyDate'])) {
                    $excelDate = PHPExcel_Shared_Date::PHPToExcel(new DateTime($summaryReport_d['DutyDate']));
                    $objPHPExcel->getActiveSheet()->setCellValue('E' . $i, $excelDate);
                    $objPHPExcel->getActiveSheet()->getStyle('E' . $i)
                        ->getNumberFormat()
                        ->setFormatCode('dd/mm/yyyy');
                } else {
                    $objPHPExcel->getActiveSheet()->setCellValue('E' . $i, 'NA');
                }
                $objPHPExcel->getActiveSheet()->setCellValue('F' . $i, $summaryReport_d['WeekNumber']);
                $objPHPExcel->getActiveSheet()->setCellValue('G' . $i, $iDayTxtArr[$summaryReport_d['iDay']]);
                $objPHPExcel->getActiveSheet()->setCellValue('H' . $i, implode(', ', array_filter([$summaryReport_d['Programme'], $summaryReport_d['DutyLabel2'], $summaryReport_d['DutyLabel3'], $summaryReport_d['DutyLabel4'], $summaryReport_d['DutyLabel5'], $summaryReport_d['DutyLabel6']])));
                $objPHPExcel->getActiveSheet()->setCellValue('I' . $i, $summaryReport_d['DutyName']);
                $objPHPExcel->getActiveSheet()->setCellValue('J' . $i, gmdate("H:i", $summaryReport_d['StartTime']));
                $objPHPExcel->getActiveSheet()->setCellValue('K' . $i, gmdate("H:i", $summaryReport_d['EndTime']));
                $durationSeconds = $summaryReport_d['Duration'];
                $dutyBreakTimeSeconds = $summaryReport_d['dutyBreakTime'];
                $totalDurationSeconds = $durationSeconds - $dutyBreakTimeSeconds;
                $totalDuration = $service->convertSecondsIntoTime($totalDurationSeconds, '.', 'No');
                $objPHPExcel->getActiveSheet()->setCellValue('L' . $i, $totalDuration);
                $objPHPExcel->getActiveSheet()->setCellValue('M' . $i, $summaryReport_d['jobdata'][$c]['JobName']);
                $objPHPExcel->getActiveSheet()->setCellValue('N' . $i, $summaryReport_d['jobdata'][$c]['JobStartTime']);
                $objPHPExcel->getActiveSheet()->setCellValue('O' . $i, $summaryReport_d['jobdata'][$c]['JobEndTime']);
                $objPHPExcel->getActiveSheet()->setCellValue('P' . $i, $summaryReport_d['jobdata'][$c]['JobDuration']);
                $objPHPExcel->getActiveSheet()->setCellValue('Q' . $i, $summaryReport_d['jobdata'][$c]['JobLabel']);
                $objPHPExcel->getActiveSheet()->setCellValue('R' . $i, $summaryReport_d['jobdata'][$c]['JobLocation']);
                $objPHPExcel->getActiveSheet()->setCellValue('S' . $i, $summaryReport_d['jobdata'][$c]['JobContact']);
                $objPHPExcel->getActiveSheet()->setCellValueExplicit('T' . $i, $summaryReport_d['DutyComments'], PHPExcel_Cell_DataType::TYPE_STRING);  
                $objPHPExcel->getActiveSheet()->setCellValueExplicit('U' . $i, $summaryReport_d['PersonComments'], PHPExcel_Cell_DataType::TYPE_STRING);   
                if ((stripos($summaryReport_d['jobdata'][$c]['JobName'], 'leave') !== false) || (stripos($summaryReport_d['DutyName'], 'leave') !== false)) {
                    $objPHPExcel->getActiveSheet()->setCellValue('V' . $i, $summaryReport_d['DisplayAllocName']);
                } else {
                    $objPHPExcel->getActiveSheet()->setCellValue('V' . $i, '');
                }
                $objPHPExcel->getActiveSheet()->setCellValue('W' . $i, $summaryReport_d['History']);
                $i++;
            }
        }
    }
    $objPHPExcel->getActiveSheet()->getStyle('D1:D' . $i)->getAlignment()->setWrapText(true);
    // Redirect output to a client’s web browser (Excel5)
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="DutyExtractReport.xls"');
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
}
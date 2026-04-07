<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include_once 'DBHelper.php';
include_once 'helpers.php';
include_once $_SERVER['DOCUMENT_ROOT'] . '/page-includes/admin/process/classSchedulingTeam.php';
include_once $_SERVER['DOCUMENT_ROOT'] . '/page-includes/allocations/weekly/service/AllocationViewService.php';
include_once $_SERVER['DOCUMENT_ROOT'] . '/function-includes/common/classCommonDBFunctions.php';
include_once $_SERVER['DOCUMENT_ROOT'] . '/components/filters/filter-process.php';
include_once 'genericfunctions.php';
include_once $_SERVER['DOCUMENT_ROOT'] . '/page-includes/users/process/classUserSetup.php';
/**
 * Description : Read Weekly allocation
 * @param int $intStartWeekNumber, int $intEndWeekNumber,int $schedulingTeamid,int $intIgnoreRota,int   $intSortOrder ,int $intFreelanceMaskDays,int $intIsFreelance,int $myschdeullingPersonID,int $intColourWeek,string $filterQuery,string $filterQuery2,string $filterQuery3,string $filterOrderStr
 * return array
 */

function ReadAllocations($intStartWeekNumber, $intEndWeekNumber, $schedulingTeamid, $intConfirmedDays, $intMaskDays, $intMaskType = 0, $intNoMask = 0, $intIgnoreRota = 0, $intSortOrder = 0, $intFreelanceMaskDays = 999, $intIsFreelance = 0, $myschdeullingPersonID = '', $intColourWeek, $filterStr = '', $filterStr2 = '', $filterStr3 = '', $filterOrderStr = '')
{
    $commonObj = new classCommonDBFunctions();
    if ($intIsFreelance == 1) {
        $dteFirstDate = date("Y-m-d", strtotime("-1 Day"));
        $dteLastDate = date("Y-m-d", strtotime("+$intFreelanceMaskDays Days"));
    } else {
        $dteFirstDate = date("Y-m-d", strtotime("-20 years"));
        $dteLastDate = date("Y-m-d", strtotime("+999 Days"));
    }
    $pdo = OpenDBLinkA7();
    $intMaskAfterUnixDate = strtotime("+$intMaskDays Days");
    $arrTextColours = GetShiftTextColours();

    $sql = "exec [dbo].[usp_get_ReadAllocationsWeekly] '" . $schedulingTeamid . "','" . $intStartWeekNumber . "','" . $intEndWeekNumber . "'," . $intSortOrder . ",'" . str_replace("'", "''", $filterStr) . "','" . str_replace("'", "''", $filterStr2) . "','" . str_replace("'", "''", $filterOrderStr) . "'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($intIgnoreRota == 0) {
        $filterStrSchPerson = '';
        if ($filterStr != '') {
            $scheduledPersonIds = [];
            if (!empty($result)) {
                foreach ($result as $rowKey => $rowVal) {
                    if (!in_array($rowVal['SchedulingPersonID'], $scheduledPersonIds)) {
                        $scheduledPersonIds[] = $rowVal['SchedulingPersonID'];
                    }
                }
                $filterStrSchPerson = implode(',', $scheduledPersonIds);
                $filterStrSchPerson = 'sp.ScheduledPersonID IN(' . $filterStrSchPerson . ')';
            } else {
                $filterStrSchPerson = $filterStr3;
            }
        }

        $arrAllocations = getReadRotas($intStartWeekNumber, $intEndWeekNumber, $schedulingTeamid, $intMaskAfterUnixDate, $intNoMask, $intMaskType, $intColourWeek, $filterStrSchPerson, $filterStr2);
    }

    foreach ($result as $row) {
        $intStaffID = $row["StaffID"];
        $strCurrentStaffNumber = $row["staffnumber"];
        $strCurrentWeek = $row["WeekNumber"];
        $strCurrentDay = $row["iDay"];
        $schedulingPersonID = $row["SchedulingPersonID"];

        $datefromweek = $commonObj->GetWeekStartDateByWeekNoFromTimeDim($strCurrentWeek, 'ByweeknoAndIDayOnly', $strCurrentDay);
        $thisdate = $datefromweek['dDateTime'];
        //Only Read the allocations if they are between the 2 dates......
        if ($thisdate >= $dteFirstDate && $thisdate <= $dteLastDate || $myschdeullingPersonID == $schedulingPersonID) {
            $arrAllocations[$schedulingPersonID]["SchedulingPersonID"] = $schedulingPersonID;
            $arrAllocations[$schedulingPersonID]["StaffNumber"] = $strCurrentStaffNumber;
            $arrAllocations[$schedulingPersonID]["Login"] = $row["NetLogin"];
            $arrAllocations[$schedulingPersonID]["TeamID"] = $row["SchedulingTeamId"];
            $userName = $row["DisplayName"] == '' ? $row["FullName"] : $row["DisplayName"];
            if ($row["SchedulingTeamId"] == $schedulingTeamid) {
                $arrAllocations[$schedulingPersonID]["FullName"] = $userName;
                $arrAllocations[$schedulingPersonID]["SortCode"] = $row["SortCode"];
            } else {
                if (!isset($arrAllocations[$schedulingPersonID]["FullName"])) {
                    $arrAllocations[$schedulingPersonID]["FullName"] = $userName;
                }
                if (!isset($arrAllocations[$schedulingPersonID]["SortCode"])) {
                    $arrAllocations[$schedulingPersonID]["SortCode"] = $row["SortCode"];
                }
            }
            $arrAllocations[$schedulingPersonID]["email"] = $row["Email1"];

            $arrAllocations[$schedulingPersonID]["StaffTextColour"] = $row["StaffTextColour"];

            $strDutyname = $row["DutyName"];

            $duration = round($row["Duration"], 2, PHP_ROUND_HALF_UP);
            if ($duration == 0) {
                $isworking = 0;
            } else {
                if (isset($arrTextColours)) {
                    $isworking = GetIsNotWorking($strDutyname, $arrTextColours);
                } else {
                    $isworking = 1;
                }
            }
            // $arrAllocations[$strCurrentStaffNumber][$strCurrentWeek][$strCurrentDay]["copy"] = $row["iscopy"];
            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay]["edited"] = 1; //$row["isedited"];
            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay]["isworking"] = $isworking;
            $CellClass = SetDutyClass($thisdate, $intMaskDays, $intMaskType, $isworking);
            $TextColour = gettextcolour($strDutyname, $arrTextColours);
            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay]["CellClass"] = $CellClass;
            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay]["TextColour"] = $TextColour;
            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay]["Dutyid"] = $row["ID"];
            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay]["BaseCode"] = $row["BaseCode"];
            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay]["TeamID"] = $row["SchedulingTeamId"];
            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay]["backcolour"] = getContrastColor($arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay]["backcolour"]);
            /*---If ColoRWeekSeeting is active----*/
            if ($intColourWeek == 1) {
                $colorid = $row["dutyColorId"] ?? 0;
                if ($colorid) {
                    try {
                        $ColorSQl = "exec [dbo].[usp_getMasterColorValueByColorId] ?";
                        $stmt = $pdo->prepare($ColorSQl);
                        $stmt->bindParam(1, $colorid, PDO::PARAM_INT);
                        $stmt->execute();
                        $colorRes = $stmt->fetch(PDO::FETCH_ASSOC);
                    } catch (PDOException $e) {
                        logger()->critical('DB Error', (array) $e);
                    }
                } else {
                    $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay]["backcolour"] = '#EFEFEF';
                    $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay]["allocateTextColour"] = '#330066';
                }
                if (!empty($colorRes) && count($colorRes) && !empty($colorRes['ColourBackground']) && !empty($colorRes['ColourFont'])) {
                    $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay]["backcolour"] = '#' . $colorRes['ColourBackground'];
                    $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay]["allocateTextColour"] = '#' . $colorRes['ColourFont'];
                } else {
                    $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay]["backcolour"] = '#EFEFEF';
                    $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay]["allocateTextColour"] = '#330066';
                }
            } else {
                $arrAllocgations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay]["backcolour"] = '#EFEFEF';
                $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay]["allocateTextColour"] = '#330066';
            }

            // Do we mask the duties?
            if (strtotime($thisdate) > $intMaskAfterUnixDate && $intNoMask == 0) {
                $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay]["Duty"] = filterDuty($strDutyname, $intMaskType);

            } else {

                $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay]["Duty"] = $strDutyname;
                if (!is_null($row["StartTime"])) {

                    $intstartHour = intval($row["StartTime"] / 3600);
                    $intstartHour = strlen(trim($intstartHour)) == 1 ? "0" . $intstartHour : $intstartHour;
                    $intstartMinute = intval(($row["StartTime"] % 3600) / 60);
                    $intstartMinute = strlen(trim($intstartMinute)) == 1 ? "0" . $intstartMinute : $intstartMinute;
                    $starttime = $row["StartTime"];
                    $starttime = $intstartHour . ":" . $intstartMinute;
                    if ($row["EndTime"] > 86400) {
                        $row['EndTime'] = $row['EndTime'] - 86400;
                    }
                    $intendHour = intval($row['EndTime'] / 3600);
                    $intendHour = strlen(trim($intendHour)) == 1 ? "0" . $intendHour : $intendHour;
                    $intendMinute = intval(($row['EndTime'] % 3600) / 60);
                    $intendMinute = strlen(trim($intendMinute)) == 1 ? "0" . $intendMinute : $intendMinute;
                    $endtime = $intendHour . ":" . $intendMinute;
                    $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay]["starttime"] = $starttime;
                    $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay]["endtime"] = $endtime;

                    if (is_null($row["active"])) {
                        $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay]["signin"] = 0;
                    } else {
                        if ($starttime == $row["SignInStartTime"] && $endtime == $row["SignInEndTime"]) {
                            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay]["signin"] = $row["active"];
                        } else {
                            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay]["signin"] = 2;
                        }
                    }
                }
                $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay]["duration"] = $duration;
            }
            if (is_null($row["inBuilding"])) {
                $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay]["inbuilding"] = 0;
            } else {
                $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay]["inbuilding"] = $row["inBuilding"];
            }
            // Any financial reward?   MarkedOvertime ActingGrade
            if ($row["MarkedOvertime"] == 0 && $row["ActingGrade"] == 0 && $row["MarkedPTExtraDay"] == 0) {
                $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay]["financial"] = 1;
            } else {
                $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay]["financial"] = 1;
            }
            // Duty Comments?
            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay]["Dutycomments"] = $row["DutyComments"];
            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay]["personcomments"] = $row["PersonComments"];
            // End Comments
        }
    }

    if (isset($arrAllocations)) {
        return $arrAllocations;
    }
}

/**
 * Description : getReadRotas gives rota information
 * @param int $intStartWeekNumber, int $intEndWeek,int $schedulingTeamid,string $filterStrSchPerson,string $filterStr2
 * return array
 */

function getReadRotas($intStartWeekNumber, $intEndWeek, $schedulingTeamid, $intMaskAfterUnixDate, $intNoMask, $intMaskType, $intColourWeek, $filterStrSchPerson, $filterStr2)
{
    $vservice = new AllocationViewService();
    $rotasresult = $vservice->getPublishMasterRotasByTeam($schedulingTeamid, $intStartWeekNumber, $intEndWeek, $intMaskAfterUnixDate, $intNoMask, $intMaskType, $intColourWeek, $filterStrSchPerson, $filterStr2);
    if (!empty($rotasresult)) {
        return $rotasresult;
    } else {
        return [];
    }
}

/**
 * Description: This is Old Function for Read Rota in View Weekly
 * @param int $intStartWeek, int $intEndWeek, int $intDepartmentID, array $arrTextColours, $arrAllocations = array()
 * return array
 */
function ReadRotas($intStartWeek, $intEndWeek, $intDepartmentID, $arrTextColours, $arrAllocations = array())
{

    $db = OpenDatabase();
    //if ($intDepartmentID > 0) {
    $strQuery = "SELECT            Staff.Forename + ' ' + Staff.Surname AS FullName, Staff.SortCode, Staff.StaffNumber, ISNULL(Staff.Login, '') as Login, Rotas.StartWeek, Rotas.iWeek, Rotas.Saturday, Rotas.Sunday,
                                   Rotas.Monday, Rotas.Tuesday, Rotas.Wednesday, Rotas.Thursday, Rotas.Friday, Staff.DepartmentID,
                                   ISNULL(Staff_Web_Config_Departments_Link.TextColour, '#000000') AS TextColour
                 FROM              Staff
                 INNER JOIN        Rotas ON Staff.StaffNumber = Rotas.StaffNumber
                 LEFT OUTER JOIN   Staff_Web_Config_Departments_Link ON Staff.Login = Staff_Web_Config_Departments_Link.Login
                 AND               Staff.DepartmentID = Staff_Web_Config_Departments_Link.DepartmentID
                 WHERE             (Staff.DepartmentID IN (4))
                 AND               (ISNULL(Staff_Web_Config_Departments_Link.HideRota, 1) = 0)
                 ORDER BY          Staff.Surname, Staff.Forename";
    $rsRota = sqlsrv_query($db, $strQuery);
    //echo $strQuery;
    while ($row = sqlsrv_fetch_array($rsRota)) {
        if ($row["Login"] != '') {
            $arrLogins[$row["Login"]] = $row["Login"];
        }
        $strStaffNumber = $row["StaffNumber"];

        $arrRota[$strStaffNumber]["StaffNumber"] = $row["StaffNumber"];
        $arrRota[$strStaffNumber]["FullName"] = $row["FullName"];
        $arrRota[$strStaffNumber]["SortCode"] = $row["SortCode"];
        $arrRota[$strStaffNumber]["Login"] = $row["Login"];
        $arrRota[$strStaffNumber]["DepartmentID"] = $row["DepartmentID"];

        $arrAllocations[$row['StaffNumber']]["StaffTextColour"] = $row['TextColour'];
        $arrRota[$strStaffNumber]["RotaStarts"] = $row["StartWeek"];
        if (!isset($arrRota[$strStaffNumber]["WeeksInRota"])) {
            $arrRota[$strStaffNumber]["WeeksInRota"] = 1;
        } else {
            $arrRota[$strStaffNumber]["WeeksInRota"] = $arrRota[$strStaffNumber]["WeeksInRota"] + 1;
        }
        $arrRota[$strStaffNumber][$row["iWeek"]][0] = $row["Saturday"];
        $arrRota[$strStaffNumber][$row["iWeek"]][1] = $row["Sunday"];
        $arrRota[$strStaffNumber][$row["iWeek"]][2] = $row["Monday"];
        $arrRota[$strStaffNumber][$row["iWeek"]][3] = $row["Tuesday"];
        $arrRota[$strStaffNumber][$row["iWeek"]][4] = $row["Wednesday"];
        $arrRota[$strStaffNumber][$row["iWeek"]][5] = $row["Thursday"];
        $arrRota[$strStaffNumber][$row["iWeek"]][6] = $row["Friday"];
    }

    if (isset($arrRota)) {
        $arrLeave = GetLeaveForRotaWeekly($intStartWeek, $intEndWeek, $arrLogins);
        foreach ($arrRota as $strStaffNumber => $arrDepRota) {
            $arrAllocations[$strStaffNumber]["StaffNumber"] = $arrRota[$strStaffNumber]["StaffNumber"];
            $arrAllocations[$strStaffNumber]["FullName"] = $arrRota[$strStaffNumber]["FullName"];
            $arrAllocations[$strStaffNumber]["SortCode"] = $arrRota[$strStaffNumber]["SortCode"];
            $arrAllocations[$strStaffNumber]["Login"] = $arrRota[$strStaffNumber]["Login"];
            $arrAllocations[$strStaffNumber]["DepartmentID"] = $arrRota[$strStaffNumber]["DepartmentID"];
            $arrAllocations[$strStaffNumber]["ThisSched"] = 1;
            // Now read this into the dates.....

            $intCurWeek = $intStartWeek;
            while ($intCurWeek <= $intEndWeek) {
                $intWeekOfRota = getrotaweek($intCurWeek, $arrRota[$strStaffNumber]["RotaStarts"], $arrRota[$strStaffNumber]["WeeksInRota"]);

                for ($i = 0; $i <= 6; $i++) {
                    $strCurrDate = datefromweek($intCurWeek, $i);
                    $arrAllocations[$strStaffNumber][$intCurWeek][$i]["edited"] = 0;
                    if (isset($arrRota[$strStaffNumber][$intWeekOfRota][$i])) {
                        $strDutyname = $arrRota[$strStaffNumber][$intWeekOfRota][$i];
                    } else {
                        $strDutyname = 'Unallocated';
                    }

                    if (isset($arrLeave[$strCurrDate][$strStaffNumber])) {
                        $strDutyname = '<font color="#009900"><b>Leave</b></font><br> Was: ' . $strDutyname;
                    }

                    $arrAllocations[$strStaffNumber][$intCurWeek][$i]["Duty"] = $strDutyname;
                    $arrAllocations[$strStaffNumber][$intCurWeek][$i]['HasLock'] = 0;

                    if (isset($arrTextColours)) {
                        $isworking = GetIsNotWorking($strDutyname, $arrTextColours);
                    } else {
                        $isworking = 1;
                    }
                    $arrAllocations[$strStaffNumber][$intCurWeek][$i]["isworking"] = $isworking;
                    if ($isworking == 0) {
                        $CellClass = "NotFixedOFF";
                    } else {
                        $CellClass = "NotFixedON";
                    }
                    $arrAllocations[$strStaffNumber][$intCurWeek][$i]["CellClass"] = $CellClass;
                    $arrAllocations[$strStaffNumber][$intCurWeek][$i]["TextColour"] = gettextcolour($strDutyname, $arrTextColours);
                    $arrAllocations[$strStaffNumber][$intCurWeek][$i]["Dutycomments"] = 0;
                    $arrAllocations[$strStaffNumber][$intCurWeek][$i]["personcomments"] = 0;
                }

                $intCurWeek = addweeks($intCurWeek, 1);
            }
        }

    }

    if (isset($arrAllocations)) {
        return ($arrAllocations);
    }
}

function ReadAllocationsAndRotas($intWeekNumber, $intDepartmentID)
{
    $arrTextColours = GetShiftTextColours();
    $arrRotas = ReadRotas($intWeekNumber, $intWeekNumber, $intDepartmentID, $arrTextColours);
    if (isset($arrRotas)) {
        $arrAllocations = ReadAllocations($intWeekNumber, $intWeekNumber, $intDepartmentID, 999, 999, 1);

        foreach ($arrRotas as $strStaffNumber => $arrUserRota) {
            if (isset($arrAllocations[$strStaffNumber])) {
                $arrRotaAndAllocations[$strStaffNumber]['StaffTextColour'] = $arrUserRota['StaffTextColour'];
                $arrRotaAndAllocations[$strStaffNumber]['FullName'] = $arrUserRota['FullName'];
                $arrRotaAndAllocations[$strStaffNumber]['SortCode'] = $arrUserRota['SortCode'];
                //$arrRotaAndAllocations[$strStaffNumber]['DutyColour'] = $arrUserRota['DutyColour'];
                for ($i = 0; $i <= 6; $i++) {
                    $arrRotaAndAllocations[$strStaffNumber]['Days'][$i]['RotaEntry']['Duty'] = $arrUserRota[$intWeekNumber][$i][$intDepartmentID]['Duty'];
                    $arrRotaAndAllocations[$strStaffNumber]['Days'][$i]['RotaEntry']['isworking'] = $arrUserRota[$intWeekNumber][$i][$intDepartmentID]['isworking'];
                    $arrRotaAndAllocations[$strStaffNumber]['Days'][$i]['RotaEntry']['CellClass'] = $arrUserRota[$intWeekNumber][$i][$intDepartmentID]['CellClass'];
                    $arrRotaAndAllocations[$strStaffNumber]['Days'][$i]['RotaEntry']['TextColour'] = $arrUserRota[$intWeekNumber][$i][$intDepartmentID]['TextColour'];

                    $arrRotaAndAllocations[$strStaffNumber]['Days'][$i]['Allocations']['Duty'] = $arrAllocations[$strStaffNumber][$intWeekNumber][$i][$intDepartmentID]['Duty'];
                    $arrRotaAndAllocations[$strStaffNumber]['Days'][$i]['Allocations']['isworking'] = $arrAllocations[$strStaffNumber][$intWeekNumber][$i][$intDepartmentID]['isworking'];
                    $arrRotaAndAllocations[$strStaffNumber]['Days'][$i]['Allocations']['CellClass'] = $arrAllocations[$strStaffNumber][$intWeekNumber][$i][$intDepartmentID]['CellClass'];
                    $arrRotaAndAllocations[$strStaffNumber]['Days'][$i]['Allocations']['TextColour'] = $arrAllocations[$strStaffNumber][$intWeekNumber][$i][$intDepartmentID]['TextColour'];
                    $arrRotaAndAllocations[$strStaffNumber]['Days'][$i]['Allocations']['Duration'] = $arrAllocations[$strStaffNumber][$intWeekNumber][$i][$intDepartmentID]['duration'];
                    if (isset($arrAllocations[$strStaffNumber][$intWeekNumber][$i][$intDepartmentID]['starttime'])) {
                        $arrRotaAndAllocations[$strStaffNumber]['Days'][$i]['Allocations']['StartTime'] = $arrAllocations[$strStaffNumber][$intWeekNumber][$i][$intDepartmentID]['starttime'];
                        $arrRotaAndAllocations[$strStaffNumber]['Days'][$i]['Allocations']['EndTime'] = $arrAllocations[$strStaffNumber][$intWeekNumber][$i][$intDepartmentID]['endtime'];
                    }
                }
            }
        }
    }
    if (isset($arrRotaAndAllocations)) {
        return ($arrRotaAndAllocations);
    }
}

function ReadAllocationsIndividual($intStartWeek, $intEndWeek, $schedulingPersonId, $arrDepDefaults, $strUserLogin = 0, $intLeaveCaller = 0, $isShiftleader, $email = '')
{
    global $intViewYears;
    $arrTextColours = GetShiftTextColours();
    $pNetLogin = isset($_SESSION['user']['user']) && !empty($_SESSION['user']['user']) ? $_SESSION['user']['user'] : $_COOKIE['editWeeklyUserNetLogin'];
    $pdo = OpenDBLinkA7();
    try {
        $strQuery = "exec [dbo].[usp_fetch_monthlyAllocationAndRota] $intStartWeek, $intEndWeek, $schedulingPersonId, $isShiftleader, '" . $pNetLogin . "'";
        $stmt = $pdo->prepare($strQuery);
        $stmt->execute();
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        logger()->critical('db error', (array) $e);
    }

    if (count($result) > 0) {
        foreach ($result as $row) {
            $intBreakTime = $row['dutyBreakTime'];
            $intCurrDep = $row['SchedulingTeamId'];
            $strCurrentWeek = $row['WeekNumber'];
            $intCurrentDay = $row['DOTW'];
            $intMaskDays = $row['maskAfter'];
            $intMaskType = $row['maskType'];
            $intColourWeek = $row['colourWeek'];

            $intMaskAfterUnixDate = strtotime("+$intMaskDays Days");
            $uThisDate = strtotime(datefromweek($strCurrentWeek, $intCurrentDay));

            $strLeaveHasMealFrom = isset($row['defaultRotaStartDate']) ? date('Y-m-d', strtotime($row['defaultRotaStartDate'])) : '';

            $strDutyname = $row['DutyName'];
            if ($uThisDate > $intMaskAfterUnixDate) {
                $arrAllocations['Weeks'][$row['WeekNumber']][$row['DOTW']]['Masked'] = 1;
                $arrAllocations['Weeks'][$row['WeekNumber']][$row['DOTW']]['MaskType'] = $intMaskType;
            }

            if ($row["display_priority"] == 2) {
                $rowIsRota = 1;
                $arrAllocations['Weeks'][$strCurrentWeek]['WeekDisplayPriority'] = 2;
            } else {
                $rowIsRota = 0;
                $arrAllocations['Weeks'][$strCurrentWeek]['WeekDisplayPriority'] = 1;
            }

            if (!is_null($row['dutyBreakTime']) || !empty($row['dutyBreakTime'])) {
                $arrAllocations['Weeks'][$strCurrentWeek]['HasBreaks'] = 1;
            } else {
                $arrAllocations['Weeks'][$strCurrentWeek]['HasBreaks'] = 0;
            }

            $arrAllocations['Weeks'][$strCurrentWeek]['TotalDuration'] = (int) $row['TotalDuration'];
            $arrAllocations['Weeks'][$strCurrentWeek]['TDExBreak'] = (int) $row['TDExBreak'];
            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]['SchedulingTeamId'] = $row['SchedulingTeamId'];
            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]['SchedulingTeamName'] = $row['schedulingTeamName'];
            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]['ColourWeek'] = $row['colourWeek'];
            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]['Duty'] = $strDutyname;
            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]['DutyId'] = $row['ID'];
            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["IsRota"] = $rowIsRota;
            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["RotaLeave"] = $row['ROTA'];
            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["display_priority"] = $row["display_priority"];
            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["hiddenDays"] = $row['isHiddenDays'];
            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]['ActingFlag'] = $row['ActingFlag'];
            if ((strtolower($row['DutyName']) != 'sick') && (strtolower($row['DutyName']) != 'leave')) {
                $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["AllowApplyOvertime"] = $row["allowOvertimeRequests"];
            } else {
                $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["AllowApplyOvertime"] = 0;
            }

            $duration = (int) $row["Duration"];
            $duration = number_format((float) ($row["Duration"] / 3600), 2, '.', '');
            $isworking = 1;
            if (isset($arrTextColours)) {
                $isworking = GetIsNotWorking($strDutyname, $arrTextColours);
            }

            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]['isworking'] = $isworking;
            //checking starttime is not null
            if (($row["StartTime"] > 0 || $row["EndTime"] > 0) && (isset($row['DutyName']) && strtoupper($row['DutyName']) != 'U')) {
                $starttime = gmdate("H:i", intval($row["StartTime"]) + 1);
                $endtime = gmdate("H:i", intval($row["EndTime"]) + 1);

                $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["StartTime"] = $starttime;
                $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["EndTime"] = $endtime;

                if (is_null($row["active"])) {
                    $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["SignIn"] = 0;
                } else {
                    if ($row['StartTime'] == $row["SignInStartTime"] && $row['EndTime'] == $row["SignInEndTime"]) {
                        $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["SignIn"] = $row["active"];
                    } else {
                        $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["SignIn"] = 2;
                    }
                }

                $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["SignInID"] = $row["SignInID"];
                $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["SignInDays"] = $row["signInDays"];
            }
            // Any financial reward?   MarkedOvertime ActingGrade
            if ($row["MarkedOvertime"] == 0 && $row["ActingGrade"] == 0 && $row["MarkedPTExtraDay"] == 0 && $row["MarkedCompLeave"] == 0) {
                $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["financial"] = 0;
            } else {
                $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["financial"] = 1;
            }
            // set flag for markedovertime or not
            if ($row["ManualOThours"] > 0) {
                $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["ManualOThours"] = 1;
            } else {
                $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["ManualOThours"] = 0;
            }

            if (is_null($row["inBuilding"])) {
                $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["InBuilding"] = 0;
            } else {
                $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["InBuilding"] = $row["inBuilding"];
            }

            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["Duration"] = $duration;
            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["BreakTime"] = $intBreakTime;

            if (strtotime($strLeaveHasMealFrom) < $uThisDate && stripos($strDutyname, 'leave') !== false) {
                $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]['DurationLessMeal'] = $duration + $intBreakTime;
            } else {
                $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]['DurationLessMeal'] = $duration;
            }

            $intConfirmedDays = isset($arrDepDefaults['ConfirmedDays']) ? $arrDepDefaults['ConfirmedDays'] : '';
            $thisdate = datefromweek($row['WeekNumber'], $row['DOTW']);

            if ($row["display_priority"] == 2) {
                $CellClass = SetRotaDutyClass($isworking);
            } else {
                $CellClass = SetDutyClass($thisdate, $intMaskDays, $intMaskType, $isworking);
            }

            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]['ShowRotaAsWell'] = ShowRotaAsWell($thisdate, $intConfirmedDays);
            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]['CellClass'] = $CellClass;
            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["Duration"] = $duration;
            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["BreakTime"] = $intBreakTime;
            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["DutyComments"] = $row['DutyComments'];
            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["PersonComments"] = $row['PersonComments'];
            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["pdlStartTime"] = $row['LeaveStartTime'];
            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["pdlEndTime"] = $row['LeaveEndTime'];
            if (!empty($row['DutyName'])) {
                $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]['BackColour'] = '#' . $row['BackColour'];
                $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]['allocateTextColour'] = '#' . $row['FontColour'];

            } else {
                $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]['BackColour'] = '#EFEFEF';
                $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]['allocateTextColour'] = '#000000';
            }

        }
    }

    if (!empty($arrAllocations)) {
        return MakeMonthlyRotaAllocations($intStartWeek, $intEndWeek, $schedulingPersonId, $arrAllocations, $email);
    } else {
        return [];
    }
}

function MakeMonthlyRotaAllocations(int $CurrentWeekNo, int $intEndWeek, $schedulingPersonId, $arrRota, $email = '')
{
    $arrAllocations = [];
    $commonObj = new classCommonDBFunctions();
    if ($email != 'send') {
        foreach ($arrRota as $arv) {
            // Now read this into the dates.....
            $intCurWeek = $CurrentWeekNo;
            while ($intCurWeek <= $intEndWeek) {
                for ($i = 0; $i <= 6; $i++) {
                    $arrAllocations["Weeks"][$intCurWeek]["TotalDuration"] = isset($arv[$intCurWeek]["TotalDuration"]) ? $arv[$intCurWeek]["TotalDuration"] : '';
                    $arrAllocations["Weeks"][$intCurWeek]["TDExBreak"] = isset($arv[$intCurWeek]["TDExBreak"]) ? $arv[$intCurWeek]["TDExBreak"] : '';
                    $arrAllocations["Weeks"][$intCurWeek]["HasBreaks"] = isset($arv[$intCurWeek]["HasBreaks"]) ? $arv[$intCurWeek]["HasBreaks"] : '';
                    $arrAllocations["Weeks"][$intCurWeek][$i]["SchedulingTeamName"] = isset($arv[$intCurWeek][$i]["SchedulingTeamName"]) ? $arv[$intCurWeek][$i]["SchedulingTeamName"] : '';
                    $arrAllocations["Weeks"][$intCurWeek][$i]["ActingFlag"] = isset($arv[$intCurWeek][$i]["ActingFlag"]) ? $arv[$intCurWeek][$i]["ActingFlag"] : 0;

                    if (isset($arv[$intCurWeek][$i])) {
                        $arrAllocations["Weeks"][$intCurWeek][$i] = $arv[$intCurWeek][$i];
                    } else {

                        if ((isset($arv[$intCurWeek]["WeekDisplayPriority"])) && ($arv[$intCurWeek]["WeekDisplayPriority"] == 1)) {
                            $arrAllocations["Weeks"][$intCurWeek][$i]["Duty"] = '';
                            $arrAllocations["Weeks"][$intCurWeek][$i]['BackColour'] = "#EFEFEF";
                            $arrAllocations["Weeks"][$intCurWeek][$i]['allocateTextColour'] = "#330066";
                            $arrAllocations["Weeks"][$intCurWeek][$i]['IsRota'] = 0;

                        } else {
                            $arrAllocations["Weeks"][$intCurWeek][$i]["Duty"] = '-';
                            $arrAllocations["Weeks"][$intCurWeek][$i]['BackColour'] = "#D8D8FF";
                            $arrAllocations["Weeks"][$intCurWeek][$i]['allocateTextColour'] = "#57575c";
                            $arrAllocations["Weeks"][$intCurWeek][$i]['IsRota'] = 1;
                        }

                        if (isset($arv[$intCurWeek]["WeekDisplayPriority"])) {
                            $arrAllocations["Weeks"][$intCurWeek]["WeekDisplayPriority"] = $arv[$intCurWeek]["WeekDisplayPriority"];
                        }

                        $arrAllocations["Weeks"][$intCurWeek][$i]['CellClass'] = 'DutyCellNotWorking';
                        $arrAllocations["Weeks"][$intCurWeek][$i]['CellClass'] = 'DutyCellNotWorking';

                    }
                }
                $intCurWeek = addweeks($intCurWeek, 1);
            } //while Close
        }
    } else {
        foreach ($arrRota as $arv) {
            // Now read this into the dates.....
            $intCurWeek = $CurrentWeekNo;
            while ($intCurWeek <= $intEndWeek) {
                for ($i = 0; $i <= 6; $i++) {
                    $arrAllocations["Weeks"][$intCurWeek][$i]["SchedulingTeamName"] = isset($arv[$intCurWeek][$i]["SchedulingTeamName"]) ? $arv[$intCurWeek][$i]["SchedulingTeamName"] : '';

                    if (isset($arv[$intCurWeek][$i])) {
                        $arrAllocations["Weeks"][$intCurWeek][$i] = $arv[$intCurWeek][$i];
                    } else {
                        if ($arv[$intCurWeek]["WeekDisplayPriority"] == 1) {
                            $arrAllocations["Weeks"][$intCurWeek][$i]["Duty"] = 'U';
                            $arrAllocations["Weeks"][$intCurWeek][$i]["Duration"] = '0.00';
                        } else {
                            $arrAllocations["Weeks"][$intCurWeek][$i]["Duty"] = 'U';
                            $arrAllocations["Weeks"][$intCurWeek][$i]["Duration"] = '0.00';
                        }
                    }
                }
                $intCurWeek = addweeks($intCurWeek, 1);
            } //while Close
        }
    }
    return $arrAllocations;
}

/**
 * Get the Published Allocations for Leave module
 * @param  $intStartWeek contains startweek
 * @param  $intEndWeek contains endweek
 * @param  $schedulingPersonId contains schedulingpersonId
 * @param  $arrTeamDefaults contains teamdata
 * @param  $schedulingPersonId contains schedulingpersonId
 * @param  $strUserLogin contains userlogin
 * @param  $intLeaveCaller contains leavecaller
 * @return array $arrAllocations
 */

function ReadAllocationsLeave($intStartWeek, $intEndWeek, $schedulingPersonId, $arrTeamDefaults, $strUserLogin = 0, $intLeaveCaller = 0)
{

    global $intViewYears;
    $arrTextColours = GetShiftTextColours();
    $pdo = OpenDBLinkA7();
    try {
        $strQuery = "exec [dbo].[usp_get_ReadAllocationsForLeave] ?,?,?,?";
        $stmt = $pdo->prepare($strQuery);
        // The parameters
        $stmt->bindParam(1, $intStartWeek, PDO::PARAM_INT);
        $stmt->bindParam(2, $intEndWeek, PDO::PARAM_INT);
        $stmt->bindParam(3, $schedulingPersonId, PDO::PARAM_INT);
        $stmt->bindParam(4, $strUserLogin, PDO::PARAM_STR);
        $stmt->execute();
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        logger()->critical('db error', (array) $e);
    }

    if (!empty($result)) {
        foreach ($result as $row) {

            $intBreakID = @$row['DefaultBreakType'];
            $intCurrDep = $row['schedulingTeamId'];
            $strCurrentWeek = $row['WeekNumber'];
            $intCurrentDay = $row['iDay'];
            $intMaskDays = $arrTeamDefaults[$intCurrDep]['MaskAfter'];
            $intMaskType = $arrTeamDefaults[$intCurrDep]['MaskType'];
            $intMaskAfterUnixDate = strtotime("+$intMaskDays Days");
            $uThisDate = strtotime(datefromweek($strCurrentWeek, $intCurrentDay));
            $strLeaveHasMealFrom = $arrTeamDefaults[$intCurrDep]['LeaveHasMealDate'];

            if ($uThisDate > strtotime("-$intViewYears years")) {
                $strDutyname = $row['DutyName'];
                if ($uThisDate > $intMaskAfterUnixDate) {
                    $strDutyname = filterDuty($strDutyname, $intMaskType);
                    $arrAllocations[$row['schedulingTeamId']]['Weeks'][$row['WeekNumber']][$row['iDay']]['Masked'] = 1;
                }

                $arrAllocations[$row['schedulingTeamId']]['StaffNumber'] = $row['StaffNumber'];
                $arrAllocations[$row['schedulingTeamId']]['FullName'] = $row['FullName'];
                $arrAllocations[$row['schedulingTeamId']]['SortCode'] = $row['SortCode'];
                $arrAllocations[$row['schedulingTeamId']]['Weeks'][$strCurrentWeek][$row['iDay']]['edited'] = $row['isedited'];
                $arrAllocations[$row['schedulingTeamId']]['Weeks'][$strCurrentWeek][$row['iDay']]['Duty'] = $row['DutyName'];
                $arrAllocations[$row['schedulingTeamId']]['Weeks'][$strCurrentWeek][$row['iDay']]["IsRota"] = 0;
                $arrAllocations[$row['schedulingTeamId']]['Weeks'][$strCurrentWeek][$row['iDay']]['Dutycomments'] = $row['DutyComments'];
                $arrAllocations[$row['schedulingTeamId']]['Weeks'][$strCurrentWeek][$row['iDay']]['personcomments'] = $row['PersonComments'];
                $arrAllocations[$row['schedulingTeamId']]['Weeks'][$strCurrentWeek][$row['iDay']]['DutyDate'] = $row['DutyDate'];
                $arrAllocations[$row['schedulingTeamId']]['Weeks'][$strCurrentWeek][$row['iDay']]['MarkedOvertime'] = $row['MarkedOvertime'];
                $arrAllocations[$row['schedulingTeamId']]['Weeks'][$strCurrentWeek][$row['iDay']]['MarkedSickness'] = $row['MarkedSickness'];
                $arrAllocations[$row['schedulingTeamId']]['Weeks'][$strCurrentWeek][$row['iDay']]['ChargingId'] = !empty($row["ChargingId"]) ? 1 : 0;

                if ($intBreakID > 0) {
                    $arrAllocations[$row['schedulingTeamId']]['HasBreaks'][$strCurrentWeek] = 1;
                }

                $duration = round($row["Duration"], 2, PHP_ROUND_HALF_UP);
                if ($duration == 0) {
                    $isworking = 0;
                } else {
                    if (isset($arrTextColours)) {
                        $isworking = GetIsNotWorking($row['DutyName'], $arrTextColours);
                    } else {
                        $isworking = 1;
                    }
                }
                $arrAllocations[$row['schedulingTeamId']]['Weeks'][$strCurrentWeek][$row['iDay']]['isworking'] = $isworking;

                if (!is_null($row["StartTime"])) {
                    $starttime = gmdate("H:i", intval($row["StartTime"]) + 1);
                    $endtime = gmdate("H:i", intval($row["EndTime"]) + 1);
                    $arrAllocations[$row['schedulingTeamId']]['Weeks'][$strCurrentWeek][$row['iDay']]["StartTime"] = $starttime;
                    $arrAllocations[$row['schedulingTeamId']]['Weeks'][$strCurrentWeek][$row['iDay']]["EndTime"] = $endtime;

                    if (is_null($row["active"])) {
                        $arrAllocations[$row['schedulingTeamId']]['Weeks'][$strCurrentWeek][$row['iDay']]["SignIn"] = 0;
                    } else {
                        if ($starttime == $row["SignInStartTime"] && $endtime == $row["SignInEndTime"]) {
                            $arrAllocations[$row['schedulingTeamId']]['Weeks'][$strCurrentWeek][$row['iDay']]["SignIn"] = $row["active"];
                        } else {
                            $arrAllocations[$row['schedulingTeamId']]['Weeks'][$strCurrentWeek][$row['iDay']]["SignIn"] = 2;
                        }
                    }
                    $arrAllocations[$row['schedulingTeamId']]['Weeks'][$strCurrentWeek][$row['iDay']]["SignInID"] = $row["SignInID"];
                }
                // Any financial reward?   MarkedOvertime ActingGrade
                if ($row["MarkedOvertime"] == 0 && $row["ActingGrade"] == 0 && $row["MarkedPTExtraDay"] == 0 && $row["MarkedCompLeave"] == 0) {
                    $arrAllocations[$row['schedulingTeamId']]['Weeks'][$strCurrentWeek][$row['iDay']]["financial"] = 0;
                } else {
                    $arrAllocations[$row['schedulingTeamId']]['Weeks'][$strCurrentWeek][$row['iDay']]["financial"] = 1;
                }

                if (is_null($row["inBuilding"])) {
                    $arrAllocations[$row['schedulingTeamId']]['Weeks'][$strCurrentWeek][$row['iDay']]["InBuilding"] = 0;
                } else {
                    $arrAllocations[$row['schedulingTeamId']]['Weeks'][$strCurrentWeek][$row['iDay']]["InBuilding"] = $row["inBuilding"];
                }
                $arrAllocations[$row['schedulingTeamId']]['Weeks'][$strCurrentWeek][$row['iDay']]["Duration"] = $duration;
                $intMealBreak = GetMealTime($duration * 100, date("Y-m-d", $uThisDate), $intBreakID, $arrBreaks);
                if (strtotime($strLeaveHasMealFrom) < $uThisDate && stripos($strDutyname, 'leave') !== false) {
                    $arrAllocations[$row['schedulingTeamId']]['Weeks'][$strCurrentWeek][$row['iDay']]['DurationLessMeal'] = $duration;
                } else {
                    $arrAllocations[$row['schedulingTeamId']]['Weeks'][$strCurrentWeek][$row['iDay']]['DurationLessMeal'] = $duration - $intMealBreak;
                }
                $intConfirmedDays = $arrTeamDefaults[$row['schedulingTeamId']]['ConfirmedDays'];
                $thisdate = datefromweek($row['WeekNumber'], $row['iDay']);
                $CellClass = SetDutyClass($thisdate, $intMaskDays, $intMaskType, $isworking);
                $arrAllocations[$row['schedulingTeamId']]['Weeks'][$strCurrentWeek][$row['iDay']]['ShowRotaAsWell'] = ShowRotaAsWell($thisdate, $intConfirmedDays);
                $arrAllocations[$row['schedulingTeamId']]['Weeks'][$strCurrentWeek][$row['iDay']]['CellClass'] = $CellClass;
                $arrAllocations[$row['schedulingTeamId']]['Weeks'][$strCurrentWeek][$row['iDay']]['TextColour'] = gettextcolour($row['DutyName'], $arrTextColours);

                if (is_null($row["dutyColorId"]) || $row["dutyColorId"] == '0') {
                    $arrAllocations[$row['schedulingTeamId']]['Weeks'][$strCurrentWeek][$row['iDay']]['BackColour'] = '#708090';
                    $arrAllocations[$row['schedulingTeamId']]['Weeks'][$strCurrentWeek][$row['iDay']]["allocateTextColour"] = '#fff0f5';
                } else {
                    $colorid = $row["dutyColorId"] ?? 0;
                    $ColorSQl = "exec [dbo].[usp_getMasterColorValueByColorId] ?";
                    $stmt = $pdo->prepare($ColorSQl);
                    $stmt->bindParam(1, $colorid, PDO::PARAM_INT);
                    $stmt->execute();
                    $result2 = $stmt->fetch(PDO::FETCH_ASSOC);
                    if (isset($result2) && count($result2) && !empty($result2['ColourBackground']) && !empty($result2['ColourFont'])) {
                        $arrAllocations[$row['schedulingTeamId']]['Weeks'][$strCurrentWeek][$row['iDay']]['BackColour'] = '#' . $result2['ColourBackground'];
                        $arrAllocations[$row['schedulingTeamId']]['Weeks'][$strCurrentWeek][$row['iDay']]["allocateTextColour"] = '#' . $result2['ColourFont'];
                    } else {
                        $arrAllocations[$row['schedulingTeamId']]['Weeks'][$strCurrentWeek][$row['iDay']]['BackColour'] = '#708090';
                        $arrAllocations[$row['schedulingTeamId']]['Weeks'][$strCurrentWeek][$row['iDay']]["allocateTextColour"] = '#fff0f5';
                    }

                }
            }
        }
    }

    if (isset($arrAllocations)) {
        return ($arrAllocations);
    } else {
        return [];
    }

}

function ReadRotasIndividual($intStartWeek, $intEndWeek, $strStaffNumber, $arrTextColours, $intLeaveCaller = 0)
{
    $db = OpenDatabase();
    // ##################################################### Allocate Rotas #####################################################
    // Get the Rota.....
    if ($intLeaveCaller == 0) {
        $strQuery = "SELECT          Staff.Forename + ' ' + Staff.Surname AS FullName, Staff.SortCode, Staff.StaffNumber, Staff.DepartmentID, Rotas.DepartmentID AS RotaDepartmentID,
                                                     Rotas.StartWeek, Rotas.iWeek, Rotas.Saturday, Rotas.Sunday, Rotas.Monday, Rotas.Tuesday, Rotas.Wednesday, Rotas.Thursday, Rotas.Friday
                                     FROM            Staff
                                     INNER JOIN      Rotas ON Staff.StaffNumber = Rotas.StaffNumber AND Staff.DepartmentID = Rotas.DepartmentID
                                     LEFT OUTER JOIN Staff_Web_Config_Departments_Link ON Staff.DepartmentID = Staff_Web_Config_Departments_Link.DepartmentID
                                     AND             Staff.Login = Staff_Web_Config_Departments_Link.Login
                                     WHERE           (Staff.StaffNumber = '$strStaffNumber') AND (ISNULL(Staff_Web_Config_Departments_Link.HideRota, 1) = 0)";
    } else {
        $strQuery = "SELECT          Staff.Forename + ' ' + Staff.Surname AS FullName, Staff.SortCode, Staff.StaffNumber, Staff.DepartmentID, Rotas.DepartmentID AS RotaDepartmentID,
                                                     Rotas.StartWeek, Rotas.iWeek, Rotas.Saturday, Rotas.Sunday, Rotas.Monday, Rotas.Tuesday, Rotas.Wednesday, Rotas.Thursday, Rotas.Friday
                                     FROM            Staff
                                     INNER JOIN      Rotas ON Staff.StaffNumber = Rotas.StaffNumber AND Staff.DepartmentID = Rotas.DepartmentID
                                     LEFT OUTER JOIN Staff_Web_Config_Departments_Link ON Staff.DepartmentID = Staff_Web_Config_Departments_Link.DepartmentID
                                     AND             Staff.Login = Staff_Web_Config_Departments_Link.Login
                                     WHERE           (Staff.StaffNumber = '$strStaffNumber')
                                     AND             (ISNULL(Staff_Web_Config_Departments_Link.HideRota, 1) = 0)
                                     OR              (Staff.StaffNumber = N'$strStaffNumber')
                                     AND             (ISNULL(Staff_Web_Config_Departments_Link.HideRota, 1) = 2)";
    }

    //echo $strQuery;
    $rsRota = sqlsrv_query($db, $strQuery);

    while ($row = sqlsrv_fetch_array($rsRota)) {
        $arrRota[$row["DepartmentID"]]["StaffNumber"] = $row["StaffNumber"];
        $arrRota[$row["DepartmentID"]]["FullName"] = $row["FullName"];
        $arrRota[$row["DepartmentID"]]["SortCode"] = $row["SortCode"];
        $arrRota[$row["RotaDepartmentID"]]["RotaStarts"] = $row["StartWeek"];
        if (!isset($arrRota[$row["RotaDepartmentID"]]["WeeksInRota"])) {
            $arrRota[$row["RotaDepartmentID"]]["WeeksInRota"] = 1;
        } else {
            $arrRota[$row["RotaDepartmentID"]]["WeeksInRota"] = $arrRota[$row["RotaDepartmentID"]]["WeeksInRota"] + 1;
        }
        $arrRota[$row["RotaDepartmentID"]]["Weeks"][$row["iWeek"]][0] = $row["Saturday"];
        $arrRota[$row["RotaDepartmentID"]]["Weeks"][$row["iWeek"]][1] = $row["Sunday"];
        $arrRota[$row["RotaDepartmentID"]]["Weeks"][$row["iWeek"]][2] = $row["Monday"];
        $arrRota[$row["RotaDepartmentID"]]["Weeks"][$row["iWeek"]][3] = $row["Tuesday"];
        $arrRota[$row["RotaDepartmentID"]]["Weeks"][$row["iWeek"]][4] = $row["Wednesday"];
        $arrRota[$row["RotaDepartmentID"]]["Weeks"][$row["iWeek"]][5] = $row["Thursday"];
        $arrRota[$row["RotaDepartmentID"]]["Weeks"][$row["iWeek"]][6] = $row["Friday"];
    }

    if (isset($arrRota)) {
        foreach ($arrRota as $intDepID => $arrDepRota) {
            if (!isset($arrAllocations[$intDepID][$strStaffNumber]["StaffNumber"])) {
                $arrAllocations[$intDepID]["StaffNumber"] = $arrRota[$intDepID]["StaffNumber"];
                $arrAllocations[$intDepID]["FullName"] = $arrRota[$intDepID]["FullName"];
                $arrAllocations[$intDepID]["SortCode"] = $arrRota[$intDepID]["SortCode"];
                $arrAllocations[$intDepID]["DutyColour"] = $arrRota[$intDepID]["DutyColour"];
            }
            // Now read this into the dates.....

            $intCurWeek = $intStartWeek;
            while ($intCurWeek <= $intEndWeek) {
                $intWeekOfRota = getrotaweek($intCurWeek, $arrRota[$intDepID]["RotaStarts"], $arrRota[$intDepID]["WeeksInRota"]);

                for ($i = 0; $i <= 6; $i++) {
                    $strCurrDate = datefromweek($intCurWeek, $i);
                    $arrAllocations[$intDepID]['Weeks'][$intCurWeek][$i]["edited"] = 0;
                    if (isset($arrRota[$intDepID]['Weeks'][$intWeekOfRota][$i])) {
                        $strDutyname = $arrRota[$intDepID]['Weeks'][$intWeekOfRota][$i];
                    } else {
                        $strDutyname = 'Unallocated';
                    }
                    $arrAllocations[$intDepID]['Weeks'][$intCurWeek][$i]["Duty"] = $strDutyname;
                    $arrAllocations[$intDepID]['Weeks'][$intCurWeek][$i]["RotaDuty"] = $strDutyname;
                    $arrAllocations[$intDepID]['Weeks'][$intCurWeek][$i]["IsRota"] = 1;
                    if (isset($arrTextColours)) {
                        $isworking = GetIsNotWorking($strDutyname, $arrTextColours);
                    } else {
                        $isworking = 1;
                    }
                    $arrAllocations[$intDepID]['Weeks'][$intCurWeek][$i]["isworking"] = $isworking;
                    $arrAllocations[$intDepID]['Weeks'][$intCurWeek][$i]["Rotaisworking"] = $isworking;

                    if ($isworking == 0) {
                        $CellClass = "NotFixedOFF";
                    } else {
                        $CellClass = "NotFixedON";
                    }
                    $arrAllocations[$intDepID]['Weeks'][$intCurWeek][$i]["CellClass"] = $CellClass;
                    $arrAllocations[$intDepID]['Weeks'][$intCurWeek][$i]["RotaCellClass"] = $CellClass;
                    $strTextColour = gettextcolour($strDutyname, $arrTextColours);
                    $arrAllocations[$intDepID]['Weeks'][$intCurWeek][$i]["TextColour"] = $strTextColour;
                    $arrAllocations[$intDepID]['Weeks'][$intCurWeek][$i]["RotaTextColour"] = $strTextColour;
                    $arrAllocations[$intDepID]['Weeks'][$intCurWeek][$i]["Dutycomments"] = 0;
                    $arrAllocations[$intDepID]['Weeks'][$intCurWeek][$i]["personcomments"] = 0;
                }
                $intCurWeek = addweeks($intCurWeek, 1);
            }
        }
    }

    if (isset($arrAllocations)) {
        return ($arrAllocations);
    }

}

function GetTeamDefaults($intUserId = 0, $schedulingteamid = 0)
{
    $arrTeam = array();
    $schedulingObj = new classSchedulingTeam();
    $resultschedteam = json_decode($schedulingObj->getSchedulingTeamDetails($intUserId, $schedulingteamid, ''), true);
    if (!empty($resultschedteam)) {
        foreach ($resultschedteam as $row) {
            $intCurrID = $row["schedulingTeamId"];
            $arrTeam[$intCurrID]["Description"] = $row["schedulingTeamName"];
            $arrTeam[$intCurrID]["MaskAfter"] = $row["maskAfter"];
            $arrTeam[$intCurrID]["MaskType"] = $row["maskType"];
            $arrTeam[$intCurrID]["ConfirmedDays"] = isset($row["ConfirmedDays"]) ? $row["ConfirmedDays"] : '';
            $arrTeam[$intCurrID]["DailyEditPeriod"] = $row["restrictedEditing"];
            $arrTeam[$intCurrID]["DailyEditStart"] = $row["editingStart"];
            $arrTeam[$intCurrID]["DailyEditEnd"] = $row["editingEnd"];
            $arrTeam[$intCurrID]["DailyAutoWeekend"] = $row["WeekendOnly"];
            $arrTeam[$intCurrID]["SignInDays"] = $row["signInDays"];
            $arrTeam[$intCurrID]["AllowInBuilding"] = $row["allowInBuilding"];
            $arrTeam[$intCurrID]["ColourWeek"] = $row["colourWeek"];
            $arrTeam[$intCurrID]["AllowApplyOvertime"] = $row["allowOvertimeRequests"];
            $arrTeam[$intCurrID]["LocksEnd"] = $row["locksEnd"];
            $arrTeam[$intCurrID]["HideDailyView"] = $row["DailyViewMasking"];
            $arrTeam[$intCurrID]["LocksRollWeek"] = $row["locksWeekataTime"];
            $arrTeam[$intCurrID]["WeeksViewAllowed"] = $row["restrictedEditing"];
            $arrTeam[$intCurrID]["AutoImport"] = $row["NoofAutoAutoimportWeeks"];
            $arrTeam[$intCurrID]["HasDutiesView"] = $row["showProductionView"];
            $arrTeam[$intCurrID]["HasJobsInWeeklyView"] = $row["ShowJobsInWeeklyView"];
            $arrTeam[$intCurrID]["AutoLockToday"] = $row["autoLockTodayTimer"];
            $arrTeam[$intCurrID]["LeaveHasMealDate"] = isset($row['defaultRotaStartDate']) ? date('Y-m-d', strtotime($row['defaultRotaStartDate'])) : '';
            $arrTeam[$intCurrID]["hasGridChecks"] = $row["hasGridChecks"];
            $arrTeam[$intCurrID]["FreelancerMaskingDays"] = $row["freelancerMaskingDays"];
            $arrTeam[$intCurrID]["FreelancerMasking"] = $row["freelancerMasking"];
            $arrTeam[$intCurrID]["DailyViewMaskingDays"] = ($row["dailyViewMaskingDays"] == 0) ? '999' : $row["dailyViewMaskingDays"];
            $arrTeam[$intCurrID]["numberofDaysAllowedEditing"] = $row["numberofDaysAllowedEditing"];
            $arrTeam[$intCurrID]["showLock"] = $row["restrictedEditing"] ?? 0;
            $arrTeam[$intCurrID]["IsRestrictCopyDuty"] = $row["IsRestrictCopyDuty"] ?? 0;
        }
    }

    return $arrTeam;
}

function GetDeptDefaults($intDeptID = 0)
{
    $db = OpenDatabase();

    $strQuery = "SELECT        ID, FullName, MaskAfter, MaskType, ConfirmedDays, DailyEditStart, DailyEditEnd, DailyEditPeriod, DailyAutoWeekend,
                             SignInDays, AllowInBuilding, ColourWeek, AllowApplyOvertime, LocksEnd, HideDailyView, LocksRollWeek,
                             isnull(WeeksView, 0) as WeeksView, isnull(AutoImport, 0) as AutoImport,  isnull(HasDutiesView, 0) as HasDutiesView,
                             isnull(AutoLockToday, 0) as AutoLockToday, LeaveHasMealDate
               FROM          Departments";
    if ($intDeptID != 0) {
        $strQuery .= " WHERE        (ID = $intDeptID)";

    }
    //echo $strQuery;
    $rsDepts = sqlsrv_query($db, $strQuery);
    while ($row = sqlsrv_fetch_array($rsDepts)) {
        $intCurrID = $row["ID"];
        $arrDept[$intCurrID]["Description"] = $row["FullName"];
        $arrDept[$intCurrID]["MaskAfter"] = $row["MaskAfter"];
        $arrDept[$intCurrID]["MaskType"] = $row["MaskType"];
        $arrDept[$intCurrID]["ConfirmedDays"] = $row["ConfirmedDays"];
        $arrDept[$intCurrID]["DailyEditPeriod"] = $row["DailyEditPeriod"];
        $arrDept[$intCurrID]["DailyEditStart"] = $row["DailyEditStart"];
        $arrDept[$intCurrID]["DailyEditEnd"] = $row["DailyEditEnd"];
        $arrDept[$intCurrID]["DailyAutoWeekend"] = $row["DailyAutoWeekend"];
        $arrDept[$intCurrID]["SignInDays"] = $row["SignInDays"];
        $arrDept[$intCurrID]["AllowInBuilding"] = $row["AllowInBuilding"];
        $arrDept[$intCurrID]["ColourWeek"] = $row["ColourWeek"];
        $arrDept[$intCurrID]["AllowApplyOvertime"] = $row["AllowApplyOvertime"];
        $arrDept[$intCurrID]["LocksEnd"] = $row["LocksEnd"];
        $arrDept[$intCurrID]["HideDailyView"] = $row["HideDailyView"];
        $arrDept[$intCurrID]["LocksRollWeek"] = $row["LocksRollWeek"];
        $arrDept[$intCurrID]["WeeksViewAllowed"] = $row["WeeksView"];
        $arrDept[$intCurrID]["AutoImport"] = $row["AutoImport"];
        $arrDept[$intCurrID]["HasDutiesView"] = $row["HasDutiesView"];
        $arrDept[$intCurrID]["AutoLockToday"] = $row["AutoLockToday"];
        $arrDept[$intCurrID]["LeaveHasMealDate"] = $row['LeaveHasMealDate']->format('Y-m-d');
    }
    if (isset($arrDept)) {
        return ($arrDept);

    }
}

/**
 *   This function is used to return the Duty Name based on the masking type.
 *
 * @param $strDutyname This param contains the Duty Name information
 * @param $intMaskType This param contains the Mask Type information
 *        0 - Hide All Letters
 *        1 - Show First Letter Only
 *        2 - Show All Letter
 *
 * @return string Returns the Duty Name as per the masking type
 */

function filterDuty($strDutyname, $intMaskType)
{

    $strDutyname = trim($strDutyname);

    switch ($intMaskType) {
        case 0:
            $returnDuty = '';
            break;
        case 1:
            if (is_null($strDutyname)) {
                $returnDuty = "Z";
            } else {
                if (is_numeric(substr($strDutyname, 2, 1)) || substr($strDutyname, 2, 1) == " ") {
                    $returnDuty = substr($strDutyname, 0, 1);
                } else {
                    $returnDuty = $strDutyname;
                }
            }
            break;
        case 2:
            $returnDuty = $strDutyname;
            break;
    }
    return $returnDuty;

}

function GetDutyFiltersByDepartment($intTeamID, $intOption = 0)
{
    //change to SP
    $pdo = OpenDBLinkA7();
    if ($intOption == 0) {
        $strQuery = "SELECT      Description, DutyFilter, SortCodeFilter, JobStarts, JobContains,
                            Filter, SortCode, SortOrder, isnull(AndMatch, 0) as AndMatch, FilterType,
                            ISNULL(BaseCodes, '') AS BaseCodes, ISNULL(ExtraDepartments, '') AS ExtraDepartments, id,isPublic
                            FROM        AutoPagesFilters
                            WHERE       (SchedulingTeamId = $intTeamID)
                            ORDER BY    Description";
    } else {
        if ($intOption == 1) {
            $strQuery = "SELECT Description,
                                        ISNULL(DutyFilter, N'') AS DutyFilter, SortCodeFilter, JobStarts, JobContains,
                                        Filter, SortCode, SortOrder, ISNULL(AndMatch, 0) AS AndMatch, FilterType,
                                        ISNULL(BaseCodes, '') AS BaseCodes, ISNULL(ExtraDepartments, '') AS ExtraDepartments, id,isPublic
                                    FROM AutoPagesFilters (NOLOCK)
                                    WHERE (isPublic = 1) AND (SchedulingTeamId = $intTeamID) AND (ISNULL(DutyFilter, N'') <> N'')
                                        AND (DutyFilter not in ('*','&','!',';','','NULL') OR AdditionalTeams not in ('*','&','!',';','','NULL') OR DutyLabel not in ('*','&','!',';','','NULL'))
                                    ORDER BY Description";
        } else {
            $strQuery = "SELECT      Description, DutyFilter, SortCodeFilter, JobStarts, JobContains,
                            Filter, SortCode, SortOrder, isnull(AndMatch, 0) as AndMatch, FilterType,
                            ISNULL(BaseCodes, '') AS BaseCodes, ISNULL(ExtraDepartments, '') AS ExtraDepartments, id,isPublic
                            FROM        AutoPagesFilters
                            WHERE       SchedulingTeamId = $intTeamID AND FilterType IN(0,1)
                            ORDER BY    Description";
        }
    }
    $stmt = $pdo->prepare($strQuery);
    $stmt->execute();
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $arrFilters = array();
    foreach ($result as $row) {
        $arrFilters[$row['FilterType']][$row['id']]['Description'] = $row['Description'];
        $arrFilters[$row['FilterType']][$row['id']]['JobFilter'] = $row['Filter'];
        $arrFilters[$row['FilterType']][$row['id']]['JobContains'] = $row['JobContains'];
        $arrFilters[$row['FilterType']][$row['id']]['JobStarts'] = $row['JobStarts'];
        $arrFilters[$row['FilterType']][$row['id']]['DutyFilter'] = $row['DutyFilter'];
        $arrFilters[$row['FilterType']][$row['id']]['SortCodeFilter'] = $row['SortCodeFilter'];
        $arrFilters[$row['FilterType']][$row['id']]['ShowSortCode'] = $row['SortCode'];
        $arrFilters[$row['FilterType']][$row['id']]['SortOrder'] = $row['SortOrder'];
        $arrFilters[$row['FilterType']][$row['id']]['AndMatch'] = $row['AndMatch'];
        $arrFilters[$row['FilterType']][$row['id']]['FilterType'] = $row['FilterType'];
        $arrFilters[$row['FilterType']][$row['id']]['isPublic'] = $row['isPublic'];
        if ($row['BaseCodes'] != '') {
            $arrBaseCodes = explode(',', $row['BaseCodes']);
            $arrFilters[$row['FilterType']][$row['id']]['BaseCodes'] = $arrBaseCodes;
        }
        if ($row['ExtraDepartments'] != '') {
            $arrExtraDepartments = explode(',', $row['ExtraDepartments']);
            $arrFilters[$row['FilterType']][$row['id']]['ExtraDepartments'] = $arrExtraDepartments;
        }

    }

    return ($arrFilters);
}
/**
 * Description : get Product Group information
 * @param SchedulingTeamId
 * return [] on sucess and false on error
 */

function GetProdViewGroups($intTeamID)
{
    $pdo = OpenDBLinkA7();
    try {
        $strQuery = "SELECT id, Description, Filter, SortOrder FROM  ProdViewGroups WHERE ([SchedulingTeamId] = ?) ORDER BY SortOrder";
        $stmt = $pdo->prepare($strQuery);
        $stmt->bindValue(1, $intTeamID, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($result)) {
            foreach ($result as $row) {
                $arrViews[$row['id']]['Description'] = $row['Description'];
                $arrViews[$row['id']]['Filter'] = $row['Filter'];
                $arrViews[$row['id']]['SortOrder'] = $row['SortOrder'];
            }
        }
        if (isset($arrViews)) {
            return ($arrViews);
        } else {
            return false;
        }
    } catch (PDOException $e) {
        logger()->critical('DB error', (array) $e);
    }
    return false;

}
/**
 * Description : GetShiftTextColours By SEtup
 * return []
 */

function GetShiftTextColours()
{
    $pdo = OpenDBLinkA7();
    $arrColours = [];
    try {
        $strQuery = "SELECT Description, TextColour, ID, DivisionID FROM  AllocationsTextColours ORDER BY   Description";
        $stmt = $pdo->prepare($strQuery);
        $stmt->execute();
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($result as $row) {
            $arrColours[$row['ID']]['Description'] = $row['Description'];
            $arrColours[$row['ID']]['TextColour'] = $row['TextColour'];
            $arrColours[$row['ID']]['DivisionID'] = $row['DivisionID'];
        }
    } catch (PDOException $e) {
        logger()->critical('DB error', (array) $e);
    }

    return $arrColours;
}

function explainkey($key)
{
    $txtrtn = '';
    for ($i = 0; $i < strlen($key); $i++) {
        $currchar = substr($key, $i, 1);
        switch ($currchar) {
            case '*':
                $txtrtn .= 'Any sequence of characters<br>';
                break;

            case '@':
                $txtrtn .= 'Any letter<br>';
                break;

            case '-':
                $txtrtn .= 'A space<br>';
                break;
            case '~':
                $txtrtn .= 'Any numeric character<br>';
                break;
            case '!':
                $txtrtn .= 'No further characters<br>';
                break;
            default:
                $txtrtn .= 'Literal character ' . $currchar . '<br>';
        }

    }
    return ($txtrtn);
}

function GetIsNotWorking($strDutyname, $arrNotWorking)
{
    // $arrNotWorking contains a list of duties that are to be marked as Not working
    $intIsWorking = 1;
    foreach ($arrNotWorking as $intID => $arrValue) {
        if (strtoupper(substr($strDutyname, 0, strlen($arrValue['Description']))) == strtoupper($arrValue['Description'])) {
            $intIsWorking = 0;
            break;
        }
    }
    return $intIsWorking;
}

function FilterAllocationsCanDo($arrAllocations, $arrDutiesCanDo, $WeekNumber, $intDepartmentID)
{
// Get whether we are GMT or BST
    $startdate = datefromweek($WeekNumber);
    $uDate = strtotime($startdate);

    for ($i = 0; $i < 7; $i++) {
        $arrBST[$i] = date("I", $uDate);
        //add a day...
        $uDate = $uDate + 86400;
    }

// There will only ever be one week
    foreach ($arrAllocations as $sn => $arrPerson) {
        $RemovePerson = 1;
        foreach ($arrPerson[$WeekNumber] as $day => $arrDuties) {
            $isBST = $arrBST[$day];
            if (isset($arrDuties[$intDepartmentID])) {
                $strDutyname = $arrDuties[$intDepartmentID]['Duty'];
                //echo $strDutyname.' ';

                $RemoveDuty = 1;
                // We are only interested in duties with a space after the desc
                $pos = strpos($strDutyname, ' ');
                if ($pos !== false) {
                    //echo $pos.'<br>';

                    if ($pos < 5) {
                        $DutySub = trim(substr($strDutyname, 0, $pos));
                        if (isset($arrDutiesCanDo[$DutySub])) {
                            if (!isset($arrDutiesCanDo[$DutySub][$isBST][$day]['staff'][$sn])) {
                                $RemoveDuty = 0;
                            }
                        }
                    }
                }
            } else {
                $RemoveDuty = 1;
            }
            if ($RemoveDuty == 1) {
                unset($arrAllocations[$sn][$WeekNumber][$day]);
            } else {
                $RemovePerson = 0;
            }
        }
        // Have we removed every duty?
        if ($RemovePerson == 1) {
            unset($arrAllocations[$sn]);
        }
    }
    return ($arrAllocations);
}

function ReadRotaPattern($ScheduledPersonID)
{

    $pdo = OpenDBLinkA7();
    // Get the Rota.....
    $query = 'exec [dbo].[usp_GET_RotasByPerson] ?, ?';
    $stmtR = $pdo->prepare($query);
    $stmtR->bindValue(1, $ScheduledPersonID, PDO::PARAM_INT);
    $stmtR->bindValue(2, date('d/m/Y', strtotime("first saturday of " . date('Y-m-d'))), PDO::PARAM_STR);
    $stmtR->execute();
    $resultR = $stmtR->fetch(PDO::FETCH_ASSOC);
    $rotaId = isset($resultR['RotaID']) ? $resultR['RotaID'] : '';
    $strQuery = "exec [dbo].[usp_GET_RotaDuties] ?,0,0,?";
    $stmt = $pdo->prepare($strQuery);
    $stmt->bindValue(1, $rotaId, PDO::PARAM_INT);
    $stmt->bindValue(2, date('d/m/Y'), PDO::PARAM_STR);
    $stmt->execute();
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $arrRota = array();
    $totalWorkingRecord = 0;
    $totalWorkingRecord1 = 0;
    foreach ($result as $row) {
        switch ($row["DayOfRota"]) {
            case 0:$strDay = 'Saturday';
                break;
            case 1:$strDay = 'Sunday';
                break;
            case 2:$strDay = 'Monday';
                break;
            case 3:$strDay = 'Tuesday';
                break;
            case 4:$strDay = 'Wednesday';
                break;
            case 5:$strDay = 'Thursday';
                break;
            case 6:$strDay = 'Friday';
                break;

        }
        if(empty($row["DutyName"])) {
            continue;
        }
        $arrRota[$row["RotaWeek"]][$strDay]['DutyName'][] = substr($row["DutyName"], 0, 20);
        $arrRota[$row["RotaWeek"]][$strDay]['Duration'][] = (($arrRota[$row["RotaWeek"]][$strDay]['DutyName']) && (!in_array($row["DutyName"], array('-', '--', '--(N>>)', '--(N<<)', 'U(N<<)', 'U(N>>)', '-*')))) ? $row["DurationExc"] : '';
        
        $tempShiftType = (($row["StartTime"] >= 68400) || ($row["StartTime"] < 10800)) ? 'N' : 'D';
        $tempShiftType1 = ($row["IsNightShift"]) ? 'N' : 'D';
		$tempShiftType = in_array($row["DutyName"], array('-', '--', '--(N>>)', '--(N<<)', 'U(N<<)', 'U(N>>)', '-*')) ? '' : $tempShiftType;
		$tempShiftType1 = in_array($row["DutyName"], array('-', '--', '--(N>>)', '--(N<<)', 'U(N<<)', 'U(N>>)', '-*')) ? '' : $tempShiftType1;
        $arrRota[$row["RotaWeek"]][$strDay]['Shift'][] = ($row["DutyTypeID"] > 1) ? $tempShiftType1 : $tempShiftType;
        
        $arrRota[$row["RotaWeek"]]['CurrentWeekInRota'] = $row['CurrentWeekInRota'];
        $arrRota[$row["RotaWeek"]]['WeeksInRota'] = $row['WeeksInRota'];
        $arrRota[$row["RotaWeek"]]['RotaStartWeek'] = $row['RotaStartWeek'];
        $totalWorkingRecord1 = ((count($arrRota[$row["RotaWeek"]][$strDay]['Shift']) == 1) && (!in_array($row["DutyName"], array('-', '--', '--(N>>)', '--(N<<)', 'U(N<<)', 'U(N>>)', '-*')))) ? ++$totalWorkingRecord : $totalWorkingRecord;
        $arrRota[$row["RotaWeek"]]['totalWorkingRecord1'] = $totalWorkingRecord1;
    }

    if (isset($arrRota)) {
        return ($arrRota);
    } else {
        return [];
    }
}

function ReadRotaPatternDepartment($teamId)
{
    $pdo = OpenDBLinkA7();
    $strQuery = "exec [dbo].[usp_ReadRotaPatternTeam] ?";
    $stmt = $pdo->prepare($strQuery);
    $stmt->bindParam(1, $teamId, PDO::PARAM_INT);
    $stmt->execute();
    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $satVar = 0;
    foreach ($result as $row) {
        $arrRota[$row["StaffNumber"]]["FullName"] = $row["FullName"];
        $arrRota[$row["StaffNumber"]]["RotaStarts"] = $row["RotaStartWeek"];
        $arrRota[$row["StaffNumber"]]["EFT"] = $row["EFT"];
        $arrRota[$row["StaffNumber"]]["ContractType"] = $row["ContractType"];
        $arrRota[$row["StaffNumber"]]["SortCode"] = $row["SortCode"];
        $arrRota[$row["StaffNumber"]]["Team"] = $row["TeamDescription"];
        $arrRota[$row["StaffNumber"]]["Manager"] = $row["Manager"];
        $arrRota[$row["StaffNumber"]]["WeeksInRota"] = $row["WeeksInRota"];
        $arrRota[$row["StaffNumber"]]["RotaID"] = $row["RotaID"];
        $arrRota[$row["StaffNumber"]]["ScheduledPersonID"] = $row["ScheduledPersonID"];
        $row["NightShiftCount"] = $row["NightShiftCount"] ? $row["NightShiftCount"] : 0;
        $row["DayShiftCount"] = $row["DayShiftCount"] ? $row["DayShiftCount"] : 0;
        $row["MiscDutyCount"] = $row["MiscDutyCount"] ? $row["MiscDutyCount"] : 0;
        $arrRota[$row["StaffNumber"]]["NightsInRota"] += $row["NightShiftCount"];
        $arrRota[$row["StaffNumber"]]["DaysInRota"] += $row["DayShiftCount"];
        $arrRota[$row["StaffNumber"]]["MiscDaysInRota"] += $row["MiscDutyCount"];
        $arrRota[$row["StaffNumber"]]["HoursInRota"] += ($row["HoursInRota"] > 0) ? number_format((float) $row["HoursInRota"], 2, '.', '') : 0;

        if (!empty($row["Saturday"])) {
            $satVar = $satVar + 1;
            if (isset($arrRota1[$row["StaffNumber"]]["Saturday"][$row["RotaWeek"]])) {
                if (($row["MiscDutyCount"] > 0)) {
                    $arrRota[$row["StaffNumber"]]["HoursInRota"] = $arrRota[$row["StaffNumber"]]["HoursInRota"] - ($row["HoursInRota"] / ($row["NightsInRota"] + $row["MiscDutyCount"] + $row["NightShiftCount"]));
                    $arrRota[$row["StaffNumber"]]["MiscDaysInRota"] = $arrRota[$row["StaffNumber"]]["MiscDaysInRota"] - 1;
                }
                $arrRota1[$row["StaffNumber"]]["Saturday"][$row["RotaWeek"]] += 1;
            } else {
                $arrRota1[$row["StaffNumber"]]["Saturday"][$row["RotaWeek"]] += 1;
            }
        }
        if (!empty($row["Sunday"])) {
            if (isset($arrRota1[$row["StaffNumber"]]["Sunday"][$row["RotaWeek"]])) {
                if (($row["MiscDutyCount"] > 0)) {
                    $arrRota[$row["StaffNumber"]]["HoursInRota"] = $arrRota[$row["StaffNumber"]]["HoursInRota"] - ($row["HoursInRota"] / ($row["NightsInRota"] + $row["MiscDutyCount"] + $row["NightShiftCount"]));
                    $arrRota[$row["StaffNumber"]]["MiscDaysInRota"] = $arrRota[$row["StaffNumber"]]["MiscDaysInRota"] - 1;
                }
                $arrRota1[$row["StaffNumber"]]["Sunday"][$row["RotaWeek"]] += 1;
            } else {
                $arrRota1[$row["StaffNumber"]]["Sunday"][$row["RotaWeek"]] += 1;
            }
        }
        if (!empty($row["Monday"])) {
            if (isset($arrRota1[$row["StaffNumber"]]["Monday"][$row["RotaWeek"]])) {
                if (($row["MiscDutyCount"] > 0)) {
                    $arrRota[$row["StaffNumber"]]["HoursInRota"] = $arrRota[$row["StaffNumber"]]["HoursInRota"] - ($row["HoursInRota"] / ($row["NightsInRota"] + $row["MiscDutyCount"] + $row["NightShiftCount"]));
                    $arrRota[$row["StaffNumber"]]["MiscDaysInRota"] = $arrRota[$row["StaffNumber"]]["MiscDaysInRota"] - 1;
                }
                $arrRota1[$row["StaffNumber"]]["Monday"][$row["RotaWeek"]] += 1;
            } else {
                $arrRota1[$row["StaffNumber"]]["Monday"][$row["RotaWeek"]] += 1;

            }
        }
        if (!empty($row["Tuesday"])) {
            if (isset($arrRota1[$row["StaffNumber"]]["Tuesday"][$row["RotaWeek"]])) {
                if (($row["MiscDutyCount"] > 0)) {
                    $arrRota[$row["StaffNumber"]]["HoursInRota"] = $arrRota[$row["StaffNumber"]]["HoursInRota"] - ($row["HoursInRota"] / ($row["NightsInRota"] + $row["MiscDutyCount"] + $row["NightShiftCount"]));
                    $arrRota[$row["StaffNumber"]]["MiscDaysInRota"] = $arrRota[$row["StaffNumber"]]["MiscDaysInRota"] - 1;
                }
                $arrRota1[$row["StaffNumber"]]["Tuesday"][$row["RotaWeek"]] += 1;
            } else {
                $arrRota1[$row["StaffNumber"]]["Tuesday"][$row["RotaWeek"]] += 1;
            }
        }
        if (!empty($row["Wednesday"])) {
            if (isset($arrRota1[$row["StaffNumber"]]["Wednesday"][$row["RotaWeek"]])) {
                if (($row["MiscDutyCount"] > 0)) {
                    $arrRota[$row["StaffNumber"]]["HoursInRota"] = $arrRota[$row["StaffNumber"]]["HoursInRota"] - ($row["HoursInRota"] / ($row["NightsInRota"] + $row["MiscDutyCount"] + $row["NightShiftCount"]));
                    $arrRota[$row["StaffNumber"]]["MiscDaysInRota"] = $arrRota[$row["StaffNumber"]]["MiscDaysInRota"] - 1;
                }
                $arrRota1[$row["StaffNumber"]]["Wednesday"][$row["RotaWeek"]] += 1;
            } else {
                $arrRota1[$row["StaffNumber"]]["Wednesday"][$row["RotaWeek"]] += 1;
            }
        }
        if (!empty($row["Thursday"])) {
            if (isset($arrRota1[$row["StaffNumber"]]["Thursday"][$row["RotaWeek"]])) {
                if (($row["MiscDutyCount"] > 0)) {
                    $arrRota[$row["StaffNumber"]]["HoursInRota"] = $arrRota[$row["StaffNumber"]]["HoursInRota"] - ($row["HoursInRota"] / ($row["NightsInRota"] + $row["MiscDutyCount"] + $row["NightShiftCount"]));
                    $arrRota[$row["StaffNumber"]]["MiscDaysInRota"] = $arrRota[$row["StaffNumber"]]["MiscDaysInRota"] - 1;
                }
                $arrRota1[$row["StaffNumber"]]["Thursday"][$row["RotaWeek"]] += 1;
            } else {
                $arrRota1[$row["StaffNumber"]]["Thursday"][$row["RotaWeek"]] += 1;
            }
        }
        if (!empty($row["Friday"])) {
            if (isset($arrRota1[$row["StaffNumber"]]["Friday"][$row["RotaWeek"]])) {
                if (($row["MiscDutyCount"] > 0)) {
                    $arrRota[$row["StaffNumber"]]["HoursInRota"] = $arrRota[$row["StaffNumber"]]["HoursInRota"] - ($row["HoursInRota"] / ($row["NightsInRota"] + $row["MiscDutyCount"] + $row["NightShiftCount"]));
                    $arrRota[$row["StaffNumber"]]["MiscDaysInRota"] = $arrRota[$row["StaffNumber"]]["MiscDaysInRota"] - 1;
                }
                $arrRota1[$row["StaffNumber"]]["Friday"][$row["RotaWeek"]] += 1;
            } else {
                $arrRota1[$row["StaffNumber"]]["Friday"][$row["RotaWeek"]] += 1;
            }
        }

    }
    if (isset($arrRota)) {
        return ($arrRota);
    } else {
        return [];
    }
}

function ReadAllocationsAndJobsIndividual($intStartWeek, $intEndWeek, $schedulingPersonId, $arrTeamDefaults, $strUserLogin = 0, $isShiftleader)
{
    $arrTextColours = GetShiftTextColours();

    $uStartDate = strtotime(datefromweek($intEndWeek));
    if ($uStartDate > time()) {
        ReadAllocationsIndividual($intStartWeek, $intEndWeek, $schedulingPersonId, $arrTeamDefaults, $strUserLogin, 0, $isShiftleader);
    }

    $pdo = OpenDBLinkA7();
    try {

        $strQuery = "exec [dbo].[usp_get_ReadAllocationsAndJobsIndividual] ?,?,?,?";
        $stmt = $pdo->prepare($strQuery);
        // The parameters
        $stmt->bindParam(1, $intStartWeek, PDO::PARAM_INT);
        $stmt->bindParam(2, $intEndWeek, PDO::PARAM_INT);
        $stmt->bindParam(3, $schedulingPersonId, PDO::PARAM_INT);
        $stmt->bindParam(4, $strUserLogin, PDO::PARAM_STR);

        $stmt->execute();
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        logger()->critical('db error', (array) $e);
    }

    if (count($result) > 0) {
        foreach ($result as $row) {
            $intCurrDep = $row['schedulingTeamId'];
            $strCurrentWeek = $row['WeekNumber'];
            $intCurrentDay = $row['iDay'];
            $intMaskDays = $arrTeamDefaults[$intCurrDep]['MaskAfter'];
            $intMaskAfterUnixDate = strtotime("+$intMaskDays Days");
            $uThisDate = strtotime(datefromweek($strCurrentWeek, $intCurrentDay));
            $strDutyname = $row['DutyName'];
            if ($uThisDate > $intMaskAfterUnixDate) {
                $intMaskType = $arrTeamDefaults[$intCurrDep]['MaskType'];
                $strDutyname = filterDuty($strDutyname, $intMaskType);
                $arrAllocations[$row['schedulingTeamId']]['Weeks'][$row['WeekNumber']][$row['iDay']]['Masked'] = 1;
            }
            $arrAllocations[$row['schedulingTeamId']]['StaffNumber'] = $row['StaffNumber'];
            $arrAllocations[$row['schedulingTeamId']]['FullName'] = $row['FullName'];
            $arrAllocations[$row['schedulingTeamId']]['SortCode'] = $row['SortCode'];
            $arrAllocations[$row['schedulingTeamId']]['Weeks'][$row['WeekNumber']][$row['iDay']]['Duty'] = $strDutyname;
            $arrAllocations[$row['schedulingTeamId']]['Weeks'][$row['WeekNumber']][$row['iDay']]["IsRota"] = 0;
            $duration = round($row["Duration"], 2, PHP_ROUND_HALF_UP);
            if (!is_null($row["StartTime"])) {
                $starttime = gmdate("H:i", (intval($row["StartTime"])) + 1);
                $endtime = gmdate("H:i", (intval($row["EndTime"])) + 1);
                $arrAllocations[$row['schedulingTeamId']]['Weeks'][$row['WeekNumber']][$row['iDay']]["StartTime"] = $starttime;
                $arrAllocations[$row['schedulingTeamId']]['Weeks'][$row['WeekNumber']][$row['iDay']]["EndTime"] = $endtime;
            }
            $arrAllocations[$row['schedulingTeamId']]['Weeks'][$row['WeekNumber']][$row['iDay']]["Duration"] = $duration;
            $arrAllocations[$row['schedulingTeamId']]['Weeks'][$row['WeekNumber']][$row['iDay']]["HiddenDays"] = $row['HiddenDays'];
            $intConfirmedDays = $arrTeamDefaults[$row['schedulingTeamId']]['ConfirmedDays'];
            $thisdate = datefromweek($row['WeekNumber'], $row['iDay']);
            $arrAllocations[$row['schedulingTeamId']]['Weeks'][$row['WeekNumber']][$row['iDay']]['ShowRotaAsWell'] = ShowRotaAsWell($thisdate, $intConfirmedDays);
            if (!is_null($row["JobID"])) {
                $arrAllocations[$row['schedulingTeamId']]['Weeks'][$row['WeekNumber']][$row['iDay']]['Jobs'][$row["JobID"]]['JobName'] = $row['JobName'];
                $arrAllocations[$row['schedulingTeamId']]['Weeks'][$row['WeekNumber']][$row['iDay']]['Jobs'][$row["JobID"]]['StartTime'] = gmdate("H:i", intval($row["JobStartTime"]) + 1);
                $arrAllocations[$row['schedulingTeamId']]['Weeks'][$row['WeekNumber']][$row['iDay']]['Jobs'][$row["JobID"]]['EndTime'] = gmdate("H:i", intval($row["JobEndTime"]) + 1);
            }
        }
    }

    if (isset($arrAllocations)) {
        return ($arrAllocations);
    }
}
/**
 * Description : ReadAllocationsByStaffNumbers
 * @param : $arrScheduledPerson is not changed as Schedulled People [],
 * @param : $intWeekNumber str,
 * @param : $intAdmin int
 * return []
 */
function ReadAllocationsByStaffNumbers($arrScheduledPersons, $intWeekNumber, $intAdmin)
{
    $pdo = OpenDBLinkA7();
    $strScheduledPersons = implode("','", $arrScheduledPersons);
    // First Read the Rotas.....
    if ($intAdmin == 1) {
        try {
            $strQuery = "exec [dbo].[usp_GetallocationBySchedulledPersonID] :strScheduledPersons,:intWeekNumber";
            $stmt = $pdo->prepare($strQuery);
            $stmt->bindParam(':strScheduledPersons', $strScheduledPersons, PDO::PARAM_STR);
            $stmt->bindParam(':intWeekNumber', $intWeekNumber, PDO::PARAM_STR);
            $stmt->execute();
            $rsAllocations = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            logger()->critical('DB Error', (array) $e);
        }
    } else {
        // Get the Allocations using the Staff Numbers....
        try {
            $strQuery = "exec [dbo].[usp_GetPublishallocationBySchedulledPersonID] :strScheduledPersons,:intWeekNumber";
            $stmt = $pdo->prepare($strQuery);
            $stmt->bindParam(':strScheduledPersons', $strScheduledPersons, PDO::PARAM_STR);
            $stmt->bindParam(':intWeekNumber', $intWeekNumber, PDO::PARAM_STR);
            $stmt->execute();
            $rsAllocations = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            logger()->critical('DB Error', (array) $e);
        }
    }
    if (!empty($rsAllocations)) {
        foreach ($rsAllocations as $row) {
            //$arrAllocations[$row['Login']][$row['iDay']] = $row['DutyName'].' ('.$row['FullName'].')';
            $arrAllocations[$row['Login']][$row['iDay']] = $row['DutyName'];
        }
    }

    if (isset($arrAllocations)) {
        return ($arrAllocations);
    } else {
        return [];
    }
}

// ################################################################################### ScheduAll Functions ###################################################################################
function ImportScheduAll($intDepartmentID, $intWeekNumber)
{
    $db = OpenDatabase();
    $tsql_callSP = "{call usp_RED_ImportScheduAllDuties( ?, ?)}";
    $params = array(
        array($intDepartmentID, SQLSRV_PARAM_IN),
        array($intWeekNumber, SQLSRV_PARAM_IN),
    );
    $stmt = sqlsrv_query($db, $tsql_callSP, $params);
    if ($stmt === false) {
        echo "Error in executing statement 3.\n";
        die(print_r(sqlsrv_errors(), true));
    } else {
        $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
        echo $row['ReturnValue'];
    }
}

function ReadFreelanceAllocations($intDepartmentID, $intWeekNumber, $arrStaffBreaks,$userID)
{
    try {
        $pdo = OpenDBLinkA7();
		$strQuery = "exec [dbo].[usp_getAllocationsFreelancers] ?, ?, ?";
        $stmt = $pdo->prepare($strQuery);
        $stmt->bindParam(1, $intWeekNumber, PDO::PARAM_INT);
        $stmt->bindParam(2, $intDepartmentID, PDO::PARAM_INT);
		$stmt->bindParam(3, $userID, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $arrAllocations = [];
        foreach ($result as $row) {
			$strCurrentschNumber = $row["ScheduledPersonID"];
            $strCurrentStaffNumber = $row['Staffnumber'];
            $intCurrWeekNumber = $row['Weeknumber'];
            $intDay = $row['Iday'];
            $arrAllocations['Duties'][$strCurrentschNumber]['Name'] = $row['FullName'];
            $arrAllocations['Duties'][$strCurrentschNumber]['Contract'] = '';
            $arrAllocations['Duties'][$strCurrentschNumber]['StaffNumber'] =  $strCurrentStaffNumber ;
            $arrAllocations['Duties'][$strCurrentschNumber]['Duties'][$intCurrWeekNumber][$intDay]['DutyName'] = $row['Dutyname'];
            $arrAllocations['Duties'][$strCurrentschNumber]['Duties'][$intCurrWeekNumber][$intDay]['TeamDescription'] = $row['schedulingTeamDescription'];
            $arrAllocations['Duties'][$strCurrentschNumber]['Duties'][$intCurrWeekNumber][$intDay]['Role'] = '';
            $arrAllocations['Duties'][$strCurrentschNumber]['Duties'][$intCurrWeekNumber][$intDay]['ChargeCode'] = '';
            $arrAllocations['Duties'][$strCurrentschNumber]['Duties'][$intCurrWeekNumber][$intDay]['HourlyRate'] = '';
            if (!is_null($row["StartTime"])) {
                $strStartTime = gmdate("H:i", ($row["StartTime"] * 86400) + 1);
                $strEndTime = gmdate("H:i", ($row["EndTime"] * 86400) + 1);
                $arrAllocations['Duties'][$strCurrentschNumber]['Duties'][$intCurrWeekNumber][$intDay]["StartTime"] = $strStartTime;
                $arrAllocations['Duties'][$strCurrentschNumber]['Duties'][$intCurrWeekNumber][$intDay]["EndTime"] = $strEndTime;
            }
            $intDuration = $row['Duration'];
            $arrAllocations['Duties'][$strCurrentschNumber]['Duties'][$intCurrWeekNumber][$intDay]["Duration"] = number_format((float) $intDuration / 3600, 2, '.', '');
            $intMealBreak = $row['dutyBreakTime'];
            $arrAllocations['Duties'][$strCurrentschNumber]['Duties'][$intCurrWeekNumber][$intDay]["DurationLessMeal"] = number_format((float) ($intDuration - $intMealBreak) / 3600, 2, '.', '');
            // Work out the cost......
            if (!is_null($row['HourlyRate'])) {
                $arrAllocations['Duties'][$strCurrentschNumber]['Duties'][$intCurrWeekNumber][$intDay]['Cost'] = $row['HourlyRate'] * number_format((float) ($intDuration - $intMealBreak) / 3600, 2, '.', '');
            }
            $arrAllocations['Duties'][$strCurrentschNumber]['Duties'][$intCurrWeekNumber][$intDay]['DepartmentName'] = $row['AllocationDepartmentName'];
            $arrAllocations['Duties'][$strCurrentschNumber]['Duties'][$intCurrWeekNumber][$intDay]['DepartmentID'] = $row['DepartmentID'];
            $strPersonComments = '';
            $strFullSBRef = '';
            preg_match_all("/\\[(.*?)\\]/", $row['PersonComments'], $arrPersonComments);
            if (isset($arrPersonComments[1])) {
                foreach ($arrPersonComments[1] as $strComments) {
                    $intRefPos = stripos($strComments, 'ref');
                    if ($intRefPos === false) {
                        $strReason = $strComments;
                        $strSBRef = '';
                    } else {
                        $strReason = substr($strComments, 0, $intRefPos);
                        $strSBRef = trim(substr($strComments, $intRefPos + 3));
                    }
                    $strPersonComments .= ' ' . trim($strReason);
                    $strFullSBRef .= ' ' . $strSBRef;
                }
            }

            global $intFixedDays;

            $arrAllocations['Duties'][$strCurrentschNumber]['Duties'][$intCurrWeekNumber][$intDay]['PersonComments'] = $row['PersonComments'];
            $arrAllocations['Duties'][$strCurrentschNumber]['Duties'][$intCurrWeekNumber][$intDay]['SmartBookRef'] = $strFullSBRef;
            if (isset($arrAllocations['Hours'][$intCurrWeekNumber][$intDay])) {
                $arrAllocations['Hours'][$intCurrWeekNumber][$intDay] = number_format((float) ($arrAllocations['Hours'][$intCurrWeekNumber][$intDay] + $intDuration - $intMealBreak) / 3600, 2, '.', '');
            } else {
                $arrAllocations['Hours'][$intCurrWeekNumber][$intDay] = number_format((float) ($intDuration - $intMealBreak) / 3600, 2, '.', '');
            }
            if (isset($arrAllocations['Count'][$intCurrWeekNumber][$intDay])) {
                $arrAllocations['Count'][$intCurrWeekNumber][$intDay] = $arrAllocations['Count'][$intCurrWeekNumber][$intDay] + 1;
            } else {
                $arrAllocations['Count'][$intCurrWeekNumber][$intDay] = 1;
            }
            if (isset($arrAllocations['Total'])) {
                $arrAllocations['Total'] = number_format((float) ($arrAllocations['Total'] + $intDuration - $intMealBreak) / 3600, 2, '.', '');
            } else {
                $arrAllocations['Total'] = number_format((float) ($intDuration - $intMealBreak) / 3600, 2, '.', '');
            }
            if (isset($arrAllocations['TotalCount'])) {
                $arrAllocations['TotalCount'] = $arrAllocations['TotalCount'] + 1;
            } else {
                $arrAllocations['TotalCount'] = 1;
            }
        }
        if (isset($arrAllocations)) {
            return ($arrAllocations);
        }

        $intLoopWeeks = $intStartWeekNumber;
        $intLoopEndWeek = addweeks($intEndWeek, 1);
        $intArrPos = 0;

        while ($intLoopWeeks != $intLoopEndWeek) {
            $arrWeeksToArray[$intLoopWeeks] = $intArrPos;
            $intLoopWeeks = addweeks($intLoopWeeks, 1);
            $intArrPos++;
        }
    } catch (PDOException $e) {
        logger()->critical('db error', (array) $e);
    }
}

function ReadAllocationsByDuties($intStartWeekNumber, $intDepartmentID, $intDayStart, $intDayCount, $arrFilterText, $intMatchType, $intMaskDays, $arrEdited, $intCanViewComments = 0, $intIsShiftLeader = 0, $intFreelanceMaskDays, $intIsFreelance, $arrBaseCodes)
{
    $db = OpenDatabase();

    if ($intIsFreelance == 1) {
        $dteFirstDate = date("Y-m-d", strtotime("-1 Day"));
        $dteLastDate = date("Y-m-d", strtotime("+$intFreelanceMaskDays Days"));
    } else {
        if ($intCanViewComments == 1) {
            // isAdmin isScheduler isManager
            $dteFirstDate = date("Y-m-d", strtotime("-7 years"));
        } else {
            $dteFirstDate = date("Y-m-d", strtotime("-4 years"));
        }
        $dteLastDate = date("Y-m-d", strtotime("+999 Days"));
    }

    global $intFixedDays;

    $intEndWeek = addweeks($intStartWeekNumber, ceil($intDayCount / 7));

    $intLoopWeeks = $intStartWeekNumber;
    $intLoopEndWeek = addweeks($intEndWeek, 1);
    $intArrPos = 0;

    while ($intLoopWeeks != $intLoopEndWeek) {
        $arrWeeksToArray[$intLoopWeeks] = $intArrPos;
        $intLoopWeeks = addweeks($intLoopWeeks, 1);
        $intArrPos++;
    }

    if ($intCanViewComments == 1) {
        $intMaskPos = 999;
    } else {
        $strStartDate = datefromweek($intStartWeekNumber, $intDayStart);
        $strMaskAfterDate = date("Y-m-d", strtotime("+$intMaskDays Days"));
        $intMaskPos = ((strtotime($strMaskAfterDate) - strtotime($strStartDate)) / 86400) + 1;
    }

    $strQuery = "SELECT            CASE WHEN Allocations.ID IS NULL THEN Allocations_webedit.AllocationID ELSE Allocations.AllocationID END AS AllocationID,
                                 CASE WHEN Allocations_webedit.ID IS NULL THEN Allocations.ID ELSE Allocations_webedit.ID END AS ID,
                                 CASE WHEN Allocations_webedit.ID IS NULL THEN Allocations.WeekNumber ELSE Allocations_webedit.WeekNumber END AS WeekNumber,
                                 CASE WHEN Allocations_webedit.ID IS NULL THEN Allocations.iDay ELSE Allocations_webedit.iDay END AS iDay,
                                 CASE WHEN Allocations_webedit.ID IS NULL THEN 0 ELSE 1 END AS isCopy,
                                 CASE WHEN Allocations_webedit.ID IS NULL THEN 0 ELSE Allocations_webedit.edited END AS isEdited,
                                 CASE WHEN Allocations_webedit.ID IS NULL  THEN staff.forename + ' ' + staff.surname ELSE staff1.forename + ' ' + staff1.surname END AS FullName,
                                 CASE WHEN allocations_webedit.id IS NULL THEN staff.SortCode ELSE staff1.SortCode END AS SortCode,
                                 CASE WHEN Allocations_webedit.ID IS NULL  THEN SUBSTRING(staff.forename, 1, 1) + SUBSTRING(staff.Surname, 1, 1) ELSE SUBSTRING(staff1.forename, 1, 1) + SUBSTRING(staff1.Surname, 1, 1) END AS Initials,
                                 CASE WHEN Allocations_webedit.ID IS NULL THEN isnull(Allocations.StaffNumber,0) ELSE isnull(Allocations_webedit.StaffNumber,0) END AS StaffNumber,
                                 CASE WHEN Allocations_webedit.ID IS NULL THEN Allocations.DutyName ELSE Allocations_webedit.DutyName END AS DutyName,
                                 CASE WHEN Allocations_webedit.ID IS NULL THEN Allocations.Duration ELSE Allocations_webedit.Duration END AS Duration,
                                 CASE WHEN Allocations_webedit.ID IS NULL THEN Allocations.StartTime ELSE Allocations_webedit.StartTime END AS StartTime,
                                 CASE WHEN Allocations_webedit.ID IS NULL THEN Allocations.EndTime ELSE Allocations_webedit.EndTime END AS EndTime,
                                 CASE WHEN Allocations_webedit.ID IS NULL THEN Allocations.basecode ELSE Allocations_webedit.basecode END AS BaseCode,
                                 CASE WHEN Allocations_webedit.ID IS NULL THEN CAST(Allocations.BackColour AS nvarchar) ELSE CAST(Allocations_webedit.BackColour AS nvarchar) END AS AllocBackColour,
                                 CASE WHEN Allocations_webedit.ID IS NULL THEN CAST(Allocations.FontColour AS nvarchar) ELSE CAST(Allocations_webedit.FontColour AS nvarchar) END AS AllocFontColour,
                                 CASE WHEN Allocations_webedit.ID IS NULL THEN CASE WHEN isnull(Allocations.DutyComments, '') = '' THEN 0 ELSE 1 END ELSE CASE WHEN isnull(Allocations_webedit.DutyComments, '') = '' THEN 0 ELSE 1 END END AS DutyComments,
                                 CASE WHEN Allocations_webedit.ID IS NULL THEN CASE WHEN isnull(Allocations.PersonComments, '') = '' THEN 0 ELSE 1 END ELSE CASE WHEN isnull(Allocations_webedit.PersonComments, '') = '' THEN 0 ELSE 1 END END AS PersonComments
               FROM              Staff AS Staff1
               RIGHT OUTER JOIN  Allocations_webedit ON Staff1.StaffNumber = Allocations_webedit.StaffNumber AND Staff1.DepartmentID = Allocations_webedit.DepartmentID
               FULL OUTER JOIN   Allocations
               LEFT OUTER JOIN   Staff ON Allocations.StaffNumber = Staff.StaffNumber AND Allocations.DepartmentID = Staff.DepartmentID ON Allocations_webedit.DepartmentID = Allocations.DepartmentID AND Allocations_webedit.AllocationID = Allocations.AllocationID
               WHERE             (Allocations_webedit.WeekNumber >= $intStartWeekNumber) AND (Allocations_webedit.WeekNumber <= $intEndWeek) AND (Allocations_webedit.DepartmentID IN ($intDepartmentID))
               OR                (Allocations.WeekNumber >= $intStartWeekNumber)  AND (Allocations.WeekNumber <= $intEndWeek) AND (Allocations.DepartmentID IN ($intDepartmentID))
               ORDER BY          DutyName";

    $strQuery = "SELECT            CASE WHEN Allocations.ID IS NULL THEN Allocations_webedit.AllocationID ELSE Allocations.AllocationID END AS AllocationID,
                                 CASE WHEN Allocations_webedit.ID IS NULL THEN Allocations.ID ELSE Allocations_webedit.ID END AS ID,
                                 CASE WHEN Allocations_webedit.ID IS NULL THEN Allocations.WeekNumber ELSE Allocations_webedit.WeekNumber END AS WeekNumber,
                                 CASE WHEN Allocations_webedit.ID IS NULL THEN Allocations.iDay ELSE Allocations_webedit.iDay END AS iDay,
                                 CASE WHEN Allocations_webedit.ID IS NULL THEN 0 ELSE 1 END AS isCopy,
                                 CASE WHEN Allocations_webedit.ID IS NULL THEN 0 ELSE Allocations_webedit.edited END AS isEdited,
                                 CASE WHEN Allocations_webedit.ID IS NULL  THEN staff.forename + ' ' + staff.surname ELSE staff1.forename + ' ' + staff1.surname END AS FullName,
                                 CASE WHEN allocations_webedit.id IS NULL THEN staff.SortCode ELSE staff1.SortCode END AS SortCode,
                                 CASE WHEN Allocations_webedit.ID IS NULL  THEN SUBSTRING(staff.forename, 1, 1) + SUBSTRING(staff.Surname, 1, 1) ELSE SUBSTRING(staff1.forename, 1, 1) + SUBSTRING(staff1.Surname, 1, 1) END AS Initials,
                                 CASE WHEN Allocations_webedit.ID IS NULL THEN isnull(Allocations.StaffNumber,0) ELSE isnull(Allocations_webedit.StaffNumber,0) END AS StaffNumber,
                                 CASE WHEN Allocations_webedit.ID IS NULL THEN Allocations.DutyName ELSE Allocations_webedit.DutyName END AS DutyName,
                                 CASE WHEN Allocations_webedit.ID IS NULL THEN Allocations.Duration ELSE Allocations_webedit.Duration END AS Duration,
                                 CASE WHEN Allocations_webedit.ID IS NULL THEN Allocations.StartTime ELSE Allocations_webedit.StartTime END AS StartTime,
                                 CASE WHEN Allocations_webedit.ID IS NULL THEN Allocations.EndTime ELSE Allocations_webedit.EndTime END AS EndTime,
                                 CASE WHEN Allocations_webedit.ID IS NULL THEN Allocations.basecode ELSE Allocations_webedit.basecode END AS BaseCode,
                                 CASE WHEN Allocations_webedit.ID IS NULL THEN CAST(Allocations.BackColour AS nvarchar) ELSE CAST(Allocations_webedit.BackColour AS nvarchar) END AS AllocBackColour,
                                 CASE WHEN Allocations_webedit.ID IS NULL THEN CAST(Allocations.FontColour AS nvarchar) ELSE CAST(Allocations_webedit.FontColour AS nvarchar) END AS AllocFontColour,
                                 CASE WHEN Allocations_webedit.ID IS NULL THEN CASE WHEN isnull(Allocations.DutyComments, '') = '' THEN 0 ELSE 1 END ELSE CASE WHEN isnull(Allocations_webedit.DutyComments, '') = '' THEN 0 ELSE 1 END END AS DutyComments,
                                 CASE WHEN Allocations_webedit.ID IS NULL THEN CASE WHEN isnull(Allocations.PersonComments, '') = '' THEN 0 ELSE 1 END ELSE CASE WHEN isnull(Allocations_webedit.PersonComments, '') = '' THEN 0 ELSE 1 END END AS PersonComments
FROM      Staff AS Staff1 RIGHT OUTER JOIN
                Allocations_webedit ON Staff1.StaffNumber = Allocations_webedit.StaffNumber FULL OUTER JOIN
                Allocations LEFT OUTER JOIN
                Staff ON Allocations.StaffNumber = Staff.StaffNumber ON Allocations_webedit.DepartmentID = Allocations.DepartmentID AND
                Allocations_webedit.AllocationID = Allocations.AllocationID
WHERE   (Allocations.WeekNumber >= $intStartWeekNumber) AND (Allocations.WeekNumber <= $intEndWeek) AND (Allocations.DepartmentID IN ($intDepartmentID))
ORDER BY DutyName";

    //echo $strQuery;
    $rsAllocations = sqlsrv_query($db, $strQuery);

    while ($row = sqlsrv_fetch_array($rsAllocations)) {
        // The position in the array
        $intArrPos = ($arrWeeksToArray[$row['WeekNumber']] * 7) + $row['iDay'] - $intDayStart;
        $strCurrDate = datefromweek($row['WeekNumber'], $row['iDay']);
        if ($row['isEdited'] == 1) {
            $arrAllocations['isEdited'][$intArrPos] = 1;
        }
        if ($strCurrDate >= $dteFirstDate && $strCurrDate <= $dteLastDate) {

            $strDutyName = $row['DutyName'];

            if ($intArrPos >= 0 && $intArrPos < $intDayCount && $intArrPos < $intMaskPos) {
                // First Find any leave....
                if (strtoupper($strDutyName) == "LEAVE") {
                    if ($intMatchType == -1) {
                        $intKeepit = 1;
                    } else {
                        $intKeepit = 0;
                        foreach ($arrFilterText as $intArrID => $strFilter) {
                            if (substr($strFilter, 0, 1) == '*') {
                                // It's a wildcard match
                                if (stripos($row['SortCode'], substr($strFilter, 1)) !== false) {
                                    $intKeepit = 1;
                                }
                            } else {
                                if (strtoupper(substr($row['SortCode'], 0, strlen($strFilter))) == strtoupper($strFilter)) {
                                    $intKeepit = 1;
                                }
                            }
                        }
                    }
                    if ($intKeepit == 1) {
                        $arrAllocations['Leave'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['FullName'] = $row['FullName'];
                        $arrAllocations['Leave'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['Initials'] = $row['Initials'];
                    }
                } else {
                    // Duties starting Letter and space
                    if ((strlen($strDutyName) == 1 && strtoupper($strDutyName) != "U" && strtoupper($strDutyName) != "Z" && $strDutyName != "-") && ($intCanViewComments == 1 || $intIsShiftLeader == 1) || (ctype_alpha(substr($strDutyName, 0, 1)) == 1 && substr($strDutyName, 1, 1) == ' ') && ($intCanViewComments == 1 || $intIsShiftLeader == 1)) {
                        if ($intMatchType == -1) {
                            $intKeepit = 1;
                        } else {
                            $intKeepit = 0;
                            foreach ($arrFilterText as $intArrID => $strFilter) {
                                if (substr($strFilter, 0, 1) == '*') {
                                    // It's a wildcard match
                                    if (stripos($row['SortCode'], substr($strFilter, 1)) !== false) {
                                        $intKeepit = 1;
                                    }
                                } else {
                                    if (strtoupper(substr($row['SortCode'], 0, strlen($strFilter))) == strtoupper($strFilter)) {
                                        $intKeepit = 1;
                                    }
                                }
                            }
                        }

                        if (isset($arrBaseCodes[$row['BaseCode']])) {
                            $intKeepit = 1;
                        }

                        if ($intKeepit == 1) {
                            if ($row['StaffNumber'] != '0' && strpos(strtoupper($strDutyName), 'SICK') === false) {
                                //echo $strDutyName.' ';
                                $strDutyName = TidyDutyName($strDutyName);
                                //echo $strDutyName.'<br>';
                                $arrAllocations['AvailableStaff'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['FullName'] = $row['FullName'];
                                $arrAllocations['AvailableStaff'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['Initials'] = $row['Initials'];
                                $arrAllocations['AvailableStaff'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['ID'] = $row['ID'];
                                $arrAllocations['AvailableStaff'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['isCopy'] = $row['isCopy'];
                                $starttime = gmdate("H:i", ($row["StartTime"] * 86400) + 1);
                                $endtime = gmdate("H:i", ($row["EndTime"] * 86400) + 1);
                                $arrAllocations['AvailableStaff'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['StartTime'] = $starttime;
                                $arrAllocations['AvailableStaff'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['EndTime'] = $endtime;
                            }
                        }
                    } else {
                        // Any duties with a start time
                        if (!is_null($row['StartTime'])) {
                            $intKeepit = 1;
                            // Apply Filter here...
                            if ($intMatchType == 0) {
                                // Match any occurance
                                $intKeepit = 0;
                                foreach ($arrFilterText as $intArrID => $strFilter) {
                                    if (substr($strFilter, 0, 1) == '*') {
                                        // It's a wildcard match
                                        if (stripos($strDutyName, substr($strFilter, 1)) !== false) {
                                            $intKeepit = 1;
                                        }
                                    } else {
                                        if (strtoupper(substr($strDutyName, 0, strlen($strFilter))) == strtoupper($strFilter)) {
                                            $intKeepit = 1;
                                        }
                                    }
                                }
                            }
                            if ($intMatchType == 1) {
                                // Match any occurance
                                $intKeepit = 1;
                                foreach ($arrFilterText as $intArrID => $strFilter) {
                                    if (substr($strFilter, 0, 1) == '*') {
                                        // It's a wildcard match
                                        if (stripos($strDutyName, substr($strFilter, 1)) === false) {
                                            $intKeepit = 0;
                                        }
                                    } else {
                                        if (strtoupper(substr($strDutyName, 0, strlen($strFilter))) != strtoupper($strFilter)) {
                                            $intKeepit = 0;
                                        }
                                    }
                                }
                            }
                            if (isset($arrBaseCodes[$row['BaseCode']])) {
                                $intKeepit = 1;
                            }
                            if ($intKeepit == 1) {
                                $strOrigDutyName = $strDutyName;
                                $strDutyName = TidyDutyName($strDutyName);
                                if ($row['StaffNumber'] != '0') {
                                    // Add the DutyID to the array
                                    $arrAllocations['Duties'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['FullName'] = $row['FullName'];
                                    $arrAllocations['Duties'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['Initials'] = $row['Initials'];
                                    $arrAllocations['Duties'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['ID'] = $row['ID'];
                                    $arrAllocations['Duties'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['isCopy'] = $row['isCopy'];
                                    $starttime = gmdate("H:i", ($row["StartTime"] * 86400) + 1);
                                    $endtime = gmdate("H:i", ($row["EndTime"] * 86400) + 1);
                                    $arrAllocations['Duties'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['StartTime'] = $starttime;
                                    $arrAllocations['Duties'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['EndTime'] = $endtime;
                                    if ($row['DutyComments'] == 1 || $row['PersonComments'] == 1) {
                                        $arrAllocations['Duties'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['HasComments'] = 1;
                                    } else {
                                        $arrAllocations['Duties'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['HasComments'] = 0;
                                    }
                                    if (substr($strOrigDutyName, 1, 1) == 8) {

                                        $arrAllocations['Duties'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['isDuplicate'] = 1;
                                    }
                                } else {
                                    if (substr(strtoupper($strDutyName), 0, 2) != 'NO') {
                                        if (isset($arrAllocations['Duties'][$strDutyName][$intArrPos]['NeedsCover'])) {
                                            $arrAllocations['Duties'][$strDutyName][$intArrPos]['NeedsCover'] = $arrAllocations['Duties'][$strDutyName][$intArrPos]['NeedsCover'] + 1;
                                        } else {
                                            $arrAllocations['Duties'][$strDutyName][$intArrPos]['NeedsCover'] = 1;
                                        }
                                        $arrAllocations['Duties'][$strDutyName][$intArrPos]['ID'] = $row['ID'];
                                        $arrAllocations['Duties'][$strDutyName][$intArrPos]['isCopy'] = $row['isCopy'];
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
    }

    if (isset($arrAllocations['Duties'])) {
        // Get the max number of people pertype....
        foreach ($arrAllocations['Duties'] as $strDutyName => $arrDuty) {
            $intCountPeople = 0;
            foreach ($arrDuty as $intDay => $arrDay) {
                $intCountDay = 0;
                if (isset($arrDay['NeedsCover'])) {
                    $intCountDay = 1;
                }
                if (isset($arrDay['Names'])) {
                    $intCountDay = $intCountDay + count($arrDay['Names']);
                }
                if ($intCountDay > $intCountPeople) {
                    $intCountPeople = $intCountDay;
                }
            }
            $arrAllocations['Duties'][$strDutyName]['CountPeople'] = $intCountPeople;
        }
        // Do the Leave
        if (isset($arrAllocations['Leave'])) {
            foreach ($arrAllocations['Leave'] as $strDutyName => $arrDuty) {
                $intCountPeople = 0;
                foreach ($arrDuty as $intDay => $arrDay) {
                    $intCountDay = 0;
                    if (isset($arrDay['NeedsCover'])) {
                        $intCountDay = 1;
                    }
                    if (isset($arrDay['Names'])) {
                        $intCountDay = $intCountDay + count($arrDay['Names']);
                    }
                    if ($intCountDay > $intCountPeople) {
                        $intCountPeople = $intCountDay;
                    }
                }
                $arrAllocations['Leave'][$strDutyName]['CountPeople'] = $intCountPeople;
            }
        }
        // AvailableStaff
        if (isset($arrAllocations['AvailableStaff'])) {
            // Get the max number of people pertype....
            foreach ($arrAllocations['AvailableStaff'] as $strDutyName => $arrDuty) {
                $intCountPeople = 0;
                foreach ($arrDuty as $intDay => $arrDay) {
                    $intCountDay = 0;
                    if (isset($arrDay['Names'])) {
                        $intCountDay = $intCountDay + count($arrDay['Names']);
                    }
                    if ($intCountDay > $intCountPeople) {
                        $intCountPeople = $intCountDay;
                    }
                }
                $arrAllocations['AvailableStaff'][$strDutyName]['CountPeople'] = $intCountPeople;
            }
        }
        return ($arrAllocations);
    }
}

function TidyDutyName($strDutyName)
{

    $intNeedsTrim = preg_match("/^[A-Za-z][0-9][0-9]+/", $strDutyName);
    if ($intNeedsTrim == 1) {
        $strDutyName = substr($strDutyName, strpos($strDutyName, ' '));
    }
    $pos = strpos($strDutyName, '|');
    if ($pos !== false) {
        $strDutyName = substr($strDutyName, 0, $pos);
    }
    $strDutyName = trim($strDutyName);
    return ($strDutyName);
}

function GetHiddenDays($intDepartmentID, $dteStartDate, $dteEndtDate)
{
    $db = OpenDatabase();
    if ($intDepartmentID == 0) {

        $strQuery = "SELECT  dDate, SchedulingTeamId
FROM         AllocationsHiddenDays
WHERE        (isRestricted = 1)
AND          (dDate >= CONVERT(DATETIME, '$dteStartDate 00:00:00', 102))
AND          (dDate <= CONVERT(DATETIME, '$dteEndtDate 00:00:00', 102))";

    } else {

        $strQuery = "SELECT       dDate, SchedulingTeamId
               FROM         AllocationsHiddenDays
               WHERE        (SchedulingTeamId = $intDepartmentID)
               AND          (isRestricted = 1)
               AND          (dDate >= CONVERT(DATETIME, '$dteStartDate 00:00:00', 102))
               AND          (dDate <= CONVERT(DATETIME, '$dteEndtDate 00:00:00', 102))";
    }

    $rsHiddenDays = sqlsrv_query($db, $strQuery);
    while ($row = sqlsrv_fetch_array($rsHiddenDays)) {
        $arrHiddenDays[$row['SchedulingTeamId']][$row['dDate']->format('Y-m-d')] = 1;
    }
    if (isset($arrHiddenDays)) {
        return ($arrHiddenDays);
    }

}
/**
 * Desc : Apply the group on allocations
 * Parms : Array
 */
function ApplyGrouping($arrAllocations, $arrGroups)
{
    if (isset($arrAllocations['Duties'])) {
        foreach ($arrGroups as $intGroupID => $arrGroup) {
            $strFilterText = $arrGroup['Filter'];
            $arrFilterText = explode(';', $strFilterText);
            foreach ($arrAllocations['Duties'] as $strDutyName => $arrAllocation) {
                $intGroupIt = 0;
                $pos1 = false;
                foreach ($arrFilterText as $strThisFilterText) {
                    if (trim($strThisFilterText) === '') {
                        continue;
                    }
                    if (isset($strDutyName)) {
                        $pos = strpos($strDutyName, $strThisFilterText);
                        if ($pos) {
                            $expfilter = explode(" ", $strDutyName);
                            if ((count($expfilter) > 1)) {
                                $countPos1True = [];
                                for ($k = 0; $k < count($expfilter); $k++) {
                                    if ($expfilter[$k][0] == '!') {
                                        $pos1 = strpos($expfilter[$k], $strThisFilterText);
                                        $countPos1True[] = $pos1;
                                    }
                                }
                                if(in_array(1,$countPos1True)){
                                    $pos1 = 1;
                                }
                            } else {
                                if ($strDutyName[0] == '!') {
                                    $pos1 = strpos($strDutyName, ('!' . $strThisFilterText));
                                    if ($pos1 === false) {
                                        $pos1 = strpos($strDutyName, $strThisFilterText);
                                    }
                                }
                            }
                        }
                        if ($pos !== false && $pos1 === false) {
                            $intGroupIt = 1;
                        }
                    }
                }
                if ($intGroupIt == 1) {
                    $arrGrouped[$intGroupID][$strDutyName] = $arrAllocation;
                    unset($arrAllocations['Duties'][$strDutyName]);
                }
            }
        }
        if (isset($arrGrouped)) {
            $arrAllocations['Grouped'] = $arrGrouped;
        }
    }
    return ($arrAllocations);
}

function SanitiseDuty($strDutyName)
{
    $strDutyName = preg_replace('`\[[^\]]*\]`', '', $strDutyName);
    // Remove any exclammation points
    $strDutyName = str_replace('!', '', $strDutyName);
    $strDutyName = preg_replace('/\s+/', ' ', $strDutyName);
    $strDutyName = trim($strDutyName);
    return ($strDutyName);
}

function GetDayStatus($strCurrDate, $intCanViewComments, $intMaskDays, $arrHiddenDays = false)
{
    global $intFixedDays;
    if ($intCanViewComments == 1) {
        if (isset($arrHiddenDays[$strCurrDate])) {
            $strStatusClass = 'dayhidden allocations-showday-menu';
        } else {
            $interval = date_diff(date_create(date("y-m-d")), date_create($strCurrDate));
            $interval = $interval->format('%r%a');
            if ($interval <= $intFixedDays) {
                $strStatusClass = 'dayfixed allocations-hideday-menu';
            } else {
                //always > 14
                if ($interval > $intFixedDays && $interval <= $intMaskDays) {
                    $strStatusClass = 'daynotfixed allocations-hideday-menu'; //Yellow
                } else {
                    $strStatusClass = 'dotw allocations-hideday-menu'; //Red
                }
            }
        }
    } else {
        $interval = date_diff(date_create(date("y-m-d")), date_create($strCurrDate));
        $interval = $interval->format('%r%a');

        if ($interval <= $intFixedDays) {
            $strStatusClass = 'dayfixed';
        } else {
            //always > 14
            if ($interval > $intFixedDays && $interval <= $intMaskDays) {
                $strStatusClass = 'daynotfixed'; //Yellow
            } else {
                $strStatusClass = 'dotw'; //Red
            }
        }
    }

    return ($strStatusClass);
}

/* This function is used to get the Production Views Filters from the DB as per the scheduling teams ID.
 *
 * @param $intTeamID This param contains the TeamID information
 *
 * @return array Returns the list of Production Views Filters from the DB as per the scheduling teams ID
 */
function GetProdViewGroupsTeam($intTeamID)
{
    $pdo = OpenDBLinkA7();

    $strQuery = "SELECT        id, Description, Filter, SortOrder
               FROM          ProdViewGroups
               WHERE         SchedulingTeamId = :teamID
               ORDER BY      SortOrder";

    $stmt = $pdo->prepare($strQuery);
    $stmt->bindValue(':teamID', $intTeamID, PDO::PARAM_INT);
    $stmt->execute();
    $row = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!empty($row)) {
        foreach ($row as $prodViewDataKey => $prodViewDataVal) {
            $arrViews[$prodViewDataVal['id']]['Description'] = $prodViewDataVal['Description'];
            $arrViews[$prodViewDataVal['id']]['Filter'] = $prodViewDataVal['Filter'];
            $arrViews[$prodViewDataVal['id']]['SortOrder'] = $prodViewDataVal['SortOrder'];
        }
    }
    if (isset($arrViews)) {
        return ($arrViews);
    }
}

/**
 * This function is used to make Duty Request /UnMark Request By DutyID.
 *
 * @param $DutyID This param contains the DutyID information
 * @param $isRequestStatus This param contains the isRequestStatus information
 * @param $isEditedStatus This param contains the isEditedStatus information
 *
 * @return array Returns the list of Production Views Filters from the DB as per the scheduling teams ID
 */
function markOrUnmarkDutyForRequest($dutyId, $isRequestStatus, $teamId)
{
    try {
        $isRequestStatus = ($isRequestStatus == 0) ? 1 : 0;
        $pdo = OpenDBLinkA7();
        $current_User = isset($_SESSION['user']['UserID']) && !empty($_SESSION['user']['UserID']) ? $_SESSION['user']['UserID'] : $_COOKIE['editWeeklyUserId'];
        $current_UserName = $_SESSION['user']['FullName'];
        $status = 1;
        $strstatus = 'success';
        $sql = "exec [dbo].[usp_mod_MarkAllocationDutyRequest] ?,?,?,?,?,?,?";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(1, $dutyId, PDO::PARAM_INT);
        $stmt->bindValue(2, $teamId, PDO::PARAM_INT);
        $stmt->bindValue(3, $isRequestStatus, PDO::PARAM_INT);
        $stmt->bindParam(4, $current_User, PDO::PARAM_INT);
        $stmt->bindParam(5, $current_UserName, PDO::PARAM_STR);
        $stmt->bindParam(6, $status, PDO::PARAM_INT);
        $stmt->bindParam(7, $strstatus, PDO::PARAM_STR);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return json_encode($result);
    } catch (PDOException $e) {
        logger()->critical('DB error', (array) $e);
        return false;
    }

}

/**
 * Decription: Function to Fetch Hidden Days for Weekly View
 * @param int $intTeamId, str $dteStartDate, str $dteEndtDate
 * return [] on sucess Or false
 */
function ReadHiddenDays($intTeamId, $dteStartDate, $dteEndtDate)
{
    try {
        $pdo = OpenDBLinkA7();
        if ($intTeamId == 0) {
            $strQuery = "SELECT dDate, SchedulingTeamId FROM AllocationsHiddenDays WHERE (isRestricted = 1) AND (dDate >= CONVERT(DATETIME, ?, 102)) AND (dDate <= CONVERT(DATETIME, ?, 102))";
            $stmt = $pdo->prepare($strQuery);
            $stmt->bindValue(1, $dteStartDate, PDO::PARAM_STR);
            $stmt->bindValue(2, $dteEndtDate, PDO::PARAM_STR);
        } else {
            $strQuery = "SELECT dDate, SchedulingTeamId FROM AllocationsHiddenDays WHERE (SchedulingTeamId = ?) AND (isRestricted = 1) AND (dDate >= CONVERT(DATETIME, ?, 102)) AND (dDate <= CONVERT(DATETIME, ?, 102))";
            $stmt = $pdo->prepare($strQuery);
            $stmt->bindValue(1, $intTeamId, PDO::PARAM_INT);
            $stmt->bindValue(2, $dteStartDate, PDO::PARAM_STR);
            $stmt->bindValue(3, $dteEndtDate, PDO::PARAM_STR);
        }
        $stmt->execute();
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($result as $row) {
            $arrHiddenDays[$row['SchedulingTeamId']][$row['dDate']] = 1;
        }

        if (isset($arrHiddenDays)) {
            return ($arrHiddenDays);
        } else {
            return false;
        }
    } catch (PDOException $e) {
        logger()->critical('DB error', (array) $e);
    }
    return false;
}
/***
 * Description :New Production View Method
 */
function GetReadAllocationsByDuties($intStartWeekNumber, $intTeamID, $intDayStart, $intDayCount, $intIsFreelance, $intCanViewComments, $intIsShiftLeader, $filterCond, $prodStartDate, $prodEndDate, $loggedUserNetLogin, $arrBaseCodes, $arrFilterText, $intMatchType, $dutyFilterDaily, $currentteam)
{
    global $intFixedDays;
    $pdo = OpenDBLinkA7();
    $intEndWeek = $intStartWeekNumber;
    if (($intDayStart == 0) && ($intDayCount > 7)) {
        $intEndWeek = addweeks($intStartWeekNumber, ceil($intDayCount / 7) - 1);
    } else {
        $intEndWeek = addweeks($intStartWeekNumber, ceil($intDayCount / 7) - 1);
        $intEndWeek = addweeks($intEndWeek, 1);
    }
    if (($intDayStart != 0) && ($intDayCount == 7)) {
        $intEndWeek = addweeks($intEndWeek, 1);
    }
    $intLoopWeeks = $intStartWeekNumber;
    $intLoopEndWeek = $intEndWeek;
    $intArrPos = 0;
    while ($intLoopWeeks <= $intLoopEndWeek) {
        $arrWeeksToArray[$intLoopWeeks] = $intArrPos;
        $intLoopWeeks = addweeks($intLoopWeeks, 1);
        $intArrPos++;
    }
    try {
        $strQuery = "exec [dbo].[usp_get_ReadAllocationsByDuties] '" . $intTeamID . "','" . $intStartWeekNumber . "','" . $intEndWeek . "','" . $prodStartDate . "','" . $prodEndDate . "','" . str_replace("'", "''", $filterCond) . "', '" . $intIsShiftLeader . "', '" . $loggedUserNetLogin . "','" . $dutyFilterDaily . "'";
        $stmt = $pdo->prepare($strQuery);
        $stmt->execute();
        $QueryData = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        logger()->critical('DB Error', (array) $e);
    }

    /** Check Day Editable Code Start */
    $arrEditable = array();
    $arrEdited = array();
    if (!empty($QueryData)) {
        $arrEdited = [];
        $arrEditable = [];
        foreach ($QueryData as $row) {
            $dutyDateinfor = explode(" ", $row['DutyDate']);
            $dutyDate = $dutyDateinfor[0];
            if (!isset($arrEditable[$dutyDate]['IsDayEditable']) && ($row['IsDayEditable'] > 0 && $row['SchedulingTeamId'] == $currentteam)) {
                $arrEditable[$dutyDate]['IsDayEditable'] = $row['IsDayEditable'];
            }
            if (!isset($arrEdited[$dutyDate]['isEdited']) && $row['isEdited'] > 0) {
                $arrEdited[$dutyDate]['isEdited'] = $row['isEdited'];
            }
        }
        $arrAllocations['IsDayEditable'] = $arrEditable;
        $arrAllocations['isEdited'] = $arrEdited;
    }

    /** Check Day Editable Code End */

    if (!empty($QueryData)) {
        foreach ($QueryData as $row) {
            $dutyNameToSkip = strtoupper($row['DutyName']);
            if($dutyNameToSkip === 'U (N<<)' || $dutyNameToSkip === 'U (N>>)'){
                continue;
            }
            if (preg_match("/^[A-Za-z]7/", $row['DutyName'])) {
                if (strlen($row['DutyName']) >= 1 && $row['DutyName'][1] === '7') {
                    $HasSevenFlag = 1;
                }
            } else {
                $HasSevenFlag = 0;
            }
            if (!empty($row['DutyName']) && strpos(strtoupper($row['DutyName']), 'ABSENT') === false && strpos(strtoupper($row['DutyName']), 'SICK') === false) {
                // The position in the array
                $intArrPos = ($arrWeeksToArray[$row['WeekNumber']] * 7) + $row['iDay'];
                $strDutyName = $row['DutyName'];
                if ($intArrPos >= 0) {
                    // First Find any leave....
                    if (strtoupper($strDutyName) == 'LEAVE' || strtoupper($strDutyName) == 'OFF LEAVE') {
                        if ($intMatchType == -1) {
                            $intKeepit = 1;
                        } else {
                            $intKeepit = 0;
                            if (!empty($arrFilterText)) {
                                foreach ($arrFilterText as $intArrID => $strFilter) {
                                    if (substr($strFilter, 0, 1) == '*') {
                                        // It's a wildcard match
                                        if (stripos($row['SortCode'], substr($strFilter, 1)) !== false) {
                                            $intKeepit = 1;
                                        }
                                    } else {
                                        if (strtoupper(substr($row['SortCode'], 0, strlen($strFilter))) == strtoupper($strFilter)) {
                                            $intKeepit = 1;
                                        }
                                    }
                                }
                            }
                        }
                        if ($intKeepit == 1) {
                            $arrAllocations['Leave'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['FullName'] = $row['FullName'];
                            $arrAllocations['Leave'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['Initials'] = $row['Initials'];
                        }
                    } else {
                        // Duties starting Letter and space
                        if (((strlen($strDutyName) == 1 && strtoupper($strDutyName) != "U" && strtoupper($strDutyName) != "Z" && $strDutyName != "-") && ($intCanViewComments == 1 || $intIsShiftLeader == 1)) || (ctype_alpha(substr($strDutyName, 0, 1)) == 1 && (substr($strDutyName, 1, 1) == ' ' || substr($strDutyName, 1, 1) == '/') && ($intCanViewComments == 1 || $intIsShiftLeader == 1))) {
                            if ($intMatchType == -1) {
                                $intKeepit = 1;
                            } else {
                                $intKeepit = 0;
                                if (!empty($arrFilterText)) {
                                    foreach ($arrFilterText as $intArrID => $strFilter) {
                                        if (substr($strFilter, 0, 1) == '*') {
                                            // It's a wildcard match
                                            if (stripos($row['SortCode'], substr($strFilter, 1)) !== false) {
                                                $intKeepit = 1;
                                            }
                                        } else {
                                            if (strtoupper(substr($row['SortCode'], 0, strlen($strFilter))) == strtoupper($strFilter)) {
                                                $intKeepit = 1;
                                            }
                                        }
                                    }
                                }
                            }
                            if (isset($arrBaseCodes[$row['BaseCode']])) {
                                $intKeepit = 1;
                            }
                            if ($intKeepit == 1) {
                                if ($row['StaffNumber'] != '0' || !is_null($row['StaffNumber'])) {
                                    $strDutyName = TidyDutyName($strDutyName);
                                    $arrAllocations['AvailableStaff'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['FullName'] = $row['FullName'];
                                    $arrAllocations['AvailableStaff'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['Initials'] = $row['Initials'];
                                    $arrAllocations['AvailableStaff'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['ID'] = $row['ID'];
                                    $arrAllocations['AvailableStaff'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['isCopy'] = $row['isCopy'];
                                    $starttime = gmdate("H:i", ($row["StartTime"]));
                                    $endtime = gmdate("H:i", ($row["EndTime"]));
                                    $arrAllocations['AvailableStaff'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['StartTime'] = $starttime;
                                    $arrAllocations['AvailableStaff'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['EndTime'] = $endtime;
                                    $arrAllocations['AvailableStaff'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['Duration'] = gmdate("H", ($row['Duration']));
                                    $arrAllocations['AvailableStaff'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['SchedulingTeamId'] = $row['SchedulingTeamId'];
                                    $arrAllocations['AvailableStaff'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['LeaveStartTime'] = $row['LeaveStartTime'];
                                    $arrAllocations['AvailableStaff'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['LeaveEndTime'] = $row['LeaveEndTime'];
                                    $arrAllocations['AvailableStaff'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['HasSevenFlag'] = $HasSevenFlag;
                                }
                            }
                        } else {
                            // Any duties with a start time
                            if (!is_null($row['StartTime']) && ($row['Duration'] > 0) && !empty($strDutyName)) {
                                $intKeepit = 1;
                                // Apply Filter here...
                                if ($intMatchType == 0) {
                                    // Match any occurance
                                    $intKeepit = 0;
                                    if (!empty($arrFilterText)) {
                                        foreach ($arrFilterText as $intArrID => $strFilter) {
                                            if (substr($strFilter, 0, 1) == '*') {
                                                // It's a wildcard match
                                                if (stripos($strDutyName, substr($strFilter, 1)) !== false) {
                                                    $intKeepit = 1;
                                                }
                                            } else {
                                                if (strtoupper(substr($strDutyName, 0, strlen($strFilter))) == strtoupper($strFilter)) {
                                                    $intKeepit = 1;
                                                }
                                            }
                                        }
                                    }
                                }
                                if ($intMatchType == 1) {
                                    // Match any occurance
                                    $intKeepit = 1;
                                    if (!empty($arrFilterText)) {
                                        foreach ($arrFilterText as $intArrID => $strFilter) {
                                            if (substr($strFilter, 0, 1) == '*') {
                                                // It's a wildcard match
                                                if (stripos($strDutyName, substr($strFilter, 1)) === false) {
                                                    $intKeepit = 0;
                                                }
                                            } else {
                                                if (strtoupper(substr($strDutyName, 0, strlen($strFilter))) != strtoupper($strFilter)) {
                                                    $intKeepit = 0;
                                                }
                                            }
                                        }
                                    }
                                } //if match type=1
                                if (isset($arrBaseCodes[$row['BaseCode']])) {
                                    $intKeepit = 1;
                                }
                                if ($intKeepit == 1) {
                                    $strOrigDutyName = $strDutyName;
                                    $strDutyName = TidyDutyName($strDutyName);
                                    if ($row['StaffNumber'] > 0) {
                                        // Add the DutyID to the array
                                        $arrAllocations['Duties'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['SchedulingTeamId'] = $row['SchedulingTeamId'];
                                        $arrAllocations['Duties'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['FullName'] = $row['FullName'];
                                        $arrAllocations['Duties'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['Initials'] = $row['Initials'];
                                        $arrAllocations['Duties'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['ID'] = $row['ID'];
                                        $arrAllocations['Duties'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['isCopy'] = $row['isCopy'];
                                        $arrAllocations['Duties'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['Jobs'] = json_decode($row['jobs'], true);
                                        $starttime = gmdate("H:i", ($row["StartTime"]));
                                        $endtime = gmdate("H:i", ($row["EndTime"]));
                                        $arrAllocations['Duties'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['StartTime'] = $starttime;
                                        $arrAllocations['Duties'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['EndTime'] = $endtime;
                                        if ($row['DutyComments'] == 1) {
                                            $arrAllocations['Duties'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['HasComments'] = 1;
                                        } else {
                                            $arrAllocations['Duties'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['HasComments'] = 0;
                                        }
                                        if (substr($strOrigDutyName, 1, 1) == 8) {
                                            $arrAllocations['Duties'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['isDuplicate'] = 1;
                                        }
                                        $arrAllocations['Duties'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['LeaveStartTime'] = $row['LeaveStartTime'];
                                        $arrAllocations['Duties'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['LeaveEndTime'] = $row['LeaveEndTime'];
                                        $arrAllocations['Duties'][$strDutyName][$intArrPos]['Names'][$row['StaffNumber']]['HasSevenFlag'] = $HasSevenFlag;
                                    } else {
                                        if (substr(strtoupper($strDutyName), 0, 2) != 'NO') {
                                            if (isset($arrAllocations['Duties'][$strDutyName][$intArrPos]['NeedsCover'])) {
                                                $arrAllocations['Duties'][$strDutyName][$intArrPos]['NeedsCover'] = $arrAllocations['Duties'][$strDutyName][$intArrPos]['NeedsCover'] + 1;
                                            } else {
                                                $arrAllocations['Duties'][$strDutyName][$intArrPos]['NeedsCover'] = 1;
                                            }
                                            $arrAllocations['Duties'][$strDutyName][$intArrPos]['ID'] = $row['ID'];
                                            $arrAllocations['Duties'][$strDutyName][$intArrPos]['isCopy'] = $row['isCopy'];
                                            $arrAllocations['Duties'][$strDutyName][$intArrPos]['WeekNumber'] = $row['WeekNumber'];
                                            $arrAllocations['Duties'][$strDutyName][$intArrPos]['iDay'] = $row['iDay'];
                                            $arrAllocations['Duties'][$strDutyName][$intArrPos]['dutyName'] = $strDutyName;
                                            $arrAllocations['Duties'][$strDutyName][$intArrPos]['dutyDate'] = $dutyDate;
                                            $arrAllocations['Duties'][$strDutyName][$intArrPos]['SchedulingTeamId'] = $row['SchedulingTeamId'];
                                            $arrAllocations['Duties'][$strDutyName][$intArrPos]['HasSevenFlag'] = $HasSevenFlag;
                                        }
                                    }
                                }
                            }
                        }
                    } //else Close
                }
            } //Absent and Sick Check
        } //Foreach Close
    }
    if (isset($arrAllocations['Duties'])) {
        // Get the max number of people pertype....
        foreach ($arrAllocations['Duties'] as $strDutyName => $arrDuty) {
            if ($strDutyName != "") {
                $intCountPeople = 0;
                foreach ($arrDuty as $intDay => $arrDay) {
                    $intCountDay = 0;
                    if (isset($arrDay['NeedsCover'])) {
                        $intCountDay = 1;
                    }
                    if (isset($arrDay['Names'])) {
                        $intCountDay = $intCountDay + count($arrDay['Names']);
                    }
                    if ($intCountDay > $intCountPeople) {
                        $intCountPeople = $intCountDay;
                    }
                }
                $arrAllocations['Duties'][$strDutyName]['CountPeople'] = $intCountPeople;
            }
        }
    }
    // Do the Leave
    if (isset($arrAllocations['Leave'])) {
        foreach ($arrAllocations['Leave'] as $strDutyName => $arrDuty) {
            $intCountPeople = 0;
            foreach ($arrDuty as $intDay => $arrDay) {
                $intCountDay = 0;
                if (isset($arrDay['NeedsCover'])) {
                    $intCountDay = 1;
                }
                if (isset($arrDay['Names'])) {
                    $intCountDay = $intCountDay + count($arrDay['Names']);
                }
                if ($intCountDay > $intCountPeople) {
                    $intCountPeople = $intCountDay;
                }
            }
            $arrAllocations['Leave'][$strDutyName]['CountPeople'] = $intCountPeople;
        }
    }
    // AvailableStaff
    if (isset($arrAllocations['AvailableStaff'])) {
        // Get the max number of people pertype....
        foreach ($arrAllocations['AvailableStaff'] as $strDutyName => $arrDuty) {
            $intCountPeople = 0;
            foreach ($arrDuty as $intDay => $arrDay) {
                $intCountDay = 0;
                if (isset($arrDay['Names'])) {
                    $intCountDay = $intCountDay + count($arrDay['Names']);
                }
                if ($intCountDay > $intCountPeople) {
                    $intCountPeople = $intCountDay;
                }
            }
            $arrAllocations['AvailableStaff'][$strDutyName]['CountPeople'] = $intCountPeople;
        }
    }
    return($arrAllocations);
}

/**
 * This function is use to make Allocation Assign Request By AllocationID.
 * @param $AllocationID This param contains the AllocationID information
 * @param $schdeulledPersonID This param contains the schdeulledPersonID information
 * @return String if Sucess OR false
 */
function markAllocationCover($AllocationID, $schdeulledPersonID, $swapAllocationID, $intTeamID = 0)
{
    try {
        $pdo = OpenDBLinkA7();
        $current_User = isset($_SESSION['user']['UserID']) && !empty($_SESSION['user']['UserID']) ? $_SESSION['user']['UserID'] : $_COOKIE['editWeeklyUserId'];
        $current_UserName = isset($_SESSION['user']['user']) && !empty($_SESSION['user']['user']) ? $_SESSION['user']['user'] : $_COOKIE['editWeeklyUserNetLogin'];
		$query1 = "select ChargingDutyDate, DisplayFirstname, DisplayLastname, DutyName, EstablishCode, EstablishCodeDescription, IsActual, ActivityCodeName, AC.Description, UnitPrice, ChargeWbsCodeName, EstablishCode, EstablishCodeDescription, Comments, Contact, Telephone, Quantity from ChargingDutyMapping_Link cdml INNER JOIN EstablishCode EC ON EC.EstablishCodeId = cdml.EstabCodeId INNER JOIN ActivityCode AC ON AC.ActivityCodeId = cdml.ActivityCodeId INNER JOIN ChargeWbsCode CWC ON CWC.ChargeWbsCodeId = cdml.ChargeCodeId INNER JOIN Allocations AL ON AL.ID = cdml.AllocationId INNER JOIN ScheduledPeople SP ON SP.ScheduledPersonID = cdml.PersonId where cdml.AllocationId in($AllocationID, $swapAllocationID)";
		$stmt1 = $pdo->prepare($query1);
		$stmt1->execute();
		$chargingResult = $stmt1->fetchAll(PDO::FETCH_ASSOC);
        $status = 1;
        $strstatus = 'success';
        $sql = "exec [dbo].[usp_MarkAllocationDutyCovered] ?,?,?,?,?,?,?";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(1, $AllocationID, PDO::PARAM_INT);
        $stmt->bindValue(2, $schdeulledPersonID, PDO::PARAM_INT);
        $stmt->bindParam(3, $current_User, PDO::PARAM_INT);
        $stmt->bindParam(4, $current_UserName, PDO::PARAM_STR);
        $stmt->bindParam(5, $status, PDO::PARAM_INT);
        $stmt->bindParam(6, $strstatus, PDO::PARAM_STR);
        $stmt->bindParam(7, $swapAllocationID, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
		
		if(($result['spStatus'] == 1) && (empty($result['errorMessage'])) && (count($chargingResult) > 0))
		{
			$chargingDate = date('d/m/Y', strtotime($chargingResult[0]['ChargingDutyDate']));
			$query2 = "select Email, schedulingTeamName from schedulingTeams where schedulingTeamId = $intTeamID";
			$stmt2 = $pdo->prepare($query2);
			$stmt2->execute();
			$emailResult = $stmt2->fetch(PDO::FETCH_ASSOC);
			$chargingResult1 = [];
			foreach($chargingResult as $chargingResultVal1)
			{
				if($chargingResultVal1['ID'] == $swapAllocationID)
				{
					$chargingResult1 = $chargingResultVal1;
				}
			}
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
			require_once __DIR__ . '/../page-includes/allocations/edits/ChargingEmail.php';
			$mail->AddEmbeddedImage(getenv('PO_BANNER'), 'pobanner', 'po_banner.png');
            $mail->AddEmbeddedImage(getenv('BBC_LOGO'), 'bbclogo', 'bbc_logo.png');
            $htmlStr = '<style>'.file_get_contents(getenv('EMAIL_CSS')).'</style>
            <body><img alt="Banner" src="cid:pobanner" /><br><br>'.$html;
			$mail->msgHTML($htmlStr);
			$mail->send();
		}
        return json_encode($result);
    } catch (PDOException $e) {
        logger()->critical('DB error', (array) $e);
    }
    return false;
}

/**
 * This function is use to get current selected filter ID
 * @param $teamID This param contains the TeamID information
 * @return Array
 */
function GetUserCurrentFilter($teamID)
{
    try {
        $pdo = OpenDBLinkA7();
        $userNetLogin = isset($_SESSION['user']['user']) && !empty($_SESSION['user']['user']) ? $_SESSION['user']['user'] : $_COOKIE['editWeeklyUserNetLogin'];
        $sql = "SELECT CurrentFilter,ProdDayCount,ProdStartDay,Dailyunallocated,Checkstartendshift FROM User_Web_Config WHERE Login='" . $userNetLogin . "'";
        if (!empty($teamID)) {
            $sql .= "	AND SchedulingTeamId=" . $teamID;
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        logger()->critical('DB error', (array) $e);
    }
    return false;
}

/**
 * This function is use to get query condition for production view filter
 *
 * @param $filterID This param contains the FilterID information
 * @param $startWeekNumber This param contains the Start Week Number information
 * @param $endWeekNumber This param contains the End Week Number information
 * @param $teamId This param contains the TeamID information
 * @param $prodStartDate This param contains the Start Date information
 * @param $prodEndDate This param contains the End Date information
 *
 * @return Array
 */
function GetQueryCondition($filterID, $startWeekNumber, $endWeekNumber, $teamId, $prodStartDate, $prodEndDate)
{
    $setupObj = new classUserSetup();
    $arrUsersTeamdata = json_decode($setupObj->getUserSetupByIdNetlogin($type = 'menu'), true);
    try {
        $pdo = OpenDBLinkA7();
        $finalQueryStringCond = array();
        $dutyName = '';
        $additionalTeams = '';
        $dutyLabel = '';
        $checkAndCond = 0;
        if (is_numeric($filterID) && $filterID != '') {
            $checkAndCond = 1;
            $sql = "SELECT DutyFilter,DutyLabel,AdditionalTeams,SortCodeFilter FROM AutoPagesFilters (NOLOCK) WHERE ID=:filterID";
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':filterID', $filterID, PDO::PARAM_INT);
            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (isset($row['DutyFilter']) && $row['DutyFilter'] != null) {
                $dutyName = $row['DutyFilter'];
            }
            if (isset($row['DutyLabel']) && $row['DutyLabel'] != null) {
                $dutyLabel = $row['DutyLabel'];
            }
            if (isset($row['AdditionalTeams']) && $row['AdditionalTeams'] != null) {
                $expAdditionTeam = explode(",", $row['AdditionalTeams']);
                $AddTeams = array();
                foreach ($expAdditionTeam as $TeamID) {
                    foreach ($arrUsersTeamdata['Teams'] as $keyTeamID => $arrTeam) {
                        if ((isset($arrTeam['HasDutiesView'])) && ($arrTeam['HasDutiesView'] == 1)) {
                            $AddTeams[] = $TeamID;
                        }
                    }
                }
                if (!empty($AddTeams)) {
                    $AddTeams = array_unique($AddTeams);
                    $additionalTeams = implode(",", $AddTeams);
                }
            }

            if (isset($row['SortCodeFilter']) && $row['SortCodeFilter'] != null) {
                $SortCodeFilter = $row['SortCodeFilter'];
            }
        }
        if (!is_numeric($filterID) && $filterID != '') {
            $explodeStrFilter = explode(',', $filterID);
            if (count($explodeStrFilter) > 1) {
                $filterID = str_replace(',', '*', $filterID);
            } else {
                $filterID = $filterID . '*';
            }
            $dutyName = $filterID;
        }

        if ($SortCodeFilter != '') {
            if (isset($row['SortCodeFilter']) && strpos($row['SortCodeFilter'], '&') !== false) {
                $filterSymbol = '&';
            } else if (isset($row['SortCodeFilter']) && strpos($row['SortCodeFilter'], ';') !== false) {
                $filterSymbol = ';';
            } else if (isset($row['SortCodeFilter']) && strpos($row['SortCodeFilter'], '!') !== false) {
                $filterSymbol = '!';
            } else if (isset($row['SortCodeFilter']) && strpos($row['SortCodeFilter'], '%') !== false) {
                $filterSymbol = '%';
            } else {
                $filterSymbol = '*';
            }
            if (!empty(str_replace($filterSymbol, "", $SortCodeFilter))) {
                $filterSortCodeCond = createQueryCondition('spl.SortCode', $filterSymbol, $SortCodeFilter, 'ProductionView', $pdo);
                $finalQueryStringCond['SortCodeFilter'] = $filterSortCodeCond;
            }
        }

        if ($dutyName != '') {
            if (isset($row['DutyFilter']) && strpos($row['DutyFilter'], '&') !== false) {
                $filterSymbol = '&';
            } else if (isset($row['DutyFilter']) && strpos($row['DutyFilter'], ';') !== false) {
                $filterSymbol = ';';
            } else if (isset($row['DutyFilter']) && strpos($row['DutyFilter'], '!') !== false) {
                $filterSymbol = '!';
            } else if (isset($row['DutyFilter']) && strpos($row['DutyFilter'], '%') !== false) {
                $filterSymbol = '%';
            } else {
                $filterSymbol = '*';
            }
            if (!empty(str_replace($filterSymbol, "", $dutyName))) {
                $filterDutyCond = createQueryCondition('a.DutyName', $filterSymbol, $dutyName, 'ProductionView', $pdo);
                if ($checkAndCond == 1) {
                    $finalQueryStringCond['DutyFilter'] = getFinalConditionString(['optStr' => $filterSymbol, 'condStr' => str_replace($filterSymbol, ',', $dutyName), 'colName' => 'a.DutyName', 'screenName' => 'ProductionView', 'startWeekNumber' => $startWeekNumber, 'endWeekNumber' => $endWeekNumber, 'teamId' => $teamId, 'prodStartDate' => $prodStartDate, 'prodEndDate' => $prodEndDate, 'filterQueryCond' => $filterDutyCond], $pdo);
                } else {
                    $finalQueryStringCond['DutyFilter'] = $filterDutyCond;
                }
            }
        }
        if ($additionalTeams != '') {

            if (strpos($row['AdditionalTeams'], '&') !== false) {
                $filterSymbol = '&';
            } else if (strpos($row['AdditionalTeams'], ';') !== false) {
                $filterSymbol = ';';
            } else if (strpos($row['AdditionalTeams'], '!') !== false) {
                $filterSymbol = '!';
            } else if (strpos($row['AdditionalTeams'], '%') !== false) {
                $filterSymbol = '%';
            } else {
                $filterSymbol = '*';
            }
            if (!empty(str_replace($filterSymbol, "", $additionalTeams))) {
                $filterDutyCond = createQueryCondition('a.SchedulingTeamId', $filterSymbol, $additionalTeams, 'ProductionView', $pdo);
                if ($checkAndCond == 1) {
                    $finalQueryStringCond['additionalteam'] = getFinalConditionString(['optStr' => $filterSymbol, 'condStr' => str_replace($filterSymbol, ',', $additionalTeams), 'colName' => 'a.SchedulingTeamId', 'screenName' => 'ProductionView', 'startWeekNumber' => $startWeekNumber, 'endWeekNumber' => $endWeekNumber, 'teamId' => $teamId, 'prodStartDate' => $prodStartDate, 'prodEndDate' => $prodEndDate, 'filterQueryCond' => $filterDutyCond], $pdo);
                } else {
                    $finalQueryStringCond['additionalteam'] = $filterDutyCond;
                }
            }
        }
        if ($dutyLabel != '') {

            if (strpos($row['DutyLabel'], '&') !== false) {
                $filterSymbol = '&';
            } else if (strpos($row['DutyLabel'], ';') !== false) {
                $filterSymbol = ';';
            } else if (strpos($row['DutyLabel'], '!') !== false) {
                $filterSymbol = '!';
            } else if (strpos($row['DutyLabel'], '%') !== false) {
                $filterSymbol = '%';
            } else {
                $filterSymbol = '*';
            }
            if (!empty(str_replace($filterSymbol, "", $dutyLabel))) {
                $filterDutyCond = createQueryCondition('a.dutyProgramId', $filterSymbol, $dutyLabel, 'ProductionView', $pdo);
                if ($checkAndCond == 1) {
                    $finalQueryStringCond['dutylabel'] = getFinalConditionString(['optStr' => $filterSymbol, 'condStr' => str_replace($filterSymbol, ',', $dutyLabel), 'colName' => 'a.dutyProgramId', 'screenName' => 'ProductionView', 'startWeekNumber' => $startWeekNumber, 'endWeekNumber' => $endWeekNumber, 'teamId' => $teamId, 'prodStartDate' => $prodStartDate, 'prodEndDate' => $prodEndDate, 'filterQueryCond' => $filterDutyCond], $pdo);
                    $finalQueryStringCond['dutyFilterDaily'] = '';
                    if ((strpos($row['DutyLabel'], '&') !== false) && ($row['DutyLabel'] != '')) {
                        $finalQueryStringCond['dutyFilterDaily'] = str_replace($filterSymbol, ',', $dutyLabel);
                    }
                    $finalQueryStringCond['dutylabel'] = $filterDutyCond;
                } else {
                    $finalQueryStringCond['dutylabel'] = $filterDutyCond;
                }
            }
        }
        return $finalQueryStringCond;
    } catch (PDOException $e) {
        logger()->critical('DB error', (array) $e);
    }
    return false;
}

/**
 * This function is use to get filter name
 *
 * @param $filterID This param contains the FilterID information
 *
 * @return String
 */
function GetProductionFilterName($filterID)
{
    try {
        $pdo = OpenDBLinkA7();
        $filterName = '';

        $sql = "SELECT Description FROM AutoPagesFilters WHERE ID=:filterID";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':filterID', $filterID, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (isset($row['Description']) && $row['Description'] != null) {
            $filterName = $row['Description'];
        }
        return $filterName;
    } catch (PDOException $e) {
        logger()->critical('DB error', (array) $e);
    }
    return false;
}

/**
 * This function is use to get filter name
 *
 * @param $weekNumber This param contains the Week Number information
 * @param $startDay This param contains the Start iDay information
 *
 * @return String
 */
function GetStartDateByBBCWeekNumber($weekNumber, $startiDay)
{
    try {
        $pdo = OpenDBLinkA7();
        return getBBCWeekDetails($weekNumber, $startiDay, $pdo);
    } catch (PDOException $e) {
        logger()->critical('DB error', (array) $e);
    }
    return false;
}

/**
 *  This function is used to get current set filter for the weekly screen
 *
 * @param $screenName This param contains the Screen Name Information
 * @param $teamId This param contains the TeamID Information
 *
 * @return Integer
 */
function GetCurrentSetWeeklyFilter($screenName, $teamId)
{
    $pdo = OpenDBLinkA7();
    $weeklyFilterId = getCurrentSetFilter($screenName, $teamId, $pdo);
    if ($weeklyFilterId != '') {
        return $weeklyFilterId;
    } else {
        return 0;
    }
}

/**
 * Description : ReadMultiWeekAllocationsallocation
 * @param int $intStartWeekNumber, int $intEndWeekNumber,int $schedulingTeamid,int $intIgnoreRota,int   $intSortOrder ,int $intFreelanceMaskDays,int $intIsFreelance,int $myschdeullingPersonID,int $intColourWeek,string $filterQuery,string $filterQuery2,string $filterQuery3,string $filterOrderStr
 * return array
 */

function ReadMultiWeekAllocations($intStartWeekNumber, $intEndWeekNumber, $schedulingTeamid, $intConfirmedDays, $intMaskDays, $intMaskType = 0, $intNoMask = 0, $intIgnoreRota = 0, $intSortOrder = 0, $intFreelanceMaskDays = 999, $intIsFreelance = 0, $myschdeullingPersonID = '', $intColourWeek, $filterStr = '', $filterStr2 = '', $filterStr3 = '', $filterOrderStr = '', $selSchPersonId = '', $isShiftleader, $isShifttoCheck = 0, $schedulingPersonId = 0, $intShowCanDo = 0, $skillFilterDaily, $dutyFilterDaily)
{
    $commonObj = new classCommonDBFunctions();
    if ($intIsFreelance == 1) {
        $dteFirstDate = date("Y-m-d", strtotime("-1 Day"));
        $dteLastDate = date("Y-m-d", strtotime("+$intFreelanceMaskDays Days"));
    } else {
        $dteFirstDate = date("Y-m-d", strtotime("-20 years"));
        $dteLastDate = date("Y-m-d", strtotime("+999 Days"));
    }
    $pdo = OpenDBLinkA7();
    $intMaskAfterUnixDate = strtotime("+$intMaskDays Days");
    $arrTextColours = GetShiftTextColours();
    $pNetLogin = isset($_SESSION['user']['user']) && !empty($_SESSION['user']['user']) ? $_SESSION['user']['user'] : $_COOKIE['editWeeklyUserNetLogin'];
    if ($filterOrderStr == "") {
        $filterOrderStr = "ORDER BY Surname ASC";
    }
    try {
        if ($isShifttoCheck == 0 && $intShowCanDo == 0) {
            $sql = "exec [dbo].[usp_fetch_multiweeklyAllocationAndRota] '" . $schedulingTeamid . "','" . $intStartWeekNumber . "','" . $intEndWeekNumber . "','" . str_replace("'", "''", $filterStr) . "','" . str_replace("'", "''", $filterStr2) . "', '" . $filterOrderStr . "', '" . $selSchPersonId . "', '" . $pNetLogin . "', '" . $isShiftleader . "','" . $skillFilterDaily . "', '" . $dutyFilterDaily . "'";
        } else {
            $sql = "exec [dbo].[usp_fetch_weeklyshifts] '" . $schedulingPersonId . "','" . $intStartWeekNumber . "','" . $intEndWeekNumber . "','" . str_replace("'", "''", $filterStr) . "', '" . $filterOrderStr . "'";
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        logger()->critical('DB error', (array) $e);
    }
    $filterStrSchPerson = '';
    if ($filterStr != '') {
        $scheduledPersonIds = [];
        if (!empty($result)) {
            foreach ($result as $rowKey => $rowVal) {
                if (!in_array($rowVal['SchedulingPersonID'], $scheduledPersonIds)) {
                    $scheduledPersonIds[] = $rowVal['SchedulingPersonID'];
                }
            }
            $filterStrSchPerson = implode(',', $scheduledPersonIds);
            $filterStrSchPerson = 'sp.ScheduledPersonID IN(' . $filterStrSchPerson . ')';
        } else {
            $filterStrSchPerson = $filterStr3;
        }
    }

    if (!empty($result)) {
        $arrAllocations = [];
        $scheduledPeople = [];
        foreach ($result as $row) {
            if (!in_array($row["SchedulingPersonID"], $scheduledPeople)) {
                $scheduledPeople[] = $row["SchedulingPersonID"];
            }
            $strCurrentStaffNumber = isset($row["staffnumber"]) ? $row["staffnumber"] : '';
            $strCurrentWeek = $row["WeekNumber"];
            $strCurrentDay = $row["DOTW"];
            $schedulingPersonID = $row["SchedulingPersonID"];
            $arrAllocations[$schedulingPersonID]["SchedulingPersonID"] = $schedulingPersonID;
            $arrAllocations[$schedulingPersonID]["StaffNumber"] = $strCurrentStaffNumber;
            $arrAllocations[$schedulingPersonID]["Login"] = $row["NetLogin"];
            $arrAllocations[$schedulingPersonID]["TeamID"] = $row["StaffTeamID"];
            $arrAllocations[$schedulingPersonID]["IsHomeTeam"] = $row["IsHomeTeam"];

            if ($myschdeullingPersonID == $schedulingTeamid) {
                $arrAllocations[$schedulingPersonID]["FullName"] = $row["DisplayName"];
                $arrAllocations[$schedulingPersonID]["SortCode"] = $row["SortCode"];
            } else {
                if (!isset($arrAllocations[$schedulingPersonID]["DisplayName"])) {
                    $arrAllocations[$schedulingPersonID]["FullName"] = $row["DisplayName"];
                }
                if (!isset($arrAllocations[$schedulingPersonID]["SortCode"])) {
                    $arrAllocations[$schedulingPersonID]["SortCode"] = $row["SortCode"];
                }
            }
            $arrAllocations[$schedulingPersonID]["email"] = $row["Email1"];
            $arrAllocations[$schedulingPersonID]["StaffTextColour"] = $row["StaffTextColour"];
            $arrAllocations[$schedulingPersonID]["StaffBackColour"] = $row["StaffBackColour"];
            $strDutyname = $row["DutyName"];
            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["Dutyid"] = $row["ID"];
			$arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["AllocationID"] = $row["AllocationID"];
			$arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["isEditable"] = $row["isEditable"];
            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["IsTemplate"] = $row["IsTemplate"];

            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["Duty"] = $strDutyname;
            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["Jobs"] = json_decode($row["jobs"], true);
            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["display_priority"] = $row['display_priority'];
            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["isShifttoCheckDuty"] = $isShifttoCheck;
            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["LeaveType"] = $row["LeaveType"];
            // Duty Comments?
            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["DutyComments"] = $row["DutyCommentsFlag"];
            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["PersonComments"] = $row["PersonCommentsFlag"];
            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["MannualOThours"] = $row["MannualOThours"];
            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["StartTimerowvalue"] = $row["StartTime"];
            if ($row["EndTime"] > 86400) {
                $row['EndTime'] = $row['EndTime'] - 86400;
            }
            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["EndTimerowvalue"] = $row["EndTime"];
            // End Comments

            if (($row["StartTime"] > 0) && ($row['EndTime'] > 0)) {
                $duration = ($row['EndTime'] - $row["StartTime"]);
            } else {
                if ($strDutyname != '-') {
                    $duration = $row["Duration"];
                } else {
                    $duration = 0;
                }
            }
            $isworking = 1;
            if (isset($arrTextColours)) {
                $isworking = GetIsNotWorking($strDutyname, $arrTextColours);
            }
            $trimstrDutyName = trim(strtoupper($strDutyname));
            if (!empty($trimstrDutyName)) {
                if ($row['display_priority'] == 1) {
                    if (($trimstrDutyName != 'U') && ($trimstrDutyName != '-') && ($trimstrDutyName != '--') && ($row['Duration'] != 0) && ($trimstrDutyName != 'SICK') && ($trimstrDutyName != 'LEAVE')) {
                        $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["BackColour"] = '#' . $row['BackColour'];
                        $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["FontColour"] = '#' . $row['FontColour'];
                    } else if (($trimstrDutyName == 'OFF LEAVE') || ($trimstrDutyName == 'LEAVE')) {
                        // Set default green colour for Leave and OFF Leave
                        $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["BackColour"] = '#DEDEDE';
						$arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["FontColour"] = '#' . $row['FontColour'];
                    } else if (($trimstrDutyName == 'U-SICK') || ($trimstrDutyName == 'SICK') || ($trimstrDutyName == '-SICK')) {
                        // Set default mustard yellow colour for Sick and U-Sick
                        $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["BackColour"] = '#DEDEDE';
						  $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["FontColour"] = '#' . $row['FontColour'];
                    } else {
                        $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["BackColour"] = '#DEDEDE';
                        $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["FontColour"] = '#330066';
                    }
                    $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["LeaveFontColour"] = '#' . $row['LeaveFontColour'];
                } else {
                    $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["BackColour"] = '#' . $row['BackColour'];
                    $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["FontColour"] = '#' . $row['FontColour'];
                    $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["LeaveFontColour"] = '#' . $row['LeaveFontColour'];
                }
            } else if((strtolower($row['LeaveType']) == 'leave' || strtolower($row['LeaveType']) == 'off leave')) {
                $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["BackColour"] = '#D8D8FF';
				$arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["FontColour"] = '#' . $row['FontColour'];
                $row["Duration"] = 0;
            } else {
                $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["BackColour"] = '#EFEFEF';
                $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["FontColour"] = '#330066';
                $row["Duration"] = 0;
            }

            if (($row["StartTime"] >= 0) && ($row['EndTime'] >= 0)) {
                $intstartHour = intval($row["StartTime"] / 3600);
                $intstartHour = strlen(trim($intstartHour)) == 1 ? "0" . $intstartHour : $intstartHour;
                $intstartMinute = intval(($row["StartTime"] % 3600) / 60);
                $intstartMinute = strlen(trim($intstartMinute)) == 1 ? "0" . $intstartMinute : $intstartMinute;
                $starttime = $row["StartTime"];
                $starttime = $intstartHour . ":" . $intstartMinute;
                $intendHour = intval($row['EndTime'] / 3600);
                $intendHour = strlen(trim($intendHour)) == 1 ? "0" . $intendHour : $intendHour;
                $intendMinute = intval(($row['EndTime'] % 3600) / 60);
                $intendMinute = strlen(trim($intendMinute)) == 1 ? "0" . $intendMinute : $intendMinute;
                $endtime = $intendHour . ":" . $intendMinute;
                $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["StartTime"] = $starttime;
                $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["EndTime"] = $endtime;
            } else {
                $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["StartTime"] = "00:00";
                $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["EndTime"] = "00:00";
            }

            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["Duration"] = $duration;
            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["edited"] = $row["isEdited"];

            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["isworking"] = $isworking;
            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["BaseCode"] = isset($row["BaseCode"]) ? $row["BaseCode"] : '';
            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["TeamID"] = $row["SchedulingTeamId"];
			 $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["schedulingTeamName"] = $row["schedulingTeamName"];
            $thisdate = datefromweek($strCurrentWeek, $strCurrentDay);
            $CellClass = SetDutyClass($thisdate, $intMaskDays, $intMaskType, $isworking);
            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["CellClass"] = $CellClass;
            if (is_null($row["active"])) {
                $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["signin"] = 0;
            } else {
                if ($row['StartTime'] == $row["SignInStartTime"] && $row['EndTime'] == $row["SignInEndTime"]) {
                    $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["signin"] = $row["active"];
                } else {
                    $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["signin"] = 2;
                }
            }

            if (is_null($row["inBuilding"])) {
                $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["inbuilding"] = 0;
            } else {
                $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["inbuilding"] = $row["inBuilding"];
            }

            // Any financial reward?   MarkedOvertime ActingGrade
            if (@$row["MarkedOvertime"] == 0 && @$row["ActingGrade"] == 0 && @$row["MarkedPTExtraDay"] == 0) {
                $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["financial"] = 0;
            } else {
                $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["financial"] = 1;
            }
            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["pdlStartTime"] = (int) $row["LeaveStartTime"];
            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["pdlEndTime"] = (int) $row["LeaveEndTime"];
			$arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["IsPublished"] = $row["IsPublished"];
        }
    } else {
        $arrAllocations = [];
    }
    if (!empty($arrAllocations)) {
        if ($isShifttoCheck == 1) {
            return MakeShiftsAllocations($intStartWeekNumber, $intEndWeekNumber, $intMaskAfterUnixDate, $intNoMask, $intMaskType, $scheduledPeople, $arrAllocations);
        } else {
            return MakeRotaAllocations($intStartWeekNumber, $intEndWeekNumber, $intMaskAfterUnixDate, $intNoMask, $intMaskType, $scheduledPeople, $arrAllocations);
        }
    } else {
        return [];
    }
}

/**
 * Description :MakeRotaAllocations
 * @param int $CurrentWeekNo ,
 * @param int $intEndWeek ,
 * @param int $intMaskAfterUnixDate int ,
 * @param int $intNoMask ,
 * @param int $intMaskType ,
 * @param array $scheduledPeople ,
 * @param arry $arrRota ,
 * return array
 *
 */

function MakeRotaAllocations(int $CurrentWeekNo, int $intEndWeek, $intMaskAfterUnixDate, $intNoMask, $intMaskType, array $scheduledPeople, $arrRota)
{
    $arrAllocations = [];
    $commonObj = new classCommonDBFunctions();
    foreach ($scheduledPeople as $row) {
        $scheduledPersonId = $row;
        $arrAllocations[$scheduledPersonId]["SchedulingPersonID"] = $scheduledPersonId;
        $arrAllocations[$scheduledPersonId]["StaffNumber"] = $arrRota[$scheduledPersonId]["StaffNumber"] ?? '';
        $arrAllocations[$scheduledPersonId]["Login"] = $arrRota[$scheduledPersonId]["Login"] ?? '';
        $arrAllocations[$scheduledPersonId]["TeamID"] = $arrRota[$scheduledPersonId]["TeamID"];
        $arrAllocations[$scheduledPersonId]["FullName"] = $arrRota[$scheduledPersonId]["FullName"] ?? 'None';
        $arrAllocations[$scheduledPersonId]["SortCode"] = $arrRota[$scheduledPersonId]["SortCode"] ?? '';
        $arrAllocations[$scheduledPersonId]["email"] = @$arrRota[$scheduledPersonId]["email"] ?? '';
        $arrAllocations[$scheduledPersonId]["IsHomeTeam"] = $arrRota[$scheduledPersonId]["IsHomeTeam"] ?? 0;
        $arrAllocations[$scheduledPersonId]["StaffTextColour"] = @$arrRota[$scheduledPersonId]["StaffTextColour"] ?? '#000000';
        $arrAllocations[$scheduledPersonId]["StaffBackColour"] = @$arrRota[$scheduledPersonId]['StaffBackColour'] ?? '#dddddd';

        // Now read this into the dates.....
        $intCurWeek = $CurrentWeekNo;
        while ($intCurWeek <= $intEndWeek) {
            for ($i = 0; $i <= 6; $i++) {
                $strDutyname = $arrRota[$scheduledPersonId][$intCurWeek][$i] ?? '-';
                $arrAllocations[$scheduledPersonId][$intCurWeek][$i]["Duty"] = $strDutyname;
                if ($strDutyname == '-') {
                    $arrAllocations[$scheduledPersonId][$intCurWeek][$i]['BackColour'] = '#D8D8FF';
                    $arrAllocations[$scheduledPersonId][$intCurWeek][$i]['FontColour'] = '#57575c';
                }
            }
            $intCurWeek = addweeks($intCurWeek, 1);
        } //while Close
    }
    return $arrAllocations;
}

/**
 * Description :MakeShiftsAllocations
 * @param int $CurrentWeekNo ,
 * @param int $intEndWeek ,
 * @param int $intMaskAfterUnixDate int ,
 * @param int $intNoMask ,
 * @param int $intMaskType ,
 * @param array $scheduledPeople ,
 * @param arry $arrRota ,
 * return array
 *
 */

function MakeShiftsAllocations(int $CurrentWeekNo, int $intEndWeek, $intMaskAfterUnixDate, $intNoMask, $intMaskType, array $scheduledPeople, $arrRota)
{
    $arrAllocations = [];
    $commonObj = new classCommonDBFunctions();
    foreach ($scheduledPeople as $row) {
        $scheduledPersonId = $row;
        $arrAllocations[$scheduledPersonId]["SchedulingPersonID"] = $scheduledPersonId;
        $arrAllocations[$scheduledPersonId]["StaffNumber"] = $arrRota[$scheduledPersonId]["StaffNumber"] ?? '';
        $arrAllocations[$scheduledPersonId]["Login"] = $arrRota[$scheduledPersonId]["Login"] ?? '';
        $arrAllocations[$scheduledPersonId]["TeamID"] = $arrRota[$scheduledPersonId]["TeamID"];
        $arrAllocations[$scheduledPersonId]["FullName"] = $arrRota[$scheduledPersonId]["FullName"] ?? 'None';
        $arrAllocations[$scheduledPersonId]["SortCode"] = $arrRota[$scheduledPersonId]["SortCode"] ?? '';
        $arrAllocations[$scheduledPersonId]["email"] = @$arrRota[$scheduledPersonId]["email"] ?? '';
        $arrAllocations[$scheduledPersonId]["IsHomeTeam"] = $arrRota[$scheduledPersonId]["IsHomeTeam"] ?? 0;
        $arrAllocations[$scheduledPersonId]["StaffTextColour"] = @$arrRota[$scheduledPersonId]["StaffTextColour"] ?? '#000000';
        $arrAllocations[$scheduledPersonId]["StaffBackColour"] = @$arrRota[$scheduledPersonId]['StaffBackColour'] ?? '#dddddd';

        // Now read this into the dates.....
        $intCurWeek = $CurrentWeekNo;
        while ($intCurWeek <= $intEndWeek) {
            for ($i = 0; $i <= 6; $i++) {
                $strDutyname = $arrRota[$scheduledPersonId][$intCurWeek][$i] ?? '';
                $arrAllocations[$scheduledPersonId][$intCurWeek][$i]["Duty"] = $strDutyname;
                if ($strDutyname == '') {
                    $arrAllocations[$scheduledPersonId][$intCurWeek][$i]['BackColour'] = '#D8D8FF';
                    $arrAllocations[$scheduledPersonId][$intCurWeek][$i]['FontColour'] = '#57575c';
                }
            }
            $intCurWeek = addweeks($intCurWeek, 1);
        } //while Close
    }
    return $arrAllocations;
}
/**
 * Description :MaskDuty Work for Multi week Duty Masking
 * @param string $strDutynameData,
 * @param int intMaskType
 * return string
 */
function MaskDuty($strDutynameData, $intMaskType)
{
    if (is_array($strDutynameData)) {
        if (sizeof($strDutynameData) > 1) {
            foreach ($strDutynameData as $key => $DutyData) {
                if ($key == 0) {
                    $strDutyname = $DutyData['Duty'];
                }
            }
        } else {
            foreach ($strDutynameData as $DutyData) {
                $strDutyname = $DutyData['Duty'];
            }
        }
    } else {
        $strDutyname = $strDutynameData;
    }
    switch ($intMaskType) {
        case 0:
            $returnDuty = '';
            break;
        case 1:
            if (is_null($strDutyname)) {
                $returnDuty = "Z";
            } else {
                if (is_numeric(substr($strDutyname, 2, 1)) || substr($strDutyname, 2, 1) == " ") {
                    $returnDuty = substr($strDutyname, 0, 1);
                } else {
                    $returnDuty = $strDutyname;
                }
            }
            break;
        case 2:
            $returnDuty = $strDutyname;
            break;
    }
    return $returnDuty;

}

/**
 *  This function is used to get current set filter for the multi week screen
 *
 * @param $screenName This param contains the Screen Name Information
 * @param $teamId This param contains the TeamID Information
 *
 * @return Integer
 */
function GetCurrentSetMultiWeekFilter($screenName, $teamId)
{
    $pdo = OpenDBLinkA7();
    $weeklyFilterId = getCurrentSetFilter($screenName, $teamId, $pdo);
    if ($weeklyFilterId != '') {
        return $weeklyFilterId;
    } else {
        return 0;
    }
}

function ReadAllocationsByScheduledpersonId($arrScheduledPersonIDs, $intWeekNumber, $intAdmin)
{

    $scheduledPersonIds = implode("','", $arrScheduledPersonIDs);
    $pdo = OpenDBLinkA7();

    // First Read the Rotas.....
    if ($intAdmin == 1) {

        // Set the statement to use
        $sql = "exec [dbo].[usp_GetrotainformationBySchedulledPersonID] ?";
        $stmt = $pdo->prepare($sql);
        // The parameters
        $stmt->bindParam(1, $scheduledPersonIds, PDO::PARAM_INT);
        $stmt->execute();
        $rsRota = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rsRota as $row) {
            $strLogin = $row["Login"];
            $arrRota[$strLogin]["RotaStarts"] = $row["StartWeek"];
            if (!isset($arrRota[$strLogin]["WeeksInRota"])) {
                $arrRota[$strLogin]["WeeksInRota"] = 1;
            } else {
                $arrRota[$strLogin]["WeeksInRota"] = $arrRota[$strLogin]["WeeksInRota"] + 1;
            }
            $arrRota[$strLogin][$row["iWeek"]][0] = $row["Saturday"];
            $arrRota[$strLogin][$row["iWeek"]][1] = $row["Sunday"];
            $arrRota[$strLogin][$row["iWeek"]][2] = $row["Monday"];
            $arrRota[$strLogin][$row["iWeek"]][3] = $row["Tuesday"];
            $arrRota[$strLogin][$row["iWeek"]][4] = $row["Wednesday"];
            $arrRota[$strLogin][$row["iWeek"]][5] = $row["Thursday"];
            $arrRota[$strLogin][$row["iWeek"]][6] = $row["Friday"];
        }
        if (isset($arrRota)) {
            foreach ($arrRota as $strLogin => $arrDepRota) {
                $intWeekOfRota = getrotaweek($intWeekNumber, $arrRota[$strLogin]["RotaStarts"], $arrRota[$strLogin]["WeeksInRota"]);
                for ($i = 0; $i <= 6; $i++) {
                    if (isset($arrRota[$strLogin][$intWeekOfRota][$i])) {
                        $strDutyname = $arrRota[$strLogin][$intWeekOfRota][$i];
                    } else {
                        $strDutyname = 'Unallocated';
                    }
                    $arrAllocations[$strLogin][$i] = $strDutyname;
                }
            }
        }
    }
    // Get the Allocations using the Staff Numbers....
    $sql1 = "exec [dbo].[usp_GetallocationBySchedulledPersonID] ?,?";
    $stmt = $pdo->prepare($sql1);
    // The parameters
    $stmt->bindParam(1, $scheduledPersonIds, PDO::PARAM_STR);
    $stmt->bindParam(2, $intWeekNumber, PDO::PARAM_STR);
    $stmt->execute();
    $rsAllocations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rsAllocations as $row) {
        //$arrAllocations[$row['Login']][$row['iDay']] = $row['DutyName'].' ('.$row['FullName'].')';
        $arrAllocations[$row['Login']][$row['iDay']] = $row['DutyName'];
    }

    if (isset($arrAllocations)) {
        return ($arrAllocations);

    }
}
/**
 * Get the  Allocations AND ROTA for Leave module
 * @param  $intStartWeek contains startweek
 * @param  $intEndWeek contains endweek
 * @param  $schedulingPersonId contains schedulingpersonId
 * @return array $arrAllocations
 */
function ReadAllocationsAndRotaLeave($intStartWeek, $intEndWeek, $schedulingPersonId)
{
    global $intViewYears;
    $pdo = OpenDBLinkA7();
    try {
        $strQuery = "exec [dbo].[usp_fetch_AllocationAndRota_leave] ?,?,?";
        $stmt = $pdo->prepare($strQuery);
        // The parameters
        $stmt->bindParam(1, $intStartWeek, PDO::PARAM_INT);
        $stmt->bindParam(2, $intEndWeek, PDO::PARAM_INT);
        $stmt->bindParam(3, $schedulingPersonId, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        logger()->critical('db error', (array) $e);
    }

    if (!empty($result)) {
        foreach ($result as $row) {
            $intCurrDep = $row['SchedulingTeamId'];
            $strCurrentWeek = $row['WeekNumber'];
            $intCurrentDay = $row['DOTW'];
            $uThisDate = strtotime(datefromweek($strCurrentWeek, $intCurrentDay));
            if ($uThisDate > strtotime("-$intViewYears years")) {
                $arrAllocations['Weeks'][$strCurrentWeek][$intCurrentDay]['Duty'] = $row['DutyName'];
                $arrAllocations['Weeks'][$strCurrentWeek][$intCurrentDay]['MarkedOvertime'] = $row['MarkedOvertime'];
                $arrAllocations['Weeks'][$strCurrentWeek][$intCurrentDay]['MarkedSickness'] = $row['MarkedSickness'];
                $arrAllocations['Weeks'][$strCurrentWeek][$intCurrentDay]['ChargingId'] = !empty($row["ChargingId"]) ? 1 : 0;
                $arrAllocations['Weeks'][$strCurrentWeek][$intCurrentDay]["Duration"] = number_format((float) (($row['Duration'] - $row['dutyBreakTime']) / 3600), 2, '.', '');
                $arrAllocations['Weeks'][$strCurrentWeek][$intCurrentDay]["DutyStartTime"] = ($row['Duration'] == 0) ? 0 : $row['StartTime'];
                $arrAllocations['Weeks'][$strCurrentWeek][$intCurrentDay]["DutyEndTime"] = ($row['Duration'] == 0) ? 0 : $row['EndTime'];
                $arrAllocations['Weeks'][$strCurrentWeek][$intCurrentDay]["LeaveStartTime"] = $row['LeaveStartTime'];
                $arrAllocations['Weeks'][$strCurrentWeek][$intCurrentDay]["LeaveEndTime"] = $row['LeaveEndTime'];
                $arrAllocations['Weeks'][$strCurrentWeek][$intCurrentDay]["IsPartDayLeaveApplied"] = $row['IsPartDayLeaveApplied'];
                $arrAllocations['Weeks'][$strCurrentWeek][$intCurrentDay]["LeaveID"] = $row['LeaveID'];
                $arrAllocations['Weeks'][$strCurrentWeek][$intCurrentDay]["IsLeaveApproved"] = $row['IsLeaveApproved'];
                $arrAllocations['Weeks'][$strCurrentWeek][$intCurrentDay]["IsPartDayAllowed"] = $row['IsPartDayAllowed'];
                $arrAllocations['Weeks'][$strCurrentWeek][$intCurrentDay]["DutyDurationExcBreak"] = $row['Duration'] - $row['dutyBreakTime'];
                $arrAllocations['Weeks'][$strCurrentWeek][$intCurrentDay]["DutyID"] = $row['ID'];
            }
        }
    }

    if (isset($arrAllocations)) {
        return ($arrAllocations);
    } else {
        return [];
    }
}

/**
 * Function Name : ReadAllocationANDRotaByShedulledPerson
 * @param : $arrScheduledPersons array,$intWeekNumber int,$intAdmin int
 * return []
 *
 */

function ReadAllocationANDRotaByShedulledPerson($arrScheduledPersons, $intWeekNumber, $intAdmin)
{
    $pdo = OpenDBLinkA7();
    $strScheduledPersons = implode(",", $arrScheduledPersons);
    $arrAllocations = [];
    try {
        $strQuery = "exec [dbo].[usp_fetch_AllocationAndRota_request] ?,?,?,?";
        $stmt = $pdo->prepare($strQuery);
        $stmt->bindParam(1, $intWeekNumber, PDO::PARAM_INT);
        $stmt->bindParam(2, $intWeekNumber, PDO::PARAM_INT);
        $stmt->bindParam(3, $intAdmin, PDO::PARAM_INT);
        $stmt->bindParam(4, $strScheduledPersons, PDO::PARAM_STR);
        $stmt->execute();
        $rsRota = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        logger()->critical('db error', (array) $e);
    }
    if (!empty($rsRota)) {
        foreach ($rsRota as $row) {
            $UsersData = GetFullNameFromScheduledPersonId($row["SchedulingPersonID"]);
            if (!empty($UsersData)) {
                $strLogin = strtolower($UsersData['NetLogin']);
            } else {
                $strLogin = '';
            }
            $arrRota[$strLogin]["WeekNumber"] = $row["WeekNumber"];
            if ($row["DOTW"] == 0) {
                $arrRota[$strLogin][$row["WeekNumber"]][0] = $row["DutyName"];
            }
            if ($row["DOTW"] == 1) {
                $arrRota[$strLogin][$row["WeekNumber"]][1] = $row["DutyName"];
            }
            if ($row["DOTW"] == 2) {
                $arrRota[$strLogin][$row["WeekNumber"]][2] = $row["DutyName"];
            }
            if ($row["DOTW"] == 3) {
                $arrRota[$strLogin][$row["WeekNumber"]][3] = $row["DutyName"];
            }
            if ($row["DOTW"] == 4) {
                $arrRota[$strLogin][$row["WeekNumber"]][4] = $row["DutyName"];
            }
            if ($row["DOTW"] == 5) {
                $arrRota[$strLogin][$row["WeekNumber"]][5] = $row["DutyName"];
            }
            if ($row["DOTW"] == 6) {
                $arrRota[$strLogin][$row["WeekNumber"]][6] = $row["DutyName"];
            }
        } //Foreach Close
    }
    if (isset($arrRota)) {
        foreach ($arrRota as $strLogin => $arrDepRota) {
            $intWeekOfRota = $arrRota[$strLogin]["WeekNumber"];
            for ($i = 0; $i <= 6; $i++) {
                if (isset($arrRota[$strLogin][$intWeekOfRota][$i])) {
                    $strDutyname = $arrRota[$strLogin][$intWeekOfRota][$i];
                } else {
                    $strDutyname = 'Unallocated';
                }
                $arrAllocations[$strLogin][$i] = $strDutyname;
            }
        }
    }
    return $arrAllocations;
}
/**
 * This function is use to get filter details
 *
 * @param $filterID This param contains the FilterID information
 *
 * @return String
 */
function GetProductionFilterDetails($filterID)
{
    try {
        $pdo = OpenDBLinkA7();
        $filterName = '';

        $sql = "SELECT AndMatch FROM AutoPagesFilters (NOLOCK) WHERE ID=:filterID";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':filterID', $filterID, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row;
    } catch (PDOException $e) {
        logger()->critical('DB error', (array) $e);
    }
    return false;
}
/**
 * Description : ReadAllocationsForXmas
 * @param str $intStartWeekNumber, str $intEndWeekNumber,str $varScheduledpersonIDS
 * return array
 */
function ReadAllocationsForXmas($intTeamID, $currentYear)
{
    $commonObj = new classCommonDBFunctions();
    $pdo = OpenDBLinkA7();
    try {
        $sql = "exec [dbo].[usp_fetch_XmasAllocationAndRota] ?,?";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(1, $intTeamID, PDO::PARAM_INT);
        $stmt->bindParam(2, $currentYear, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        logger()->critical('DB error', (array) $e);
    }

    if (!empty($result)) {
        $arrAllocations = [];
        $scheduledPeople = [];
        foreach ($result as $row) {
            $strCurrentWeek = $row["WeekNumber"];
            $strCurrentDay = $row["DOTW"];
            $schedulingPersonID = $row["SchedulingPersonID"];
            $strDutyname = $row["DutyName"];

            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay]['Duty'][$row["IsTemplate"]]["Duty"] = $strDutyname;
            if (($row["StartTime"] > 0) && ($row['EndTime'] > 0)) {
                $duration = ($row['EndTime'] - $row["StartTime"]);
            } else {
                if ($strDutyname != '-') {
                    $duration = $row["Duration"];
                } else {
                    $duration = 0;
                }
            }

            if (($row["StartTime"] >= 0) && ($row['EndTime'] >= 0)) {
                $intstartHour = intval($row["StartTime"] / 3600);
                $intstartHour = strlen(trim($intstartHour)) == 1 ? "0" . $intstartHour : $intstartHour;
                $intstartMinute = intval(($row["StartTime"] % 3600) / 60);
                $intstartMinute = strlen(trim($intstartMinute)) == 1 ? "0" . $intstartMinute : $intstartMinute;
                $starttime = $row["StartTime"];
                $starttime = $intstartHour . ":" . $intstartMinute;
                if ($row["EndTime"] > 86400) {
                    $row['EndTime'] = $row['EndTime'] - 86400;
                }
                $intendHour = intval($row['EndTime'] / 3600);
                $intendHour = strlen(trim($intendHour)) == 1 ? "0" . $intendHour : $intendHour;
                $intendMinute = intval(($row['EndTime'] % 3600) / 60);
                $intendMinute = strlen(trim($intendMinute)) == 1 ? "0" . $intendMinute : $intendMinute;
                $endtime = $intendHour . ":" . $intendMinute;
                $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay]['Duty'][$row["IsTemplate"]]["StartTime"] = $starttime;
                $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay]['Duty'][$row["IsTemplate"]]["EndTime"] = $endtime;
            } else {
                $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["Duration"] = $duration;
            }
        }

    } else {
        $arrAllocations = [];
    }

    return $arrAllocations;
}
/**
 * Description : get user Allocations And Rota
 * return array
 */

function leaveRequestAllocationsAndRota($intStartWeek, $intEndWeek, $schedulingPersonId, $strUserLogin)
{
    $pdo = OpenDBLinkA7();
    try {

        $strQuery = "exec [dbo].[usp_fetch_leaverequestAllocationAndRota] ?,?,?,?";
        $stmt = $pdo->prepare($strQuery);
        $stmt->bindParam(1, $intStartWeek, PDO::PARAM_INT);
        $stmt->bindParam(2, $intEndWeek, PDO::PARAM_INT);
        $stmt->bindParam(3, $schedulingPersonId, PDO::PARAM_INT);
        $stmt->bindParam(4, $strUserLogin, PDO::PARAM_STR);
        $stmt->execute();
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        logger()->critical('DB error', (array) $e);
    }
    $arrAllocations = [];
    if (!empty($result)) {
        foreach ($result as $row) {
            $strCurrentWeek = $row['WeekNumber'];
            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]['Duty'] = isset($row["DutyName"]) ? $row["DutyName"] : '';
            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]['Duration'] = isset($row["DutyName"]) ? $row["Duration"] : '';
            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]['StartTime'] = isset($row["DutyName"]) ? $row["StartTime"] : '';
            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]['EndTime'] = isset($row["DutyName"]) ? $row["EndTime"] : '';
            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]['AllocationID'] = isset($row["AllocationID"]) ? $row["AllocationID"] : '';
        }
    }
    return $arrAllocations;
}

/**
 *  This function is used to get filter details
 *
 * @param $filterId This param contains the Filter ID Information
 * @param $paramTeamId This param contains the Team ID Information
 * @param $screenName This param contains the Screen Name Information
 * @param $sessNetLoginId This param contains the Net Login ID Information
 *
 * @return Boolean
 */
function GetFilterDetails($filterId = 0, $paramTeamId = 0, $screenName = '', $sessNetLoginId = '')
{
    $pdo = OpenDBLinkA7();
    $strQuery = "SELECT SchedulingTeamId FROM AutoPagesFilters WHERE ID=" . $filterId;
    $stmt = $pdo->prepare($strQuery);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $filterTeamId = (int) $result['SchedulingTeamId'];
    if (!empty($result) && ($paramTeamId != $filterTeamId)) {
        switch ($screenName) {
            case 'ViewDaily':
                $strUpdQuery = "UPDATE User_Web_Config SET DailyFilter=NULL WHERE Login = '" . $sessNetLoginId . "' AND SchedulingTeamId = " . $paramTeamId;
                break;
            case 'ViewWeekly':
                $strUpdQuery = "UPDATE User_Web_Config SET WeeklyFilter=NULL WHERE Login = '" . $sessNetLoginId . "' AND SchedulingTeamId = " . $paramTeamId;
                break;
            case 'MultiWeek':
                $strUpdQuery = "UPDATE User_Web_Config SET MultiWeekFilter=NULL WHERE Login = '" . $sessNetLoginId . "' AND SchedulingTeamId = " . $paramTeamId;
                break;
			case 'EditWeeklyRota':
                $strUpdQuery = "UPDATE User_Web_Config SET EditWeeklyRota=NULL WHERE Login = '" . $sessNetLoginId . "' AND SchedulingTeamId = " . $paramTeamId;
                break;	
        }
        $stmtUpd = $pdo->prepare($strUpdQuery);
        if ($stmtUpd->execute()) {
            return true;
        } else {
            return false;
        }
    }
}

function ReadEditWeekRotaAllocations($intStartWeekNumber, $intEndWeekNumber, $schedulingTeamid,  $intMaskDays, $intMaskType = 0, $intNoMask = 0, $filterStr = '', $filterStr2 = '', $filterOrderStr = '', $schedulingPersonId = 0, $skillFilterDaily, $dutyFilterDaily,$mastMiscId)
{
    $commonObj = new classCommonDBFunctions();
    $pdo = OpenDBLinkA7();
    $intMaskAfterUnixDate = strtotime("+$intMaskDays Days");
    $arrTextColours = GetShiftTextColours();
    $pNetLogin = isset($_SESSION['user']['user']) && !empty($_SESSION['user']['user']) ? $_SESSION['user']['user'] : $_COOKIE['editWeeklyUserNetLogin'];
    if ($filterOrderStr == "") {
        $filterOrderStr = "ORDER BY Surname ASC";
    }
    try {
        $sql = "exec [dbo].[usp_ViewWeekly] '" . $schedulingTeamid . "','" . $intStartWeekNumber . "','" . $intEndWeekNumber . "','" . str_replace("'", "''", $filterStr) . "','" . str_replace("'", "''", $filterStr2) . "', '" . $filterOrderStr . "', '" . $pNetLogin . "', '" . $skillFilterDaily . "', '" . $dutyFilterDaily . "', '" . $mastMiscId . "'";
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        logger()->critical('DB error', (array) $e);
    }

    if (!empty($result)) {
        $arrAllocations = [];
        $scheduledPeople = [];
        foreach ($result as $row) {
            if (!in_array($row["SchedulingPersonID"], $scheduledPeople)) {
                $scheduledPeople[] = $row["SchedulingPersonID"];
            }
            $strCurrentStaffNumber = isset($row["staffnumber"]) ? $row["staffnumber"] : '';
            $strCurrentWeek = $row["WeekNumber"];
            $strCurrentDay = $row["DOTW"];
            $schedulingPersonID = $row["SchedulingPersonID"];
            $arrAllocations[$schedulingPersonID]["SchedulingPersonID"] = $schedulingPersonID;
            $arrAllocations[$schedulingPersonID]["StaffNumber"] = $strCurrentStaffNumber;
            $arrAllocations[$schedulingPersonID]["Login"] = $row["NetLogin"];
            $arrAllocations[$schedulingPersonID]["TeamID"] = $row["StaffTeamID"];
            $arrAllocations[$schedulingPersonID]["IsHomeTeam"] = $row["IsHomeTeam"];
            if (!isset($arrAllocations[$schedulingPersonID]["DisplayName"])) {
               $arrAllocations[$schedulingPersonID]["FullName"] = $row["DisplayName"];
            }
            if (!isset($arrAllocations[$schedulingPersonID]["SortCode"])) {
                $arrAllocations[$schedulingPersonID]["SortCode"] = $row["SortCode"];
            }
         
            $arrAllocations[$schedulingPersonID]["email"] = $row["Email1"];
            $arrAllocations[$schedulingPersonID]["StaffTextColour"] = $row["StaffTextColour"];
            $arrAllocations[$schedulingPersonID]["StaffBackColour"] = $row["StaffBackColour"];
            $strDutyname = $row["DutyName"];
            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["Dutyid"] = $row["ID"];
			$arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["AllocationID"] = $row["AllocationID"];
			$arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["isEditable"] = $row["isEditable"];
            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["IsTemplate"] = $row["IsTemplate"];

            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["Duty"] = $strDutyname;
            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["display_priority"] = $row['display_priority'];
         
            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["LeaveType"] = $row["LeaveType"];
            // Duty Comments?
            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["DutyComments"] = $row["DutyCommentsFlag"];
            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["PersonComments"] = $row["PersonCommentsFlag"];
            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["MannualOThours"] = $row["MannualOThours"];
            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["StartTimerowvalue"] = $row["StartTime"];
            if ($row["EndTime"] > 86400) {
                $row['EndTime'] = $row['EndTime'] - 86400;
            }
            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["EndTimerowvalue"] = $row["EndTime"];
            // End Comments

            if (($row["StartTime"] > 0) && ($row['EndTime'] > 0)) {
                $duration = ($row['EndTime'] - $row["StartTime"]);
            } else {
                if ($strDutyname != '-') {
                    $duration = $row["Duration"];
                } else {
                    $duration = 0;
                }
            }
            $isworking = 1;
            if (isset($arrTextColours)) {
                $isworking = GetIsNotWorking($strDutyname, $arrTextColours);
            }
            $trimstrDutyName = trim(strtoupper($strDutyname));
            if (!empty($trimstrDutyName)) {
                if ($row['display_priority'] == 1) {
                    if (($trimstrDutyName != 'U') && ($trimstrDutyName != '-') && ($trimstrDutyName != '--') && ($row['Duration'] != 0) && ($trimstrDutyName != 'SICK') && ($trimstrDutyName != 'LEAVE')) {
                        $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["BackColour"] = '#' . $row['BackColour'];
                        $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["FontColour"] = '#' . $row['FontColour'];
                    } else if (($trimstrDutyName == 'OFF LEAVE') || ($trimstrDutyName == 'LEAVE')) {
                        // Set default green colour for Leave and OFF Leave
                        $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["BackColour"] = '#DEDEDE';
						$arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["FontColour"] = '#' . $row['FontColour'];;
                    } else if (($trimstrDutyName == 'U-SICK') || ($trimstrDutyName == 'SICK') || ($trimstrDutyName == '-SICK')) {
                        // Set default mustard yellow colour for Sick and U-Sick
                        $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["BackColour"] = '#DEDEDE';
						  $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["FontColour"] = '#' . $row['FontColour'];
                    } else {
                        $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["BackColour"] = '#D8D8FF';
                        $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["FontColour"] = '#330066';
                    }
                } else {
                    $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["BackColour"] = '#' . $row['BackColour'];
                    $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["FontColour"] = '#' . $row['FontColour'];
                }
            } else {
                $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["BackColour"] = '#EFEFEF';
                $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["FontColour"] = '#330066';
                $row["Duration"] = 0;
            }

            if (($row["StartTime"] >= 0) && ($row['EndTime'] >= 0)) {
                $intstartHour = intval($row["StartTime"] / 3600);
                $intstartHour = strlen(trim($intstartHour)) == 1 ? "0" . $intstartHour : $intstartHour;
                $intstartMinute = intval(($row["StartTime"] % 3600) / 60);
                $intstartMinute = strlen(trim($intstartMinute)) == 1 ? "0" . $intstartMinute : $intstartMinute;
                $starttime = $row["StartTime"];
                $starttime = $intstartHour . ":" . $intstartMinute;
                $intendHour = intval($row['EndTime'] / 3600);
                $intendHour = strlen(trim($intendHour)) == 1 ? "0" . $intendHour : $intendHour;
                $intendMinute = intval(($row['EndTime'] % 3600) / 60);
                $intendMinute = strlen(trim($intendMinute)) == 1 ? "0" . $intendMinute : $intendMinute;
                $endtime = $intendHour . ":" . $intendMinute;
                $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["StartTime"] = $starttime;
                $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["EndTime"] = $endtime;
            } else {
                $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["StartTime"] = "00:00";
                $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["EndTime"] = "00:00";
            }

            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["Duration"] = $duration;
            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["edited"] = $row["isEdited"];

            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["isworking"] = $isworking;
            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["BaseCode"] = isset($row["BaseCode"]) ? $row["BaseCode"] : '';
            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["TeamID"] = $row["SchedulingTeamId"];
			 $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["schedulingTeamName"] = $row["schedulingTeamName"];
            $thisdate = datefromweek($strCurrentWeek, $strCurrentDay);
            $CellClass = SetDutyClass($thisdate, $intMaskDays, $intMaskType, $isworking);
            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["CellClass"] = $CellClass;
            if (is_null($row["active"])) {
                $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["signin"] = 0;
            } else {
                if ($row['StartTime'] == $row["SignInStartTime"] && $row['EndTime'] == $row["SignInEndTime"]) {
                    $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["signin"] = $row["active"];
                } else {
                    $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["signin"] = 2;
                }
            }

            if (is_null($row["inBuilding"])) {
                $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["inbuilding"] = 0;
            } else {
                $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["inbuilding"] = $row["inBuilding"];
            }

            // Any financial reward?   MarkedOvertime ActingGrade
            if (@$row["MarkedOvertime"] == 0 && @$row["ActingGrade"] == 0 && @$row["MarkedPTExtraDay"] == 0) {
                $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["financial"] = 0;
            } else {
                $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["financial"] = 1;
            }
            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["pdlStartTime"] = (int) $row["LeaveStartTime"];
            $arrAllocations[$schedulingPersonID][$strCurrentWeek][$strCurrentDay][$row["IsTemplate"]]["pdlEndTime"] = (int) $row["LeaveEndTime"];
        }
    } else {
        $arrAllocations = [];
    }
    if (!empty($arrAllocations)) {
        if ($isShifttoCheck == 1) {
            return MakeShiftsAllocations($intStartWeekNumber, $intEndWeekNumber, $intMaskAfterUnixDate, $intNoMask, $intMaskType, $scheduledPeople, $arrAllocations);
        } else {
            return MakeRotaAllocations($intStartWeekNumber, $intEndWeekNumber, $intMaskAfterUnixDate, $intNoMask, $intMaskType, $scheduledPeople, $arrAllocations);
        }
    } else {
        return [];
    }
}

/*
* Set font color based on team settings FAST-1789
* @param int $displayPriority data is rota or allocation
* @param int $weeklyColourChecked week color checked in scheduling team
* @param int $currentTeam check if its home team
* @param int $scheduledTeamId scheduled team
* @param string $dutyName Duty Name
*/
function getFontStyle($displayPriority, $weeklyColourChecked, $currentTeam, $scheduledTeamId, $dutyName, $data): string
{
    $fontStyle = '';
    switch ((int)$displayPriority) {
        case 2:
            if($weeklyColourChecked == 1) {
                $fontStyle = 'font-style: italic;';
                if(strtolower($dutyName) == 'leave' || strtolower($dutyName) == 'off leave') {
                    $fontStyle = 'font-style: italic; color:' . $data['LeaveFontColour'] . ';';
                }
            } else if(strtolower($dutyName) != 'leave' && strtolower($dutyName) != 'off leave') {
                $fontStyle = 'color: blueviolet;';
            }
            break;
        default:
            if($weeklyColourChecked != 1 && strtolower($dutyName) != 'leave' && strtolower($dutyName) != 'off leave') {                
                if($currentTeam != $scheduledTeamId) {
                    $fontStyle = 'color: grey;';
                } else {
                    $fontStyle = 'color: black;';
                }              
            } else if(((strtolower($dutyName) == 'leave' || strtolower($dutyName) == 'off leave')) && !empty($data['LeaveType'])) {
                $fontStyle = 'color:' . $data['LeaveFontColour'] . ';';
            }
            break;
    } 
    return $fontStyle;
}

function ReadFreelanceAllocationsArea($intDepartmentID = 0, $intAreaID, $intWeekNumber = '', $startDate, $endDate, $ScheduledPersonID = 0, $arrStaffBreaks, $userID)
{
    try {
        $pdo = OpenDBLinkA7();
        $strQuery = "exec [dbo].[usp_getAllocationsFreelancers] ?, ?, ?, ?, ?, ?";
        $stmt = $pdo->prepare($strQuery);
        $stmt->bindParam(1, $intWeekNumber, PDO::PARAM_INT);
        $stmt->bindParam(2, $intDepartmentID, PDO::PARAM_INT);
        $stmt->bindParam(3, $userID, PDO::PARAM_INT);
        $stmt->bindParam(4, $intAreaID, PDO::PARAM_INT);
        $stmt->bindParam(5, $startDate, PDO::PARAM_STR);
        $stmt->bindParam(6, $endDate, PDO::PARAM_STR);
        $stmt->execute();
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if ($ScheduledPersonID !== 0) {
            $result = array_filter($result, function ($row) use ($ScheduledPersonID) {
                return $row['ScheduledPersonID'] == $ScheduledPersonID;
            });
        }
        $arrAllocations = [];
        foreach ($result as $row) {
            $strCurrentschNumber = $row["ScheduledPersonID"];
            $strCurrentStaffNumber = $row['Staffnumber'];
            $intCurrWeekNumber = $row['Weeknumber'];
            $intDutyDate = $row['DutyDate'];
            $intDay = $row['Iday'];
            $arrAllocations['Duties'][$strCurrentschNumber]['Name'] = $row['FullName'];
            $arrAllocations['Duties'][$strCurrentschNumber]['Contract'] = '';
            $arrAllocations['Duties'][$strCurrentschNumber]['StaffNumber'] = $strCurrentStaffNumber;
            $arrAllocations['Duties'][$strCurrentschNumber]['Duties'][$intDutyDate][0]['DutyName'] = $row['Dutyname'];
            $arrAllocations['Duties'][$strCurrentschNumber]['Duties'][$intDutyDate][0]['TeamDescription'] = $row['schedulingTeamDescription'];
            $arrAllocations['Duties'][$strCurrentschNumber]['Duties'][$intDutyDate][0]['Role'] = '';
            $arrAllocations['Duties'][$strCurrentschNumber]['Duties'][$intDutyDate][0]['ChargeCode'] = '';
            $arrAllocations['Duties'][$strCurrentschNumber]['Duties'][$intDutyDate][0]['HourlyRate'] = '';
            $arrAllocations['Duties'][$strCurrentschNumber]['Duties'][$intDutyDate][0]['AreaName'] = $row['DivisionName'];
            $arrAllocations['Duties'][$strCurrentschNumber]['Duties'][$intDutyDate][0]['CostCode'] = $row['CostCode'];
            $arrAllocations['Duties'][$strCurrentschNumber]['Duties'][$intDutyDate][0]['IsAreaUnderUser'] = $row['IsAreaUnderUser'];
            if (!is_null($row["StartTime"])) {
                $strStartTime = gmdate("H:i", ($row["StartTime"] * 86400) + 1);
                $strEndTime = gmdate("H:i", ($row["EndTime"] * 86400) + 1);
                $arrAllocations['Duties'][$strCurrentschNumber]['Duties'][$intDutyDate][0]["StartTime"] = $strStartTime;
                $arrAllocations['Duties'][$strCurrentschNumber]['Duties'][$intDutyDate][0]["EndTime"] = $strEndTime;
            }
            $intDuration = $row['Duration'];
            $arrAllocations['Duties'][$strCurrentschNumber]['Duties'][$intDutyDate][0]["Duration"] = number_format((float) $intDuration / 3600, 2, '.', '');
            $intMealBreak = $row['dutyBreakTime'];
            $arrAllocations['Duties'][$strCurrentschNumber]['Duties'][$intDutyDate][0]["DurationLessMeal"] = number_format((float) ($intDuration - $intMealBreak) / 3600, 2, '.', '');
            // Work out the cost......
            if (!is_null($row['HourlyRate'])) {
                $arrAllocations['Duties'][$strCurrentschNumber]['Duties'][$intDutyDate][0]['Cost'] = $row['HourlyRate'] * number_format((float) ($intDuration - $intMealBreak) / 3600, 2, '.', '');
            }
            $arrAllocations['Duties'][$strCurrentschNumber]['Duties'][$intDutyDate][0]['DepartmentName'] = $row['AllocationDepartmentName'];
            $arrAllocations['Duties'][$strCurrentschNumber]['Duties'][$intDutyDate][0]['DepartmentID'] = $row['DepartmentID'];
            $strPersonComments = '';
            $strFullSBRef = '';
            preg_match_all("/\\[(.*?)\\]/", $row['PersonComments'], $arrPersonComments);
            if (isset($arrPersonComments[1])) {
                foreach ($arrPersonComments[1] as $strComments) {
                    $intRefPos = stripos($strComments, 'ref');
                    if ($intRefPos === false) {
                        $strReason = $strComments;
                        $strSBRef = '';
                    } else {
                        $strReason = substr($strComments, 0, $intRefPos);
                        $strSBRef = trim(substr($strComments, $intRefPos + 3));
                    }
                    $strPersonComments .= ' ' . trim($strReason);
                    $strFullSBRef .= ' ' . $strSBRef;
                }
            }

            global $intFixedDays;

            $arrAllocations['Duties'][$strCurrentschNumber]['Duties'][$intDutyDate][0]['PersonComments'] = $row['PersonComments'];
            $arrAllocations['Duties'][$strCurrentschNumber]['Duties'][$intDutyDate][0]['SmartBookRef'] = $strFullSBRef;
            if (isset($arrAllocations['Hours'][$intDutyDate][0])) {
                $arrAllocations['Hours'][$intDutyDate][0] = number_format((float) ($arrAllocations['Hours'][$intDutyDate][0] + $intDuration - $intMealBreak) / 3600, 2, '.', '');
                $arrAllocations['Hours'][$intDutyDate]["IsAreaUnderUser"] = $row["IsAreaUnderUser"];
            } else {
                $arrAllocations['Hours'][$intDutyDate][0] = number_format((float) ($intDuration - $intMealBreak) / 3600, 2, '.', '');
                $arrAllocations['Hours'][$intDutyDate]["IsAreaUnderUser"] = $row["IsAreaUnderUser"];
            }
            if (isset($arrAllocations['Count'][$intDutyDate][0])) {
                $arrAllocations['Count'][$intDutyDate][0] = $arrAllocations['Count'][$intDutyDate][0] + 1;
                $arrAllocations['Count'][$intDutyDate]["IsAreaUnderUser"] = $row["IsAreaUnderUser"];
            } else {
                $arrAllocations['Count'][$intDutyDate][0] = 1;
                $arrAllocations['Count'][$intDutyDate]["IsAreaUnderUser"] = $row["IsAreaUnderUser"];
            }
            if (isset($arrAllocations['Total'])) {
                $arrAllocations['Total'] = number_format((float) ($arrAllocations['Total'] + $intDuration - $intMealBreak) / 3600, 2, '.', '');
            } else {
                $arrAllocations['Total'] = number_format((float) ($intDuration - $intMealBreak) / 3600, 2, '.', '');
            }
            if (isset($arrAllocations['TotalCount'])) {
                $arrAllocations['TotalCount'] = $arrAllocations['TotalCount'] + 1;
            } else {
                $arrAllocations['TotalCount'] = 1;
            }
        }
        if (isset($arrAllocations)) {
            return ($arrAllocations);
        }

        $intLoopWeeks = $intStartWeekNumber;
        $intLoopEndWeek = addweeks($intEndWeek, 1);
        $intArrPos = 0;

        while ($intLoopWeeks != $intLoopEndWeek) {
            $arrWeeksToArray[$intLoopWeeks] = $intArrPos;
            $intLoopWeeks = addweeks($intLoopWeeks, 1);
            $intArrPos++;
        }
    } catch (PDOException $e) {
        logger()->critical('db error', (array) $e);
    }
}

function GetSchedulingTeamColorWeek($schTeamId=0){
    $pdo = OpenDBLinkA7();
    $strQuery = "SELECT colourWeek FROM schedulingTeams WHERE schedulingTeamId=".$schTeamId;
    $stmt = $pdo->prepare($strQuery);
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC);
} 

function AllocationsEditYearly($intStartWeek, $intEndWeek, $schedulingPersonId, $arrDepDefaults, $strUserLogin = 0, $intLeaveCaller = 0, $isShiftleader, $email = '') {
    $arrTextColours = GetShiftTextColours();
    $pNetLogin = isset($_SESSION['user']['user']) && !empty($_SESSION['user']['user']) ? $_SESSION['user']['user'] : $_COOKIE['editWeeklyUserNetLogin'];
    $pdo = OpenDBLinkA7();
    try {
        $strQuery = "exec [dbo].[usp_fetch_monthlyAllocationAndRota] :intStartWeek, :intEndWeek, :schedulingPersonId, :isShiftleader, :pNetLogin, 2";
        $stmt = $pdo->prepare($strQuery);
        $stmt->bindParam(':intStartWeek', $intStartWeek, PDO::PARAM_INT);
        $stmt->bindParam(':intEndWeek', $intEndWeek, PDO::PARAM_INT);
        $stmt->bindParam(':schedulingPersonId', $schedulingPersonId, PDO::PARAM_INT);
        $stmt->bindParam(':isShiftleader', $isShiftleader, PDO::PARAM_INT);
        $stmt->bindParam(':pNetLogin', $pNetLogin, PDO::PARAM_STR);
        $stmt->execute();
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        logger()->critical('db error', (array) $e);
    }

    if (count($result) > 0) {
        foreach ($result as $row) {
            $intBreakTime = $row['dutyBreakTime'];
            $intCurrDep = $row['SchedulingTeamId'];
            $strCurrentWeek = $row['WeekNumber'];
            $intCurrentDay = $row['DOTW'];
            $intMaskDays = $row['maskAfter'];
            $intMaskType = $row['maskType'];
            $intColourWeek = $row['colourWeek'];

            $intMaskAfterUnixDate = strtotime("+$intMaskDays Days");
            $uThisDate = strtotime(datefromweek($strCurrentWeek, $intCurrentDay));

            $strLeaveHasMealFrom = isset($row['defaultRotaStartDate']) ? date('Y-m-d', strtotime($row['defaultRotaStartDate'])) : '';

            $strDutyname = $row['DutyName'];
            if ($uThisDate > $intMaskAfterUnixDate) {
                $arrAllocations['Weeks'][$row['WeekNumber']][$row['DOTW']]['Masked'] = 1;
                $arrAllocations['Weeks'][$row['WeekNumber']][$row['DOTW']]['MaskType'] = $intMaskType;
            }

            if ($row["display_priority"] == 2) {
                $rowIsRota = 1;
                $arrAllocations['Weeks'][$strCurrentWeek]['WeekDisplayPriority'] = 2;
            } else {
                $rowIsRota = 0;
                $arrAllocations['Weeks'][$strCurrentWeek]['WeekDisplayPriority'] = 1;
            }

            if (!is_null($row['dutyBreakTime']) || !empty($row['dutyBreakTime'])) {
                $arrAllocations['Weeks'][$strCurrentWeek]['HasBreaks'] = 1;
            } else {
                $arrAllocations['Weeks'][$strCurrentWeek]['HasBreaks'] = 0;
            }

            $arrAllocations['Weeks'][$strCurrentWeek]['TotalDuration'] = (int) $row['TotalDuration'];
            $arrAllocations['Weeks'][$strCurrentWeek]['TDExBreak'] = (int) $row['TDExBreak'];
            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]['SchedulingTeamId'] = $row['SchedulingTeamId'];
            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]['SchedulingTeamName'] = $row['schedulingTeamName'];
            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]['ColourWeek'] = $row['colourWeek'];
            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]['Duty'] = $strDutyname;
            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]['DutyId'] = $row['ID'];
            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["IsRota"] = $rowIsRota;
            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["RotaLeave"] = $row['ROTA'];
            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["display_priority"] = $row["display_priority"];
            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["hiddenDays"] = $row['isHiddenDays'];
            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]['ActingFlag'] = $row['ActingFlag'];
            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]['IsAttention'] = $row['IsAttention'];
            if ((strtolower($row['DutyName']) != 'sick') && (strtolower($row['DutyName']) != 'leave')) {
                $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["AllowApplyOvertime"] = $row["allowOvertimeRequests"];
            } else {
                $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["AllowApplyOvertime"] = 0;
            }

            $duration = (int) $row["Duration"];
            $duration = number_format((float) ($row["Duration"] / 3600), 2, '.', '');
            $isworking = 1;
            if (isset($arrTextColours)) {
                $isworking = GetIsNotWorking($strDutyname, $arrTextColours);
            }

            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]['isworking'] = $isworking;
            //checking starttime is not null
            if (($row["StartTime"] > 0 || $row["EndTime"] > 0) && (isset($row['DutyName']) && strtoupper($row['DutyName']) != 'U')) {
                $starttime = gmdate("H:i", intval($row["StartTime"]) + 1);
                $endtime = gmdate("H:i", intval($row["EndTime"]) + 1);

                $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["StartTime"] = $starttime;
                $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["EndTime"] = $endtime;

                if (is_null($row["active"])) {
                    $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["SignIn"] = 0;
                } else {
                    if ($row['StartTime'] == $row["SignInStartTime"] && $row['EndTime'] == $row["SignInEndTime"]) {
                        $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["SignIn"] = $row["active"];
                    } else {
                        $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["SignIn"] = 2;
                    }
                }

                $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["SignInID"] = $row["SignInID"];
                $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["SignInDays"] = $row["signInDays"];
            }
            // Any financial reward?   MarkedOvertime ActingGrade
            if ($row["MarkedOvertime"] == 0 && $row["ActingGrade"] == 0 && $row["MarkedPTExtraDay"] == 0 && $row["MarkedCompLeave"] == 0) {
                $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["financial"] = 0;
            } else {
                $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["financial"] = 1;
            }
            // set flag for markedovertime or not
            if ($row["ManualOThours"] > 0) {
                $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["ManualOThours"] = 1;
            } else {
                $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["ManualOThours"] = 0;
            }

            if (is_null($row["inBuilding"])) {
                $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["InBuilding"] = 0;
            } else {
                $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["InBuilding"] = $row["inBuilding"];
            }

            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["Duration"] = $duration;
            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["BreakTime"] = $intBreakTime;

            if (strtotime($strLeaveHasMealFrom) < $uThisDate && stripos($strDutyname, 'leave') !== false) {
                $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]['DurationLessMeal'] = $duration + $intBreakTime;
            } else {
                $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]['DurationLessMeal'] = $duration;
            }

            $intConfirmedDays = isset($arrDepDefaults['ConfirmedDays']) ? $arrDepDefaults['ConfirmedDays'] : '';
            $thisdate = datefromweek($row['WeekNumber'], $row['DOTW']);

            if ($row["display_priority"] == 2) {
                $CellClass = SetRotaDutyClass($isworking);
            } else {
                $CellClass = SetDutyClass($thisdate, $intMaskDays, $intMaskType, $isworking);
            }

            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]['ShowRotaAsWell'] = ShowRotaAsWell($thisdate, $intConfirmedDays);
            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]['CellClass'] = $CellClass;
            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["Duration"] = $duration;
            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["BreakTime"] = $intBreakTime;
            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["DutyComments"] = $row['DutyComments'];
            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["PersonComments"] = $row['PersonComments'];
            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["pdlStartTime"] = $row['LeaveStartTime'];
            $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]["pdlEndTime"] = $row['LeaveEndTime'];
            if (!empty($row['DutyName'])) {
                $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]['BackColour'] = '#' . $row['BackColour'];
                $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]['allocateTextColour'] = '#' . $row['FontColour'];

            } else {
                $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]['BackColour'] = '#EFEFEF';
                $arrAllocations['Weeks'][$strCurrentWeek][$row['DOTW']]['allocateTextColour'] = '#000000';
            }

        }
    }

    if (!empty($arrAllocations)) {
        return MakeMonthlyRotaAllocations($intStartWeek, $intEndWeek, $schedulingPersonId, $arrAllocations, '');
    } else {
        return [];
    }              
}

function getEditYearlyMailList(int $teamId) {   
    $emails = [];

    $query = "SELECT Email
    FROM schedulingTeams 
    WHERE schedulingTeamId = :teamId
    ORDER BY 1;";

    $pdo = OpenDBLinkA7();
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':teamId', $teamId, PDO::PARAM_INT);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    foreach(explode(';', $result['Email'] ?? '') as $dataEmail) {
        $emails[] = ['InternalEmail' => $dataEmail];
    }

    $query = "SELECT InternalEmail FROM StaffDetails  WHERE NetLogin = :user";
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':user', $_SESSION['user']['user'], PDO::PARAM_INT);
    $stmt->execute();
    $emails[] = ['InternalEmail' => $stmt->fetch(PDO::FETCH_ASSOC)['InternalEmail']];
    return $emails;
}

function getStartEndDateBasedOnHomeTeam($startDate, $endDate, $schedulingPersonId) {
    $setupObj = new classUserSetup();
    $arrUsersTeamdata = json_decode($setupObj->getUserSetupByIdNetlogin($type='menu'), true);  
    $pdo = OpenDBLinkA7();
    $sql = "exec [dbo].[usp_get_ScheduleTeamHistory] ?";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(1, $schedulingPersonId, PDO::PARAM_INT);
    $stmt->execute();
    $scheduledPersonTeamHistory = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $teamDate = [];
    foreach($scheduledPersonTeamHistory as $history) {
        $schedulingTeamId = $history['TeamID'];
        if($history['HomeTeam'] != 'Y') {
            continue;
        } 
        $actualStartDate = DateTime::createFromFormat('Y-m-d', $startDate)->setTime(0, 0, 0);
        $actualEndDate = DateTime::createFromFormat('Y-m-d', $endDate)->setTime(0, 0, 0);
        $historyStartData = DateTime::createFromFormat('d-m-Y', $history['Startdate'])->setTime(0, 0, 0);
        $historyEndData = DateTime::createFromFormat('d-m-Y', $history['Enddate'])->setTime(0, 0, 0);
        if(($historyStartData >= $actualStartDate && $historyStartData <= $actualEndDate) || 
        ($historyEndData >= $actualStartDate && $historyEndData <= $actualEndDate) || 
        ($historyStartData <= $actualEndDate && $historyEndData >= $actualStartDate)) 
        {
            
        } else {
            continue;
        }
        if(($arrUsersTeamdata['Teams'][$schedulingTeamId]['Scheduler'] == 1) || ($arrUsersTeamdata['Teams'][$schedulingTeamId]['SeniorScheduler'] == 1) || ($arrUsersTeamdata['Teams'][$schedulingTeamId]['SchedulingTeamAdmin'] == 1) || ($arrUsersTeamdata['Teams'][$schedulingTeamId]['TeamLeader'] == 1)) {
            $teamDate[$schedulingTeamId]['teamId'] = $schedulingTeamId;
            $teamDate[$schedulingTeamId]['startDate'] = $startDate;
            if($historyStartData >= $actualStartDate) {
                $teamDate[$schedulingTeamId]['startDate'] = $historyStartData->format('Y-m-d');
            }
            $teamDate[$schedulingTeamId]['endDate'] = $endDate;
            if($historyEndData <= $actualEndDate) {
                $teamDate[$schedulingTeamId]['endDate'] = $historyEndData->format('Y-m-d');
            }
        }
    }
    return $teamDate;
}

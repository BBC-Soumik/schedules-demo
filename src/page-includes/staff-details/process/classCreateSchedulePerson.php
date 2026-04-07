<?php

include_once __DIR__.'/../../../function-includes/DBHelper.php';
include_once __DIR__.'/../../../function-includes/helpers.php';

class classCreateSchedulePerson
{
    /*
     * @Description : Fetch all of the accessible scheduling team for a user.
     * @access : Public
     * @global : Not Applicable
     * @param  : $intuserid
     * @return : JSON output
     */
    function getScedulingTeam($intuserid, $strtask,$pageid, $schedulepersonid)
    {
        // Open the database
        $pdo = OpenDBLinkA7();
        // Set the statement to use
        $sql = "exec [dbo].[usp_get_GetUserTeamListByUserPermission] ?,?,?,?";
        $stmt = $pdo->prepare($sql);
        // The parameters
        $stmt->bindParam(1, $intuserid, PDO::PARAM_INT);
        $stmt->bindParam(2, $strtask, PDO::PARAM_STR);
        $stmt->bindParam(3, $pageid, PDO::PARAM_INT);
		$stmt->bindParam(4, $schedulepersonid, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $resultjson = json_encode($result);
        echo $resultjson;
    }

    /*
     * @Description : To create a schedule person and add its additional teams
     * @access : Public
     * @global : Not Applicable
     * @param  : $strdisplayname, $inthomeTeamid, $strhometeamstartDate, $strhometeamendDate, $strhometeamsortCode,
    $strhometeambackcolour, $strhometeamfontcolour, $stradminNotes, $strfwaNotes, $addteamarray, $intuserid,
    $intisavailable
     * @return : JSON output
     */
    public function createSchedulePerson($strdisplayfirstname, $strdisplaylastname, $strdisplayname, $inthomeTeamid, $strhometeamstartDate, $strhometeamendDate, $strhometeamsortCode, $strhometeambackcolour, $strhometeamfontcolour, $stradminNotes, $strfwaNotes, $useractiontype, $intScheduledPersonID, $addteamarray, $intuserid, $defaultBgColour,$additionalleave)
    {
		$addteamarray = is_array(json_decode($addteamarray)) ? $addteamarray: '[]';
        // Open the database
        $pdo = OpenDBLinkA7();
        // Set the statement to use
		$sql = "exec [dbo].[usp_CreateUpdate_SchedulePerson] ?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?";
        $stmt = $pdo->prepare($sql);
        // The parameters
        $stmt->bindParam(1, $strdisplayname, PDO::PARAM_STR);
        $stmt->bindParam(2, $inthomeTeamid, PDO::PARAM_INT);
        $stmt->bindParam(3, $strhometeamstartDate, PDO::PARAM_STR);
        $stmt->bindParam(4, $strhometeamendDate, PDO::PARAM_STR);
        $stmt->bindParam(5, $strhometeamsortCode, PDO::PARAM_STR);
        $stmt->bindParam(6, $strhometeambackcolour, PDO::PARAM_STR);
        $stmt->bindParam(7, $strhometeamfontcolour, PDO::PARAM_STR);
        $stmt->bindParam(8, $stradminNotes, PDO::PARAM_STR);
        $stmt->bindParam(9, $strfwaNotes, PDO::PARAM_STR);
        $stmt->bindParam(10, $useractiontype, PDO::PARAM_STR);
        $stmt->bindParam(11, $intScheduledPersonID, PDO::PARAM_INT);
        $stmt->bindParam(12, $addteamarray, PDO::PARAM_STR);
        $stmt->bindParam(13, $intuserid, PDO::PARAM_INT);
        $stmt->bindParam(14, $strdisplayfirstname, PDO::PARAM_STR);
        $stmt->bindParam(15, $strdisplaylastname, PDO::PARAM_STR);
        $stmt->bindParam(16, $defaultBgColour, PDO::PARAM_INT);
		$stmt->bindParam(17, $additionalleave, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return json_encode($result);
    }

    /*
     * @access : Public
     * @global : Not Applicable
     * @param  : $searchForeName,$searchNetLogin,$searchSurName,$searchStaffNumber
     * @return : JSON output
     * @Description : Fetch all of the Staff details config (TeamPay) for a user.
     */
    public function getStaffDetailsConfig($searchForeName, $searchNetLogin, $searchSurName, $searchStaffNumber)
    {
        $returString = '';
        // Open the database
        $pdo = OpenDBLinkA7();
        // Set the statement to use
        $sql = "exec [dbo].[usp_GET_ScheduledPeopleStaffDetails] ?,?,?,?,?";
        $stmt = $pdo->prepare($sql);
        // The parameters
        $stmt->bindParam(1, $searchStaffNumber, PDO::PARAM_STR);
        $stmt->bindParam(2, $searchForeName, PDO::PARAM_STR);
        $stmt->bindParam(3, $searchSurName, PDO::PARAM_STR);
        $stmt->bindParam(4, $searchNetLogin, PDO::PARAM_STR);
        $stmt->bindParam(5, $returString, PDO::PARAM_STR);
        $stmt->execute();
        $staffDetailsresult = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return json_encode($staffDetailsresult);
    }

    /*
     * @access : Public
     * @global : Not Applicable
     * @param  : $searchForeName,$searchNetLogin,$searchSurName,$searchStaffNumber
     * @return : JSON output
     * @Description : insert,update,select the staff details.
     */
    public function attachStaffDetailsConfig($secheduledPersonId, $staffId, $actionType, $status, $returString, $userID)
    {
        // Open the database
        $pdo = OpenDBLinkA7();
        // Set the statement to use
        $sql = "exec [dbo].[usp_insup_StaffLinkAddUser] ?,?,?,?,?,?";
        $stmt = $pdo->prepare($sql);
        // The parameters
        $stmt->bindParam(1, $secheduledPersonId, PDO::PARAM_INT);
        $stmt->bindParam(2, $actionType, PDO::PARAM_STR);
        $stmt->bindParam(3, $staffId, PDO::PARAM_INT);
        $stmt->bindParam(4, $userID, PDO::PARAM_INT);
        $stmt->bindParam(5, $status, PDO::PARAM_STR);
        $stmt->bindParam(6, $returString, PDO::PARAM_STR);
        $stmt->execute();
        $staffConfigResult = $stmt->fetch(PDO::FETCH_ASSOC);
        return json_encode($staffConfigResult);
    }

    public function getSchedulepersondetails($intschedulepersonid)
    {
        // Open the database
        $pdo = OpenDBLinkA7();
        // Set the statement to use
        $sql = "exec [dbo].[usp_get_ScheduledPersonTeams] ?";
        $stmt = $pdo->prepare($sql);
        // The parameters
        $stmt->bindParam(1, $intschedulepersonid, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return json_encode($result);
    }

    public function validateAddHomeTeamsStartDate($schedulepersonid)
    {
        // Open the database
        $pdo = OpenDBLinkA7();
        // Set the statement to use
        $sql = "select TOP(1) FORMAT(convert(datetime,min(StartDate),105),'dd-MM-yyyy') StartDateHomeTeamFirst
                    from [dbo].[ScheduledPersonTeam_LINK] where ScheduledPersonID = ? and IsHomeTeam = 1 and scheduledType = 1";
        $stmt = $pdo->prepare($sql);
        // The parameters
        $stmt->bindParam(1, $schedulepersonid, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * validate additional team duration exists in current or past home teams.
     * @param $schedulepersonid ScheduledPersonId
     * @return array
     */
    public function validateAddTeamBetweenAnyExistingHomeTeamsDuration($schedulepersonid)
    {
        // Open the database
        $pdo = OpenDBLinkA7();
        // Set the statement to use
        $sql = "select TeamId,
                        FORMAT(convert(datetime,StartDate,105),'dd-MM-yyyy') StartDateHomeTeam,
                        FORMAT(convert(datetime,EndDate,105),'dd-MM-yyyy') EndDateHomeTeam
                from [dbo].[ScheduledPersonTeam_LINK]
                where ScheduledPersonID = $schedulepersonid and scheduledType = 1 and IsHomeTeam = 1";
        $stmt = $pdo->prepare($sql);
        // The parameters
        $stmt->bindParam(1, $schedulepersonid, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * validate additional team enddate if allocations exists
     * @param  $ddlteamsid AdditionalTeamId
     * @param $schedulepersonid ScheduledPersonId
     * @param $addteamenddate Additional Team EndDate
     * @return array
     */
    public function validateAddTeamsEndDate($ddlteamsid, $schedulepersonid, $addteamenddate, $addteamstartdate)
    {
        $resultresponse = false;
        $pdo = OpenDBLinkA7();
        try {
            $addteamenddate = date("Y-d-m", strtotime($addteamenddate));
            if ($addteamenddate != '9999-01-01') {

                $sql = "SELECT COUNT(ID) AS AllocateCount, MAX(WeekNumber) AS MaxWeekNumber
                    FROM Allocations
					WHERE SchedulingTeamId = :ddlteamsid1
                    AND SchedulingPersonID = :schedulepersonid
					AND DutyDate  >  CONVERT(DATETIME,:addteamenddate,105)
					AND DutyName NOT IN ('Leave','OFF Leave', 'U')
					and ISNULL(DutyTeamID,0) in (0,:ddlteamsid)";
				$stmt = $pdo->prepare($sql);

				$stmt->bindParam(':ddlteamsid1', $ddlteamsid, PDO::PARAM_INT);
				$stmt->bindParam(':ddlteamsid', $ddlteamsid, PDO::PARAM_INT);
				$stmt->bindParam(':schedulepersonid', $schedulepersonid, PDO::PARAM_INT);
				$stmt->bindParam(':addteamenddate', $addteamenddate, PDO::PARAM_STR);
				if ($addteamenddate != '9999-01-01') {
					$stmt->bindParam(':addteamstartdate', $addteamstartdate, PDO::PARAM_STR);
				}
				$stmt->execute();
				$resultresponse = $stmt->fetch(PDO::FETCH_ASSOC);
            }
            
            if (!empty($resultresponse)) {
                return $resultresponse;
            }
        } catch (Exception $e) {
            logger()->critical('DB Error', (array) $e);
        }
    }

    public function changeDisplayName($schedulepersonid, $newName)
    {
        // Open the database
        $pdo = OpenDBLinkA7();
        // Set the statement to use
        $sql = "UPDATE [dbo].[ScheduledPeople] set DisplayName = ? where ScheduledPersonID = ?";
        $stmt = $pdo->prepare($sql);
        // The parameters
        $stmt->bindParam(1, $newName, PDO::PARAM_STR);
        $stmt->bindParam(2, $schedulepersonid, PDO::PARAM_INT);
        $stmt->execute();
    }
    /*
     * @access : Public
     * @global : Not Applicable
     * @param  : $schedulepersonid
     * @return : boolen
     * @Description : check person type.
     */

    public function checkScheduledType($schedulepersonid)
    {
        // Open the database
        $pdo = OpenDBLinkA7();
        // Set the statement to use
        $sql = "select TOP(1) scheduledType from [dbo].[ScheduledPersonTeam_LINK]
         where ScheduledPersonID = ? and isnull(EndDate,'9999-01-01') >= getdate() and scheduledType= 1 ";
        $stmt = $pdo->prepare($sql);
        // The parameters
        $stmt->bindParam(1, $schedulepersonid, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        if (empty($result)) {
            return 0;
        }
        return 1;

    }

    public function validateAddTeamBetweenAnyExistingAdditioanlTeam($schedulepersonid, $teamid, $addteamstartdate, $addteamenddate)
    {
        // Open the database

        $pdo = OpenDBLinkA7();
        $addteamstartdate = date("Y-d-m", strtotime($addteamstartdate));
        $sql = "exec [dbo].[usp_get_ScheduledpersonOldDateAdditionalTeam] ?,?";
        $stmt = $pdo->prepare($sql);
        // The parameters
        $stmt->bindParam(1, $teamid, PDO::PARAM_INT);
        $stmt->bindParam(2, $schedulepersonid, PDO::PARAM_INT);
        $stmt->execute();
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $result;
    }
}

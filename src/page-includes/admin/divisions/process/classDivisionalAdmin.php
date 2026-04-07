<?php
include_once __DIR__ . '/../../../users/userstab/process/classTeamStaff.php';
include_once $_SERVER['DOCUMENT_ROOT'] . '/function-includes/DBHelper.php';
include_once $_SERVER['DOCUMENT_ROOT'] . '/function-includes/genericfunctions.php';
include_once $_SERVER['DOCUMENT_ROOT'] . '/function-includes/DB_Functions.php';
@session_start();

class ClassDivisionalAdmin
{
    public function __construct()
    {
        $this->userID = isset($_SESSION['user']['UserID']) && ($_SESSION['user']['UserID'] != '') ? $_SESSION['user']['UserID'] :  $_COOKIE['editWeeklyUserId'];
        $this->userName = $_SESSION['user']["FullName"];
        $this->moduleName = 'DivisionalAdmin';
        $this->systemAdmin = isset($_SESSION['user']['SysAdmin']) ? $_SESSION['user']['SysAdmin'] :'0';
        $this->cureentaDate = date("d-m-Y");
    }

    /*
    * @Description : Fetch all of the accessible scheduling team for a user.
	* @access : Public
	* @global : Not Applicable
	* @param  : $intuserid
	* @return : JSON output
    */
    function getDivisionsList($divisionid = 0)
    {
        // Open the database
        $pdo = OpenDBLinkA7();
        // Set the statement to use
        $sql = "exec [dbo].[usp_GET_Divisionrecord] ?";
        $stmt = $pdo->prepare($sql);
        // The parameters
        $stmt->bindParam(1, $divisionid, PDO::PARAM_INT);
        $stmt->execute();
        if ($divisionid == 0) {
            $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
        }
        return json_encode($result);
    }

    function getLoginList($netLogin = '')
    {
        try {
            $pdo = OpenDBLinkA7();
            $sql = "exec [dbo].[usp_get_usersByNetlogin] ?";
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(1, $netLogin, PDO::PARAM_STR);
            $stmt->execute();
            $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
          
            if (is_array($result) && count($result) > 0) {
                return json_encode($result);
            }

        } catch (PDOException $e) {
            echo $e->getMessage();
        }
    }

    function getUserDetail($user_id)
    {
        try {
            $pdo = OpenDBLinkA7();
            $sql = "exec [dbo].[usp_get_StaffDetailByUserId] ?";
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(1, $user_id, PDO::PARAM_STR);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
           
            if (is_array($result) && count($result) > 0) {
                return json_encode($result);
            }

        } catch (PDOException $e) {
            echo $e->getMessage();
        }

        
    }

    function getDivisonalMapList($division_id) {

        try {
            $pdo = OpenDBLinkA7();

            $sql = "exec [dbo].[usp_get_DivisionalUserMapList] ?";
         
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(1, $division_id, PDO::PARAM_INT);
            $stmt->execute();
            $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
           
            if (is_array($result) && count($result) > 0) {
                $resultjson = json_encode($result);
                return $resultjson;
            }

        } catch (PDOException $e) {
            echo $e->getMessage();
        }
    }

    function getDivisionalAdditionalRoleMapList($division_id) {

        try {
            $pdo = OpenDBLinkA7();

            $sql = "exec [dbo].[usp_get_DivisionalUserAdditionalRoleList] ?";
         
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(1, $division_id, PDO::PARAM_INT);
            $stmt->execute();
            $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
           
            if (is_array($result) && count($result) > 0) {
                $resultjson = json_encode($result);
                return $resultjson;
            }

        } catch (PDOException $e) {
            echo $e->getMessage();
        }
    }

    function mapAddionalUser($user_id, $division_id, $role_id, $role_name) {

        try {
            $divisionalAdminId = 0;
            $pdo = OpenDBLinkA7();
            $sql = "INSERT INTO DivisonalAdmin (UserId, DivisionId, IsActive, CreatedBy, CreatedDate, ModifiedBy, ModifiedDate, RoleId) VALUES ('".$user_id."', '".$division_id."', 1, '".$this->userID."', '', '".$this->userID."', '','" . $role_id . "')";
            $stmt = $pdo->prepare($sql);
            if($stmt->execute()){
                $strQueryLastId = "SELECT TOP 1 DivisionalAdminId FROM DivisonalAdmin (NOLOCK) ORDER BY DivisionalAdminId DESC";
                $stmtLastId = $pdo->prepare($strQueryLastId);
                $stmtLastId->execute();
                $resLastId = $stmtLastId->fetch(PDO::FETCH_ASSOC);
                $divisionalAdminId = $resLastId['DivisionalAdminId'];
                $this->updateHistory($divisionalAdminId);
            }
            
            if($role_name == "Area Viewer") {
                $this->updateSchedulingTeamViewerRole($user_id, $division_id, $role_id);
            }            
        } catch (PDOException $e) {
            echo $e->getMessage();
        }
    }

    /*
    * @Description : Remove Diviosnal Admin Mapping
	* @access : Public
	* @global : Not Applicable
	* @param  : $divisionId
    * @param  : $userId
	* @return : none
    */
    function unmapAddionalUser($divisionId, $userId) {
        try {
            $pdo = OpenDBLinkA7();
            $sql = "SELECT * 
            FROM DivisonalAdmin DA 
            JOIN REF_Roles rr on rr.RoleID = DA.RoleId
            WHERE DA.DivisionId = ? AND DA.UserId = ? AND rr.RoleName = 'Area Viewer'";
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(1, $divisionId, PDO::PARAM_INT);
            $stmt->bindParam(2, $userId, PDO::PARAM_INT);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            $sql = "DELETE from DivisonalAdmin WHERE DivisionId = ? AND UserId = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(1, $divisionId, PDO::PARAM_INT);
            $stmt->bindParam(2, $userId, PDO::PARAM_INT);
            $stmt->execute();
            
            if(!empty($result)) {
                $this->updateSchedulingTeamViewerRole($userId, $divisionId, 0);
            }  
        } catch (PDOException $e) {
            echo $e->getMessage();
        }
    }
    /*
    * @Description : check the divisionname is exist or not
	* @access : Public
	* @global : Not Applicable
	* @param  : $divisionid,$divisionname
	* @return : array
    */
    function checkUserMapping($user_id, $division_id) {

        try {
            $pdo = OpenDBLinkA7();
            $sql = "SELECT TOP 1 * FROM DivisonalAdmin where UserId = ? and DivisionId = ? AND IsActive = 1 ";
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(1, $user_id, PDO::PARAM_INT);
            $stmt->bindParam(2, $division_id, PDO::PARAM_INT);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
			return !empty($result) ? $result : [];
        } catch (PDOException $e) {
            echo $e->getMessage();
        }
    }

    /*
    * @Description : check the divisionname is exist or not
	* @access : Public
	* @global : Not Applicable
	* @param  : $divisionid,$divisionname
	* @return : string return and boolean
    */
    function checkDivisionNameValidation($divisionid, $divisionname)
    {

        try {
            // Open the database
            $pdo = OpenDBLinkA7();
            $sql = "SELECT 1 FROM Divisions where DivisionName = ? and DivisionID <> ?";
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(1, $divisionname, PDO::PARAM_STR);
            $stmt->bindParam(2, $divisionid, PDO::PARAM_INT);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            if (is_array($result) && count($result) > 0) {
                return 'This Area Name Already Exists, Please Try with Other Area Name';
            } else {

                return 'true';
            }
        } catch (PDOException $e) {
            echo $e->getMessage();
        }
    }

    /*
     * @Description : update division map history
     * @access : Public
     * @global : Not Applicable
     * @param  : $divisionalMapId
     * @return : null
     */
    function updateHistory($att_id) {

        $histry_text = 'Updated by '.$this->userName.' on '.$this->cureentaDate;

        $this->moduleName = 'DivisionalAdmin';

        try {
            // Open the database
            $pdo = OpenDBLinkA7();
            $sql = "SELECT id FROM HistoryTypes where HistoryType = ? ";
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(1, $this->moduleName, PDO::PARAM_STR);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            if (is_array($result) && count($result) > 0 && isset($result['id'])) {
                $sql = "INSERT INTO History (HistoryType, UserID, History, datetime, AttributeID) VALUES ('".$result['id']."', '".$this->userID."', '".$histry_text."', GETDATE(), '".$att_id."')";
                $stmt = $pdo->prepare($sql);
                $stmt->execute();
            }

        } catch (PDOException $e) {
            echo $e->getMessage();
        }    
    }


    function getDivisionsListIdByNetUserRole($strUser, $isDivisionalAdmin, $systemAdmin, $getName = false) {
        $pdo = OpenDBLinkA7();
        $nameQuery = $getName ? ', DivisionName' : '';
        if ($systemAdmin == '1') {
            // Query for system admin
            $strQuery = "SELECT DivisionID " . $nameQuery . "
                         FROM Divisions";
        } elseif ($isDivisionalAdmin == '1') {
            // Query for divisional admin
            $strQuery = "SELECT DivisionID " . $nameQuery . "
                         FROM Divisions DIV 
                         WHERE EXISTS (
                             SELECT 1 
                             FROM DivisonalAdmin DA 
                             JOIN REF_Roles rr on rr.RoleID = DA.RoleId
                             WHERE DA.DivisionID = DIV.DivisionID                              
                             AND DA.UserID = (SELECT UserID FROM Users WHERE NetLogin = ?)
                             AND rr.RoleName = 'Area Admin'
                         )";
        } else {
            // Query for other users (not admin)
            $strQuery = "SELECT DivisionID " . $nameQuery . "
                         FROM Divisions";
        }
    
        $stmt = $pdo->prepare($strQuery);
        
        if ($systemAdmin != '1') {
            $stmt->bindParam(1, $strUser, PDO::PARAM_STR);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    function getDivisionsListBasedOnAreaReportRole() {
        $pdo = OpenDBLinkA7();
        if ($this->systemAdmin  == '1') {
            // Query for system admin
            $strQuery = "SELECT DivisionID, DivisionName 
                         FROM Divisions ORDER BY DivisionName";
        } else {
            // Query for divisional admin
            $strQuery = "SELECT DivisionID , DivisionName
                         FROM Divisions DIV 
                         WHERE EXISTS (
                             SELECT 1 
                             FROM DivisonalAdmin DA 
                             JOIN REF_Roles rr on rr.RoleID = DA.RoleId
                             WHERE DA.DivisionID = DIV.DivisionID 
                             AND DA.UserID = ?
                             AND rr.RoleName = 'Area Reports' 
                         ) ORDER BY DIV.DivisionName";
        } 
    
        $stmt = $pdo->prepare($strQuery);
        
        if ($this->systemAdmin != '1') {
            $stmt->bindParam(1, $this->userID, PDO::PARAM_STR);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    function getUsersWithAreaViewerRole($divisionId) {
        $pdo = OpenDBLinkA7();
       
        // Query for divisional admin
        $strQuery = "SELECT DA.* FROM DivisonalAdmin DA 
            JOIN REF_Roles rr on rr.RoleID = DA.RoleId
            AND DA.DivisionID = ?
            AND rr.RoleName = 'Area Viewer' ";         
    
        $stmt = $pdo->prepare($strQuery);
        $stmt->bindParam(1, $divisionId, PDO::PARAM_STR);        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    function changeAreaAdminRole($divisionAdminId, $roleId, $userId, $divisionId) {
        try {
            $pdo = OpenDBLinkA7();
            $sql = "UPDATE DivisonalAdmin SET RoleId=:roleId WHERE DivisionalAdminId=:divisionAdminId";            
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(':roleId', $roleId, PDO::PARAM_INT);
            $stmt->bindParam(':divisionAdminId', $divisionAdminId, PDO::PARAM_INT);
            $stmt->execute();
            $this->updateHistory($divisionAdminId);
            $this->updateSchedulingTeamViewerRole($userId, $divisionId, $roleId);
        } catch (PDOException $e) {
            echo $e->getMessage();
        }
    }

    function updateSchedulingTeamViewerRole($userId, $divisionId, $roleId, $teamId = null) {
        $pdo = OpenDBLinkA7();       
        $loggedInUser = $this->userID;
        $query = 'SELECT [schedulingTeamId]
        ,[divisionId]
        FROM [schedulingTeamDivision_Link] WHERE isActive = 1 AND divisionId=:divisionId';
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':divisionId', $divisionId, PDO::PARAM_INT);
        $stmt->execute();
        $teamsBelongingToDivision = $stmt->fetchAll(PDO::FETCH_ASSOC);        
        $userDetails = json_decode($this->getUserDetail($userId), true);
        $userTeamDetails = GetStaffOtionsByTeam($userDetails['NetLogin']);
        $roleDatas = json_decode(getRoleLists('all'), true);
        $areaViewerRole = null;
        foreach($roleDatas as $roleData) {
            if($roleData['RoleName'] == 'Area Viewer') {
                $areaViewerRole = $roleData['RoleID'];
            }
        }
        if($roleId == $areaViewerRole) {                     
            foreach($teamsBelongingToDivision as $teamDivision) {
                $canAddRole = true;
                if(isset($userTeamDetails[$teamDivision['schedulingTeamId']])
                && 
                ($userTeamDetails[$teamDivision['schedulingTeamId']]['isTeamAdmin'] == 1
                ||
                $userTeamDetails[$teamDivision['schedulingTeamId']]['isSchedulingTeamViewer'] == 1
                ||
                $userTeamDetails[$teamDivision['schedulingTeamId']]['isSeniorScheduler'] == 1
                ||
                $userTeamDetails[$teamDivision['schedulingTeamId']]['isScheduler'] == 1)
                ) {
                    $canAddRole = false;
                }

                if($teamId !== null && $teamDivision['schedulingTeamId'] !== $teamId ) {
                    continue;
                }

                if($canAddRole) {
                    $teamStaff = new classTeamStaff();
                    $teamStaff->setUsersPermissions($teamDivision['schedulingTeamId'], $userId, 6, 1, 'rolepermission', $userDetails['StaffID']);
                    $teamLinks = $this->getExistingTeams($userId, $teamDivision['schedulingTeamId']);
                    if(!empty($teamLinks['teamLinks'])) {
                        $strQuery = "
                        set dateformat ymd
                        UPDATE ScheduledPersonTeam_LINK SET EndDate = '9999-01-01 00:00:00.000' WHERE TeamID=:teamId AND ScheduledPersonID = :scheduledPersonID AND (EndDate > GETDATE() OR EndDate IS NULL)";
                        $stmt = $pdo->prepare($strQuery);
                        $stmt->bindParam(':teamId', $teamDivision['teamLinks']['TeamID'], PDO::PARAM_INT);
                        $stmt->bindParam(':scheduledPersonID', $teamDivision['teamLinks']['ScheduledPersonID'], PDO::PARAM_INT);                
                       $stmt->execute();
                    } else {
                        $strQuery = "
                        set dateformat ymd
                        INSERT INTO ScheduledPersonTeam_LINK ([ScheduledPersonID]
                        ,[TeamID]
                        ,[IsHomeTeam]
                        ,[SortCode]
                        ,[CreatedBy]
                        ,[CreatedDate]
                        ,[StartDate]
                        ,[EndDate]
                        ,[LastUpdatedBy]
                        ,[LastUpdatedDate]
                        ,[BackgroundColour]
                        ,[fontcolour]
                        ,[IsActive]
                        ,[IsAvailable]
                        ,[isDefault]
                        ,[scheduledType]
                        ,[rota]
                        ,[IsDefaultBGColour]
                        ,[isWhosIn])
                        VALUES (
                        :scheduledPersonID
                        ,:teamId
                        ,0
                        ,null
                        ,:createdBy
                        ,GETDATE()
                        ,:startDate
                        ,:endDate
                        ,:lastUpdatedBy
                        ,GETDATE()
                        ,null
                        ,null
                        ,1
                        ,0
                        ,0
                        ,0
                        ,null
                        ,0
                        ,0
                        )";
                        $stmt = $pdo->prepare($strQuery);
                        $startDate = date("Y-m-d") . ' 00:00:00.000';
                        $endDate = '9999-01-01 00:00:00.000';
                        $stmt->bindParam(':teamId', $teamDivision['schedulingTeamId'], PDO::PARAM_INT);
                        $stmt->bindParam(':scheduledPersonID', GetScheduledPersonIdbyUserId($userId), PDO::PARAM_INT);                
                        $stmt->bindParam(':createdBy', $loggedInUser, PDO::PARAM_INT);
                        $stmt->bindParam(':startDate', $startDate, PDO::PARAM_STR);
                        $stmt->bindParam(':endDate', $endDate, PDO::PARAM_STR);
                        $stmt->bindParam(':lastUpdatedBy', $loggedInUser, PDO::PARAM_INT);
                        $stmt->execute();
                    }              
                }
            }
        }  else {         
            foreach($teamsBelongingToDivision as $teamDivision) {
                $canRemoveRole = false;
                if(isset($userTeamDetails[$teamDivision['schedulingTeamId']])
                &&
                $userTeamDetails[$teamDivision['schedulingTeamId']]['isSchedulingTeamViewer'] == 1                
                ) {
                    $canRemoveRole = true;
                }
                if($teamId !== null && $teamDivision['schedulingTeamId'] !== $teamId ) {
                    continue;
                }
                if($canRemoveRole) {
                    $endDate = date('Y-m-d',(strtotime ( '-1 day' , strtotime ( date("Y-m-d") ) ) )) . ' 00:00:00.000';
                    $strQuery = "
                    set dateformat ymd
                    UPDATE ScheduledPersonTeam_LINK SET EndDate = :endDate, IsActive = 0 WHERE TeamID=:teamId AND ScheduledPersonID = :scheduledPersonID AND (EndDate > GETDATE() OR EndDate IS NULL)";
                    $stmt = $pdo->prepare($strQuery);
                    $stmt->bindParam(':teamId', $teamDivision['schedulingTeamId'], PDO::PARAM_INT);
                    $stmt->bindParam(':scheduledPersonID', GetScheduledPersonIdbyUserId($userId), PDO::PARAM_INT); 
                    $stmt->bindParam(':endDate', $endDate, PDO::PARAM_STR);               
                    $stmt->execute();

                    $strQuery = "
                    set dateformat ymd
                    UPDATE UserTeamRole_LINK SET EndDate = :endDate WHERE TeamID=:teamId AND UserID = :userId AND RoleID = 6 AND (EndDate > GETDATE() OR EndDate IS NULL)";
                    $stmt = $pdo->prepare($strQuery);
                    $stmt->bindParam(':teamId', $teamDivision['schedulingTeamId'], PDO::PARAM_INT);
                    $stmt->bindParam(':userId', $userId, PDO::PARAM_INT); 
                    $stmt->bindParam(':endDate', $endDate, PDO::PARAM_STR);                
                    $stmt->execute();
                }
            }
        }    
    }

    function getExistingTeams($userId, $teamId) {
        $pdo = OpenDBLinkA7();
        $strQuery = "select * from ScheduledPeople (nolock)
            WHERE (UserId = :userId)";
        $stmt = $pdo->prepare($strQuery);
        $stmt->bindParam(':userId', $userId, PDO::PARAM_INT);
        $stmt->execute();
        $scheduledPersonDetails = $stmt->fetchAll(PDO::FETCH_ASSOC)[0];
        
        $query = 'SELECT * FROM ScheduledPersonTeam_LINK WHERE TeamID=:teamId AND ScheduledPersonID = :scheduledPersonID AND (EndDate > GETDATE() OR EndDate IS NULL)';
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':teamId', $teamId, PDO::PARAM_INT);
        $stmt->bindParam(':scheduledPersonID', $scheduledPersonDetails['ScheduledPersonID'], PDO::PARAM_INT);
        $stmt->execute();
        return ['teamLinks' => $stmt->fetchAll(PDO::FETCH_ASSOC)[0] ?? [], 'scheduledPersonDetails' => $scheduledPersonDetails];
    }

    function changeAreaReportRole($divisionAdminId, $roleId, $userId, $divisionId, $action) {
        try {
            $loggedInUser = $this->userID;
            $pdo = OpenDBLinkA7();
            if($action == 'enable') {
                $sql = "
                set dateformat ymd
                INSERT INTO DivisonalAdmin (UserId, DivisionId, IsActive, CreatedBy, CreatedDate, ModifiedBy, ModifiedDate, RoleId) VALUES 
                (:userId, :divisionId, 1, :createdBy, GETDATE(), :updatedby, GETDATE(), :roleId)";                
                $stmt = $pdo->prepare($sql);
                $stmt->bindParam(':roleId', $roleId, PDO::PARAM_INT);
                $stmt->bindParam(':userId', $userId, PDO::PARAM_INT);
                $stmt->bindParam(':divisionId', $divisionId, PDO::PARAM_INT);
                $stmt->bindParam(':createdBy', $loggedInUser, PDO::PARAM_INT);
                $stmt->bindParam(':updatedby', $loggedInUser, PDO::PARAM_INT);
                
            } else {
                $sql = "DELETE from DivisonalAdmin WHERE UserId = :userId AND RoleId = :roleId  AND DivisionId = :divisionId ";
                $stmt = $pdo->prepare($sql);
                $stmt->bindParam(':userId', $userId, PDO::PARAM_INT);
                $stmt->bindParam(':roleId', $roleId, PDO::PARAM_INT);
                $stmt->bindParam(':divisionId', $divisionId, PDO::PARAM_INT);
            }
            $stmt->execute();
            $this->updateHistory($divisionAdminId);
        } catch (PDOException $e) {
            echo $e->getMessage();
        }
    }
}

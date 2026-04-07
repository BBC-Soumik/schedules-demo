<?php
/*
 * Created on Tue Nov 09 2021
 *
 * Author: Cagri S. Kirbiyik
 * Name: Class PublishWeekService 
 * Description: Publishes or unpublishes week
 *
 * Copyright (c) 2021 BBC
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start(); 
}

require_once __DIR__ . "/../../../../function-includes/DBHelper.php";
require_once __DIR__ . "/../../../../function-includes/helpers.php";

use Carbon\Carbon;
use Illuminate\Contracts\Queue\Queue;
use Symfony\Component\HttpFoundation\Request;

class PublishWeekService
{

     /**
     * @var \PDO
     */
    protected $pdo;

     /**
     * @var Request
     */
    protected $request;

    protected $error;

    public function __construct(Request $request)
    {
        $this->request = $request;
        $this->pdo = OpenDBLinkA7();

    }


    /**
     * gets a publish record of the week for scheduling team
     *
     * @return array|bool
     */
    public function getPubslishRecord()
    {
        $request = $this->request;

        $query = "SELECT * FROM Allocations_published_weeks as a
        inner join users u (NOLOCK) on u.UserID = a.UpdatedBy
        Where WeekNumber = :startWeek
        And SchedulingTeamID = :teamId
        ";

        try {
            $stmt = $this->pdo->prepare($query);
         
            $stmt->bindValue(':startWeek', $request->get('startWeek'), PDO::PARAM_STR);
            $stmt->bindValue(':teamId', $request->get('teamId'), PDO::PARAM_INT);
            $stmt->execute();
            return  $stmt->fetch(PDO::FETCH_ASSOC);
        }catch(Exception $e){
            logger()->critical('DB Error', (array) $e);
        }

        return false;
    }

    /**
     * inserts a publish record for a week and scheduling team
     *
     * @return bool
     */
    public function addPublishRecord($isPublished=0)
    {
        $request = $this->request;

        try {
            $query = "SELECT COUNT(*) as numRows FROM Allocations_published_weeks WHERE WeekNumber = :weekNumber AND SchedulingTeamID = :teamId";
            $stmt = $this->pdo->prepare($query);
            $stmt->bindValue(':weekNumber', $request->get('getWeekNumber'), PDO::PARAM_STR);
            $stmt->bindValue(':teamId', $request->get('teamId'), PDO::PARAM_INT);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            if(!empty($result) && ($result['numRows'] > 0)){
                $isPublished = 1;
                return $this->updateAllocationsWeekRecord($isPublished);
            } else {
                $query = "INSERT INTO dbo.Allocations_published_weeks
                (WeekNumber, SchedulingTeamID, UpdatedBy, UpdatedDate, IsPublished)
                values
                (:weekNumber, :teamId, :userId, :updateDate, 0)
                ";
                $date = new Carbon();

                $stmt = $this->pdo->prepare($query);
             
                $stmt->bindValue(':weekNumber', $request->get('getWeekNumber'), PDO::PARAM_STR);
                $stmt->bindValue(':teamId', $request->get('teamId'), PDO::PARAM_INT);
                $stmt->bindValue(':userId', $request->get('userId'), PDO::PARAM_INT);
                $stmt->bindValue(':updateDate', $date->format('Y-m-d G:i:s'), PDO::PARAM_INT);
                if($stmt->execute()){
                     return true;
                } else {
                     return false;
                }
            }
        }catch(Exception $e){
            logger()->critical('DB Error', (array) $e);
        }

        return false;
    }


    /**
     * Removes the publish record
     *
     * @return void
     */
    public function removePublishRecord()
    {
        $request = $this->request;

        $query = "DELETE FROM dbo.Allocations_published_weeks
        WHERE WeekNumber = :weekNumber and SchedulingTeamID = :teamId
        ";

        try {
            $date = new Carbon();

            $stmt = $this->pdo->prepare($query);
         
            $stmt->bindValue(':weekNumber', $request->get('getWeekNumber'), PDO::PARAM_STR);
            $stmt->bindValue(':teamId', $request->get('teamId'), PDO::PARAM_INT);
            $stmt->execute();
            
            return true;
        }catch(Exception $e){
            logger()->critical('DB Error', (array) $e);
        }

        return false;
    }


    /**
     * updates allocation records as published or not
     *
     * @return void
     */
    public function update()
    {
        $request = $this->request;
        $sessUserNetLogin = isset($_SESSION['user']['user']) && !empty($_SESSION['user']['user']) ?  $_SESSION['user']['user'] : $_COOKIE['editWeeklyUserNetLogin'];

        try {
            //update allocations table
            $query = "exec [dbo].[usp_mod_PublishAllocations] ?,?,?,?,?";

            $stmt = $this->pdo->prepare($query);
         
            $adhocDuties = $request->get('adhocDuties') ? 1 : 0;
            
            $stmt->bindValue(1, $request->get('weekNumber'), PDO::PARAM_STR);
            $stmt->bindValue(2, $request->get('teamId'), PDO::PARAM_INT);
            $stmt->bindValue(3, $request->get('send'), PDO::PARAM_INT);
            $stmt->bindValue(4, $adhocDuties, PDO::PARAM_INT);
            $stmt->bindValue(5, $sessUserNetLogin, PDO::PARAM_STR);
            $stmt->execute();

            if($request->get('send') == 1){
                //insert record
                if($this->getPubslishRecord() === false){
                    $isPublished=1;
                }
            }else{
                $this->removePublishRecord();
            }
            return true;
        }catch(Exception $e){
            logger()->critical('DB Error', (array) $e);
            $this->error = $e->getMessage();
        }

        return false;
    }

    public function getError()
    {
        return $this->error;
    }

    /**
     * Update Allocation Week Record
     *
     * @return void
     */
    public function updateAllocationsWeekRecord($isPublished)
    {
        $request = $this->request;
        try {
            $query = "UPDATE dbo.Allocations_published_weeks SET IsPublished=:isPublished WHERE WeekNumber = :weekNumber AND SchedulingTeamID = :teamId";
            $stmt = $this->pdo->prepare($query);
            $stmt->bindValue(':weekNumber', $request->get('getWeekNumber'), PDO::PARAM_STR);
            $stmt->bindValue(':teamId', $request->get('teamId'), PDO::PARAM_INT);
            $stmt->bindValue(':isPublished', $isPublished, PDO::PARAM_INT);
            if($stmt->execute()){
                return true;
            } else {
                return false;
            }
        }catch(Exception $e){
            logger()->critical('DB Error', (array) $e);
        }

        return false;
    }

    /**
     * gets a publish record of the week for scheduling team
     *
     * @return array|bool
     */
    public function getPubslishRecordUserName()
    {
        $request = $this->request;

        $query = "SELECT ( CASE
                       WHEN ( sp.displayname IS NULL ) THEN
                         CASE
                           WHEN ( ISNULL( sd.preferredforename,'') = '' ) THEN (
                           sd.forename + ' ' + sd.surname )
                           ELSE ( sd.preferredforename + ' ' + sd.surname )
                         END
                       ELSE sp.displayname
                     END )                                     AS DisplayName,AP.UpdatedDate
                FROM ScheduledPeople (NOLOCK) SP
                INNER JOIN USERS (NOLOCK) us ON us.userid = sp.userid
                INNER JOIN Allocations_published_weeks (NOLOCK) AP ON ap.UpdatedBy = us.UserID
                left join StaffDetails (NOLOCK) SD on sp.StaffDetailsID = sd.StaffID 
                  WHERE AP.WeekNumber = :startWeek
                  AND AP.SchedulingTeamID = :teamId
        ";

        try {
            $stmt = $this->pdo->prepare($query);
         
            $stmt->bindValue(':startWeek', $request->get('startWeek'), PDO::PARAM_STR);
            $stmt->bindValue(':teamId', $request->get('teamId'), PDO::PARAM_INT);
            $stmt->execute();
            return  $stmt->fetch(PDO::FETCH_ASSOC);
        }catch(Exception $e){
            logger()->critical('DB Error', (array) $e);
        }

        return false;
    }

    /**
     * gets a publish record of the week for scheduling team for daily screen
     *
     * @return array|bool
     */
    public function getPubslishRecordDaily()
    {
        $request = $this->request;

        $query = "SELECT IsPublished FROM Allocations_published_weeks as a
        inner join users u (NOLOCK) on u.UserID = a.UpdatedBy
        Where WeekNumber = :startWeek
        And SchedulingTeamID = :teamId
        ";

        try {
            $stmt = $this->pdo->prepare($query);
         
            $stmt->bindValue(':startWeek', $request->get('startWeek'), PDO::PARAM_STR);
            $stmt->bindValue(':teamId', $request->get('teamId'), PDO::PARAM_INT);
            $stmt->execute();
            $result =  $stmt->fetch(PDO::FETCH_ASSOC);
            if(!empty($result) && isset($result['IsPublished'])){
              return $result['IsPublished'];
            } else {
              return 0;
            }
        }catch(Exception $e){
            logger()->critical('DB Error', (array) $e);
        }

        return false;
    }
 }
 
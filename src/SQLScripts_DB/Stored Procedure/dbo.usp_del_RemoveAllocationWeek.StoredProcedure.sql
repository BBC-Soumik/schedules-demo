USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_del_RemoveAllocationWeek]    Script Date: 04/11/2022 22:50:07 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE OR ALTER      PROCEDURE  [dbo].[usp_del_RemoveAllocationWeek]

	-- Add the parameters for the stored procedure here
@schedulingteamid  INT,
@WeekNumber        INT,
@pNetLogin         VARCHAR(30)

AS
BEGIN	

		SET NOCOUNT ON;
		
		DECLARE @status          VARCHAR(50)
		DECLARE @returnstring    VARCHAR(200)
		DECLARE @CurrentWeek     INT
		DECLARE @NextWeek        INT		
		DECLARE @vStartDate      DATE
		DECLARE @vEndDate        DATE
		DECLARE @vuserID         INT
		DECLARE @AddlTeamID      INT
	    DECLARE @StartDate       VARCHAR(22)
	    DECLARE @EndDate         VARCHAR(22)
		DECLARE @return_value    INT
		DECLARE @EditAllocationStatus TABLE (ErrorMsg VARCHAR(1000), SPStatus INT)
		DECLARE @vErrorMsg VARCHAR(1000)
        DECLARE @vSPStatus INT
	
	    SELECT @vuserID = UserID
		  FROM [dbo].[Users]
		 WHERE NetLogin = @pNetLogin		
		
		SELECT @CurrentWeek = MIN(ixYearWeek), 
		       @NextWeek = MAX(ixYearWeek)
          FROM TimeDimension TD
         WHERE TD.dDateTime in ( CAST(GETDATE() AS DATE) , CAST(DATEADD(WEEK,1,getdate()) AS DATE) )

            SELECT @vStartDate = Min(ddatetime),
				   @vEndDate = Max(ddatetime)
			  FROM TimeDimension
			 WHERE ixyearweek = @WeekNumber	
        
		IF ( @vStartDate IS NULL )
		 BEGIN
				SET @status = 'error'
				SET @returnstring = 'Week Number Entered is not correct!'
				SELECT @status strstatus , @returnstring strreturnstring;
				RETURN 0
		 END


		IF ( @CurrentWeek > @WeekNumber )
			BEGIN
				SET @status = 'error'
				SET @returnstring = 'You cannot delete a Week that occured before the Current Week ('
				  +SUBSTRING(CAST(@CurrentWeek AS VARCHAR), 5, 6)+'/'+ SUBSTRING(CAST(@CurrentWeek AS VARCHAR), 1, 4)+') !'
				SELECT @status strstatus , @returnstring strreturnstring;
				RETURN 0
			END
			
		IF ( @CurrentWeek = @WeekNumber or @NextWeek = @WeekNumber )
			BEGIN
				SET @status = 'error'
				SET @returnstring = 'You cannot delete the Current Week or Immediate next week!'
				SELECT @status strstatus , @returnstring strreturnstring;
				RETURN 0
			END				

		IF NOT  EXISTS (SELECT TOP 1 WeekNumber 
		             FROM dbo.Allocations_published_weeks 
		            WHERE WeekNumber = @WeekNumber 
					  and SchedulingTeamId = @schedulingteamid  )
		BEGIN
				SET @status = 'error'
				SET @returnstring = 'Week Number ['
				 +SUBSTRING(CAST(@WeekNumber AS VARCHAR), 5, 6)+'/'
				 + SUBSTRING(CAST(@WeekNumber AS VARCHAR), 1, 4)+'] has not been created yet.'
				SELECT @status strstatus , @returnstring strreturnstring;
				RETURN 0
		END
		
		IF EXISTS (SELECT TOP 1 WeekNumber 
		             FROM dbo.Allocations_published_weeks 
		            WHERE WeekNumber = @WeekNumber 
					  and SchedulingTeamId = @schedulingteamid 
					  AND isnull(ispublished,0) <> 0   )
		BEGIN
				SET @status = 'error'
				SET @returnstring = 'You cannot delete a week that has been published. You must delete the published allocations before deleting the week from Allocate.'
				SELECT @status strstatus , @returnstring strreturnstring;
				RETURN 0
		END

		 BEGIN TRANSACTION
			BEGIN TRY

			-- delete the jobs
			DELETE FROM  Allocations_jobs 
			where  WeekNumber = @WeekNumber and SchedulingTeamId = @schedulingteamid
			
			DELETE FROM  Allocations_jobs 
			where  AllocationID IN (Select ID From Allocations where WeekNumber = @WeekNumber and SchedulingTeamId = @schedulingteamid)

            DELETE FROM History where AttributeID in 
			(select ID from Allocations where WeekNumber = @WeekNumber and SchedulingTeamId = @schedulingteamid )		
			
			-- delete the sickness record
			DELETE FROM  AllocationSickness 
			where AllocationID IN (Select ID From Allocations where WeekNumber = @WeekNumber and SchedulingTeamId = @schedulingteamid)
			
			-- INSERT INTO Removed Allocation Table
			
			INSERT INTO Allocations_Removed
				   (AllocateInstanceID
				   ,DepartmentID
				   ,AllocationID
				   ,StaffNumber
				   ,DutyName
				   ,Duration
				   ,WeekNumber
				   ,iDay
				   ,StartTime
				   ,EndTime
				   ,ActingGrade
				   ,SortCode
				   ,LeaveID
				   ,ManualERR
				   ,DutyComments
				   ,BaseCode
				   ,BackColour
				   ,FontColour
				   ,PersonComments
				   ,AdhocDuty
				   ,MarkedOvertime
				   ,MarkedPTExtraDay
				   ,MarkedCompLeave
				   ,MarkedSickness
				   ,ManualOTAmount
				   ,ManualOTExcBreaksAmount
				   ,UnAllocated
				   ,ID
				   ,SchedulingTeamId
				   ,SchedulingPersonID
				   ,DutyDate
				   ,StartDate
				   ,EndDate
				   ,isPublished
				   ,IsHomeTeam
				   ,MarkWiad
				   ,MarkActual
				   ,aftermidnight
				   ,isAttention
				   ,isRequest
				   ,dutyProgramId
				   ,dutyBreakTime
				   ,dutyColorId
				   ,MannualOThours
				   ,isEdited
				   ,MasterDutyId
				   ,isActive
				   ,isActiveDuty
				   ,isEditable
				   ,OrigAllocationID
				   ,MarkWTD
				   ,WTDComments
				   ,isCompareEdited
				   ,DutyTeamID
				   ,PlannedDuration
				   ,MarkOverTwelve
				   ,OverTwelveHrs
				   ,IsOverseasOverTwelve
				   ,IsUnderElevenBreak
				   ,CalculatedUnderElevenHrs
				   ,IsUnderElevenBreakOverride
				   ,OverrideUnderElevenHrs
				   ,UnderElevenComment
				   ,CreatedBy
				   ,CreatedDate
				   ,UpdatedBy
				   ,UpdatedDate)
			SELECT AllocateInstanceID
				   ,DepartmentID
				   ,AllocationID
				   ,StaffNumber
				   ,DutyName
				   ,Duration
				   ,WeekNumber
				   ,iDay
				   ,StartTime
				   ,EndTime
				   ,ActingGrade
				   ,SortCode
				   ,LeaveID
				   ,ManualERR
				   ,DutyComments
				   ,BaseCode
				   ,BackColour
				   ,FontColour
				   ,PersonComments
				   ,AdhocDuty
				   ,MarkedOvertime
				   ,MarkedPTExtraDay
				   ,MarkedCompLeave
				   ,MarkedSickness
				   ,ManualOTAmount
				   ,ManualOTExcBreaksAmount
				   ,UnAllocated
				   ,ID
				   ,SchedulingTeamId
				   ,SchedulingPersonID
				   ,DutyDate
				   ,StartDate
				   ,EndDate
				   ,isPublished
				   ,IsHomeTeam
				   ,MarkWiad
				   ,MarkActual
				   ,aftermidnight
				   ,isAttention
				   ,isRequest
				   ,dutyProgramId
				   ,dutyBreakTime
				   ,dutyColorId
				   ,MannualOThours
				   ,isEdited
				   ,MasterDutyId
				   ,isActive
				   ,isActiveDuty
				   ,isEditable
				   ,OrigAllocationID
				   ,MarkWTD
				   ,WTDComments
				   ,isCompareEdited
				   ,DutyTeamID
				   ,PlannedDuration
				   ,MarkOverTwelve
				   ,OverTwelveHrs
				   ,IsOverseasOverTwelve
				   ,IsUnderElevenBreak
				   ,CalculatedUnderElevenHrs
				   ,IsUnderElevenBreakOverride
				   ,OverrideUnderElevenHrs
				   ,UnderElevenComment
				   ,@vuserID
				   ,getutcdate()
				   ,@vuserID
				   ,getutcdate()
			FROM Allocations where WeekNumber = @WeekNumber and SchedulingTeamId = @schedulingteamid			
			
			-- delete the allocations
			
			IF ( @@ROWCOUNT > 0  )
			 BEGIN
				DELETE  FROM Allocations where WeekNumber = @WeekNumber and SchedulingTeamId = @schedulingteamid
				
				DELETE  FROM dbo.Allocations_published_weeks WHERE WeekNumber = @WeekNumber and SchedulingTeamId = @schedulingteamid		
				
				SELECT Top 1 @AddlTeamID = SchedulingTeamId
				  FROM Allocations
				 WHERE WeekNumber = @WeekNumber 
				   and DutyTeamID = @schedulingteamid

                IF ( @AddlTeamID > 0 )
				 BEGIN
					 UPDATE Allocations
						SET DutyName      = 'U' , Duration   = 0,
							StartTime     = NULL , EndTime    = NULL ,
							DutyComments  = NULL , BackColour = NULL ,
							FontColour    = NULL , AdhocDuty  = 0 ,
							StartDate     = NULL , EndDate    = NULL ,
							dutyProgramId = NULL , dutyBreakTime = 0 ,
							dutyColorId   = NULL , MasterDutyId  = 0 ,
							DutyTeamID = NULL, aftermidnight = 0,
							isAttention = 0, isRequest = 0,
							UpdatedBy = @vuserID, UpdatedDate = getutcdate()
					  WHERE WeekNumber = @WeekNumber 
						AND DutyTeamID = @schedulingteamid

					  SELECT @StartDate = FORMAT(MIN( ddatetime ), 'yyyy-MM-dd') ,
                             @EndDate = FORMAT(MAX( ddatetime ),'yyyy-MM-dd')
                        FROM TimeDimension
                       WHERE ixYearWeek = @WeekNumber

					   INSERT INTO @EditAllocationStatus
                       EXEC usp_CreateWTDBreach @startDate, @EndDate,@AddlTeamID, @pNetLogin

					  SELECT @vErrorMsg = ErrorMsg,
							 @vSPStatus = SpStatus
						FROM @EditAllocationStatus
						
					   IF ( ISNULL(@vSPStatus,1) <> 1 )
					    BEGIN
						  THROW 51000, 'Update WTD failed..', 1;
						END

			      END	
			 END
					
			UPDATE AD
			SET    AD.isweekcreated = 0
			FROM   adhoc_duty AD,
				   (SELECT Min(ddatetime) StartDate,
						   Max(ddatetime) EndDate
					FROM   TimeDimension
					WHERE  ixyearweek = @WeekNumber ) TD
			WHERE  AD.startdate <= TD.enddate
				   AND AD.enddate >= TD.startdate
				   AND ad.schedulingteamid = @schedulingteamid
				   AND AD.isweekcreated = 1

			BEGIN

			   delete @EditAllocationStatus

               INSERT INTO @EditAllocationStatus
               EXEC  usp_CreateWTDBreach @vStartDate, 
		                         @vEndDate,
								 @schedulingteamid, 
								 @pNetLogin 
								 
				select  @vErrorMsg = ErrorMsg , @vSPStatus=SPStatus 
				  from @EditAllocationStatus

				IF ( ISNULL(@vSPStatus,1) <> 1 )
				BEGIN
					THROW 51000, 'Update WTD failed..', 1;
				END

			END
			
			END TRY
			BEGIN CATCH
			ROLLBACK TRANSACTION
					SET @status = 'error'
						SET @returnstring = CASE WHEN ISNULL(@vSPStatus,1) <> 1 
						                         THEN 'Unsucessfull to delete this week due to WTD breach check failure'
												 ELSE 'Unsucessfull to delete this week'
												 END
						SELECT @status strstatus , @returnstring strreturnstring;
						RETURN 0
			
			END CATCH
		COMMIT TRANSACTION
		
		SET @status = 'success'
		SET @returnstring = SUBSTRING(CAST(@WeekNumber AS VARCHAR), 5, 6)+'/'
				            + SUBSTRING(CAST(@WeekNumber AS VARCHAR), 1, 4)+' week removed successfully.'		

		SELECT @status strstatus , @returnstring strreturnstring
END
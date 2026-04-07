USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_CopyDuty]    Script Date: 16/10/2024 15:44:27 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE OR ALTER               PROCEDURE [dbo].[usp_CopyDuty]
@CopyDutyID         INT, 
@FromDate           VARCHAR(30),
@ToDate             VARCHAR(30),
@TeamID             INT,
@SchduledPersonID   INT,
@pNetLogin          VARCHAR(30)
AS
BEGIN

   SET NOCOUNT ON;

   SET DATEFORMAT YMD;
   
   DECLARE   @vname                VARCHAR(50),
			 @vuserID              INT,
			 @PrevEndTime          INT,
			 @NextStartTime        INT,
			 @Message              VARCHAR(500),
			 @IsFreelancer         BIT = 0,
			 @return_value         INT;     

   DECLARE   @FromIDay             INT,
			 @FromIsHomeTeam       INT,
			 @FromMarkWIAD         INT,
			 @FromMarkActual       INT,
			 @FromDutyName	       VARCHAR(100),
			 @FromDutyDate         DATE,
			 @FromStarttime        INT,
			 @FromEndTime          INT,
			 @FromWeekNumber       INT;
     
   DECLARE   @ToIDay			   INT,
			 @ToIsHomeTeam         INT,
			 @ToMarkWIAD           INT,
			 @ToMarkActual	       INT,
			 @ToDutyTeamID         INT,
			 @ToDutyName		   VARCHAR(100),
			 @ToDutyDate           DATE,
			 @ToSPID               INT,
			 @ToDuration           INT,
			 @ToMarkedOvertime     INT,
			 @ToStarttime          INT,
			 @ToEndtime            INT,
			 @ToIsFreelancer       INT = 0, 
			 @ToLeaveStartTime     INT,
			 @ToLeaveEndTime       INT,
			 @ToLeaveID            INT,
			 @ToDisplayName        VARCHAR(50),
			 @ToID                 INT,
			 @ToWeekNumber         INT;
								   
   DECLARE @TempAllocation	TABLE (AllocationID INT, NewAllocationID INT );
   DECLARE @TempAllocationJobs	TABLE (AllocationID INT, JobID INT );

   DECLARE  @TempHistory	TABLE (HistoryID INT,
							       AttributeID INT,
								   HistorySubType VARCHAR(10),
								   HistoryType INT,
								   UserID INT,
								   History NVARCHAR(MAX),
								   CreateDateTime datetime,
								   ActionType VARCHAR(2),
								   NewAttID INT );

   DECLARE @TempAllocations TABLE( ID INT,
                                    SwapID INT,
									DutyName NVARCHAR(100), 
									Duration FLOAT, 
									StartTime FLOAT, 
									EndTime FLOAT,
									DutyComments VARCHAR(MAX), 
									BackColour BIGINT, 
									FontColour BIGINT, 
									AdhocDuty BIT,
									StartDate DATETIME, 
									EndDate DATETIME, 
									dutyProgramId INT, 
									dutyProgramId2 INT, 
									dutyProgramId3 INT, 
									dutyProgramId4 INT, 
									dutyProgramId5 INT, 
									dutyProgramId6 INT, 
									dutyBreakTime INT,
									dutyColorId INT, 
									MasterDutyId INT,  
									MarkWIAD INT, 
									MarkActual INT,
									IsHomeTeam INT, 
									SchedulingPersonID INT, 
									SchedulingTeamId INT,
									DutyTeamID INT, 
									weeknumber INT, 
									iday INT, 
									DutyDate DATE,
									aftermidnight INT, 
									isAttention BIT, 
									isRequest BIT,
									MarkOverTwelve SMALLINT, 
									MarkedOvertime BIT,
									isEdited INT,									
									DisplayName	NVARCHAR(100),
									AllocationID INT,
									OverTwelveHrs INT,
									IsOverseasOverTwelve BIT,
									iseditable BIT,
									MarkedSickness BIT,
									LeaveID INT,
									LeaveStartTime INT,
									LeaveEndTime INT,
									IsNeedCovering INT,
									IsOverrideOver12 INT)


				DECLARE @TempAllocationsJobs TABLE(
									AllocateInstanceID int ,
									DepartmentID int ,
									AllocationID int ,
									AllocateJobID int ,
									StaffNumber nvarchar(10) ,
									WeekNumber int ,
									iDay smallint ,
									Programme varchar(60) ,
									Contact nvarchar(50) ,
									Location nvarchar(max) ,
									JobName nvarchar(100) ,
									StartTime int ,
									EndTime int ,
									JobBackColour varchar(12) ,
									JobFontColour varchar(12) ,
									Comments varchar(max) ,
									MasterJobID int ,
									AdhocDuty bit ,
									UnAllocated bit ,
									schedulingTeamId int ,
									SchedulingPersonID int ,
									isActive bit ,
									Edited bit ,
									isEdited bit ,
									isPublished bit ,
									ProgrammeId int ,
									Job_Info varchar(1000) ,
									aftermidnight bit ,
									JobDefaultColour varchar(12) 
				                   ) 

						   
      SELECT  @vname =  CASE WHEN (sp.DisplayName IS NULL) 
	                         THEN CASE WHEN (sd.PreferredForename IS NULL or sd.PreferredForename = '')
                                       THEN (sd.Forename + ' ' + sd.Surname) 
									   ELSE (sd.PreferredForename + ' ' + sd.Surname)    END
                             ELSE sp.DisplayName END 
	    FROM StaffDetails sd (nolock)
		LEFT JOIN ScheduledPeople sp (nolock) on sp.StaffDetailsID = sd.StaffID
	   WHERE sd.NetLogin=@pNetLogin

   SELECT @vuserID = UserID
     from [dbo].[Users] (nolock)
	where NetLogin = @pNetLogin

    BEGIN TRY
      BEGIN TRAN
	    IF ( ISNULL(@SchduledPersonID,0) = 0 )
	     BEGIN
			INSERT INTO Allocations
				  ( AllocationID, WeekNumber, iday, Dutydate,
					DutyName, Duration, StartTime, EndTime,
				    DutyComments, BackColour, FontColour, AdhocDuty,
					StartDate, EndDate, dutyProgramId, 
					dutyProgramId2, 
					dutyProgramId3, 
					dutyProgramId4, 
					dutyProgramId5, 
					dutyProgramId6, 
					dutyBreakTime,
					dutyColorId, MasterDutyId , SchedulingTeamId,
					SchedulingPersonID,
					unallocated, isactive, iseditable, isactiveduty,
					aftermidnight, isAttention, isRequest, isEdited,
					CreatedBy, CreatedDate, UpdatedBy, UpdatedDate,
					OrigAllocationID,IsNeedCovering, IsOverrideOver12
				  )
			SELECT  AP.AllocationID, AP.WeekNumber, TD.ixDayInWeek, TD.dDateTime,
					DutyName, Duration, 
					StartTime, EndTime,
				    DutyComments, BackColour, FontColour, 0,
					cast(  CASE
						WHEN al.starttime IS NOT NULL THEN Concat(
						Format (td.dDateTime, 'yyyy-MM-dd'),
										' ', (
										RIGHT(
										'0' + Cast(Cast( case when al.StartTime >= 86400 then ( al.StartTime - 86400) else al.StartTime end AS INT)
										/ 3600
										AS VARCHAR )
										, 2)
										+
										':'
										+ RIGHT('0' +
										Cast((Cast( case when al.StartTime >= 86400 then ( al.StartTime - 86400) else al.StartTime end AS INT) / 60
										) % 60
										AS VARCHAR), 2)
											+ ':'
											+ RIGHT('0' +
										Cast(Cast( case when al.StartTime >= 86400 then ( al.StartTime - 86400) else al.StartTime end AS INT) % 60
										AS
										VARCHAR ), 2)
											+ '.000' ))
						ELSE DutyDate
						END     as datetime)              AS StartDate,
						cast(CASE
						WHEN al.endtime IS NOT NULL THEN Concat(Format (CASE
												WHEN
											( case when al.EndTime >= 86400 then (al.EndTime - 86400) else al.EndTime end ) 
											<  ( case when al.StartTime >= 86400 then ( al.StartTime - 86400) else al.StartTime end ) THEN
												DATEADD(DAY,1, td.dDateTime)
												ELSE td.dDateTime
												END, 'yyyy-MM-dd'), ' '
										, (
										RIGHT('0' + Cast(Cast( case when al.EndTime >= 86400 then (al.EndTime - 86400) else al.EndTime end AS
										INT) /
										3600 AS VARCHAR ), 2)
										+ ':'
										+ RIGHT('0' + Cast((Cast( case when al.EndTime >= 86400 then (al.EndTime - 86400) else al.EndTime end
										AS INT)
										/ 60) % 60 AS VARCHAR), 2)
										+ ':'
										+ RIGHT('0' + Cast(Cast( case when al.EndTime >= 86400 then (al.EndTime - 86400) else al.EndTime end
										AS INT)
										% 60 AS VARCHAR ), 2)
										+ '.000' ))
						ELSE AL.DutyDate
						END    as datetime)               AS EndDate,
					dutyProgramId, 
					dutyProgramId2, 
					dutyProgramId3, 
					dutyProgramId4, 
					dutyProgramId5, 
					dutyProgramId6, 
					dutyBreakTime,
					dutyColorId, MasterDutyId , @TeamID,
					@SchduledPersonID,
					1, 1, 1, 1, aftermidnight, 0, 0,
					0,
					@vuserID, getutcdate(),
					@vuserID, getutcdate(),
					@CopyDutyID,
					IsNeedCovering,
					IsOverrideOver12
				FROM Allocations AL
				INNER JOIN Allocations_published_weeks AP ON 1 = 1
				INNER JOIN TimeDimension TD ON 1 = 1 
				WHERE AP.SchedulingTeamID = @TeamID
				AND AP.WeekNumber = TD.ixYearWeek
				AND TD.dDateTime BETWEEN CONVERT(DATETIME,@FromDate,101) and CONVERT(DATETIME,@ToDate,101) 
				AND AL.ID = @CopyDutyID

                INSERT INTO @TempAllocation(AllocationID)
				SELECT AL.ID 
				  FROM Allocations AL 
				 INNER JOIN Allocations_published_weeks AP ON AP.AllocationID = AL.AllocationID 
								                        AND AL.WeekNumber = AP.WeekNumber
					                                    AND AL.SchedulingTeamId = AP.SchedulingTeamID
				INNER JOIN TimeDimension TD ON AL.WeekNumber = TD.ixYearWeek 
								            AND AL.iDay = TD.ixDayInWeek
				WHERE AP.SchedulingTeamID = @TeamID
					AND AP.WeekNumber = TD.ixYearWeek
					AND TD.dDateTime BETWEEN CONVERT(DATETIME,@FromDate,101) and CONVERT(DATETIME,@ToDate,101)
					AND AL.OrigAllocationID = @CopyDutyID 


				INSERT INTO Allocations_Jobs
						( AllocateInstanceID,
						DepartmentID,
						AllocationID,
						AllocateJobID,
						StaffNumber,
						WeekNumber,
						iDay,
						Programme,
						Contact,
						Location,
						JobName,
						StartTime,
						EndTime,
						JobBackColour,
						JobFontColour,
						Comments,
						MasterJobID,
						AdhocDuty,
						UnAllocated,
						schedulingTeamId,
						SchedulingPersonID,
						isActive,
						Edited,
						isEdited,
						isPublished,
						ProgrammeId,
						Job_Info,
						aftermidnight,
						JobDefaultColour)
					SELECT AJ.AllocateInstanceID,
						AJ.DepartmentID,
						AL.AllocationID,
						AJ.AllocateJobID,
						AJ.StaffNumber,
						AJ.WeekNumber,
						AJ.iDay,
						AJ.Programme,
						AJ.Contact,
						AJ.Location,
						AJ.JobName,
						AJ.StartTime,
						AJ.EndTime,
						AJ.JobBackColour,
						AJ.JobFontColour,
						AJ.Comments,
						AJ.MasterJobID,
						AJ.AdhocDuty,
						AJ.UnAllocated,
						AJ.schedulingTeamId,
						AJ.SchedulingPersonID,
						AJ.isActive,
						AJ.Edited,
						AJ.isEdited,
						AJ.isPublished,
						AJ.ProgrammeId,
						AJ.Job_Info,
						AJ.aftermidnight,
						AJ.JobDefaultColour
					FROM Allocations_jobs AJ
					INNER JOIN @TempAllocations AL ON 1= 1
					WHERE AJ.AllocationID = @CopyDutyID

          INSERT INTO history
                (
                  historytype,
                  attributeid,
                  datetime,
                  userid,
                  history,
				  HistorySubType
                )   
          SELECT ht.id AS historytype,
               al.id AS attributeid,
               getdate(),
               @vuserID,
               'Duty copied '
               + ' On ' + FORMAT(Getdate(),'dd/MM/yyyy') + ' '
               + FORMAT(Getdate(),'HH:mm')
               + ' By ' + @vname 
			   + CASE WHEN ISNULL(AL.SchedulingPersonID,0) = 0 THEN ' in unallocated section'
			          WHEN AL.SchedulingPersonID > 0 
					  THEN ' assigned to '+sp.DisplayName
					  ELSE '' END
			   + '. Duty: ' + dutyname 		   
			   +'.',			   
			   CASE WHEN ISNULL(AL.SchedulingPersonID,0) = 0 THEN 'DH'
					ELSE 'CH' END
          FROM   Allocations AL
          INNER JOIN @TempAllocation TAL ON TAL.AllocationID = AL.ID
		  LEFT JOIN ScheduledPeople SP on SP.ScheduledPersonID = al.SchedulingPersonID,
               (SELECT id
              FROM   HistoryTypes
              WHERE  historytype = 'AllocationDuty') HT


        INSERT INTO history
              (
                    historytype,
                    attributeid,
                    datetime,
                    userid,
                    history
              )
        SELECT ht.id AS historytype,
               aj.id AS attributeid,
               getdate(),
               @vuserID,
               'New Job created by '+@vname+' On '+ FORMAT(Getdate(),'dd/MM/yyyy HH:mm') +'.'
        FROM   allocations_jobs aj
        INNER JOIN @TempAllocations al ON al.AllocationID=aj.allocationid,
               ( SELECT id
                 FROM   historytypes
                WHERE  historytype='AllocationJobs') ht


	  END
	 ELSE
	  BEGIN

			INSERT INTO @TempAllocations ( ID,
						SwapID,
						DutyName, 
						Duration, 
						StartTime, 
						EndTime,
						DutyComments, 
						BackColour, 
						FontColour, 
						AdhocDuty,
						StartDate, 
						EndDate, 
						dutyProgramId, 
						dutyProgramId2, 
						dutyProgramId3, 
						dutyProgramId4, 
						dutyProgramId5, 
						dutyProgramId6, 
						dutyBreakTime,
						dutyColorId, 
						MasterDutyId,  
						MarkWIAD, 
						MarkActual,
						IsHomeTeam, 
						SchedulingPersonID, 
						SchedulingTeamId,
						DutyTeamID, 
						weeknumber, 
						iday, 
						DutyDate,
						aftermidnight, 
						isAttention, 
						isRequest,
						MarkOverTwelve, 
						MarkedOvertime,
						isEdited,
						DisplayName,
						AllocationID,
						OverTwelveHrs, 
						IsOverseasOverTwelve,
						LeaveStartTime,
						LeaveEndTime,
						LeaveID,
						IsNeedCovering,
						IsOverrideOver12)
				 SELECT AL.ID,
				        0 as SwapID,
				        al.DutyName, al.Duration, al.StartTime, al.EndTime,
				        AL.DutyComments, AL.BackColour, al.FontColour, al.AdhocDuty,
						al.StartDate, al.EndDate, al.dutyProgramId, 
						al.dutyProgramId2, 
						al.dutyProgramId3, 
						al.dutyProgramId4, 
						al.dutyProgramId5, 
						al.dutyProgramId6,
						al.dutyBreakTime,
						al.dutyColorId, al.MasterDutyId, al.MarkWIAD, al.MarkActual,
						al.IsHomeTeam, al.SchedulingPersonID, al.SchedulingTeamId,
						al.DutyTeamID, al.weeknumber, al.iday, al.DutyDate,
						al.aftermidnight, al.isAttention, al.isRequest,
						al.MarkOverTwelve, al.MarkedOvertime,
						al.isEdited  AS isEdited,					
					    ( CASE
						   WHEN ( sp.displayname IS NULL ) THEN
							 CASE
							   WHEN ( ISNULL( sd.preferredforename,'') = '' ) THEN (
							   sd.forename + ' ' + sd.surname )
							   ELSE ( sd.preferredforename + ' ' + sd.surname )
							 END
						   ELSE sp.displayname
						 END )                                     AS DisplayName,
						AL.AllocationID,
						AL.OverTwelveHrs, 
						AL.IsOverseasOverTwelve,
						AL.LeaveStartTime,
						AL.LeaveEndTime,
						AL.LeaveID,
						AL.IsNeedCovering,
						AL.IsOverrideOver12
				   FROM Allocations AL (nolock)
			      INNER JOIN ScheduledPeople AS sp (nolock) ON AL.schedulingpersonid  = sp.scheduledpersonid
			       LEFT JOIN StaffDetails sd (nolock) ON sd.staffid = sp.staffdetailsid
				  WHERE AL.ID = @CopyDutyID

				INSERT INTO @TempAllocationsJobs
						( AllocateInstanceID,
						DepartmentID,
						AllocationID,
						AllocateJobID,
						StaffNumber,
						WeekNumber,
						iDay,
						Programme,
						Contact,
						Location,
						JobName,
						StartTime,
						EndTime,
						JobBackColour,
						JobFontColour,
						Comments,
						MasterJobID,
						AdhocDuty,
						UnAllocated,
						schedulingTeamId,
						SchedulingPersonID,
						isActive,
						Edited,
						isEdited,
						isPublished,
						ProgrammeId,
						Job_Info,
						aftermidnight,
						JobDefaultColour)
					SELECT AJ.AllocateInstanceID,
						AJ.DepartmentID,
						AJ.AllocationID,
						AJ.AllocateJobID,
						AJ.StaffNumber,
						AJ.WeekNumber,
						AJ.iDay,
						AJ.Programme,
						AJ.Contact,
						AJ.Location,
						AJ.JobName,
						AJ.StartTime,
						AJ.EndTime,
						AJ.JobBackColour,
						AJ.JobFontColour,
						AJ.Comments,
						AJ.MasterJobID,
						AJ.AdhocDuty,
						AJ.UnAllocated,
						AJ.schedulingTeamId,
						AJ.SchedulingPersonID,
						AJ.isActive,
						AJ.Edited,
						AJ.isEdited,
						AJ.isPublished,
						AJ.ProgrammeId,
						AJ.Job_Info,
						AJ.aftermidnight,
						AJ.JobDefaultColour
					FROM Allocations_jobs AJ
					WHERE AJ.AllocationID = @CopyDutyID

			INSERT INTO @TempAllocations ( ID,
						SwapID,
						DutyName, 
						Duration, 
						StartTime, 
						EndTime,
						DutyComments, 
						BackColour, 
						FontColour, 
						AdhocDuty,
						StartDate, 
						EndDate, 
						dutyProgramId, 
						dutyProgramId2, 
						dutyProgramId3, 
						dutyProgramId4, 
						dutyProgramId5, 
						dutyProgramId6, 
						dutyBreakTime,
						dutyColorId, 
						MasterDutyId,  
						MarkWIAD, 
						MarkActual,
						IsHomeTeam, 
						SchedulingPersonID, 
						SchedulingTeamId,
						DutyTeamID, 
						weeknumber, 
						iday, 
						DutyDate,
						aftermidnight, 
						isAttention, 
						isRequest,
						MarkOverTwelve, 
						MarkedOvertime,
						isEdited,
						DisplayName,
						AllocationID,
						OverTwelveHrs, 
						IsOverseasOverTwelve,
						LeaveStartTime,
						LeaveEndTime,
						LeaveID,
						IsNeedCovering,
						IsOverrideOver12)
				 SELECT AL.ID,
				        CASE WHEN TD.dDateTime BETWEEN CONVERT(DATETIME,@FromDate,101) 
					                     and CONVERT(DATETIME,@ToDate,101) THEN AL.ID 
										 ELSE 0 END as SwapID,
				        al.DutyName, al.Duration, al.StartTime, al.EndTime,
				        AL.DutyComments, AL.BackColour, al.FontColour, al.AdhocDuty,
						al.StartDate, al.EndDate, al.dutyProgramId, 
						al.dutyProgramId2, 
						al.dutyProgramId3, 
						al.dutyProgramId4, 
						al.dutyProgramId5, 
						al.dutyProgramId6,
						al.dutyBreakTime,
						al.dutyColorId, al.MasterDutyId, al.MarkWIAD, al.MarkActual,
						al.IsHomeTeam, al.SchedulingPersonID, al.SchedulingTeamId,
						al.DutyTeamID, al.weeknumber, al.iday, al.DutyDate,
						al.aftermidnight, al.isAttention, al.isRequest,
						al.MarkOverTwelve, al.MarkedOvertime,
						al.isEdited  AS isEdited,					
					    ( CASE
						   WHEN ( sp.displayname IS NULL ) THEN
							 CASE
							   WHEN ( ISNULL( sd.preferredforename,'') = '' ) THEN (
							   sd.forename + ' ' + sd.surname )
							   ELSE ( sd.preferredforename + ' ' + sd.surname )
							 END
						   ELSE sp.displayname
						 END )                                     AS DisplayName,
						AL.AllocationID,
						AL.OverTwelveHrs, 
						AL.IsOverseasOverTwelve,
						AL.LeaveStartTime,
						AL.LeaveEndTime,
						AL.LeaveID,
						AL.IsNeedCovering,
						AL.IsOverrideOver12
				   FROM Allocations AL (nolock)
			      INNER JOIN ScheduledPeople AS sp (nolock) ON AL.schedulingpersonid  = sp.scheduledpersonid
				  INNER JOIN TimeDimension TD on AL.WeekNumber = TD.ixYearWeek AND AL.iDay = TD.ixDayInWeek
			       LEFT JOIN StaffDetails sd (nolock) ON sd.staffid = sp.staffdetailsid
				  WHERE SP.ScheduledPersonID = @SchduledPersonID
				    AND AL.SchedulingTeamId = @TeamID
					AND TD.dDateTime BETWEEN DATEADD(DAY,-1,CONVERT(DATETIME,@FromDate,101)) 
					                     and DATEADD(DAY,+1,CONVERT(DATETIME,@ToDate,101)) ;	

				IF (( SELECT count(1) from @TempAllocations ) < 2 )
				 BEGIN
				   THROW 51021, 'Allocations for this week is not created yet', 1;
				 END;

				IF EXISTS ( SELECT 1
				              FROM @TempAllocations AL 
							 WHERE AL.SwapID > 0
							   AND ( ISNULL(AL.LeaveStartTime,0) > 0 
							         OR ISNULL(AL.LeaveEndTime,0) > 0 )
						  )
				 BEGIN
				  THROW 51023, 'Duties cannot be copied onto days with Charging, or those marked as Absent, Sick, Leave or Overtime.', 1;
				 END

				IF EXISTS ( SELECT 1
				              FROM @TempAllocations AL 
							 WHERE AL.SwapID > 0
							   AND AL.MarkedOvertime = 1 
						  )
				 BEGIN
				  THROW 51023, 'Duties cannot be copied onto days with Charging, or those marked as Absent, Sick, Leave or Overtime.', 1;
				 END

				IF EXISTS ( SELECT 1
				              FROM ChargingDutyMapping_Link CL 
		                     INNER JOIN @TempAllocations AL ON AL.ID = CL.AllocationId 
							 WHERE AL.SwapID > 0
						  )
				 BEGIN
				  THROW 51022, 'Duties cannot be copied onto days with Charging, or those marked as Absent, Sick, Leave or Overtime.', 1;
				 END


                IF EXISTS ( SELECT  1
							  FROM LeaveApplications LA
							 INNER JOIN @TempAllocations TL ON TL.SchedulingPersonID = LA.SchedulingPersonID
															AND TL.DutyDate = LA.dDate
							 WHERE LA.Deleted = 0 
							   AND ( ISNULL(LA.LeaveStartTime,0) > 0
							       OR ISNULL(LA.LeaveEndTime,0) > 0)
							   AND TL.SwapID > 0
						   )
				 BEGIN
				   THROW 51024, 'You cannot copy to a day containing part day leave', 1;
				 END;

				     INSERT INTO @TempAllocations ( ID,
                                    SwapID,
									DutyName, 
									Duration, 
									StartTime, 
									EndTime,
									DutyComments, 
									BackColour, 
									FontColour, 
									AdhocDuty,
									StartDate, 
									EndDate, 
									dutyProgramId, 
									dutyProgramId2, 
									dutyProgramId3, 
									dutyProgramId4, 
									dutyProgramId5, 
									dutyProgramId6, 
									dutyBreakTime,
									dutyColorId, 
									MasterDutyId,  
									MarkWIAD, 
									MarkActual,
									IsHomeTeam, 
									SchedulingPersonID, 
									SchedulingTeamId,
									DutyTeamID, 
									weeknumber, 
									iday, 
									DutyDate,
									aftermidnight, 
									isAttention, 
									isRequest,
									MarkOverTwelve, 
									MarkedOvertime,
									isEdited,
									DisplayName,
									AllocationID,
									OverTwelveHrs, 
									IsOverseasOverTwelve,
									IsNeedCovering,
									IsOverrideOver12)	
				 SELECT AL.ID,
				        0 as SwapID,
				        al.DutyName, al.Duration, al.StartTime, al.EndTime,
				        AL.DutyComments, AL.BackColour, al.FontColour, al.AdhocDuty,
						al.StartDate, al.EndDate, al.dutyProgramId, 
						al.dutyProgramId2, 
						al.dutyProgramId3, 
						al.dutyProgramId4, 
						al.dutyProgramId5, 
						al.dutyProgramId6,
						al.dutyBreakTime,
						al.dutyColorId, al.MasterDutyId, al.MarkWIAD, al.MarkActual,
						al.IsHomeTeam, al.SchedulingPersonID, al.SchedulingTeamId,
						al.DutyTeamID, al.weeknumber, al.iday, al.DutyDate,
						al.aftermidnight, al.isAttention, al.isRequest,
						al.MarkOverTwelve, al.MarkedOvertime,
						al.isEdited AS isEdited,
					    ( CASE
						   WHEN ( sp.displayname IS NULL ) THEN
							 CASE
							   WHEN ( ISNULL( sd.preferredforename,'') = '' ) THEN (
							   sd.forename + ' ' + sd.surname )
							   ELSE ( sd.preferredforename + ' ' + sd.surname )
							 END
						   ELSE sp.displayname
						 END )                                     AS DisplayName,
						AL.AllocationID,
						AL.OverTwelveHrs, 
						AL.IsOverseasOverTwelve,
						AL.IsNeedCovering,
						AL.IsOverrideOver12
				   FROM Allocations AL (nolock)
				  INNER JOIN @TempAllocations TAL ON TAL.SchedulingPersonID = AL.SchedulingPersonID
				                                 AND TAL.weeknumber = AL.WeekNumber
												 AND TAL.iday = AL.iDay
			      INNER JOIN ScheduledPeople AS sp (nolock) ON AL.schedulingpersonid  = sp.scheduledpersonid
				  INNER JOIN ScheduledPersonTeam_LINK SL ON sl.ScheduledPersonID =sp.ScheduledPersonID
				                                        AND sl.TeamID =al.SchedulingTeamId
			       LEFT JOIN StaffDetails sd (nolock) ON sd.staffid = sp.staffdetailsid
				  WHERE AL.DutyDate between SL.StartDate and SL.EndDate
				    AND AL.SchedulingTeamId <> @TeamID
					AND SL.scheduledType = 1

				 SELECT @FromIDay        = al.iday,
				        @FromIsHomeTeam  = al.IsHomeTeam,
						@FromMarkWIAD    = al.MarkWIAD,
						@FromMarkActual  = al.MarkActual,
						@FromDutyName    = al.DutyName	,
						@FromDutyDate    = al.DutyDate,
						@FromStartTime   = AL.StartTime,
						@FromEndTime     = AL.EndTime,
						@FromWeekNumber  = AL.WeekNumber
				   FROM @TempAllocations AL
				  WHERE AL.ID = @CopyDutyID

			BEGIN

                 DECLARE CUR_Dest CURSOR FOR
				 SELECT al.iday,
				        al.IsHomeTeam,
						al.MarkWIAD,
						al.MarkActual,
						al.DutyName,
						al.DutyTeamID,
						AL.SchedulingPersonID,
						al.DutyDate,
						al.duration,
						AL.StartTime,
						AL.EndTime,
						Al.DisplayName,
						AL.LeaveStartTime,
						AL.LeaveEndTime,
						AL.LeaveID,
						AL.ID,
						AL.weeknumber
				   FROM @TempAllocations AL
				  WHERE AL.SwapID > 0
				  ORDER BY AL.DutyDate

                OPEN CUR_Dest

	            FETCH NEXT FROM CUR_Dest INTO  @ToIDay,
											@ToIsHomeTeam,
											@ToMarkWIAD,
											@ToMarkActual,
											@ToDutyName,
											@ToDutyTeamID,
											@ToSPID,
											@ToDutyDate,
											@ToDuration,
											@ToStarttime,
											@ToEndtime,
											@ToDisplayName,
											@ToLeaveStartTime,
											@ToLeaveEndTime,
											@ToLeaveID,
											@ToID,
											@ToWeekNumber ;

		     WHILE @@FETCH_STATUS = 0
			  BEGIN

                IF (  ISNULL(@ToLeaveStartTime,0) > 0 OR ISNULL(@ToLeaveEndTime,0) > 0 )
				 BEGIN
				   THROW 51025, 'You cannot copy to a day containing part day leave', 1;
				 END;


				IF ( ISNULL(@FromStartTime,0) > 0 OR ISNULL(@FromEndTime,0) > 0)
				 BEGIN

				    SELECT @PrevEndTime = ( CASE WHEN ET.EndTime > @FromStartTime 
										AND ET.EndTime < ET.StartTime THEN ET.EndTime ELSE 0 END )
						   FROM @TempAllocations ET 
						  WHERE et.DutyDate = DATEADD(DAY,-1,@ToDutyDate)
							AND NOT (ET.starttime=0 and ET.endtime=0)
							AND upper(ET.Dutyname) not in ('U-SICK','SICK','-SICK','LEAVE','ABSENT','U','OFF LEAVE');
					 
					SELECT @NextStartTime =( CASE WHEN @FromEndTime > ET.StartTime 
										AND @FromEndTime < @FromStartTime THEN ET.StartTime ELSE 0 END ) 
						   FROM @TempAllocations ET 
						  WHERE et.DutyDate = DATEADD(DAY,1,@ToDutyDate)
							AND NOT (ET.starttime=0 and ET.endtime=0)
							AND upper(ET.Dutyname) not in ('U-SICK','SICK','-SICK','LEAVE','ABSENT','U','OFF LEAVE');			    

					IF ( ISNULL(@PrevEndTime,0) > 0 )
					 BEGIN

					   SET @Message = 'You cannot have shifts with overlapping hours. '
									  + ISNULL(@ToDisplayName,'')+' finishes a shift on '
									  + FORMAT(@ToDutyDate,'dd/MM/yyyy')+' at '
									  + right('0'+CAST( isnull(@PrevEndTime,0) / 3600 AS varchar(2)),2) + ':' 
									  + right('0' + CAST( (isnull(@PrevEndTime,0) % 3600)/60 AS varchar(2)),2)
									  + ' and starts the next shift on '+FORMAT(@ToDutyDate,'dd/MM/yyyy')+' at ' 
									  + right('0'+CAST( isnull(@FromStartTime,0) / 3600 AS varchar(2)),2) + ':' 
									  + right('0' + CAST( (isnull(@FromStartTime,0) % 3600)/60 AS varchar(2)),2)
									  + '. You must change the hours so that these shifts do not overlap. '
					 END

					IF ( ISNULL(@PrevEndTime,0) > 0 )
					 BEGIN
					   THROW 51026, @Message , 1;
					 END;

					IF ( ISNULL(@NextStartTime,0) > 0 )
					 BEGIN
					   SET @Message = 'You cannot have shifts with overlapping hours. '
									  + ISNULL(@ToDisplayName,'')+' finishes a shift on '
									  + FORMAT(DATEADD(DAY,1,@ToDutyDate),'dd/MM/yyyy')+' at '
									  + right('0'+CAST( isnull(@FromEndTime,0) / 3600 AS varchar(2)),2) + ':' 
									  + right('0' + CAST( (isnull(@FromEndTime,0) % 3600)/60 AS varchar(2)),2)
									  + ' and starts the next shift on '+FORMAT(DATEADD(DAY,1,@ToDutyDate),'dd/MM/yyyy')+' at ' 
									  + right('0'+CAST( isnull(@NextStartTime,0) / 3600 AS varchar(2)),2) + ':' 
									  + right('0' + CAST( (isnull(@NextStartTime,0) % 3600)/60 AS varchar(2)),2)
									  + '. You must change the hours so that these shifts do not overlap. '
					 END

					IF ( ISNULL(@NextStartTime,0) > 0 )
					 BEGIN
					   THROW 51027, @Message , 1;
					 END;
                END;

				IF NOT EXISTS (	SELECT 1
								  FROM ScheduledPersonTeam_LINK STL (nolock)
								 WHERE STL.TeamID = @TeamID
								   AND STL.ScheduledPersonID = @ToSPID
								   AND STL.scheduledType = 1
								   AND @ToDutyDate BETWEEN ISNULL(STL.StartDate, @ToDutyDate)
														AND ISNULL(STL.EndDate,@ToDutyDate)
                              )
				 BEGIN
				   THROW 51028, 'Scheduled Person Not assigned in this Team on this Day ', 1;
				 END;

			    IF ( ISNULL(@ToDutyTeamID,0) <> 0 AND ( ISNULL(@ToDutyTeamID,0) <>  @TeamID )  )
				 BEGIN
				   THROW 51029, 'It is not possible to swap a duty with one belonging to another team ', 1;
				 END

			    IF (  (ISNULL(@ToIsHomeTeam,1) = 1
					   and ( ISNULL(@ToMarkWIAD,0) = 1 or ISNULL(@ToMarkActual,0) = 1) ) )
				 BEGIN
				  THROW 51030, 'This Scheduled Person is assigned to a different team on this day', 1;
				 END

				IF EXISTS ( SELECT TOP 1 STL.ScheduledPersonID
			                  FROM ScheduledPersonTeam_LINK AS STL (nolock)
						     INNER JOIN schedulingTeams ST (nolock) ON ST.schedulingTeamId = STL.TeamID
						     WHERE ST.schedulingTeamName in ('Other BBC', 'Freelancers','Apprentices')
							   AND STL.ScheduledPersonID = @ToSPID
						       AND STL.IsHomeTeam = 1
							   AND @ToDutyDate BETWEEN ISNULL(STL.StartDate, @FromDutyDate)
												     AND ISNULL(STL.EndDate,@FromDutyDate)
							)
				 BEGIN
				   SET @IsFreelancer = 1
				 END;

			    IF ( @IsFreelancer = 0
				     AND ( ISNULL(@ToIsHomeTeam,1) = 0
					   and ( ISNULL(@ToMarkWIAD,0) = 0 AND ISNULL(@ToMarkActual,0) = 0) ) )
				 BEGIN
				  THROW 51031, 'This Scheduled Person is assigned to a different team on this day ', 1;
				 END;

                IF (    UPPER(@Todutyname) like '%SICK%'
				     OR UPPER(@Todutyname) like '%ABSENT%'
			  	     OR UPPER(@Todutyname) like '%LEAVE%' )
                 BEGIN
				  THROW 51032, 'Cannot assign a Duty to Absent/Sick/Leave Days ', 1;
                 END;
				
					INSERT INTO @TempHistory ( historytype,
							  attributeid,
							  HistorySubType,
							  CreateDateTime,
							  userid,
							  history,
							  ActionType,
							  NewAttID )
					SELECT ht.id AS historytype,
						   AL.ID AS attributeid,
						   'PH' AS HistorySubType,
						   getdate(),
						   @vuserID,
						   'Over12 was Removed by system '+
						   + ' On ' + FORMAT(Getdate(),'dd/MM/yyyy')+' at '
						   + FORMAT(Getdate(),'HH:mm')+'.',
						   'I',
						   AL.ID
					  FROM @TempAllocations AL
					 INNER JOIN HistoryTypes HT ON 1=1
					 WHERE MarkOverTwelve in (0,1)
					   AND HT.historytype = 'AllocationDuty'
					   AND AL.ID = @ToID						  

				    INSERT INTO @TempHistory
							(           HistoryID,
										historytype,
										attributeid,
										HistorySubType,
										CreateDateTime,
										userid,
										history,
										ActionType,
										NewAttID
							)
					SELECT ht.HistoryID,
					       ht.HistoryType,
					       ht.AttributeID,
						   ht.HistorySubType,
						   ht.[datetime],
						   ht.userid,
						   ht.history,
						   CASE WHEN ht.HistorySubType = 'DH' THEN 'U' ELSE NULL END,
						   0
				    from History HT
				   INNER JOIN HistoryTypes HY ON ht.HistoryType = HY.id
				   where AttributeID = @ToID
				     AND HY.historytype = 'AllocationDuty';

				    INSERT INTO @TempHistory
							(
										historytype,
										attributeid,
										HistorySubType,
										CreateDateTime,
										userid,
										history,
										ActionType,
										NewAttID
							)
					SELECT ht.HistoryType,
					       HT.AttributeID,
						   'DH',
						   ht.CreateDateTime,
						   ht.userid,
						   ht.history,
						   'I',
						   0
				    from @TempHistory HT
				   WHERE ISNULL(HT.HistorySubType,'CH') = 'CH'
				     AND HT.AttributeID = @ToID

				 UPDATE @TempHistory
				    SET HistorySubType ='PH',
					    ActionType = 'U',
						NewAttID = @ToID
				   WHERE ISNULL(HistorySubType,'CH') = 'CH'	
				     AND AttributeID = @ToID			   			   

				    INSERT INTO @TempHistory
							(
										historytype,
										attributeid,
										HistorySubType,
										CreateDateTime,
										userid,
										history,
										ActionType,
										NewAttID
							)
					SELECT ht.id AS historytype,
						   al.id AS attributeid,
						   'CH' as HistorySubType,
						   getdate(),
						   @vuserID,
						   'Modified'
						   + ' On ' + FORMAT(Getdate(),'dd/MM/yyyy') + ' '
                           + FORMAT(Getdate(),'HH:mm')
                           + ' By ' + @vname + ', copied duty to '
						   + AL.DisplayName
						   + ' (Swapped '
						   + AL.dutyname+' to '+@FromDutyName+ ' )',
						   'I',
						   al.id
					FROM   @TempAllocations AL,
						   (SELECT id
							FROM   HistoryTypes
							WHERE  historytype = 'AllocationDuty') HT
                    WHERE AL.ID = @ToID		
					
                   IF ( ISNULL(@ToDuration,0) > 0  AND ( ISNULL(@ToStarttime,0) > 0 OR ISNULL(@ToEndtime,0) > 0 ))
				    BEGIN

					  INSERT INTO @TempAllocations
							 ( AllocationID, WeekNumber, iday, Dutydate,
							   DutyName, Duration, StartTime, EndTime,
							   DutyComments, BackColour, FontColour, AdhocDuty,
							   StartDate, EndDate, dutyProgramId, 
							   dutyProgramId2, 
							   dutyProgramId3, 
							   dutyProgramId4, 
							   dutyProgramId5, 
							   dutyProgramId6,							   
							   dutyBreakTime,
							   dutyColorId, MasterDutyId , SchedulingTeamId,
							   iseditable, 
							   aftermidnight, isAttention, isRequest, isEdited,
							   ID, SwapID
							  )
					   SELECT  AllocationID, WeekNumber, iday, Dutydate,
							   DutyName, Duration, StartTime, EndTime,
							   DutyComments, BackColour, FontColour, AdhocDuty,
							   StartDate, EndDate, dutyProgramId, 
							   dutyProgramId2, 
							   dutyProgramId3, 
							   dutyProgramId4, 
							   dutyProgramId5, 
							   dutyProgramId6,								   
							   dutyBreakTime,
							   dutyColorId, MasterDutyId , SchedulingTeamId,
							   1, aftermidnight, isAttention, isRequest,
							   0 AS IsEdited, 0 , ID
						  FROM @TempAllocations
						 WHERE ID = @ToID ;

                        INSERT INTO @TempAllocationJobs	(AllocationID , JobID  )
					   SELECT AJ.AllocationID, AJ.ID
						 FROM Allocations_jobs AJ
						WHERE AJ.AllocationID = @ToID ;

							INSERT INTO @TempHistory
									(
												historytype,
												attributeid,
												HistorySubType,
												CreateDateTime,
												userid,
												history,
												ActionType,
												NewAttID
									)
							SELECT ht.id AS historytype,
								   al.id AS attributeid,
								   'DH' as HistorySubType,
								   getdate(),
								   @vuserID,
								   'Modified '
						           + ' On ' + FORMAT(Getdate(),'dd/MM/yyyy') + ' '
                                       + FORMAT(Getdate(),'HH:mm')
								   + ' By ' + @vname + ', Drag and Drop from Allocated Duties ( Unassigned '
								   +  AL.dutyname
								   + ' from '
								   + al.DisplayName
								   +' )', 
								   'I',
								   0
							FROM   @TempAllocations AL,
								   (SELECT id
									FROM   HistoryTypes
									WHERE  historytype = 'AllocationDuty') HT
							WHERE AL.ID = @ToID

				    END								   

                  UPDATE AL
                     SET al.DutyName = TAL.DutyName , al.Duration = TAL.Duration,
					     al.StartTime = TAL.StartTime , al.EndTime = TAL.EndTime ,
				         AL.DutyComments = NULL , AL.BackColour = TAL.BackColour ,
						 al.FontColour = TAL.FontColour , al.AdhocDuty = TAL.AdhocDuty ,
						 al.StartDate = TAL.StartDate , al.EndDate = TAL.EndDate ,
						 al.dutyProgramId = TAL.dutyProgramId, 
						 al.dutyProgramId2 = TAL.dutyProgramId2, 
						 al.dutyProgramId3 = TAL.dutyProgramId3, 
						 al.dutyProgramId4 = TAL.dutyProgramId4, 
						 al.dutyProgramId5 = TAL.dutyProgramId5, 
						 al.dutyProgramId6 = TAL.dutyProgramId6,						 
						 al.dutyBreakTime = TAL.dutyBreakTime ,
						 al.dutyColorId = TAL.dutyColorId , al.MasterDutyId = TAL.MasterDutyId,
						 al.isEdited = 0, al.isRequest = 0,
						 al.aftermidnight = tal.aftermidnight, al.isAttention = 0,
						 al.markactual = CASE WHEN AL.IsHomeTeam = 0 AND ISNULL(AL.MarkWIAD,0) = 0 
						                      THEN 1 ELSE al.markactual END,						 
						 al.MarkOverTwelve = case when CAST(tal.Duration AS FLOAT)/CAST(3600 AS FLOAT) > 12
						                           and ISNULL(tal.IsOverrideOver12,1) = 1
						                          then -1 else 9 end,
						 al.OverTwelveHrs = 0, al.IsOverseasOverTwelve = 0,
						 al.DutyTeamID = case when ISNULL(al.ishometeam,1) = 0
						                      then al.SchedulingTeamId else NULL end,
						 al.IsNeedCovering = tal.IsNeedCovering,
						 al.IsOverrideOver12 = tal.IsOverrideOver12
                   FROM  @TempAllocations AL
				   INNER JOIN @TempAllocations TAL ON 1=1
				   WHERE AL.ID = @ToID
				     AND TAL.ID = @CopyDutyID;			   
			   			

					  UPDATE AL
						 SET al.DutyName = TAL.DutyName , al.Duration = TAL.Duration,
							 al.StartTime = TAL.StartTime , al.EndTime = TAL.EndTime ,
							 AL.DutyComments = TAL.DutyComments , AL.BackColour = TAL.BackColour ,
							 al.FontColour = TAL.FontColour , al.AdhocDuty = TAL.AdhocDuty ,
							 al.StartDate = TAL.StartDate , al.EndDate = TAL.EndDate ,
							 al.aftermidnight = tal.aftermidnight,
							 al.dutyProgramId = TAL.dutyProgramId , 
							 al.dutyProgramId2 = TAL.dutyProgramId2 , 
							 al.dutyProgramId3 = TAL.dutyProgramId3 , 
							 al.dutyProgramId4 = TAL.dutyProgramId4 , 
							 al.dutyProgramId5 = TAL.dutyProgramId5 , 
							 al.dutyProgramId6 = TAL.dutyProgramId6 ,							 
							 al.dutyBreakTime = TAL.dutyBreakTime ,
							 al.dutyColorId = TAL.dutyColorId , al.MasterDutyId = TAL.MasterDutyId,
							 al.isEdited = tal.isEdited, al.isRequest = tal.isRequest,
							 al.isAttention = tal.isAttention,al.DutyTeamID = TAL.SchedulingTeamID,
						     al.markactual = tal.markactual,
							 al.MarkOverTwelve = tal.MarkOverTwelve,
						     al.OverTwelveHrs = tal.OverTwelveHrs, 
							 al.IsOverseasOverTwelve = tal.IsOverseasOverTwelve
					   FROM  @TempAllocations AL
					   INNER JOIN @TempAllocations TAL
				               ON AL.SchedulingPersonID = TAL.SchedulingPersonID
							  AND AL.weeknumber = TAL.weeknumber 
							  AND AL.iday = TAL.iday							 
					   WHERE AL.ID <> @ToID
					     AND TAL.ID = @ToID


				INSERT INTO @TempAllocationsJobs
						( AllocateInstanceID,
						DepartmentID,
						AllocationID,
						AllocateJobID,
						StaffNumber,
						WeekNumber,
						iDay,
						Programme,
						Contact,
						Location,
						JobName,
						StartTime,
						EndTime,
						JobBackColour,
						JobFontColour,
						Comments,
						MasterJobID,
						AdhocDuty,
						UnAllocated,
						schedulingTeamId,
						SchedulingPersonID,
						isActive,
						Edited,
						isEdited,
						isPublished,
						ProgrammeId,
						Job_Info,
						aftermidnight,
						JobDefaultColour)
					SELECT AJ.AllocateInstanceID,
						AJ.DepartmentID,
						@ToID,
						AJ.AllocateJobID,
						AJ.StaffNumber,
						AJ.WeekNumber,
						AJ.iDay,
						AJ.Programme,
						AJ.Contact,
						AJ.Location,
						AJ.JobName,
						AJ.StartTime,
						AJ.EndTime,
						AJ.JobBackColour,
						AJ.JobFontColour,
						AJ.Comments,
						AJ.MasterJobID,
						AJ.AdhocDuty,
						AJ.UnAllocated,
						AJ.schedulingTeamId,
						AJ.SchedulingPersonID,
						AJ.isActive,
						AJ.Edited,
						AJ.isEdited,
						AJ.isPublished,
						AJ.ProgrammeId,
						AJ.Job_Info,
						AJ.aftermidnight,
						AJ.JobDefaultColour
					FROM @TempAllocationsJobs AJ
					WHERE AJ.AllocationID = @CopyDutyID

				 FETCH NEXT FROM CUR_Dest INTO  @ToIDay,
												@ToIsHomeTeam,
												@ToMarkWIAD,
												@ToMarkActual,
												@ToDutyName,
												@ToDutyTeamID,
												@ToSPID,
												@ToDutyDate,
												@ToDuration,
												@ToStarttime,
												@ToEndtime,
												@ToDisplayName,
												@ToLeaveStartTime,
												@ToLeaveEndTime,
												@ToLeaveID,
												@ToID,
												@ToWeekNumber ;


			   END;

			   CLOSE CUR_Dest;

			   DEALLOCATE CUR_Dest;
		 
		  END;


                  UPDATE AL
                     SET al.DutyName = TAL.DutyName , al.Duration = TAL.Duration,
					     al.StartTime = TAL.StartTime , al.EndTime = TAL.EndTime ,
				         AL.DutyComments = TAL.DutyComments , AL.BackColour = TAL.BackColour ,
						 al.FontColour = TAL.FontColour , al.AdhocDuty = TAL.AdhocDuty ,
						 al.StartDate = TAL.StartDate , al.EndDate = TAL.EndDate ,
						 al.dutyProgramId = TAL.dutyProgramId, 
						 al.dutyProgramId2 = TAL.dutyProgramId2, 
						 al.dutyProgramId3 = TAL.dutyProgramId3, 
						 al.dutyProgramId4 = TAL.dutyProgramId4, 
						 al.dutyProgramId5 = TAL.dutyProgramId5, 
						 al.dutyProgramId6 = TAL.dutyProgramId6,						 
						 al.dutyBreakTime = TAL.dutyBreakTime ,
						 al.dutyColorId = TAL.dutyColorId , al.MasterDutyId = TAL.MasterDutyId,
						 al.isEdited = tal.isEdited,
						 al.aftermidnight = tal.aftermidnight, al.isAttention = tal.isAttention,
						 al.isRequest = tal.isRequest,
						 al.markactual = tal.markactual,
						 al.MarkOverTwelve = tal.MarkOverTwelve,
						 al.OverTwelveHrs = tal.OverTwelveHrs, 
						 al.IsOverseasOverTwelve = tal.IsOverseasOverTwelve,
						 al.DutyTeamID = tal.DutyTeamID,
						 --al.PersonComments = al.PersonComments,
						 al.IsNeedCovering = tal.IsNeedCovering,
						 al.IsOverrideOver12 = tal.IsOverrideOver12,
						 al.UpdatedBy = @vuserID, 
						 al.UpdatedDate = getutcdate()
                   FROM  Allocations AL
				   INNER JOIN @TempAllocations TAL ON AL.ID = TAL.ID
				   WHERE TAL.ID <> @CopyDutyID
				     AND TAL.ID > 0

				  IF EXISTS ( SELECT 1 
				                FROM @TempAllocations
						       WHERE SwapID > 0 
						         AND ID = 0 )
				    BEGIN
					  INSERT INTO Allocations
							 ( AllocationID, WeekNumber, iday, Dutydate,
							   DutyName, Duration, StartTime, EndTime,
							   DutyComments, BackColour, FontColour, AdhocDuty,
							   StartDate, EndDate, dutyProgramId, dutyProgramId2, 
							   dutyProgramId3, dutyProgramId4, 
							   dutyProgramId5, dutyProgramId6, dutyBreakTime,
							   dutyColorId, MasterDutyId , SchedulingTeamId,
							   SchedulingPersonID, iseditable, 
							   aftermidnight, isAttention, isRequest, isEdited,
							   OrigAllocationID,
							   IsNeedCovering,
							   IsOverrideOver12
							  )
					   SELECT  AllocationID, WeekNumber, iday, Dutydate,
							   DutyName, Duration, StartTime, EndTime,
							   DutyComments, BackColour, FontColour, AdhocDuty,
							   StartDate, EndDate, dutyProgramId, 
							   dutyProgramId2, 
							   dutyProgramId3, 
							   dutyProgramId4, 
							   dutyProgramId5, 
							   dutyProgramId6,
							   dutyBreakTime,
							   dutyColorId, MasterDutyId , SchedulingTeamId, 0,
							   1, aftermidnight, isAttention, isRequest,
							   0 AS IsEdited, SwapID, IsNeedCovering,
							   IsOverrideOver12
						  FROM @TempAllocations
						 WHERE SwapID > 0 
						   AND ID = 0 ;

					    INSERT INTO @TempAllocation(AllocationID, NewAllocationID)
						SELECT AL.OrigAllocationID, AL.ID
						 FROM Allocations AL
						INNER JOIN @TempAllocations TAL ON AL.SchedulingTeamId = TAL.SchedulingTeamId
						                               AND AL.WeekNumber = TAL.weeknumber
													   AND AL.iDay = TAL.iday
													   AND AL.OrigAllocationID = TAL.SwapID
						WHERE TAL.SwapID > 0 
						  AND TAL.ID = 0 ;

					   UPDATE TH
					      SET TH.NewAttID = TL.NewAllocationID
					     FROM @TempHistory TH
						INNER JOIN @TempAllocation TL ON TH.AttributeID = TL.AllocationID
					    WHERE TH.NewAttID = 0 

					   UPDATE Allocations
					      SET OrigAllocationID = 0
						WHERE ID in ( select NewAllocationID
						                FROM @TempAllocation);
				 

					   UPDATE AJ
					      SET AJ.AllocationID = TL.NewAllocationID
					     FROM Allocations_jobs AJ
						inner join @TempAllocationJobs TJ ON TJ.JobID = AJ.ID
						INNER JOIN @TempAllocation TL ON TL.AllocationID = TJ.AllocationID
           

				    END
				   
						INSERT INTO History ( historytype,
								  attributeid,
								  HistorySubType,
								  [datetime],
								  userid,
								  history )	
						SELECT historytype,
								  NewAttID,
								  HistorySubType,
								  CreateDateTime,
								  userid,
								  history
						  FROM @TempHistory	
						  WHERE ActionType ='I'
						  
				  update HT
                     set HT.AttributeID = THT.NewAttID,
					     HT.HistorySubType = THT.HistorySubType
				    from History HT
				   inner join @TempHistory AS THT on HT.historyid = THT.historyid
				   WHERE THT.ActionType='U'	

				INSERT INTO Allocations_jobs
						( AllocateInstanceID,
						DepartmentID,
						AllocationID,
						AllocateJobID,
						StaffNumber,
						WeekNumber,
						iDay,
						Programme,
						Contact,
						Location,
						JobName,
						StartTime,
						EndTime,
						JobBackColour,
						JobFontColour,
						Comments,
						MasterJobID,
						AdhocDuty,
						UnAllocated,
						schedulingTeamId,
						SchedulingPersonID,
						isActive,
						Edited,
						isEdited,
						isPublished,
						ProgrammeId,
						Job_Info,
						aftermidnight,
						JobDefaultColour)
					SELECT AJ.AllocateInstanceID,
						AJ.DepartmentID,
						AJ.AllocationID,
						AJ.AllocateJobID,
						AJ.StaffNumber,
						AJ.WeekNumber,
						AJ.iDay,
						AJ.Programme,
						AJ.Contact,
						AJ.Location,
						AJ.JobName,
						AJ.StartTime,
						AJ.EndTime,
						AJ.JobBackColour,
						AJ.JobFontColour,
						AJ.Comments,
						AJ.MasterJobID,
						AJ.AdhocDuty,
						AJ.UnAllocated,
						AJ.schedulingTeamId,
						AJ.SchedulingPersonID,
						AJ.isActive,
						AJ.Edited,
						AJ.isEdited,
						AJ.isPublished,
						AJ.ProgrammeId,
						AJ.Job_Info,
						AJ.aftermidnight,
						AJ.JobDefaultColour
					FROM @TempAllocationsJobs AJ
					WHERE AJ.AllocationID <> @CopyDutyID

				INSERT INTO history
					  (
							historytype,
							attributeid,
							datetime,
							userid,
							history
					  )
				SELECT ht.id AS historytype,
					   aj.id AS attributeid,
					   getdate(),
					   @vuserID,
					   'New Job created by '+@vname+' On '+ FORMAT(Getdate(),'dd/MM/yyyy HH:mm') +'.'
				FROM   allocations_jobs aj
				INNER JOIN @TempAllocationsJobs al ON al.AllocationID=aj.allocationid,
					   ( SELECT id
						 FROM   historytypes
						WHERE  historytype='AllocationJobs') ht

		  BEGIN
				   
            DECLARE CUR_CheckWTD CURSOR FOR
			 SELECT AL.ID
			   FROM @TempAllocations AL
			  WHERE AL.SwapID > 0
			  ORDER BY AL.DutyDate

             OPEN CUR_CheckWTD

	         FETCH NEXT FROM CUR_CheckWTD INTO @ToID ;

		     WHILE @@FETCH_STATUS = 0
			  BEGIN				   					   								 
			    EXEC @return_value = usp_UpdateWTD @ToID, @pNetLogin
			    FETCH NEXT FROM CUR_CheckWTD INTO @ToID ;
			  END

			 CLOSE CUR_CheckWTD;
			 DEALLOCATE CUR_CheckWTD;

		  END

	  END

		IF ( @@TRANCOUNT	> 0 )
		 BEGIN
			COMMIT  TRANSACTION
		END	

		SELECT 'Success' AS errorMessage, 1 spStatus

	END TRY

	BEGIN CATCH

	   IF ( @@TRANCOUNT	> 0 )
		BEGIN
			ROLLBACK  TRANSACTION
		END
       IF ( ERROR_NUMBER() in (1204,1205,1222,3930) )
	    BEGIN
		 SELECT 'Somebody else is also editing this duty. Please try again' AS errorMessage, 0 spStatus
	    END
	   ELSE
	    BEGIN
		 SELECT CAST(ERROR_NUMBER() as VARCHAR)+'-'+ERROR_MESSAGE() AS errorMessage, 0 spStatus
		END
	END CATCH;

END
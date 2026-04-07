USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_Edit_Allocations]    Script Date: 09/09/2025 14:06:45 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE OR ALTER               PROCEDURE [dbo].[usp_Edit_Allocations]
@EditType 		     VARCHAR(30),
@pNetLogin           VARCHAR(30),
@FromID  			 INT = NULL,
@ToID                INT = NULL,
@WeekNumber          INT = NULL,
@TeamID              INT = NULL,
@pSchedulingPersonID INT = NULL,
@IsShiftleader       INT = NULL,
@pMarkWIAD           INT = NULL,
@pMarkActual         INT = NULL,
@ZeroLeave           INT = NULL,
@LeaveID             INT = NULL,
@Duration            INT = NULL,
@LeaveHistory        VARCHAR(60) = NULL,
@AllocationIDNEW     INT = NULL OUTPUT,
@LeaveStartTime      INT = NULL,
@LeaveEndTime        INT = NULL,
@sicknessHistory	VARCHAR(100) = NULL
AS
BEGIN

   -- Edit Type Parameters are given below.
   -- SWAP               -> Swap two duties
   -- ASSIGN             -> Assign an unallocated duty to a person
   -- UNASSIGN           -> Unassign duty from a person
   -- DELETEDUTY         -> Delete duty
   -- REMOVEFROMWEEK     -> Remove additional person from week
   -- ADDPERSON          -> Add additional Person to week
   -- MARKABSENT         -> Mark a person as Absent
   -- MARKSICK           -> Mark a person as Sick
   -- ASSGNTOADDPERSON   -> Assign Duty to Person Is Available No
   -- MARKWIAD           -> Mark WIAD for additional team
   -- MARKACTUAL         -> Mark Actual for additional team
   -- MARKLEAVE          -> Mark the Allocation as Leave


   SET NOCOUNT ON;

   
   DECLARE   @vname                VARCHAR(50),
			 @vuserID              INT,
			 @NewAllocationID      INT,
			 @FromIDay             INT,
			 @FromIsHomeTeam       INT,
			 @FromMarkWIAD         INT,
			 @FromMarkActual       INT,
			 @FromDutyTeamID       INT,
			 @FromDutyName	      VARCHAR(100),
			 @FromDutyDate         DATE,
			 @FromSPID             INT,
			 @FromDuration         INT,
			 @FromMarkedOvertime   INT,
			 @FromStarttime        INT,
			 @FromEndTime          INT,
			 @FromIsFreelancer     INT = 0,
			 @FromLeaveStartTime   INT,
			 @FromLeaveEndTime     INT,
			 @FromLeaveID          INT ;
     
   DECLARE   @ToIDay			   INT,
			 @ToIsHomeTeam         INT,
			 @ToMarkWIAD           INT,
			 @ToMarkActual	       INT,
			 @ToDutyTeamID         INT,
			 @ToDutyName		    VARCHAR(100),
			 @ToDutyDate           DATE,
			 @ToSPID               INT,
			 @ToDuration           INT,
			 @ToMarkedOvertime     INT,
			 @ToStarttime          INT,
			 @ToEndtime            INT,
			 @ToIsFreelancer       INT = 0, 
			 @ToLeaveStartTime     INT,
			 @ToLeaveEndTime       INT,
			 @ToLeaveID            INT ;

   DECLARE   @NewDutyName          VARCHAR(100),
			 @DutyName             VARCHAR(100),
			 @vDutyDate            DATE,
			 @SchedulingTeamId     INT,
			 @FRSchedulingTeamId   INT,
			 @DutyTeamID           INT,
			 @DutyColourID         INT,
			 @IsHomeTeam           INT,
			 @MarkWIAD             INT,
			 @MarkActual           INT,
			 @vweeknumber          INT = 0,
			 @viday                INT = 0,
			 @vteamid              INT = 0,
			 @vSchedulingPersonID  INT = 0,
			 @vErrorMsg            INT = 0,
			 @vIsShiftleader       INT = 0,
			 @VID                  INT,
			 @return_value         INT,
			 @IsFreelancer         INT = 0,
			 @StartTime            INT,
			 @EndTime              INT,
			 @FromDisplayName      NVARCHAR(100),
			 @ToDisplayName        NVARCHAR(100),
			 @PrevEndTime          INT = 0,
			 @NextStartTime        INT = 0,
			 @Message              VARCHAR(500),
			 @HomeTeamID           INT,
			 @JobID                INT,
			 @JobStartTime         INT,
			 @JobEndTime           INT,
   			 @RowCount             INT,
			 @HistoryID            INT,
			 @prevOverlapMsg		NVARCHAR(500),
			 @nextOverlapMsg		NVARCHAR(500),
			 @OvreLapMsg			NVARCHAR(1000),
			 @IsDutyOverLap			BIT;
   
   DECLARE  @TempAllocationsJobs	TABLE (ID INT,
							               SwapID INT )
										   
   DECLARE  @TempHistory	TABLE (HistoryID INT,
							       AttributeID INT,
								   HistorySubType VARCHAR(10),
								   HistoryType INT,
								   UserID INT,
								   History NVARCHAR(MAX),
								   CreateDateTime datetime,
								   ActionType VARCHAR(2) )

   DECLARE  @TempAllocations TABLE( ID INT,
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
									IsNeedCovering BIT,
									IsOverrideOver12 BIT,
									isDutyEditedPostWeek BIT)

								   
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


	SET @vIsShiftleader = CASE when ISNULL(@IsShiftleader,0) = 1 THEN 1 ELSE 0 END

    BEGIN TRY
       -- BEGIN TRANSACTION

		------------------------------------------------
		-- SWAP Duties in Allocated grid
		------------------------------------------------	
		
           IF  (@EditType = 'SWAP')
		    BEGIN

			    IF (@FromID IS NULL OR @ToID IS NULL )
				BEGIN

				  THROW 51000, 'From ID and To ID Cannot be NULL', 1;

				END
				IF ( @vIsShiftleader != 1 AND @IsShiftleader is not null)
				BEGIN
					IF EXISTS(select 1 from ChargingDutyMapping_Link where AllocationId = @ToID)
					BEGIN
						THROW 51000, 'This duty cannot be deleted/swapped as it has one or more Charging records associated with it. 
						Please remove the Charging records before trying to delete', 1;
					END
				END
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
									IsOverrideOver12,
									isDutyEditedPostWeek)	
				 SELECT AL.ID,
				        case when AL.ID = @FromID then @ToID else @FromID end as SwapID,
				        al.DutyName, al.Duration, al.StartTime, al.EndTime,
				        AL.DutyComments, AL.BackColour, al.FontColour, al.AdhocDuty,
						al.StartDate, al.EndDate, al.dutyProgramId, 
						al.dutyProgramId2, al.dutyProgramId3, al.dutyProgramId4, 
						al.dutyProgramId5, al.dutyProgramId6,
						al.dutyBreakTime,
						al.dutyColorId, al.MasterDutyId, al.MarkWIAD, al.MarkActual,
						al.IsHomeTeam, al.SchedulingPersonID, al.SchedulingTeamId,
						al.DutyTeamID, al.weeknumber, al.iday, al.DutyDate,
						al.aftermidnight, al.isAttention, al.isRequest,
						al.MarkOverTwelve, al.MarkedOvertime,
						CASE WHEN @vIsShiftleader = 1 THEN @vIsShiftleader ELSE al.isEdited END AS isEdited,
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
						IsNeedCovering,
						IsOverrideOver12,
						isDutyEditedPostWeek
				   FROM Allocations AL (nolock)
			      INNER JOIN ScheduledPeople AS sp (nolock) ON AL.schedulingpersonid  = sp.scheduledpersonid
			       LEFT JOIN StaffDetails sd (nolock) ON sd.staffid = sp.staffdetailsid
				  WHERE AL.ID in( @FromID ,@ToID)

				IF ( SELECT count(1) from @TempAllocations ) < 2
				 BEGIN
				   THROW 51001, 'There is problem with the data. Underlying data has been modified. Please refresh the page and try again.', 1;
				 END;

				 SELECT @FromIDay             = al.iday,
				        @FromIsHomeTeam       = al.IsHomeTeam,
						@FromMarkWIAD         = al.MarkWIAD,
						@FromMarkActual       = al.MarkActual,
						@FromDutyName         = al.DutyName,
						@FromDutyTeamID       = al.DutyTeamID,
						@SchedulingTeamID     = al.SchedulingTeamID,
						@FromDutyDate         = Al.DutyDate,
						@FromSPID             = AL.SchedulingPersonID,
						@FromDuration         = AL.Duration,
						@FromMarkedOvertime   = AL.MarkedOvertime,
						@FromDisplayName      = Al.DisplayName,
						@FromStarttime        = al.StartTime,
						@FromEndTime          = al.EndTime,
						@vweeknumber          = al.WeekNumber,
						@FromLeaveStartTime   = al.LeaveStartTime,
						@FromLeaveEndTime     = al.LeaveEndTime,
						@FromLeaveID          = al.LeaveID
				   FROM @TempAllocations AL
				  WHERE AL.ID = @FromID

				 SELECT @ToIDay            = al.iday,
				        @ToIsHomeTeam      = al.IsHomeTeam,
						@ToMarkWIAD        = al.MarkWIAD,
						@ToMarkActual      = al.MarkActual,
						@ToDutyName        = al.DutyName,
						@ToDutyTeamID      = al.DutyTeamID,
						@ToDutyDate        = Al.DutyDate,
						@ToSPID            = AL.SchedulingPersonID,
						@ToDuration        = AL.Duration,
						@ToMarkedOvertime  = AL.MarkedOvertime,
						@ToDisplayName     = Al.DisplayName,
						@ToStarttime       = al.StartTime,
						@ToEndtime         = AL.EndTime,
						@ToLeaveStartTime  = al.LeaveStartTime,
						@ToLeaveEndTime    = al.LeaveEndTime,
						@ToLeaveID         = al.LeaveID
				   FROM @TempAllocations AL
				  WHERE AL.ID = @ToID;

                IF ( upper(@FromDutyName) in ('U-SICK','SICK','-SICK','LEAVE','ABSENT','OFF LEAVE') )
			  	 BEGIN
				   SET @Message = 'Cannot SWAP Duty ['+@FromDutyName+'] with other duty'
				 END;
                IF ( upper(@FromDutyName) in ('U-SICK','SICK','-SICK','LEAVE','ABSENT','OFF LEAVE') )
			  	 BEGIN
				   THROW 51002, @Message, 1;
				 END;

                IF ( upper(@FromDutyName) = 'U' )
				 BEGIN
				   THROW 51002, 'There is problem with the data. Underlying data has been modified. Please refresh the page and try again.', 1;
				 END;

                IF (    ISNULL(@FromLeaveStartTime,0) > 0 OR ISNULL(@FromLeaveEndTime,0) > 0  
				     OR ISNULL(@ToLeaveStartTime,0) > 0 OR ISNULL(@ToLeaveEndTime,0) > 0 )
				 BEGIN
				   THROW 51002, 'You cannot swap/assign duty containing part day leave', 1;
				 END;

                IF ( ISNULL(@FromLeaveID,0) = 0  )
				 BEGIN
				   select @FromLeaveStartTime = LeaveStartTime,
				          @FromLeaveEndTime = LeaveEndTime
				    from LeaveApplications 
				   where SchedulingPersonID = @FromSPID
				     and dDate = @FromDutyDate
					 and Deleted = 0 
				 END;

                IF ( ISNULL(@ToLeaveID,0) = 0  )
				 BEGIN
				   select @ToLeaveStartTime = LeaveStartTime,
				          @ToLeaveEndTime = LeaveEndTime
				    from LeaveApplications 
				   where SchedulingPersonID = @ToSPID
				     and dDate = @ToDutyDate
					 and Deleted = 0 
				 END;

                IF (    ISNULL(@FromLeaveStartTime,0) > 0 OR ISNULL(@FromLeaveEndTime,0) > 0  
				     OR ISNULL(@ToLeaveStartTime,0) > 0 OR ISNULL(@ToLeaveEndTime,0) > 0 )
				 BEGIN
				   THROW 51003, 'You cannot swap/assign duty containing part day leave', 1;
				 END;


				IF ( ISNULL(@ToStartTime,0) > 0 OR ISNULL(@ToEndTime,0) > 0)
				 BEGIN

					SELECT @IsDutyOverLap = IsDutyOverLap,
						   @prevOverlapMsg = PrevDayOvrlapMsg,
						   @nextOverlapMsg = NextDayOvrlapMsg
					  FROM ufn_check_DutyOverLap(@FromDutyDate, @FromSPID,@ToStartTime,@ToEndTime )

					SET @OvreLapMsg = ISNULL(@prevOverlapMsg,'')+' '+ISNULL(@nextOverlapMsg,'')

					IF ( @IsDutyOverLap = 1 )
					 BEGIN
					  THROW 51001, @OvreLapMsg, 1;
					 END;

			    END;

				IF ( ISNULL(@FromStartTime,0) > 0 OR ISNULL(@FromEndTime,0) > 0)
				 BEGIN

					SELECT @IsDutyOverLap = IsDutyOverLap,
						   @prevOverlapMsg = PrevDayOvrlapMsg,
						   @nextOverlapMsg = NextDayOvrlapMsg
					  FROM ufn_check_DutyOverLap(@FromDutyDate, @ToSPID,@FromStartTime,@FromEndTime )

					SET @OvreLapMsg = ISNULL(@prevOverlapMsg,'')+' '+ISNULL(@nextOverlapMsg,'')

					IF ( @IsDutyOverLap = 1 )
					 BEGIN
					  THROW 51001, @OvreLapMsg, 1;
					 END;
            
				END;

                IF ( ISNULL(@FromMarkedOvertime,0) > 0  OR ISNULL(@ToMarkedOvertime,0) > 0 )
				 BEGIN
				   THROW 51002, 'It is not possible to swap the duty which is marked overtime  ', 1;
				 END

				IF NOT EXISTS (	SELECT 1
								  FROM ScheduledPersonTeam_LINK STL
								 WHERE STL.TeamID = @SchedulingTeamID
								   AND STL.ScheduledPersonID = @FromSPID
								   AND STL.scheduledType = 1
								   AND @FromDutyDate BETWEEN ISNULL(STL.StartDate, @FromDutyDate)
														AND ISNULL(STL.EndDate,@FromDutyDate)
                              )
				 BEGIN
				   THROW 51002, 'Scheduled Person Not assigned in this Team on this Day ', 1;
				 END;

				IF NOT EXISTS (	SELECT 1
								  FROM ScheduledPersonTeam_LINK STL
								 WHERE STL.TeamID = @SchedulingTeamID
								   AND STL.ScheduledPersonID = @ToSPID
								   AND STL.scheduledType = 1
								   AND @ToDutyDate BETWEEN ISNULL(STL.StartDate, @ToDutyDate)
														AND ISNULL(STL.EndDate,@ToDutyDate)
                              )
				 BEGIN
				   THROW 51003, 'Scheduled Person Not assigned in this Team on this Day ', 1;
				 END;

				IF ( @Fromiday <> @Toiday )
				 BEGIN
				   THROW 51004, 'Only same Day duty can be swapped ', 1;
				 END;

			    IF ( ISNULL(@FromDutyTeamID,0) <> 0 AND ( ISNULL(@FromDutyTeamID,0) <>  @SchedulingTeamID )  )
				BEGIN
				  IF ( @vIsShiftleader = 0 )
                   BEGIN
				     THROW 51005, 'It is not possible to swap a duty with one belonging to another team ', 1;
				   END
				  IF ( @vIsShiftleader = 1 AND ISNULL(@FromDuration,0) <> 0 )
                   BEGIN
				     THROW 51005, 'It is not possible to swap a duty with one belonging to another team ', 1;
				   END
				END

			    IF ( ISNULL(@ToDutyTeamID,0) <> 0 AND ( ISNULL(@ToDutyTeamID,0) <>  @SchedulingTeamID )  )
				BEGIN
				  IF ( @vIsShiftleader = 0 )
                   BEGIN
				     THROW 51006, 'It is not possible to swap a duty with one belonging to another team ', 1;
				   END
				  IF ( @vIsShiftleader = 1 AND ISNULL(@ToDuration,0) <> 0 )
                   BEGIN
				     THROW 51006, 'It is not possible to swap a duty with one belonging to another team ', 1;
				   END
				END

				IF EXISTS ( SELECT TOP 1 STL.ScheduledPersonID
			                  FROM ScheduledPersonTeam_LINK AS STL
						     INNER JOIN schedulingTeams ST ON ST.schedulingTeamId = STL.TeamID
						     WHERE ST.schedulingTeamName in ('Other BBC', 'Freelancers','Apprentices')
						       AND STL.IsHomeTeam = 1
							   AND STL.ScheduledPersonID = @FromSPID
							   AND @FromDutyDate BETWEEN ISNULL(STL.StartDate, @FromDutyDate)
												     AND ISNULL(STL.EndDate,@FromDutyDate)
							)
				 BEGIN
				   SET @FromIsFreelancer = 1
				 END

			    IF ( @vIsShiftleader = 0 AND ( ISNULL(@FromIsHomeTeam,1) = 1
					         AND (    ISNULL(@FromMarkWIAD,0) = 1
							       OR ISNULL(@FromMarkActual,0) = 1) ) )
				BEGIN
				  THROW 51007, 'It is not possible to swap a duty with one belonging to another team ', 1;
				END

			    IF ( @vIsShiftleader = 0 AND @FromIsFreelancer = 0
				     AND ( ISNULL(@FromIsHomeTeam,1) = 0
					   and ( ISNULL(@FromMarkWIAD,0) = 0 AND ISNULL(@FromMarkActual,0) = 0) ) )
				BEGIN
				  THROW 51008, 'It is not possible to swap a duty with one belonging to another team ', 1;
				END

                IF (    UPPER(@Fromdutyname) like '%SICK%'
				     OR UPPER(@Fromdutyname) like '%ABSENT%'
					 OR UPPER(@Fromdutyname) like '%LEAVE%')
                BEGIN
				  THROW 51009, 'Cannot assign Absent/Sick/Leave Duty ', 1;
                END

                IF (    UPPER(@Todutyname) like '%SICK%'
				     OR UPPER(@Todutyname) like '%ABSENT%'
					 OR UPPER(@Todutyname) like '%LEAVE%' )
                BEGIN
				  THROW 51010, 'Cannot assign a Duty to Absent/Sick/Leave Days ', 1;
                END

			    IF ( @vIsShiftleader = 0 AND ( ISNULL(@ToIsHomeTeam,1) = 1
					   and ( ISNULL(@ToMarkWIAD,0) = 1 or ISNULL(@ToMarkActual,0) = 1) ) )
				BEGIN
				  THROW 51011, 'It is not possible to swap a duty with one belonging to another team ', 1;
				END
				
				IF EXISTS ( SELECT TOP 1 STL.ScheduledPersonID
			                  FROM ScheduledPersonTeam_LINK AS STL
						     INNER JOIN schedulingTeams ST ON ST.schedulingTeamId = STL.TeamID
						     WHERE ST.schedulingTeamName in ('Other BBC', 'Freelancers','Apprentices')
						       AND STL.IsHomeTeam = 1
							   AND STL.ScheduledPersonID = @ToSPID
							   AND @FromDutyDate BETWEEN ISNULL(STL.StartDate, @FromDutyDate)
												     AND ISNULL(STL.EndDate,@FromDutyDate)
							)
				 BEGIN
				   SET @ToIsFreelancer = 1
				 END				

			    IF ( @vIsShiftleader = 0 AND @ToIsFreelancer = 0
				     AND ( ISNULL(@ToIsHomeTeam,1) = 0
					   and ( ISNULL(@ToMarkWIAD,0) = 0 AND ISNULL(@ToMarkActual,0) = 0)) )
				BEGIN
				  THROW 51012, 'It is not possible to swap a duty with one belonging to another team ', 1;
				END				

				    INSERT INTO @TempHistory
							(           HistoryID,
										historytype,
										attributeid,
										HistorySubType,
										CreateDateTime,
										userid,
										history
							)
					SELECT ht.HistoryID,
					       ht.HistoryType,
					       ht.AttributeID,
						   ht.HistorySubType,
						   ht.[datetime],
						   ht.userid,
						   ht.history
				    from History HT
				   where AttributeID in ( @FromID ,@ToID)

				  INSERT INTO @TempHistory(historyid,AttributeID, HistorySubType,ActionType)
                  SELECT historyid,
				         case when AttributeID = @FromID then @ToID else @FromID end as AttributeID,
						 HistorySubType,
						 'U'
				    from @TempHistory
				   WHERE HistorySubType = 'DH'

				    INSERT INTO @TempHistory
							(
										historytype,
										attributeid,
										HistorySubType,
										CreateDateTime,
										userid,
										history,
										ActionType
							)
					SELECT ht.HistoryType,
					       case when ht.AttributeID = @FromID then @ToID else @FromID end as AttributeID,
						   'DH',
						   ht.CreateDateTime,
						   ht.userid,
						   ht.history,
						   'I'
				    from @TempHistory HT
				   WHERE ISNULL(HT.HistorySubType,'CH') = 'CH'

				 UPDATE @TempHistory
				    SET HistorySubType ='PH',
					    ActionType = 'U'
				   WHERE ISNULL(HistorySubType,'CH') = 'CH'

				    INSERT INTO @TempHistory
							(
										historytype,
										attributeid,
										HistorySubType,
										CreateDateTime,
										userid,
										history,
										ActionType
							)
					SELECT ht.id AS historytype,
						   al.id AS attributeid,
						   CASE
							 WHEN tal.dutyname = 'U' THEN 'PH'
							 ELSE 'CH'
						   END   AS HistorySubType,
						   getdate(),
						   @vuserID,
						   'Modified '
						   + ' On ' + FORMAT(Getdate(),'dd/MM/yyyy') + ' '
                               + FORMAT(Getdate(),'HH:mm')
						   + ' By ' + @vname + ', Drag and Drop (Swapped duty ['
						   + AL.dutyname +'] on '+ AL.DisplayName + ' to ['
						   + TAL.dutyname +'] from ' + TAL.DisplayName +')',
						   'I'
					FROM   @TempAllocations AL
					INNER JOIN @TempAllocations TAL ON AL.ID = TAL.SwapID,
						   (SELECT id
							FROM   HistoryTypes
							WHERE  historytype = 'AllocationDuty') HT

					INSERT INTO @TempHistory ( historytype,
								attributeid,
								HistorySubType,
								CreateDateTime,
								userid,
								history,
								ActionType )
					SELECT ht.id AS historytype,
							AL.ID AS attributeid,
							'PH' AS HistorySubType,
							getdate(),
							@vuserID,
							'Over12 was Removed by system '+
							+ ' On ' + FORMAT(Getdate(),'dd/MM/yyyy')+' at '
							+ FORMAT(Getdate(),'HH:mm')+'.',
							'I'
						FROM @TempAllocations AL
						INNER JOIN HistoryTypes HT ON 1=1
						WHERE MarkOverTwelve in (0,1)
						AND HT.historytype = 'AllocationDuty'	
				
                  UPDATE AL
                     SET al.DutyName = TAL.DutyName , al.Duration = TAL.Duration,
					     al.StartTime = TAL.StartTime , al.EndTime = TAL.EndTime ,
				         AL.DutyComments = TAL.DutyComments , AL.BackColour = TAL.BackColour ,
						 al.FontColour = TAL.FontColour , al.AdhocDuty = TAL.AdhocDuty ,
						 al.StartDate = TAL.StartDate , al.EndDate = TAL.EndDate ,
						 al.dutyProgramId = TAL.dutyProgramId , 
						 al.dutyProgramId2 = TAL.dutyProgramId2 , 
						 al.dutyProgramId3 = TAL.dutyProgramId3 , 
						 al.dutyProgramId4 = TAL.dutyProgramId4 , 
						 al.dutyProgramId5 = TAL.dutyProgramId5 , 
						 al.dutyProgramId6 = TAL.dutyProgramId6 , 
						 al.dutyBreakTime = TAL.dutyBreakTime ,
						 al.dutyColorId = TAL.dutyColorId , al.MasterDutyId = TAL.MasterDutyId,
						 al.isEdited = tal.isEdited,
						 al.aftermidnight = tal.aftermidnight, 
						 al.isAttention = tal.isAttention,
						 al.isRequest = tal.isRequest,
						 al.markactual = CASE WHEN AL.SchedulingPersonID = @FromSPID 
						                       AND @FromIsFreelancer = 1
											   AND TAL.DutyName = 'U' THEN 0
											  WHEN AL.SchedulingPersonID = @ToSPID 
						                       AND @ToIsFreelancer = 1
											   AND TAL.DutyName = 'U' THEN 0
						                      WHEN AL.IsHomeTeam = 0 
						                       AND ISNULL(AL.MarkWIAD,0) = 0 
						                      THEN 1 ELSE al.markactual END,
						 al.MarkOverTwelve = case when CAST(tal.Duration AS FLOAT)/CAST(3600 AS FLOAT) > 12
						                           and isnull(tal.IsOverrideOver12,1) = 1
						                          then -1 else 9 end,
						 al.OverTwelveHrs = 0, al.IsOverseasOverTwelve = 0,
						 al.DutyTeamID = case when ISNULL(al.ishometeam,1) = 0 AND TAL.DutyName <> 'U' 
						                      then al.SchedulingTeamId else 0 end,
						 al.IsNeedCovering = tal.IsNeedCovering,
						 al.IsOverrideOver12 = tal.IsOverrideOver12,
						 al.isDutyEditedPostWeek = tal.isDutyEditedPostWeek
                   FROM  @TempAllocations AL
				   INNER JOIN @TempAllocations TAL ON AL.ID = TAL.SwapID
				   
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
									isDutyEditedPostWeek)	
				 SELECT AL.ID,
				        0 as SwapID,
				        al.DutyName, al.Duration, al.StartTime, al.EndTime,
				        AL.DutyComments, AL.BackColour, al.FontColour, al.AdhocDuty,
						al.StartDate, al.EndDate, al.dutyProgramId, 
						al.dutyProgramId2, al.dutyProgramId3, al.dutyProgramId4, 
						al.dutyProgramId5, al.dutyProgramId6,						
						al.dutyBreakTime,
						al.dutyColorId, al.MasterDutyId, al.MarkWIAD, al.MarkActual,
						al.IsHomeTeam, al.SchedulingPersonID, al.SchedulingTeamId,
						al.DutyTeamID, al.weeknumber, al.iday, al.DutyDate,
						al.aftermidnight, al.isAttention, al.isRequest,
						al.MarkOverTwelve, al.MarkedOvertime,
						CASE WHEN @vIsShiftleader = 1 THEN @vIsShiftleader ELSE al.isEdited END AS isEdited,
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
						al.isDutyEditedPostWeek
				   FROM Allocations AL (nolock)
			      INNER JOIN ScheduledPeople AS sp (nolock) ON AL.schedulingpersonid  = sp.scheduledpersonid
				  INNER JOIN ScheduledPersonTeam_LINK SL ON SL.ScheduledPersonID = SP.ScheduledPersonID
				                                        AND SL.TeamID = AL.SchedulingTeamId
			       LEFT JOIN StaffDetails sd (nolock) ON sd.staffid = sp.staffdetailsid
				  WHERE AL.ID not in( @FromID ,@ToID)
				    AND AL.SchedulingPersonID in ( @FromSPID, @ToSPID)
					AND AL.weeknumber =  @vweeknumber
					AND AL.iday = @FromIDay	
					AND SL.scheduledType = 1
					AND AL.DutyDate between SL.StartDate AND SL.EndDate		   


					  UPDATE AL
						 SET al.DutyName = TAL.DutyName , al.Duration = TAL.Duration,
							 al.StartTime = TAL.StartTime , al.EndTime = TAL.EndTime ,
							 AL.DutyComments = TAL.DutyComments , AL.BackColour = TAL.BackColour ,
							 al.FontColour = TAL.FontColour , al.AdhocDuty = TAL.AdhocDuty ,
							 al.StartDate = TAL.StartDate , al.EndDate = TAL.EndDate ,
							 al.aftermidnight = TAL.aftermidnight,
							 al.dutyProgramId = TAL.dutyProgramId , 
							 al.dutyProgramId2 = TAL.dutyProgramId2 , 
							 al.dutyProgramId3 = TAL.dutyProgramId3 , 
							 al.dutyProgramId4 = TAL.dutyProgramId4 , 
							 al.dutyProgramId5 = TAL.dutyProgramId5 , 
							 al.dutyProgramId6 = TAL.dutyProgramId6 , 							 
							 al.dutyBreakTime = TAL.dutyBreakTime ,
							 al.dutyColorId = TAL.dutyColorId , al.MasterDutyId = TAL.MasterDutyId,
							 al.isEdited = tal.isEdited, 
							 al.DutyTeamID = CASE WHEN TAL.DutyName <> 'U' THEN TAL.SchedulingTeamID ELSE NULL END,
						     al.markactual = tal.markactual,
							 al.MarkOverTwelve = tal.MarkOverTwelve,
						     al.OverTwelveHrs = tal.OverTwelveHrs, 
							 al.IsOverseasOverTwelve = tal.IsOverseasOverTwelve,
							 al.IsOverrideOver12 = tal.IsOverrideOver12,
							 al.isDutyEditedPostWeek = tal.isDutyEditedPostWeek
					   FROM  @TempAllocations AL
					   INNER JOIN @TempAllocations TAL
				               ON AL.SchedulingPersonID = TAL.SchedulingPersonID
							  AND AL.weeknumber = TAL.weeknumber 
							  AND AL.iday = TAL.iday							 
					   WHERE AL.ID NOT IN ( @FromID, @ToID)
					     AND TAL.ID IN ( @FromID, @ToID)

                   INSERT INTO @TempAllocationsJobs (ID, SwapID )
				   SELECT ID,
                          CASE when AllocationID = @FromID then @ToID else @FromID end as SwapID
				     FROM Allocations_Jobs
					WHERE AllocationID in ( @FromID ,@ToID)

				   UPDATE AJ
				      SET AJ.AllocationID=TAJ.SwapID
                     FROM Allocations_Jobs AJ
				    INNER JOIN @TempAllocationsJobs TAJ ON AJ.ID = TAJ.ID
						   
                  UPDATE AL
                     SET al.DutyName = TAL.DutyName , al.Duration = TAL.Duration,
					     al.StartTime = TAL.StartTime , al.EndTime = TAL.EndTime ,
				         AL.DutyComments = TAL.DutyComments , AL.BackColour = TAL.BackColour ,
						 al.FontColour = TAL.FontColour , al.AdhocDuty = TAL.AdhocDuty ,
						 al.StartDate = TAL.StartDate , al.EndDate = TAL.EndDate ,
						 al.dutyProgramId = TAL.dutyProgramId , 
						 al.dutyProgramId2 = TAL.dutyProgramId2 , 
						 al.dutyProgramId3 = TAL.dutyProgramId3 , 
						 al.dutyProgramId4 = TAL.dutyProgramId4 , 
						 al.dutyProgramId5 = TAL.dutyProgramId5 , 
						 al.dutyProgramId6 = TAL.dutyProgramId6 , 						 
						 al.dutyBreakTime = TAL.dutyBreakTime ,
						 al.dutyColorId = TAL.dutyColorId , al.MasterDutyId = TAL.MasterDutyId,
						 al.isEdited = tal.isEdited,
						 al.aftermidnight = tal.aftermidnight, 
						 al.isAttention = tal.isAttention,
						 al.isRequest = tal.isRequest,
						 al.markactual = tal.markactual,
						 al.MarkOverTwelve = tal.MarkOverTwelve,
						 al.OverTwelveHrs = tal.OverTwelveHrs, 
						 al.IsOverseasOverTwelve = tal.IsOverseasOverTwelve,
						 al.DutyTeamID = tal.DutyTeamID,
						 al.IsNeedCovering = tal.IsNeedCovering,
						 al.IsOverrideOver12 = tal.IsOverrideOver12,
						 al.MarkedOvertime = 0,
						 al.MannualOThours = 0,
						 al.BaseCode = 1,
						 al.isDutyEditedPostWeek = tal.isDutyEditedPostWeek,
						 al.UpdatedBy = @vuserID, 
						 al.UpdatedDate = getutcdate()
                   FROM  Allocations AL
				   INNER JOIN @TempAllocations TAL ON AL.ID = TAL.ID	
				   
						INSERT INTO History ( historytype,
								  attributeid,
								  HistorySubType,
								  [datetime],
								  userid,
								  history )	
						SELECT historytype,
								  attributeid,
								  HistorySubType,
								  CreateDateTime,
								  userid,
								  history
						  FROM @TempHistory	
						  WHERE ActionType ='I'
						  
				  update HT
                     set HT.AttributeID = THT.AttributeID,
					     HT.HistorySubType = THT.HistorySubType
				    from History HT
				   inner join @TempHistory AS THT on HT.historyid = THT.historyid
				   WHERE THT.ActionType='U'							  	   					   

				   IF(@vIsShiftleader = 1)
				   BEGIN
						delete from ChargingDutyMapping_Link where AllocationId = @FromID
				   END

			   EXEC	@return_value = usp_UpdateWTD @FromID, @pNetLogin
			   EXEC	@return_value = usp_UpdateWTD @ToID, @pNetLogin

      /* IF ( @@TRANCOUNT	> 0 )
	    BEGIN
         COMMIT  TRANSACTION
		END	*/

				SELECT '' AS errorMessage, 1 AS spStatus

		   END
        
		------------------------------------------------
		-- Assign Duties from Unallocted to Allocted
		------------------------------------------------		   
		   
           IF  (@EditType = 'ASSIGN')
		   BEGIN

			    IF (@FromID IS NULL OR @ToID IS NULL )
				BEGIN

				  THROW 51020, 'From ID and To ID Cannot be NULL', 1;

				END
				IF ( @vIsShiftleader != 1 AND @IsShiftleader is not null)
				BEGIN
					IF EXISTS(select 1 from ChargingDutyMapping_Link where AllocationId = @ToID)
					BEGIN
						THROW 51000, 'This duty cannot be deleted/swapped as it has one or more Charging records associated with it. 
						Please remove the Charging records before trying to delete', 1;
					END
				END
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
									IsOverrideOver12,
									isDutyEditedPostWeek)
				 SELECT AL.ID,
				        case when AL.ID = @FromID then @ToID else @FromID end as SwapID,
				        al.DutyName, al.Duration, al.StartTime, al.EndTime,
				        AL.DutyComments, AL.BackColour, al.FontColour, al.AdhocDuty,
						al.StartDate, al.EndDate, al.dutyProgramId, 
						al.dutyProgramId2, al.dutyProgramId3, al.dutyProgramId4, 
						al.dutyProgramId5, al.dutyProgramId6,						
						al.dutyBreakTime,
						al.dutyColorId, al.MasterDutyId, al.MarkWIAD, al.MarkActual,
						al.IsHomeTeam, al.SchedulingPersonID, al.SchedulingTeamId,
						al.DutyTeamID, al.weeknumber, al.iday, al.DutyDate,
						al.aftermidnight, al.isAttention, al.isRequest,
						al.MarkOverTwelve, al.MarkedOvertime,
						CASE WHEN @vIsShiftleader = 1 THEN @vIsShiftleader ELSE al.isEdited END AS isEdited,					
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
						AL.IsOverrideOver12,
						isDutyEditedPostWeek
				   FROM Allocations AL (nolock)
			       LEFT JOIN ScheduledPeople AS sp (nolock) ON AL.schedulingpersonid  = sp.scheduledpersonid
			       LEFT JOIN StaffDetails sd (nolock) ON sd.staffid = sp.staffdetailsid
				  WHERE AL.ID in( @FromID ,@ToID)

				IF ( SELECT count(1) from @TempAllocations ) < 2
				 BEGIN
				   THROW 51021, 'There is problem with the data. Underlying data has been modified. Please refresh the page and try again.', 1;
				 END;

				 SELECT @FromIDay        = al.iday,
				        @FromIsHomeTeam  = al.IsHomeTeam,
						@FromMarkWIAD    = al.MarkWIAD,
						@FromMarkActual  = al.MarkActual,
						@FromDutyName    = al.DutyName	,
						@FromDutyDate    = al.DutyDate,
						@FromStartTime   = AL.StartTime,
						@FromEndTime     = AL.EndTime,
						@vweeknumber     = AL.WeekNumber
				   FROM @TempAllocations AL
				  WHERE AL.ID = @FromID

				 SELECT @ToIDay           = al.iday,
				        @ToIsHomeTeam     = al.IsHomeTeam,
						@ToMarkWIAD       = al.MarkWIAD,
						@ToMarkActual     = al.MarkActual,
						@ToDutyName       = al.DutyName,
						@ToDutyTeamID     =  al.DutyTeamID,
						@SchedulingTeamID =  al.SchedulingTeamID,
						@ToSPID           =  AL.SchedulingPersonID,
						@ToDutyDate       =  al.DutyDate,
						@ToDuration       =  al.duration,
						@StartTime        =  AL.StartTime,
						@EndTime           = AL.EndTime,
						@ToDisplayName     = Al.DisplayName,
						@ToLeaveStartTime  = AL.LeaveStartTime,
						@ToLeaveEndTime    = AL.LeaveEndTime,
						@ToLeaveID         = AL.LeaveID
				   FROM @TempAllocations AL
				  WHERE AL.ID = @ToID

			    IF ( @ToDutyDate <> @FromDutyDate )
				BEGIN
				  THROW 51022, 'Cannot SWAP Duty with different Duty Date ', 1;
				END;

                IF (  ISNULL(@ToLeaveStartTime,0) > 0 OR ISNULL(@ToLeaveEndTime,0) > 0 )
				 BEGIN
				   THROW 51022, 'You cannot swap/assign duty containing part day leave', 1;
				 END;

                IF ( ISNULL(@ToLeaveID,0) = 0  )
				 BEGIN
				   select @ToLeaveStartTime = LeaveStartTime,
				          @ToLeaveEndTime = LeaveEndTime
				    from LeaveApplications 
				   where SchedulingPersonID = @ToSPID
				     and dDate = @ToDutyDate
					 and Deleted = 0 
				 END;

                IF (  ISNULL(@ToLeaveStartTime,0) > 0 OR ISNULL(@ToLeaveEndTime,0) > 0 )
				 BEGIN
				   THROW 51023, 'You cannot swap/assign duty containing part day leave', 1;
				 END;

				IF ( ISNULL(@FromStartTime,0) > 0 OR ISNULL(@FromEndTime,0) > 0)
				 BEGIN

					SELECT @IsDutyOverLap = IsDutyOverLap,
						   @prevOverlapMsg = PrevDayOvrlapMsg,
						   @nextOverlapMsg = NextDayOvrlapMsg
					  FROM ufn_check_DutyOverLap(@FromDutyDate, @ToSPID,@FromStartTime,@FromEndTime )

					SET @OvreLapMsg = ISNULL(@prevOverlapMsg,'')+' '+ISNULL(@nextOverlapMsg,'')

					IF ( @IsDutyOverLap = 1 )
					 BEGIN
					  THROW 51001, @OvreLapMsg, 1;
					 END;
               END;

				IF NOT EXISTS (	SELECT 1
								  FROM ScheduledPersonTeam_LINK STL (nolock)
								 WHERE STL.TeamID = @SchedulingTeamID
								   AND STL.ScheduledPersonID = @ToSPID
								   AND STL.scheduledType = 1
								   AND @ToDutyDate BETWEEN ISNULL(STL.StartDate, @ToDutyDate)
														AND ISNULL(STL.EndDate,@ToDutyDate)
                              )
				 BEGIN
				   THROW 51023, 'Scheduled Person Not assigned in this Team on this Day ', 1;
				 END;

			    IF ( ISNULL(@ToDutyTeamID,0) <> 0 AND ( ISNULL(@ToDutyTeamID,0) <>  @SchedulingTeamID )  )
				BEGIN
				  IF ( @vIsShiftleader = 0 )
                   BEGIN
				     THROW 51024, 'It is not possible to swap a duty with one belonging to another team ', 1;
				   END
				  IF ( @vIsShiftleader = 1 AND ISNULL(@ToDuration,0) <> 0 )
                   BEGIN
				     THROW 51024, 'It is not possible to swap a duty with one belonging to another team ', 1;
				   END
				END

			    IF ( @vIsShiftleader = 0 AND (ISNULL(@ToIsHomeTeam,1) = 1
					   and ( ISNULL(@ToMarkWIAD,0) = 1 or ISNULL(@ToMarkActual,0) = 1) ) )
				BEGIN
				  THROW 51025, 'This Scheduled Person is assigned to a different team on this day', 1;
				END

				IF EXISTS ( SELECT TOP 1 STL.ScheduledPersonID
			                  FROM ScheduledPersonTeam_LINK AS STL (nolock)
						     INNER JOIN schedulingTeams ST (nolock) ON ST.schedulingTeamId = STL.TeamID
						     WHERE ST.schedulingTeamName in ('Other BBC', 'Freelancers','Apprentices')
							   AND STL.ScheduledPersonID = @ToSPID
						       AND STL.IsHomeTeam = 1
							   AND @FromDutyDate BETWEEN ISNULL(STL.StartDate, @FromDutyDate)
												     AND ISNULL(STL.EndDate,@FromDutyDate)
							)
				 BEGIN
				   SET @IsFreelancer = 1
				 END

			    IF ( @vIsShiftleader = 0 AND @IsFreelancer = 0
				     AND ( ISNULL(@ToIsHomeTeam,1) = 0
					   and ( ISNULL(@ToMarkWIAD,0) = 0 AND ISNULL(@ToMarkActual,0) = 0) ) )
				BEGIN
				  THROW 51027, 'This Scheduled Person is assigned to a different team on this day ', 1;
				END

                IF (    UPPER(@Todutyname) like '%SICK%'
				     OR UPPER(@Todutyname) like '%ABSENT%'
			  	     OR UPPER(@Todutyname) like '%LEAVE%' )
                BEGIN
				  THROW 51026, 'Cannot assign a Duty to Absent/Sick/Leave Days ', 1;
                END
				
					INSERT INTO @TempHistory ( historytype,
							  attributeid,
							  HistorySubType,
							  CreateDateTime,
							  userid,
							  history,
							  ActionType )
					SELECT ht.id AS historytype,
						   AL.ID AS attributeid,
						   'PH' AS HistorySubType,
						   getdate(),
						   @vuserID,
						   'Over12 was Removed by system '+
						   + ' On ' + FORMAT(Getdate(),'dd/MM/yyyy')+' at '
						   + FORMAT(Getdate(),'HH:mm')+'.',
						   'I'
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
										history
							)
					SELECT ht.HistoryID,
					       ht.HistoryType,
					       ht.AttributeID,
						   ht.HistorySubType,
						   ht.[datetime],
						   ht.userid,
						   ht.history
				    from History HT
				   where AttributeID in ( @FromID ,@ToID)

				  INSERT INTO @TempHistory(historyid,AttributeID, HistorySubType,ActionType)
                  SELECT historyid,
				         case when AttributeID = @FromID then @ToID else @FromID end as AttributeID,
						 HistorySubType,
						 'U'
				    from @TempHistory
				   WHERE HistorySubType = 'DH'

				    INSERT INTO @TempHistory
							(
										historytype,
										attributeid,
										HistorySubType,
										CreateDateTime,
										userid,
										history,
										ActionType
							)
					SELECT ht.HistoryType,
					       case when ht.AttributeID = @FromID then @ToID else @FromID end as AttributeID,
						   'DH',
						   ht.CreateDateTime,
						   ht.userid,
						   ht.history,
						   'I'
				    from @TempHistory HT
				   WHERE ISNULL(HT.HistorySubType,'CH') = 'CH'

				 UPDATE @TempHistory
				    SET HistorySubType ='PH',
					    ActionType = 'U'
				   WHERE ISNULL(HistorySubType,'CH') = 'CH'				   			   

				    INSERT INTO @TempHistory
							(
										historytype,
										attributeid,
										HistorySubType,
										CreateDateTime,
										userid,
										history,
										ActionType
							)
					SELECT ht.id AS historytype,
						   al.id AS attributeid,
						   'CH' as HistorySubType,
						   getdate(),
						   @vuserID,
						   'Modified'
						   + ' On ' + FORMAT(Getdate(),'dd/MM/yyyy') + ' '
                           + FORMAT(Getdate(),'HH:mm')
                           + ' By ' + @vname + ', Allocated from UnAllocated Duties to '
						   + AL.DisplayName
						   + ' (Swapped '
						   + AL.dutyname+' to '+TAL.dutyname+ ' )',
						   'I'
					FROM   @TempAllocations AL
					INNER JOIN @TempAllocations TAL ON AL.ID = TAL.SwapID,
						   (SELECT id
							FROM   HistoryTypes
							WHERE  historytype = 'AllocationDuty') HT
                    WHERE AL.ID = @ToID					   

                  UPDATE AL
                     SET al.DutyName = TAL.DutyName , al.Duration = TAL.Duration,
					     al.StartTime = TAL.StartTime , al.EndTime = TAL.EndTime ,
				         AL.DutyComments = TAL.DutyComments , AL.BackColour = TAL.BackColour ,
						 al.FontColour = TAL.FontColour , al.AdhocDuty = TAL.AdhocDuty ,
						 al.StartDate = TAL.StartDate , al.EndDate = TAL.EndDate ,
						 al.dutyProgramId = TAL.dutyProgramId , 
						 al.dutyProgramId2 = TAL.dutyProgramId2 , 
						 al.dutyProgramId3 = TAL.dutyProgramId3 , 
						 al.dutyProgramId4 = TAL.dutyProgramId4 , 
						 al.dutyProgramId5 = TAL.dutyProgramId5 , 
						 al.dutyProgramId6 = TAL.dutyProgramId6 , 						 
						 al.dutyBreakTime = TAL.dutyBreakTime ,
						 al.dutyColorId = TAL.dutyColorId , al.MasterDutyId = TAL.MasterDutyId,
						 al.isEdited = tal.isEdited, al.isRequest = tal.isRequest,
						 al.aftermidnight = tal.aftermidnight, 
						 al.isAttention = tal.isAttention,
						 al.markactual = CASE WHEN AL.IsHomeTeam = 0 AND ISNULL(AL.MarkWIAD,0) = 0 
						                      THEN 1 ELSE al.markactual END,						 
						 al.MarkOverTwelve = case when CAST(tal.Duration AS FLOAT)/CAST(3600 AS FLOAT) > 12
						                           and isnull(tal.IsOverrideOver12,1) = 1
						                          then -1 else 9 end,
						 al.OverTwelveHrs = 0, al.IsOverseasOverTwelve = 0,
						 al.DutyTeamID = case when ISNULL(al.ishometeam,1) = 0
						                      then al.SchedulingTeamId else NULL end,
						 al.IsNeedCovering = tal.IsNeedCovering,
						 al.IsOverrideOver12 = tal.IsOverrideOver12,
						 al.isDutyEditedPostWeek = tal.isDutyEditedPostWeek
                   FROM  @TempAllocations AL
				   INNER JOIN @TempAllocations TAL ON AL.ID = TAL.SwapID				   
				   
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
									isDutyEditedPostWeek)	
				 SELECT AL.ID,
				        0 as SwapID,
				        al.DutyName, al.Duration, al.StartTime, al.EndTime,
				        AL.DutyComments, AL.BackColour, al.FontColour, al.AdhocDuty,
						al.StartDate, al.EndDate, al.dutyProgramId, 
						al.dutyProgramId2, al.dutyProgramId3, al.dutyProgramId4, 
						al.dutyProgramId5, al.dutyProgramId6,						
						al.dutyBreakTime,
						al.dutyColorId, al.MasterDutyId, al.MarkWIAD, al.MarkActual,
						al.IsHomeTeam, al.SchedulingPersonID, al.SchedulingTeamId,
						al.DutyTeamID, al.weeknumber, al.iday, al.DutyDate,
						al.aftermidnight, al.isAttention, al.isRequest,
						al.MarkOverTwelve, al.MarkedOvertime,
						CASE WHEN @vIsShiftleader = 1 THEN @vIsShiftleader ELSE al.isEdited END AS isEdited,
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
						al.isDutyEditedPostWeek
				   FROM Allocations AL (nolock)
			      INNER JOIN ScheduledPeople AS sp (nolock) ON AL.schedulingpersonid  = sp.scheduledpersonid
				  INNER JOIN ScheduledPersonTeam_LINK SL ON sl.ScheduledPersonID =sp.ScheduledPersonID
				                                        AND sl.TeamID =al.SchedulingTeamId
			       LEFT JOIN StaffDetails sd (nolock) ON sd.staffid = sp.staffdetailsid
				  WHERE AL.DutyDate between SL.StartDate and SL.EndDate
				    AND AL.ID not in( @FromID ,@ToID)
				    AND AL.SchedulingPersonID = @ToSPID
					AND AL.weeknumber =  @vweeknumber
					AND AL.iday = @FromIDay	
					AND SL.scheduledType = 1
					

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
							 al.isEdited = tal.isEdited, al.DutyTeamID = TAL.SchedulingTeamID,
						     al.markactual = tal.markactual,
							 al.MarkOverTwelve = tal.MarkOverTwelve,
						     al.OverTwelveHrs = tal.OverTwelveHrs, 
							 al.IsOverseasOverTwelve = tal.IsOverseasOverTwelve,
							 al.IsOverrideOver12 = tal.IsOverrideOver12,
							 al.isDutyEditedPostWeek = tal.isDutyEditedPostWeek
					   FROM  @TempAllocations AL
					   INNER JOIN @TempAllocations TAL
				               ON AL.SchedulingPersonID = TAL.SchedulingPersonID
							  AND AL.weeknumber = TAL.weeknumber 
							  AND AL.iday = TAL.iday							 
					   WHERE AL.ID <> @ToID
					     AND TAL.ID = @ToID

                   INSERT INTO @TempAllocationsJobs (ID, SwapID )					   
				   SELECT ID,
                          CASE when AllocationID = @FromID then @ToID else @FromID end as SwapID
				     FROM Allocations_Jobs
					WHERE AllocationID in ( @FromID ,@ToID)

				   UPDATE AJ
				      SET AJ.AllocationID=TAJ.SwapID
                     FROM Allocations_Jobs AJ
				    INNER JOIN @TempAllocationsJobs TAJ ON AJ.ID = TAJ.ID

                   IF ( ISNULL(@ToDuration,0) > 0  AND ( ISNULL(@StartTime,0) > 0 OR ISNULL(@EndTime,0) > 0 ))
				    BEGIN

							INSERT INTO @TempHistory
									(
												historytype,
												attributeid,
												HistorySubType,
												CreateDateTime,
												userid,
												history,
												ActionType
									)
							SELECT ht.id AS historytype,
								   al.id AS attributeid,
								   'DH' as HistorySubType,
								   getdate(),
								   @vuserID,
								   'Modified '
						           + ' On ' + FORMAT(Getdate(),'dd/MM/yyyy') + ' '
                                       + FORMAT(Getdate(),'HH:mm')
								   + ' By ' + @vname + ', Drag and Drop from Allocated Duties ( Swapped '
								   + TAL.dutyname+' to '+ AL.dutyname
								   + ' from '
								   + tal.DisplayName
								   +' )', 'I'
							FROM   @TempAllocations AL
							INNER JOIN @TempAllocations TAL ON AL.ID = TAL.SwapID,
								   (SELECT id
									FROM   HistoryTypes
									WHERE  historytype = 'AllocationDuty') HT
							WHERE AL.ID = @FromID

				    END
                   ELSE
                    BEGIN

					  DELETE History WHERE AttributeID = @FromID and HistoryID not in (
					         select HistoryID 
							  from @TempHistory
							 where ActionType ='U')

					  DELETE @TempHistory WHERE AttributeID = @FromID

					  DELETE Allocations WHERE id =	@FromID

                    END

                  UPDATE AL
                     SET al.DutyName = TAL.DutyName , al.Duration = TAL.Duration,
					     al.StartTime = TAL.StartTime , al.EndTime = TAL.EndTime ,
				         AL.DutyComments = TAL.DutyComments , AL.BackColour = TAL.BackColour ,
						 al.FontColour = TAL.FontColour , al.AdhocDuty = TAL.AdhocDuty ,
						 al.StartDate = TAL.StartDate , al.EndDate = TAL.EndDate ,
						 al.dutyProgramId = TAL.dutyProgramId , 
						 al.dutyProgramId2 = TAL.dutyProgramId2 , 
						 al.dutyProgramId3 = TAL.dutyProgramId3 , 
						 al.dutyProgramId4 = TAL.dutyProgramId4 , 
						 al.dutyProgramId5 = TAL.dutyProgramId5 , 
						 al.dutyProgramId6 = TAL.dutyProgramId6 , 						 
						 al.dutyBreakTime = TAL.dutyBreakTime ,
						 al.dutyColorId = TAL.dutyColorId , al.MasterDutyId = TAL.MasterDutyId,
						 al.isEdited = tal.isEdited,
						 al.aftermidnight = tal.aftermidnight, 
						 al.isAttention = tal.isAttention,
						 al.isRequest = tal.isRequest,
						 al.markactual = tal.markactual,
						 al.MarkOverTwelve = tal.MarkOverTwelve,
						 al.OverTwelveHrs = tal.OverTwelveHrs, 
						 al.IsOverseasOverTwelve = tal.IsOverseasOverTwelve,
						 al.DutyTeamID = tal.DutyTeamID,
						 al.PersonComments = CASE WHEN AL.ID = @FromID THEN NULL ELSE al.PersonComments END,
						 al.IsNeedCovering = tal.IsNeedCovering,
						 al.isActive = case when isnull(al.SchedulingPersonID,0) = 0 and tal.IsNeedCovering = 0 
						                    then 0 else 1 end ,
						 al.IsOverrideOver12 = tal.IsOverrideOver12,
						 al.MarkedOvertime = 0,
						 al.MannualOThours = 0,
						 al.BaseCode = 1,
						 al.isDutyEditedPostWeek = tal.isDutyEditedPostWeek,
						 al.UpdatedBy = @vuserID, 
						 al.UpdatedDate = getutcdate()
                   FROM  Allocations AL
				   INNER JOIN @TempAllocations TAL ON AL.ID = TAL.ID	
				   
						INSERT INTO History ( historytype,
								  attributeid,
								  HistorySubType,
								  [datetime],
								  userid,
								  history )	
						SELECT historytype,
								  attributeid,
								  HistorySubType,
								  CreateDateTime,
								  userid,
								  history
						  FROM @TempHistory	
						  WHERE ActionType ='I'
						  
				  update HT
                     set HT.AttributeID = THT.AttributeID,
					     HT.HistorySubType = THT.HistorySubType
				    from History HT
				   inner join @TempHistory AS THT on HT.historyid = THT.historyid
				   WHERE THT.ActionType='U'		
				   				   								 
				   IF(@vIsShiftleader = 1)
				   BEGIN
						delete from ChargingDutyMapping_Link where AllocationId = @ToID
				   END

			   EXEC	@return_value = usp_UpdateWTD @ToID, @pNetLogin

      /* IF ( @@TRANCOUNT	> 0 )
	    BEGIN
         COMMIT  TRANSACTION
		END	*/

		        SELECT '' AS errorMessage, 1 AS spStatus

		   END

		------------------------------------------------
		-- Unassign Duties from allocated to Unallocated
		------------------------------------------------			   

           IF  (@EditType = 'UNASSIGN')
 		    BEGIN

			    IF (@FromID IS NULL )
				BEGIN
				  THROW 51030, 'From ID Cannot be NULL', 1;
				END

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
									IsOverrideOver12,
									isDutyEditedPostWeek)
				 SELECT AL.ID,
				        0 SwapID,
				        al.DutyName, al.Duration, al.StartTime, al.EndTime,
				        AL.DutyComments, AL.BackColour, al.FontColour, al.AdhocDuty,
						al.StartDate, al.EndDate, al.dutyProgramId, 
						al.dutyProgramId2, al.dutyProgramId3, al.dutyProgramId4, 
						al.dutyProgramId5, al.dutyProgramId6,						
						al.dutyBreakTime,
						al.dutyColorId, al.MasterDutyId, al.MarkWIAD, al.MarkActual,
						al.IsHomeTeam, al.SchedulingPersonID, al.SchedulingTeamId,
						al.DutyTeamID, al.weeknumber, al.iday, al.DutyDate,
						al.aftermidnight, al.isAttention, al.isRequest,
						al.MarkOverTwelve, al.MarkedOvertime,
						CASE WHEN @vIsShiftleader = 1 THEN @vIsShiftleader ELSE al.isEdited END AS isEdited,										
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
						al.LeaveID,
						al.IsNeedCovering,
						al.IsOverrideOver12,
						al.isDutyEditedPostWeek
				   FROM Allocations AL (nolock)
			       LEFT JOIN ScheduledPeople AS sp (nolock) ON AL.schedulingpersonid  = sp.scheduledpersonid
			       LEFT JOIN StaffDetails sd (nolock) ON sd.staffid = sp.staffdetailsid
				  WHERE AL.ID = @FromID

				IF ( SELECT count(1) from @TempAllocations ) < 1
				 BEGIN
				   THROW 51031, 'There is problem with the data. Underlying data has been modified. Please refresh the page and try again.', 1;
				 END;

				 SELECT @FromIDay = al.iday,
				        @FromIsHomeTeam  = al.IsHomeTeam,
						@FromMarkWIAD  = al.MarkWIAD,
						@FromMarkActual = al.MarkActual,
						@FromDutyName = al.DutyName,
						@SchedulingTeamID = al.SchedulingTeamID,
						@DutyTeamID = al.DutyTeamID,
						@FromDuration = AL.Duration,
						@FromSPID = AL.SchedulingPersonID,
						@vweeknumber = AL.WeekNumber,
						@FromDutyDate = AL.DutyDate,
						@FromLeaveStartTime = AL.LeaveStartTime,
						@FromLeaveEndTime = AL.LeaveEndTime,
						@FromLeaveID = AL.LeaveID
				   FROM @TempAllocations AL

                IF (    ISNULL(@FromLeaveStartTime,0) > 0 OR ISNULL(@FromLeaveEndTime,0) > 0  )				     
				 BEGIN
				   THROW 51002, 'You cannot unassign duty containing part day leave', 1;
				 END;

                IF ( ISNULL(@FromLeaveID,0) = 0  )
				 BEGIN
				   select @FromLeaveStartTime = LeaveStartTime,
				          @FromLeaveEndTime = LeaveEndTime
				    from LeaveApplications 
				   where SchedulingPersonID = @FromSPID
				     and dDate = @FromDutyDate
					 and Deleted = 0 
				 END;

                IF (    ISNULL(@FromLeaveStartTime,0) > 0 OR ISNULL(@FromLeaveEndTime,0) > 0  )
				 BEGIN
				   THROW 51003, 'You cannot swap/assign duty containing part day leave', 1;
				 END;

			    IF ( ISNULL(@DutyTeamID,0) <> 0 AND ( ISNULL(@DutyTeamID,0) <>  @SchedulingTeamID )  )
				BEGIN
				  THROW 51032, 'Duty Assigned From a different team on this day ', 1;
				END

                IF (    UPPER(@Fromdutyname) like '%ABSENT%'
					 OR UPPER(@Fromdutyname) like '%LEAVE%'
					 OR UPPER(@Fromdutyname) like '%SICK%' )
                BEGIN
				  THROW 51033, 'Cannot Unassign Absent/Sick/Leave Duty ', 1;
                END

			    IF ( @vIsShiftleader = 0 AND ( ISNULL(@FromIsHomeTeam,1) = 1
					   and ( ISNULL(@FromMarkWIAD,0) = 1 or ISNULL(@FromMarkActual,0) = 1) ) )
				BEGIN
				  THROW 51034, 'It is not possible to Unassign a duty belonging to another team', 1;
				END

				IF EXISTS ( SELECT TOP 1 STL.ScheduledPersonID
			                  FROM ScheduledPersonTeam_LINK AS STL (nolock)
						     INNER JOIN schedulingTeams ST (nolock) ON ST.schedulingTeamId = STL.TeamID
						     WHERE ST.schedulingTeamName in ('Other BBC', 'Freelancers','Apprentices')
						       AND STL.IsHomeTeam = 1
							   AND STL.ScheduledPersonID = @FromSPID
							   AND @FromDutyDate BETWEEN ISNULL(STL.StartDate, @FromDutyDate)
												     AND ISNULL(STL.EndDate,@FromDutyDate)
							)
				 BEGIN
				   SET @IsFreelancer = 1
				 END

			    IF ( @vIsShiftleader = 0 AND @IsFreelancer = 0
				      AND ( ISNULL(@FromIsHomeTeam,1) = 0
					   and ( ISNULL(@FromMarkWIAD,0) = 0 AND ISNULL(@FromMarkActual,0) = 0) ) )
				BEGIN
				  THROW 51035, 'It is not possible to Unassign a duty belonging to another team', 1;
				END				

			    IF ( @Fromdutyname = 'U' )
				BEGIN
				  THROW 51036, 'It is not possible to Unassign a unallocated duty', 1;
				END

				INSERT INTO @TempHistory
						(	historyid ,historytype, attributeid, HistorySubType,
							CreateDateTime, userid, history	)
					SELECT HistoryID,historytype, 
					        AttributeID, 
							HistorySubType,
							[datetime] , userid, history
					from History
					where AttributeID = @FromID

                IF ( ISNULL(@FromDuration,0) > 0 )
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
						   dutyProgramId6, dutyBreakTime,
						   dutyColorId, MasterDutyId , SchedulingTeamId,
						   unallocated, isactive, iseditable, isactiveduty,
						   aftermidnight, isAttention, isRequest, isEdited,
						   IsNeedCovering,IsOverrideOver12,
						   isDutyEditedPostWeek,
						   CreatedBy, CreatedDate, UpdatedBy, UpdatedDate
						  )
				   SELECT  AllocationID, WeekNumber, iday, Dutydate,
						   DutyName, Duration, StartTime, EndTime,
				           DutyComments, BackColour, FontColour, AdhocDuty,
						   StartDate, EndDate, dutyProgramId, 
						   dutyProgramId2, dutyProgramId3, 
						   dutyProgramId4, dutyProgramId5, 
					       dutyProgramId6,   dutyBreakTime,
						   dutyColorId, MasterDutyId , SchedulingTeamId,
						   1, 
						   case when IsNeedCovering = 0 then 0 else 1 end as isactive, 
						   1, 1, aftermidnight, isAttention, isRequest,
						   CASE WHEN @vIsShiftleader = 1 THEN @vIsShiftleader ELSE isEdited END AS IsEdited,
						   IsNeedCovering,IsOverrideOver12,
						   isDutyEditedPostWeek,
						   @vuserID, getutcdate(),@vuserID, getutcdate()
					  FROM @TempAllocations

				        SET @NewAllocationID = @@IDENTITY
						SET @AllocationIDNEW = @@IDENTITY

				   UPDATE Allocations_Jobs
				      SET AllocationID = @NewAllocationID
					WHERE AllocationID = @FromID

				   insert into @TempHistory
							(	historyid,historytype, attributeid, HistorySubType,
								CreateDateTime, userid, history,
								ActionType	)
					  SELECT historyid,
					         historytype, 
					         @NewAllocationID, 
							 HistorySubType,
							 CreateDateTime, 
							 userid, 
							 history,
							 'U'
						from @TempHistory
					   where HistorySubType = 'DH'

				   insert into @TempHistory
							(	historyid,historytype, attributeid, HistorySubType,
								CreateDateTime, userid, history,
								ActionType	)
					  SELECT historyid,
					         historytype, 
					         @NewAllocationID, 
							 'DH',
							 CreateDateTime, 
							 userid, 
							 history,
							 'I'
						from @TempHistory
					   where ISNULL(HistorySubType,'CH') = 'CH'

	  			  INSERT INTO @TempHistory
							( historytype, attributeid, HistorySubType,
							  CreateDateTime, userid, history, ActionType
							)
					SELECT ht.id AS historytype,
						   @NewAllocationID AS attributeid,
						   'DH' as HistorySubType,
						   getdate(),
						   @vuserID,
						   'Modified '
						   + ' On ' + FORMAT(Getdate(),'dd/MM/yyyy') + ' '
                               + FORMAT(Getdate(),'HH:mm')
						   + ' By ' + @vname + ', UnAllocated Duty ( '
						   + AL.dutyname
						   + ' ) from '+al.DisplayName
						   ,'I'
					FROM   @TempAllocations AL,
						   (SELECT id
							FROM   HistoryTypes
							WHERE  historytype = 'AllocationDuty') HT


						INSERT INTO @TempHistory ( historytype,
								  attributeid,
								  HistorySubType,
								  CreateDateTime,
								  userid,
								  history,
								  ActionType )
						SELECT ht.id AS historytype,
							   AL.ID AS attributeid,
							   'PH' AS HistorySubType,
							   getdate(),
							   @vuserID,
							  'Over12 was Removed by system '+
							   + ' On ' + FORMAT(Getdate(),'dd/MM/yyyy')+' at '
							   + FORMAT(Getdate(),'HH:mm')+'.',
							   'I'
						  FROM @TempAllocations AL
						 INNER JOIN HistoryTypes HT ON 1=1
						 WHERE MarkOverTwelve in (0,1)
						   AND HT.historytype = 'AllocationDuty'

                END

				  UPDATE @TempHistory 
				     SET HistorySubType = 'PH',
					     ActionType = 'U'
				   WHERE AttributeID = @FromID
				     AND ISNULL(HistorySubType,'X')  <> 'DH'

	  			  INSERT INTO @TempHistory
							( historytype, attributeid, HistorySubType,
							  CreateDateTime, userid, history, ActionType
							)
					SELECT ht.id AS historytype,
						   @FromID AS attributeid,
						   'PH' as HistorySubType,
						   getdate(),
						   @vuserID,
						   'Modified '
						   + ' On ' + FORMAT(Getdate(),'dd/MM/yyyy') + ' '
                               + FORMAT(Getdate(),'HH:mm')
						   + ' By ' + @vname + ', UnAllocated Duty ( '
						   + AL.dutyname+' )',
						   'I'
					FROM   @TempAllocations AL,
						   (SELECT id
							FROM   HistoryTypes
							WHERE  historytype = 'AllocationDuty') HT

						INSERT INTO History ( historytype,
								  attributeid,
								  HistorySubType,
								  [datetime],
								  userid,
								  history )	
						SELECT historytype,
								  attributeid,
								  HistorySubType,
								  CreateDateTime,
								  userid,
								  history
						  FROM @TempHistory	
						  WHERE ActionType ='I'
				
                  UPDATE AL
                     SET al.DutyName = 'U' , al.Duration = 0,
					     al.StartTime = NULL , al.EndTime = NULL ,
				         AL.DutyComments = NULL , AL.BackColour = NULL ,
						 al.FontColour = NULL , al.AdhocDuty = 0 ,
						 al.StartDate = NULL , al.EndDate = NULL ,
						 al.dutyProgramId = NULL , 
						 al.dutyProgramId2 = NULL , 
						 al.dutyProgramId3 = NULL,
						 al.dutyProgramId4 = NULL,
						 al.dutyProgramId5 = NULL,
						 al.dutyProgramId6 = NULL,				 
						 al.dutyBreakTime = NULL ,
						 al.dutyColorId = NULL , al.MasterDutyId = 0,
						 al.DutyTeamID = 0, al.aftermidnight = 0,
						 al.isAttention = 0, al.isRequest = 0,
						 al.MarkOverTwelve = 9,
						 al.IsNeedCovering = 1,
						 al.IsOverrideOver12 = 1,
						 al.OverTwelveHrs = 0, al.IsOverseasOverTwelve = 0,
						 al.isDutyEditedPostWeek = 0,
						 al.isEdited = CASE WHEN @vIsShiftleader = 1 THEN @vIsShiftleader ELSE al.isEdited END,
						 al.MarkActual = CASE WHEN @IsFreelancer = 1 THEN 0 ELSE al.MarkActual END
                   FROM  @TempAllocations AL
				   WHERE AL.ID = @FromID
				   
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
									isDutyEditedPostWeek)	
				 SELECT AL.ID,
				        0 as SwapID,
				        al.DutyName, al.Duration, al.StartTime, al.EndTime,
				        AL.DutyComments, AL.BackColour, al.FontColour, al.AdhocDuty,
						al.StartDate, al.EndDate, al.dutyProgramId, 
						al.dutyProgramId2, al.dutyProgramId3, al.dutyProgramId4, 
						al.dutyProgramId5, al.dutyProgramId6,							
						al.dutyBreakTime,
						al.dutyColorId, al.MasterDutyId, al.MarkWIAD, al.MarkActual,
						al.IsHomeTeam, al.SchedulingPersonID, al.SchedulingTeamId,
						al.DutyTeamID, al.weeknumber, al.iday, al.DutyDate,
						al.aftermidnight, al.isAttention, al.isRequest,
						al.MarkOverTwelve, al.MarkedOvertime,
						CASE WHEN @vIsShiftleader = 1 THEN @vIsShiftleader ELSE al.isEdited END AS isEdited,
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
						al.isDutyEditedPostWeek
				   FROM Allocations AL (nolock)
			      INNER JOIN ScheduledPeople AS sp (nolock) ON AL.schedulingpersonid  = sp.scheduledpersonid
				  INNER JOIN ScheduledPersonTeam_LINK SL ON sl.ScheduledPersonID =sp.ScheduledPersonID
				                                        AND sl.TeamID =al.SchedulingTeamId
			       LEFT JOIN StaffDetails sd (nolock) ON sd.staffid = sp.staffdetailsid
				  WHERE AL.DutyDate between SL.StartDate and SL.EndDate
				    AND AL.ID <> @FromID 
				    AND AL.SchedulingPersonID = @FromSPID
					AND AL.weeknumber =  @vweeknumber
					AND AL.iday = @FromIDay	
					AND SL.scheduledType = 1			   				   


					  UPDATE AL
						 SET al.DutyName      = 'U' , al.Duration   = 0,
							 al.StartTime     = NULL , al.EndTime    = NULL ,
							 AL.DutyComments  = NULL , AL.BackColour = NULL ,
							 al.FontColour    = NULL , al.AdhocDuty  = 0 ,
							 al.StartDate     = NULL , al.EndDate    = NULL ,
							 al.dutyProgramId = NULL , 
							 al.dutyProgramId2 = NULL,
							 al.dutyProgramId3 = NULL,
							 al.dutyProgramId4 = NULL,
							 al.dutyProgramId5 = NULL,
							 al.dutyProgramId6 = NULL,
							 al.dutyBreakTime = NULL ,
							 al.dutyColorId   = NULL , al.MasterDutyId  = 0 ,
							 al.DutyTeamID = 0, al.aftermidnight = 0,
						     al.isAttention = 0, al.isRequest = 0,
							 al.isEdited = CASE WHEN @vIsShiftleader = 1 THEN @vIsShiftleader ELSE al.isEdited END,
							 al.MarkActual = CASE WHEN @IsFreelancer = 1 THEN 0 ELSE al.MarkActual END,
							 al.MarkOverTwelve = 9,
						     al.OverTwelveHrs = 0, 
						     al.IsOverseasOverTwelve = 0,
							 al.IsOverrideOver12 = 1,
							 al.isDutyEditedPostWeek = 0
					   FROM  @TempAllocations AL
					   INNER JOIN (
								 SELECT SchedulingPersonID, weeknumber, iday
								   FROM @TempAllocations  ) TAL
				              ON AL.SchedulingPersonID = TAL.SchedulingPersonID
							 AND al.weeknumber = TAL.weeknumber 
							 AND al.iday = TAL.iday
					   AND AL.ID <> @FromID	

                  UPDATE AL
                     SET al.DutyName = tal.DutyName , al.Duration = tal.Duration,
					     al.StartTime = tal.StartTime , al.EndTime = tal.EndTime ,
				         AL.DutyComments = tal.DutyComments , AL.BackColour = tal.BackColour ,
						 al.FontColour = tal.FontColour , al.AdhocDuty = tal.AdhocDuty ,
						 al.StartDate = tal.StartDate , al.EndDate = tal.EndDate ,
						 al.dutyProgramId = tal.dutyProgramId , 
						 al.dutyProgramId2 = TAL.dutyProgramId2 , 
						 al.dutyProgramId3 = TAL.dutyProgramId3 , 
						 al.dutyProgramId4 = TAL.dutyProgramId4 , 
						 al.dutyProgramId5 = TAL.dutyProgramId5 , 
						 al.dutyProgramId6 = TAL.dutyProgramId6 , 						 
						 al.dutyBreakTime = tal.dutyBreakTime ,
						 al.dutyColorId = tal.dutyColorId , al.MasterDutyId = tal.MasterDutyId,
						 al.DutyTeamID = tal.DutyTeamID, al.aftermidnight = tal.aftermidnight,
						 al.isAttention = tal.isAttention, 
						 al.isRequest = tal.isRequest,
						 al.MarkOverTwelve = tal.MarkOverTwelve,
						 al.OverTwelveHrs = tal.OverTwelveHrs, 
						 al.IsOverseasOverTwelve = tal.IsOverseasOverTwelve,
						 al.IsNeedCovering = tal.IsNeedCovering,
						 al.IsOverrideOver12 = tal.IsOverrideOver12,
						 al.isEdited = tal.isEdited,
						 al.MarkActual = tal.MarkActual ,
						 al.MarkedOvertime = 0,
						 al.MannualOThours = 0,
						 al.BaseCode = 1,
						 al.isDutyEditedPostWeek = tal.isDutyEditedPostWeek,
						 al.UpdatedBy = @vuserID, 
						 al.UpdatedDate = getutcdate()
                   FROM  Allocations AL
				   INNER JOIN @TempAllocations TAL ON AL.ID = TAL.ID
						  
				  update HT
                     set HT.AttributeID = THT.AttributeID,
					     HT.HistorySubType = THT.HistorySubType
				    from History HT
				   inner join @TempHistory AS THT on HT.historyid = THT.historyid
				   WHERE THT.ActionType='U'	
				   
				   IF(@vIsShiftleader = 1)
				   BEGIN
						delete from ChargingDutyMapping_Link where AllocationId = @FromID
				   END					   

			   EXEC	@return_value = usp_UpdateWTD @FromID, @pNetLogin

      /* IF ( @@TRANCOUNT	> 0 )
	    BEGIN
         COMMIT  TRANSACTION
		END	*/

				SELECT '' AS errorMessage, CASE WHEN @NewAllocationID IS NULL THEN 1 ELSE @NewAllocationID END AS spStatus

		    END

		------------------------------------------------
		-- Delete Duty
		------------------------------------------------				
			
           IF  (@EditType = 'DELETEDUTY')
		   BEGIN

			    IF (@FromID IS NULL )
				BEGIN
				  THROW 51040, 'From ID Cannot be NULL', 1;
				END

			    IF EXISTS (SELECT 1
				             FROM Allocations (nolock)
				            WHERE ID = @FromID
  							  AND ISNULL(SchedulingPersonID,0) <> 0)
				BEGIN
				  THROW 51041, 'Cannot Delete Assinged Duty', 1;
				END

                 DELETE Allocations_jobs where  AllocationID = @FromID
				 DELETE History where AttributeID = @FromID
				 DELETE Allocations where ID = @FromID

			   EXEC	@return_value = usp_UpdateWTD @FromID, @pNetLogin

      /* IF ( @@TRANCOUNT	> 0 )
	    BEGIN
         COMMIT  TRANSACTION
		END	*/

                SELECT '' AS errorMessage, 1 AS spStatus

		   END
		   
		------------------------------------------------
		-- Remove additional person from the week
		------------------------------------------------			   

           IF  (@EditType = 'REMOVEFROMWEEK')
		   BEGIN

			    IF (@FromID IS NULL )
				BEGIN
				  THROW 51050, 'From ID Cannot be NULL', 1;
				END

                SELECT @vweeknumber = weeknumber , @vteamid = SchedulingTeamId,
				       @vSchedulingPersonID = SchedulingPersonID
				  FROM Allocations
				 WHERE ID = @FromID

                IF ( ISNULL(@vweeknumber,0) = 0 )
				BEGIN
				  THROW 51051, 'No records exists in database to remove the week ', 1;
				END

			    IF EXISTS (SELECT TOP 1 ID
				             FROM Allocations  (nolock)
				            WHERE weeknumber = @vweeknumber
  							  AND SchedulingTeamId = @vteamid
							  AND ISNULL(SchedulingPersonID,0) = @vSchedulingPersonID
							  AND ( ISNULL(MarkWIAD,0) = 1 or ISNULL(MarkActual,0) = 1)
							  AND ISNULL(DutyTeamID,0) = SchedulingTeamID
							  AND dutyname <> 'U' )
				BEGIN

				  THROW 51052, 'You can not remove this person from this week as they have at least one duty assigned to them', 1;

				END

						UPDATE Allocations
						   SET DutyDate = NULL,
							   Duration = 0,
							   dutyBreakTime = NULL,
							   iDay = iDay + 7,
							   StartDate =NULL,
							   EndDate = NULL,
							   DutyName = 'REMOVEDDUTY',
							   StartTime=0,
							   EndTime=0,
							   BaseCode = 1,
							   isDutyEditedPostWeek = 0,
						       UpdatedBy = @vuserID, 
							   UpdatedDate = getutcdate()
						 WHERE weeknumber = @vweeknumber
						   AND SchedulingTeamId = @vteamid
						   AND SchedulingPersonID = @vSchedulingPersonID

      /* IF ( @@TRANCOUNT	> 0 )
	    BEGIN
         COMMIT  TRANSACTION
		END	*/

                SELECT '' AS errorMessage, 1 AS spStatus

		   END

		------------------------------------------------
		-- Add additional person to the week
		------------------------------------------------			   

           IF  (@EditType = 'ADDPERSON')
		   BEGIN

			    IF ( ISNULL(@WeekNumber,0) = 0 OR ISNULL(@TeamID,0) = 0 OR ISNULL(@pSchedulingPersonID,0) =0 )
				BEGIN
				  THROW 51060, 'WeekNumber, Team ID or SchedulingPersonID cannot be null', 1;
				END

                IF EXISTS ( SELECT TOP 1 DutyName
				              FROM Allocations (nolock)
							  WHERE DutyName <> 'REMOVEDDUTY'
							    AND WeekNumber = @WeekNumber
							    AND SchedulingTeamId = @teamID
							    AND SchedulingPersonID = @pSchedulingPersonID )
				 BEGIN
				  THROW 51061, 'Scheduled Person Already Assigned in this week ', 1;
				 END
				 
				             DELETE Allocations
							  WHERE DutyName = 'REMOVEDDUTY'
							    AND WeekNumber = @WeekNumber
							    AND SchedulingTeamId = @teamID
							    AND SchedulingPersonID = @pSchedulingPersonID

					SELECT @IsHomeTeam = IsHomeTeam
					  FROM ScheduledPersonTeam_LINK STL (nolock),
					       ( SELECT Min(td.ddatetime) AS startdate,
									Max(td.ddatetime) AS enddate
							   FROM Timedimension TD (nolock)
						      WHERE td.ixyearweek = @WeekNumber
						   ) TD
					 WHERE STL.TeamID = @teamID
					   AND STL.ScheduledPersonID = @pSchedulingPersonID
					   AND STL.scheduledType = 1
					   AND TD.startdate <=   ISNULL(STL.EndDate,TD.startdate)
					   AND TD.enddate >= ISNULL(STL.StartDate, TD.enddate)

                IF ( @IsHomeTeam IS NULL )
				 BEGIN
				  THROW 51062, 'Schedule Person Not assgined to this team in this week', 1;
				 END

				IF EXISTS ( SELECT TOP 1 STL.ScheduledPersonID
			                  FROM ScheduledPersonTeam_LINK AS STL
						     INNER JOIN schedulingTeams ST ON ST.schedulingTeamId = STL.TeamID
							 INNER JOIN ( SELECT Min(td.ddatetime) AS startdate,
											Max(td.ddatetime) AS enddate
									   FROM Timedimension TD (nolock)
									  WHERE td.ixyearweek = @WeekNumber
								   ) TD ON 1=1
						     WHERE ST.schedulingTeamName in ('Other BBC', 'Freelancers','Apprentices')
						       AND STL.IsHomeTeam = 1
							   AND STL.ScheduledPersonID = @pSchedulingPersonID
							   AND TD.startdate <=   ISNULL(STL.EndDate,TD.startdate)
							   AND TD.enddate >= ISNULL(STL.StartDate, TD.enddate)
							)
				 BEGIN
				   SET @IsFreelancer = 1
				 END

				    IF ( @IsFreelancer = 0 )
					  BEGIN
						INSERT INTO Allocations(
						       allocationid, dutyname, duration, weeknumber,
							   iday, starttime, endtime, backcolour, fontcolour,
							   adhocduty, unallocated,  SchedulingTeamId,
							   SchedulingPersonID, Dutydate, startdate,EndDate,
							   dutyBreakTime,ishometeam,LeaveID,
							   markwiad, markactual,dutyProgramId, dutyProgramId2, 
								dutyProgramId3, 
								dutyProgramId4, 
								dutyProgramId5, 
								dutyProgramId6, dutycolorid,masterdutyid,
							   DutyTeamID,isactive, iseditable, aftermidnight,
							   PlannedDuration,PlannedDutyBreakTime,
							   MarkOverTwelve,
							   OverTwelveHrs, IsOverseasOverTwelve,
							   IsUnderElevenBreak, CalculatedUnderElevenHrs,
							   IsUnderElevenBreakOverride, OverrideUnderElevenHrs,
							   IsOverrideOver12,
							   CreatedBy, CreatedDate, UpdatedBy, UpdatedDate )
						SELECT AP.AllocationID, AL.dutyname, AL.duration, AL.weeknumber, AL.iday,
							   AL.starttime, AL.endtime, AL.backcolour, AL.fontcolour, AL.adhocduty,
							   AL.unallocated, @teamID , AL.SchedulingPersonID,
							   AL.Dutydate, AL.startdate, AL.enddate,
							   AL.dutyBreakTime, @IsHomeTeam AS  ishometeam,LeaveID,
							   AL.markwiad, AL.markactual, AL.dutyProgramId, 
							   AL.dutyProgramId2, AL.dutyProgramId3, 
							   AL.dutyProgramId4, AL.dutyProgramId5, 
							   AL.dutyProgramId6, AL.dutycolorid,
							   masterdutyid,
							   CASE WHEN ISNULL(AL.DutyTeamID,0) > 0 then AL.DutyTeamID
							        WHEN AL.DutyName <> 'U' THEN AL.SchedulingTeamId ELSE NULL END,
							   1  AS isactive,
							   1  AS iseditable, aftermidnight,
							   PlannedDuration,PlannedDutyBreakTime,
							   MarkOverTwelve,
							   OverTwelveHrs, IsOverseasOverTwelve,
							   IsUnderElevenBreak, CalculatedUnderElevenHrs,
							   IsUnderElevenBreakOverride, OverrideUnderElevenHrs,
							   IsOverrideOver12,
							   @vuserID, getutcdate(),@vuserID, getutcdate()
						FROM   Allocations AL
						INNER JOIN ScheduledPersonTeam_LINK SL on SL.ScheduledPersonID = al.SchedulingPersonID
							                                         AND sl.TeamID = al.SchedulingTeamId,
                               ( SELECT allocationid
							      from Allocations_published_weeks
								 where weeknumber = @weekNumber
								   AND SchedulingTeamId = @teamID ) AP
						WHERE  AL.DutyDate between SL.StartDate and SL.EndDate 
						  AND  weeknumber = @weeknumber
						  AND  SchedulingTeamId <> @teamID
						  AND  SchedulingPersonID = @pSchedulingPersonID
						  AND  AL.IsHomeTeam = 1
						  AND  SL.scheduledType = 1

						SET @RowCount = @@ROWCOUNT
						  
				      END
					  
				    IF ( @IsFreelancer = 1 )
					  BEGIN
					  
					   SELECT  TOP 1 @SchedulingTeamId = AL.SchedulingTeamId
					     FROM  Allocations AL
						WHERE  weeknumber = @weeknumber
						  AND  SchedulingPersonID = @pSchedulingPersonID
						  AND  DutyName <> 'REMOVEDDUTY'
						  AND  SchedulingTeamId <> @TeamID
                      
					  IF ( ISNULL(@SchedulingTeamId,0) > 0 )
					   BEGIN
						INSERT INTO Allocations(
						       allocationid, dutyname, duration, weeknumber,
							   iday, starttime, endtime, backcolour, fontcolour,
							   adhocduty, unallocated,  SchedulingTeamId,
							   SchedulingPersonID, Dutydate, startdate,EndDate,
							   dutyBreakTime,ishometeam,LeaveID,
							   markwiad, markactual,dutyProgramId, 
							   dutyProgramId2, dutyProgramId3, dutyProgramId4, 
							   dutyProgramId5, dutyProgramId6,								   
							   dutycolorid,masterdutyid,
							   PlannedDuration,PlannedDutyBreakTime,
							   DutyTeamID,isactive, iseditable, aftermidnight,
							   CreatedBy, CreatedDate, UpdatedBy, UpdatedDate )
						SELECT AP.AllocationID, AL.dutyname, AL.duration, AL.weeknumber, AL.iday,
							   AL.starttime, AL.endtime, AL.backcolour, AL.fontcolour, AL.adhocduty,
							   AL.unallocated, @teamID , AL.SchedulingPersonID,
							   AL.Dutydate, AL.startdate, AL.enddate,
							   AL.dutyBreakTime,@IsHomeTeam AS  ishometeam,LeaveID,
							   AL.markwiad, AL.markactual, AL.dutyProgramId, 
							   al.dutyProgramId2, al.dutyProgramId3, al.dutyProgramId4, 
							   al.dutyProgramId5, al.dutyProgramId6,								   
							   AL.dutycolorid,
							   masterdutyid,
							   PlannedDuration,PlannedDutyBreakTime,
							   CASE WHEN ISNULL(AL.DutyTeamID,0) > 0 then AL.DutyTeamID
							        WHEN AL.DutyName <> 'U' THEN AL.SchedulingTeamId ELSE NULL END,
							   1  AS isactive,
							   1  AS iseditable, aftermidnight,@vuserID, getutcdate(),@vuserID, getutcdate()
						FROM   Allocations AL,
                               ( SELECT allocationid
							      from Allocations_published_weeks
								 where weeknumber = @weekNumber
								   AND SchedulingTeamId = @teamID ) AP
						WHERE  weeknumber = @weeknumber
						  AND  SchedulingTeamId = @SchedulingTeamId
						  AND  SchedulingPersonID = @pSchedulingPersonID

						 IF (ISNULL(@RowCount,0) = 0 )  SET @RowCount = @@ROWCOUNT

					   END
				      END					  

						INSERT INTO Allocations(
						       allocationid, dutyname, duration, weeknumber,
							   iday, adhocduty, unallocated, SchedulingTeamId,
							   SchedulingPersonID, Dutydate, ishometeam,
							   isactive, iseditable,CreatedBy, CreatedDate,
							   UpdatedBy, UpdatedDate )
						SELECT AL.AllocationID       AS allocationid,
							   'U'                   AS dutyname,
							   0                     AS duration,
							   td3.weeknumber        AS weeknumber,
							   td3.iday              AS iday,
							   0                     AS adhocduty,
							   1                     AS unallocated,
							   stl.teamid            AS SchedulingTeamId,
							   @pSchedulingPersonID  AS SchedulingPersonID,
							   td3.dutydate          AS Dutydate,
							   stl.ishometeam        AS ishometeam,
							   1                     AS isactive,
							   1                     AS iseditable,
							   @vuserID              AS CreatedBy, 
							   getutcdate()          AS CreatedDate,
							   @vuserID              AS UpdatedBy, 
							   getutcdate()          AS UpdatedDate
						FROM   ScheduledPersonTeam_LINK AS stl,
							   (SELECT td.dDateTime dutydate,td.ixYearWeek weeknumber ,td.ixDayInWeek iday
												   from TimeDimension td
												   where td.ixYearWeek = @weekNumber ) td3,
							   (SELECT Min(ddatetime)  StartDate,
								       Max(ddatetime)  EndDate,
								       Min(ixyearweek) weeknumber
							      FROM TimeDimension td
						         WHERE td.ixYearWeek = @weekNumber ) td,
                               ( SELECT allocationid
							      from Allocations_published_weeks
								 where weeknumber = @weekNumber
								   AND SchedulingTeamId = @teamID ) AL
						WHERE  stl.teamid = @teamID
						  AND  stl.scheduledpersonid = @pSchedulingPersonID
						  AND ISNULL(stl.StartDate,td.EndDate) <= td.EndDate
						  AND ISNULL(stl.EndDate,td.StartDate) >= td.StartDate
						  AND stl.scheduledtype = 1
						  AND NOT EXISTS  ( SELECT DutyDate
						                     FROM Allocations AL
										    WHERE AL.weeknumber = td3.weeknumber
											  AND AL.SchedulingTeamId = stl.teamid
											  AND AL.SchedulingPersonID = stl.scheduledpersonid
											  AND td3.dutydate  = AL.DutyDate
										  )

						 IF (ISNULL(@RowCount,0) = 0 )  SET @RowCount = @@ROWCOUNT

						 IF ( @RowCount > 0 )
						   BEGIN
							INSERT INTO history
										( historytype, attributeid, HistorySubType,
										  datetime, userid, history )
								SELECT ht.id AS historytype,
									   al.id AS attributeid,
									   CASE WHEN al.dutyname = 'U' 
									        THEN 'PH' ELSE 'CH' END   AS HistorySubType,
									   getdate(),
									   @vuserID,
									   'Created '
						               + ' On ' + FORMAT(Getdate(),'dd/MM/yyyy') + ' '
                                       + FORMAT(Getdate(),'HH:mm')
									   + ' By ' + @vname + '. Duty: ' + dutyname
								FROM   Allocations AL
								INNER JOIN allocations_published_weeks ap ON ap.allocationid = al.allocationid,
									   (SELECT id
										FROM   HistoryTypes
										WHERE  historytype = 'AllocationDuty') HT
								WHERE  ap.weeknumber = @weeknumber
								  AND  ap.schedulingteamid = @teamID
								  AND  al.SchedulingPersonID = @pSchedulingPersonID

						   END


      /* IF ( @@TRANCOUNT	> 0 )
	    BEGIN
         COMMIT  TRANSACTION
		END	*/

			     SELECT '' AS errorMessage, 1 AS spStatus

		   END
		   
		------------------------------------------------
		-- Mark duty as Leave, Sick or Absent
		------------------------------------------------			   

           IF  (@EditType = 'MARKABSENT' OR @EditType = 'MARKSICK' OR @EditType = 'MARKLEAVE')
		   BEGIN

			    IF ( @EditType = 'MARKABSENT' AND @vIsShiftleader = 0 )
				BEGIN
				  THROW 51070, 'This Role Cannot Mark a Duty as Absent', 1;
				END

			    IF (@FromID IS NULL )
				BEGIN
				  THROW 51071, 'From ID Cannot be NULL', 1;
				END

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
									iseditable,
									MarkedSickness,
									LeaveID,
									LeaveStartTime,
									LeaveEndTime,
									IsNeedCovering,
									IsOverrideOver12,
									isDutyEditedPostWeek)
				 SELECT AL.ID,
				        case when AL.ID = @FromID then @ToID else @FromID end as SwapID,
				        al.DutyName, al.Duration, al.StartTime, al.EndTime,
				        AL.DutyComments, AL.BackColour, al.FontColour, al.AdhocDuty,
						al.StartDate, al.EndDate, al.dutyProgramId, 
						al.dutyProgramId2, al.dutyProgramId3, al.dutyProgramId4, 
						al.dutyProgramId5, al.dutyProgramId6,							
						al.dutyBreakTime,
						al.dutyColorId, al.MasterDutyId, al.MarkWIAD, al.MarkActual,
						al.IsHomeTeam, al.SchedulingPersonID, al.SchedulingTeamId,
						al.DutyTeamID, al.weeknumber, al.iday, al.DutyDate,
						al.aftermidnight, al.isAttention, al.isRequest,
						al.MarkOverTwelve, al.MarkedOvertime,					
						CASE WHEN @vIsShiftleader = 1 THEN @vIsShiftleader ELSE al.isEdited END AS isEdited,					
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
						AL.iseditable,
						AL.MarkedSickness,
						AL.LeaveID,
						AL.LeaveStartTime,
						AL.LeaveEndTime,
						IsNeedCovering,
						IsOverrideOver12,
						isDutyEditedPostWeek
				   FROM Allocations AL (nolock)
			       LEFT JOIN ScheduledPeople AS sp (nolock) ON AL.schedulingpersonid  = sp.scheduledpersonid
			       LEFT JOIN StaffDetails sd (nolock) ON sd.staffid = sp.staffdetailsid
				  WHERE AL.ID = @FromID

				IF ( SELECT count(1) from @TempAllocations ) < 1
				 BEGIN
				   THROW 51072, 'There is problem with the data. Underlying data has been modified. Please refresh the page and try again.', 1;
				 END;

				SELECT @DutyName = DutyName,
				       @SchedulingTeamId = SchedulingTeamId,
					   @IsHomeTeam = IsHomeTeam,
					   @MarkWIAD = MarkWIAD,
					   @MarkActual = MarkActual,
					   @vDutyDate = DutyDate,
					   @vSchedulingPersonID = SchedulingPersonID,
					   @FromDuration = Duration,
					   @vweeknumber  = WeekNumber,
					   @FromIDay = iDay
				  from @TempAllocations

				IF NOT EXISTS (	SELECT 1
								  FROM ScheduledPersonTeam_LINK STL (nolock)
								 WHERE STL.TeamID = @SchedulingTeamID
								   AND STL.ScheduledPersonID = @vSchedulingPersonID
								   AND STL.scheduledType = 1
								   AND @vDutyDate BETWEEN ISNULL(STL.StartDate, @vDutyDate)
														AND ISNULL(STL.EndDate,@vDutyDate)
                              )
				 BEGIN
				   THROW 51073, 'Scheduled Person Not assigned in this Team on this Day ', 1;
				 END;

			    IF ( @EditType <> 'MARKLEAVE' AND ISNULL(@IsHomeTeam,1) = 1
					   and ( ISNULL(@MarkWIAD,0) = 1 or ISNULL(@MarkActual,0) = 1) )
				BEGIN
				  THROW 51074, 'Person Assigned To a Different Team Cannot Mark Absent or Sick', 1;
				END

			    IF ( @EditType <> 'MARKLEAVE' AND ISNULL(@IsHomeTeam,1) = 0
					   and ( ISNULL(@MarkWIAD,0) = 0 AND ISNULL(@MarkActual,0) = 0) )
				BEGIN
				  THROW 51075, 'Person From a Different Team Cannot Mark Absent or Sick', 1;
				END 

				SET @NewDutyName = CASE when @EditType = 'MARKABSENT' THEN 'Absent'
 						when @EditType = 'MARKSICK' AND @DutyName IN ('U','Sick','U-Sick') AND @Duration = 0 THEN 'U-Sick'
						when @EditType = 'MARKSICK' AND @DutyName = 'U' AND @Duration > 0 THEN 'Sick'
						when @EditType = 'MARKSICK' AND @DutyName like '-%' AND @Duration = 0 THEN '-Sick'
						when @EditType = 'MARKSICK' AND @DutyName <> 'U' AND @Duration = 0 THEN 'U-Sick'
						when @EditType = 'MARKSICK' AND @DutyName <> 'U' THEN 'Sick'												
						when @EditType = 'MARKLEAVE' and ISNULL(@ZeroLeave,0) = 1 THEN 'OFF Leave'
						when @EditType = 'MARKLEAVE' and ISNULL(@ZeroLeave,0) <> 1 THEN 'Leave'
								  END				

				 IF ( @EditType = 'MARKSICK' )
				  BEGIN
		  		   SELECT @DutyColourID = MasterDutyColourID
				     FROM REF_MasterDutyColours MC (nolock)
				    INNER JOIN schedulingTeamDivision_Link SL ON SL.divisionId = MC.AreaID
					WHERE Upper(ColourName) like '%SICK%'
					  AND SL.schedulingTeamId = @SchedulingTeamId
			      END

				 IF ( @EditType = 'MARKABSENT' )
				  BEGIN
		  		   SELECT @DutyColourID = MasterDutyColourID
				     FROM REF_MasterDutyColours MC (nolock)
				    INNER JOIN schedulingTeamDivision_Link SL ON SL.divisionId = MC.AreaID
					WHERE Upper(ColourName) like '%ABSENT%'
					  AND SL.schedulingTeamId = @SchedulingTeamId
			      END

				 IF ( @EditType = 'MARKLEAVE' )
				  BEGIN
		  		   SELECT @DutyColourID = MasterDutyColourID
				     FROM REF_MasterDutyColours MC (nolock)
				    INNER JOIN schedulingTeamDivision_Link SL ON SL.divisionId = MC.AreaID
					WHERE Upper(ColourName) like '%LEAVE%'
					  AND SL.schedulingTeamId = @SchedulingTeamId
			      END

					INSERT INTO @TempHistory ( historytype,
							  attributeid,
							  HistorySubType,
							  CreateDateTime,
							  userid,
							  history ,
							  ActionType)
					SELECT ht.id AS historytype,
						   AL.ID AS attributeid,
						   'PH' AS HistorySubType,
						   getdate(),
						   @vuserID,
						   'Over12 was Removed by system '+
						   + ' On ' + FORMAT(Getdate(),'dd/MM/yyyy')+' at '
						   + FORMAT(Getdate(),'HH:mm')+'.',
						   'I'
					  FROM @TempAllocations AL
					 INNER JOIN HistoryTypes HT ON 1=1
					 WHERE MarkOverTwelve in (0,1)
					   AND HT.historytype = 'AllocationDuty'

			    IF ( NOT ( @Dutyname = 'U'
				     OR UPPER(@Dutyname) like '%SICK%'
					 OR UPPER(@Dutyname) like '%LEAVE%'
					 OR UPPER(@Dutyname) like '%ABSENT%' ) AND ISNULL(@FromDuration,0) > 0 )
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
							dutyProgramId6, dutyBreakTime,
						   dutyColorId, MasterDutyId, SchedulingTeamId,
						   unallocated, isactive, iseditable, isactiveduty,
                           aftermidnight, isAttention, isRequest, isedited,
						   IsNeedCovering,IsOverrideOver12,
						   isDutyEditedPostWeek,
						   CreatedBy, CreatedDate, UpdatedBy, UpdatedDate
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
						   dutyColorId, MasterDutyId, 
						   CASE WHEN isnull(DutyTeamID,0) > 0 THEN DutyTeamID ELSE SchedulingTeamId END AS SchedulingTeamId,
						   1, 
						   CASE WHEN IsNeedCovering = 0 then 0 else 1 end as isactive, 
						   1, 1,aftermidnight, isAttention, isRequest,
                           CASE WHEN @vIsShiftleader = 1 THEN @vIsShiftleader ELSE isEdited END AS isEdited,
						   IsNeedCovering,IsOverrideOver12,
						   IsDutyEditedPostWeek,
						   @vuserID, getutcdate(),@vuserID, getutcdate()
					  FROM @TempAllocations

				        SET @NewAllocationID = @@IDENTITY
						SET @AllocationIDNEW = @@IDENTITY

				   UPDATE Allocations_Jobs
				      SET AllocationID = @NewAllocationID
					WHERE AllocationID = @FromID
					  AND JobName <> 'Leave'


				   insert into @TempHistory
							(	historyid ,historytype, attributeid, HistorySubType,
								CreateDateTime, userid, history	)
					  SELECT HistoryID,historytype, 
					         AttributeID, 
							 HistorySubType,
							 [datetime] , userid, history
						from History
					   where AttributeID = @FromID

				   insert into @TempHistory
							(	historyid,historytype, attributeid, HistorySubType,
								CreateDateTime, userid, history,
								ActionType	)
					  SELECT historyid,
					         historytype, 
					         @NewAllocationID, 
							 HistorySubType,
							 CreateDateTime, 
							 userid, 
							 history,
							 'U'
						from @TempHistory
					   where HistorySubType = 'DH'

				   insert into @TempHistory
							(	historyid,historytype, attributeid, HistorySubType,
								CreateDateTime, userid, history,
								ActionType	)
					  SELECT historyid,
					         historytype, 
					         @NewAllocationID, 
							 'DH',
							 CreateDateTime, 
							 userid, 
							 history,
							 'I'
						from @TempHistory
					   where ISNULL(HistorySubType,'CH') = 'CH'

				  UPDATE @TempHistory 
				     SET HistorySubType = 'PH',
					     ActionType = 'U'
				   WHERE AttributeID = @FromID
				     AND ISNULL(HistorySubType,'X')  <> 'DH'


	  			  INSERT INTO @TempHistory
							( historytype, attributeid, HistorySubType,
							  CreateDateTime, userid, history,
							  ActionType
							)
					SELECT ht.id AS historytype,
						   @NewAllocationID AS attributeid,
						   'DH' as HistorySubType,
						   getdate(),
						   @vuserID,
						   'Modified '
						   + ' On ' + FORMAT(Getdate(),'dd/MM/yyyy') + ' '
                               + FORMAT(Getdate(),'HH:mm')
						   + ' By ' + @vname + ', UnAllocated Duty ( '
						   + AL.dutyname
						   +' from '+al.DisplayName
						   +' )',
						   'I'
					FROM   @TempAllocations AL,
						   (SELECT id
							FROM   HistoryTypes
							WHERE  historytype = 'AllocationDuty') HT
                END

                  UPDATE AL
                     SET al.DutyName = @NewDutyName,
					     al.Duration = case WHEN @EditType in ('MARKLEAVE','MARKSICK') THEN ISNULL(@Duration,0)
						                    WHEN @EditType = 'MARKABSENT' THEN al.Duration
											ELSE 0 end,
				         AL.DutyComments = NULL , 
						 AL.BackColour = NULL ,
						 al.FontColour = NULL , 
						 al.AdhocDuty = NULL ,
						 al.StartDate = case when @EditType = 'MARKLEAVE' then NULL else al.StartDate END,
						 al.EndDate = case when @EditType = 'MARKLEAVE' then NULL else al.EndDate END ,
						 al.dutyProgramId = NULL , 
						 al.dutyProgramId2 = NULL,
						 al.dutyProgramId3 = NULL,
						 al.dutyProgramId4 = NULL,
						 al.dutyProgramId5 = NULL,
						 al.dutyProgramId6 = NULL,
						 al.dutyBreakTime = NULL ,
						 al.dutyColorId = @DutyColourID , 
						 al.MasterDutyId = NULL,
						 al.iseditable = 0,
						 AL.MarkedSickness = CASE WHEN @EditType = 'MARKSICK' THEN 1 ELSE AL.MarkedSickness END ,
						 AL.DutyTeamID = NULL,
						 al.isEdited = CASE WHEN @vIsShiftleader = 1 THEN @vIsShiftleader ELSE al.isEdited END,
						 al.starttime = case when @EditType in ('MARKLEAVE','MARKSICK') then NULL else al.starttime end,
						 al.endtime = case when @EditType in ('MARKLEAVE','MARKSICK') then NULL else al.endtime end,
						 al.LeaveID = case when ISNULL(@LeaveID,0) = 0 then al.LeaveID else @LeaveID end,
						 al.aftermidnight = 0, 
						 al.isAttention = 0, 
						 al.isRequest = 0,
						 al.MarkOverTwelve = 9,
						 al.OverTwelveHrs = 0, 
						 al.IsOverseasOverTwelve = 0,
						 al.IsNeedCovering = 1,
						 al.IsOverrideOver12 = 1,
						 al.isDutyEditedPostWeek = 0,
						 al.LeaveStartTime = CASE WHEN @EditType = 'MARKLEAVE' AND @LeaveStartTime = 0 AND @LeaveEndTime = 0 
						                          THEN @LeaveStartTime ELSE al.LeaveStartTime END ,
						 al.LeaveEndTime = CASE WHEN @EditType = 'MARKLEAVE' AND @LeaveStartTime = 0 AND @LeaveEndTime = 0 
						                          THEN @LeaveEndTime ELSE al.LeaveEndTime END 
                   FROM  @TempAllocations AL
				   WHERE AL.ID = @FromID

				  UPDATE @TempHistory 
				     SET HistorySubType = 'PH',
					     ActionType = 'U'
				   WHERE AttributeID = @FromID
				     AND ISNULL(HistorySubType,'X')  <> 'DH'

	  			  INSERT INTO @TempHistory
							( historytype, attributeid, HistorySubType,
							  CreateDateTime, userid, history,ActionType
							)
					SELECT ht.id AS historytype,
						   AL.ID AS attributeid,
						   'PH' as HistorySubType,
						   getdate(),
						   @vuserID,
						   CASE WHEN @EditType IN ( 'MARKABSENT','MARKSICK')
						    THEN  'Modified '
						   + ' on ' + FORMAT(Getdate(),'dd/MM/yyyy HH:mm') 
                           + ' by ' + @vname + ', '
						   WHEN  @EditType = 'MARKLEAVE'
						   THEN 'Leave approved by '+ @vname +' on '
						        + FORMAT(Getdate(),'dd/MM/yyyy HH:mm')+'. '
						   END
						   + CASE WHEN @EditType = 'MARKABSENT' THEN 'Marked Absent.'
 						          WHEN @EditType = 'MARKSICK' THEN @sicknessHistory
								  WHEN @EditType = 'MARKLEAVE' THEN ISNULL(@LeaveHistory,'.') END,
							'I'
					FROM   @TempAllocations AL,
						   (SELECT id
							FROM   HistoryTypes
							WHERE  historytype = 'AllocationDuty') HT
					   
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
									iseditable,
									MarkedSickness,
									LeaveID,
									LeaveStartTime,
									LeaveEndTime,
									isDutyEditedPostWeek)	
					 SELECT AL.ID,
							0 as SwapID,
							al.DutyName, al.Duration, al.StartTime, al.EndTime,
							AL.DutyComments, AL.BackColour, al.FontColour, al.AdhocDuty,
							al.StartDate, al.EndDate, al.dutyProgramId, 
							al.dutyProgramId2, al.dutyProgramId3, al.dutyProgramId4, 
							al.dutyProgramId5, al.dutyProgramId6,								
							al.dutyBreakTime,
							al.dutyColorId, al.MasterDutyId, al.MarkWIAD, al.MarkActual,
							al.IsHomeTeam, al.SchedulingPersonID, al.SchedulingTeamId,
							al.DutyTeamID, al.weeknumber, al.iday, al.DutyDate,
							al.aftermidnight, al.isAttention, al.isRequest,
							al.MarkOverTwelve, al.MarkedOvertime,
							CASE WHEN @vIsShiftleader = 1 THEN @vIsShiftleader ELSE al.isEdited END AS isEdited,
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
						    AL.iseditable,
						    AL.MarkedSickness,
						    AL.LeaveID,
							AL.LeaveStartTime,
							AL.LeaveEndTime,
							0
					   FROM Allocations AL (nolock)
					  INNER JOIN ScheduledPeople AS sp (nolock) ON AL.schedulingpersonid  = sp.scheduledpersonid
					  INNER JOIN ScheduledPersonTeam_LINK SL ON sl.ScheduledPersonID =sp.ScheduledPersonID
				                                        AND sl.TeamID =al.SchedulingTeamId
					   LEFT JOIN StaffDetails sd (nolock) ON sd.staffid = sp.staffdetailsid
					  WHERE AL.DutyDate between SL.StartDate and SL.EndDate
					    AND AL.ID <> @FromID 
						AND AL.SchedulingPersonID = @vSchedulingPersonID
						AND AL.weeknumber =  @vweeknumber
						AND AL.iday = @FromIDay	
						AND SL.scheduledType = 1										   
					   
					  UPDATE AL
						 SET al.DutyName = @NewDutyName,
					         al.Duration = case WHEN @EditType IN ('MARKLEAVE','MARKSICK') THEN ISNULL(@Duration,0)
						                    WHEN @EditType = 'MARKABSENT' THEN al.Duration
											ELSE 0 end,
							 AL.DutyComments  = NULL , 
							 AL.BackColour = NULL ,
							 al.FontColour    = NULL , 
							 al.AdhocDuty  = NULL ,
						     al.StartDate = case when @EditType = 'MARKLEAVE' then NULL else al.StartDate END,
						     al.EndDate = case when @EditType = 'MARKLEAVE' then NULL else al.EndDate END ,
							 al.dutyProgramId = NULL , 
							 al.dutyProgramId2 = NULL,
							 al.dutyProgramId3 = NULL,
							 al.dutyProgramId4 = NULL,
							 al.dutyProgramId5 = NULL,
							 al.dutyProgramId6 = NULL,
							 al.dutyBreakTime = NULL ,
							 al.dutyColorId   = @DutyColourID , 
							 al.MasterDutyId  = NULL,
							 al.DutyTeamID = NULL,
							 al.isEdited = CASE WHEN @vIsShiftleader = 1 THEN @vIsShiftleader ELSE al.isEdited END,
						     al.starttime = case when @EditType in ('MARKLEAVE','MARKSICK') then NULL else al.starttime end,
						     al.endtime = case when @EditType in ('MARKLEAVE','MARKSICK') then NULL else al.endtime end,
							 al.LeaveID = case when ISNULL(@LeaveID,0) = 0 then al.LeaveID else @LeaveID end,
							 al.aftermidnight = 0,
						     AL.MarkedSickness = CASE WHEN @EditType = 'MARKSICK' THEN 1 ELSE AL.MarkedSickness END,
							 al.MarkOverTwelve = 9,
							 al.IsOverrideOver12 = 1,
						     al.OverTwelveHrs = 0, al.IsOverseasOverTwelve = 0,
						     al.LeaveStartTime = CASE WHEN @EditType = 'MARKLEAVE' AND @LeaveStartTime = 0 AND @LeaveEndTime = 0 
						                          THEN @LeaveStartTime ELSE al.LeaveStartTime END ,
						     al.LeaveEndTime = CASE WHEN @EditType = 'MARKLEAVE' AND @LeaveStartTime = 0 AND @LeaveEndTime = 0 
						                          THEN @LeaveEndTime ELSE al.LeaveEndTime END 
					   FROM  @TempAllocations AL
					   WHERE AL.ID <> @FromID		
					   
					  UPDATE AL
						 SET al.DutyName = tal.DutyName,
					         al.Duration = tal.Duration,
							 AL.DutyComments  = NULL , 
							 AL.BackColour = NULL ,
							 al.FontColour    = NULL , 
							 al.AdhocDuty  = NULL ,
						     al.StartDate = tal.StartDate,
						     al.EndDate = tal.EndDate ,
							 al.dutyProgramId = NULL , 
							 al.dutyProgramId2 = NULL,
							 al.dutyProgramId3 = NULL,
							 al.dutyProgramId4 = NULL,
							 al.dutyProgramId5 = NULL,
							 al.dutyProgramId6 = NULL,
							 al.dutyBreakTime = NULL ,
							 al.dutyColorId   = tal.dutyColorId , 
							 al.MasterDutyId  = NULL,
							 al.DutyTeamID = NULL,
							 al.isEdited = tal.isEdited,
						     al.starttime = tal.starttime,
						     al.endtime = tal.endtime,
							 al.LeaveID = tal.LeaveID,
							 al.aftermidnight = 0,
							 AL.MarkedSickness = TAL.MarkedSickness,
							 al.iseditable = tal.iseditable,
							 al.isAttention = tal.isAttention, 
							 al.isRequest = tal.isRequest,
							 al.MarkOverTwelve = tal.MarkOverTwelve,
							 al.OverTwelveHrs = tal.OverTwelveHrs, 
							 al.IsOverseasOverTwelve = tal.IsOverseasOverTwelve,
						     al.LeaveStartTime =  tal.LeaveStartTime ,
						     al.LeaveEndTime = tal.LeaveEndTime , 
							 al.IsNeedCovering = tal.IsNeedCovering,
							 al.IsOverrideOver12 = tal.IsOverrideOver12,
							 al.MarkedOvertime = 0,
							 al.ManualOTAmount = 0,
							 al.MannualOThours = 0,
							 al.BaseCode = 1,
							 al.isDutyEditedPostWeek = tal.isDutyEditedPostWeek,
							 al.UpdatedBy = @vuserID, 
						     al.UpdatedDate = getutcdate()
					   FROM  Allocations AL
					  INNER JOIN @TempAllocations TAL ON AL.ID = TAL.ID	

					  IF ( @EditType = 'MARKLEAVE' AND @LeaveStartTime = 0 AND @LeaveEndTime = 0 )
					   BEGIN
					    
						 DELETE Allocations_jobs
						  WHERE AllocationID IN ( SELECT AL.ID 
													FROM Allocations AL 
												   INNER JOIN Allocations AT ON AT.SchedulingPersonID = AL.SchedulingPersonID
																			AND AT.WeekNumber = AL.WeekNumber
																			AND AT.iDay = AL.iDay
												   WHERE AT.ID = @FromID )
							AND JobName = 'Leave'

					   END	

						INSERT INTO History ( historytype,
								  attributeid,
								  HistorySubType,
								  [datetime],
								  userid,
								  history )	
						SELECT historytype,
								  attributeid,
								  HistorySubType,
								  CreateDateTime,
								  userid,
								  history
						  FROM @TempHistory	
						  WHERE ActionType ='I'
						  
				  update HT
                     set HT.AttributeID = THT.AttributeID,
					     HT.HistorySubType = THT.HistorySubType
				    from History HT
				   inner join @TempHistory AS THT on HT.historyid = THT.historyid
				   WHERE THT.ActionType='U'							   
				
				   IF ( @vIsShiftleader = 1 AND @EditType = 'MARKABSENT' )
				   BEGIN
						delete from ChargingDutyMapping_Link where AllocationId = @FromID
				   END		

			   EXEC	@return_value = usp_UpdateWTD @FromID, @pNetLogin

			    IF ( @EditType = 'MARKLEAVE' )
				 BEGIN

					 DECLARE CUR_Leave CURSOR FOR
					  SELECT ID,
					         weeknumber,
							 SchedulingTeamId
						FROM @TempAllocations 

				        OPEN CUR_Leave

				       FETCH NEXT FROM CUR_Leave 
					   INTO @vID, @vweeknumber, @SchedulingTeamId 

				       WHILE @@FETCH_STATUS = 0
					   BEGIN

					       EXEC usp_mod_PublishIndividulAllocations @vweeknumber, @SchedulingTeamId , @vID

						   FETCH NEXT FROM CUR_Leave 
						   INTO @vID, @vweeknumber, @SchedulingTeamId 

					     END

				     CLOSE CUR_Leave;

				     DEALLOCATE CUR_Leave;
				END

      /* IF ( @@TRANCOUNT	> 0 )
	    BEGIN
         COMMIT  TRANSACTION
		END	*/

			    SELECT '' AS errorMessage, 
				       CASE WHEN @NewAllocationID is NULL 
					        THEN 1 ELSE @NewAllocationID END AS spStatus

		   END
		   

		------------------------------------------------
		-- Mark duty as Leave, Sick or Absent
		------------------------------------------------			   

           IF  (@EditType = 'PDL')
		   BEGIN

			    IF (@FromID IS NULL OR @LeaveStartTime IS NULL OR @LeaveEndTime IS NULL)
				BEGIN
				  THROW 51071, 'From ID, Leave Start Time and Leave End Time Cannot be NULL', 1;
				END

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
									iseditable,
									MarkedSickness,
									LeaveID,
									LeaveStartTime,
									LeaveEndTime)
				 SELECT AL.ID,
				        case when AL.ID = @FromID then @ToID else @FromID end as SwapID,
				        al.DutyName, al.Duration, al.StartTime, al.EndTime,
				        AL.DutyComments, AL.BackColour, al.FontColour, al.AdhocDuty,
						al.StartDate, al.EndDate, al.dutyProgramId, 
						al.dutyProgramId2, al.dutyProgramId3, al.dutyProgramId4, 
						al.dutyProgramId5, al.dutyProgramId6,							
						al.dutyBreakTime,
						al.dutyColorId, al.MasterDutyId, al.MarkWIAD, al.MarkActual,
						al.IsHomeTeam, al.SchedulingPersonID, al.SchedulingTeamId,
						al.DutyTeamID, al.weeknumber, al.iday, al.DutyDate,
						al.aftermidnight, al.isAttention, al.isRequest,
						al.MarkOverTwelve, al.MarkedOvertime,
						CASE WHEN @vIsShiftleader = 1 THEN @vIsShiftleader ELSE al.isEdited END AS isEdited,					
						NULL AS DisplayName,
						AL.AllocationID,
						AL.OverTwelveHrs, 
						AL.IsOverseasOverTwelve,
						AL.iseditable,
						AL.MarkedSickness,
						AL.LeaveID,
						AL.LeaveStartTime,
						AL.LeaveEndTime
				   FROM Allocations AL (nolock)
				  WHERE AL.ID = @FromID

				IF ( SELECT count(1) from @TempAllocations ) < 1
				 BEGIN
				   THROW 51072, 'There is problem with the data. Underlying data has been modified. Please refresh the page and try again.', 1;
				 END;

				SELECT @DutyName = DutyName,
				       @SchedulingTeamId = SchedulingTeamId,
					   @IsHomeTeam = IsHomeTeam,
					   @MarkWIAD = MarkWIAD,
					   @MarkActual = MarkActual,
					   @vDutyDate = DutyDate,
					   @vSchedulingPersonID = SchedulingPersonID,
					   @FromDuration = Duration,
					   @vweeknumber  = WeekNumber,
					   @FromIDay = iDay
				  from @TempAllocations

				IF NOT EXISTS (	SELECT 1
								  FROM ScheduledPersonTeam_LINK STL (nolock)
								 WHERE STL.TeamID = @SchedulingTeamID
								   AND STL.ScheduledPersonID = @vSchedulingPersonID
								   AND STL.scheduledType = 1
								   AND @vDutyDate BETWEEN ISNULL(STL.StartDate, @vDutyDate)
														AND ISNULL(STL.EndDate,@vDutyDate)
                              )
				 BEGIN
				   THROW 51073, 'Scheduled Person Not assigned in this Team on this Day ', 1;
				 END;

				 IF ( CAST(( @FromDuration - CASE when @LeaveEndTime  > @LeaveStartTime then @LeaveEndTime - @LeaveStartTime
                   when @LeaveEndTime < @LeaveStartTime then (86400-@LeaveStartTime)+@LeaveEndTime end ) AS FLOAT ) / CAST(12 AS FLOAT) <= 12 )
				  BEGIN

					INSERT INTO @TempHistory ( historytype,
							  attributeid,
							  HistorySubType,
							  CreateDateTime,
							  userid,
							  history )
					SELECT ht.id AS historytype,
						   AL.ID AS attributeid,
						   'PH' AS HistorySubType,
						   getdate(),
						   @vuserID,
						   'Over12 was Removed by system '+
						   + ' On ' + FORMAT(Getdate(),'dd/MM/yyyy')+' at '
						   + FORMAT(Getdate(),'HH:mm')+'.'
					  FROM @TempAllocations AL
					 INNER JOIN HistoryTypes HT ON 1=1
					 WHERE MarkOverTwelve in (0,1)
					   AND HT.historytype = 'AllocationDuty'
				  END


                  UPDATE AL
                     SET al.LeaveID = case when ISNULL(@LeaveID,0) = 0 then al.LeaveID else @LeaveID end,
						 al.MarkOverTwelve = 9,
						 al.OverTwelveHrs = 0, 
						 al.IsOverseasOverTwelve = 0,
						 AL.LeaveStartTime = @LeaveStartTime,
						 AL.LeaveEndTime = @LeaveEndTime,
						 al.IsOverrideOver12 = 1 
                   FROM  @TempAllocations AL
				   WHERE AL.ID = @FromID

	  			  INSERT INTO @TempHistory
							( historytype, attributeid, HistorySubType,
							  CreateDateTime, userid, history
							)
					SELECT ht.id AS historytype,
						   AL.ID AS attributeid,
						   'PH' as HistorySubType,
						   getdate(),
						   @vuserID,
						   'Leave approved by '+ @vname + ' On ' + FORMAT(Getdate(),'dd/MM/yyyy HH:mm')
                            +  '. '+ISNULL(@LeaveHistory,'.')
					FROM   @TempAllocations AL,
						   (SELECT id
							FROM   HistoryTypes
							WHERE  historytype = 'AllocationDuty') HT
					   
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
									iseditable,
									MarkedSickness,
									LeaveID )	
					 SELECT AL.ID,
							0 as SwapID,
							al.DutyName, al.Duration, al.StartTime, al.EndTime,
							AL.DutyComments, AL.BackColour, al.FontColour, al.AdhocDuty,
							al.StartDate, al.EndDate, al.dutyProgramId, 
							al.dutyProgramId2, al.dutyProgramId3, al.dutyProgramId4, 
							al.dutyProgramId5, al.dutyProgramId6,								
							al.dutyBreakTime,
							al.dutyColorId, al.MasterDutyId, al.MarkWIAD, al.MarkActual,
							al.IsHomeTeam, al.SchedulingPersonID, al.SchedulingTeamId,
							al.DutyTeamID, al.weeknumber, al.iday, al.DutyDate,
							al.aftermidnight, al.isAttention, al.isRequest,
							al.MarkOverTwelve, al.MarkedOvertime,
							CASE WHEN @vIsShiftleader = 1 THEN @vIsShiftleader ELSE al.isEdited END AS isEdited,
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
						    AL.iseditable,
						    AL.MarkedSickness,
						    AL.LeaveID
					   FROM Allocations AL (nolock)
					  INNER JOIN ScheduledPeople AS sp (nolock) ON AL.schedulingpersonid  = sp.scheduledpersonid
					  INNER JOIN ScheduledPersonTeam_LINK SL ON sl.ScheduledPersonID =sp.ScheduledPersonID
				                                        AND sl.TeamID =al.SchedulingTeamId
					   LEFT JOIN StaffDetails sd (nolock) ON sd.staffid = sp.staffdetailsid
					  WHERE AL.DutyDate between SL.StartDate and SL.EndDate
					    AND AL.ID <> @FromID 
						AND AL.SchedulingPersonID = @vSchedulingPersonID
						AND AL.weeknumber =  @vweeknumber
						AND AL.iday = @FromIDay	
						AND SL.scheduledType = 1										   
					   
					  UPDATE AL
						 SET al.LeaveID = case when ISNULL(@LeaveID,0) = 0 then al.LeaveID else @LeaveID end,
							 al.MarkOverTwelve = 9,
							 al.OverTwelveHrs = 0, 
							 al.IsOverseasOverTwelve = 0,
							 AL.LeaveStartTime = @LeaveStartTime,
							 AL.LeaveEndTime = @LeaveEndTime,
							 al.IsOverrideOver12 = 1
					   FROM  @TempAllocations AL
					   WHERE AL.ID <> @FromID		
					   
					  UPDATE AL
						 SET al.LeaveID = tal.LeaveID,
							 al.MarkOverTwelve = tal.MarkOverTwelve,
							 al.OverTwelveHrs = tal.OverTwelveHrs, 
							 al.IsOverseasOverTwelve = tal.IsOverseasOverTwelve,
							 AL.LeaveStartTime = TAL.LeaveStartTime,
						     AL.LeaveEndTime = TAL.LeaveEndTime,
							 AL.IsOverrideOver12 = TAL.IsOverrideOver12,
							 al.BaseCode = 1,
							 al.isDutyEditedPostWeek = al.isDutyEditedPostWeek,
							 al.UpdatedBy = @vuserID, 
						     al.UpdatedDate = getutcdate()
					   FROM  Allocations AL
					  INNER JOIN @TempAllocations TAL ON AL.ID = TAL.ID	

			
				  DECLARE @TempAllocationsLeaveJobs	TABLE (AllocationID INT,
				                                           AllocationIDJobNew INT,
				                                           JobID INT,
							                               JobStartTime INT,
														   JobEndTime INT,
														   JobName NVARCHAR(100));

				  INSERT INTO @TempAllocationsLeaveJobs
				  SELECT AllocationID,
				         0 as AllocationIDJobNew,
				         ID, 
				         StartTime, 
						 EndTime,
						 JobName
				    FROM Allocations_jobs
				   WHERE AllocationID IN ( SELECT ID
				                             FROM @TempAllocations )
				     --AND JobName = 'Leave'

				    declare @aftermidnight int = 0;  --- ***Remove later this should come from PHP *********

					UPDATE TJ
					   SET TJ.AllocationIDJobNew = AL.ID
					  FROM Allocations AL
					 INNER JOIN @TempAllocations TL ON AL.WeekNumber = TL.weeknumber
					                               AND AL.iDay = TL.iday
												   AND AL.SchedulingTeamId = TL.SchedulingTeamId
					 INNER JOIN @TempAllocationsLeaveJobs TJ ON TJ.AllocationID = TL.ID
					 WHERE ISNULL(AL.SchedulingPersonID,0) = 0 
					   AND AL.DutyName IS NULL

					 UPDATE AJ 
					    SET AJ.AllocationID = TJ.AllocationIDJobNew
					   FROM Allocations_jobs AJ
					  INNER JOIN @TempAllocationsLeaveJobs TJ ON TJ.JobID = AJ.ID
					  WHERE CASE WHEN aftermidnight = 1 AND StartTime < EndTime THEN StartTime + 86400
								ELSE StartTime END < CASE WHEN @LeaveStartTime > @LeaveEndTime THEN @LeaveEndTime +86400 
												WHEN @aftermidnight = 1 THEN @LeaveEndTime +86400  
												ELSE @LeaveEndTime END
						AND CASE WHEN StartTime > EndTime THEN EndTime + 86400 
								WHEN aftermidnight = 1 AND StartTime < EndTime THEN EndTime + 86400 
								ELSE EndTime END > CASE WHEN @aftermidnight = 1 AND @LeaveStartTime  < @LeaveEndTime THEN @LeaveStartTime + 86400
															ELSE @LeaveStartTime END
						AND isActive=1
						AND TJ.JobName <> 'Leave'

					 UPDATE AJ 
					    SET AJ.StartTime = @LeaveStartTime,
						    AJ.EndTime = @LeaveEndTime
					   FROM Allocations_jobs AJ
					  INNER JOIN @TempAllocationsLeaveJobs TJ ON TJ.JobID = AJ.ID
					  WHERE (TJ.JobStartTime <> @LeaveStartTime
					         OR TJ.JobEndTime <> @LeaveEndTime )
						AND TJ.JobName = 'Leave'


				  IF NOT EXISTS ( SELECT 1 
				                    FROM @TempAllocationsLeaveJobs
								   WHERE JobName ='Leave')
				   BEGIN

				   INSERT INTO Allocations_jobs(
							AllocationID,WeekNumber,
							iDay,Contact,Location,JobName,StartTime,EndTime,JobBackColour,JobFontColour,
							schedulingTeamId,SchedulingPersonID,isActive,isEdited,ProgrammeId,Job_Info,
							aftermidnight,UnAllocated)
					SELECT  DISTINCT ID,0,0,NULL,NULL, 'Leave',@LeaveStartTime,
							@LeaveEndTime,NULL,NULL,
							0,0,1,0,0,NULL,
							@aftermidnight,0
					  FROM  @TempAllocations;

				   END

						INSERT INTO History ( historytype,
								  attributeid,
								  HistorySubType,
								  [datetime],
								  userid,
								  history )	
						SELECT historytype,
								  attributeid,
								  HistorySubType,
								  CreateDateTime,
								  userid,
								  history
						  FROM @TempHistory	


			   EXEC	@return_value = usp_UpdateWTD @FromID, @pNetLogin

      /* IF ( @@TRANCOUNT	> 0 )
	    BEGIN
         COMMIT  TRANSACTION
		END	*/

			    SELECT '' AS errorMessage, CASE WHEN @NewAllocationID is NULL then 1 ELSE @NewAllocationID END AS spStatus

		   END
		   

        -----------------------------------------------------------
        -- Unmark Absent
        -----------------------------------------------------------		

           IF  (@EditType = 'UNMARKABSENT')
 		    BEGIN

			    IF (@FromID IS NULL )
				BEGIN
				  THROW 51030, 'From ID Cannot be NULL', 1;
				END

				 SELECT @FromIDay = al.iday,
				        @vweeknumber = al.WeekNumber,
				        @FromIsHomeTeam  = al.IsHomeTeam,
						@FromMarkWIAD  = al.MarkWIAD,
						@FromMarkActual = al.MarkActual,
						@FromDutyName = al.DutyName,
						@SchedulingTeamID = al.SchedulingTeamID,
						@DutyTeamID = al.DutyTeamID,
						@FromDuration = AL.Duration,
						@FromSPID     = AL.SchedulingPersonID,
						@FromDutyDate = AL.DutyDate,
						@FromLeaveStartTime = AL.LeaveStartTime,
						@FromLeaveEndTime = AL.LeaveEndTime,
						@LeaveID = AL.LeaveID,
						@FromDutyDate = AL.DutyDate
				   FROM Allocations AL (nolock)
				  WHERE AL.ID = @FromID
				  
				IF ( @FromDutyName IS NULL ) 
				 BEGIN
				   THROW 51031, 'There is problem with the data. Underlying data has been modified. Please refresh the page and try again.', 1;
				 END;		

				IF ( UPPER(@Fromdutyname) NOT like '%ABSENT%' ) 
				 BEGIN
				   THROW 51033, 'Duty is not marked as Absent.', 1;
				 END;					 

			    IF ( ISNULL(@DutyTeamID,0) <> 0 AND ( ISNULL(@DutyTeamID,0) <>  @SchedulingTeamID )  )
				BEGIN
				  THROW 51032, 'Duty Assigned From a different team on this day ', 1;
				END

				IF EXISTS ( SELECT TOP 1 STL.ScheduledPersonID
			                  FROM ScheduledPersonTeam_LINK AS STL (nolock)
						     INNER JOIN schedulingTeams ST (nolock) ON ST.schedulingTeamId = STL.TeamID
						     WHERE ST.schedulingTeamName in ('Other BBC', 'Freelancers','Apprentices')
						       AND STL.IsHomeTeam = 1
							   AND STL.ScheduledPersonID = @FromSPID
							   AND @FromDutyDate BETWEEN ISNULL(STL.StartDate, @FromDutyDate)
												     AND ISNULL(STL.EndDate,@FromDutyDate)
							)
				 BEGIN
				   SET @IsFreelancer = 1
				 END

			    IF ( ISNULL(@FromIsHomeTeam,1) = 0 AND ISNULL(@IsFreelancer,0) = 0)
				BEGIN
				  THROW 51034, 'It is not possible to Unmark absent for additional person', 1;
				END

                  UPDATE AL
                     SET al.DutyName = 'U' , al.Duration = 0,
					     al.StartTime = NULL , al.EndTime = NULL ,
				         AL.DutyComments = NULL , AL.BackColour = NULL ,
						 al.FontColour = NULL , al.AdhocDuty = 0 ,
						 al.StartDate = NULL , al.EndDate = NULL ,
						 al.dutyProgramId = NULL , 
						 al.dutyProgramId2 = NULL,
						 al.dutyProgramId3 = NULL,
						 al.dutyProgramId4 = NULL,
						 al.dutyProgramId5 = NULL,
						 al.dutyProgramId6 = NULL,
						 al.dutyBreakTime = NULL ,
						 al.dutyColorId = NULL , al.MasterDutyId = 0,
						 al.DutyTeamID = 0, al.aftermidnight = 0,
						 al.isAttention = 0, al.isRequest = 0,
						 al.MarkOverTwelve = 9,
						 al.OverTwelveHrs = 0, al.IsOverseasOverTwelve = 0,
						 al.isEdited = CASE WHEN @vIsShiftleader = 1 THEN @vIsShiftleader ELSE al.isEdited END,
						 al.MarkActual = CASE WHEN @IsFreelancer = 1 THEN 0 ELSE al.MarkActual END,
						 al.LeaveStartTime = NULL,
						 al.LeaveEndTime = NULL,
						 al.IsOverrideOver12 = 1,
						 al.MannualOThours = 0,
						 al.BaseCode = 1,
						 al.isDutyEditedPostWeek = 0,
						 al.UpdatedBy = @vuserID, 
						 al.UpdatedDate = getutcdate()
                   FROM  Allocations AL
				   WHERE AL.ID = @FromID


					  UPDATE AL
						 SET al.DutyName      = 'U' , al.Duration   = 0,
							 al.StartTime     = NULL , al.EndTime    = NULL ,
							 AL.DutyComments  = NULL , AL.BackColour = NULL ,
							 al.FontColour    = NULL , al.AdhocDuty  = 0 ,
							 al.StartDate     = NULL , al.EndDate    = NULL ,
							 al.dutyProgramId = NULL , 
							 al.dutyProgramId2 = NULL,
							 al.dutyProgramId3 = NULL,
							 al.dutyProgramId4 = NULL,
							 al.dutyProgramId5 = NULL,
							 al.dutyProgramId6 = NULL,							 
							 al.dutyBreakTime = NULL ,
							 al.dutyColorId   = NULL , al.MasterDutyId  = 0 ,
							 al.DutyTeamID = 0, al.aftermidnight = 0,
						     al.isAttention = 0, al.isRequest = 0,
							 al.MarkOverTwelve = 9,
						     al.OverTwelveHrs = 0, al.IsOverseasOverTwelve = 0,
							 al.isEdited = CASE WHEN @vIsShiftleader = 1 THEN @vIsShiftleader ELSE al.isEdited END,
							 al.MarkActual = CASE WHEN @IsFreelancer = 1 THEN 0 ELSE al.MarkActual END,
						     al.LeaveStartTime = NULL,
						     al.LeaveEndTime = NULL,
							 al.BaseCode = 1,
							 al.isDutyEditedPostWeek = 0,
						     al.UpdatedBy = @vuserID, al.UpdatedDate = getutcdate()
					   FROM  Allocations AL
					   INNER JOIN ScheduledPersonTeam_LINK SL on SL.ScheduledPersonID = AL.SchedulingPersonID
					                                         AND SL.TeamID =al.SchedulingTeamId
					   INNER JOIN Allocations  TAL 
				              ON AL.SchedulingPersonID = TAL.SchedulingPersonID
							 AND al.weeknumber = TAL.weeknumber 
							 AND al.iday = TAL.iday 
							 AND TAL.ID = @FromID
							 AND TAL.SchedulingPersonID > 0
					   WHERE AL.ID <> @FromID
					     AND AL.DutyDate between sl.StartDate and SL.EndDate
						 AND SL.scheduledType = 1
		 
                   IF ( ISNULL(@FromLeaveStartTime,0) > 0 OR  ISNULL(@FromLeaveEndTime,0) > 0 )
				    BEGIN

						Delete from ref_LeaveApplications_Amounts 
						where ApplicationID = @LeaveID;

						UPDATE LeaveApplications 
						   SET Approved = 0,
						       Deleted = 1,
							   CountLeave=1,
							   ZeroLeave=0,
							   Totalhrs=NULL,
							   [Sent] = 0,
							   LastModDate=getutcdate(),
							   LastModBy=@vuserID 
						 WHERE ID = @LeaveID;

						 DELETE Allocations_jobs
						  WHERE AllocationID IN ( SELECT ID 
													FROM Allocations
												   WHERE WeekNumber = @vweeknumber
												     AND iday = @FromIDay
													 AND SchedulingPersonID = @FromSPID
												)
							AND JobName = 'Leave';

					  Select @HistoryID = ID from HistoryTypes where HistoryType = 'LeaveApplication'

					  EXEC usp_mod_AllocationHistory @LeaveID,@HistoryID,
					        @vuserID,'PDL leave deleted due to unmark absent',1;

					END
				   ELSE
				    BEGIN

						UPDATE LeaveApplications 
						   SET Approved = 0,
						       Deleted = 1,
							   CountLeave=1,
							   ZeroLeave=0,
							   Totalhrs=NULL,
							   [Sent] = 0,
							   LastModDate=getutcdate(),
							   LastModBy=@vuserID 
						 WHERE dDate = @FromDutyDate
						   AND SchedulingPersonID = @FromSPID
						   AND (ISNULL(LeaveStartTime,0) > 0 OR ISNULL(LeaveEndTime,0) > 0 )

					END


	  			  INSERT INTO history
							( historytype, attributeid, HistorySubType,
							  datetime, userid, history
							)
					SELECT ht.id AS historytype,
						   @FromID AS attributeid,
						   'PH' as HistorySubType,
						   getdate(),
						   @vuserID,
						   'Modified '
						   + ' On ' + FORMAT(Getdate(),'dd/MM/yyyy') + ' '
                               + FORMAT(Getdate(),'HH:mm')
                               + ' By ' + @vname + ', '
						   + 'Unmarked Absent.'
					FROM  HistoryTypes HT
					WHERE  historytype = 'AllocationDuty' 

                EXEC @return_value = usp_UpdateWTD @FromID, @pNetLogin

				SELECT '' AS errorMessage, 1 AS spStatus

		    END		


		
		------------------------------------------------------------
		-- Assign duty directly to a additional person to the week 
		------------------------------------------------------------			   

           IF  (@EditType = 'ASSGNTOADDPERSON' )
		   BEGIN

			    IF (@FromID IS NULL OR @pSchedulingPersonID IS NULL )
				BEGIN
				  THROW 51080, 'From ID or Schedule Person ID Cannot be NULL', 1;
				END

                SELECT @DutyName = Dutyname,
				       @vSchedulingPersonID =  SchedulingPersonID,
					   @viday = iday,
					   @vweeknumber = weeknumber,
					   @SchedulingTeamId = SchedulingTeamId,
					   @vDutyDate = DutyDate,
					   @FromStarttime = StartTime,
					   @FromEndTime = EndTime
                  FROM Allocations
				 WHERE ID = @FromID

			    IF ( ISNULL(@vSchedulingPersonID,0) <> 0 )
				 BEGIN
				  THROW 51081, 'Cannot assign the duty to this Scheduled Person through this process. Use Assign Option', 1;
				 END

					SELECT @HomeTeamID = TeamID
					  FROM ScheduledPersonTeam_LINK
					 WHERE ScheduledPersonID = @pSchedulingPersonID
					   AND scheduledType = 1
					   AND IsHomeTeam = 1
					   AND @vDutyDate between ISNULL(StartDate, @vDutyDate) AND ISNULL(EndDate,@vDutyDate)

					SELECT @FromDisplayName= ( CASE
						   WHEN ( sp.displayname IS NULL ) THEN
							 CASE
							   WHEN ( ISNULL( sd.preferredforename,'') = '' ) THEN (
							   sd.forename + ' ' + sd.surname )
							   ELSE ( sd.preferredforename + ' ' + sd.surname )
							 END
						   ELSE sp.displayname
						 END )       
				   FROM ScheduledPeople AS sp (nolock) 
			       LEFT JOIN StaffDetails sd (nolock) ON sd.staffid = sp.staffdetailsid
				    AND SP.ScheduledPersonID = @pSchedulingPersonID

					SELECT @IsDutyOverLap = IsDutyOverLap,
						   @prevOverlapMsg = PrevDayOvrlapMsg,
						   @nextOverlapMsg = NextDayOvrlapMsg
					  FROM ufn_check_DutyOverLap(@vDutyDate, @pSchedulingPersonID,@FromStartTime,@FromEndTime )

					SET @OvreLapMsg = ISNULL(@prevOverlapMsg,'')+' '+ISNULL(@nextOverlapMsg,'')

					IF ( @IsDutyOverLap = 1 )
					 BEGIN
					  THROW 51001, @OvreLapMsg, 1;
					 END;

			    IF EXISTS ( SELECT TOP 1 ID
				              FROM Allocations
				             WHERE weeknumber = @vweeknumber
				               AND SchedulingTeamId = @SchedulingTeamId
							   AND SchedulingPersonID = @pSchedulingPersonID
							   AND iDay = @viday )
				 BEGIN
				  THROW 51082, 'Cannot assign the duty to this Scheduled Person through this process. Use Assign Option ', 1;
				 END

			    IF EXISTS ( SELECT TOP 1 ID
				              FROM Allocations
				             WHERE weeknumber = @vweeknumber
				               AND SchedulingTeamId <> @SchedulingTeamId
							   AND SchedulingPersonID = @pSchedulingPersonID
							   AND iDay = @viday
							   AND Dutyname <> 'U'
							   AND ISNULL(Duration,0) > 0 )
				 BEGIN
				  THROW 51082, 'Cannot assign the duty as duty already assigned in a different team', 1;
				 END

					SELECT @IsHomeTeam = IsHomeTeam
					  FROM ScheduledPersonTeam_LINK
					 WHERE TeamID = @SchedulingTeamId
					   AND ScheduledPersonID = @pSchedulingPersonID
					   AND scheduledType = 1
					   AND @vDutyDate between ISNULL(StartDate, @vDutyDate) AND ISNULL(EndDate,@vDutyDate)

                IF ( @IsHomeTeam IS NULL )
				 BEGIN
				  THROW 51083, 'Schedule Person Not assgined to this team ', 1;
				 END				     

					  UPDATE Allocations
						 SET SchedulingPersonID = @pSchedulingPersonID,
						     isedited = CASE WHEN @vIsShiftleader = 1 THEN @vIsShiftleader ELSE isEdited END,
							 ishometeam = @IsHomeTeam,
							 MarkActual = case when @IsHomeTeam = 0 AND MarkWiad = 0 THEN 1 ELSE MarkActual END,
							 DutyTeamID = case when @IsHomeTeam = 0 THEN SchedulingTeamID ELSE 0 END,
							 Unallocated = 0, MarkOverTwelve = 9,
							 OverTwelveHrs = 0, IsOverseasOverTwelve = 0,
							 IsUnderElevenBreak = 0, CalculatedUnderElevenHrs = 0,
							 IsUnderElevenBreakOverride = 0, OverrideUnderElevenHrs = 0,
							 UnderElevenComment = NULL, 
							 BaseCode = 1,
							 isDutyEditedPostWeek = isDutyEditedPostWeek,
						     UpdatedBy = @vuserID, UpdatedDate = getutcdate()
					   WHERE ID = @FromID

					  UPDATE AL
						 SET al.DutyName = TAL.DutyName , al.Duration = TAL.Duration,
							 al.StartTime = TAL.StartTime , al.EndTime = TAL.EndTime ,
							 al.StartDate = TAL.StartDate , al.EndDate = TAL.EndDate ,
							 al.dutyProgramId = TAL.dutyProgramId , 
							 al.dutyProgramId2 = TAL.dutyProgramId2 , 
							 al.dutyProgramId3 = TAL.dutyProgramId3 , 
							 al.dutyProgramId4 = TAL.dutyProgramId4 , 
							 al.dutyProgramId5 = TAL.dutyProgramId5 , 
							 al.dutyProgramId6 = TAL.dutyProgramId6 , 							 
							 al.dutyBreakTime = TAL.dutyBreakTime ,
							 al.dutyColorId = TAL.dutyColorId, al.aftermidnight = tal.aftermidnight,
							 al.isEdited = TAL.isEdited,
							 al.DutyTeamID = TAL.SchedulingTeamId,
						     al.markactual =  TAL.markactual,
							 al.MarkOverTwelve = tal.MarkOverTwelve,
						     al.OverTwelveHrs = tal.OverTwelveHrs, 
							 al.IsOverseasOverTwelve = tal.IsOverseasOverTwelve,
							 al.IsUnderElevenBreak = tal.IsUnderElevenBreak, 
							 al.CalculatedUnderElevenHrs = tal.CalculatedUnderElevenHrs,
							 al.IsUnderElevenBreakOverride = tal.IsUnderElevenBreakOverride, 
							 al.OverrideUnderElevenHrs = tal.OverrideUnderElevenHrs,
							 al.BaseCode = 1,
						     al.isDutyEditedPostWeek = al.isDutyEditedPostWeek,
						     al.UpdatedBy = @vuserID, al.UpdatedDate = getutcdate()						 
					   FROM  Allocations AL
					   INNER JOIN ScheduledPersonTeam_LINK SL on SL.ScheduledPersonID = AL.SchedulingPersonID
					                                         AND SL.TeamID = AL.SchedulingTeamId
					   INNER JOIN Allocations TAL
							  ON AL.SchedulingPersonID = TAL.SchedulingPersonID
							  AND al.weeknumber = TAL.weeknumber
							  AND al.iday = TAL.iday							  
					   WHERE AL.ID <> @FromID
					     AND TAL.ID = @FromID
						 AND TAL.SchedulingPersonID > 0
						 AND AL.DutyDate between SL.StartDate and SL.EndDate
						 AND SL.scheduledType = 1

	  			  INSERT INTO history
							( historytype, attributeid, HistorySubType,
							  datetime, userid, history
							)
					SELECT ht.id AS historytype,
						   @FromID AS attributeid,
						   'CH' as HistorySubType,
						   getdate(),
						   @vuserID,
						   'Modified '
						   + ' On ' + FORMAT(Getdate(),'dd/MM/yyyy') + ' '
                               + FORMAT(Getdate(),'HH:mm')
                               + ' By ' + @vname
						   + ', Drag and Drop from UnAllocated Duties '
						   + @DutyName
					  FROM HistoryTypes HT
					 WHERE historytype = 'AllocationDuty'

				IF EXISTS ( SELECT TOP 1 STL.ScheduledPersonID
			                  FROM ScheduledPersonTeam_LINK AS STL
						     INNER JOIN schedulingTeams ST ON ST.schedulingTeamId = STL.TeamID
							 INNER JOIN ( SELECT Min(td.ddatetime) AS startdate,
											Max(td.ddatetime) AS enddate
									   FROM Timedimension TD (nolock)
									  WHERE td.ixyearweek = @vweeknumber
								   ) TD ON 1=1
						     WHERE ST.schedulingTeamName in ('Other BBC', 'Freelancers','Apprentices')
						       AND STL.IsHomeTeam = 1
							   AND STL.ScheduledPersonID = @pSchedulingPersonID
							   AND TD.startdate <=   ISNULL(STL.EndDate,TD.startdate)
							   AND TD.enddate >= ISNULL(STL.StartDate, TD.enddate)
							)
				 BEGIN
				   SET @IsFreelancer = 1
				 END

				    IF ( @IsFreelancer = 0 )
					  BEGIN
						INSERT INTO Allocations(
						       allocationid, dutyname, duration, weeknumber,
							   iday, starttime, endtime, backcolour, fontcolour,
							   adhocduty, unallocated,  SchedulingTeamId,
							   SchedulingPersonID, Dutydate, startdate,EndDate,
							   dutyBreakTime,ishometeam,
							   markwiad, markactual,dutyProgramId, 
								dutyProgramId2, 
								dutyProgramId3, 
								dutyProgramId4, 
								dutyProgramId5, 
								dutyProgramId6, 							   
							   dutycolorid,masterdutyid,
							   aftermidnight, isactive, iseditable,LeaveID,
							   DutyTeamID, MarkOverTwelve,
							   OverTwelveHrs, IsOverseasOverTwelve,
							   IsUnderElevenBreak, CalculatedUnderElevenHrs,
							   IsUnderElevenBreakOverride, OverrideUnderElevenHrs,
							   PlannedDuration,PlannedDutyBreakTime,
							   CreatedBy, CreatedDate,UpdatedBy, UpdatedDate )
						SELECT AP.AllocationID, AL.dutyname, AL.duration, AL.weeknumber, AL.iday,
							   AL.starttime, AL.endtime, AL.backcolour, AL.fontcolour, AL.adhocduty,
							   AL.unallocated, @SchedulingTeamId , AL.SchedulingPersonID,
							   AL.Dutydate, AL.startdate, AL.enddate,
							   AL.dutyBreakTime,@IsHomeTeam AS  ishometeam,
							   AL.markwiad, AL.markactual, AL.dutyProgramId, 
							   AL.dutyProgramId2, 
								AL.dutyProgramId3, 
								AL.dutyProgramId4, 
								AL.dutyProgramId5, 
								AL.dutyProgramId6, 							   
							   AL.dutycolorid,
							   masterdutyid, aftermidnight,
							   1  AS isactive,
							   1  AS iseditable, leaveid,
							   CASE WHEN ISNULL(AL.DutyTeamID,0) > 0 THEN AL.DutyTeamID ELSE AL.SchedulingTeamId END as DutyTeamID,
							   MarkOverTwelve,
							   OverTwelveHrs, IsOverseasOverTwelve,
							   IsUnderElevenBreak, CalculatedUnderElevenHrs,
							   IsUnderElevenBreakOverride, OverrideUnderElevenHrs,
							   PlannedDuration,PlannedDutyBreakTime,
						       @vuserID, getutcdate(),@vuserID, getutcdate()
						FROM   Allocations AL
						INNER JOIN ScheduledPersonTeam_LINK SL on SL.ScheduledPersonID = AL.SchedulingPersonID
						                                      AND SL.TeamID = AL.SchedulingTeamId ,
                               ( SELECT allocationid
							      from Allocations_published_weeks
								 where weeknumber = @vweekNumber
								   AND SchedulingTeamId = @SchedulingTeamId ) AP
						WHERE  AL.DutyDate BETWEEN SL.StartDate and SL.EndDate
						  AND  weeknumber = @vweeknumber
						  AND  SchedulingTeamId <> @SchedulingTeamId
						  AND  SchedulingPersonID = @pSchedulingPersonID
						  AND  iday <> @viday
						  AND  dutyname <> 'U'
						  AND  AL.ishometeam = 1
						  AND  SL.scheduledType = 1

					   END

				    IF ( @IsFreelancer = 1 )
					  BEGIN
					  
					   SELECT  TOP 1 @FRSchedulingTeamId = AL.SchedulingTeamId
					     FROM  Allocations AL
						WHERE  weeknumber = @weeknumber
						  AND  SchedulingTeamId <> @TeamID
						  AND  SchedulingPersonID = @pSchedulingPersonID
                      
					  IF ( ISNULL(@FRSchedulingTeamId,0) > 0 )
					   BEGIN

						INSERT INTO Allocations(
						       allocationid, dutyname, duration, weeknumber,
							   iday, starttime, endtime, backcolour, fontcolour,
							   adhocduty, unallocated,  SchedulingTeamId,
							   SchedulingPersonID, Dutydate, startdate,EndDate,
							   dutyBreakTime, ishometeam,
							   markwiad, markactual,dutyProgramId, 
								dutyProgramId2, 
								dutyProgramId3, 
								dutyProgramId4, 
								dutyProgramId5, 
								dutyProgramId6, 							   
							   dutycolorid,masterdutyid,
							   aftermidnight, isactive, iseditable,LeaveID,
							   DutyTeamID, MarkOverTwelve,
							   OverTwelveHrs, IsOverseasOverTwelve,
							   IsUnderElevenBreak, CalculatedUnderElevenHrs,
							   IsUnderElevenBreakOverride, OverrideUnderElevenHrs,
							   PlannedDuration,PlannedDutyBreakTime,
							   CreatedBy, CreatedDate,UpdatedBy, UpdatedDate )
						SELECT AP.AllocationID, AL.dutyname, AL.duration, AL.weeknumber, AL.iday,
							   AL.starttime, AL.endtime, AL.backcolour, AL.fontcolour, AL.adhocduty,
							   AL.unallocated, @SchedulingTeamId , AL.SchedulingPersonID,
							   AL.Dutydate, AL.startdate, AL.enddate,
							   AL.dutyBreakTime, @IsHomeTeam AS  ishometeam,
							   AL.markwiad, AL.markactual, AL.dutyProgramId, 
							   AL.dutyProgramId2, 
								AL.dutyProgramId3, 
								AL.dutyProgramId4, 
								AL.dutyProgramId5, 
								AL.dutyProgramId6, 								   
							   AL.dutycolorid,
							   masterdutyid, aftermidnight,
							   1  AS isactive,
							   1  AS iseditable, LeaveID,
							   CASE WHEN ISNULL(AL.DutyTeamID,0) > 0 THEN AL.DutyTeamID ELSE AL.SchedulingTeamId END as DutyTeamID,
							   MarkOverTwelve,
							   OverTwelveHrs, IsOverseasOverTwelve,
							   IsUnderElevenBreak, CalculatedUnderElevenHrs,
							   IsUnderElevenBreakOverride, OverrideUnderElevenHrs,
							   PlannedDuration,PlannedDutyBreakTime,
						       @vuserID, getutcdate(),@vuserID, getutcdate()
						FROM   Allocations AL,
                               ( SELECT allocationid
							      from Allocations_published_weeks
								 where weeknumber = @vweekNumber
								   AND SchedulingTeamId = @SchedulingTeamId ) AP
						WHERE  weeknumber = @vweeknumber
						  AND  SchedulingTeamId = @FRSchedulingTeamId
						  AND  SchedulingPersonID = @pSchedulingPersonID
						  AND  iday <> @viday
						  AND  dutyname <> 'U'
					   
					   END
				    END

						 IF ( @@ROWCOUNT > 0 )
						   BEGIN
							INSERT INTO history
										( historytype, attributeid, HistorySubType,
										  datetime, userid, history )
								SELECT ht.id AS historytype,
									   al.id AS attributeid,
									   CASE WHEN al.dutyname = 'U' 
									        THEN 'PH' ELSE 'CH' 
											 END   AS HistorySubType,
									   getdate(),
									   @vuserID,
									   'Created '
						               + ' On ' + FORMAT(Getdate(),'dd/MM/yyyy') + ' '
                                       + FORMAT(Getdate(),'HH:mm')
									   + ' By ' + @vname + '. Duty: ' + dutyname
								FROM   Allocations AL
								INNER JOIN allocations_published_weeks ap ON ap.allocationid = al.allocationid,
									   (SELECT id
										FROM   HistoryTypes
										WHERE  historytype = 'AllocationDuty') HT
								WHERE  ap.weeknumber = @vweekNumber
								  AND  ap.schedulingteamid = @SchedulingTeamId
								  AND  al.SchedulingPersonID = @pSchedulingPersonID
								  AND  AL.iDay in ( SELECT iday
								                      FROM Allocations AL
													 WHERE  weeknumber = @vweeknumber
													   AND  SchedulingPersonID = @pSchedulingPersonID
													   AND  iday <> @viday
													   AND  dutyname <> 'U')
						   END

						INSERT INTO Allocations(
						       allocationid, dutyname, duration, weeknumber,
							   iday, adhocduty, unallocated, SchedulingTeamId,
							   SchedulingPersonID, Dutydate, ishometeam,
							   isactive, iseditable, CreatedBy, CreatedDate,
							   UpdatedBy, UpdatedDate )
						SELECT AL.AllocationID       AS allocationid,
							   'U'                   AS dutyname,
							   0                     AS duration,
							   td3.weeknumber        AS weeknumber,
							   td3.iday              AS iday,
							   0                     AS adhocduty,
							   1                     AS unallocated,
							   stl.teamid            AS SchedulingTeamId,
							   @pSchedulingPersonID  AS SchedulingPersonID,
							   td3.dutydate          AS Dutydate,
							   stl.ishometeam        AS ishometeam,
							   1                     AS isactive,
							   1                     AS iseditable,
							   @vuserID              AS CreatedBy,
							   getutcdate()          AS CreatedDate,
							   @vuserID              AS UpdatedBy,
							   getutcdate()          AS UpdatedDate
						FROM   ScheduledPersonTeam_LINK AS stl,
							   (SELECT td.dDateTime dutydate,td.ixYearWeek weeknumber ,td.ixDayInWeek iday
												   from TimeDimension td
												   where td.ixYearWeek = @vweekNumber ) td3,
							   (SELECT Min(ddatetime)  StartDate,
								       Max(ddatetime)  EndDate,
								       Min(ixyearweek) weeknumber
							      FROM TimeDimension td
						         WHERE td.ixYearWeek = @vweekNumber ) td,
                               ( SELECT allocationid
							      from Allocations_published_weeks
								 where weeknumber = @vweekNumber
								   AND SchedulingTeamId = @SchedulingTeamId ) AL
						WHERE  stl.teamid = @SchedulingTeamId
						  AND  stl.scheduledpersonid = @pSchedulingPersonID
						  AND ISNULL(stl.StartDate,td.EndDate) <= td.EndDate
						  AND ISNULL(stl.EndDate,td.StartDate) >= td.StartDate
						  AND stl.scheduledtype = 1
						  AND td3.dutydate not in ( SELECT DutyDate
						                              FROM Allocations
													 WHERE weeknumber = @vweeknumber
													   AND SchedulingTeamId = @SchedulingTeamId
													   AND SchedulingPersonID = @pSchedulingPersonID)

						 IF ( @@ROWCOUNT > 0 )
						   BEGIN
							INSERT INTO history
										( historytype, attributeid, HistorySubType,
										  datetime, userid, history )
								SELECT ht.id AS historytype,
									   al.id AS attributeid,
									   CASE WHEN al.dutyname = 'U' 
									        THEN 'PH' ELSE 'CH'
											 END   AS HistorySubType,
									   getdate(),
									   @vuserID,
									   'Created '
						               + ' On ' + FORMAT(Getdate(),'dd/MM/yyyy') + ' '
                                       + FORMAT(Getdate(),'HH:mm')
									   + ' By ' + @vname + '. Duty: ' + dutyname
								FROM   Allocations AL
								INNER JOIN allocations_published_weeks ap ON ap.allocationid = al.allocationid,
									   (SELECT id
										FROM   HistoryTypes
										WHERE  historytype = 'AllocationDuty') HT
								WHERE  ap.weeknumber = @vweekNumber
								  AND  ap.schedulingteamid = @SchedulingTeamId
								  AND  al.SchedulingPersonID = @pSchedulingPersonID
								  AND  AL.ID not in ( SELECT distinct HT.AttributeID
								                        from history HT
														inner join allocations AL1 ON AL1.ID=HT.AttributeID
														 AND AL1.weeknumber = @vweekNumber
														 AND AL1.schedulingteamid = @SchedulingTeamId
														 AND AL1.SchedulingPersonID = @pSchedulingPersonID	)
						   END
               IF ( ISNULL(@IsShiftleader,0) = 1 )
                BEGIN

					 DECLARE CUR_NewID CURSOR FOR
					  SELECT ID
						FROM allocations AL1
					   WHERE weeknumber = @vweekNumber
						 AND AL1.schedulingteamid = @SchedulingTeamId
						 AND AL1.SchedulingPersonID = @pSchedulingPersonID
						 AND iday <> @viday

				        OPEN CUR_NewID

				       FETCH NEXT FROM CUR_NewID INTO @vID

				       WHILE @@FETCH_STATUS = 0
					   BEGIN

					        EXEC usp_mod_PublishIndividulAllocations @vweeknumber, @SchedulingTeamId , @vID
					 		FETCH NEXT FROM CUR_NewID INTO @vID

					     END

				     CLOSE CUR_NewID;

				     DEALLOCATE CUR_NewID;

                END

			   EXEC	@return_value = usp_UpdateWTD @FromID, @pNetLogin

      /* IF ( @@TRANCOUNT	> 0 )
	    BEGIN
         COMMIT  TRANSACTION
		END	*/

			     SELECT '' AS errorMessage, 1 AS spStatus

		   END
		   
		------------------------------------------------------------
		-- Mark Duty as WIAD OR Absent 
		------------------------------------------------------------			   

           IF  ( @EditType = 'MARKWIAD' OR @EditType = 'MARKACTUAL' )
		   BEGIN

			    IF (@FromID IS NULL )
				BEGIN
				  THROW 51090, 'From ID Cannot be NULL', 1;
				END

				IF  ( @EditType = 'MARKWIAD' AND ISNULL(@pMarkWIAD,2) NOT IN (0,1) )
				BEGIN
				  THROW 51091, 'Mark WIAD parameter is not valid', 1;
				END

				IF ( @EditType = 'MARKACTUAL' AND ISNULL(@pMarkActual,2) NOT IN (0,1) )
				BEGIN
				  THROW 51092, 'Mark Actual Parameter is not valid', 1;
				END

                SELECT @DutyName = Dutyname,
				       @MarkWIAD = MarkWIAD,
					   @MarkActual = MarkActual,
					   @SchedulingTeamId = SchedulingTeamId,
				       @vSchedulingPersonID =  SchedulingPersonID,
					   @vDutyDate = DutyDate,
					   @vweeknumber = weeknumber,
					   @viday = iday,
					   @IsHomeTeam = IsHomeTeam
                  FROM Allocations
				 WHERE ID = @FromID
				 
				IF  ( ISNULL(@IsHomeTeam,0) = 0 )
				BEGIN
				  THROW 51093, 'Cannot Mark WIAD/Actual as Scheduled Person is from a different team', 1;
				END				 
				 
				IF  ( @EditType = 'MARKWIAD' AND ISNULL(@pMarkWIAD,0) = 1 AND @DutyName <> 'U' 
				       AND ISNULL(@MarkActual,0) = 0 )
				BEGIN
				  THROW 51093, 'Cannot Mark WIAD as duty already assigned for this day', 1;
				END

				IF  ( @EditType = 'MARKACTUAL' AND ISNULL(@pMarkActual,0) = 1 AND @DutyName <> 'U'
 				       AND ISNULL(@MarkWIAD,0) = 0 )
				BEGIN
				  THROW 51094, 'Cannot Mark Actual as duty already assigned for this day', 1;
				END				 

				IF  ( @EditType = 'MARKWIAD' AND ISNULL(@pMarkWIAD,0) = 0 AND @DutyName <> 'U' )
				BEGIN
				  THROW 51093, 'Cannot UnMark WIAD as duty already assigned for this day', 1;
				END

				IF  ( @EditType = 'MARKACTUAL' AND ISNULL(@pMarkActual,0) = 0 AND @DutyName <> 'U' )
				BEGIN
				  THROW 51094, 'Cannot UnMark Actual as duty already assigned for this day', 1;
				END

				IF NOT EXISTS ( SELECT TOP 1 ScheduledPersonID
								  FROM ScheduledPersonTeam_LINK
								 WHERE TeamID <> @SchedulingTeamId
								   AND ScheduledPersonID = @vSchedulingPersonID
								   AND scheduledType = 1
								   AND @vDutyDate between ISNULL(StartDate, @vDutyDate) AND ISNULL(EndDate,@vDutyDate)
                                   AND IsHomeTeam = 0
						  ) AND ( ISNULL(@pMarkWIAD,0) <> 0  OR ISNULL(@pMarkActual,0) <> 0 )
				BEGIN
				  THROW 51095, 'No additional team assigned for this Scheduled Person on this day', 1;
				END

				IF  ( @EditType = 'MARKWIAD' AND ISNULL(@pMarkWIAD,0) = 0 AND @MarkWIAD <> 1 )
				BEGIN
				  THROW 51096, 'Cannot unmark this day as it is not marked as WIAD', 1;
				END

				IF  ( @EditType = 'MARKWIAD' AND ISNULL(@pMarkWIAD,0) = 1 AND ISNULL(@MarkWIAD,0) <> 0 )
				BEGIN
				  THROW 51097, 'This day is already marked as WIAD', 1;
				END

				IF  ( @EditType = 'MARKWIAD' AND ISNULL(@pMarkWIAD,0) = 1 AND ISNULL(@MarkActual,0) = 1 )
				BEGIN
				  SET @pMarkActual = 0
				END

				IF  ( @EditType = 'MARKACTUAL' AND ISNULL(@pMarkActual,0) = 0 AND @MarkActual <> 1 )
				BEGIN
				  THROW 51098, 'Cannot unmark this day as it is not marked as Actual', 1;
				END

				IF  ( @EditType = 'MARKACTUAL' AND ISNULL(@pMarkActual,0) = 1 AND ISNULL(@MarkActual,0) <> 0 )
				BEGIN
				  THROW 51099, 'This day is already marked as Actual', 1;
				END

				IF  ( @EditType = 'MARKACTUAL' AND ISNULL(@pMarkActual,0) = 1 AND ISNULL(@MarkWIAD,0) = 1 )
				BEGIN
				  SET @pMarkWIAD = 0
				END

					  UPDATE Allocations
						 SET MarkWiad = case when @pMarkWIAD IS NULL THEN MarkWiad ELSE @pMarkWIAD END,
							 MarkActual = case when @pMarkActual IS NULL THEN MarkActual ELSE @pMarkActual END,
							 UpdatedBy = @vuserID, UpdatedDate = getutcdate()
					   WHERE weeknumber = @vweeknumber
						 AND iday = @viday
					     AND SchedulingPersonID = @vSchedulingPersonID

						 IF ( @@ROWCOUNT > 0 )
						   BEGIN
							INSERT INTO history
										( historytype, attributeid, HistorySubType,
										  datetime, userid, history )
								SELECT ht.id AS historytype,
									   al.id AS attributeid,
									   'PH' AS HistorySubType,
									   getdate(),
									   @vuserID,
									   CASE 
											WHEN @EditType = 'MARKACTUAL' 
											THEN 
												CASE 
													WHEN @pMarkActual = 1 THEN 'Marked Actual at ' 
													WHEN @pMarkActual = 0 THEN 'Unmarked Actual at ' 
												END
											ELSE 
												CASE 
													WHEN @pMarkWIAD = 1 THEN 'Marked WIAD at ' 
													WHEN @pMarkWIAD = 0 THEN 'Unmarked WIAD at ' 
												END 
									   END									   
						               + FORMAT(Getdate(),'HH:mm')
						               + ' On ' + FORMAT(Getdate(),'dd/MM/yyyy')
									   + ' By ' + @vname
								FROM   Allocations AL,
									   (SELECT id
										FROM   HistoryTypes
										WHERE  historytype = 'AllocationDuty') HT
								WHERE  AL.ID = @FromID
						   END

			   IF ( @@TRANCOUNT	> 0 )
				BEGIN
				 COMMIT  TRANSACTION
				END

			     SELECT '' AS errorMessage, 1 AS spStatus

		   END
	END TRY

	BEGIN CATCH
       IF ( ERROR_NUMBER() in (1204,1205,1222,3930) )
	    BEGIN
		 SELECT 'Somebody else is also editing this duty. Please try again' AS errorMessage, 0 spStatus
	    END
	   ELSE
	    BEGIN
		 SELECT ERROR_MESSAGE() AS errorMessage, 0 spStatus
		END
	END CATCH;

END
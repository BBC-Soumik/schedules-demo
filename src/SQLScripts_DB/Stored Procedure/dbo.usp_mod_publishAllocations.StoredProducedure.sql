USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_mod_PublishAllocations]    Script Date: 27/05/2025 13:10:44 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE OR ALTER      PROCEDURE [dbo].[usp_mod_PublishAllocations]
@weekNumber      INT,
@teamId          INT,
@isPublished     INT,
@futureAdhocDuty INT,
@pNetLogin       VARCHAR(30)

AS
BEGIN

   SET NOCOUNT ON;
   
   SET DATEFORMAT YMD
        
   DECLARE  @vuserID                  INT
   DECLARE  @vname                    VARCHAR(50)
   DECLARE  @vIsPublished             INT;
   DECLARE  @vAllocationID            INT;
   DECLARE  @HistoryTypeID            INT;
   DECLARE  @History                  VARCHAR(MAX);
   
   DECLARE  @TempAdHocDutyList	TABLE (adhocid INT,
                                       ixyearweek INT,
                                       ixdayinweek INT)

	DECLARE  @TempID TABLE (ID INT, APID INT, IsPublished INT );

    SELECT  @vname =  CASE WHEN (sp.DisplayName IS NULL) 
	                        THEN CASE WHEN (sd.PreferredForename IS NULL or sd.PreferredForename = '')
                                    THEN (sd.Forename + ' ' + sd.Surname) 
									ELSE (sd.PreferredForename + ' ' + sd.Surname)    END
                            ELSE sp.DisplayName END 
	FROM StaffDetails sd (nolock)
	LEFT JOIN ScheduledPeople sp (nolock) on sp.StaffDetailsID = sd.StaffID
	WHERE sd.NetLogin=@pNetLogin	 

   
   select @vuserID = UserID 
     from [dbo].[Users] 
    where NetLogin = @pNetLogin     
    
    BEGIN TRANSACTION

	               SELECT @vIsPublished = Isnull(IsPublished,0),
				          @vAllocationID = AllocationID
                     FROM dbo.Allocations_published_weeks 
                    WHERE WeekNumber = @weekNumber 
                      and SchedulingTeamId = @teamId ;

					SELECT @HistoryTypeID = ID
					  FROM HistoryTypes
					 WHERE HistoryType = 'PublishWeek'

         IF ( @vIsPublished > 0  )              
            BEGIN
            
                DELETE AJP 
                  FROM [dbo].[Allocations_Jobs_Publish] AJP 
                 INNER JOIN [dbo].[Allocations_Publish] AP ON AP.ID=AJP.allocationid
                 WHERE AP.WeekNumber = @weekNumber
                   AND AP.SchedulingTeamId = @teamId            

                DELETE AP 
                  FROM [dbo].[Allocations_Publish] AP 
                 WHERE AP.WeekNumber = @weekNumber
                   AND AP.SchedulingTeamId = @teamId
                   
            END
            
        IF  @isPublished = 0        
            BEGIN
            
                UPDATE Allocations_published_weeks 
                   SET IsPublished=0,
                       Updatedby = @vuserID,
                       UpdatedDate = cast(getdate() as datetime) 
                WHERE WeekNumber = @weekNumber 
				  AND SchedulingTeamId = @teamId 

			   SET @History = 'The published allocations for '+RIGHT(cast(@weekNumber as VARCHAR),2) + '/' 
				             + LEFT(cast(@weekNumber as VARCHAR),len(cast(@weekNumber as VARCHAR))-2)
							 +' were deleted on '
							 + FORMAT(Getdate(),'dd/MM/yyyy') + ' at '
							 + FORMAT(Getdate(),'HH:mm')
							 + ' by '
							 + @vname
				  
				EXEC [usp_mod_AllocationHistory] @vAllocationid,@HistoryTypeID,@vuserID,@History,1;          
            
            END
        
        IF  @isPublished = 1                   
          BEGIN
                   
            INSERT INTO [dbo].[Allocations_Publish]
                        (allocateinstanceid,
                         departmentid,
                         allocationid,
                         staffnumber,
                         dutyname,
                         duration,
                         weeknumber,
                         iday,
                         starttime,
                         endtime,
                         actinggrade,
                         sortcode,
                         leaveid,
                         manualerr,
                         dutycomments,
                         basecode,
                         backcolour,
                         fontcolour,
                         personcomments,
                         adhocduty,
                         markedovertime,
                         markedptextraday,
                         markedcompleave,
                         markedsickness,
                         manualotamount,
                         manualotexcbreaksamount,
                         unallocated,
                         schedulingteamid,
                         schedulingpersonid,
                         dutydate,
                         startdate,
                         enddate,
                         isattention,
                         isrequest,
                         aftermidnight,
                         dutyprogramid,
						 DutyProgramId2,
						 DutyProgramId3,
						 DutyProgramId4,
						 DutyProgramId5,
						 DutyProgramId6,
                         dutybreaktime,
                         dutycolorid,
                         ispublished,
                         ishometeam,
                         markwiad,
                         markactual,
                         isedited,
                         mannualothours,
                         isactive,
                         markwtd,
                         wtdcomments,
                         iseditable,
                         origallocationid,
                         masterdutyid,
                         isactiveduty,
                         iscompareedited,
						 DutyTeamID,
						 LeaveStartTime,
						 LeaveEndTime)
            SELECT al.allocateinstanceid,
                   departmentid,
                   al.ID,
                   staffnumber,
                   CASE WHEN ISNULL(DutyTeamID,0) > 0 AND DutyTeamID <> al.schedulingteamid 
				         AND ISNULL(AP.IsPublished,0) = 0
				        THEN 'U' ELSE dutyname END AS dutyname,
                   CASE WHEN ISNULL(DutyTeamID,0) > 0 AND DutyTeamID <> al.schedulingteamid 
				         AND ISNULL(AP.IsPublished,0) = 0
				        THEN 0 ELSE duration END AS duration,
                   al.weeknumber,
                   iday,
                   CASE WHEN ISNULL(DutyTeamID,0) > 0 AND DutyTeamID <> al.schedulingteamid 
				         AND ISNULL(AP.IsPublished,0) = 0
				        THEN 0 ELSE starttime END AS starttime,
                   CASE WHEN ISNULL(DutyTeamID,0) > 0 AND DutyTeamID <> al.schedulingteamid 
				         AND ISNULL(AP.IsPublished,0) = 0
				        THEN 0 ELSE endtime END AS endtime,
                   actinggrade,
                   sortcode,
                   leaveid,
                   manualerr,
                   dutycomments,
                   basecode,
                   backcolour,
                   fontcolour,
                   personcomments,
                   adhocduty,
                   markedovertime,
                   markedptextraday,
                   markedcompleave,
                   markedsickness,
                   manualotamount,
                   manualotexcbreaksamount,
                   unallocated,
                   al.schedulingteamid,
                   schedulingpersonid,
                   dutydate,
                   startdate,
                   enddate,
                   isattention,
                   isrequest,
                   aftermidnight,
                   dutyprogramid,
				   DutyProgramId2,
				   DutyProgramId3,
				   DutyProgramId4,
				   DutyProgramId5,
				   DutyProgramId6,
                   CASE WHEN ISNULL(DutyTeamID,0) > 0 AND DutyTeamID <> al.schedulingteamid 
				         AND ISNULL(AP.IsPublished,0) = 0
				        THEN 0 ELSE dutybreaktime END AS dutybreaktime,
                   CASE WHEN ISNULL(DutyTeamID,0) > 0 AND DutyTeamID <> al.schedulingteamid 
				         AND ISNULL(AP.IsPublished,0) = 0
				        THEN 0 ELSE dutycolorid END AS dutycolorid, 
                   1 as ispublished,
                   ishometeam,
                   markwiad,
                   markactual,
                   isedited,
                   mannualothours,
                   isactive,
                   markwtd,
                   wtdcomments,
                   iseditable,
                   origallocationid,
                   masterdutyid,
                   isactiveduty,
                   iscompareedited,
				   DutyTeamID,
				   LeaveStartTime,
				   LeaveEndTime
            FROM   [dbo].[Allocations] AL
			INNER JOIN TimeDimension TD ON AL.WeekNumber = TD.ixYearWeek AND AL.iDay = TD.ixDayInWeek
			LEFT JOIN Allocations_published_weeks AP on ap.WeekNumber = al.WeekNumber and ap.SchedulingTeamID = al.DutyTeamID
            WHERE  al.schedulingteamid = @teamId  
			  AND  TD.ixYearWeek = @weekNumber               

        INSERT INTO [dbo].[Allocations_Jobs_Publish]
                    (allocateinstanceid,
                     departmentid,
                     allocationid,
                     allocatejobid,
                     staffnumber,
                     weeknumber,
                     iday,
                     programme,
                     contact,
                     location,
                     jobname,
                     starttime,
                     endtime,
                     jobbackcolour,
                     jobfontcolour,
                     comments,
                     masterjobid,
                     adhocduty,
                     unallocated,
                     schedulingpersonid,
                     programmeid,
                     jobdefaultcolour,
                     aftermidnight,
                     schedulingteamid,
                     edited,
                     ispublished,
                     isedited,
                     isactive,
                     job_info)
            SELECT AJ.allocateinstanceid,
                   AJ.departmentid,
                   AP.ID,
                   AJ.ID,
                   AJ.staffnumber,
                   AJ.weeknumber,
                   AJ.iday,
                   AJ.programme,
                   AJ.contact,
                   AJ.location,
                   AJ.jobname,
                   AJ.starttime,
                   AJ.endtime,
                   AJ.jobbackcolour,
                   AJ.jobfontcolour,
                   AJ.comments,
                   AJ.masterjobid,
                   AJ.adhocduty,
                   AJ.unallocated,
                   AJ.schedulingpersonid,
                   AJ.programmeid,
                   AJ.jobdefaultcolour,
                   AJ.aftermidnight,
                   AJ.schedulingteamid,
                   AJ.edited,
                   1 as ispublished,
                   AJ.isedited,
                   AJ.isactive,
                   AJ.job_info
             FROM [dbo].[Allocations_Jobs] AJ
            INNER JOIN [dbo].[Allocations] AL ON AL.id = AJ.allocationid
            INNER JOIN [dbo].[Allocations_Publish] AP ON AL.id = AP.allocationid
            WHERE AL.weeknumber = @weekNumber
              AND AL.schedulingteamid = @teamId    

                UPDATE dbo.Allocations_published_weeks 
                   SET IsPublished = 1,
                       Updatedby = @vuserID ,
                       UpdatedDate = cast(getdate() as datetime) 
                WHERE WeekNumber = @weekNumber 
				  AND SchedulingTeamId = @teamId

			INSERT INTO @TempID
			SELECT TAL.ID,0,0 
              FROM Allocations AL
			 INNER JOIN TimeDimension TD ON AL.WeekNumber = TD.ixYearWeek AND AL.iDay = TD.ixDayInWeek
			 INNER JOIN Allocations TAL on TAL.WeekNumber = AL.WeekNumber
										AND TAL.iDay = AL.iDay
										AND TAL.SchedulingPersonID = AL.SchedulingPersonID										
             WHERE al.schedulingteamid = @teamId  
			   AND TD.ixYearWeek = @weekNumber  
			   AND TAL.SchedulingTeamId <> @teamId
			   AND (AL.DutyTeamID IS NULL OR  AL.DutyTeamID = AL.SchedulingTeamId)
			   AND AL.SchedulingPersonID > 0

			IF EXISTS (SELECT 1 FROM @TempID )
			 BEGIN

			    UPDATE TD
				   SET TD.IsPublished = 1,
					   TD.APID = AP.ID
				  FROM @TempID TD
				 INNER JOIN Allocations_Publish AP ON TD.ID = AP.AllocationID;

                DELETE AJP 
                  FROM [dbo].[Allocations_Jobs_Publish] AJP 
                 INNER JOIN [dbo].[Allocations_Publish] AP ON AP.ID=AJP.allocationid
				 INNER JOIN @TempID TD on TD.ID = AP.AllocationID
				 WHERE TD.IsPublished = 1

                DELETE AP 
                  FROM Allocations_Publish AP
				 INNER JOIN @TempID TD on TD.ID = AP.AllocationID
				 WHERE TD.IsPublished = 1
                   
                  
					INSERT INTO [dbo].[Allocations_Publish]
								(allocateinstanceid,
								 departmentid,
								 allocationid,
								 staffnumber,
								 dutyname,
								 duration,
								 weeknumber,
								 iday,
								 starttime,
								 endtime,
								 actinggrade,
								 sortcode,
								 leaveid,
								 manualerr,
								 dutycomments,
								 basecode,
								 backcolour,
								 fontcolour,
								 personcomments,
								 adhocduty,
								 markedovertime,
								 markedptextraday,
								 markedcompleave,
								 markedsickness,
								 manualotamount,
								 manualotexcbreaksamount,
								 unallocated,
								 schedulingteamid,
								 schedulingpersonid,
								 dutydate,
								 startdate,
								 enddate,
								 isattention,
								 isrequest,
								 aftermidnight,
								 dutyprogramid,
								 DutyProgramId2,
								 DutyProgramId3,
								 DutyProgramId4,
								 DutyProgramId5,
								 DutyProgramId6,
								 dutybreaktime,
								 dutycolorid,
								 ispublished,
								 ishometeam,
								 markwiad,
								 markactual,
								 isedited,
								 mannualothours,
								 isactive,
								 markwtd,
								 wtdcomments,
								 iseditable,
								 origallocationid,
								 masterdutyid,
								 isactiveduty,
								 iscompareedited,
								 DutyTeamID,
								 LeaveStartTime,
								 LeaveEndTime)
					SELECT al.allocateinstanceid,
						   departmentid,
						   al.ID,
						   staffnumber,
						   dutyname,
						   duration,
						   al.weeknumber,
						   iday,
						   starttime,
						   endtime,
						   actinggrade,
						   sortcode,
						   leaveid,
						   manualerr,
						   dutycomments,
						   basecode,
						   backcolour,
						   fontcolour,
						   personcomments,
						   adhocduty,
						   markedovertime,
						   markedptextraday,
						   markedcompleave,
						   markedsickness,
						   manualotamount,
						   manualotexcbreaksamount,
						   unallocated,
						   al.schedulingteamid,
						   schedulingpersonid,
						   dutydate,
						   startdate,
						   enddate,
						   isattention,
						   isrequest,
						   aftermidnight,
						   dutyprogramid,
						   DutyProgramId2,
						   DutyProgramId3,
						   DutyProgramId4,
						   DutyProgramId5,
						   DutyProgramId6,
						   dutybreaktime,
						   dutycolorid, 
						   1 as ispublished,
						   ishometeam,
						   markwiad,
						   markactual,
						   isedited,
						   mannualothours,
						   isactive,
						   markwtd,
						   wtdcomments,
						   iseditable,
						   origallocationid,
						   masterdutyid,
						   isactiveduty,
						   iscompareedited,
						   DutyTeamID,
						   LeaveStartTime,
						   LeaveEndTime
					FROM   [dbo].[Allocations] AL
					INNER JOIN @TempID TD on TD.ID = AL.ID
					WHERE TD.IsPublished = 1

				INSERT INTO [dbo].[Allocations_Jobs_Publish]
							(allocateinstanceid,
							 departmentid,
							 allocationid,
							 allocatejobid,
							 staffnumber,
							 weeknumber,
							 iday,
							 programme,
							 contact,
							 location,
							 jobname,
							 starttime,
							 endtime,
							 jobbackcolour,
							 jobfontcolour,
							 comments,
							 masterjobid,
							 adhocduty,
							 unallocated,
							 schedulingpersonid,
							 programmeid,
							 jobdefaultcolour,
							 aftermidnight,
							 schedulingteamid,
							 edited,
							 ispublished,
							 isedited,
							 isactive,
							 job_info)
					SELECT AJ.allocateinstanceid,
						   AJ.departmentid,
						   TD.APID,
						   AJ.ID,
						   AJ.staffnumber,
						   AJ.weeknumber,
						   AJ.iday,
						   AJ.programme,
						   AJ.contact,
						   AJ.location,
						   AJ.jobname,
						   AJ.starttime,
						   AJ.endtime,
						   AJ.jobbackcolour,
						   AJ.jobfontcolour,
						   AJ.comments,
						   AJ.masterjobid,
						   AJ.adhocduty,
						   AJ.unallocated,
						   AJ.schedulingpersonid,
						   AJ.programmeid,
						   AJ.jobdefaultcolour,
						   AJ.aftermidnight,
						   AJ.schedulingteamid,
						   AJ.edited,
						   1 as ispublished,
						   AJ.isedited,
						   AJ.isactive,
						   AJ.job_info
					 FROM [dbo].[Allocations_Jobs] AJ
					INNER JOIN @TempID TD on TD.ID = AJ.allocationid
					WHERE TD.IsPublished = 1

			 END

				SET @History = 'Week '+RIGHT(cast(@weekNumber as VARCHAR),2) + '/' 
				               + LEFT(cast(@weekNumber as VARCHAR),len(cast(@weekNumber as VARCHAR))-2)
							   +' was published on '
							   + FORMAT(Getdate(),'dd/MM/yyyy') + ' at '
							   + FORMAT(Getdate(),'HH:mm')
							   + ' by '
							   + @vname
				  
				EXEC [usp_mod_AllocationHistory] @vAllocationid,@HistoryTypeID,@vuserID,@History,1;    

               
        END
        
          IF (@isPublished = 1 AND @futureAdhocDuty = 1)
            BEGIN    
			
			        INSERT INTO @TempAdHocDutyList
                    SELECT adhocid,
					       TD1.ixyearweek,
                           TD1.ixdayinweek
                      FROM adhoc_duty AD
                           INNER JOIN ScheduledPersonTeam_LINK SL
                                   ON AD.schedulingteamid = SL.teamid
                                  AND AD.staffid = SL.scheduledpersonid
                           INNER JOIN TimeDimension TD1
                                   ON AD.startdate = TD1.ddatetime,
                           (SELECT Min(ddatetime)  StartDate,
                                   Max(ddatetime)  EndDate,
                                   Min(ixyearweek) weeknumber
                            FROM   TimeDimension
                            WHERE  ixyearweek = @weekNumber) TD
                    WHERE  AD.startdate > TD.enddate
                           AND Isnull(SL.startdate, AD.enddate) <= AD.enddate
                           AND Isnull(SL.enddate, AD.startdate) >= AD.startdate
						   AND scheduledType = 1
						   AND sl.IsHomeTeam = 1
                           AND ad.schedulingteamid = @teamId
                           AND Isnull(AD.IsWeekCreated,0)=0
						   AND NOT EXISTS ( SELECT 1
						                     FROM Allocations AL
											WHERE AL.WeekNumber = TD1.ixyearweek
											  AND AL.iDay = TD1.ixdayinweek
											  AND AL.SchedulingTeamId = AD.SchedulingTeamID
											  AND AL.SchedulingPersonID = AD.staffid )
						   
                 IF EXISTS ( SELECT TOP 1 * FROM @TempAdHocDutyList ) 
                  BEGIN							   				                          

                    INSERT INTO Allocations
                                (allocationid,
                                 dutyname,
                                 duration,
								 PlannedDuration,
                                 weeknumber,
                                 iday,
                                 starttime,
                                 endtime,
                                 dutycomments,
                                 personcomments,
                                 adhocduty,
                                 schedulingteamid,
                                 schedulingpersonid,
                                 dutydate,
                                 startdate,
                                 enddate,
								 aftermidnight,								 
                                 dutycolorid,
                                 ishometeam,
                                 isactive,
                                 iseditable,
                                 isactiveduty,
								 dutybreaktime,
								 origallocationid,
								 IsNeedCovering,
								 CreatedBy, 
								 CreatedDate,
								 UpdatedBy,
								 UpdatedDate)
                    SELECT 0,
                           AD.dutyname,
						   case when isnull(AD.duration,0) = 0 then 
								case when ad.endtime > ad.starttime then ad.endtime- ad.starttime
									 when ad.endtime < ad.starttime then (86400-ad.starttime)+ad.endtime end
							else  ad.duration end as duration,	
						   case when isnull(AD.duration,0) = 0 then 
								case when ad.endtime > ad.starttime then ad.endtime- ad.starttime
									 when ad.endtime < ad.starttime then (86400-ad.starttime)+ad.endtime end
							else  ad.duration end as PlannedDuration,								
                           TAD.ixyearweek,
                           TAD.ixdayinweek,
						   case when AD.StartTime >= 86400 then ( AD.StartTime - 86400) else AD.StartTime end AS starttime,
						   case when AD.EndTime >= 86400 then (AD.EndTime - 86400) else AD.EndTime end AS endtime,
                           ad.dutycomment,
                           ad.comment,
                           1,
                           ad.schedulingteamid,
                           ad.staffid,
                           Ad.startdate,
						   cast(  CASE
								 WHEN ad.starttime IS NOT NULL THEN Concat(
								 Format (ad.startdate, 'yyyy-MM-dd'),
																	' ', (
																	RIGHT(
																	'0' + Cast(Cast( case when AD.StartTime >= 86400 then ( AD.StartTime - 86400) else AD.StartTime end AS INT)
																	/ 3600
																	AS VARCHAR )
																	, 2)
																	+
																	':'
																	+ RIGHT('0' +
																	Cast((Cast( case when AD.StartTime >= 86400 then ( AD.StartTime - 86400) else AD.StartTime end AS INT) / 60
																	) % 60
																	AS VARCHAR), 2)
																			+ ':'
																			+ RIGHT('0' +
																	Cast(Cast( case when AD.StartTime >= 86400 then ( AD.StartTime - 86400) else AD.StartTime end AS INT) % 60
																	AS
																	VARCHAR ), 2)
																				+ '.000' ))
								 ELSE NULL
							   END     as datetime)              AS StartDate,
							   cast(CASE
								 WHEN ad.endtime IS NOT NULL THEN Concat(Format (CASE
																				   WHEN
																		 ( case when AD.EndTime >= 86400 then (AD.EndTime - 86400) else AD.EndTime end ) 
																		 < 	( case when AD.StartTime >= 86400 then ( AD.StartTime - 86400) else AD.StartTime end ) THEN
																				   DATEADD(DAY,1, AD.startdate)
																				   ELSE Ad.startdate
																				 END, 'yyyy-MM-dd'), ' '
																  , (
																	RIGHT('0' + Cast(Cast( case when AD.EndTime >= 86400 then (AD.EndTime - 86400) else AD.EndTime end AS
																	INT) /
																	3600 AS VARCHAR ), 2)
																	+ ':'
																	+ RIGHT('0' + Cast((Cast( case when AD.EndTime >= 86400 then (AD.EndTime - 86400) else AD.EndTime end
																	AS INT)
																	/ 60) % 60 AS VARCHAR), 2)
																	+ ':'
																	+ RIGHT('0' + Cast(Cast( case when AD.EndTime >= 86400 then (AD.EndTime - 86400) else AD.EndTime end
																	AS INT)
																	% 60 AS VARCHAR ), 2)
																	+ '.000' ))
								 ELSE NULL
							   END    as datetime)               AS EndDate,
						   CASE WHEN ( case when AD.EndTime >= 86400 then (AD.EndTime - 86400) else AD.EndTime end ) 
									 < 	( case when AD.StartTime >= 86400 then ( AD.StartTime - 86400) else AD.StartTime end ) 
								  THEN 1 ELSE 0 END AS aftermidnight,
                           ad.dutycolourid,
                           1,
                           1,
                           1,
                           1,
						   ISNULL(breaktime,0),
						   AD.adhocid,
						   AD.IsNeedCovering,
						   @vuserID, 
						   getutcdate(),
						   @vuserID, 
						   getutcdate()
                    FROM   adhoc_duty AD
				   INNER JOIN @TempAdHocDutyList TAD ON TAD.adhocid = AD.adhocid	       			  
                           
                    UPDATE AD
                       SET AD.IsWeekCreated = 1
                      FROM adhoc_duty AD
					 INNER JOIN @TempAdHocDutyList TAD ON TAD.adhocid = AD.adhocid	
						   
						INSERT INTO history (
										historytype,
										attributeid,
										HistorySubType,
										datetime,
										userid,
										history
										)		
						SELECT aht.id AS historytype,
							   al.id AS attributeid,
							   NULL AS HistorySubType,
							   HT.datetime,
							   @vuserID,
							   HT.history
						FROM   Allocations AL
						INNER JOIN @TempAdHocDutyList TAD ON TAD.adhocid = AL.origallocationid						
						INNER JOIN HISTORY HT ON HT.AttributeID = TAD.adhocid
						INNER JOIN HistoryTypes HY ON HT.HistoryType = HY.ID,
							   (SELECT id
								FROM   HistoryTypes
								WHERE  historytype = 'AllocationDuty') AHT
						WHERE AL.WeekNumber > @weekNumber
						  AND AL.schedulingteamid = @teamId
						  AND AL.adhocduty = 1
						  AND HY.HistoryType ='AdhocDuty'
						  
						INSERT INTO history
									(
												historytype,
												attributeid,
												HistorySubType,
												datetime,
												userid,
												history
									)		
						SELECT ht.id AS historytype,
							   al.id AS attributeid,
							   NULL  AS HistorySubType,
							   getdate(),
							   @vuserID,
							   'Created ' + CONVERT(VARCHAR, Getdate(), 108)
							   + ' On ' + CONVERT(VARCHAR, Getdate(), 103)
							   + ' By ' + @vname + '. Duty: ' + dutyname
						FROM   Allocations AL
						INNER JOIN @TempAdHocDutyList TAD ON TAD.adhocid = AL.origallocationid,
							   (SELECT id
								FROM   HistoryTypes
								WHERE  historytype = 'AllocationDuty') HT
						WHERE  AL.WeekNumber > @weekNumber
						  AND  AL.schedulingteamid = @teamId
						  AND  AL.adhocduty = 1	
 
						DELETE AJP 
						  FROM [dbo].[Allocations_Jobs_Publish] AJP 
						 INNER JOIN [dbo].[Allocations_Publish] AP ON AP.ID=AJP.allocationid
						 WHERE AP.WeekNumber > @weekNumber
						   AND AP.SchedulingTeamId = @teamId
						   AND AP.AdhocDuty = 1                    

						DELETE AP 
						  FROM [dbo].[Allocations_Publish] AP 
						 WHERE AP.WeekNumber > @weekNumber
						   AND AP.SchedulingTeamId = @teamId
						   AND AP.AdhocDuty = 1  			   
                           
                       
						INSERT INTO [dbo].[Allocations_Publish]
									(allocateinstanceid,
									 departmentid,
									 allocationid,
									 staffnumber,
									 dutyname,
									 duration,
									 weeknumber,
									 iday,
									 starttime,
									 endtime,
									 actinggrade,
									 sortcode,
									 leaveid,
									 manualerr,
									 dutycomments,
									 basecode,
									 backcolour,
									 fontcolour,
									 personcomments,
									 adhocduty,
									 markedovertime,
									 markedptextraday,
									 markedcompleave,
									 markedsickness,
									 manualotamount,
									 manualotexcbreaksamount,
									 unallocated,
									 schedulingteamid,
									 schedulingpersonid,
									 dutydate,
									 startdate,
									 enddate,
									 isattention,
									 isrequest,
									 aftermidnight,
									 dutyprogramid,
									 DutyProgramId2,
									 DutyProgramId3,
									 DutyProgramId4,
									 DutyProgramId5,
									 DutyProgramId6,
									 dutybreaktime,
									 dutycolorid,
									 ispublished,
									 ishometeam,
									 markwiad,
									 markactual,
									 isedited,
									 mannualothours,
									 isactive,
									 markwtd,
									 wtdcomments,
									 iseditable,
									 origallocationid,
									 masterdutyid,
									 isactiveduty,
									 iscompareedited,
									 DutyTeamID)
						SELECT allocateinstanceid,
							   departmentid,
							   id,
							   staffnumber,
							   dutyname,
							   duration,
							   weeknumber,
							   iday,
							   starttime,
							   endtime,
							   actinggrade,
							   sortcode,
							   leaveid,
							   manualerr,
							   dutycomments,
							   basecode,
							   backcolour,
							   fontcolour,
							   personcomments,
							   adhocduty,
							   markedovertime,
							   markedptextraday,
							   markedcompleave,
							   markedsickness,
							   manualotamount,
							   manualotexcbreaksamount,
							   unallocated,
							   schedulingteamid,
							   schedulingpersonid,
							   dutydate,
							   startdate,
							   enddate,
							   isattention,
							   isrequest,
							   aftermidnight,
							   dutyprogramid,
							   DutyProgramId2,
							   DutyProgramId3,
							   DutyProgramId4,
							   DutyProgramId5,
							   DutyProgramId6,
							   dutybreaktime,
							   dutycolorid,
							   1 as ispublished,
							   ishometeam,
							   markwiad,
							   markactual,
							   isedited,
							   mannualothours,
							   isactive,
							   markwtd,
							   wtdcomments,
							   iseditable,
							   origallocationid,
							   masterdutyid,
							   isactiveduty,
							   iscompareedited,
							   DutyTeamID
						FROM   [dbo].[Allocations]
						WHERE  weeknumber > @weekNumber
						   AND schedulingteamid = @teamId 
						   AND AdhocDuty = 1   

					INSERT INTO [dbo].[Allocations_Jobs_Publish]
								(allocateinstanceid,
								 departmentid,
								 allocationid,
								 allocatejobid,
								 staffnumber,
								 weeknumber,
								 iday,
								 programme,
								 contact,
								 location,
								 jobname,
								 starttime,
								 endtime,
								 jobbackcolour,
								 jobfontcolour,
								 comments,
								 masterjobid,
								 adhocduty,
								 unallocated,
								 schedulingpersonid,
								 programmeid,
								 jobdefaultcolour,
								 aftermidnight,
								 schedulingteamid,
								 edited,
								 ispublished,
								 isedited,
								 isactive,
								 job_info)
						SELECT AJ.allocateinstanceid,
							   AJ.departmentid,
							   AP.ID,
							   AJ.ID,
							   AJ.staffnumber,
							   AJ.weeknumber,
							   AJ.iday,
							   AJ.programme,
							   AJ.contact,
							   AJ.location,
							   AJ.jobname,
							   AJ.starttime,
							   AJ.endtime,
							   AJ.jobbackcolour,
							   AJ.jobfontcolour,
							   AJ.comments,
							   AJ.masterjobid,
							   AJ.adhocduty,
							   AJ.unallocated,
							   AJ.schedulingpersonid,
							   AJ.programmeid,
							   AJ.jobdefaultcolour,
							   AJ.aftermidnight,
							   AJ.schedulingteamid,
							   AJ.edited,
							   1 as ispublished,
							   AJ.isedited,
							   AJ.isactive,
							   AJ.job_info
						FROM   [dbo].[Allocations_Jobs] AJ
					   INNER JOIN [dbo].[Allocations] AL ON AL.id = AJ.allocationid
					   INNER JOIN [dbo].[Allocations_Publish] AP ON AL.id = AP.allocationid
						WHERE  AL.weeknumber > @weekNumber
						  AND  AL.schedulingteamid = @teamId   				   
						  AND  AL.AdhocDuty = 1  
				
				END
          
            END
    COMMIT TRANSACTION
END
USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_mod_PublishIndividulAllocations]    Script Date: 27/05/2025 13:11:09 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE OR ALTER  PROCEDURE [dbo].[usp_mod_PublishIndividulAllocations] 
@weekNumber		 INT,
@teamId			 INT,
@AllocationID 	 INT
AS
BEGIN

	SET NOCOUNT ON;

	DECLARE  @TempID TABLE (ID INT, IsPublished INT );
		
    BEGIN TRANSACTION

		IF EXISTS (SELECT TOP 1 WeekNumber 
		             FROM dbo.Allocations_published_weeks 
		            WHERE WeekNumber = @weekNumber 
					  AND SchedulingTeamId = @teamId 
					  AND IsNull(Ispublished,0) <> 0 )	    
            BEGIN

			INSERT INTO @TempID VALUES(@AllocationID,1)

			INSERT INTO @TempID
			SELECT TAL.ID,0 
              FROM Allocations AL
			 INNER JOIN TimeDimension TD ON AL.WeekNumber = TD.ixYearWeek AND AL.iDay = TD.ixDayInWeek
			 INNER JOIN Allocations TAL on TAL.WeekNumber = AL.WeekNumber
										AND TAL.iDay = AL.iDay
										AND TAL.SchedulingPersonID = AL.SchedulingPersonID										
             WHERE al.ID =  @AllocationID
			   AND TAL.ID <> @AllocationID
			   AND (AL.DutyTeamID IS NULL OR  AL.DutyTeamID = AL.SchedulingTeamId)
			   AND AL.SchedulingPersonID > 0

			    UPDATE TD
				   SET TD.IsPublished = 1
				  FROM @TempID TD
				 INNER JOIN Allocations_Publish AP ON TD.ID = AP.AllocationID;

				DELETE AJP 
				  FROM [dbo].[Allocations_Jobs_Publish] AJP 
				 INNER JOIN [dbo].[Allocations_Publish] AP ON AP.ID=AJP.allocationid
				 INNER JOIN @TempID TD on TD.ID = AP.AllocationID
				 WHERE TD.IsPublished = 1
				 

				DELETE AP 
				  FROM [dbo].[Allocations_Publish] AP 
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
			SELECT allocateinstanceid,
				   departmentid,
				   AL.ID,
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
			INNER JOIN @TempID TD on TD.ID = AL.ID
			LEFT JOIN Allocations_published_weeks AP on ap.WeekNumber = al.WeekNumber and ap.SchedulingTeamID = al.DutyTeamID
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
		    INNER JOIN [dbo].[Allocations] AL  ON AL.id = AJ.allocationid
			INNER JOIN [dbo].[Allocations_Publish] AP ON AL.id = AP.allocationid
			INNER JOIN @TempID TD on TD.ID = AL.ID
			WHERE  TD.IsPublished = 1

        END

    COMMIT TRANSACTION
END

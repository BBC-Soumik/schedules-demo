USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_fetch_XmasAllocationAndRota]    Script Date: 23/08/2022 16:37:53 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE  OR  ALTER  PROCEDURE [dbo].[usp_fetch_XmasAllocationAndRota]
@TeamID INT,
@Year INT

AS
BEGIN
	-- SET NOCOUNT ON added to prevent extra result sets from
	-- interfering with SELECT statements.
	SET NOCOUNT ON;
	

	SELECT WeekNumber, 
	       FullName, 
		   NetLogin, 
		   SchedulingTeamId,
		   DutyName,
		   SchedulingPersonID, 
		   DOTW, 
		   Duration, 
		   StartTime,
		   EndTime,
		   IsTemplate
	FROM
	(
	SELECT a.WeekNumber AS WeekNumber, 
	       CASE WHEN (sp.DisplayName IS NULL) THEN 
		        CASE WHEN (sd.PreferredForename IS NULL or sd.PreferredForename = '') THEN 
				 (sd.Forename + ' ' + sd.Surname) 
				ELSE (sd.PreferredForename + ' ' + sd.Surname)    END
            ELSE sp.DisplayName END  AS FullName, 
			sd.NetLogin, 
			spl.TeamID               AS SchedulingTeamId,
			a.DutyName               AS DutyName,
			a.SchedulingPersonID     AS SchedulingPersonID, 
			a.iDay                   AS DOTW, 
			a.Duration               AS Duration, 
		    a.StartTime              AS StartTime,
		    a.EndTime  as EndTime,
			0 As IsTemplate,
			rank() over (partition by a.weeknumber,a.iday order by (case when a.dutyname <> 'U' then 1 else 0 end) desc, a.ishometeam desc) AS rankcol
	   FROM dbo.Allocations_Publish as a (NOLOCK)	   
	  INNER JOIN ScheduledPeople as sp (NOLOCK) on sp.ScheduledPersonID = a.SchedulingPersonID
      INNER JOIN ScheduledPersonTeam_LINK (NOLOCK) as spl on sp.ScheduledPersonID = spl.ScheduledPersonID 
	  INNER JOIN (select ixYearWeek as WeekNumber, ixDayInWeek as iDay
					from TimeDimension
					where ( dDateTime between cast(CAST(@year-3 AS VARCHAR)+'-12-23' AS DATE) and CAST(CAST(@year-2 AS VARCHAR)+'-01-01' AS DATE) 
						   OR dDateTime between cast(CAST(@year-2 AS VARCHAR)+'-12-23' AS DATE) and CAST(CAST(@year-1 AS VARCHAR)+'-01-01' AS DATE)
						   OR dDateTime between cast(CAST(@year-1 AS VARCHAR)+'-12-23' AS DATE) and CAST(CAST(@year AS VARCHAR)+'-01-01' AS DATE))
	   ) AS TD ON a.weeknumber = TD.WeekNumber	AND a.iDay = TD.iDay		   
	  LEFT JOIN StaffDetails sd (NOLOCK) on sd.StaffID = sp.StaffDetailsID	  
	 WHERE spl.scheduledType = 1
	   AND spl.TeamID = @TeamID
	   AND spl.IsHomeTeam = 1
	   And CAST(getdate() AS DATE) BETWEEN ISNULL(spl.StartDate,CAST(getdate() AS DATE)) AND ISNULL(spl.EndDate,CAST(getdate() AS DATE))	 			
		) FD where rankcol = 1
		order by FullName, WeekNumber, DOTW
		
 END
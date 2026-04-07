USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_GetStudioUsage]    Script Date: 18/10/2022 19:38:36 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE OR ALTER  PROCEDURE [dbo].[usp_GetStudioUsage]
@intWeek INT,
@intDay INT,
@intTeamId INT

AS
BEGIN
	SET NOCOUNT ON;

	SELECT  CASE WHEN (sp.DisplayName IS NULL) THEN 
				CASE WHEN (sd.PreferredForename IS NULL or sd.PreferredForename = '') 
				THEN (sd.Forename + '' + sd.Surname) 
				ELSE (sd.PreferredForename + '' + sd.Surname) END
            ELSE sp.DisplayName END AS FullName, 
			aj.ID AS JobID, 
			aj.JobName AS JobName, 
			aj.StartTime AS StartTime, 
			aj.EndTime AS EndTime, 
			CAST(aj.JobBackColour AS nvarchar) AS JobBackColour, 
			CAST(aj.JobFontColour AS nvarchar) AS JobFontColour, 
			st.studio AS Studio
	FROM Allocations_Jobs_Publish AS aj WITH (NOLOCK) 
	INNER JOIN Allocations_Publish AP WITH (NOLOCK) ON AP.ID = AJ.AllocationID
	INNER JOIN ScheduledPeople as sp WITH (NOLOCK) ON ap.SchedulingPersonID = sp.ScheduledPersonID
	INNER JOIN  Studios AS st ON LEFT(aj.JobName, CASE WHEN CharIndex(' ', aj.JobName) = 0  THEN Len(LTrim(aj.JobName)) ELSE CharIndex(' ', LTrim(aj.JobName)) - 1 END) = st.studio 
	LEFT JOIN StaffDetails AS sd ON sp.StaffDetailsID = sd.StaffID 
	WHERE (ap.schedulingTeamId = @intTeamId) 
	AND (ap.WeekNumber = @intWeek) 
	AND (ap.iDay = @intDay) 
	AND (ISNULL(aj.UnAllocated, 0) = 0)
	GROUP BY  CASE WHEN (sp.DisplayName IS NULL) THEN CASE WHEN (sd.PreferredForename IS NULL or sd.PreferredForename = '')
                THEN (sd.Forename + '' + sd.Surname) ELSE (sd.PreferredForename + '' + sd.Surname)    END
            ELSE sp.DisplayName END, aj.ID, aj.JobName, aj.StartTime, aj.EndTime, CAST(aj.JobBackColour AS nvarchar), CAST(aj.JobFontColour AS nvarchar), st.studio
	ORDER BY  studio
   
END

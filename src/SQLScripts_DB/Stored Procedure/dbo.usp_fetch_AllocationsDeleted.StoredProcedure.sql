USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_fetch_AllocationsDeleted]    Script Date: 14/04/2022 16:26:54 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE OR ALTER  PROCEDURE [dbo].[usp_fetch_AllocationsDeleted]
@intDay INT,
@intWeek INT,
@teamId INT

AS
BEGIN
	-- SET NOCOUNT ON added to prevent extra result sets from
	-- interfering with SELECT statements.
	SET NOCOUNT ON;
	
	SELECT AL.ID DutyID, AL.DutyName, AL.Duration, AL.StartTime AS DutyStartTime, AL.EndTime AS DutyEndTime,
	aj.ID JobID, aj.AllocationID, aj.ProgrammeId, PS.Programme,
	aj.JobName, aj.StartTime AS JobStartTime, aj.EndTime AS JobEndTime
	FROM Allocations (NoLock) as AL
	left join Allocations_jobs (NoLock) AS AJ on AJ.AllocationID = AL.ID
	LEFT JOIN Programmes AS PS ON aj.ProgrammeId = PS.ID
	WHERE AL.WeekNumber = @intWeek
	AND AL.iDay = @intDay
	AND AL.SchedulingTeamId = @teamId
	AND AL.isActive = 0
	AND ISNULL(DutyName,'') <> ''
	UNION
	SELECT AL.ID, AL.DutyName, AL.Duration, AL.StartTime AS DutyStartTime, AL.EndTime AS DutyEndTime,
	aj.ID, aj.AllocationID, aj.ProgrammeId, PS.Programme,
	aj.JobName, aj.StartTime AS JobStartTime, aj.EndTime AS JobEndTime
	FROM Allocations (NoLock) as AL
	INNER join Allocations_jobs (NoLock) AS AJ on AJ.AllocationID = AL.ID
	LEFT JOIN Programmes AS PS ON aj.ProgrammeId = PS.ID
	WHERE AL.WeekNumber = @intWeek
	AND AL.iDay = @intDay
	AND AL.SchedulingTeamId = @teamId
	AND AL.isActive = 0
	AND ISNULL(DutyName,'') = ''
	AND AJ.isActive = 0
		
 END
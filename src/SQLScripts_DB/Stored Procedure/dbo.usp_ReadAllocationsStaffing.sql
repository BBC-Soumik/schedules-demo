SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
-- =============================================
-- Author:		HCL
-- Create date: 11-Apr, 2022
-- Description:	
-- exec usp_ReadAllocationsStaffing 202215, 134
-- =============================================
CREATE OR ALTER PROCEDURE usp_ReadAllocationsStaffing 
	@intStartWeekNumber INT,
	@intTeamId INT
AS
BEGIN
	SET NOCOUNT ON;
	IF(@intTeamId = 0)
	BEGIN
		SELECT StaffDetails.StaffID, ScheduledPeople.DisplayName AS FullName, schedulingTeams.schedulingTeamId AS StaffDepartmentID, StaffDetails.StaffNumber, StaffDetails.NetLogin, Allocations.dutyBreakTime, ScheduledPersonTeam_LINK.SortCode,
			Allocations.WeekNumber, Allocations.iDay, Allocations.ID AS DutyID, Allocations.SchedulingTeamID AS AllocationDepartmentID, 
			schedulingTeams.schedulingTeamName AS AllocationDepartmentName, 0 AS iscopy, 
			Allocations.isEdited AS isedited, Allocations.DutyName AS DutyName, Allocations.StartTime AS StartTime, Allocations.EndTime AS EndTime, 
			Allocations.Duration AS Duration, CAST(Allocations.BackColour AS nvarchar) AS AllocBackColour, 
			CAST(Allocations.FontColour AS nvarchar) AS AllocFontColour, CASE WHEN Allocations.DutyComments IS NULL 
			THEN 0 ELSE DataLength(Allocations.DutyComments) END AS DutyComments, CASE WHEN Allocations.PersonComments IS NULL THEN 0 ELSE DataLength(Allocations.PersonComments) 
			END AS PersonComments, ScheduledPersonTeam_LINK.fontcolour AS StaffTextColour, ScheduledPersonTeam_LINK.BackgroundColour as StaffColour 
		FROM   Allocations 
				inner Join ScheduledPeople ON Allocations.SchedulingPersonID = ScheduledPeople.ScheduledPersonID
		left outer join StaffDetails On ScheduledPeople.StaffDetailsID = StaffDetails.StaffID
		Inner Join ScheduledPersonTeam_LINK ON ScheduledPersonTeam_LINK.ScheduledPersonID = ScheduledPeople.ScheduledPersonID 
			AND ScheduledPersonTeam_LINK.IsHomeTeam = 1 AND Allocations.SchedulingTeamId = ScheduledPersonTeam_LINK.TeamID
		inner join schedulingTeams ON ScheduledPersonTeam_LINK.TeamID = schedulingTeams.schedulingTeamId 
		WHERE (Allocations.WeekNumber = @intStartWeekNumber) AND Allocations.Duration <> 0 
		AND Allocations.DutyDate between isNull(ScheduledPersonTeam_LINK.StartDate, Allocations.DutyDate)  AND isNull(ScheduledPersonTeam_LINK.EndDate, Allocations.DutyDate)
		AND ScheduledPersonTeam_LINK.scheduledType = 1
		AND (Allocations.DutyName LIKE N'[a-zA-z][ ]%' OR Allocations.DutyName LIKE N'[a-zA-z][8]%')
	END
	ELSE
	BEGIN
		SELECT StaffDetails.StaffID, ScheduledPeople.DisplayName AS FullName, schedulingTeams.schedulingTeamId AS StaffDepartmentID, StaffDetails.StaffNumber, StaffDetails.NetLogin, Allocations.dutyBreakTime, ScheduledPersonTeam_LINK.SortCode, 
			Allocations.WeekNumber, Allocations.iDay, Allocations.ID AS DutyID, Allocations.SchedulingTeamID AS AllocationDepartmentID, 
			schedulingTeams.schedulingTeamName AS AllocationDepartmentName, 0 AS iscopy, 
			Allocations.isEdited AS isedited, Allocations.DutyName AS DutyName, Allocations.StartTime AS StartTime, Allocations.EndTime AS EndTime, 
			Allocations.Duration AS Duration, CAST(Allocations.BackColour AS nvarchar) AS AllocBackColour, 
			CAST(Allocations.FontColour AS nvarchar) AS AllocFontColour, CASE WHEN Allocations.DutyComments IS NULL 
			THEN 0 ELSE DataLength(Allocations.DutyComments) END AS DutyComments, CASE WHEN Allocations.PersonComments IS NULL THEN 0 ELSE DataLength(Allocations.PersonComments) 
			END AS PersonComments, ScheduledPersonTeam_LINK.fontcolour AS StaffTextColour, ScheduledPersonTeam_LINK.BackgroundColour as StaffColour 
		FROM   Allocations 
				inner Join ScheduledPeople ON Allocations.SchedulingPersonID = ScheduledPeople.ScheduledPersonID
		left outer join StaffDetails On ScheduledPeople.StaffDetailsID = StaffDetails.StaffID
		Inner Join ScheduledPersonTeam_LINK ON ScheduledPersonTeam_LINK.ScheduledPersonID = ScheduledPeople.ScheduledPersonID 
			AND ScheduledPersonTeam_LINK.IsHomeTeam = 1 AND Allocations.SchedulingTeamId = ScheduledPersonTeam_LINK.TeamID
		inner join schedulingTeams ON ScheduledPersonTeam_LINK.TeamID = schedulingTeams.schedulingTeamId 
		WHERE (Allocations.WeekNumber >= @intStartWeekNumber) AND Allocations.Duration <> 0 
		AND Allocations.DutyDate between isNull(ScheduledPersonTeam_LINK.StartDate, Allocations.DutyDate)  AND isNull(ScheduledPersonTeam_LINK.EndDate, Allocations.DutyDate)
		AND ScheduledPersonTeam_LINK.scheduledType = 1 AND schedulingTeams.schedulingTeamId = @intTeamId 
		AND (Allocations.DutyName LIKE N'[a-zA-z][ ]%' OR Allocations.DutyName LIKE N'[a-zA-z][8]%')
	END
END
GO

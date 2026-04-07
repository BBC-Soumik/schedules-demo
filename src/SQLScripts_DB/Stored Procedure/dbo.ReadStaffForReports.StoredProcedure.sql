USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[ReadStaffForReports]    Script Date: 01/03/2024 14:18:39 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO

-- =============================================
-- Author:		HCL
-- Create date: 25-04-2022
-- Description:	This SP is used to get staff details by team
-- =============================================
CREATE OR ALTER    PROCEDURE [dbo].[ReadStaffForReports] 
	@teamId INT
AS
BEGIN
	SET NOCOUNT ON;

    select distinct SP.DisplayName AS FullName, SD.StaffNumber, SPTL.TeamID DepartmentId, ISNULL(SD.NetLogin, N'') AS Login, 
                0 AS HidePerson, SPTL.SortCode , SCP.EFT,
				SCP.JobTitle AS TeamDescription, isNull(UWC.HideStaffList, 0) HidePerson
				   from ScheduledPeople SP  WITH (NOLOCK)
		INNER JOIN ScheduledPersonTeam_LINK SPTL ON SPTL.ScheduledPersonID = SP.ScheduledPersonID
		INNER JOIN StaffDetails SD ON SD.StaffID = SP.StaffDetailsID
		INNER JOIn Staffconfig_Processed SCP ON SCP.StaffID = SD.StaffID 
		Inner JOIN schedulingTeams ST ON ST.schedulingTeamId = SPTL.TeamID
		LEFT JOIN User_Web_Config UWC ON UWC.SchedulingTeamId = ST.schedulingTeamId AND UWC.Login = SD.NetLogin
		WHERE SPTL.TeamID = @teamId and sptl.scheduledType = 1 and SPTL.IsHomeTeam = 1 
		AND GETDATE() between sptl.StartDate and sptl.EndDate
		AND GETDATE() between SCP.StartDate and SCP.EndDate
		 ORDER BY            FullName

END

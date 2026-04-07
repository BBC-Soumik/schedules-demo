SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
-- =============================================
-- Author:		HCL
-- Create date: 10-05-2022
-- Description:	used to return staff details as per team id
-- =============================================
CREATE OR ALTER PROCEDURE usp_GetStaffInTeamWithRota 
	@teamId INT
AS
BEGIN
	SET NOCOUNT ON;

    select SP.DisplayName AS fullname, SD.StaffNumber, SP.ScheduledPersonID from ScheduledPeople SP  WITH (NOLOCK)
	INNER JOIN RotaPeople RP ON RP.ScheduledPersonID = SP.ScheduledPersonID
	INNER JOIN MasterRotas MR ON MR.RotaID = RP.RotaID
	LEFT JOIN StaffDetails SD ON SD.StaffID = SP.StaffDetailsID
	WHERE MR.TeamID = @teamId
	GROUP BY sp.DisplayName, SD.StaffNumber, SP.ScheduledPersonID
	ORDER BY SP.DisplayName

END
GO

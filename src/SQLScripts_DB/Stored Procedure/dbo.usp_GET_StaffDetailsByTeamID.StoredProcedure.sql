USE [ALLOCATE7]

SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO

--Declare variable
DECLARE @strSQL NVARCHAR(max)

--Check if the stored procedure already exists or not so we can either use ALTER or CREATE for the script
IF EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[usp_GET_StaffDetailsByTeamID]') AND type in (N'P', N'PC'))
SET @strSQL = N'ALTER '
ELSE
SET @strSQL = N'CREATE '

--Execute the script statement
Set @strSQL= @strSQL + N'PROCEDURE [dbo].[usp_GET_StaffDetailsByTeamID]
@teamid INT
AS
BEGIN
	-- SET NOCOUNT ON added to prevent extra result sets from
	-- interfering with SELECT statements.
	SET NOCOUNT ON;
		SELECT DISTINCT sp.DisplayName,sd.Forename + N''  '' + sd.Surname AS FullName,sd.ExternalEmail as NonBBCEmail,sd.OfficeMobile,sd.InternalEmail as BBCEmail,sd.AltTelephone as NonBBCPhNo ,sd.OfficeExtension,sd.StaffID,sd.StaffNumber,spt.scheduledType,sd.Forename,sd.PreferredForename,sd.Surname,sp.ScheduledPersonID FROM StaffDetails sd
			join ScheduledPeople sp on sp.StaffDetailsID = sd.StaffID
			JOIN ScheduledPersonTeam_LINK spt on spt.ScheduledPersonID = sp.ScheduledPersonID and   isnull(spt.EndDate,''9999-01-01'') >= getdate() 
			WHERE spt.TeamID = @teamid ORDER BY FullName
END
'

EXEC dbo.sp_executesql @strSQL

GO
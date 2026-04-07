USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_GET_AllHomeScheduledPersonListsByTeamID]    Script Date: 05/07/2022 15:04:52 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE OR ALTER  PROCEDURE [dbo].[usp_GET_AllHomeScheduledPersonListsByTeamID] 
		-- Add the parameters for the stored procedure here
@teamid INT
AS
BEGIN
	-- SET NOCOUNT ON added to prevent extra result sets from
	-- interfering with SELECT statements.
	SET NOCOUNT ON;
						SELECT (sp.DisplayLastName + ' ' + sp.DisplayFirstName)  AS FullName,spt.scheduledType,sp.ScheduledPersonID 
					FROM ScheduledPeople sp (NOLOCK)
					JOIN ScheduledPersonTeam_LINK spt (NOLOCK) on spt.ScheduledPersonID = SP.ScheduledPersonID and    spt.IsHomeTeam = 1  AND isnull(spt.EndDate,'9999-01-01') >= getdate() and spt.StartDate<=getdate() 
					WHERE spt.TeamID = @teamid and spt.scheduledType=1 ORDER BY FullName ASC


END
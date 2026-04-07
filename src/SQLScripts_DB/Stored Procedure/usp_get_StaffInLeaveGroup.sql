USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_get_StaffInLeaveGroup]    Script Date: 28/10/2022 13:26:11 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE OR ALTER      PROCEDURE [dbo].[usp_get_StaffInLeaveGroup] 
	-- Add the parameters for the stored procedure here
	@groupid int
AS
BEGIN
	-- SET NOCOUNT ON added to prevent extra result sets from
	-- interfering with SELECT statementsss.
	SET NOCOUNT ON;

    -- Select statements for procedure here
	SELECT CASE WHEN sp.ScheduledPersonID IS NULL THEN CASE WHEN (sd.PreferredForename IS NULL or sd.PreferredForename = '')
                THEN CASE WHEN (sd.Surname IS NULL or sd.Surname = '') THEN  sd.Forename ELSE (sd.Surname + ', ' + sd.Forename)END  ELSE
				CASE WHEN (sd.Surname IS NULL or sd.Surname = '') THEN  sd.PreferredForename ELSE (sd.Surname + ', ' + sd.PreferredForename) END   END
        ELSE CASE WHEN (sp.DisplayLastName IS NULL or sp.DisplayLastName = '') THEN sp.DisplayFirstName ELSE (sp.DisplayLastName + ', '+ sp.DisplayFirstName) END END AS userDisplayName,
CASE WHEN st.schedulingTeamId IS NULL THEN '-' ELSE st.schedulingTeamName END AS teamname,
ISNULL(swcl.Admin, 0) AS Admin,swcl.EFT,swcl.EFT1,swcl.EFTSummer,swcl.Login
,CASE WHEN DATALENGTH(swcl.EFTNotes) IS NULL THEN 0 ELSE DATALENGTH(swcl.EFTNotes) END AS EFTNotes,swcl.ID
 from Staff_Web_Config_LeaveGroups_Link swcl (nolock)
join StaffDetails sd (nolock) on sd.NetLogin = swcl.Login
Join Users u (nolock) on u.NetLogin = sd.NetLogin
left join ScheduledPeople sp (nolock) on sp.StaffDetailsID = sd.StaffID and u.UserID = sp.UserID
left join ScheduledPersonTeam_LINK spl (nolock) on spl.ScheduledPersonID = sp.ScheduledPersonID and spl.IsHomeTeam = 1  AND isnull(EndDate,'9999-01-01') >= CAST(getdate() AS DATE) and StartDate<=CAST(getdate() AS DATE) and spl.scheduledType=1
left join schedulingTeams st (nolock) on st.schedulingTeamId= spl.TeamID and st.isActive=1
where swcl.LeaveGroupID = @groupid and swcl.isActive =1
order by userDisplayName

END
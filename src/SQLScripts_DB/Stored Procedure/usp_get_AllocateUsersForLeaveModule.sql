USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_get_AllocateUsersForLeaveModule]    Script Date: 28/04/2023 13:06:04 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE  OR   ALTER   PROCEDURE [dbo].[usp_get_AllocateUsersForLeaveModule] 
	-- Add the parameters for the stored procedure here
	@groupid int
AS
BEGIN
	-- SET NOCOUNT ON added to prevent extra result sets from
	-- interfering with SELECT statements.
	SET NOCOUNT ON;

    -- Select statements for procedure here
select * from (
select *,row_number() over (partition by ScheduledPersonID order by rowNo desc) as rowNo1
  from (
	SELECT sd.NetLogin,CASE WHEN sp.ScheduledPersonID IS NULL THEN CASE WHEN (sd.PreferredForename IS NULL or sd.PreferredForename = '')
                THEN CASE WHEN (sd.Surname IS NULL or sd.Surname = '') THEN  sd.Forename ELSE (sd.Surname + ', ' + sd.Forename)END  ELSE
				CASE WHEN (sd.Surname IS NULL or sd.Surname = '') THEN  sd.PreferredForename ELSE (sd.Surname + ', ' + sd.PreferredForename) END   END
        ELSE CASE WHEN (sp.DisplayLastName IS NULL or sp.DisplayLastName = '') THEN sp.DisplayFirstName ELSE (sp.DisplayLastName + ', '+ sp.DisplayFirstName) END END AS userDisplayName,
CASE WHEN st.schedulingTeamId IS NULL THEN '-' ELSE st.schedulingTeamName END AS teamname,
sp.ScheduledPersonID,
 2 as rowNo
 from Users u (NOLOCK)
join StaffDetails sd (NOLOCK) on sd.NetLogin = u.NetLogin
INNER join ScheduledPeople sp  (NOLOCK) on sp.StaffDetailsID = sd.StaffID and u.UserID = sp.UserID
INNER join ScheduledPersonTeam_LINK spl (NOLOCK) on spl.ScheduledPersonID = sp.ScheduledPersonID and spl.IsHomeTeam = 1  AND isnull(EndDate,'9999-01-01') >= CAST(GETDATE() AS DATE) and StartDate<=CAST(GETDATE() AS DATE)
INNER join schedulingTeams st (NOLOCK) on st.schedulingTeamId= spl.TeamID  and st.isActive =1
WHERE  NOT EXISTS (SELECT 1 FROM  Staff_Web_Config_LeaveGroups_Link sdlc WHERE sd.NetLogin = sdlc.Login and (LeaveGroupID = @groupid) and isActive=1)
UNION
select * from (
	SELECT sd.NetLogin,CASE WHEN sp.ScheduledPersonID IS NULL THEN CASE WHEN (sd.PreferredForename IS NULL or sd.PreferredForename = '')
                THEN CASE WHEN (sd.Surname IS NULL or sd.Surname = '') THEN  sd.Forename ELSE (sd.Surname + ', ' + sd.Forename)END  ELSE
				CASE WHEN (sd.Surname IS NULL or sd.Surname = '') THEN  sd.PreferredForename ELSE (sd.Surname + ', ' + sd.PreferredForename) END   END
        ELSE CASE WHEN (sp.DisplayLastName IS NULL or sp.DisplayLastName = '') THEN sp.DisplayFirstName ELSE (sp.DisplayLastName + ', '+ sp.DisplayFirstName) END END AS userDisplayName,
CASE WHEN st.schedulingTeamId IS NULL THEN '-' ELSE st.schedulingTeamName END AS teamname,
sp.ScheduledPersonID,
  row_number() over (partition by spl.ScheduledPersonID order by spl.isDefault desc) as rowNo
 from Users u (NOLOCK)
join StaffDetails sd (NOLOCK) on sd.NetLogin = u.NetLogin
INNER join ScheduledPeople sp  (NOLOCK) on sp.StaffDetailsID = sd.StaffID and u.UserID = sp.UserID
INNER join ScheduledPersonTeam_LINK spl (NOLOCK) on spl.ScheduledPersonID = sp.ScheduledPersonID and spl.IsHomeTeam = 0 and
spl.scheduledType=0 
  AND isnull(EndDate,'9999-01-01') >= CAST(GETDATE() AS DATE) and StartDate<=CAST(GETDATE() AS DATE)
INNER join schedulingTeams st (NOLOCK) on st.schedulingTeamId= spl.TeamID  and st.isActive =1
WHERE  NOT EXISTS (SELECT 1 FROM  Staff_Web_Config_LeaveGroups_Link sdlc WHERE sd.NetLogin = sdlc.Login and (LeaveGroupID = @groupid) and isActive=1)
) as qry where qry.rowNo=1
) as qry2 
) as qry3 where qry3.rowNo1=1
ORDER BY userDisplayName 

END
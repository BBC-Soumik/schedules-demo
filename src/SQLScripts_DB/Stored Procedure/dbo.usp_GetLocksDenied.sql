USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_GetLocksDenied]    Script Date: 26/08/2022 14:45:57 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE OR ALTER PROCEDURE [dbo].[usp_GetLocksDenied]
	-- Add the parameters for the stored procedure here
	@intweekno int,
	@userId int
AS
BEGIN
	-- SET NOCOUNT ON added to prevent extra result sets from
	-- interfering with SELECT statements.
	SET NOCOUNT ON;

    -- Insert statements for procedure here
SELECT LockRequestsRestricted.ID, LockRequestsRestricted.Login, LockRequestsRestricted.Login,LockRequestsRestricted.ScheduledPersonID, LockRequestsRestricted.History,
       spl.TeamID, CASE WHEN (sp.DisplayName IS NULL) THEN CASE WHEN (Staff.PreferredForename IS NULL or Staff.PreferredForename = ' ')
                                                                    THEN (Staff.Forename + ' ' + Staff.Surname) ELSE (Staff.PreferredForename + ' ' + Staff.Surname) END
                        ELSE sp.DisplayFirstName + ' ' + sp.DisplayLastName END AS FullName
FROM LockRequestsRestricted (Nolock)
         INNER JOIN ScheduledPeople as sp (Nolock) ON sp.ScheduledPersonID =LockRequestsRestricted.ScheduledPersonID
         INNER JOIN ScheduledPersonTeam_LINK as spl (Nolock) ON spl.ScheduledPersonID = sp.ScheduledPersonID AND spl.scheduledType=1 AND spl.IsHomeTeam=1
		AND convert(datetime,spl.StartDate,110) <= convert(datetime,getdate(),110) and convert(datetime,spl.EndDate,110) > convert(datetime,getdate(),110)
         LEFT JOIN StaffDetails as Staff (Nolock) ON LockRequestsRestricted.Login = Staff.NetLogin
WHERE (LockRequestsRestricted.WeekNumber = @intweekno)
  AND  (LockRequestsRestricted.Deleted = 0)
  AND spl.TeamID IN (Select usr.TeamID
			FROM 
			UserTeamRole_LINK as usr (Nolock)
			INNER JOIN schedulingTeams as st (nolock) on usr.TeamID = st.schedulingTeamId
			where UserID = @userId AND RoleID IN (3,4,5)
			and usr.StartDate <= convert(datetime,convert(varchar(10),getdate(),110),110) and isnull(usr.EndDate,'9999-12-01') >= convert(datetime,convert(varchar(10),getdate(),110),110) AND st.isActive=1)
END
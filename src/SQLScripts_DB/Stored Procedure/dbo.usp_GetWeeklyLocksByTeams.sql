USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_GetWeeklyLocksByTeams]    Script Date: 29/01/2024 18:45:15 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE OR ALTER  PROCEDURE  [dbo].[usp_GetWeeklyLocksByTeams]
	-- Add the parameters for the stored procedure here
	@intweekno int,
	@userId int
AS
BEGIN
	-- SET NOCOUNT ON added to prevent extra result sets from
	-- interfering with SELECT statements.
	SET NOCOUNT ON;

SELECT
    CASE WHEN (sp.DisplayName IS NULL) THEN CASE WHEN (Staff.PreferredForename IS NULL or Staff.PreferredForename = '')
        THEN (Staff.Forename + ' ' + Staff.Surname) ELSE (Staff.PreferredForename + ' ' + Staff.Surname) END
         ELSE sp.DisplayFirstName + ' ' + sp.DisplayLastName END AS FullName, spl.SortCode, Staff.NetLogin as Login,Staff.StaffNumber, LockRequests.iDay, LockRequests.AllocationsInformation, LockRequests.AdminRequest,
     LockRequests.RequestedOn,
    LockRequests.ID AS LockID, spl.TeamID,
    schedulingTeams.schedulingTeamName AS TeamFullName, LockRequests.DutyName AS LockDutyName, LockRequests.StartTime AS LockStartTime,
    LockRequests.EndTime AS LockEndTime, LockRequests.Duration AS LockDuration, a.DutyName AS DutyName,
    a.StartTime AS StartTime,
    a.EndTime AS EndTime,
    a.Duration AS Duration,
    LockRequests.ScheduledPersonID AS ScheduledPersonID
FROM LockRequests (Nolock)
         INNER JOIN ScheduledPersonTeam_LINK as spl (Nolock) ON  LockRequests.ScheduledPersonID =spl.ScheduledPersonID 
		AND convert(datetime,spl.StartDate,110) <= convert(datetime,getdate(),110) and convert(datetime,spl.EndDate,110) > convert(datetime,getdate(),110)
		INNER JOIN ScheduledPeople as sp (Nolock) ON sp.ScheduledPersonID = LockRequests.ScheduledPersonID
		INNER JOIN schedulingTeams (Nolock) ON spl.TeamID = schedulingTeams.schedulingTeamId
		LEFT JOIN Allocations as a (Nolock)  ON a.WeekNumber = LockRequests.WeekNumber AND a.iDay = LockRequests.iDay ANd a.SchedulingPersonID=LockRequests.ScheduledPersonID  AND a.SchedulingTeamId=spl.TeamID
		LEFT JOIN StaffDetails as staff (Nolock) ON staff.StaffID =sp.StaffDetailsID AND Staff.NetLogin is not null
WHERE (LockRequests.WeekNumber = @intweekno) AND (LockRequests.deleted = 0) AND spl.scheduledType=1 AND spl.IsHomeTeam=1  AND (isnull(spl.EndDate,'9999-01-01') >= getdate() AND spl.StartDate <= getDate())
  AND spl.TeamID IN (Select usr.TeamID
			FROM 
			UserTeamRole_LINK as usr (Nolock)
			INNER JOIN schedulingTeams as st (nolock) on usr.TeamID = st.schedulingTeamId
			where UserID = @userId AND RoleID IN (3,4,5)
			and usr.StartDate <= convert(datetime,convert(varchar(10),getdate(),110),110) and isnull(usr.EndDate,'9999-12-01') >= convert(datetime,convert(varchar(10),getdate(),110),110) AND st.isActive=1 AND st.schedulingTeamName NOT IN ('Freelancers','Archive','Other BBC'))

ORDER BY FullName

END
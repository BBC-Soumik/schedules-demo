USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_fetchAllocationInforByschedullerorAboveRole]    Script Date: 26/08/2022 15:46:24 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
-- =============================================
-- Author:		<Author,,Name>
-- Create date: <Create Date,,>
-- Description:	<Description,,>
-- =============================================
CREATE OR ALTER PROCEDURE [dbo].[usp_fetchAllocationInforByschedullerorAboveRole]
	-- Add the parameters for the stored procedure here
	@intweekno int,
	@iday int,
	@userId int,
	@scheduledpersonid int

AS
BEGIN
	-- SET NOCOUNT ON added to prevent extra result sets from
	-- interfering with SELECT statements.
  SET NOCOUNT ON;

	SELECT spl.TeamID,sp.ScheduledPersonID,
           al.DutyName AS DutyName,
           al.StartTime AS StartTime,
           al.EndTime AS EndTime,
           al.Duration  AS Duration,
           schedulingTeams.schedulingTeamName AS TeamName
		   FROM ScheduledPeople as sp (Nolock) 
		   INNER JOIN ScheduledPersonTeam_LINK as spl (Nolock) ON spl.ScheduledPersonID = sp.ScheduledPersonID AND spl.scheduledType=1 AND spl.IsHomeTeam=1 AND (isnull(spl.EndDate,'9999-01-01') >= getdate() AND spl.StartDate <=getDate())
		   INNER JOIN schedulingTeams (Nolock) ON spl.TeamID = schedulingTeams.schedulingTeamId
		   INNER JOIN Allocations as al (NOLOCK) on al.SchedulingTeamId = spl.TeamID AND al.SchedulingPersonID=sp.ScheduledPersonID
		   WHERE
		   sp.ScheduledPersonID = @scheduledpersonid AND al.WeekNumber=@intweekno AND al.iday=@iday AND spl.TeamID IN (Select usr.TeamID
			FROM 
			UserTeamRole_LINK as usr (Nolock)
			INNER JOIN schedulingTeams as st (nolock) on usr.TeamID = st.schedulingTeamId
			where UserID = @userId AND RoleID IN (3,4,5)
			and usr.StartDate <= convert(datetime,convert(varchar(10),getdate(),110),110) and isnull(usr.EndDate,'9999-12-01') >= convert(datetime,convert(varchar(10),getdate(),110),110) AND st.isActive=1)
END
USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_GetLocksOptionsByScheduledPerson]    Script Date: 04/05/2022 15:52:25 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE OR ALTER PROCEDURE  [dbo].[usp_GetLocksOptionsByScheduledPerson]
	-- Add the parameters for the stored procedure here
	@sheduledPersonId varchar(50)
	
AS
BEGIN
	-- SET NOCOUNT ON added to prevent extra result sets from
	SET NOCOUNT ON;
	SELECT st.schedulingTeamId,st.locks,st.locksStart as LocksStart,st.locksWeekataTime as LocksRollWeek, st.locksEnd as LocksEnd,st.ConfirmedDays
    FROM ScheduledPeople as sp (Nolock) 
    INNER JOIN ScheduledPersonTeam_LINK as stl (Nolock) ON stl.ScheduledPersonID = sp.ScheduledPersonID AND stl.IsHomeTeam=1 AND stl.EndDate >=convert(datetime,getdate(),102) AND stl.StartDate <= convert(datetime,getdate(),102)
    INNER JOIN schedulingTeams as st (Nolock) ON stl.TeamID = st.schedulingTeamId
    WHERE (sp.ScheduledPersonID = @sheduledPersonId)
END

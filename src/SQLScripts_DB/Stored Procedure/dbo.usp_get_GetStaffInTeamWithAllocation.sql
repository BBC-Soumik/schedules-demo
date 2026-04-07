USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_get_GetStaffInTeamWithAllocation]    Script Date: 29/01/2024 18:53:25 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE OR ALTER     PROCEDURE [dbo].[usp_get_GetStaffInTeamWithAllocation]
	-- Add the parameters for the stored procedure here
	@intDay int,
	@strUserID int,
	@intWeekNumber int
AS
BEGIN
	-- SET NOCOUNT ON added to prevent extra result sets from
	-- interfering with SELECT statements.
	SET NOCOUNT ON;

	DECLARE @StartDate DATE, @EndDate DATE

	SELECT @StartDate = MIN(TD.dDateTime),  
	       @EndDate = MAX(TD.dDateTime) 
	 FROM TimeDimension TD
	WHERE TD.ixYearWeek = @intWeekNumber


	If(@intDay=-1)
	BEGIN
			SELECT Distinct staff.Netlogin,
			       spl.TeamID, 
			       schedulingTeams.schedulingTeamName AS TeamFullName,
			       sp.ScheduledPersonID,
				   ltrim(SP.DisplayLastName),
				   ltrim(SP.DisplayFirstName),
				   isnull(sp.DisplayLastName,
				   Staff.Surname) +', '+isnull(SP.DisplayFirstName,isnull(staff.PreferredForename,staff.Forename)) as fullname
			  FROM ScheduledPeople as sp (Nolock)
			 INNER JOIN ScheduledPersonTeam_LINK as spl (Nolock) ON spl.ScheduledPersonID = sp.ScheduledPersonID 
			 INNER JOIN schedulingTeams (Nolock) ON  spl.TeamID  = schedulingTeams.schedulingTeamId
			  LEFT JOIN StaffDetails as Staff (Nolock) on staff.StaffID =sp.StaffDetailsID AND Staff.NetLogin is not null
			 WHERE spl.scheduledType=1 
			   AND spl.IsHomeTeam=1  
			   AND spl.TeamID IN ( Select usr.TeamID
			        			     FROM UserTeamRole_LINK as usr (Nolock)
									 INNER JOIN schedulingTeams as st (nolock) on usr.TeamID = st.schedulingTeamId
						 			 where UserID = @strUserID 
									   AND RoleID IN (3,4,5)
									   and usr.StartDate <= @EndDate
									   and isnull(usr.EndDate,@StartDate) >= @StartDate
									   AND st.isActive=1 
									   AND st.locks=1 
									   AND st.schedulingTeamName NOT IN ('Freelancers','Archive','Other BBC')) 
			   AND sp.ScheduledPersonID NOT IN ( SELECT ScheduledPersonID 
			                                       FROM LockRequestsRestricted (NOLOCK) 
												  WHERE WeekNumber=@intWeekNumber 
												    AND Deleted=0) 
		       AND spl.scheduledType=1 
			   AND spl.IsHomeTeam=1 
			   AND isnull(spl.EndDate,@StartDate) >= @StartDate
			   AND spl.StartDate <= @EndDate			  
		     ORDER BY ltrim(SP.DisplayLastName),ltrim(SP.DisplayFirstName)

	END
	ELSE
		BEGIN
			SELECT  DISTINCT
					staff.Netlogin,
					schedulingTeams.schedulingTeamName AS TeamFullName,
					sp.ScheduledPersonID,
					Isnull(sp.DisplayLastName, Staff.Surname)
					+ ', '
					+ Isnull(SP.DisplayFirstName, Isnull(staff.PreferredForename, staff.Forename))
													   AS fullname,
					Ltrim(SP.DisplayLastName),
					Ltrim(SP.DisplayFirstName)
			FROM   ScheduledPersonTeam_LINK AS spl (nolock)
				   INNER JOIN ScheduledPeople AS sp (nolock) ON sp.ScheduledPersonID = spl.ScheduledPersonID
				   INNER JOIN Allocations AS al (nolock) ON al.SchedulingTeamId = spl.TeamID
							  AND al.SchedulingPersonID = sp.ScheduledPersonID
				   INNER JOIN schedulingTeams (nolock) ON schedulingTeams.schedulingTeamId = spl.TeamID
				   INNER JOIN TimeDimension TD (nolock) ON al.WeekNumber = td.ixYearWeek AND al.iDay = td.ixDayInWeek
				   LEFT JOIN StaffDetails AS Staff (nolock) ON staff.StaffID = sp.StaffDetailsID
							 AND Staff.NetLogin IS NOT NULL
			WHERE spl.scheduledType = 1
			  AND spl.IsHomeTeam = 1
			  AND TD.dDateTime BETWEEN spl.StartDate AND isnull(spl.EndDate,TD.dDateTime)
			  AND spl.TeamID IN ( SELECT usr.TeamID
									FROM UserTeamRole_LINK AS usr (nolock)
								   INNER JOIN schedulingTeams AS st (nolock) ON usr.TeamID = st.schedulingTeamId
								   WHERE UserID = @strUserID
									 AND RoleID IN ( 3, 4, 5 )
									 and usr.StartDate <= @EndDate
									 and isnull(usr.EndDate,@StartDate) >= @StartDate
									 AND st.isActive = 1
									 AND st.locks = 1
									 AND st.schedulingTeamName NOT IN ('Freelancers', 'Archive', 'Other BBC' )
								 )
				   AND td.ixYearWeek = @intWeekNumber
				   AND sp.ScheduledPersonID NOT IN (SELECT ScheduledPersonID
													  FROM LockRequests
													 WHERE WeekNumber = @intWeekNumber
													   AND iDay = @intDay
													   AND deleted = 0
												    )
			ORDER  BY Ltrim(SP.DisplayLastName),
					  Ltrim(SP.DisplayFirstName) 
		END
	
END
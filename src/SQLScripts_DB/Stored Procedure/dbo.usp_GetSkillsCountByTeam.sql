SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
-- =============================================
-- Author:		HCL
-- Create date: 25-05-2022
-- Description:	Usted to get skill details by team
-- =============================================
CREATE OR ALTER PROCEDURE usp_GetSkillsCountByTeam 
	@teamId INT
AS
BEGIN
	SELECT          ScheduledPeople.DisplayName AS FullName, COUNT(skills_programmes.programmename) AS skillscount, StaffDetails.StaffNumber, 
                            skills_programmes.TeamID, schedulingTeams.schedulingTeamName AS DepartmentName
FROM  ScheduledPeople 
left outer join StaffDetails On ScheduledPeople.StaffDetailsID = StaffDetails.StaffID
Inner Join ScheduledPersonTeam_LINK ON ScheduledPersonTeam_LINK.ScheduledPersonID = ScheduledPeople.ScheduledPersonID
AND ScheduledPersonTeam_LINK.IsHomeTeam = 1
inner join schedulingTeams ON ScheduledPersonTeam_LINK.TeamID = schedulingTeams.schedulingTeamId
INNER JOIN      skills_programmes_staff_link ON ScheduledPeople.StaffDetailsID = skills_programmes_staff_link.staff_id 
INNER JOIN      skills_programmes ON skills_programmes_staff_link.programmes_id = skills_programmes.ID 
AND skills_programmes.TeamID = schedulingTeams.schedulingTeamId
WHERE           (schedulingTeams.schedulingTeamId = @teamId)
            GROUP BY        ScheduledPeople.DisplayName, ScheduledPeople.StaffDetailsID, StaffDetails.StaffNumber, skills_programmes.TeamID, schedulingTeams.schedulingTeamName
            HAVING          (skills_programmes.TeamID = @teamId)
            ORDER BY        ScheduledPeople.DisplayName
END
GO

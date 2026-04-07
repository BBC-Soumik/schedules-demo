USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_get_GetScheduledPeopleUserList]    Script Date: 18/12/2024 20:03:31 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE OR ALTER           PROCEDURE [dbo].[usp_get_GetScheduledPeopleUserList]
	-- Add the parameters for the stored procedure here
	@userID INT,
	@teamid VARCHAR(60) ,
	@searchuservalue varchar(60),
	@formid int,
	@excludeNoTeam int
AS
BEGIN
	-- SET NOCOUNT ON added to prevent extra result sets from
	-- interfering with SELECT statements.
	SET NOCOUNT ON;
	DECLARE @SQL NVARCHAR(MAX)
	DECLARE @isHomeTeam int	
	DECLARE @searchstring varchar(20)
	DECLARE @conditionstring varchar(max)
	DECLARE @noTeamId int =  -1
	
	if @excludeNoTeam = 1
	BEGIN
		SELECT @noTeamId = schedulingTeamId FROM schedulingTeams WHERE LOWER(schedulingTeamName) = 'archive' AND isActive = 1
	END
	SET @isHomeTeam = 1
	
	if @teamid = ''
	SET @teamid = NULL
	SET @conditionstring = '';
	IF @teamid IS NULL
	BEGIN
		IF EXISTS(select 1 from UserSystemRole_Link USRL (NOLOCK) JOIN RolePermissionForm_LINK rpl (NOLOCK) on rpl.RoleID = 1 where USRL.UserID = @userid and USRL.RoleID = 1 AND  FormID = @formid)
		BEGIN
			SELECT DISTINCT T1.DisplayName,T4.Forename,T4.Surname,T1.StaffDetailsID
				FROM  ScheduledPeople T1 (NOLOCK)
				INNER  JOIN ScheduledPersonTeam_LINK T2 (NOLOCK) ON T2.ScheduledPersonID = T1.ScheduledPersonID
				LEFT JOIN StaffDetails T4 (NOLOCK) ON T4.StaffID = T1.StaffDetailsID
			WHERE   T2.IsHomeTeam =@isHomeTeam  AND isnull(T2.EndDate,'9999-01-01') >= getdate()
				AND T1.DisplayName LIKE '%'+ @searchuservalue +'%'
				AND T2.TeamID != @noTeamId
		END
		ELSE
		BEGIN
			SELECT DISTINCT T1.DisplayName,T4.Forename,T4.Surname,T1.StaffDetailsID
					FROM  ScheduledPeople T1 (NOLOCK)
					INNER  JOIN ScheduledPersonTeam_LINK T2 (NOLOCK) ON T2.ScheduledPersonID = T1.ScheduledPersonID
					LEFT JOIN StaffDetails T4 (NOLOCK) ON T4.StaffID = T1.StaffDetailsID
			
			WHERE   --T2.TeamID IN (Select TeamID FROM UserTeamRole_LINK (NOLOCK) where UserID = @userID and StartDate <= convert(datetime,convert(varchar(10),getdate(),110),110) and EndDate >= convert(datetime,convert(varchar(10),getdate(),110),110)) AND 
			T2.IsHomeTeam =@isHomeTeam  AND isnull(T2.EndDate,'9999-01-01') >= getdate()
				AND T1.DisplayName LIKE '%'+ @searchuservalue +'%' AND T2.TeamID != @noTeamId
			UNION
			SELECT DISTINCT DisplayName,T4.Forename,T4.Surname, T1.StaffDetailsID
			FROM ScheduledPeople T1
				INNER  JOIN ScheduledPersonTeam_LINK T2 (NOLOCK) ON T2.ScheduledPersonID = T1.ScheduledPersonID
				LEFT JOIN StaffDetails T4 (NOLOCK) ON T4.StaffID = T1.StaffDetailsID
				INNER join (select DISTINCT sdl.schedulingTeamId,da.divisionId 
				           from DivisonalAdmin da (NOLOCK)
							join schedulingTeamDivision_Link sdl (NOLOCK) on sdl.divisionId = da.DivisionId  and sdl.isActive=1 and da.IsActive=1
							JOIN RolePermissionForm_LINK rpl (NOLOCK) on rpl.RoleID = 2 and FormID = @formid
							JOIN REF_Roles RR ON DA.RoleId = RR.RoleID AND RR.RoleName = 'Area Admin'
							where da.UserId = @userid )  as temp2 on temp2.schedulingTeamId = T2.TeamID
			WHERE T2.IsHomeTeam = @isHomeTeam  AND  isnull(T2.EndDate,'9999-01-01') >= getdate() 
				and T2.scheduledType = 1
				AND CHARINDEX(@searchuservalue, T1.DisplayName) > 0 AND T2.TeamID != @noTeamId
		END
	END
	ELSE
	BEGIN
		SELECT T1.DisplayName,T4.Forename,T4.Surname,T1.StaffDetailsID
		FROM  ScheduledPeople T1 (NOLOCK)
		INNER  JOIN ScheduledPersonTeam_LINK T2 (NOLOCK) ON T2.ScheduledPersonID = T1.ScheduledPersonID
		LEFT JOIN StaffDetails T4 (NOLOCK) ON T4.StaffID = T1.StaffDetailsID
		WHERE  T2.TeamID = @teamid 
			AND T1.DisplayName LIKE '%'+ @searchuservalue +'%'
			AND T2.IsHomeTeam =@isHomeTeam  AND isnull(T2.EndDate,'9999-01-01') >= getdate()
			AND T2.TeamID != @noTeamId
	END
END

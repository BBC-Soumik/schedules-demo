USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_get_NonScheduledpersondetailsbyID]   Script Date: 13/01/2023 16:52:30 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE OR  ALTER  PROCEDURE [dbo].[usp_get_NonScheduledpersondetailsbyID] 
@teamid INT,
@scheduledpersonId INT

AS
BEGIN

	SET NOCOUNT ON;

		SELECT CASE WHEN (sp.DisplayName IS NULL) THEN CASE WHEN (sd.PreferredForename IS NULL or sd.PreferredForename = '')
                THEN (sd.Forename + ' ' + sd.Surname) ELSE (sd.PreferredForename + ' ' + sd.Surname)    END
        ELSE sp.DisplayName END AS userDisplayName,rr.RoleName,rr.RoleID
     from ScheduledPeople sp (nolock)
					JOIN ScheduledPersonTeam_LINK st (nolock) on st.ScheduledPersonID = sp.ScheduledPersonID 
					and  convert(date, GETDATE(), 105) between convert(date, st.StartDate, 105) and isnull(convert(date,st.EndDate,105),convert(date, GETDATE(), 105))
					Join StaffDetails sd (nolock)  on sd.StaffID = sp.StaffDetailsID
					Join Users u (nolock) on u.NetLogin = sd.NetLogin
				    join UserTeamRole_LINK ut (nolock) on  ut.TeamID= st.TeamID AND ut.UserID = u.UserID and ut.RoleID IN (select RoleID from REF_Roles where RoleID IN(3,4,5,6)) 
						and ut.StartDate <= convert(DATE,convert(varchar(10),getdate(),110),110)
						and ut.EndDate >= convert(DATE,convert(varchar(10),getdate(),110),110)
				 JOIN REF_Roles rr (nolock) on rr.RoleID = ut.RoleID and rr.RoleID IN(3,4,5,6)
		where sp.ScheduledPersonID = @scheduledpersonId  and st.scheduledType=0 and st.TeamID=@teamid;



END
USE [Allocate7]
GO
/****** Object: StoredProcedure [dbo].[usp_get_StaffScheduledPersonByUserLogon] Script Date: 31/03/2022 21:27:22 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE OR ALTER PROCEDURE [dbo].[usp_get_StaffScheduledPersonByUserLogon]
 @netlogin VARCHAR(500)
	
AS
BEGIN
	-- SET NOCOUNT ON added to prevent extra result sets from
	-- interfering with SELECT statements.
	SET NOCOUNT ON;


SELECT CASE WHEN (sp.DisplayName IS NULL) THEN CASE WHEN (sd.PreferredForename IS NULL or sd.PreferredForename = '')
                THEN (sd.Forename + '' + sd.Surname) ELSE (sd.PreferredForename + '' + sd.Surname)    END
            ELSE sp.DisplayName END AS userDisplayName,sd.*,sp.ScheduledPersonID,st.leaveSelectiveHide
            FROM StaffDetails sd
	            JOIN ScheduledPeople sp on sp.StaffDetailsID = sd.StaffID
              JOIN ScheduledPersonTeam_LINK spl on sp.ScheduledPersonID = spl.ScheduledPersonID and spl.IsHomeTeam = 1
              JOIN schedulingTeams st on st.schedulingTeamId = spl.TeamID
			   
              where sd.NetLogin = @netlogin and isnull(convert(datetime,EndDate,110),'9999-01-01') >= convert(datetime,convert(varchar,GETDATE(),110),110)
								  and (
								  convert(datetime, StartDate, 110) >= convert(datetime, convert(varchar,GETDATE(),110), 110) or
								  isnull(convert(datetime,EndDate,110),'9999-01-01') >= convert(datetime,convert(varchar(30),getdate(),110),110)
								  and convert(datetime,StartDate,110) <= convert(datetime,convert(varchar(30),getdate(),110),110))
END

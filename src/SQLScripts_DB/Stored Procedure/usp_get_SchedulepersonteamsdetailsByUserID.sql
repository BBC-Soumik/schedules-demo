USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_get_SchedulepersonteamsdetailsByUserID]    Script Date: 07/10/2022 19:25:14 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO

CREATE  OR ALTER    PROCEDURE [dbo].[usp_get_SchedulepersonteamsdetailsByUserID]
	-- Add the parameters for the stored procedure here
	@userID int
AS
BEGIN
	-- SET NOCOUNT ON added to prevent extra result sets from
	-- interfering with SELECT statements.
	SET NOCOUNT ON;

    -- Insert statements for procedure here
select
distinct
    sp.ScheduledPersonID, sp.DisplayName, sp.UserID, sp.StaffDetailsID,sd.InternalEmail, sp.AdminNotes, sp.FWANotes,
    sptl.ScheduledPersonID, sptl.TeamID, team.schedulingTeamName as TeamName, sptl.IsHomeTeam, sptl.SortCode, sptl.CreatedBy, convert(varchar(30),sptl.CreatedDate,105) as CreatedDate,
    convert(varchar(30), sptl.StartDate,105) as StartDate, convert(varchar(30),sptl.EndDate,105) as EndDate, sptl.LastUpdatedBy,
    convert(datetime,sptl.LastUpdatedDate, 103) as LastUpdatedDate, sptl.BackgroundColour, sptl.fontcolour, sptl.IsActive,sptl.isDefault,sptl.IsAvailable,
    sd.Forename,sd.PreferredForename,sd.NetLogin,sd.Surname,sct.JobTitle,sd.Title,sd.StaffNumber,scf.AveDayLen,scf.ShiftBreak,sp.DisplayFirstName,sp.DisplayLastName
from [dbo].[ScheduledPeople] (NOLOCK) as sp
    INNER JOIN [dbo].[ScheduledPersonTeam_LINK] (NOLOCK) as sptl on sp.ScheduledPersonID = sptl.ScheduledPersonID
    INNER JOIN schedulingTeams (NOLOCK) as team on team.schedulingTeamId = sptl.TeamID and team.isActive=1
    LEFT JOIN StaffDetails (NOLOCK) sd on sd.StaffID = sp.StaffDetailsID
	LEFT JOIN StaffConfig scf (nolock) ON sd.staffid = scf.staffid
							 AND convert(datetime,scf.EndDate,110) >= convert(datetime,convert(varchar,GETDATE(),110),110)
						AND convert(datetime, scf.StartDate, 110) <= convert(datetime, convert(varchar,GETDATE(),110), 110)					
											AND ISNULL( scf.isactive,1) = 1
	LEFT JOIN StaffContract sct (nolock) ON sd.staffid = sct.staffid
							 AND convert(datetime,sct.EndDate,110) >= convert(datetime,convert(varchar,GETDATE(),110),110)
						AND convert(datetime, sct.StartDate, 110) <= convert(datetime, convert(varchar,GETDATE(),110), 110)					
											AND ISNULL( SCT.isactive,1) = 1
where sp.UserID = @userID and  convert(datetime,convert(varchar(30),isnull(sptl.EndDate,'9999-01-01'),110),110) >= convert(datetime,convert(varchar(30),getdate(),110),110) and sptl.isActive = 1 and sptl.scheduledType = 1 
order by IsHomeTeam DESC
END

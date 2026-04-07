USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_get_EFTByTeamByStaffNumber]    Script Date: 17/01/2023 14:48:34 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE OR ALTER        PROCEDURE [dbo].[usp_get_EFTByTeamByStaffNumber]
@teamid INT,
@scheduledpersonid INT

AS
BEGIN
	SET NOCOUNT ON;
	--fetch EFT
		SELECT  ISNULL(sct.EFT,0)AS EFT, sp.ScheduledPersonID
			   FROM            
			   ScheduledPersonTeam_LINK as spl WITH (NOLOCK)
			   INNER JOIN ScheduledPeople as sp WITH (NOLOCK) ON sp.ScheduledPersonID =spl.ScheduledPersonID
			   LEFT JOIN StaffDetails sd (NOLOCK) ON sp.StaffDetailsID=sd.StaffID
			   LEFT JOIN StaffContract sct (nolock) ON sd.staffid = sct.staffid
					AND convert(datetime,sct.EndDate,110) >= convert(datetime,convert(varchar,GETDATE(),110),110)
					AND convert(datetime, sct.StartDate, 110) <= convert(datetime, convert(varchar,GETDATE(),110), 110)					
					AND ISNULL( sct.isactive,1) = 1 
				
			   WHERE           (spl.TeamID = @teamid) AND (sp.ScheduledPersonID = @scheduledpersonid)
END


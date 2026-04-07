USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_get_UserTeamByScheduledTypeByStaffID]    Script Date: 2/10/2021 11:32:55 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO

--Declare variable
DECLARE @strSQL NVARCHAR(max)

--Check if the stored procedure already exists or not so we can either use ALTER or CREATE for the script
IF EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[usp_get_UserTeamByScheduledTypeByStaffid]') AND type in (N'P', N'PC'))
SET @strSQL = N'ALTER '
ELSE
SET @strSQL = N'CREATE '

--Execute the script statement
Set @strSQL= @strSQL + N' PROCEDURE [dbo].[usp_get_UserTeamByScheduledTypeByStaffid] 
	-- Add the parameters for the stored procedure here
	@staffdetailsid int,
	@scheduledtype int
AS
BEGIN
	-- SET NOCOUNT ON added to prevent extra result sets from
	-- interfering with SELECT statements.
	SET NOCOUNT ON;

    -- Insert statements for procedure here
	select team.schedulingTeamId, team.schedulingTeamName ,sd.StaffID,sp.ScheduledPersonID
from  StaffDetails sd
	INNER JOIN ScheduledPeople as sp on sp.StaffDetailsID = sd.StaffID
    INNER JOIN [dbo].[ScheduledPersonTeam_LINK] (NOLOCK) as sptl on sp.ScheduledPersonID = sptl.ScheduledPersonID
    INNER JOIN schedulingTeams as team on team.schedulingTeamId = sptl.TeamID and team.isActive = 1
where sd.StaffID = @staffdetailsid and  convert(datetime,convert(varchar(30),isnull(sptl.EndDate,''9999-01-01''),110),110) >= convert(datetime,convert(varchar(30),getdate(),110),110) and sptl.isActive = 1 and sptl.scheduledType = @scheduledtype
order by sptl.isDefault DESC
END'
EXEC dbo.sp_executesql @strSQL

GO

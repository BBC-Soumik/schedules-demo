USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_get_IsSchedulingTeamAdminByUser]    Script Date: 13/07/2022 17:34:37 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE OR ALTER   PROCEDURE  [dbo].[usp_get_IsSchedulingTeamAdminByUser]

	-- Add the parameters for the stored procedure here
	@userid INT
AS
BEGIN
	-- SET NOCOUNT ON added to prevent extra result sets from
	-- interfering with SELECT statements.
	SET NOCOUNT ON;
	SELECT TOP 1 RoleID, TeamID FROM UserTeamRole_LINK utl (nolock)
        INNER JOIN schedulingTeamDivision_Link stl (nolock) on stl.schedulingTeamId = utl.TeamID
        where utl.RoleID= 3 and utl.UserID  = @userid and utl.StartDate <= convert(datetime,convert(varchar(10),getdate(),110),110) and isnull(utl.EndDate,'9999-12-01') >= convert(datetime,convert(varchar(10),getdate(),110),110)

END

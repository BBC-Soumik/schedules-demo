USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_get_IsDivisonalAdminByUser]    Script Date: 18/12/2024 20:40:48 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE OR ALTER    PROCEDURE  [dbo].[usp_get_IsDivisonalAdminByUser]

	-- Add the parameters for the stored procedure here
	@userid INT
AS
BEGIN
	-- SET NOCOUNT ON added to prevent extra result sets from
	-- interfering with SELECT statements.
	SET NOCOUNT ON;

	select DISTINCT 1 
	  from DivisonalAdmin da (Nolock)
     INNER JOIN Divisions d (Nolock) on d.DivisionID= da.DivisionId and d.isActive =1
	 inner join REF_Roles rr on rr.RoleID = da.RoleId
     where UserId = @userid
	   and rr.RoleName = 'Area Admin'

END

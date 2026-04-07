USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_mod_ScheduledPeopleSortCodeByWeekNumberTeam]    Script Date: 06/05/2022 19:23:34 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
-- =============================================
-- Author:		<Author,,Name>
-- Create date: <Create Date,,>
-- Description:	<Description,,>
-- =============================================
CREATE OR ALTER   PROCEDURE [dbo].[usp_mod_ScheduledPeopleSortCodeByWeekNumberTeam]
	-- Add the parameters for the stored procedure here
	@sortcode varchar(30),
	@scheduledpersonid int,
	@weeknumber int,
	@teamid int,
	@current_User_Id int
AS
BEGIN
	-- SET NOCOUNT ON added to prevent extra result sets from
	-- interfering with SELECT statements.
	SET NOCOUNT ON;
	DECLARE @returnstring VARCHAR(100)='success',@status int=1
    -- Insert statements for procedure here
	BEGIN TRANSACTION
	 BEGIN TRY
		Update Allocations SET SortCode = @sortcode where SchedulingPersonID = @scheduledpersonid and
		WeekNumber=@weeknumber and SchedulingTeamId=@teamid
		COMMIT TRANSACTION
			SELECT @status intstatus, @returnstring strstatus,@sortcode sortcode,@scheduledpersonid scheduledpersonid ;
			return;
	END TRY
	BEGIN CATCH
		 ROLLBACK TRANSACTION

		    INSERT INTO ErrorLog
			 VALUES
			  (
			   ERROR_NUMBER(),
			   ERROR_STATE(),
			   ERROR_SEVERITY(),
			   ERROR_LINE(),
			   'usp_mod_ScheduledPeopleSortCodeByWeekNumberTeam',
			   ERROR_MESSAGE(),
			   GETDATE(),
			   @current_User_Id
			  )
			SET @returnstring = 'Oops! Some Error Found.';
			SET @status = 0;
			SELECT @status intstatus, @returnstring strstatus ;
			return;
	END CATCH



END

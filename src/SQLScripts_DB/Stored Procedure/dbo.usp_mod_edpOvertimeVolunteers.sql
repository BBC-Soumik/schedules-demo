USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_mod_edpOvertimeVolunteers]    Script Date: 08/07/2024 16:27:30 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO

CREATE OR ALTER PROCEDURE [dbo].[usp_mod_edpOvertimeVolunteers]
@edpId INT,
@ddate VARCHAR(100),
@teamId INT,
@schedulingPersonId INT,
@comments VARCHAR(500),
@userId INT,
@username VARCHAR(100),
@action VARCHAR(100),
@status INT OUTPUT,
@returnstring VARCHAR(500) OUTPUT

AS
BEGIN
	-- SET NOCOUNT ON added to prevent extra result sets from
	-- interfering with SELECT statements.
	SET NOCOUNT ON;

	DECLARE @err INT,
	        @rows INT, 
			@History VARCHAR(500), 
			@actionStr VARCHAR(100);
	
	BEGIN TRANSACTION
		IF(@action = 'insert')
			BEGIN

				INSERT INTO edp (ddate,SchedulingTeamId,SchedulingPersonId)
				VALUES(CONVERT(DATETIME, @ddate, 102), 0, @schedulingPersonId)

				SET @edpId = @@IDENTITY

				SET @History = 'Availability added by '+@username+' on '+FORMAT(Getdate(),'dd/MM/yyyy HH:mm');

				EXEC [usp_mod_AllocationHistory] @edpId,12,@userId,@History,1

				--check error
				SELECT @err = @@ERROR, @rows = @@ROWCOUNT
				IF @err <> 0 
					BEGIN
						ROLLBACK TRANSACTION
						SET @status = 0
						SET @returnstring = 'Error inserting the edp details.'
						RETURN 0
					END
				IF @rows = 0 
					BEGIN
						ROLLBACK TRANSACTION
						SET @status = 0
						SET @returnstring = 'Error inserting the edp details.'
						RETURN 0
					END
			END
		IF (@action = 'update')
			BEGIN

				UPDATE edp SET comments = @comments
				WHERE ID = @edpId

				SET @History = 'Comments added by '+@username+' on '+FORMAT(Getdate(),'dd/MM/yyyy HH:mm');

				EXEC [usp_mod_AllocationHistory] @edpId,12,@userId,@History,1

				--check error
				SELECT @err = @@ERROR, @rows = @@ROWCOUNT
				IF @err <> 0 
					BEGIN
						ROLLBACK TRANSACTION
						SET @status = 0
						SET @returnstring = 'Error updating the edp details.'
						RETURN 0
					END
				IF @rows = 0 
					BEGIN
						ROLLBACK TRANSACTION
						SET @status = 0
						SET @returnstring = 'Error updating the edp details.'
						RETURN 0
					END
			END
		IF (@action = 'delete')
			BEGIN

				SELECT @edpId = ID FROM edp 
				 WHERE SchedulingPersonId = @schedulingPersonId
				   AND ddate = CONVERT(DATETIME, @ddate, 102)
				   --AND SchedulingTeamId = @teamId
				 ORDER BY ID DESC

				DELETE FROM edp 
				WHERE SchedulingPersonId = @schedulingPersonId
				  AND ddate = CONVERT(DATETIME, @ddate, 102)
				 -- AND SchedulingTeamId = @teamId

			    SET @History = 'EDP deleted by '+@username+' on '+FORMAT(Getdate(),'dd/MM/yyyy HH:mm');

				EXEC [usp_mod_AllocationHistory] @edpId,12,@userId,@History,1

				--check error
				SELECT @err = @@ERROR, @rows = @@ROWCOUNT
				IF @err <> 0 
					BEGIN
						ROLLBACK TRANSACTION
						SET @status = 'error'
						SET @returnstring = 'Error updating the edp details.'
						RETURN 0
					END
				IF @rows = 0 
					BEGIN
						ROLLBACK TRANSACTION
						SET @status = 'error'
						SET @returnstring = 'Error updating the edp details.'
						RETURN 0
					END
			END			
	COMMIT TRANSACTION

	SET @status = CASE WHEN ISNULL(@edpId,0) > 0 THEN @edpId ELSE 1 END
	SET @returnstring = 'EDP '+@action+'ed successfully';

	SELECT @status strstatus, @returnstring strsmsg

END

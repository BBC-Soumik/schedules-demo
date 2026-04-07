USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_mod_AllocationSicknessRecord]    Script Date: 08/07/2022 14:33:55 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE OR ALTER PROCEDURE [dbo].[usp_mod_AllocationSicknessRecord]
@sicknessid	 int,
@action VARCHAR(20), 
@scheduledpersonid	 int, 
@staffnumber VARCHAR(500),
@hours INT,
@reasonid INT,
@sickdate VARCHAR(500),
@currentuserid INT,
@ischecked INT,
@sickstartdate varchar(200),
@sickenddate varchar(200),
@checkon VARCHAR(200),
@comment varchar(500),
@allocationid int ,
@synctype int
AS
BEGIN
	-- SET NOCOUNT ON added to prevent extra result sets from
	-- interfering with SELECT statements.
	SET NOCOUNT ON;

	DECLARE @err int
	DECLARE @rows int
	DECLARE @RowNum int
	DECLARE @UpdateDateTime datetime
	
	DECLARE @strUpdateDateTime varchar(35)
	DECLARE @oldcommenttext VARCHAR(500)
		
	DECLARE @newid INT
	DECLARE @status varchar(50)
	DECLARE @returnstring varchar(100)
	DECLARE @activedate datetime

	SET @activedate = CONVERT(datetime, CURRENT_TIMESTAMP, 106) ;
	SET @status = 'success'
	SET @returnstring = 'Sickness record has been saved successfully.'
	SET @UpdateDateTime = getutcdate()
	SET @strUpdateDateTime = CONVERT(VARCHAR, @UpdateDateTime, 106) + ' at ' + CONVERT(VARCHAR, @UpdateDateTime, 108)
	SET @newid = 0

	
		
	
	
 -- insert new record 
 BEGIN TRANSACTION
	if @action = 'insert'
	Begin
		
		INSERT INTO [dbo].[AllocationSickness]([ScheduledPersonID],[AllocationID],[StaffNumber],[Hours],[SicknessReasonsId],[isChecked]
           ,[SickDate],[CreatedBy],[CreatedAt],[LastModDate],[LastModifyBy])
     VALUES
           (@scheduledpersonid,@allocationid,@staffnumber,@hours,@reasonid,@ischecked,@sickdate,@currentuserid,@UpdateDateTime,@UpdateDateTime,@currentuserid);
		-- get last insert data
			SET @newid = Scope_Identity();

		--CHECK ERROR
        SELECT @err = @@ERROR, @rows = @@ROWCOUNT
					IF @err <> 0 
						BEGIN
							ROLLBACK TRANSACTION
							SET @status = 'error'
							SET @returnstring = 'Error saving the Sickneess .'
							RETURN 0
						END
					IF @rows = 0 
						BEGIN
							ROLLBACK TRANSACTION
							SET @status = 'error'
							SET @returnstring = 'Error saving the Sickneess .'
							RETURN 0
						END
	End
	Else
		BEGIN
		-- update the record
			SET @newid = @sicknessid
			
			-- update whole record
					IF @action = 'update'
						BEGIN
							
								UPDATE [dbo].[AllocationSickness]
										SET [isChecked] = @ischecked,[Hours] = @hours,[SicknessReasonsId] = @reasonid ,[LastModifyBy] =@currentuserid  ,[LastModDate] =@UpdateDateTime
										WHERE SicknessAllocationsiD = @sicknessid
								SET @returnstring = 'Sickness record has been saved successfully.'
							

						END

		END



	IF @synctype = 1 OR @synctype = 2
		BEGIN 
			UPDATE [dbo].[AllocationSickness]
										SET [SicknessReasonsId] = @reasonid ,[LastModifyBy] =@currentuserid  ,[LastModDate] =@UpdateDateTime
										WHERE ScheduledPersonID = @scheduledpersonid and SicknessAllocationsiD IN (Select SicknessAllocationsiD from AllocationSickness where SickDate >= @sickstartdate and SickDate <= @sickenddate and ScheduledPersonID = @scheduledpersonid)
		END

	


	if @checkon = 'on'
	BEGIN
		Update  AllocationSickness SET Comment = @comment
		where SicknessAllocationsiD IN (Select SicknessAllocationsiD from AllocationSickness where SickDate >= @sickstartdate and SickDate <= @sickenddate and ScheduledPersonID = @scheduledpersonid)
		SET @status = 'success'
	SET @returnstring = 'Sickness record has been saved successfully.'
	END
	
	if @checkon = 'off'
	BEGIN
		Update  AllocationSickness SET Comment = @comment
		where SicknessAllocationsiD = @newid
		SET @status = 'success'
	SET @returnstring = 'Sickness record has been saved successfully.'
	END

	
	SELECT @status strstatus , @returnstring strreturnstring;	
COMMIT TRANSACTION
	


END


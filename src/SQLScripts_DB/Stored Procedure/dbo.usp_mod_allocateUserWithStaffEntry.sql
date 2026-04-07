USE [Allocate7]
GO

/****** Object:  StoredProcedure [dbo].[usp_mod_allocateUserWithStaffEntry]    Script Date: 27/01/2023 00:05:41 ******/
SET ANSI_NULLS ON
GO

SET QUOTED_IDENTIFIER ON
GO

CREATE OR ALTER PROCEDURE [dbo].[usp_mod_allocateUserWithStaffEntry]
@netlogin VARCHAR(80),
	@currentuserid int,
	@status varchar(10),
	@returnstring  varchar(100),
	@UserEmployeeNumber varchar(100),
	@UserSurname varchar(100),
	@UserFirstName varchar(100),
	@UserEmailAddress varchar(100)
AS
BEGIN
	-- SET NOCOUNT ON added to prevent extra result sets from
	-- interfering with SELECT statements.
	SET NOCOUNT ON;
		
	DECLARE @newuserid INT
	DECLARE @err int
	DECLARE @err2 int
	DECLARE @rows int
	DECLARE @rows2 int
	DECLARE @returnstring2 VARCHAR(200)
	DECLARE @returnstrin3 VARCHAR(200)
	DECLARE @username VARCHAR(300)
	
	
	SET @returnstring = 'Allocate user has been created successfully.'
	SET @status = 'success'
	SET @returnstring2 = ''
	SET @username = ''
	

BEGIN TRANSACTION
	IF NOT EXISTS (SELECT 1 FROM Users (NOLOCK) where NetLogin = @netlogin)
		 BEGIN	
			-- FIRST INSERT user
			INSERT INTO [dbo].[Users]([NetLogin],[LastLogin],[CreatedDate],[CreatedBy])
			VALUES (@netlogin,NULL,getdate(),@currentuserid)
			-- get last insert data
			SET @newuserid = Scope_Identity();
			SET @returnstring = 'Allocate User has been created successfully.';
			SET @status = 'success'
			SET @returnstring2 = ''
			SET @username = ''

			SELECT @err = @@ERROR, @rows = @@ROWCOUNT
				IF @err <> 0 
					BEGIN
					SET @returnstring = 'Due to some reason  not able to complete this action';	
                    SET @status = 'error'
					SELECT @status strstatus , @returnstring strreturnstring
                    ROLLBACK TRANSACTION
					return 0;
					END
								
			IF @rows = 0 
					BEGIN
						SET @returnstring = 'Due to some reason  not able to complete this action';
						SET @status = 'error'
						SELECT @status strstatus , @returnstring strreturnstring
						ROLLBACK TRANSACTION
						return 0;
					END

			-- fn_StaffNumberLastChar: To determine last char of StaffNumber
			IF NOT EXISTS (SELECT 1 FROM StaffDetails (NOLOCK) where NetLogin = @netlogin)
			BEGIN	
				INSERT INTO [dbo].[StaffDetails]([EmpNumber],[StaffNumber],[Surname],[Forename],[NetLogin],[InternalEmail],[CreatedDate],[IsScheduledPerson])
				VALUES (@UserEmployeeNumber,@UserEmployeeNumber + dbo.fn_StaffNumberLastChar(@UserEmployeeNumber),@UserSurname,@UserFirstName,@netlogin,@UserEmailAddress,getdate(),'0')
				SELECT @err2 = @@ERROR, @rows2 = @@ROWCOUNT
				IF @rows2 = 0 
				BEGIN
					ROLLBACK TRANSACTION
					SET @returnstring = 'Due to some reason  not able to complete this action';
					SET @status = 'error';
					SELECT @status strstatus , @returnstring strreturnstring
					return 0;
				END
				IF @err2 <> 0 
				BEGIN
					ROLLBACK TRANSACTION
					SET @returnstring = 'Due to some reason  not able to complete this action'	;
					SET @status = 'error';
					SELECT @status strstatus , @returnstring strreturnstring
					return 0;
				END
			END
	END
ELSE
	BEGIN
		SELECT @username = Forename + ' ' + Surname  FROM StaffDetails where NetLogin = @netlogin 	
		SET @returnstring = 'The Network Login you have entered is already a Allocate User.';
		SET @returnstring2 = 'The Name of the user is ';
		SET @status = 'usererror'
	END
	SELECT @status strstatus , @returnstring strreturnstring,@returnstring2 strreturnstring2,@username strreturnstring3;
COMMIT TRANSACTION;			
	
END

GO



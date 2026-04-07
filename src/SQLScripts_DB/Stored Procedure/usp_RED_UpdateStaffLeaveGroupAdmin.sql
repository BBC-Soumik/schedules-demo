USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_RED_UpdateStaffLeaveGroupAdmin]    Script Date: 03/09/2024 18:51:37 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE OR ALTER  PROCEDURE [dbo].[usp_RED_UpdateStaffLeaveGroupAdmin] 
	-- Add the parameters for the stored procedure here
	-- Add the parameters for the stored procedure here
    @intGroup			    INTEGER,
	@intAction			    INTEGER,
	@strStaffLogin			VARCHAR(50),
	@Fullname			    NVARCHAR(100),
	@currentuserid INT,
	@modulename varchar(200)

AS
BEGIN
	-- SET NOCOUNT ON added to prevent extra result sets from
	-- interfering with SELECT statements.
	SET NOCOUNT ON;
		DECLARE @return_value int
	BEGIN TRY
		
		declare @LeaveRequestGroupDesc NVARCHAR(100);
		declare @sql NVARCHAR(max);	
		DECLARE @newid INT,@historytype VARCHAR(max)
		SELECT  @newid = ID 
		  from Staff_Web_Config_LeaveGroups_Link 
		 WHERE  (Login = @strStaffLogin) 
		   AND (LeaveGroupID = @intGroup)


		-- Get the group Name
		SELECT  @LeaveRequestGroupDesc =  Description
        FROM    LeaveRequestGroups
        WHERE   (ID = @intGroup)

		DECLARE @History nvarchar(max) = (
          CASE @intAction
		    WHEN  1 THEN 'Record updated by ' +  @Fullname + ' on ' +  CONVERT(VARCHAR, GETDATE(), 103) + ' at ' 
			              + CONVERT(VARCHAR(5),getdate(),108)  
						  + '. The user was made an Authorisor for Leave/Request Group ''' 
						  +  @LeaveRequestGroupDesc + '''.<hr>'
		    WHEN  2 THEN 'Record updated by ' +  @Fullname + ' on ' +  CONVERT(VARCHAR, GETDATE(), 103) 
			              + ' at ' + CONVERT(VARCHAR(5),getdate(),108)  
			              + '. The user was made an Administrator for Leave/Request Group ''' 
						  +  @LeaveRequestGroupDesc + '''.<hr>'
		    WHEN  3 THEN 'Record updated by ' +  @Fullname + ' on ' +  CONVERT(VARCHAR, GETDATE(), 103) 
			              + ' at ' + CONVERT(VARCHAR(5),getdate(),108)  
			              + '. The user was made an Leave Manager for Leave/Request Group ''' 
						  +  @LeaveRequestGroupDesc + '''.<hr>'          		  
		  ELSE
		                  'Record updated by ' +  @Fullname + ' on ' +  CONVERT(VARCHAR, GETDATE(), 103) 
						  + ' at ' + CONVERT(VARCHAR(5),getdate(),108)  
						  + '. The user was removed as an Administrator for Leave/Request Group ''' 
						  +  @LeaveRequestGroupDesc + '''.<hr>'
		end);
		 
		-- Update the entry
        UPDATE Staff_Web_Config_LeaveGroups_Link
           SET Admin = @intAction
         WHERE (Login = @strStaffLogin) AND (LeaveGroupID = @intGroup)

		
		Select @historytype = id from HistoryTypes where HistoryType = @modulename

		INSERT INTO [dbo].[History]([HistoryType],[UserID],[History],[datetime],[AttributeID])
		VALUES (@historytype ,@currentuserid,@History,GETDATE(),@newid)
		SELECT  'ReturnValue' = 0;
		RETURN 0;
			    
	END TRY
	BEGIN CATCH
		
	    SELECT  
		 ERROR_NUMBER() AS ErrorNumber  
        ,ERROR_SEVERITY() AS ErrorSeverity  
        ,ERROR_STATE() AS ErrorState  
        ,ERROR_PROCEDURE() AS ErrorProcedure  
        ,ERROR_LINE() AS ErrorLine  
        ,ERROR_MESSAGE() AS ErrorMessage; 
REVERT;
	END CATCH

END

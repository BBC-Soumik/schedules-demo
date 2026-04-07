USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_mod_setWhosInTeamRecord]    Script Date: 02/05/2024 19:16:02 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE OR ALTER PROCEDURE [dbo].[usp_mod_setWhosInTeamRecord]
@personid int,
@teamid int,
@currentuserid int
AS
BEGIN
	-- SET NOCOUNT ON added to prevent extra result sets from
	-- interfering with SELECT statements.
	SET NOCOUNT ON;

	DECLARE @teamname varchar(300), @UpdateDateTime datetime, @strUpdateDateTime varchar(35), @status VARCHAR(20),
		@returnstring VARCHAR(1000), @HistoryStart VARCHAR(300), @modulename VARCHAR(100), @historytype INT = 5,  @userId INT,
		@historyMsg VARCHAR(1000), @historyUserName VARCHAR(300);
	
	SET @status = 'success'
	SET @UpdateDateTime = GETDATE()
	SET @strUpdateDateTime = CONVERT(VARCHAR, @UpdateDateTime, 106) + ' at ' + CONVERT(VARCHAR, @UpdateDateTime, 108)
	SET @teamname =''
	BEGIN TRANSACTION	

		SELECT @teamname = schedulingTeamName  FROM schedulingTeams WHERE schedulingTeamId = @teamid
		SELECT @userId = userid, @historyUserName = DisplayName from ScheduledPeople where ScheduledPersonID = @personid
		SELECT @historyUserName = DisplayName from ScheduledPeople where UserID = @currentuserid

		SET @returnstring = @teamname + ' has been unset from whos in scheduled team successfully.'
		SET @historyMsg = @teamname + ' has been unset from whos in by ' + @historyUserName + ' on ' + CONVERT(VARCHAR, @UpdateDateTime, 103) + ' at ' +SUBSTRING(CONVERT(VARCHAR, GETDATE(), 108), 1, 5)
		
		if EXISTS(select isWhosIn from ScheduledPersonTeam_LINK Where ScheduledPersonID = @personid and TeamID = @teamid)
		BEGIN
			SET @returnstring = @teamname + ' has been set as whos in scheduled team successfully.'
			SET @historyMsg = @teamname + ' has been set as whos in by ' + @historyUserName + ' on ' + CONVERT(VARCHAR, @UpdateDateTime, 103) + ' at ' +SUBSTRING(CONVERT(VARCHAR, GETDATE(), 108), 1, 5)
		END
		Update ScheduledPersonTeam_LINK SET isWhosIn = isWhosIn ^ 1 Where ScheduledPersonID = @personid and TeamID = @teamid
			
		INSERT INTO [dbo].[AdditionalPermissionsHistory]([HistoryType],[UserID],[History],[datetime],[AttributeID],[AttributeID2])
		VALUES (@historytype ,@currentuserid,@historyMsg,@UpdateDateTime,@teamid,@userId)
		SELECT @status strstatus , @returnstring strreturnstring;
	COMMIT TRANSACTION
END

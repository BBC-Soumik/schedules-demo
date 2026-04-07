USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_getWeeklyChargingSummary]    Script Date: 10/07/2024 15:47:59 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
-- =============================================
-- Author:		HCL
-- Create date: 31-05-2022
-- Description:	Used to get all data related to weekly charging summary
-- =============================================
ALTER   PROCEDURE [dbo].[usp_getWeeklyChargingSummary] 
	@reportType VARCHAR(5),
	@chargeStatus VARCHAR(6),
	@sapDate date,
	@actualStatus VARCHAR(5),
	@weeksRange VARCHAR(5),
	@weeksStart VARCHAR(2),
	@toYear INT,
	@weekFinish VARCHAR(2),
	@fromYear INT,
	@schedulingTeam VARCHAR(50),
	@estabCodes VARCHAR(50),
	@receiverCode VARCHAR(50),
	@wbsCodes VARCHAR(50),
	@grpBy1 VARCHAR(5),
	@grpBy2 VARCHAR(15),
	@staffNumber VARCHAR(MAX),
	@sortingCol VARCHAR(63) = 'schedulingTeamName',
	@sortingType VARCHAR(7) = 'asc',
	@userID INT = NULL
AS
BEGIN
	DECLARE @queryCondition	VARCHAR(MAX) = ''
	DECLARE @queryMain	VARCHAR(MAX) = ''
	DECLARE @queryStr	VARCHAR(MAX) = ''
	DECLARE @queryGrpStr VARCHAR(MAX) = ''
	DECLARE @toDate date
	DECLARE @fromDate date
	SET NOCOUNT ON;
	IF(CAST(@weeksStart AS INT) < 10)
	BEGIN
		SET @weeksStart = CONCAT(0, CAST(@weeksStart AS INT));
	END
	IF(CAST(@weekFinish AS INT) < 10)
	BEGIN
		SET @weekFinish = CONCAT(0, CAST(@weekFinish AS INT));
	END
	IF(@reportType = 'GRP')
	BEGIN	
		SET @queryStr = 'ST.schedulingTeamName, SUM(CDML.Quantity) Quantity, SUM(CDML.Quantity * CDML.UnitPrice) TotalPrice'
		SET @queryGrpStr = 'Group By ST.schedulingTeamName'
		IF(@grpBy2 = 'Name')
		BEGIN
			SET @queryStr = @queryStr + ', SP.DisplayName'
			SET @queryGrpStr = @queryGrpStr + ', SP.DisplayName'
		END
		IF(@grpBy2 = 'Estab')
		BEGIN
			SET @queryStr = @queryStr + ', EC.EstablishCode'
			SET @queryGrpStr = @queryGrpStr + ', EC.EstablishCode'
		END
		IF(@grpBy2 = 'Activity')
		BEGIN
			SET @queryStr = @queryStr + ', AC.ActivityCodeName'
			SET @queryGrpStr = @queryGrpStr + ', AC.ActivityCodeName'
		END
	END
	ELSE
	BEGIN
		SET @queryStr = 'DISTINCT CDML.ChargingId, ST.schedulingTeamName, EC.EstablishCode, CWC1.ChargeWbsCodeName ChargeCode, CDML.IsSentToFinance,
	CDML.IsActual, AL.StaffNumber, AL.DutyName, CDML.Quantity, CDML.UnitPrice, (CDML.Quantity * CDML.UnitPrice) TotalPrice, SP.DisplayName, CDML.CreatedDate, CDML.Comments,
	CDML.SentToFinanceDate, CDML.ChargingDutyDate, CDML.ModifiedDate, TD.ixWeekInYear, TD.ixYear, TD.sDayName, 
	AC.ActivityCodeName, SP1.DisplayName CreatedBy'
	END
	IF(@chargeStatus = 'STSAP')
	BEGIN
		SET @queryCondition = @queryCondition + ' AND CDML.IsSentToFinance = 1'
		IF(@sapDate != '')
		BEGIN
			SET @queryCondition = @queryCondition + ' AND convert(date, CDML.SentToFinanceDate) = convert(date, ' + char(39) + convert(varchar, @sapDate) + char(39) + ')'
		END
	END
	IF(@chargeStatus = 'NSTSAP')
	BEGIN
		SET @queryCondition = @queryCondition + ' AND CDML.IsSentToFinance = 0'
	END
	IF(@actualStatus = 'Y')
	BEGIN
		SET @queryCondition = @queryCondition + ' AND CDML.IsActual = 1'
	END
	IF(@actualStatus = 'N')
	BEGIN
		SET @queryCondition = @queryCondition + ' AND CDML.IsActual = 0'
	END
	IF(@actualStatus = 'H')
	BEGIN
		SET @queryCondition = @queryCondition + ' AND CDML.IsActual = 2'
	END
	IF(@weeksRange = 'SW')
	BEGIN
		SELECT @toDate = dDateTime from TimeDimension where ixDayInWeek = 0 AND ixYearWeek = CONVERT(INT, CONCAT(@toYear, @weeksStart))
		SELECT @fromDate = dDateTime from TimeDimension where ixDayInWeek = 6 AND ixYearWeek = CONVERT(INT, CONCAT(@toYear, @weeksStart))
		SET @queryCondition = @queryCondition + ' AND CDML.ChargingDutyDate BETWEEN CONVERT(date, ' + char(39) + convert(varchar, @toDate) + char(39) + ') AND CONVERT(date, ' + char(39) + convert(varchar, @fromDate) + char(39) + ')'
	END
	IF(@weeksRange = 'RoW')
	BEGIN
		SELECT @toDate = dDateTime from TimeDimension where ixDayInWeek = 0 AND ixYearWeek = CONVERT(INT, CONCAT(@toYear, @weeksStart))
		SELECT @fromDate = dDateTime from TimeDimension where ixDayInWeek = 6 AND ixYearWeek = CONVERT(INT, CONCAT(@fromYear, @weekFinish))
		SET @queryCondition = @queryCondition + ' AND CDML.ChargingDutyDate BETWEEN CONVERT(date, ' + char(39) + convert(varchar, @toDate) + char(39) + ') AND CONVERT(date, ' + char(39) + convert(varchar, @fromDate) + char(39) + ')'
	END
	IF(@staffNumber != '')
	BEGIN
		SET @staffNumber = REPLACE(@staffNumber, ',', ''', ''')
		SET @staffNumber = char(39) + @staffNumber  + char(39)
		SET @queryCondition = @queryCondition + ' AND AL.StaffNumber IN(' + @staffNumber + ')'
	END
	IF((@schedulingTeam != '') AND (@schedulingTeam != '-1'))
	BEGIN
		SET @queryCondition = @queryCondition + ' AND ST.SChedulingTeamId IN(' + @schedulingTeam + ')'
	END
	ELSE
	BEGIN
	   SET @queryCondition = @queryCondition + ' AND ST.SChedulingTeamId in ( select distinct sl.TeamID
															 from ScheduledPersonTeam_LINK sl
															inner join ScheduledPeople sp on sp.ScheduledPersonID = sl.ScheduledPersonID
															inner join Users us on us.UserID = sp.UserID
															inner join UserTeamRole_LINK ul on ul.TeamID = sl.TeamID and ul.UserID = us.UserID
															inner join REF_Roles RL on rl.RoleID = ul.RoleID
															where us.UserID = '+ cast(@userID as varchar)
															+' and rl.RoleName in ( ''Advanced Reports'')
															  and getdate() between sl.StartDate and isnull(sl.EndDate, getdate() )
															  and getdate() between ul.StartDate and ul.EndDate  )'
	END
	IF(@estabCodes != '')
	BEGIN
		SET @queryCondition = @queryCondition + ' AND EC.EstablishCode IN(' + char(39) + @estabCodes + char(39) + ')'
	END
	IF(@receiverCode != '')
	BEGIN
		SET @queryCondition = @queryCondition + ' AND CDML.ChargeCodeId IN(' + @receiverCode + ')'
	END
	IF(@wbsCodes != '')
	BEGIN
		SET @queryCondition = @queryCondition + ' AND CDML.ChargeCodeId IN(' + @wbsCodes + ')'
	END
	IF(@sortingCol = '')
	BEGIN
		SET @sortingCol = 'schedulingTeamName';
	END
	IF(@sortingType = '')
	BEGIN
		SET @sortingType = 'ASC';
	END
	SET @queryMain = '
	SELECT ' + @queryStr + '
	FROM ChargingDutyMapping_Link CDML
	INNER JOIN ActivityCode AC ON CDML.ActivityCodeId = AC.ActivityCodeId
	INNER JOIN Allocations AL ON AL.ID = CDML.AllocationId
	INNER JOIN schedulingTeams ST ON ST.schedulingTeamId = AL.SchedulingTeamId AND ST.establishCodeID IS NOT NULL
	INNER JOIN EstablishCode EC ON EC.EstablishCodeId = ST.establishCodeID
	INNER JOIN ChargeWbsCode CWC1 ON CWC1.ChargeWbsCodeId = CDML.ChargeCodeId
	INNER JOIN ScheduledPeople SP ON SP.ScheduledPersonID = AL.SchedulingPersonID
	INNER JOIN TimeDimension TD ON convert(date, TD.dDateTime) = convert(date, CDML.ChargingDutyDate)
	INNER JOIN ScheduledPeople SP1 ON SP1.UserID = CDML.CreatedBy
	WHERE 1=1  ' + @queryCondition + ' '+ @queryGrpStr + ' ORDER BY ' + @sortingCol + ' ' + @sortingType
	
	exec (@queryMain)

END

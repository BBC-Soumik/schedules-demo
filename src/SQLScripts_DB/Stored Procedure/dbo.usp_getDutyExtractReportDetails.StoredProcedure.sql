USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_getDutyExtractReportDetails]    Script Date: 15/07/2025 18:57:47 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
-- =============================================
-- Author:		HCL
-- Create date: 09-06-2022
-- Description:	Used to get details related to duty extract report
-- =============================================
CREATE OR ALTER           PROCEDURE [dbo].[usp_getDutyExtractReportDetails]
	@weekFrom VARCHAR(10),
	@weekTo VARCHAR(10),
	@ExtractDays VARCHAR(10),
	@extractFilter INT,
	@includeLeave INT,
	@includeJobData INT,
	@reportType INT,
	@extractGroup1 INT,
	@extractGroup2 INT,
	@staffNumber INT,
	@staffNumberVal VARCHAR(MAX),
	@extractJob INT,
	@extractJobVal VARCHAR(100),
	@extractProgramme INT,
	@extractProgrammeVal VARCHAR(100),
	@extractContact INT,
	@extractContactVal VARCHAR(100),
	@extractLocation INT,
	@extractLocationVal VARCHAR(100),
	@extractDuty INT,
	@extractDutyVal VARCHAR(100),
	@extractFilterBy INT,
	@extractFilterByCond INT,
	@extractFilterByCondVal INT,
	@extractHistoryData INT,
	@schedulingTeam VARCHAR(10),
	@extractJobProgramme INT,
	@extractJobProgrammeVal VARCHAR(100),
	@sortingCol VARCHAR(63) = '1',
	@sortingType VARCHAR(7) = 'asc',
	@userID INT = NULL
AS
BEGIN


	SET NOCOUNT ON;
	DECLARE @queryCond VARCHAR(MAX) = '', 
	        @query VARCHAR(MAX) = '', 
			@grpByColName VARCHAR(100) = '', 
			@orderByStr VARCHAR(MAX) = '',
			@defaultColsList varchar(MAX) = 'SP.DisplayName, SD.StaffNumber, isNull(AL.sortcode, SPTL.sortcode) AS sortcode, 
	AL.DutyDate, AL.WeekNumber, AL.iDay, AL.DutyName, AL.StartTime, AL.EndTime, Al.Duration, Al.dutyBreakTime,PG.Programme,
	PG2.Programme as DutyLabel2, PG3.Programme  as DutyLabel3,PG4.Programme  as DutyLabel4, 
	PG5.Programme as DutyLabel5, PG6.Programme  as DutyLabel6,
	MJ.JobName, MJ.Location, JPG.Programme JobLabel, MJ.Contact,MJ.StartTime JobStartTime,  MJ.EndTime JobEndTime, AL.DutyComments,
	ST.schedulingTeamName as HomeTeam, LT.[Description] as DisplayAllocName, AL.PersonComments,'''' History' 

	DECLARE @dutyFilterStr VARCHAR(MAX) = '', 
			@sortCodeFilter VARCHAR(MAX) = '', 
			@staffName VARCHAR(MAX) = '',
			@costCode VARCHAR(MAX) = '', 
			@skillName VARCHAR(MAX) = '', 
			@dutyLable VARCHAR(MAX) = '',
			@dutyLable2 VARCHAR(MAX) = '',
			@dutyLable3 VARCHAR(MAX) = '',
			@dutyLable4 VARCHAR(MAX) = '',
			@dutyLable5 VARCHAR(MAX) = '',
			@dutyLable6 VARCHAR(MAX) = '';

	DECLARE @sortCode BIT = 0, 
	        @andMatch BIT = 0, 
			@sortOrder BIT = 0

	IF(@ExtractDays != 'ALL')
	BEGIN
		SET @queryCond = @queryCond + ' AND AL.iDay IN (' + @ExtractDays + ')'
	END
	IF(@includeLeave = 1)
	BEGIN
		SET @queryCond = @queryCond + ' AND AL.LeaveId = 0'
	END
	IF(@staffNumber != '')
	BEGIN
	
	   DECLARE @staffNumberValArrStr varchar(max)
	   SET @staffNumberValArrStr = REPLACE(@staffNumberVal, ',', ''',''')
	   SET @queryCond = @queryCond + CASE @staffNumber
						WHEN 0 THEN ' AND SD.staffNumber Like ''%' + @staffNumberVal + '%'''
						WHEN 1 THEN ' AND SD.staffNumber Like ''' + @staffNumberVal + '%'''
						WHEN 2 THEN ' AND SD.staffNumber Like ''%' + @staffNumberVal + ''''
						WHEN 3 THEN ' AND SD.staffNumber = ''' + @staffNumberVal + ''''
						WHEN 4 THEN ' AND SD.staffNumber != ''' + @staffNumberVal + ''''
						WHEN 5 THEN ' AND SD.staffNumber in(' + '''' + @staffNumberValArrStr + '''' + ')'
					END
	END

	IF((@extractJob >= 0) AND (isNull(@extractJobVal, '') != ''))
	BEGIN

	    DECLARE @extractJobValArrStr varchar(max)
	    SET @extractJobValArrStr = REPLACE(@extractJobVal, ',', ''',''')
		SET @queryCond = @queryCond + CASE @extractJob
						WHEN 0 THEN ' AND MJ.JobName Like ''%' + @extractJobVal + '%'''
						WHEN 1 THEN ' AND MJ.JobName Like ''' + @extractJobVal + '%'''
						WHEN 2 THEN ' AND MJ.JobName Like ''%' + @extractJobVal + ''''
						WHEN 3 THEN ' AND MJ.JobName = ''' + @extractJobVal + ''''
						WHEN 4 THEN ' AND MJ.JobName != ''' + @extractJobVal + ''''
						WHEN 5 THEN ' AND MJ.JobName in(' + '''' + @extractJobValArrStr + '''' + ')'
					END
	END

	IF((@extractProgramme >= 0) AND (isNull(@extractProgrammeVal, '') != ''))
	BEGIN
	   DECLARE @extractProgrammeValArrStr varchar(max)
	   SET @extractProgrammeValArrStr = REPLACE(@extractProgrammeVal, ',', ''',''')
	   SET @queryCond = @queryCond + CASE @extractProgramme
						WHEN 0 THEN ' AND ( PG.Programme Like ''%' + @extractProgrammeVal + '%'''
						              +' OR PG2.Programme Like ''%' + @extractProgrammeVal + '%'''
									  +' OR PG3.Programme Like ''%' + @extractProgrammeVal + '%'''
									  +' OR PG4.Programme Like ''%' + @extractProgrammeVal + '%'''
									  +' OR PG5.Programme Like ''%' + @extractProgrammeVal + '%'''
									  +' OR PG6.Programme Like ''%' + @extractProgrammeVal + '%'')'
						WHEN 1 THEN ' AND ( PG.Programme Like ''' + @extractProgrammeVal + '%'''
						              +' OR PG2.Programme Like ''' + @extractProgrammeVal + '%'''
									  +' OR PG3.Programme Like ''' + @extractProgrammeVal + '%'''
									  +' OR PG4.Programme Like ''' + @extractProgrammeVal + '%'''
									  +' OR PG5.Programme Like ''' + @extractProgrammeVal + '%'''
									  +' OR PG6.Programme Like ''' + @extractProgrammeVal + '%'')'
						WHEN 2 THEN ' AND ( PG.Programme Like ''%' + @extractProgrammeVal + ''''
						              +' OR PG2.Programme Like ''%' + @extractProgrammeVal + ''''
									  +' OR PG3.Programme Like ''%' + @extractProgrammeVal + ''''
									  +' OR PG4.Programme Like ''%' + @extractProgrammeVal + ''''
									  +' OR PG5.Programme Like ''%' + @extractProgrammeVal + ''''
									  +' OR PG6.Programme Like ''%' + @extractProgrammeVal + ''')'
						WHEN 3 THEN ' AND ( PG.Programme = ''' + @extractProgrammeVal + ''''
						              +' OR PG2.Programme = ''' + @extractProgrammeVal + ''''
									  +' OR PG3.Programme = ''' + @extractProgrammeVal + ''''
									  +' OR PG4.Programme = ''' + @extractProgrammeVal + ''''
									  +' OR PG5.Programme = ''' + @extractProgrammeVal + ''''
									  +' OR PG6.Programme = ''' + @extractProgrammeVal + ''')'
						WHEN 4 THEN ' AND ( PG.Programme != ''' + @extractProgrammeVal + ''''
						              +' OR PG2.Programme != ''' + @extractProgrammeVal + ''''
									  +' OR PG3.Programme != ''' + @extractProgrammeVal + ''''
									  +' OR PG4.Programme != ''' + @extractProgrammeVal + ''''
									  +' OR PG5.Programme != ''' + @extractProgrammeVal + ''''
									  +' OR PG6.Programme != ''' + @extractProgrammeVal + ''')'
						WHEN 5 THEN ' AND ( PG.Programme in(' + '''' + @extractProgrammeValArrStr + '''' + ')'
						              +' OR  PG2.Programme in(' + '''' + @extractProgrammeValArrStr + '''' + ')'
									  +' OR  PG3.Programme in(' + '''' + @extractProgrammeValArrStr + '''' + ')'
									  +' OR  PG4.Programme in(' + '''' + @extractProgrammeValArrStr + '''' + ')'
									  +' OR  PG5.Programme in(' + '''' + @extractProgrammeValArrStr + '''' + ')'
									  +' OR  PG6.Programme in(' + '''' + @extractProgrammeValArrStr + '''' + ') )' 

					END
	END

	IF((@extractJobProgramme >= 0) AND (isNull(@extractJobProgrammeVal, '') != ''))
	BEGIN
	   DECLARE @extractJobProgrammeValArrStr varchar(max)
	   SET @extractJobProgrammeValArrStr = REPLACE(@extractJobProgrammeVal, ',', ''',''')
	   SET @queryCond = @queryCond + CASE @extractJobProgramme
						WHEN 0 THEN ' AND JPG.Programme Like ''%' + @extractJobProgrammeVal + '%'''
						WHEN 1 THEN ' AND JPG.Programme Like ''' + @extractJobProgrammeVal + '%'''
						WHEN 2 THEN ' AND JPG.Programme Like ''%' + @extractJobProgrammeVal + ''''
						WHEN 3 THEN ' AND JPG.Programme = ''' + @extractJobProgrammeVal + ''''
						WHEN 4 THEN ' AND JPG.Programme != ''' + @extractJobProgrammeVal + ''''
						WHEN 5 THEN ' AND JPG.Programme in(' + '''' + @extractJobProgrammeValArrStr + '''' + ')'
					END
	END

	IF((@extractContact >= 0) AND (isNull(@extractContactVal, '') != ''))
	BEGIN
	DECLARE @extractContactValArrStr varchar(max)
	SET @extractContactValArrStr = REPLACE(@extractContactVal, ',', ''',''')
		SET @queryCond = @queryCond + CASE @extractContact
						WHEN 0 THEN ' AND MJ.Contact Like ''%' + @extractContactVal + '%'''
						WHEN 1 THEN ' AND MJ.Contact Like ''' + @extractContactVal + '%'''
						WHEN 2 THEN ' AND MJ.Contact Like ''%' + @extractContactVal + ''''
						WHEN 3 THEN ' AND MJ.Contact = ''' + @extractContactVal + ''''
						WHEN 4 THEN ' AND MJ.Contact != ''' + @extractContactVal + ''''
						WHEN 5 THEN ' AND MJ.Contact in(' + '''' + @extractContactValArrStr + '''' + ')'
					END
	END

	IF((@extractLocation >= 0) AND (isNull(@extractLocationVal, '') != ''))
	BEGIN
	   DECLARE @extractLocationValArrStr varchar(max)
	   SET @extractLocationValArrStr = REPLACE(@extractLocationVal, ',', ''',''')
	   SET @queryCond = @queryCond + CASE @extractLocation
						WHEN 0 THEN ' AND MJ.Location Like ''%' + @extractLocationVal + '%'''
						WHEN 1 THEN ' AND MJ.Location Like ''' + @extractLocationVal + '%'''
						WHEN 2 THEN ' AND MJ.Location Like ''%' + @extractLocationVal + ''''
						WHEN 3 THEN ' AND MJ.Location = ''' + @extractLocationVal + ''''
						WHEN 4 THEN ' AND MJ.Location != ''' + @extractLocationVal + ''''
						WHEN 5 THEN ' AND MJ.Location in(' + '''' + @extractLocationValArrStr + '''' + ')'
					END
	END

	IF((@extractDuty >= 0) AND (isNull(@extractDutyVal, '') != ''))
	BEGIN
	   DECLARE @extractDutyValArrStr varchar(max)
	   SET @extractDutyValArrStr = REPLACE(@extractDutyVal, ',', ''',''')
	   SET @queryCond = @queryCond + CASE @extractDuty
						WHEN 0 THEN ' AND AL.DutyName Like ''%' + @extractDutyVal + '%'''
						WHEN 1 THEN ' AND AL.DutyName Like ''' + @extractDutyVal + '%'''
						WHEN 2 THEN ' AND AL.DutyName Like ''%' + @extractDutyVal + ''''
						WHEN 3 THEN ' AND AL.DutyName = ''' + @extractDutyVal + ''''
						WHEN 4 THEN ' AND AL.DutyName != ''' + @extractDutyVal + ''''
						WHEN 5 THEN ' AND AL.DutyName in(' + '''' + @extractDutyValArrStr + '''' + ')'
					END
	END

	IF(@extractFilterBy > 0)
	BEGIN
		SET @queryCond = @queryCond + CASE @extractFilterByCond
						WHEN 0 THEN ' AND Al.Duration < ' + convert(varchar, (@extractFilterByCondVal * 3600))
						WHEN 1 THEN ' AND Al.Duration <=' + convert(varchar, (@extractFilterByCondVal * 3600))
						WHEN 2 THEN ' AND Al.Duration = ' + convert(varchar, (@extractFilterByCondVal * 3600))
						WHEN 3 THEN ' AND Al.Duration > ' + convert(varchar, (@extractFilterByCondVal * 3600))
						WHEN 4 THEN ' AND Al.Duration >=' + convert(varchar, (@extractFilterByCondVal * 3600))
						WHEN 5 THEN ' AND Al.Duration <>' + convert(varchar, (@extractFilterByCondVal * 3600))
					END
	END

	IF(@extractGroup1 > 0)
	BEGIN
		SET @grpByColName = CASE @extractGroup1
						WHEN 1 THEN ' SP.DisplayName'
						WHEN 2 THEN ' SD.StaffNumber'
						WHEN 3 THEN ' isNull(AL.sortcode, SPTL.sortcode)'
						WHEN 4 THEN ' AL.DutyDate'
						WHEN 5 THEN ' AL.WeekNumber'
						WHEN 6 THEN ' AL.iDay'
						WHEN 7 THEN ' AL.DutyName'
					END
	END

	IF(@extractGroup2 > 0)
	BEGIN
		SET @grpByColName = @grpByColName + CASE @extractGroup2
						WHEN 1 THEN ', SP.DisplayName'
						WHEN 2 THEN ', SD.StaffNumber'
						WHEN 3 THEN ', isNull(AL.sortcode, SPTL.sortcode)'
						WHEN 4 THEN ', AL.DutyDate'
						WHEN 5 THEN ', AL.WeekNumber'
						WHEN 6 THEN ', AL.iDay'
						WHEN 7 THEN ', AL.DutyName'
					END
	END

	IF(@extractFilter > 0)
	BEGIN
		SELECT @dutyFilterStr = DutyFilter, 
		       @sortCodeFilter = SortCodeFilter, 
			   @sortOrder = SortOrder, 
			   @andMatch = AndMatch, 
			   @staffName = StaffName,		
			   @costCode = CostCode, 
			   @skillName = SkillName, 
			   @dutyLable = DutyLabel,
			   @dutyLable2 = DutyLabel,
			   @dutyLable3 = DutyLabel,
			   @dutyLable4 = DutyLabel,
			   @dutyLable5 = DutyLabel,
			   @dutyLable6 = DutyLabel
		  FROM AutoPagesFilters 
		 where id = @extractFilter AND isPublic = 1

		
		IF(@andMatch = 0)
		  BEGIN
			IF((@dutyFilterStr is not null) AND (LEN(@dutyFilterStr) > 1))
			BEGIN 
				IF(right(@dutyFilterStr, 1) = '*')
				BEGIN
					SET @dutyFilterStr = left(@dutyFilterStr, len(@dutyFilterStr)-1)
					SET @queryCond = @queryCond + ' OR (AL.DutyName ='+''''+@dutyFilterStr+'''' + ')'
				END
				ELSE IF(CHARINDEX ('*', @dutyFilterStr) > 1)
				BEGIN
					SET @dutyFilterStr = left(@dutyFilterStr, len(@dutyFilterStr)-1)
					SET @queryCond = @queryCond + ' OR (AL.DutyName in(' + '''' + REPLACE(@dutyFilterStr, '*', ''',''') + '''' + '))'
				END
				IF(right(@dutyFilterStr, 1) = '&')
				BEGIN
					SET @dutyFilterStr = left(@dutyFilterStr, len(@dutyFilterStr)-1)
					SET @queryCond = @queryCond + ' OR (AL.DutyName ='+''''+@dutyFilterStr+'''' + ')'
				END
				ELSE IF(CHARINDEX ('&', @dutyFilterStr) > 1)
				BEGIN
					SET @dutyFilterStr = left(@dutyFilterStr, len(@dutyFilterStr)-1)
					SET @queryCond = @queryCond + ' OR (AL.DutyName = ' + '''' + REPLACE(@dutyFilterStr, '&', ''' AND AL.DutyName = ''') + '''' + ')'
				END
				IF(right(@dutyFilterStr, 1) = ';')
				BEGIN
					SET @dutyFilterStr = left(@dutyFilterStr, len(@dutyFilterStr)-1)
					SET @queryCond = @queryCond + ' OR (AL.DutyName ='+''''+@dutyFilterStr+'''' + ')'
				END
				ELSE IF(CHARINDEX (';', @dutyFilterStr) > 1)
				BEGIN
					SET @dutyFilterStr = left(@dutyFilterStr, len(@dutyFilterStr)-1)
					SET @queryCond = @queryCond + ' OR (AL.DutyName = ' + '''' + REPLACE(@dutyFilterStr, ';', ''' OR AL.DutyName = ''') + '''' + ')'
				END
				IF(right(@dutyFilterStr, 1) = '!')
				BEGIN
					SET @dutyFilterStr = left(@dutyFilterStr, len(@dutyFilterStr)-1)
					SET @queryCond = @queryCond + ' OR (AL.DutyName ='+''''+@dutyFilterStr+'''' + ')'
				END
				ELSE IF(CHARINDEX ('!', @dutyFilterStr) > 1)
				BEGIN
					SET @dutyFilterStr = left(@dutyFilterStr, len(@dutyFilterStr)-1)
					SET @queryCond = @queryCond + ' OR (AL.DutyName NOT in(' + '''' + REPLACE(@dutyFilterStr, '!', ''',''') + '''' + '))'
				END
			END
			---2nd
			IF((@sortCodeFilter is not null) AND (LEN(@sortCodeFilter) > 1))
			BEGIN 
				IF(right(@sortCodeFilter, 1) = '*')
				BEGIN
					SET @sortCodeFilter = left(@sortCodeFilter, len(@sortCodeFilter)-1)
					SET @queryCond = @queryCond + ' OR (SPTL.sortcode ='+''''+@sortCodeFilter+'''' + ')'
				END
				ELSE IF(CHARINDEX ('*', @sortCodeFilter) > 1)
				BEGIN
					SET @sortCodeFilter = left(@sortCodeFilter, len(@sortCodeFilter)-1)
					SET @queryCond = @queryCond + ' OR (isNull(SPTL.sortcode, 0) in(' + '''' + REPLACE(@sortCodeFilter, '*', ''',''') + '''' + '))'
				END
				IF(right(@sortCodeFilter, 1) = '&')
				BEGIN
					SET @sortCodeFilter = left(@sortCodeFilter, len(@sortCodeFilter)-1)
					SET @queryCond = @queryCond + ' OR (SPTL.sortcode ='+''''+@sortCodeFilter+'''' + ')'
				END
				ELSE IF(CHARINDEX ('&', @sortCodeFilter) > 1)
				BEGIN
					SET @sortCodeFilter = left(@sortCodeFilter, len(@sortCodeFilter)-1)
					SET @queryCond = @queryCond + ' OR (SPTL.sortcode = ' + '''' + REPLACE(@sortCodeFilter, '&', ''' AND SPTL.sortcode = ''') + '''' + ')'
				END
				IF(right(@sortCodeFilter, 1) = ';')
				BEGIN
					SET @sortCodeFilter = left(@sortCodeFilter, len(@sortCodeFilter)-1)
					SET @queryCond = @queryCond + ' OR (SPTL.sortcode ='+''''+@sortCodeFilter+'''' + ')'
				END
				ELSE IF(CHARINDEX (';', @sortCodeFilter) > 1)
				BEGIN
					SET @sortCodeFilter = left(@sortCodeFilter, len(@sortCodeFilter)-1)
					SET @queryCond = @queryCond + ' OR (SPTL.sortcode = ' + '''' + REPLACE(@sortCodeFilter, ';', ''' OR SPTL.sortcode = ''') + '''' + ')'
				END
				IF(right(@dutyFilterStr, 1) = '!')
				BEGIN
					SET @sortCodeFilter = left(@sortCodeFilter, len(@sortCodeFilter)-1)
					SET @queryCond = @queryCond + ' OR (SPTL.sortcode ='+''''+@sortCodeFilter+'''' + ')'
				END
				ELSE IF(CHARINDEX ('!', @sortCodeFilter) > 1)
				BEGIN
					SET @sortCodeFilter = left(@sortCodeFilter, len(@sortCodeFilter)-1)
					SET @queryCond = @queryCond + ' OR (isNull(SPTL.sortcode, 0) NOT in(' + '''' + REPLACE(@sortCodeFilter, '!', ''',''') + '''' + '))'
				END
			END
			--3rd
			IF((@costCode is not null) AND (LEN(@costCode) > 1))
			BEGIN 
				IF(right(@costCode, 1) = '*')
				BEGIN
					SET @costCode = left(@costCode, len(@costCode)-1)
					SET @queryCond = @queryCond + ' OR (CD.ChargeWbsCodeName ='+''''+@costCode+'''' + ')'
				END
				ELSE IF(CHARINDEX ('*', @costCode) > 1)
				BEGIN
					SET @costCode = left(@costCode, len(@costCode)-1)
					SET @queryCond = @queryCond + ' OR (CD.ChargeWbsCodeName in(' + '''' + REPLACE(@costCode, '*', ''',''') + '''' + '))'
				END
				IF(right(@costCode, 1) = '&')
				BEGIN
					SET @costCode = left(@costCode, len(@costCode)-1)
					SET @queryCond = @queryCond + ' OR (CD.ChargeWbsCodeName ='+''''+@costCode+'''' + ')'
				END
				ELSE IF(CHARINDEX ('&', @costCode) > 1)
				BEGIN
					SET @costCode = left(@costCode, len(@costCode)-1)
					SET @queryCond = @queryCond + ' OR (CD.ChargeWbsCodeName = ' + '''' + REPLACE(@costCode, '&', ''' AND CD.ChargeWbsCodeName = ''') + '''' + ')'
				END
				IF(right(@costCode, 1) = ';')
				BEGIN
					SET @costCode = left(@costCode, len(@costCode)-1)
					SET @queryCond = @queryCond + ' OR (CD.ChargeWbsCodeName ='+''''+@costCode+'''' + ')'
				END
				ELSE IF(CHARINDEX (';', @costCode) > 1)
				BEGIN
					SET @costCode = left(@costCode, len(@costCode)-1)
					SET @queryCond = @queryCond + ' OR (CD.ChargeWbsCodeName = ' + '''' + REPLACE(@costCode, ';', ''' OR CD.ChargeWbsCodeName = ''') + '''' + ')'
				END
				IF(right(@costCode, 1) = '!')
				BEGIN
					SET @costCode = left(@costCode, len(@costCode)-1)
					SET @queryCond = @queryCond + ' OR (CD.ChargeWbsCodeName ='+''''+@costCode+'''' + ')'
				END
				ELSE IF(CHARINDEX ('!', @costCode) > 1)
				BEGIN
					SET @costCode = left(@costCode, len(@costCode)-1)
					SET @queryCond = @queryCond + ' OR )CD.ChargeWbsCodeName NOT in(' + '''' + REPLACE(@costCode, '!', ''',''') + '''' + '))'
				END
			END
			--4th
			IF((@skillName is not null) AND (LEN(@skillName) > 1))
			BEGIN 
				IF(right(@skillName, 1) = '*')
				BEGIN
					SET @skillName = left(@skillName, len(@skillName)-1)
					SET @queryCond = @queryCond + ' OR (SKP.programmename ='+''''+@skillName+'''' + ')'
				END
				ELSE IF(CHARINDEX ('*', @skillName) > 1)
				BEGIN
					SET @skillName = left(@skillName, len(@skillName)-1)
					SET @queryCond = @queryCond + ' OR (SKP.programmename in(' + '''' + REPLACE(@skillName, '*', ''',''') + '''' + '))'
				END
				IF(right(@skillName, 1) = '&')
				BEGIN
					SET @skillName = left(@skillName, len(@skillName)-1)
					SET @queryCond = @queryCond + ' OR (SKP.programmename ='+''''+@skillName+'''' + ')'
				END
				ELSE IF(CHARINDEX ('&', @skillName) > 1)
				BEGIN
					SET @skillName = left(@skillName, len(@skillName)-1)
					SET @queryCond = @queryCond + ' OR (SKP.programmename = ' + '''' + REPLACE(@skillName, '&', ''' AND SKP.programmename = ''') + '''' + ')'
				END
				IF(right(@costCode, 1) = ';')
				BEGIN
					SET @skillName = left(@skillName, len(@skillName)-1)
					SET @queryCond = @queryCond + ' OR (SKP.programmename ='+''''+@skillName+'''' + ')'
				END
				ELSE IF(CHARINDEX (';', @skillName) > 1)
				BEGIN
					SET @skillName = left(@skillName, len(@skillName)-1)
					SET @queryCond = @queryCond + ' OR (SKP.programmename = ' + '''' + REPLACE(@skillName, ';', ''' OR SKP.programmename = ''') + '''' + ')'
				END
				IF(right(@skillName, 1) = '!')
				BEGIN
					SET @skillName = left(@skillName, len(@skillName)-1)
					SET @queryCond = @queryCond + ' OR (SKP.programmename ='+''''+@skillName+'''' + ')'
				END
				ELSE IF(CHARINDEX ('!', @skillName) > 1)
				BEGIN
					SET @skillName = left(@skillName, len(@skillName)-1)
					SET @queryCond = @queryCond + ' OR (SKP.programmename NOT in(' + '''' + REPLACE(@skillName, '!', ''',''') + '''' + '))'
				END
			END
			--5th
			IF((@dutyLable is not null) AND (LEN(@dutyLable) > 1))
			BEGIN 
				IF(right(@dutyLable, 1) = '*')
				BEGIN
					SET @dutyLable = left(@dutyLable, len(@dutyLable)-1)
					SET @queryCond = @queryCond + ' OR (PG.ID ='+''''+@dutyLable+'''' + ')'
				END
				ELSE IF(CHARINDEX ('*', @dutyLable) > 1)
				BEGIN
					SET @dutyLable = left(@dutyLable, len(@dutyLable)-1)
					SET @queryCond = @queryCond + ' OR (PG.ID in(' + '''' + REPLACE(@dutyLable, '*', ''',''') + '''' + '))'
				END
				IF(right(@dutyLable, 1) = '&')
				BEGIN
					SET @dutyLable = left(@dutyLable, len(@dutyLable)-1)
					SET @queryCond = @queryCond + ' OR (PG.ID ='+''''+@dutyLable+'''' + ')'
				END
				ELSE IF(CHARINDEX ('&', @dutyLable) > 1)
				BEGIN
					SET @dutyLable = left(@dutyLable, len(@dutyLable)-1)
					SET @queryCond = @queryCond + ' OR (PG.ID = ' + '''' + REPLACE(@dutyLable, '&', ''' AND PG.ID = ''') + '''' + ')'
				END
				IF(right(@dutyLable, 1) = ';')
				BEGIN
					SET @dutyLable = left(@dutyLable, len(@dutyLable)-1)
					SET @queryCond = @queryCond + ' OR (PG.ID ='+''''+@dutyLable+'''' + ')'
				END
				ELSE IF(CHARINDEX (';', @dutyLable) > 1)
				BEGIN
					SET @dutyLable = left(@dutyLable, len(@dutyLable)-1)
					SET @queryCond = @queryCond + ' OR (PG.ID = ' + '''' + REPLACE(@dutyLable, ';', ''' OR PG.ID = ''') + '''' + ')'
				END
				IF(right(@dutyLable, 1) = '!')
				BEGIN
					SET @dutyLable = left(@dutyLable, len(@dutyLable)-1)
					SET @queryCond = @queryCond + ' OR (PG.ID ='+''''+@dutyLable+'''' + ')'
				END
				ELSE IF(CHARINDEX ('!', @skillName) > 1)
				BEGIN
					SET @dutyLable = left(@dutyLable, len(@dutyLable)-1)
					SET @queryCond = @queryCond + ' OR (PG.ID NOT in(' + '''' + REPLACE(@dutyLable, '!', ''',''') + '''' + '))'
				END
			END

			IF((@dutyLable2 is not null) AND (LEN(@dutyLable2) > 1))
			BEGIN 
				IF(right(@dutyLable2, 1) = '*')
				BEGIN
					SET @dutyLable2 = left(@dutyLable2, len(@dutyLable2)-1)
					SET @queryCond = @queryCond + ' OR (PG2.ID ='+''''+@dutyLable2+'''' + ')'
				END
				ELSE IF(CHARINDEX ('*', @dutyLable2) > 1)
				BEGIN
					SET @dutyLable2 = left(@dutyLable2, len(@dutyLable2)-1)
					SET @queryCond = @queryCond + ' OR (PG2.ID in(' + '''' + REPLACE(@dutyLable2, '*', ''',''') + '''' + '))'
				END
				IF(right(@dutyLable2, 1) = '&')
				BEGIN
					SET @dutyLable2 = left(@dutyLable2, len(@dutyLable2)-1)
					SET @queryCond = @queryCond + ' OR (PG2.ID ='+''''+@dutyLable2+'''' + ')'
				END
				ELSE IF(CHARINDEX ('&', @dutyLable2) > 1)
				BEGIN
					SET @dutyLable2 = left(@dutyLable2, len(@dutyLable2)-1)
					SET @queryCond = @queryCond + ' OR (PG2.ID = ' + '''' + REPLACE(@dutyLable2, '&', ''' AND PG2.ID = ''') + '''' + ')'
				END
				IF(right(@dutyLable2, 1) = ';')
				BEGIN
					SET @dutyLable2 = left(@dutyLable2, len(@dutyLable2)-1)
					SET @queryCond = @queryCond + ' OR (PG2.ID ='+''''+@dutyLable2+'''' + ')'
				END
				ELSE IF(CHARINDEX (';', @dutyLable2) > 1)
				BEGIN
					SET @dutyLable2 = left(@dutyLable2, len(@dutyLable2)-1)
					SET @queryCond = @queryCond + ' OR (PG2.ID = ' + '''' + REPLACE(@dutyLable2, ';', ''' OR PG2.ID = ''') + '''' + ')'
				END
				IF(right(@dutyLable2, 1) = '!')
				BEGIN
					SET @dutyLable2 = left(@dutyLable2, len(@dutyLable2)-1)
					SET @queryCond = @queryCond + ' OR (PG2.ID ='+''''+@dutyLable2+'''' + ')'
				END
				ELSE IF(CHARINDEX ('!', @skillName) > 1)
				BEGIN
					SET @dutyLable2 = left(@dutyLable2, len(@dutyLable2)-1)
					SET @queryCond = @queryCond + ' OR (PG2.ID NOT in(' + '''' + REPLACE(@dutyLable2, '!', ''',''') + '''' + '))'
				END
			END

			IF((@dutyLable3 is not null) AND (LEN(@dutyLable3) > 1))
			BEGIN 
				IF(right(@dutyLable3, 1) = '*')
				BEGIN
					SET @dutyLable3 = left(@dutyLable3, len(@dutyLable3)-1)
					SET @queryCond = @queryCond + ' OR (PG3.ID ='+''''+@dutyLable3+'''' + ')'
				END
				ELSE IF(CHARINDEX ('*', @dutyLable3) > 1)
				BEGIN
					SET @dutyLable3 = left(@dutyLable3, len(@dutyLable3)-1)
					SET @queryCond = @queryCond + ' OR (PG3.ID in(' + '''' + REPLACE(@dutyLable3, '*', ''',''') + '''' + '))'
				END
				IF(right(@dutyLable3, 1) = '&')
				BEGIN
					SET @dutyLable3 = left(@dutyLable3, len(@dutyLable3)-1)
					SET @queryCond = @queryCond + ' OR (PG3.ID ='+''''+@dutyLable3+'''' + ')'
				END
				ELSE IF(CHARINDEX ('&', @dutyLable3) > 1)
				BEGIN
					SET @dutyLable3 = left(@dutyLable3, len(@dutyLable3)-1)
					SET @queryCond = @queryCond + ' OR (PG3.ID = ' + '''' + REPLACE(@dutyLable3, '&', ''' AND PG3.ID = ''') + '''' + ')'
				END
				IF(right(@dutyLable3, 1) = ';')
				BEGIN
					SET @dutyLable3 = left(@dutyLable3, len(@dutyLable3)-1)
					SET @queryCond = @queryCond + ' OR (PG3.ID ='+''''+@dutyLable3+'''' + ')'
				END
				ELSE IF(CHARINDEX (';', @dutyLable3) > 1)
				BEGIN
					SET @dutyLable3 = left(@dutyLable3, len(@dutyLable3)-1)
					SET @queryCond = @queryCond + ' OR (PG3.ID = ' + '''' + REPLACE(@dutyLable3, ';', ''' OR PG3.ID = ''') + '''' + ')'
				END
				IF(right(@dutyLable3, 1) = '!')
				BEGIN
					SET @dutyLable3 = left(@dutyLable3, len(@dutyLable3)-1)
					SET @queryCond = @queryCond + ' OR (PG3.ID ='+''''+@dutyLable3+'''' + ')'
				END
				ELSE IF(CHARINDEX ('!', @skillName) > 1)
				BEGIN
					SET @dutyLable3 = left(@dutyLable3, len(@dutyLable3)-1)
					SET @queryCond = @queryCond + ' OR (PG3.ID NOT in(' + '''' + REPLACE(@dutyLable3, '!', ''',''') + '''' + '))'
				END
			END

			IF((@dutyLable4 is not null) AND (LEN(@dutyLable4) > 1))
			BEGIN 
				IF(right(@dutyLable4, 1) = '*')
				BEGIN
					SET @dutyLable4 = left(@dutyLable4, len(@dutyLable4)-1)
					SET @queryCond = @queryCond + ' OR (PG4.ID ='+''''+@dutyLable4+'''' + ')'
				END
				ELSE IF(CHARINDEX ('*', @dutyLable4) > 1)
				BEGIN
					SET @dutyLable4 = left(@dutyLable4, len(@dutyLable4)-1)
					SET @queryCond = @queryCond + ' OR (PG4.ID in(' + '''' + REPLACE(@dutyLable4, '*', ''',''') + '''' + '))'
				END
				IF(right(@dutyLable4, 1) = '&')
				BEGIN
					SET @dutyLable4 = left(@dutyLable4, len(@dutyLable4)-1)
					SET @queryCond = @queryCond + ' OR (PG4.ID ='+''''+@dutyLable4+'''' + ')'
				END
				ELSE IF(CHARINDEX ('&', @dutyLable4) > 1)
				BEGIN
					SET @dutyLable4 = left(@dutyLable4, len(@dutyLable4)-1)
					SET @queryCond = @queryCond + ' OR (PG4.ID = ' + '''' + REPLACE(@dutyLable4, '&', ''' AND PG4.ID = ''') + '''' + ')'
				END
				IF(right(@dutyLable4, 1) = ';')
				BEGIN
					SET @dutyLable4 = left(@dutyLable4, len(@dutyLable4)-1)
					SET @queryCond = @queryCond + ' OR (PG4.ID ='+''''+@dutyLable4+'''' + ')'
				END
				ELSE IF(CHARINDEX (';', @dutyLable4) > 1)
				BEGIN
					SET @dutyLable4 = left(@dutyLable4, len(@dutyLable4)-1)
					SET @queryCond = @queryCond + ' OR (PG4.ID = ' + '''' + REPLACE(@dutyLable4, ';', ''' OR PG4.ID = ''') + '''' + ')'
				END
				IF(right(@dutyLable4, 1) = '!')
				BEGIN
					SET @dutyLable4 = left(@dutyLable4, len(@dutyLable4)-1)
					SET @queryCond = @queryCond + ' OR (PG4.ID ='+''''+@dutyLable4+'''' + ')'
				END
				ELSE IF(CHARINDEX ('!', @skillName) > 1)
				BEGIN
					SET @dutyLable4 = left(@dutyLable4, len(@dutyLable4)-1)
					SET @queryCond = @queryCond + ' OR (PG4.ID NOT in(' + '''' + REPLACE(@dutyLable4, '!', ''',''') + '''' + '))'
				END
			END

			IF((@dutyLable5 is not null) AND (LEN(@dutyLable5) > 1))
			BEGIN 
				IF(right(@dutyLable5, 1) = '*')
				BEGIN
					SET @dutyLable5 = left(@dutyLable5, len(@dutyLable5)-1)
					SET @queryCond = @queryCond + ' OR (PG5.ID ='+''''+@dutyLable5+'''' + ')'
				END
				ELSE IF(CHARINDEX ('*', @dutyLable5) > 1)
				BEGIN
					SET @dutyLable5 = left(@dutyLable5, len(@dutyLable5)-1)
					SET @queryCond = @queryCond + ' OR (PG5.ID in(' + '''' + REPLACE(@dutyLable5, '*', ''',''') + '''' + '))'
				END
				IF(right(@dutyLable5, 1) = '&')
				BEGIN
					SET @dutyLable5 = left(@dutyLable5, len(@dutyLable5)-1)
					SET @queryCond = @queryCond + ' OR (PG5.ID ='+''''+@dutyLable5+'''' + ')'
				END
				ELSE IF(CHARINDEX ('&', @dutyLable5) > 1)
				BEGIN
					SET @dutyLable5 = left(@dutyLable5, len(@dutyLable5)-1)
					SET @queryCond = @queryCond + ' OR (PG5.ID = ' + '''' + REPLACE(@dutyLable5, '&', ''' AND PG5.ID = ''') + '''' + ')'
				END
				IF(right(@dutyLable5, 1) = ';')
				BEGIN
					SET @dutyLable5 = left(@dutyLable5, len(@dutyLable5)-1)
					SET @queryCond = @queryCond + ' OR (PG5.ID ='+''''+@dutyLable5+'''' + ')'
				END
				ELSE IF(CHARINDEX (';', @dutyLable5) > 1)
				BEGIN
					SET @dutyLable5 = left(@dutyLable5, len(@dutyLable5)-1)
					SET @queryCond = @queryCond + ' OR (PG5.ID = ' + '''' + REPLACE(@dutyLable5, ';', ''' OR PG5.ID = ''') + '''' + ')'
				END
				IF(right(@dutyLable5, 1) = '!')
				BEGIN
					SET @dutyLable5 = left(@dutyLable5, len(@dutyLable5)-1)
					SET @queryCond = @queryCond + ' OR (PG5.ID ='+''''+@dutyLable5+'''' + ')'
				END
				ELSE IF(CHARINDEX ('!', @skillName) > 1)
				BEGIN
					SET @dutyLable5 = left(@dutyLable5, len(@dutyLable5)-1)
					SET @queryCond = @queryCond + ' OR (PG5.ID NOT in(' + '''' + REPLACE(@dutyLable5, '!', ''',''') + '''' + '))'
				END
			END

			IF((@dutyLable6 is not null) AND (LEN(@dutyLable6) > 1))
			BEGIN 
				IF(right(@dutyLable6, 1) = '*')
				BEGIN
					SET @dutyLable6 = left(@dutyLable6, len(@dutyLable6)-1)
					SET @queryCond = @queryCond + ' OR (PG6.ID ='+''''+@dutyLable6+'''' + ')'
				END
				ELSE IF(CHARINDEX ('*', @dutyLable6) > 1)
				BEGIN
					SET @dutyLable6 = left(@dutyLable6, len(@dutyLable6)-1)
					SET @queryCond = @queryCond + ' OR (PG6.ID in(' + '''' + REPLACE(@dutyLable6, '*', ''',''') + '''' + '))'
				END
				IF(right(@dutyLable6, 1) = '&')
				BEGIN
					SET @dutyLable6 = left(@dutyLable6, len(@dutyLable6)-1)
					SET @queryCond = @queryCond + ' OR (PG6.ID ='+''''+@dutyLable6+'''' + ')'
				END
				ELSE IF(CHARINDEX ('&', @dutyLable6) > 1)
				BEGIN
					SET @dutyLable6 = left(@dutyLable6, len(@dutyLable6)-1)
					SET @queryCond = @queryCond + ' OR (PG6.ID = ' + '''' + REPLACE(@dutyLable6, '&', ''' AND PG6.ID = ''') + '''' + ')'
				END
				IF(right(@dutyLable6, 1) = ';')
				BEGIN
					SET @dutyLable6 = left(@dutyLable6, len(@dutyLable6)-1)
					SET @queryCond = @queryCond + ' OR (PG6.ID ='+''''+@dutyLable6+'''' + ')'
				END
				ELSE IF(CHARINDEX (';', @dutyLable6) > 1)
				BEGIN
					SET @dutyLable6 = left(@dutyLable6, len(@dutyLable6)-1)
					SET @queryCond = @queryCond + ' OR (PG6.ID = ' + '''' + REPLACE(@dutyLable6, ';', ''' OR PG6.ID = ''') + '''' + ')'
				END
				IF(right(@dutyLable6, 1) = '!')
				BEGIN
					SET @dutyLable6 = left(@dutyLable6, len(@dutyLable6)-1)
					SET @queryCond = @queryCond + ' OR (PG6.ID ='+''''+@dutyLable6+'''' + ')'
				END
				ELSE IF(CHARINDEX ('!', @skillName) > 1)
				BEGIN
					SET @dutyLable6 = left(@dutyLable6, len(@dutyLable6)-1)
					SET @queryCond = @queryCond + ' OR (PG6.ID NOT in(' + '''' + REPLACE(@dutyLable6, '!', ''',''') + '''' + '))'
				END
			END

			--6th
			IF((@staffName is not null) AND (LEN(@staffName) > 1))
			BEGIN 
				IF(right(@staffName, 1) = '*')
				BEGIN
					SET @staffName = left(@staffName, len(@staffName)-1)
					SET @queryCond = @queryCond + ' OR (SP.DisplayName ='+''''+@staffName+'''' + ')'
				END
				ELSE IF(CHARINDEX ('*', @staffName) > 1)
				BEGIN
					SET @queryCond = @queryCond + ' OR ( SP.DisplayName in(' + '''' + REPLACE(@staffName, '*', ''',''') + '''' + ') )'
				END
				IF(right(@staffName, 1) = '&')
				BEGIN
					SET @staffName = left(@staffName, len(@staffName)-1)
					SET @queryCond = @queryCond + ' OR ( SP.DisplayName ='+''''+@staffName+'''' + ')'
				END
				ELSE IF(CHARINDEX ('&', @staffName) > 1)
				BEGIN
					SET @queryCond = @queryCond + ' OR ( SP.DisplayName = ' + '''' + REPLACE(@staffName, '&', ''' AND SP.DisplayName = ''') + '''' + ')'
				END
				IF(right(@staffName, 1) = ';')
				BEGIN
					SET @staffName = left(@staffName, len(@staffName)-1)
					SET @queryCond = @queryCond + ' OR ( SP.DisplayName ='+''''+@staffName+'''' + ')'
				END
				ELSE IF(CHARINDEX (';', @staffName) > 1)
				BEGIN
					SET @queryCond = @queryCond + ' OR ( SP.DisplayName = ' + '''' + REPLACE(@staffName, ';', ''' OR SP.DisplayName = ''') + '''' + ')'
				END
				IF(right(@staffName, 1) = '!')
				BEGIN
					SET @staffName = left(@staffName, len(@staffName)-1)
					SET @queryCond = @queryCond + ' OR ( SP.DisplayName ='+''''+@staffName+'''' + ')'
				END
				ELSE IF(CHARINDEX ('!', @staffName) > 1)
				BEGIN
					SET @queryCond = @queryCond + ' OR ( SP.DisplayName NOT in(' + '''' + REPLACE(@staffName, '!', ''',''') + '''' + ') )'
				END
			END
		END
		ELSE
		BEGIN
			IF((@dutyFilterStr is not null) AND (LEN(@dutyFilterStr) > 1))
			BEGIN 
				IF(right(@dutyFilterStr, 1) = '*')
				BEGIN
					SET @dutyFilterStr = left(@dutyFilterStr, len(@dutyFilterStr)-1)
					SET @queryCond = @queryCond + ' AND (AL.DutyName ='+''''+@dutyFilterStr+'''' + ')'
				END
				ELSE IF(CHARINDEX ('*', @dutyFilterStr) > 1)
				BEGIN
					SET @dutyFilterStr = left(@dutyFilterStr, len(@dutyFilterStr)-1)
					SET @queryCond = @queryCond + ' AND (AL.DutyName in(' + '''' + REPLACE(@dutyFilterStr, '*', ''',''') + '''' + '))'
				END
				IF(right(@dutyFilterStr, 1) = '&')
				BEGIN
					SET @dutyFilterStr = left(@dutyFilterStr, len(@dutyFilterStr)-1)
					SET @queryCond = @queryCond + ' AND (AL.DutyName ='+''''+@dutyFilterStr+'''' + ')'
				END
				ELSE IF(CHARINDEX ('&', @dutyFilterStr) > 1)
				BEGIN
					SET @dutyFilterStr = left(@dutyFilterStr, len(@dutyFilterStr)-1)
					SET @queryCond = @queryCond + ' AND (AL.DutyName = ' + '''' + REPLACE(@dutyFilterStr, '&', ''' AND AL.DutyName = ''') + '''' + ')'
				END
				IF(right(@dutyFilterStr, 1) = ';')
				BEGIN
					SET @dutyFilterStr = left(@dutyFilterStr, len(@dutyFilterStr)-1)
					SET @queryCond = @queryCond + ' AND (AL.DutyName ='+''''+@dutyFilterStr+'''' + ')'
				END
				ELSE IF(CHARINDEX (';', @dutyFilterStr) > 1)
				BEGIN
					SET @dutyFilterStr = left(@dutyFilterStr, len(@dutyFilterStr)-1)
					SET @queryCond = @queryCond + ' AND (AL.DutyName = ' + '''' + REPLACE(@dutyFilterStr, ';', ''' OR AL.DutyName = ''') + '''' + ')'
				END
				IF(right(@dutyFilterStr, 1) = '!')
				BEGIN
					SET @dutyFilterStr = left(@dutyFilterStr, len(@dutyFilterStr)-1)
					SET @queryCond = @queryCond + ' AND (AL.DutyName ='+''''+@dutyFilterStr+'''' + ')'
				END
				ELSE IF(CHARINDEX ('!', @dutyFilterStr) > 1)
				BEGIN
					SET @dutyFilterStr = left(@dutyFilterStr, len(@dutyFilterStr)-1)
					SET @queryCond = @queryCond + ' AND (AL.DutyName NOT in(' + '''' + REPLACE(@dutyFilterStr, '!', ''',''') + '''' + '))'
				END
			END
			---2nd
			IF((@sortCodeFilter is not null) AND (LEN(@sortCodeFilter) > 1))
			BEGIN 
				IF(right(@sortCodeFilter, 1) = '*')
				BEGIN
					SET @sortCodeFilter = left(@sortCodeFilter, len(@sortCodeFilter)-1)
					SET @queryCond = @queryCond + ' AND (SPTL.sortcode ='+''''+@sortCodeFilter+'''' + ')'
				END
				ELSE IF(CHARINDEX ('*', @sortCodeFilter) > 1)
				BEGIN
					SET @sortCodeFilter = left(@sortCodeFilter, len(@sortCodeFilter)-1)
					SET @queryCond = @queryCond + ' AND (isNull(SPTL.sortcode, 0) in(' + '''' + REPLACE(@sortCodeFilter, '*', ''',''') + '''' + '))'
				END
				IF(right(@sortCodeFilter, 1) = '&')
				BEGIN
					SET @sortCodeFilter = left(@sortCodeFilter, len(@sortCodeFilter)-1)
					SET @queryCond = @queryCond + ' AND (SPTL.sortcode ='+''''+@sortCodeFilter+'''' + ')'
				END
				ELSE IF(CHARINDEX ('&', @sortCodeFilter) > 1)
				BEGIN
					SET @sortCodeFilter = left(@sortCodeFilter, len(@sortCodeFilter)-1)
					SET @queryCond = @queryCond + ' AND (SPTL.sortcode = ' + '''' + REPLACE(@sortCodeFilter, '&', ''' AND SPTL.sortcode = ''') + '''' + ')'
				END
				IF(right(@sortCodeFilter, 1) = ';')
				BEGIN
					SET @sortCodeFilter = left(@sortCodeFilter, len(@sortCodeFilter)-1)
					SET @queryCond = @queryCond + ' AND (SPTL.sortcode ='+''''+@sortCodeFilter+'''' + ')'
				END
				ELSE IF(CHARINDEX (';', @sortCodeFilter) > 1)
				BEGIN
					SET @sortCodeFilter = left(@sortCodeFilter, len(@sortCodeFilter)-1)
					SET @queryCond = @queryCond + ' AND (SPTL.sortcode = ' + '''' + REPLACE(@sortCodeFilter, ';', ''' OR SPTL.sortcode = ''') + '''' + ')'
				END
				IF(right(@dutyFilterStr, 1) = '!')
				BEGIN
					SET @sortCodeFilter = left(@sortCodeFilter, len(@sortCodeFilter)-1)
					SET @queryCond = @queryCond + ' AND (SPTL.sortcode ='+''''+@sortCodeFilter+'''' + ')'
				END
				ELSE IF(CHARINDEX ('!', @sortCodeFilter) > 1)
				BEGIN
					SET @sortCodeFilter = left(@sortCodeFilter, len(@sortCodeFilter)-1)
					SET @queryCond = @queryCond + ' AND (isNull(SPTL.sortcode, 0) NOT in(' + '''' + REPLACE(@sortCodeFilter, '!', ''',''') + '''' + '))'
				END
			END
			--3rd
			IF((@costCode is not null) AND (LEN(@costCode) > 1))
			BEGIN 
				IF(right(@costCode, 1) = '*')
				BEGIN
					SET @costCode = left(@costCode, len(@costCode)-1)
					SET @queryCond = @queryCond + ' AND (CD.ChargeWbsCodeName ='+''''+@costCode+'''' + ')'
				END
				ELSE IF(CHARINDEX ('*', @costCode) > 1)
				BEGIN
					SET @costCode = left(@costCode, len(@costCode)-1)
					SET @queryCond = @queryCond + ' AND (CD.ChargeWbsCodeName in(' + '''' + REPLACE(@costCode, '*', ''',''') + '''' + '))'
				END
				IF(right(@costCode, 1) = '&')
				BEGIN
					SET @costCode = left(@costCode, len(@costCode)-1)
					SET @queryCond = @queryCond + ' AND (CD.ChargeWbsCodeName ='+''''+@costCode+'''' + ')'
				END
				ELSE IF(CHARINDEX ('&', @costCode) > 1)
				BEGIN
					SET @costCode = left(@costCode, len(@costCode)-1)
					SET @queryCond = @queryCond + ' AND (CD.ChargeWbsCodeName = ' + '''' + REPLACE(@costCode, '&', ''' AND CD.ChargeWbsCodeName = ''') + '''' + ')'
				END
				IF(right(@costCode, 1) = ';')
				BEGIN
					SET @costCode = left(@costCode, len(@costCode)-1)
					SET @queryCond = @queryCond + ' AND (CD.ChargeWbsCodeName ='+''''+@costCode+'''' + ')'
				END
				ELSE IF(CHARINDEX (';', @costCode) > 1)
				BEGIN
					SET @costCode = left(@costCode, len(@costCode)-1)
					SET @queryCond = @queryCond + ' AND (CD.ChargeWbsCodeName = ' + '''' + REPLACE(@costCode, ';', ''' OR CD.ChargeWbsCodeName = ''') + '''' + ')'
				END
				IF(right(@costCode, 1) = '!')
				BEGIN
					SET @costCode = left(@costCode, len(@costCode)-1)
					SET @queryCond = @queryCond + ' AND (CD.ChargeWbsCodeName ='+''''+@costCode+'''' + ')'
				END
				ELSE IF(CHARINDEX ('!', @costCode) > 1)
				BEGIN
					SET @costCode = left(@costCode, len(@costCode)-1)
					SET @queryCond = @queryCond + ' AND (CD.ChargeWbsCodeName NOT in(' + '''' + REPLACE(@costCode, '!', ''',''') + '''' + '))'
				END
			END
			--4th
			IF((@skillName is not null) AND (LEN(@skillName) > 1))
			BEGIN 
				IF(right(@skillName, 1) = '*')
				BEGIN
					SET @skillName = left(@skillName, len(@skillName)-1)
					SET @queryCond = @queryCond + ' AND (SKP.programmename ='+''''+@skillName+'''' + ')'
				END
				ELSE IF(CHARINDEX ('*', @skillName) > 1)
				BEGIN
					SET @skillName = left(@skillName, len(@skillName)-1)
					SET @queryCond = @queryCond + ' AND (SKP.programmename in(' + '''' + REPLACE(@skillName, '*', ''',''') + '''' + '))'
				END
				IF(right(@skillName, 1) = '&')
				BEGIN
					SET @skillName = left(@skillName, len(@skillName)-1)
					SET @queryCond = @queryCond + ' AND (SKP.programmename ='+''''+@skillName+'''' + ')'
				END
				ELSE IF(CHARINDEX ('&', @skillName) > 1)
				BEGIN
					SET @skillName = left(@skillName, len(@skillName)-1)
					SET @queryCond = @queryCond + ' AND (SKP.programmename = ' + '''' + REPLACE(@skillName, '&', ''' AND SKP.programmename = ''') + '''' + ')'
				END
				IF(right(@costCode, 1) = ';')
				BEGIN
					SET @skillName = left(@skillName, len(@skillName)-1)
					SET @queryCond = @queryCond + ' AND (SKP.programmename ='+''''+@skillName+'''' + ')'
				END
				ELSE IF(CHARINDEX (';', @skillName) > 1)
				BEGIN
					SET @skillName = left(@skillName, len(@skillName)-1)
					SET @queryCond = @queryCond + ' AND (SKP.programmename = ' + '''' + REPLACE(@skillName, ';', ''' OR SKP.programmename = ''') + '''' + ')'
				END
				IF(right(@skillName, 1) = '!')
				BEGIN
					SET @skillName = left(@skillName, len(@skillName)-1)
					SET @queryCond = @queryCond + ' AND (SKP.programmename ='+''''+@skillName+'''' + ')'
				END
				ELSE IF(CHARINDEX ('!', @skillName) > 1)
				BEGIN
					SET @skillName = left(@skillName, len(@skillName)-1)
					SET @queryCond = @queryCond + ' AND (SKP.programmename NOT in(' + '''' + REPLACE(@skillName, '!', ''',''') + '''' + '))'
				END
			END
			--5th
			IF((@dutyLable is not null) AND (LEN(@dutyLable) > 1))
			BEGIN 
				IF(right(@dutyLable, 1) = '*')
				BEGIN
					SET @dutyLable = left(@dutyLable, len(@dutyLable)-1)
					SET @queryCond = @queryCond + ' AND (PG.ID ='+''''+@dutyLable+'''' + ')'
				END
				ELSE IF(CHARINDEX ('*', @dutyLable) > 1)
				BEGIN
					SET @dutyLable = left(@dutyLable, len(@dutyLable)-1)
					SET @queryCond = @queryCond + ' AND (PG.ID in(' + '''' + REPLACE(@dutyLable, '*', ''',''') + '''' + '))'
				END
				IF(right(@dutyLable, 1) = '&')
				BEGIN
					SET @dutyLable = left(@dutyLable, len(@dutyLable)-1)
					SET @queryCond = @queryCond + ' AND (PG.ID ='+''''+@dutyLable+'''' + ')'
				END
				ELSE IF(CHARINDEX ('&', @dutyLable) > 1)
				BEGIN
					SET @dutyLable = left(@dutyLable, len(@dutyLable)-1)
					SET @queryCond = @queryCond + ' AND (PG.ID = ' + '''' + REPLACE(@dutyLable, '&', ''' AND PG.ID = ''') + '''' + ')'
				END
				IF(right(@dutyLable, 1) = ';')
				BEGIN
					SET @dutyLable = left(@dutyLable, len(@dutyLable)-1)
					SET @queryCond = @queryCond + ' AND (PG.ID ='+''''+@dutyLable+'''' + ')'
				END
				ELSE IF(CHARINDEX (';', @dutyLable) > 1)
				BEGIN
					SET @dutyLable = left(@dutyLable, len(@dutyLable)-1)
					SET @queryCond = @queryCond + ' AND (PG.ID = ' + '''' + REPLACE(@dutyLable, ';', ''' OR PG.ID = ''') + '''' + ')'
				END
				IF(right(@dutyLable, 1) = '!')
				BEGIN
					SET @dutyLable = left(@dutyLable, len(@dutyLable)-1)
					SET @queryCond = @queryCond + ' AND (PG.ID ='+''''+@dutyLable+'''' + ')'
				END
				ELSE IF(CHARINDEX ('!', @skillName) > 1)
				BEGIN
					SET @dutyLable = left(@dutyLable, len(@dutyLable)-1)
					SET @queryCond = @queryCond + ' AND (PG.ID NOT in(' + '''' + REPLACE(@dutyLable, '!', ''',''') + '''' + '))'
				END
			END
			--6th
			IF((@staffName is not null) AND (LEN(@staffName) > 1))
			BEGIN 
				IF(right(@staffName, 1) = '*')
				BEGIN
					SET @staffName = left(@staffName, len(@staffName)-1)
					SET @queryCond = @queryCond + ' AND (SP.DisplayName ='+''''+@staffName+'''' + ')'
				END
				ELSE IF(CHARINDEX ('*', @staffName) > 1)
				BEGIN
					SET @queryCond = @queryCond + ' AND ( SP.DisplayName in(' + '''' + REPLACE(@staffName, '*', ''',''') + '''' + ') )'
				END
				IF(right(@staffName, 1) = '&')
				BEGIN
					SET @staffName = left(@staffName, len(@staffName)-1)
					SET @queryCond = @queryCond + ' AND ( SP.DisplayName ='+''''+@staffName+'''' + ')'
				END
				ELSE IF(CHARINDEX ('&', @staffName) > 1)
				BEGIN
					SET @queryCond = @queryCond + ' AND ( SP.DisplayName = ' + '''' + REPLACE(@staffName, '&', ''' AND SP.DisplayName = ''') + '''' + ')'
				END
				IF(right(@staffName, 1) = ';')
				BEGIN
					SET @staffName = left(@staffName, len(@staffName)-1)
					SET @queryCond = @queryCond + ' AND ( SP.DisplayName ='+''''+@staffName+'''' + ')'
				END
				ELSE IF(CHARINDEX (';', @staffName) > 1)
				BEGIN
					SET @queryCond = @queryCond + ' AND ( SP.DisplayName = ' + '''' + REPLACE(@staffName, ';', ''' OR SP.DisplayName = ''') + '''' + ')'
				END
				IF(right(@staffName, 1) = '!')
				BEGIN
					SET @staffName = left(@staffName, len(@staffName)-1)
					SET @queryCond = @queryCond + ' AND ( SP.DisplayName ='+''''+@staffName+'''' + ')'
				END
				ELSE IF(CHARINDEX ('!', @staffName) > 1)
				BEGIN
					SET @queryCond = @queryCond + ' AND ( SP.DisplayName NOT in(' + '''' + REPLACE(@staffName, '!', ''',''') + '''' + ') )'
				END
			END
		END
		IF((@extractFilter != '') AND (@sortOrder = 0))
		BEGIN
			SET @orderByStr = @orderByStr + ' ORDER BY SP.DisplayName ASC'
		END
		IF((@extractFilter != '') AND (@sortOrder = 1))
		BEGIN
			SET @orderByStr = @orderByStr + ' ORDER BY SPTL.sortcode ASC'
		END
		IF(@extractFilter = '')
		BEGIN
			SET @orderByStr = @orderByStr + ' ORDER BY ' + @sortingCol + ' ' + @sortingType
		END
	END
	
	IF(@schedulingTeam > 0)
	BEGIN
		SET @queryCond = @queryCond + ' AND SPTL.TeamId = ' + @schedulingTeam
	END
	ELSE
	BEGIN
	   SET @queryCond = @queryCond + ' AND EXISTS  ( select 1
															 from ScheduledPersonTeam_LINK sl
															inner join ScheduledPeople sp on sp.ScheduledPersonID = sl.ScheduledPersonID
															inner join Users us on us.UserID = sp.UserID
															inner join UserTeamRole_LINK ul on ul.TeamID = sl.TeamID and ul.UserID = us.UserID
															inner join REF_Roles RL on rl.RoleID = ul.RoleID
															where us.UserID = '+ cast(@userID as varchar)
															+' and rl.RoleName = ''Advanced Reports''
															  and getdate() between sl.StartDate and sl.EndDate
															  and getdate() between ul.StartDate and ul.EndDate
															  and SPTL.TeamId = sl.Teamid)'
	END

	IF(@reportType = 0)
	BEGIN
		IF(@extractHistoryData = 1)
		BEGIN
			SET @query = '
			SELECT distinct ' +@defaultColsList + ',
			   STUFF((SELECT '','' + History 
										from History HIS
										where his.AttributeID = AL.ID AND his.HistoryType = 8
										 order by AL.ID
									FOR XML PATH(''''), TYPE
									).value(''.'', ''NVARCHAR(MAX)''),1,1,'''')   AS  History
			from vAllocations AL (NOLOCK)
			INNER join Timedimension TD (nolock) on AL.WeekNumber=TD.ixYearWeek and AL.iDay = TD.ixDayInWeek		  
			INNER JOIN ScheduledPeople SP (NOLOCK) ON SP.ScheduledPersonID = AL.SchedulingPersonID
			INNER JOIN ScheduledPersonTeam_LINK SPTL (NOLOCK) ON SPTL.ScheduledPersonID = SP.ScheduledPersonID  AND SPTL.TeamID=AL.SchedulingTeamId
			INNER JOIN ScheduledPersonTeam_LINK STL (NOLOCK) ON STL.ScheduledPersonID = SP.ScheduledPersonID 
			INNER JOIN schedulingTeams ST on ST.schedulingTeamId = STL.TeamID
			LEFT JOIN vAllocations_jobs MJ (NOLOCK) ON MJ.AllocationID = AL.ID AND 1 = CASE When ' + CAST (@includeJobData AS varchar) + ' = 1 then 0 else 1 end 
			LEFT JOIN StaffDetails SD (NOLOCK) ON  SD.StaffID = SP.StaffDetailsID
			Left JOIN Programmes PG (NOLOCK) ON PG.ID = AL.dutyProgramId
			Left JOIN Programmes PG2 (NOLOCK) ON PG2.ID = AL.dutyProgramId2
			Left JOIN Programmes PG3 (NOLOCK) ON PG3.ID = AL.dutyProgramId3
			Left JOIN Programmes PG4 (NOLOCK) ON PG4.ID = AL.dutyProgramId4
			Left JOIN Programmes PG5 (NOLOCK) ON PG5.ID = AL.dutyProgramId5
			Left JOIN Programmes PG6 (NOLOCK) ON PG6.ID = AL.dutyProgramId6
			left join Programmes JPG ON JPG.ID = MJ.ProgrammeId
			LEFT JOIN ChargingDutyMapping_Link CDML (NOLOCK) ON CDML.AllocationId = AL.ID
			LEFT JOIN ChargeWbsCode CD (NOLOCK) ON CD.ChargeWbsCodeId = CDML.ChargeCodeId
			LEFT JOIN skills_programmes SKP (NOLOCK) ON SKP.TeamID = AL.SchedulingTeamId
			LEFT JOIN LeaveApplications LA on LA.dDate = TD.dDateTime and LA.SchedulingPersonID = SP.ScheduledPersonID
			LEFT JOIN ref_LeaveApplications_Amounts LAA on LAA.ApplicationID = LA.ID 
			LEFT JOIN LeaveAllocateTypes LT on LT.id = LAA.LeaveTypeID
			where SPTL.scheduledType = 1
			AND TD.ixYearWeek between ' + @weekFrom +' AND ' + @weekTo +'
			AND TD.dDateTime between STL.startdate AND STL.enddate
			AND STL.scheduledType = 1
			AND STL.IsHomeTeam = 1
			AND TD.dDateTime between SPTL.startdate and  SPTL.enddate '
			+ @queryCond + @orderByStr
		END
		ELSE
		BEGIN
			SET @query = '
			select distinct ' +@defaultColsList + '
			from vAllocations AL (NOLOCK)
			INNER join Timedimension TD (nolock) on AL.WeekNumber=TD.ixYearWeek and AL.iDay = TD.ixDayInWeek	
			INNER JOIN ScheduledPeople SP (NOLOCK) ON SP.ScheduledPersonID = AL.SchedulingPersonID
			INNER JOIN ScheduledPersonTeam_LINK SPTL (NOLOCK) ON SPTL.ScheduledPersonID = SP.ScheduledPersonID  AND SPTL.TeamID=AL.SchedulingTeamId
			INNER JOIN ScheduledPersonTeam_LINK STL (NOLOCK) ON STL.ScheduledPersonID = SP.ScheduledPersonID 
			INNER JOIN schedulingTeams ST on ST.schedulingTeamId = STL.TeamID
			LEFT JOIN vAllocations_jobs MJ (NOLOCK) ON MJ.AllocationID = AL.ID AND 1 = CASE When ' + CAST (@includeJobData AS varchar) + ' = 1 then 0 else 1 end
			LEFT JOIN StaffDetails SD (NOLOCK) ON  SD.StaffID = SP.StaffDetailsID
			Left JOIN Programmes PG (NOLOCK) ON PG.ID = AL.dutyProgramId 
			Left JOIN Programmes PG2 (NOLOCK) ON PG2.ID = AL.dutyProgramId2
			Left JOIN Programmes PG3 (NOLOCK) ON PG3.ID = AL.dutyProgramId3
			Left JOIN Programmes PG4 (NOLOCK) ON PG4.ID = AL.dutyProgramId4
			Left JOIN Programmes PG5 (NOLOCK) ON PG5.ID = AL.dutyProgramId5
			Left JOIN Programmes PG6 (NOLOCK) ON PG6.ID = AL.dutyProgramId6
			left join Programmes JPG ON JPG.ID = MJ.ProgrammeId
			LEFT JOIN ChargingDutyMapping_Link CDML (NOLOCK) ON CDML.AllocationId = AL.ID
			LEFT JOIN ChargeWbsCode CD (NOLOCK) ON CD.ChargeWbsCodeId = CDML.ChargeCodeId
			LEFT JOIN skills_programmes SKP (NOLOCK) ON SKP.TeamID = AL.SchedulingTeamId
			LEFT JOIN LeaveApplications LA on LA.dDate = TD.dDateTime and LA.SchedulingPersonID = SP.ScheduledPersonID
			LEFT JOIN ref_LeaveApplications_Amounts LAA on LAA.ApplicationID = LA.ID 
			LEFT JOIN LeaveAllocateTypes LT on LT.id = LAA.LeaveTypeID
			where SPTL.scheduledType = 1
			AND TD.ixYearWeek between ' + @weekFrom +' AND ' + @weekTo +'
			AND TD.dDateTime between STL.startdate AND STL.enddate
			AND STL.scheduledType = 1
			AND STL.IsHomeTeam = 1
			AND TD.dDateTime between SPTL.startdate and SPTL.enddate '
			+ @queryCond + @orderByStr
		END
	END
	ELSE
	BEGIN
		SET @query = '
			select distinct ' +@grpByColName + ', SUM(Al.Duration) Duration
			from vAllocations AL (NOLOCK)
			INNER join Timedimension TD (nolock) on AL.WeekNumber=TD.ixYearWeek and AL.iDay = TD.ixDayInWeek	
			INNER JOIN ScheduledPeople SP (NOLOCK) ON SP.ScheduledPersonID = AL.SchedulingPersonID
			INNER JOIN ScheduledPersonTeam_LINK SPTL (NOLOCK) ON SPTL.ScheduledPersonID = SP.ScheduledPersonID AND SPTL.TeamID=AL.SchedulingTeamId
			LEFT JOIN vAllocations_jobs MJ (NOLOCK) ON MJ.AllocationID = AL.ID AND 1 = CASE When ' + CAST (@includeJobData AS varchar) + ' = 1 then 0 else 1 end  
			LEFT JOIN StaffDetails SD (NOLOCK) ON  SD.StaffID = SP.StaffDetailsID
			Left JOIN Programmes PG (NOLOCK) ON PG.ID = AL.dutyProgramId
			Left JOIN Programmes PG2 (NOLOCK) ON PG2.ID = AL.dutyProgramId2
			Left JOIN Programmes PG3 (NOLOCK) ON PG3.ID = AL.dutyProgramId3
			Left JOIN Programmes PG4 (NOLOCK) ON PG4.ID = AL.dutyProgramId4
			Left JOIN Programmes PG5 (NOLOCK) ON PG5.ID = AL.dutyProgramId5
			Left JOIN Programmes PG6 (NOLOCK) ON PG6.ID = AL.dutyProgramId6
			LEFT JOIN ChargingDutyMapping_Link CDML (NOLOCK) ON CDML.AllocationId = AL.ID
			LEFT JOIN ChargeWbsCode CD (NOLOCK) ON CD.ChargeWbsCodeId = CDML.ChargeCodeId
			LEFT JOIN skills_programmes SKP (NOLOCK) ON SKP.TeamID = AL.SchedulingTeamId
 		   where SPTL.scheduledType = 1
			 AND TD.ixYearWeek between ' + @weekFrom +' AND ' + @weekTo +'
			 AND TD.dDateTime between isnull( SPTL.startdate, AL.dutydate) and isnull( SPTL.enddate, AL.dutydate) '
			+ @queryCond 
			+ ' Group BY ' + @grpByColName 
	END
	
	EXEC (@query)


	
END
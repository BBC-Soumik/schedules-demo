USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_Sync_Missing_Records]    Script Date: 10/10/2023 15:22:11 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO

CREATE  OR ALTER    PROCEDURE [dbo].[usp_Sync_Missing_Records] 
	@SCP_ID NVARCHAR(MAX),
	@UserId INT
AS
BEGIN

DECLARE @SCPID INT
DECLARE @TeampayStaffNumber NVARCHAR(11)
DECLARE @StaffID INT
DECLARE @TeampayStaffID INT
DECLARE @canUpdate INT
DECLARE @MAXVAL INT
DECLARE @A7ID INT
DECLARE @TeampayNetworkId INT
DECLARE @NetLogin NVARCHAR(50)
DECLARE @username VARCHAR(255), @history VARCHAR(MAX), @currentTime VARCHAR(50)
DECLARE @DataList CURSOR
BEGIN TRY


	SET @DataList = CURSOR FOR
		SELECT SCP_ID, TeampayStaffNumber FROM [AllocateLink].[dbo].[TP_A7_StaffConfig_Processed] 
		WHERE SCP_ID IN(SELECT Value FROM STRING_SPLIT(@SCP_ID, ','))
	OPEN @DataList
	FETCH NEXT
	FROM @DataList INTO @SCPID, @TeampayStaffNumber
	WHILE @@FETCH_STATUS = 0
	BEGIN
	
		SET @canUpdate = 0	
		SET @StaffID = 0
		SET @A7ID = 0
		SET @TeampayStaffID = 0


		SELECT @NetLogin= Netlogin from [AllocateLink].dbo.[TP_A7_StaffDetails] where StaffNumber=@TeampayStaffNumber
        SELECT @TeampayStaffID= StaffID from [AllocateLink].dbo.[TP_A7_StaffDetails] where StaffNumber=@TeampayStaffNumber
		SELECT @A7ID= Userid from [Allocate7].dbo.[Users] where NetLogin=@NetLogin

		SELECT @username = DisplayName + ' On ' + FORMAT (getdate(), 'dd/MM/yyyy') + ' At ' + FORMAT (getdate(), 'hh:mm')  FROM ScheduledPeople WHERE UserID = @UserId 
		SET @currentTime = FORMAT (getdate(), 'dd/MM/yyyy hh:mm')
		SET @history = 'Imported into TP Integration Page on '+@currentTime+' by A7.  Approved By '+@username+' in Missing Records tab.'

		IF (ISNULL(@A7ID, 0) = 0)
		BEGIN
			
			SELECT @TeampayNetworkId= UserID FROM [Allocate7].dbo.[Users] where NetLogin='Teampay'
				
			EXEC [usp_mod_allocateUser] @NetLogin,@TeampayNetworkId,'',''

		END


		SELECT @StaffID = StaffID FROM [Allocate7].[dbo].[StaffDetails] WHERE StaffNumber = @TeampayStaffNumber	
		
		IF (ISNULL(@StaffID, 0) = 0)
		BEGIN
	
                      INSERT INTO [Allocate7].[dbo].StaffDetails(EmpNumber, StaffNumber, Title, Initials, Surname, Forename, PreferredForename, SecondName, Room, SubLocation, BuildingCode, OfficeExtension, OfficeMobile, NetLogin, InternalEmail, IsLeaver, 
									LeaveDate, LeaveDateSat, CreatedDate, ManualEntry, History, TeampayStaffID)
                      SELECT EmpNumber, StaffNumber, Title, Initials, Surname, Forename, PreferredForename, SecondName, Room, SubLocation, BuildingCode, OfficeExtension, OfficeMobile, NetLogin, InternalEmail, IsLeaver, LeaveDate, LeaveDateSat, CreatedDate
									, ManualEntry, History, @TeampayStaffID 
					  FROM [AllocateLink].[dbo].[TP_A7_StaffDetails] WHERE StaffNumber = @TeampayStaffNumber

			SET @StaffID = SCOPE_IDENTITY()	
			SET @canUpdate = 1
		END
		
        Update [Allocate7].[dbo].StaffDetails Set TeampayStaffID=@TeampayStaffID WHERE StaffID=@StaffID

		
		IF NOT EXISTS(SELECT TeampaySCPID FROM Allocate7.dbo.StaffConfig_Processed WHERE TeampaySCPID=@SCPID)
		BEGIN
			INSERT INTO Allocate7.dbo.StaffConfig_Processed
							(
								TeampayStaffID,
								StaffID,
								TeampayStaffNumber,
								TeampayEmpNumber,
								StartDate,
								EndDate,
								TeampayDepartmentID,
								OrgID,
								OrgPositionID,
								JobTitle,
								GradeID,
								Grade,
								GradeConditions,
								ActingGradeID,
								ActingGrade,
								ActingGradeConditions,
								EmpGroupCode,
								EmpGroup,
								EmpSubGroupCode,
								EmpSubGroup,
								EFT,
								IsPartTime,
								CostCode,
								ActivityType,
								UPACode,
								AccGroupID,
								AccGroup,
								EDPMinimum,
								EDPMinimumExcBreaks,
								PartTimeEDP,
								AveDayLen,
								AccDays,
								TermsCondsVersionID,
								PaymentTypeID,
								BreaksGroupID,
								ManualEDP,
								ContractCode,
								ShiftBreak,
								AutoEDPTOIL,
								PaymentTypeName,
								CreatedDate,
								LastModDate,
								LastModBy,
								History,
								comments,
								SchedulingSystemID,
								LastImportedBy,
								LastImportedDate,
								TeampaySCPID,
								ImportedHistory
							)
					SELECT
								TeampayStaffID,
								@StaffID,
								TeampayStaffNumber,
								TeampayEmpNumber,
								StartDate,
								EndDate,
								TeampayDepartmentID,
								OrgID,
								OrgPositionID,
								JobTitle,
								GradeID,
								Grade,
								GradeConditions,
								ActingGradeID,
								ActingGrade,
								ActingGradeConditions,
								EmpGroupCode,
								EmpGroup,
								EmpSubGroupCode,
								EmpSubGroup,
								EFT,
								IsPartTime,
								CostCode,
								ActivityType,
								UPACode,
								AccGroupID,
								AccGroup,
								EDPMinimum,
								EDPMinimumExcBreaks,
								PartTimeEDP,
								AveDayLen,
								AccDays,
								TermsCondsVersionID,
								PaymentTypeID,
								BreaksGroupID,
								ManualEDP,
								ContractCode,
								ShiftBreak,
								AutoEDPTOIL,
								PaymentTypeName,
								CreatedDate,
								LastModDate,
								LastModBy,
								History,
								'Approved',
								SchedulingSystemID,
								@UserId,
								getdate(),
								SCP_ID,
								@history
						FROM [AllocateLink].[dbo].[TP_A7_StaffConfig_Processed] WHERE SCP_ID=@SCPID


		END

			
		FETCH NEXT FROM @DataList INTO @SCPID, @TeampayStaffNumber
	END

	CLOSE @DataList
	DEALLOCATE @DataList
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
			'usp_Sync_Missing_Records',
			ERROR_MESSAGE(),
			GETDATE(),
			@UserId
			)
END CATCH
END


USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_Sync_Incorrect_Records]    Script Date: 10/10/2023 15:23:55 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO


CREATE OR ALTER PROCEDURE [dbo].[usp_Sync_Incorrect_Records] 
	@SCP_ID VARCHAR(MAX),
	@UserId INT
AS
BEGIN

DECLARE @SCPID INT
DECLARE @TeampayEmpNumber VARCHAR(10)
DECLARE @TeampayStaffNumber VARCHAR(11)
DECLARE @StartDate DATETIME
DECLARE @EndDate DATETIME

DECLARE @NetLogin NVARCHAR(50)
DECLARE @A7NetLogin NVARCHAR(50)
DECLARE @username VARCHAR(255), @history VARCHAR(MAX), @currentTime VARCHAR(50), @pageName VARCHAR(10)
DECLARE @DataList CURSOR
BEGIN TRY
		SET @DataList = CURSOR FOR
                             
		SELECT SCP_ID, TeampayStaffNumber FROM [AllocateLink].[dbo].TP_A7_StaffConfig_Processed 
		WHERE SCP_ID IN(SELECT Value FROM STRING_SPLIT(@SCP_ID, ','))

		OPEN @DataList
		FETCH NEXT
				  FROM @DataList INTO @SCPID,  @TeampayStaffNumber
		WHILE @@FETCH_STATUS = 0
		BEGIN
	 
                   SELECT @NetLogin= Netlogin from [AllocateLink].dbo.[TP_A7_StaffDetails] where StaffNumber=@TeampayStaffNumber
                   SELECT @A7NetLogin= Netlogin from [StaffDetails] where StaffNumber=@TeampayStaffNumber

					SELECT @username = DisplayName + ' On ' + FORMAT (getdate(), 'dd/MM/yyyy') + ' At ' + FORMAT (getdate(), 'hh:mm')  FROM ScheduledPeople WHERE UserID = @UserId 
					SET @currentTime = FORMAT (getdate(), 'dd/MM/yyyy hh:mm')
					SET @pageName = 'Incorrect Records'
					IF EXISTS(SELECT 1 FROM [AllocateLink].[dbo].[TP_A7_StaffConfig_Processed] AS SCP (nolock)
					JOIN [Allocate7].[dbo].[StaffConfig_Processed] AS A7SCP (nolock) ON SCP.SCP_ID = A7SCP.TeampaySCPID 
					LEFT JOIN [Allocate7].[dbo].[StaffDetails] A7SD ON A7SD.StaffNumber=A7SCP.TeampayStaffNumber
					LEFT JOIN [AllocateLink].[dbo].[TP_A7_StaffDetails] TPSD ON TPSD.StaffNumber=SCP.TeampayStaffNumber
							WHERE convert(datetime, A7SCP.EndDate, 110)>='2023-04-01'  AND 
							'Integration: default posi' IN ( SCP.JobTitle, A7SCP.JobTitle) AND A7SCP.TeampaySCPID = @SCPID)
					BEGIN
						SET @pageName = 'Leavers'
					END
					SET @history = ' -- Updated from TP Integration Page on '+@currentTime+' by A7.  Approved By '+@username+' in '+@pageName+' tab.'
                    IF ( @NetLogin <> @A7NetLogin)
                                BEGIN
                                      Update [StaffDetails] set NetLogin=@NetLogin where NetLogin=@A7NetLogin
                                      Update [Users] set NetLogin=@NetLogin where NetLogin=@A7NetLogin
                                END


		

					UPDATE A7SCP
						SET		
								A7SCP.StartDate=SCP.StartDate,
								A7SCP.EndDate=SCP.EndDate,
								A7SCP.TeampayDepartmentID=SCP.TeampayDepartmentID,
								A7SCP.OrgID=SCP.OrgID,
								A7SCP.OrgPositionID=SCP.OrgPositionID,
								A7SCP.JobTitle=SCP.JobTitle,
								A7SCP.GradeID=SCP.GradeID,
								A7SCP.Grade=SCP.Grade,
								A7SCP.GradeConditions=SCP.GradeConditions,
								A7SCP.ActingGradeID=SCP.ActingGradeID,
								A7SCP.ActingGrade=SCP.ActingGrade,
								A7SCP.ActingGradeConditions=SCP.ActingGradeConditions,
								A7SCP.EmpGroupCode=SCP.EmpGroupCode,
								A7SCP.EmpGroup=SCP.EmpGroup,
								A7SCP.EmpSubGroupCode=SCP.EmpSubGroupCode,
								A7SCP.EmpSubGroup=SCP.EmpSubGroup,
								A7SCP.EFT=SCP.EFT,
								A7SCP.IsPartTime=SCP.IsPartTime,
								A7SCP.CostCode=SCP.CostCode,
								A7SCP.ActivityType=SCP.ActivityType,
								A7SCP.UPACode=SCP.UPACode,
								A7SCP.AccGroupID=SCP.AccGroupID,
								A7SCP.AccGroup=SCP.AccGroup,
								A7SCP.EDPMinimum=SCP.EDPMinimum,
								A7SCP.EDPMinimumExcBreaks=SCP.EDPMinimumExcBreaks,
								A7SCP.PartTimeEDP=SCP.PartTimeEDP,
								A7SCP.AveDayLen=SCP.AveDayLen,
								A7SCP.AccDays=SCP.AccDays,
								A7SCP.TermsCondsVersionID=SCP.TermsCondsVersionID,
								A7SCP.PaymentTypeID=SCP.PaymentTypeID,
								A7SCP.BreaksGroupID=SCP.BreaksGroupID,
								A7SCP.ManualEDP=SCP.ManualEDP,
								A7SCP.ContractCode=SCP.ContractCode,
								A7SCP.ShiftBreak=SCP.ShiftBreak,
								A7SCP.AutoEDPTOIL=SCP.AutoEDPTOIL,
								A7SCP.PaymentTypeName=SCP.PaymentTypeName,
								A7SCP.CreatedDate=SCP.CreatedDate,
								A7SCP.LastModDate=SCP.LastModDate,
								A7SCP.LastModBy=SCP.LastModBy,
								--A7SCP.StartDate=SCP.History,
								A7SCP.SchedulingSystemID=SCP.SchedulingSystemID,
								A7SCP.LastImportedBy=@UserId,
								A7SCP.LastImportedDate=GETDATE(),
								A7SCP.ImportedHistory = @history
						FROM [AllocateLink].[dbo].[TP_A7_StaffConfig_Processed] AS SCP (nolock)
						JOIN [Allocate7].[dbo].[StaffConfig_Processed] AS A7SCP (nolock) ON SCP.SCP_ID = A7SCP.TeampaySCPID 
						WHERE SCP.SCP_ID=@SCPID		
		
		UPDATE [AllocateLink].[dbo].[TP_A7_StaffConfig_Processed] SET COMMENTS = 'Approved' WHERE SCP_ID = @SCPID

        FETCH NEXT FROM @DataList INTO @SCPID,  @TeampayStaffNumber
	END

	CLOSE @DataList
	DEALLOCATE @DataList
END TRY
BEGIN CATCH
	INSERT INTO ErrorLog
			VALUES
			(
			ERROR_NUMBER(),
			ERROR_STATE(),
			ERROR_SEVERITY(),
			ERROR_LINE(),
			'usp_Sync_Incorrect_Records',
			ERROR_MESSAGE(),
			GETDATE(),
			@UserId
			)
END CATCH
END

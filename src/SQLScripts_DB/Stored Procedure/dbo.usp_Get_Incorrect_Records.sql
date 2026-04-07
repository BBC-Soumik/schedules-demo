USE [Allocate7]
GO

/****** Object:  StoredProcedure [dbo].[usp_Get_Incorrect_Records]    Script Date: 02/08/2023 22:20:41 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
-- ============================================= 
-- Author:           <HCL>
-- Create date: <17-Mar-2022>
-- Description:      This SP is used to return all set of records which is incorrectly present in teampay and in Allocate7.
-- =============================================
CREATE OR ALTER PROCEDURE [dbo].[usp_Get_Incorrect_Records] 
       -- Add the parameters for the stored procedure here
       @schedulingTeamId    INT = 0,
       @empNumber                  INT = 0,
       @estCode                    VARCHAR(10) = '',
       @filterType                 INT = 0,
       @name                        VARCHAR(100) = '',
       @records                    INT = 0,
       @recordOffset        INT = 0
AS
BEGIN
       -- SET NOCOUNT ON added to prevent extra result sets from
       -- interfering with SELECT statements.
       SET NOCOUNT ON;
       DECLARE @offset INT = @recordOffset * 100
       DECLARE @queryConditions VARCHAR(MAX) = ''
       DECLARE @query VARCHAR(MAX) = ''
       IF(@filterType = 0)
       BEGIN
              if(@schedulingTeamId > 0)
              BEGIN  
                      SET @queryConditions =      @queryConditions + ' AND schedulingTeamId != ' + convert(varchar, @schedulingTeamId);
              END
              if(@empNumber > 0)
              BEGIN  
                      SET @queryConditions =      @queryConditions + ' AND TeampayEmpNumber != '+ convert(varchar, @empNumber);
              END
              if(@name != '')
              BEGIN  
                      SET @queryConditions =      @queryConditions + ' AND CONCAT(ISNULL(A7SD.PreferredForename, A7SD.Forename), '+char(39)+' '+char(39)+' , A7SD.Surname) NOT LIKE '+char(39)+'%' + @name +'%'+char(39);
              END
              if(@estCode != '')
              BEGIN  
                      SET @queryConditions =      @queryConditions + ' AND A7SCP.CostCode NOT LIKE '+char(39) + @estCode + '%'+char(39);
              END
              IF(@records = 2)
              BEGIN
                      SET @queryConditions =      @queryConditions + ' AND (comments IS NOT NULL AND comments = '+char(39)+'Approved'+char(39)+')';
              END
              ELSE IF(@records = 3)
              BEGIN
                      SET @queryConditions =      @queryConditions + ' AND comments != '+char(39)+'Approved'+char(39);
              END
       END
       ELSE
       BEGIN
              IF(@schedulingTeamId > 0)
              BEGIN  
                      SET @queryConditions =      @queryConditions + ' AND schedulingTeamId = ' + convert(varchar, @schedulingTeamId);
              END
              IF(@empNumber > 0)
              BEGIN  
                      SET @queryConditions =      @queryConditions + ' AND TeampayEmpNumber = '+ convert(varchar, @empNumber);
              END
              IF(@name != '')
              BEGIN  
                      SET @queryConditions =      @queryConditions + ' AND CONCAT(ISNULL(A7SD.PreferredForename, A7SD.Forename),  '+char(39)+' '+char(39)+' , A7SD.Surname) LIKE '+ char(39) + '%'+ @name +'%'+char(39);
              END
              IF(@estCode != '')
              BEGIN  
                      SET @queryConditions =      @queryConditions + ' AND A7SCP.CostCode LIKE '+char(39) + @estCode + '%'+char(39);
              END
              IF(@records = 2)
              BEGIN
                      SET @queryConditions =      @queryConditions + ' AND (comments IS NOT NULL AND comments != '+char(39)+'Approved'+char(39)+')';
              END
              ELSE IF(@records = 3)
              BEGIN
                      SET @queryConditions =      @queryConditions + ' AND (comments is null OR comments = '+char(39)+'Approved'+char(39)+')';
              END
       END
       SET @query = '

       

       select DISTINCT A7SD.EmpNumber, 
                                    A7SD.Forename, 
                                    A7SD.PreferredForename, 
                                    A7SD.Surname, 
                                    '''' as schedulingTeamName, 
                                    SCP.SCP_ID, 
                                    SCP.TeampayStaffID ,
                                    SCP.TeampayStaffNumber,     
                                    SCP.TeampayEmpNumber ,
                                    SCP.StartDate ,
                                    SCP.EndDate, 
                                    A7SCP.EndDate A7_EndDate ,
                                    SCP.JobTitle, 
                                    A7SCP.JobTitle A7_JobTitle, 
                                    SCP.Grade,
                                    A7SCP.Grade A7_Grade,
                                    SCP.EmpGroup EmpGroup ,
                                    A7SCP.EmpGroup A7_EmpGroupDescription ,
                                    SCP.EmpSubGroup, 
                                    A7SCP.EmpSubGroup A7_EmpSubGroupDescription, 
                                    SCP.EFT,
                                    A7SCP.EFT A7_EFT,
                                    SCP.EDPMinimumExcBreaks, 
                                    A7SCP.EDPMinimumExcBreaks A7_EDPMinimumExcBreaks, 
                                    SCP.PartTimeEDP, 
                                    A7SCP.PartTimeEDP A7_PartTimeEDP, 
                                    SCP.CostCode ,
                                    A7SCP.CostCode A7_CostCode,
                                    SCP.AccGroup ,
                                    A7SCP.AccGroup A7_AccGroup ,
                                    SCP.ManualEDP ,
                                    A7SCP.ManualEDP A7_ManualEDP ,
                                    SCP.PaymentTypeName TP_PaymentType,
                                    A7SCP.PaymentTypeName A7_PaymentType,
                                    TPSD.NetLogin TP_NetLogin,
                                    A7SD.NetLogin A7_NetLogin,
                                    SCP.Comments as comments
                                    FROM [AllocateLink].[dbo].[TP_A7_StaffConfig_Processed] AS SCP (nolock)
                                    JOIN [Allocate7].[dbo].[StaffConfig_Processed] AS A7SCP (nolock) ON SCP.SCP_ID = A7SCP.TeampaySCPID 
                                    LEFT JOIN [Allocate7].[dbo].[StaffDetails] A7SD ON A7SD.StaffNumber=A7SCP.TeampayStaffNumber
                                    LEFT JOIN [AllocateLink].[dbo].[TP_A7_StaffDetails] TPSD ON TPSD.StaffNumber=SCP.TeampayStaffNumber
                                                  WHERE convert(datetime, A7SCP.EndDate, 110)>=''2023-04-01''  AND 
                                                  ''Integration: default posi'' NOT IN ( SCP.JobTitle, A7SCP.JobTitle) AND
                                              (
                                                         (SCP.EndDate <> A7SCP.EndDate) OR
                                                         (SCP.JobTitle <> A7SCP.JobTitle) OR
                                                         (SCP.Grade <> A7SCP.Grade) OR
                                                         (SCP.EmpGroup <> A7SCP.EmpGroup) OR
                                                         (SCP.EmpSubGroup <> A7SCP.EmpSubGroup) OR
                                                          (SCP.EFT <> A7SCP.EFT) OR
                                                         (SCP.EDPMinimumExcBreaks <> A7SCP.EDPMinimumExcBreaks) OR
                                                         (SCP.PartTimeEDP <> A7SCP.PartTimeEDP) OR
                                                         (SCP.CostCode <> A7SCP.CostCode) OR
                                                         (SCP.AccGroup <> A7SCP.AccGroup) OR
                                                         (SCP.ManualEDP <> A7SCP.ManualEDP) OR
                                                         (SCP.PaymentTypeName <> A7SCP.PaymentTypeName) OR
                                                         (TPSD.NetLogin <> A7SD.NetLogin)
                                                  )
                                           ' + @queryConditions + '
                                           order by SCP.TeampayStaffNumber, SCP.StartDate, SCP.EndDate OFFSET ' + convert(varchar, @offset) + ' ROWS FETCH NEXT 100 ROWS ONLY'

       exec (@query);
END

GO

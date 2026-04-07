USE [Allocate7]
GO

/****** Object:  StoredProcedure [dbo].[usp_Get_Missing_Records]    Script Date: 02/08/2023 18:39:21 ******/
SET ANSI_NULLS ON
GO

SET QUOTED_IDENTIFIER ON
GO



-- ============================================= exec usp_Get_Missing_Records 
-- Author:           <HCL>
-- Create date: <17-Mar-2022>
-- Description:      This SP is used to return all set of records which is present in teampay and not present in Allocate7.
-- =============================================
CREATE    OR ALTER      PROCEDURE [dbo].[usp_Get_Missing_Records] 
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
                      SET @queryConditions =      @queryConditions + ' AND CONCAT(PreferredForename, Forename, '+char(39)+' '+char(39)+' , Surname) NOT LIKE '+char(39)+'%' + @name +'%'+char(39);
              END
              if(@estCode != '')
              BEGIN  
                      SET @queryConditions =      @queryConditions + ' AND dataContainer.CostCode NOT LIKE '+char(39) + @estCode + '%'+char(39);
              END
              IF(@records = 2)
              BEGIN
                      SET @queryConditions =      @queryConditions + ' AND (comments IS NOT NULL AND comments = '+char(39)+'Approved'+char(39)+')';
              END
              ELSE IF(@records = 3)
              BEGIN
                      --SET @queryConditions      =       @queryConditions + ' AND comments != '+char(39)+'Approved'+char(39);
                      SET @queryConditions =      @queryConditions + ' AND comments IS NOT NULL';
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
                      SET @queryConditions =      @queryConditions + ' AND CONCAT(PreferredForename, Forename, '+char(39)+' '+char(39)+' , Surname) LIKE '+ char(39) + '%'+ @name +'%'+char(39);
              END
              IF(@estCode != '')
              BEGIN  
                      SET @queryConditions =      @queryConditions + ' AND dataContainer.CostCode LIKE '+char(39) + @estCode + '%'+char(39);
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
              
              -- Get the list of missing records from AllocateLink
              select DISTINCT SD.EmpNumber, 
                                        SD.StaffNumber, 
                                           SD.Forename, 
                                           SD.PreferredForename, 
                                           SD.Surname,  
                                           SCP.SCP_ID , 
                                           SCP.TeampayStaffID ,
                                           SCP.TeampayStaffNumber , 
                                           SCP.TeampayEmpNumber ,
                                           SCP.StartDate ,
                                           SCP.EndDate ,
                                           SCP.TeampayDepartmentID ,
                                           SCP.OrgID ,
                                           SCP.OrgPositionID ,
                                           SCP.JobTitle ,
                                           SCP.GradeID ,
                                           SCP.Grade,
                                           SCP.GradeConditions ,
                                           SCP.ActingGradeID ,
                                           SCP.ActingGrade ,
                                           SCP.ActingGradeConditions ,
                                           SCP.EmpGroupCode ,
                                           SCP.EmpGroup ,
                                           SCP.EmpSubGroupCode ,
                                           SCP.EmpSubGroup,
                                           SCP.PaymentTypeName,
                                           SCP.EFT ,
                                           SCP.IsPartTime ,
                                           SCP.CostCode ,
                                           SCP.ActivityType ,
                                           SCP.UPACode ,
                                           SCP.AccGroupID ,
                                           SCP.AccGroup ,
                                           SCP.EDPMinimum ,
                                           SCP.EDPMinimumExcBreaks ,
                                           SCP.PartTimeEDP, 
                                           SCP.AveDayLen ,
                                           SCP.AccDays ,
                                           SCP.TermsCondsVersionID ,
                                           SCP.PaymentTypeID ,
                                           SCP.BreaksGroupID ,
                                           SCP.ManualEDP ,
                                           SCP.CreatedDate ,
                                           SCP.LastModDate ,
                                           SCP.LastModBy, 
                                           SCP.History, 
                                           SCP.comments , 
                                           1 isNewData, 
                                           isNull(A7U.UserID, 0) UserID, 
                                           1 as RowNum
              INTO #TMP                                 
                                    FROM [AllocateLink].[dbo].[TP_A7_StaffConfig_Processed] AS SCP (nolock) JOIN
                                    [AllocateLink].[dbo].[TP_A7_StaffDetails] AS SD (nolock) ON SCP.TeampayStaffNumber = SD.StaffNumber
                                    LEFT JOIN [Allocate7].[dbo].[StaffDetails] A7SD (nolock) ON A7SD.StaffNumber = SD.StaffNumber
                                    LEFT JOIN [Allocate7].[dbo].[Users] A7U (nolock) ON A7U.NetLogin = A7SD.NetLogin
                                    WHERE SCP.SCP_ID NOT IN (SELECT TeampaySCPID FROM Allocate7.dbo.StaffConfig_Processed)


              -- Display latest 3 reocrds of staff for whom there is new config.
              -- e.g. Steve is already having 5 config into A7 and new config comes into AllocateLink.
              -- So system will display new config record along with latest 3 configs from A7.

              Select Distinct * from
              (
                      SELECT * FROM #TMP
                             UNION 
                      select DISTINCT SD.EmpNumber, 
                                                  SD.StaffNumber, 
                                                  SD.Forename, 
                                                  SD.PreferredForename, 
                                                  SD.Surname, 
                                                  SCP.SCP_ID , 
                                                  SCP.TeampayStaffID ,
                                                  SCP.TeampayStaffNumber , 
                                                  SCP.TeampayEmpNumber ,
                                                  SCP.StartDate ,
                                                  SCP.EndDate ,
                                                  SCP.TeampayDepartmentID ,
                                                  SCP.OrgID ,
                                                  SCP.OrgPositionID ,
                                                  SCP.JobTitle ,
                                                  SCP.GradeID ,
                                                  SCP.Grade,
                                                  SCP.GradeConditions ,
                                                  SCP.ActingGradeID ,
                                                  SCP.ActingGrade ,
                                                  SCP.ActingGradeConditions ,
                                                  SCP.EmpGroupCode ,
                                                  SCP.EmpGroup ,
                                                  SCP.EmpSubGroupCode ,
                                                  SCP.EmpSubGroup, 
                                                  SCP.PaymentTypeName,
                                                  SCP.EFT ,
                                                  SCP.IsPartTime ,
                                                  SCP.CostCode ,
                                                  SCP.ActivityType ,
                                                  SCP.UPACode ,
                                                  SCP.AccGroupID ,
                                                  SCP.AccGroup ,
                                                  SCP.EDPMinimum ,
                                                  SCP.EDPMinimumExcBreaks ,
                                                  SCP.PartTimeEDP, 
                                                  SCP.AveDayLen ,
                                                  SCP.AccDays ,
                                                  SCP.TermsCondsVersionID ,
                                                  SCP.PaymentTypeID ,
                                                  SCP.BreaksGroupID ,
                                                  SCP.ManualEDP ,
                                                  SCP.CreatedDate ,
                                                  SCP.LastModDate ,
                                                  SCP.LastModBy, 
                                                  SCP.History, 
                                                  SCP.comments , 
                                                  0 isNewData, 
                                                  isNull(A7U.UserID, 0) UserID, 
                                                  ROW_NUMBER() OVER (PARTITION BY SD.StaffNumber Order by SD.StaffNumber, SCP.StartDate  DESC) AS RowNum
                      FROM [Allocate7].[dbo].[StaffConfig_Processed] AS SCP (nolock)
                      LEFT JOIN [Allocate7].[dbo].[StaffDetails] SD (nolock) ON SD.StaffNumber = SCP.TeampayStaffNumber
                      LEFT JOIN [Allocate7].[dbo].[Users] A7U (nolock) ON A7U.NetLogin = SD.NetLogin
                      WHERE SCP.TeampayStaffNumber IN (SELECT StaffNumber FROM #TMP)
              
              ) dataContainer WHERE 1=1 AND RowNum<=3 ' + @queryConditions + ' order by TeampayStaffNumber, StartDate, EndDate desc OFFSET ' + convert(varchar, @offset)
              + ' ROWS FETCH NEXT 100 ROWS ONLY'

       exec (@query);
END


GO


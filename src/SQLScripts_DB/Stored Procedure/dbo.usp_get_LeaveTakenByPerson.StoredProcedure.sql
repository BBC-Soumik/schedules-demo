USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_get_LeaveTakenByPerson]    Script Date: 19/07/2022 21:58:54 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE OR ALTER                  PROCEDURE [dbo].[usp_get_LeaveTakenByPerson]
	-- Add the parameters for the stored procedure here
	@scheduledpersonid varchar(100),
	@leaveyearstartdate varchar(100),
	@leaveyearenddate varchar(100)

AS
BEGIN
	-- SET NOCOUNT ON added to prevent extra result sets from
	-- interfering with SELECT statements.
	SET NOCOUNT ON;
	DECLARE @ColumnList Varchar(Max)=''
DECLARE @vSQL NVARCHAR(Max)
DECLARE @SelectColumnList Varchar(Max)=''



SELECT @ColumnList= STUFF((SELECT ',[' + AllocName + ']'
from LeaveAllocateTypes (nolock)
FOR XML PATH('')),1,1,'')
SELECT @SelectColumnList= STUFF((SELECT ',SUM (LT.[' + AllocName +']) AS "' + AllocName + '"'
from LeaveAllocateTypes (nolock)
FOR XML PATH('')),1,1,'')

		SET @vSQL = 'SELECT  
		LeaveApplications.SchedulingPersonID,'+
		@SelectColumnList+'
		FROM dbo.leaveapplications (nolock)
		INNER JOIN dbo.scheduledpeople (nolock)
		ON scheduledpeople.ScheduledPersonID = leaveapplications.SchedulingPersonID
		LEFT OUTER JOIN (
		SELECT AllocName, ApplicationID, amount, reasonid
		FROM LeaveAllocateTypes LT (nolock)
		LEFT JOIN ref_leaveapplications_amounts LP (nolock) ON LT.id = LP.LeaveTypeID
		) LA PIVOT ( MAX(Amount) FOR AllocName IN ('+@ColumnList+') ) LT
		ON leaveapplications.id = LT.applicationid
		WHERE ( leaveapplications.SchedulingPersonID = '+@scheduledpersonid+' )
		AND ( leaveapplications.ddate >= CONVERT(DATETIME, '''+@leaveyearstartdate+''', 102) ) AND ( leaveapplications.ddate <= CONVERT(DATETIME, '''+@leaveyearenddate+''', 102))
		AND ( leaveapplications.deleted = 0 )
		GROUP BY LeaveApplications.SchedulingPersonID'

		
		exec sp_executesql @vSQL
	
	


END

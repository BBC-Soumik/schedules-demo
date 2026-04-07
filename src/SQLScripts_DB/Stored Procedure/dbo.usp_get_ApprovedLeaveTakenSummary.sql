USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_get_ApprovedLeaveTakenSummary]    Script Date: 18/09/2023 16:29:38 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE OR ALTER  PROCEDURE [dbo].[usp_get_ApprovedLeaveTakenSummary]
	-- Add the parameters for the stored procedure here
	@teamid varchar(100),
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



SELECT @ColumnList= STUFF((SELECT ',[' + AllocName +']'
from LeaveAllocateTypes (nolock)
FOR XML PATH('')),1,1,'')
SELECT @SelectColumnList= STUFF((SELECT ',SUM (LT.[' + AllocName +']) AS "' + AllocName+'"'
from LeaveAllocateTypes (nolock)
FOR XML PATH('')),1,1,'')

		SET @vSQL = 'SELECT  
		LeaveApplications.SchedulingPersonID, sd.StaffNumber,'+
		@SelectColumnList+'
		FROM dbo.leaveapplications (nolock)
		INNER JOIN StaffDetails sd (nolock) on sd.NetLogin = LeaveApplications.Login
		INNER JOIN dbo.scheduledpeople (nolock)
		ON scheduledpeople.ScheduledPersonID = leaveapplications.SchedulingPersonID
		INNER JOIN ( select distinct ScheduledPersonID 
		              from ScheduledPersonTeam_LINK (nolock) 
		              WHERE IsHomeTeam = 1 
					    and TeamID = '+@teamid+' 
		                and ISNULL(EndDate,convert(datetime,'''+@leaveyearstartdate+''',110)) >= convert(datetime,'''+@leaveyearstartdate+''',110)
		               and StartDate <= convert(datetime, '''+@leaveyearenddate+''', 110) 
					) spl on spl.ScheduledPersonID = scheduledpeople.ScheduledPersonID 
		LEFT OUTER JOIN (
		SELECT AllocName, ApplicationID, amount, reasonid
		FROM LeaveAllocateTypes LT (nolock)
		LEFT JOIN ref_leaveapplications_amounts LP (nolock) ON LT.id = LP.LeaveTypeID
		) LA PIVOT ( MAX(Amount) FOR AllocName IN ('+@ColumnList+') ) LT
		ON leaveapplications.id = LT.applicationid
		WHERE  
		    ( leaveapplications.ddate >= CONVERT(DATETIME, '''+@leaveyearstartdate+''', 102) ) 
		AND ( leaveapplications.ddate <= CONVERT(DATETIME, '''+@leaveyearenddate+''', 102))
		AND ( leaveapplications.deleted = 0 ) AND (leaveapplications.approved=1)
		GROUP BY sd.StaffNumber,LeaveApplications.SchedulingPersonID'


		EXEC ( @vSQL)
		
END
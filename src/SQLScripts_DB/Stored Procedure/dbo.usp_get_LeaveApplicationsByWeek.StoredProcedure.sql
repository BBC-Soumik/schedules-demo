USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_get_LeaveApplicationsByWeek]    Script Date: 03/09/2024 17:35:35 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE OR ALTER   PROCEDURE [dbo].[usp_get_LeaveApplicationsByWeek]
@StartDate varchar(100),
@EndDate varchar(100),
@isAdmin  INT,
@NetLogin varchar(100)

AS
BEGIN
	-- SET NOCOUNT ON added to prevent extra result sets from
	-- interfering with SELECT statements.
	SET NOCOUNT ON;

		DECLARE	@query  AS  NVARCHAR(MAX),
			    @conditionString AS NVARCHAR(MAX)

	IF(@isAdmin = 0)
			SET @conditionString = 'AND (SW.Admin = 0)'
		ELSE
			SET @conditionString = 'AND (SW.Admin >= 1)'

SET @query = 'SELECT LR.ID AS GroupID, 
                     LT.ID AS TypeID, 
					 LOWER(LA.Login) as Login, 
                     CASE WHEN SC.ScheduledPersonID IS NULL 
					      THEN SD.Forename + '' '' + SD.Surname 
						  ELSE SC.DisplayFirstName + '' '' + SC.DisplayLastName 
						  END AS FullName, 
                     LA.dDate,
					 LA.CountLeave, 
					 SC.ScheduledPersonID,
					 LA.Created, 
					 LA.Approved, 
					 LA.Comments,
					 LA.OfficeComments, 
					 LA.Attention, 
					 LA.ShortNotice, 
					 LA.unlikely, 
					 LA.oversummer,             
					 LA.isOK, 
					 LA.ID,
					 CASE WHEN (ISNULL(la.LeaveStartTime,0) > 0 OR ISNULL(la.LeaveEndTime,0) > 0 ) 
			              THEN 1 ELSE 0 END As IsPartDayLeaveApplied,
					 LA.LeaveStartTime,
					 LA.LeaveEndTime,
					 AL.ID AS AllocationID,
					 LA.IsAgreed
                FROM Staff_Web_Config_LeaveGroups_Link SW (nolock) 
               INNER JOIN LeaveRequestGroups LR (nolock) ON SW.LeaveGroupID = LR.ID 
               INNER JOIN leave_types LT (nolock) ON LR.ID = LT.GroupID 
               INNER JOIN LeaveApplications LA (nolock) ON LT.ID = LA.LeaveTypesID 
               INNER JOIN StaffDetails SD (nolock) ON LA.Login = SD.NetLogin 	
               INNER JOIN ScheduledPeople SC (nolock) on SC.StaffDetailsID = SD.StaffID
			    LEFT JOIN Allocations AL on AL.SchedulingPersonID=LA.SchedulingPersonID 
				                        and AL.DutyDate = LA.dDate 
										and AL.IshomeTeam = 1
               WHERE SW.IsActive=1
			     AND SW.Login = '''+@NetLogin+''' '+@conditionString+'
                 AND LA.dDate >= CONVERT(DATETIME, '''+@StartDate+''', 102) 
                 AND LA.dDate <= CONVERT(DATETIME, '''+@EndDate+''', 102) 
                 AND LA.Deleted = 0
               ORDER BY LA.Created'

 exec sp_executesql @query

END

USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_GET_LeaveCreditByHolidays]    Script Date: 28/10/2022 20:52:54 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE OR ALTER PROCEDURE [dbo].[usp_GET_LeaveCreditByHolidays]  

@teamid INT,
@leaveyear INT,
@timedimensionid INT,
@isactive INT = 0   
AS 
DECLARE @leaveyearstartdate date,@leaveyearenddate date
	
	set @leaveyearstartdate = DATEFROMPARTS(@leaveyear,04,01)
	set @leaveyearenddate = DATEFROMPARTS(@leaveyear+1,03,31)

	if @isactive = 1 
	BEGIN
		set @leaveyearstartdate = GETDATE()
		set @leaveyearenddate = GETDATE()
	END

BEGIN
	Select  CASE WHEN (sp.DisplayName IS NULL) THEN CASE WHEN (sd.PreferredForename IS NULL or sd.PreferredForename = '') 
	THEN (sd.Surname + ', ' + sd.Forename) ELSE (sd.Surname + ', ' + sd.PreferredForename)    END ELSE (sp.DisplayLastName + ', ' + sp.DisplayFirstName ) END AS FullName, sd.StaffNumber, sd.NetLogin, spl.SortCode,ISNULL(CAST(sp.PHLLeaveAmount AS VARCHAR(250)),CAST('0.00' AS VARCHAR(250))) AS PHLLeaveAmount,la.PHL as LeaveCatAmount, 
	la.dDate,td.ixDateKey, ISNULL(td.ID,0) AS TDID, td.sEvent,sp.ScheduledPersonID  ,sd.StaffID
FROM ScheduledPeople sp  WITH (NOLOCK)
JOIN ScheduledPersonTeam_LINK spl  WITH (NOLOCK) on spl.ScheduledPersonID =sp.ScheduledPersonID and spl.IsHomeTeam = 1  
and ISNULL(convert(datetime,EndDate,110),'9999-01-01') >= cast (@leaveyearstartdate AS DATE)
					and  convert(datetime,StartDate,110) <= cast (@leaveyearenddate AS DATE) 

JOIN StaffDetails sd  WITH (NOLOCK) on sd.StaffID = sp.StaffDetailsID
LEFT join LeaveAllocation la  WITH (NOLOCK) on la.SchedulingPersonID = sp.ScheduledPersonID and la.iYear = @leaveyear AND la.IsActive=1 AND la.TimeDemensionID = @timedimensionid
LEFT join TimeDimension td  WITH (NOLOCK) on td.ID = la.TimeDemensionID 
where spl.TeamID = @teamid
	ORDER BY FullName				
END
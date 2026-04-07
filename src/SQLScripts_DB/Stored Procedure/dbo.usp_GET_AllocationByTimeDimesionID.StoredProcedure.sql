USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_GET_AllocationByTimeDimesionID]    Script Date: 19/01/2022 14:33:30 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
DECLARE @strSQL NVARCHAR(max)

--Check if the stored procedure already exists or not so we can either use ALTER or CREATE for the script
IF EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[usp_GET_AllocationByTimeDimesionID]') AND type in (N'P', N'PC'))
SET @strSQL = N'ALTER '
ELSE
SET @strSQL = N'CREATE '

--Execute the script statement
Set @strSQL= @strSQL + N' PROCEDURE [dbo].[usp_GET_AllocationByTimeDimesionID]  

@teamid INT,
@timedimesionid INT
   
AS  
BEGIN
	SELECT sd.StaffNumber, a.DutyName, a.Duration, a.ID, a.dutyBreakTime, a.SchedulingPersonID FROM TimeDimension tmd 
    INNER JOIN Allocations  a WITH (NOLOCK) ON tmd.ixDayInWeek = a.iDay AND tmd.ixYearWeek = a.WeekNumber
    INNER JOIN ScheduledPeople sp WITH (NOLOCK) ON sp.ScheduledPersonID = a.SchedulingPersonID
    INNER JOIN StaffDetails sd WITH (NOLOCK) ON sd.StaffID = sp.StaffDetailsID
    WHERE (tmd.ID = @timedimesionid) AND (a.SchedulingTeamId = @teamid)				
END
'
EXEC dbo.sp_executesql @strSQL

GO
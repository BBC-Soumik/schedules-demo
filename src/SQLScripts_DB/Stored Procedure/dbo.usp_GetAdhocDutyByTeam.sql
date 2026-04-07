USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_GetAdhocDutyByTeam]    Script Date: 18/08/2022 17:32:03 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE OR ALTER  PROCEDURE [dbo].[usp_GetAdhocDutyByTeam]
@schedulingTeamID INT,
@startDate VARCHAR(22),
@endDate VARCHAR(22)

AS
BEGIN
	SET NOCOUNT ON;
	SET DATEFORMAT YMD;

	SET @EndDate = CONVERT(DATETIME,@EndDate,101)  - 1
	
				SELECT ad.*, sp.DisplayName, sp.ScheduledPersonID, spl.IsHomeTeam, FORMAT(ad.StartDate,'yyyy-MM-dd') as DutyDate  
				from adhoc_duty ad
				INNER join ScheduledPeople sp on sp.ScheduledPersonID = ad.StaffID
				INNER join ScheduledPersonTeam_LINK spl on spl.ScheduledPersonID = sp.ScheduledPersonID 
				                                       and ad.SchedulingTeamID = spl.TeamID
				where ad.SchedulingTeamID=@schedulingTeamID  
				  AND ad.StartDate <= Convert(datetime, @endDate , 101) 
				  AND ad.EndDate >=  Convert(datetime, @startDate, 101)  
				  AND spl.scheduledType=1 
				  AND SPL.StartDate <= Convert(datetime, @endDate , 101) 
				  AND SPL.EndDate >=  Convert(datetime, @startDate, 101)
   
END

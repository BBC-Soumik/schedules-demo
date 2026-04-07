USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_get_WTDBreachTypes]    Script Date: 18/08/2022 21:11:11 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE OR ALTER      PROCEDURE [dbo].[usp_get_WTDBreachTypes]
@dutyID  INT,
@wiadOption INT

AS
BEGIN
  SET NOCOUNT ON;

 IF(@wiadOption=1)
      BEGIN
			SELECT DISTINCT
			dutyname + ' ('
			+ Cast(Cast(Cast((Isnull(AL.duration, 0)-Isnull(al.dutyBreakTime, 0)) AS FLOAT)/
			Cast(3600 AS FLOAT) AS DECIMAL(5, 2)) AS VARCHAR)
			+ ' Hours)'                                                            AS
			Dutyname,
			(SELECT schedulingTeamName
			 FROM   Schedulingteams
			 WHERE  schedulingTeamId = Isnull(AL.DutyTeamID, AL.SchedulingTeamId)) AS
			TeamName,
			WT."Rule"                                                              AS
			BreachType
			FROM   Allocations AL
				   INNER JOIN Working_time_directive WTD
						   ON AL.SchedulingPersonID = WTD.SchedulingPersonID
				   INNER JOIN Wtd_types WT
						   ON WTD.BreachType = WT.ID
			WHERE  AL.ID = @dutyID
				   AND AL.DutyDate BETWEEN WTD.StartDate AND WTD.EndDate
				   AND WTD.IsApproved < 2 
	END
ELSE

       BEGIN
			SELECT DISTINCT
					dutyname + ' ('
					+ Cast(Cast(Cast((Isnull(AL.duration, 0)-Isnull(al.dutyBreakTime, 0)) AS FLOAT)/
					Cast(3600 AS FLOAT) AS DECIMAL(5, 2)) AS VARCHAR)
					+ ' Hours)'                                                            AS
					Dutyname,
					(SELECT schedulingTeamName
					 FROM   Schedulingteams
					 WHERE  schedulingTeamId = Isnull(AL.DutyTeamID, AL.SchedulingTeamId)) AS
					TeamName
			FROM   Allocations AL
			WHERE  AL.ID = @dutyID 
	   END

  END 
USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[GetDailyRequestsBasic]    Script Date: 14/06/2022 13:20:33 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE OR ALTER PROCEDURE [dbo].[usp_GetDailyRequestsBasic]
	-- Add the parameters for the stored procedure here
	@strStartDate varchar(50), @intTeamID int
AS
BEGIN
	-- SET NOCOUNT ON added to prevent extra result sets from
	SET NOCOUNT ON;
	Declare @strQuery VARCHAR(MAX);
	Declare @endDate varchar(30) ='9999-01-01';

	SELECT ScheduledPeople.ScheduledPersonID as StaffNumber, RequestTypes.description
  FROM Requests (NOLOCK)
  INNER JOIN ScheduledPeople (NOLOCK) ON Requests.ScheduledPersonID = ScheduledPeople.ScheduledPersonID 
  INNER JOIN RequestTypes (NOLOCK) ON Requests.RequestType = RequestTypes.ID
  LEFT JOIN ScheduledPersonTeam_LINK (NOLOCK) on ScheduledPersonTeam_LINK.ScheduledPersonID =ScheduledPeople.ScheduledPersonID AND
 convert(datetime, ScheduledPersonTeam_LINK.StartDate, 110) >= convert(datetime, convert(varchar,GETDATE(),110), 110) or
								  isnull(convert(datetime,ScheduledPersonTeam_LINK.EndDate,110),'9999-01-01') >= convert(datetime,convert(varchar(30),getdate(),110),110)
								  and convert(datetime,ScheduledPersonTeam_LINK.StartDate,110) <= convert(datetime,convert(varchar(30),getdate(),110),110)
  WHERE (Requests.dDate = CONVERT(DATETIME, @strStartDate, 102)) 
  AND (Requests.Deleted = 0) AND (ScheduledPersonTeam_LINK.TeamID = @intTeamID);
 
END
 
USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_get_ScheduledpersonOldDateAdditionalTeam]    Script Date: 08/11/2022 23:14:04 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE or ALTER  PROCEDURE [dbo].[usp_get_ScheduledpersonOldDateAdditionalTeam]

@teamid  INT,

@schedulepersonid  INT

AS
BEGIN


SET NOCOUNT ON;
select IsHomeTeam,StartDate,EndDate,IsActive,scheduledType,ScheduledPersonID,TeamID 
from ScheduledPersonTeam_LINK (NOLOCK)
            where TeamID =@teamid and
           ScheduledPersonID=@schedulepersonid and 
           EndDate < cast(getdate() AS DATE)
           and IsHomeTeam = 0 and IsActive = 1 and scheduledType = 1;

END


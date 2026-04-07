USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_Get_WhoISInDetails]    Script Date: 16/05/2024 19:57:06 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE OR ALTER    PROCEDURE  [dbo].[usp_Get_WhoISInDetails]
AS   
BEGIN  
  
SET NOCOUNT ON  
  
 SELECT Distinct  
  ScheduledPersonID,  
  schedulingTeamId,  
  schedulingTeamName,  
  DisplayLastName,   
  DisplayFirstName,   
  StartTime,  
  EndTime,  
  DutyName,  
  PreviousDayDuty,
  LeaveStartTime,
  LeaveEndTime
  FROM (  
   SELECT ISNULL(AST.schedulingTeamName, st.schedulingTeamName) AS schedulingTeamName,  
    sp.DisplayLastName,   
    sp.DisplayFirstName,   
    al.StartTime,  
    al.EndTime,  
    al.DutyName,  
    pal.DutyName PreviousDayDuty,  
    sp.ScheduledPersonID,  
    ISNULL(AST.schedulingTeamId, st.schedulingTeamId) AS schedulingTeamId,  
    rank() over (partition by al.SchedulingPersonID,al.dutydate order by al.ishometeam desc) AS rankcol,
	al.LeaveStartTime,
	al.LeaveEndTime
     FROM Allocations AL  
    INNER JOIN TimeDimension TD on TD.ixYearWeek = al.WeekNumber and td.ixDayInWeek = al.iDay  
    inner join ScheduledPeople SP on sp.ScheduledPersonID = al.SchedulingPersonID  
    inner join schedulingTeams st on st.schedulingTeamId = al.SchedulingTeamId  
     left join schedulingTeams AST on ast.schedulingTeamId = al.DutyTeamID  
    INNER JOIN ( select distinct TeamID   
       from ScheduledPersonTeam_LINK  
      where isWhosIn = 1  
        and getdate() between StartDate and isnull(EndDate , getdate() )  
       --and scheduledType = 1  
        ) SL on sl.TeamID = al.SchedulingTeamId  
    LEFT JOIN (  SELECT AL.DutyName,  
         AL.SchedulingPersonID,  
         AL.SchedulingTeamId,  
         rank() over (partition by al.SchedulingPersonID,al.dutydate order by al.ishometeam desc) AS PALRankcol  
       FROM Allocations AL  
      INNER JOIN TimeDimension TD on TD.ixYearWeek = al.WeekNumber and td.ixDayInWeek = al.iDay  
      INNER JOIN ( select distinct TeamID   
          from ScheduledPersonTeam_LINK  
         where isWhosIn = 1  
          and dateadd(day, -1 ,cast(getdate() as date) ) between StartDate and isnull(EndDate , getdate() )
          --and scheduledType = 1  
          ) SL on sl.TeamID = al.SchedulingTeamId  
      WHERE td.dDateTime =  dateadd(day, -1 ,cast(getdate() as date) )  
        and (    al.DutyName like '%Sick%'  
        or al.DutyName like '%Leave%'  
        or al.DutyName like '%Absent%' )  
     ) PAL on al.SchedulingPersonID = pal.SchedulingPersonID  
       and al.SchedulingTeamId = pal.SchedulingTeamId and PALRankcol = 1  
    WHERE td.dDateTime =  cast(getdate() as date)  
   and ( al.Duration <> 0 or     (     al.DutyName like '%Sick%'  
            or al.DutyName like '%Leave%'  
            or al.DutyName like '%Absent%'   
             )     
    )  
   ) FD where rankcol = 1  
   ORDER BY schedulingTeamName, StartTime, EndTime, DisplayFirstName  
    
END  
  
  
  
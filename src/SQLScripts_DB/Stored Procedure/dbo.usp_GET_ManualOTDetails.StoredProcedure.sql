USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_GET_ManualOTDetails]    Script Date: 25/04/2022 19:58:09 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE OR ALTER   PROCEDURE [dbo].[usp_GET_ManualOTDetails]
@intWeek INT,
@intDay INT,
@teamId INT,
@schedulingPersonId INT

AS
BEGIN
	-- SET NOCOUNT ON added to prevent extra result sets from
	-- interfering with SELECT statements.
	SET NOCOUNT ON;
		SELECT a.ActingGrade, a.ManualERR, a.AdhocDuty, a.MarkedOvertime, a.MarkedPTExtraDay, a.MarkedCompLeave, a.ManualOTAmount, a.MannualOThours, a.ManualOTExcBreaksAmount, gr.Grade, 
		st.schedulingTeamName as TeamName
		FROM Allocations AS a (NOLOCK)
		INNER JOIN schedulingTeams AS st ON a.schedulingTeamId = st.schedulingTeamId 
		LEFT OUTER JOIN Grades AS gr ON a.ActingGrade = gr.ID
		WHERE (a.WeekNumber = @intWeek) 
		AND (a.iDay = @intDay) 
		AND (a.SchedulingPersonID = @schedulingPersonId) 
		AND (a.schedulingTeamId = @teamId)
END
   
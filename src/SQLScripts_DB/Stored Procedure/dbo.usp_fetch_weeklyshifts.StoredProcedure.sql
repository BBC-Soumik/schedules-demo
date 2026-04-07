USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_fetch_weeklyshifts]    Script Date: 28/02/2023 19:27:01 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE OR ALTER  PROCEDURE [dbo].[usp_fetch_weeklyshifts]
@scheduledPersonId     INT,
@StartWeek             INT,
@EndWeek               INT,
@filterCond            VARCHAR(MAX),
@OrderbyCondition      VARCHAR(MAX)
	
AS
BEGIN

	SET NOCOUNT ON;

	DECLARE @TeamId               INT
	DECLARE @SQL1                 VARCHAR(MAX)
    DECLARE @FilterSQL            VARCHAR(MAX)
	DECLARE @VFilter              VARCHAR(MAX)	

    IF ( ISNULL(@OrderbyCondition,'') = '' )
	 BEGIN
	   SET @OrderbyCondition = ' ORDER BY SurName,WeekNumber, DOTW '
	 END
	ELSE
	 BEGIN
		SET @OrderbyCondition = replace( @OrderbyCondition, 'sp.DisplayName', 'DisplayName')
		SET @OrderbyCondition = replace( @OrderbyCondition, 'spl.SortCode', 'sortcode')
		SET @OrderbyCondition = replace( @OrderbyCondition, 'a.DutyName', 'DutyName')	
		SET @OrderbyCondition = replace( @OrderbyCondition, 'a.StartTime','StartTime')	
	 END

	 SELECT @TeamId=spl.teamid
	   FROM ScheduledPersonTeam_LINK (NOLOCK) as spl
	  INNER JOIN ScheduledPeople SP ON SP.ScheduledPersonID = SPL.ScheduledPersonID
	  INNER JOIN ( SELECT MIN(dDateTime) StartDate,
	                      MAX(dDateTime) EndDate 
	                 FROM TimeDimension TD
	                WHERE TD.ixYearWeek between @StartWeek AND @EndWeek) TD ON 1=1
	  INNER JOIN UserTeamRole_LINK UTL ON UTL.TeamID = SPL.TeamID AND UTL.UserID=SP.UserID
	  INNER JOIN REF_Roles RR ON RR.RoleID = UTL.RoleID
	  WHERE SP.ScheduledPersonID = @scheduledPersonId
	    AND spl.scheduledType = 0
		AND SPL.isDefault = 1
		AND td.EndDate >= ISNULL(spl.StartDate,td.EndDate) 
		AND td.StartDate <= ISNULL(spl.EndDate,td.StartDate)
		AND td.EndDate >= ISNULL(UTL.StartDate,td.EndDate) 
		AND td.StartDate <= ISNULL(UTL.EndDate,td.StartDate)
		AND RR.RoleName='Shift Leader'


	 
	 SELECT a.ID,
			a.WeekNumber,
		    sd.StaffID AS StaffID,
			sd.StaffNumber,
			CASE WHEN (sp.DisplayName IS NULL) THEN CASE WHEN (sd.PreferredForename IS NULL or sd.PreferredForename = '')
			THEN (sd.Forename + ' ' + sd.Surname) ELSE (sd.PreferredForename +' ' + sd.Surname) END
			ELSE sp.DisplayName END AS DisplayName,
			CASE WHEN SP.DisplayLastName IS NULL THEN sd.Surname ELSE SP.DisplayLastName END AS SurName,
			sd.NetLogin,
			spl.TeamID as StaffTeamID,
			sp.PersonalEmail as Email1,
			signin.active as active,
			signin.inBuilding as inBuilding,
			signin.starttime AS SignInStartTime,
			signin.endtime AS SignInEndTime,
			0 As IsTemplate,
			a.MasterDutyID,
			a.dutyProgramId, 
			CASE WHEN ISNULL(a.DutyTeamID,0) > 0 AND a.DutyTeamID <> a.SchedulingTeamId THEN '-'
			ELSE
				case when a.dutydate > getdate()+isnull(st.maskafter,999) 
						and isnull(st.masktype,2) = 0 
						and (a.starttime > 0 or a.endtime > 0 ) then ''
					when a.dutydate > getdate()+isnull(st.maskafter,999) 
						and isnull(st.masktype,2) = 0  
						and a.DutyName = 'U' then ''
					when a.dutydate > getdate()+isnull(st.maskafter,999) 
						and isnull(st.masktype,2) = 1 
						and (a.starttime > 0 or a.endtime > 0 ) then substring(a.DutyName,1,1)
					else a.DutyName end 								
			END    as DutyName,
			a.SchedulingPersonID,
			a.iDay as DOTW,
			CASE WHEN ISNULL(a.DutyTeamID,0) > 0 AND a.DutyTeamID <> a.SchedulingTeamId THEN NULL
			ELSE
				case when a.dutydate > getdate()+isnull(st.maskafter,999) 
						and (a.starttime > 0 or a.endtime > 0 ) 
						AND ISNULL(st.masktype,2) <> 2 
					then NULL
				ELSE a.Duration END 
				END AS Duration,
			CASE WHEN ISNULL(a.DutyTeamID,0) > 0 AND a.DutyTeamID <> a.SchedulingTeamId THEN NULL
			ELSE						   
			case when  a.dutydate > getdate()+isnull(st.maskafter,999) 
					AND ISNULL(st.masktype,2) <> 2 then NULL
				else a.StartTime end 
			END AS StartTime,
			CASE WHEN ISNULL(a.DutyTeamID,0) > 0 AND a.DutyTeamID <> a.SchedulingTeamId THEN NULL
			ELSE								   
			case when a.dutydate > getdate()+isnull(st.maskafter,999) 
					AND ISNULL(st.masktype,2) <> 2 then NULL
				else a.EndTime end 
			END as EndTime,	
			a.SchedulingTeamId,
			spl.IsHomeTeam,
			a.dutyColorId as dutyColorId,
			CASE WHEN (st.colourWeek = 1) THEN ISNULL(dc.ColourBackground, 'EFEFEF') 
					ELSE 'EFEFEF'  END AS BackColour,
			CASE WHEN (st.colourWeek = 1) THEN ISNULL(dc.ColourFont, '330066') 
					ELSE '330066'  END AS FontColour,
			spl.fontcolour as StaffTextColour,
			ISNULL(spl.BackgroundColour,'#cccccc') AS StaffBackColour,
			ISNULL(a.SortCode, spl.SortCode) AS SortCode,
			a.isEdited,
			a.isEditable,
			case when a.adhocduty = 1 then 0 else 1 end as display_priority,
			sct.costcode                                AS CostCode,
			cast(NULL as VARCHAR)                       AS LeaveType,
			a.MarkedOvertime                            AS MarkedOvertime,
			  case when ISNULL(a.dutycomments,'') = '' Then 0	else 1 END	AS DutyCommentsFlag,
			case when ISNULL(a.PersonComments,'') = '' THEN 0 else 1 END	AS PersonCommentsFlag,
			a.ManualOTAmount As ManualOTAmount
			INTO #TempAllocations
		FROM dbo.Allocations_publish as a (NOLOCK)
		INNER JOIN Timedimension TD (NOLOCK) on A.WeekNumber=TD.ixYearWeek and A.iDay = TD.ixDayInWeek					  
		INNER JOIN ScheduledPeople as sp (NOLOCK) on sp.ScheduledPersonID = a.SchedulingPersonID
		INNER JOIN ScheduledPersonTeam_LINK (NOLOCK) as spl on sp.ScheduledPersonID = spl.ScheduledPersonID AND spl.teamid = A.SchedulingTeamId
		INNER JOIN schedulingTeams AS ST (NOLOCK)  ON SPL.TeamId = ST.SchedulingTeamId
		LEFT JOIN StaffDetails AS sd (NOLOCK) on sd.StaffID = sp.StaffDetailsID
		LEFT JOIN StaffContract AS sct (nolock) ON sd.staffid = sct.staffid
				            AND A.dutydate BETWEEN ISNULL(sct.startdate,A.dutydate)
							AND ISNULL( sct.enddate,A.dutydate)
							AND ISNULL( SCT.isactive,1) = 1		
		LEFT JOIN Signin (NOLOCK) ON a.schedulingpersonid = signin.schedulingpersonid 
				AND a.WeekNumber = signin.iWeek AND a.iDay = signin.iDay
		INNER JOIN (select min(td.dDateTime) startdate 
					from TimeDimension td (NOLOCK) 
					where td.ixYearWeek = @StartWeek ) AS TD1 ON 1=1
		LEFT JOIN REF_MasterDutyColours AS dc (NOLOCK)  ON dc.MasterDutyColourID = a.dutyColorId
		WHERE SPL.teamid = @TeamId
	      AND SPL.scheduledType = 1
          AND TD.ixYearWeek between @StartWeek AND @EndWeek
	      AND ( a.StartTime > 0 OR a.EndTime > 0 )
		  AND td.dDateTime >= ISNULL(spl.StartDate,td.dDateTime) 
		  AND td.dDateTime <= ISNULL(spl.EndDate,td.dDateTime)
		  AND td1.startdate < getdate()+isnull(st.maskafter,999) 
		  AND ISNULL(st.masktype,2) <> 2 								   


      SET @SQL1 = ' SELECT AL.*
	     FROM #TempAllocations AL
		WHERE NOT EXISTS
		                 ( SELECT 1 
						     FROM #TempAllocations AL1
							INNER JOIN skills_programmes_staff_link AS spsl ON spsl.staff_id = AL1.StaffID
							INNER JOIN skills_duties AS skd ON skd.description = AL1.DutyName AND SKD.TeamID=AL1.SchedulingTeamId
							INNER JOIN skills_duties_programmes_link AS sdpl on skd.ID = sdpl.duties_id AND sdpl.programmes_id = spsl.programmes_id
							WHERE Al.ID =AL1.ID) '




		IF ( ISNULL(@filterCond,'') = '')
		  BEGIN

		   SET @SQL1 = @SQL1 +' '+@OrderbyCondition

		  END
		ELSE
		 BEGIN

			  SET @VFilter = replace( @filterCond, 'sp.DisplayName', 'DisplayName')
			  SET @VFilter = replace( @VFilter, 'spl.SortCode', 'sortcode')
			  SET @VFilter = replace( @VFilter, 'a.DutyName', 'DutyName')
			  SET @VFilter = replace( @VFilter, 'sct.CostCode','CostCode') 
			  SET @VFilter = replace( @VFilter, 'a.StartTime','StartTime')	
			  SET @VFilter = replace( @VFilter, 'a.dutyProgramId','dutyProgramId')
			  SET @VFilter = replace( @VFilter, 'spsl.programmes_id','staffProgId')  

			  SET @SQL1 = 'SELECT * FROM #TempAllocations where schedulingpersonid in ( SELECT schedulingpersonid FROM ( ' +@SQL1 +' ) FD WHERE 1 = 1 '+@VFilter+' ) '+@OrderbyCondition

		  END	  	  

         EXEC ( @SQL1 )	

END



USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_getAllocationsFreelancers]    Script Date: 08/01/2025 13:47:34 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
-- =============================================
-- Author:		HCL
-- Create date: 11-Apr,2022
-- Description:	
-- exec usp_getAllocationsFreelancers 202215, 0
-- =============================================
CREATE OR ALTER     PROCEDURE [dbo].[usp_getAllocationsFreelancers] 
	@intStartWeekNumber INT =  0,
	@intTeamId INT,
	@UserID INT,
	@AreaID  INT=NULL,
	@StartDate DATE = NULL,
	@EndDate DATE = NULL
AS
BEGIN
	
	SET NOCOUNT ON;
    SET DATEFORMAT YMD;
	
	IF(@intTeamId = 0 AND @AreaID IS NULL)
	  BEGIN

		SELECT SD.Staffid,
				SP.Displayname               AS FullName,
				ST.Schedulingteamid          AS StaffDepartmentID,
				SD.Staffnumber,
				SD.Netlogin,
				SL.Sortcode,
				AL.Dutybreaktime,
				AL.Weeknumber,
				AL.Iday,
				AL.Id                            AS DutyID,
				AL.Departmentid                  AS AllocationDepartmentID,
				STF.Schedulingteamname        AS AllocationDepartmentName,
				1                                         AS iscopy,
				AL.Isedited,
				AL.Dutyname,
				AL.Starttime,
				AL.Endtime,
				AL.Duration-isnull(al.dutyBreakTime,0) Duration ,
				Cast(AL.Backcolour AS NVARCHAR)  AS AllocBackColour,
				Cast(AL.Fontcolour AS NVARCHAR)  AS AllocFontColour,
				AL.Dutycomments,
				al.PersonComments,
				SL.Fontcolour       AS StaffTextColour,
				SL.Backgroundcolour AS StaffColour,
			    SP.ScheduledPersonID,
				AL.DutyDate
		FROM   Allocations AL
		INNER JOIN Scheduledpeople SP ON AL.Schedulingpersonid = SP.Scheduledpersonid
		LEFT OUTER JOIN Staffdetails sd ON SP.Staffdetailsid = SD.Staffid
		INNER JOIN Scheduledpersonteam_link sl ON SL.Scheduledpersonid = SP.Scheduledpersonid AND SL.Ishometeam = 1
		INNER JOIN Schedulingteams st ON SL.Teamid = ST.Schedulingteamid 
		INNER JOIN schedulingTeams STF on AL.SchedulingTeamId = STF.schedulingTeamId 
		INNER JOIN UserTeamRole_LINK UL on UL.TeamID = STF.schedulingTeamId
		INNER JOIN REF_Roles RR on UL.RoleID = RR.RoleID
		WHERE    AL.Duration <> 0
				AND AL.Dutydate BETWEEN SL.Startdate AND SL.Enddate
				--AND getdate() BETWEEN UL.Startdate AND UL.Enddate
				AND AL.Weeknumber = @intStartWeekNumber
				AND SL.Scheduledtype = 1
				AND ( ISNULL(al.DutyTeamID,0) = 0 OR al.DutyTeamID = al.SchedulingTeamId )
				AND st.Schedulingteamname = 'Freelancers'
				AND RR.RoleName in ('Advanced Reports','Basic Reports')
				AND UL.UserID = @UserID
		ORDER  BY   sp.DisplayLastname,
		            Dutyname,
					AL.Weeknumber,
					AL.Iday
	 END
	ELSE IF(@intTeamId = 0 AND @AreaID IS NOT NULL)
	  BEGIN

		SELECT SD.Staffid,
				SP.Displayname               AS FullName,
				ST.Schedulingteamid          AS StaffDepartmentID,
				SD.Staffnumber,
				SD.Netlogin,
				SL.Sortcode,
				AL.Dutybreaktime,
				AL.Weeknumber,
				AL.Iday,
				AL.Id                            AS DutyID,
				AL.Departmentid                  AS AllocationDepartmentID,
				STF.Schedulingteamname        AS AllocationDepartmentName,
				1                                         AS iscopy,
				AL.Isedited,
				AL.Dutyname,
				AL.Starttime,
				AL.Endtime,
				AL.Duration-isnull(al.dutyBreakTime,0) Duration ,
				Cast(AL.Backcolour AS NVARCHAR)  AS AllocBackColour,
				Cast(AL.Fontcolour AS NVARCHAR)  AS AllocFontColour,
				AL.Dutycomments,
				al.PersonComments,
				SL.Fontcolour       AS StaffTextColour,
				SL.Backgroundcolour AS StaffColour,
			    SP.ScheduledPersonID,
				AL.DutyDate,
				DV.DivisionName,
				ec.EstablishCode CostCode,
				1 as IsAreaUnderUser,
				sp.DisplayLastName
		INTO #TempFreelancers
		FROM   Allocations AL
		INNER JOIN Scheduledpeople SP ON AL.Schedulingpersonid = SP.Scheduledpersonid
		INNER JOIN TimeDimension TD on td.ixYearWeek = al.WeekNumber and td.ixDayInWeek = al.iDay
		LEFT OUTER JOIN Staffdetails sd ON SP.Staffdetailsid = SD.Staffid
		INNER JOIN Scheduledpersonteam_link sl ON SL.Scheduledpersonid = SP.Scheduledpersonid AND SL.Ishometeam = 1
		INNER JOIN Schedulingteams st ON SL.Teamid = ST.Schedulingteamid 
		INNER JOIN schedulingTeams STF on AL.SchedulingTeamId = STF.schedulingTeamId 
		INNER JOIN schedulingTeamDivision_Link sdl on sdl.schedulingTeamId = STF.schedulingTeamId
		INNER JOIN Divisions DV on DV.DivisionID = SDL.divisionId
		left join EstablishCode EC on ec.EstablishCodeId = stf.establishCodeID
		WHERE    AL.Duration <> 0
			AND AL.Dutydate BETWEEN SL.Startdate AND SL.Enddate
			AND td.dDateTime between @StartDate and @EndDate
			AND SL.Scheduledtype = 1
			AND ( ISNULL(al.DutyTeamID,0) = 0 OR al.DutyTeamID = al.SchedulingTeamId )
			AND st.Schedulingteamname = 'Freelancers'
			AND exists   (
									select da.DivisionId
										from DivisonalAdmin da
										INNER join REF_Roles rr on rr.RoleID = da.RoleID
										INNER join Users us on us.UserID = da.UserId
										where us.UserID = @UserID
										and rr.RoleName = 'Area Reports'
										and da.DivisionID = case when @AreaID = 0 then da.DivisionID else @AreaID end
										and sdl.divisionId = da.DivisionId
										union
									select dv.DivisionID
										from UserSystemRole_Link usl 
										inner join REF_Roles RR on rr.RoleID = usl.RoleId 
										inner join users sus on sus.UserID = usl.UserId
										inner join Divisions dv on 1 =1 
										where rr.RoleName = 'System Admin'
										and sus.UserID = @UserID
										and dv.DivisionID = case when @AreaID = 0 then dv.DivisionID else @AreaID end
										and sdl.divisionId = dv.DivisionID
									)  


        INSERT INTO #TempFreelancers
		SELECT SD.Staffid,
				SP.Displayname               AS FullName,
				ST.Schedulingteamid          AS StaffDepartmentID,
				SD.Staffnumber,
				SD.Netlogin,
				SL.Sortcode,
				AL.Dutybreaktime,
				AL.Weeknumber,
				AL.Iday,
				AL.Id                            AS DutyID,
				AL.Departmentid                  AS AllocationDepartmentID,
				STF.Schedulingteamname        AS AllocationDepartmentName,
				1                                         AS iscopy,
				AL.Isedited,
				AL.Dutyname,
				AL.Starttime,
				AL.Endtime,
				AL.Duration-isnull(al.dutyBreakTime,0) Duration ,
				Cast(AL.Backcolour AS NVARCHAR)  AS AllocBackColour,
				Cast(AL.Fontcolour AS NVARCHAR)  AS AllocFontColour,
				AL.Dutycomments,
				al.PersonComments,
				SL.Fontcolour       AS StaffTextColour,
				SL.Backgroundcolour AS StaffColour,
			    SP.ScheduledPersonID,
				AL.DutyDate,
				DV.DivisionName,
				ec.EstablishCode CostCode,
				0 as IsAreaUnderUser,
				sp.DisplayLastName
		FROM   Allocations AL
		INNER JOIN Scheduledpeople SP ON AL.Schedulingpersonid = SP.Scheduledpersonid
		INNER JOIN TimeDimension TD on td.ixYearWeek = al.WeekNumber and td.ixDayInWeek = al.iDay
		LEFT OUTER JOIN Staffdetails sd ON SP.Staffdetailsid = SD.Staffid
		INNER JOIN Scheduledpersonteam_link sl ON SL.Scheduledpersonid = SP.Scheduledpersonid AND SL.Ishometeam = 1
		INNER JOIN Schedulingteams st ON SL.Teamid = ST.Schedulingteamid 
		INNER JOIN schedulingTeams STF on AL.SchedulingTeamId = STF.schedulingTeamId 
		INNER JOIN schedulingTeamDivision_Link sdl on sdl.schedulingTeamId = STF.schedulingTeamId
		INNER JOIN Divisions DV on DV.DivisionID = SDL.divisionId
		left join EstablishCode EC on ec.EstablishCodeId = stf.establishCodeID
		WHERE   AL.Duration <> 0
			AND AL.Dutydate BETWEEN SL.Startdate AND SL.Enddate
			AND td.dDateTime between @StartDate and @EndDate
			AND SL.Scheduledtype = 1
			AND ( ISNULL(al.DutyTeamID,0) = 0 OR al.DutyTeamID = al.SchedulingTeamId )
			AND st.Schedulingteamname = 'Freelancers'
			and exists ( select 1 from #TempFreelancers TSP where TSP.ScheduledPersonID = AL.SchedulingPersonID)
			AND not exists (select 1 from #TempFreelancers TF where TF.DutyID = AL.ID)

		 SELECT Staffid,
				FullName,
				StaffDepartmentID,
				Staffnumber,
				Netlogin,
				Sortcode,
				Dutybreaktime,
				Weeknumber,
				Iday,
				DutyID,
				AllocationDepartmentID,
				AllocationDepartmentName,
				iscopy,
				Isedited,
				Dutyname,
				Starttime,
				Endtime,
				Duration ,
				AllocBackColour,
				AllocFontColour,
				Dutycomments,
				PersonComments,
				StaffTextColour,
				StaffColour,
			    ScheduledPersonID,
				DutyDate,
				DivisionName,
				CostCode,
				IsAreaUnderUser
		  FROM #TempFreelancers
		ORDER  BY   DisplayLastname,
		            Dutyname,
					Weeknumber,
					Iday
	 END
	ELSE	 
	 BEGIN
		SELECT SD.Staffid,
			   SP.Displayname               AS FullName,
			   ST.Schedulingteamid          AS StaffDepartmentID,
			   SD.Staffnumber,
			   SD.Netlogin,
			   SL.Sortcode,
			   AL.Dutybreaktime,
			   AL.Weeknumber,
			   AL.Iday,
			   AL.Id                            AS DutyID,
			   AL.Departmentid                  AS AllocationDepartmentID,
			   STF.Schedulingteamname        AS AllocationDepartmentName,
			   1                                         AS iscopy,
			   AL.Isedited,
			   AL.Dutyname,
			   AL.Starttime,
			   AL.Endtime,
			   AL.Duration-isnull(al.dutyBreakTime,0) Duration ,
				Cast(AL.Backcolour AS NVARCHAR)  AS AllocBackColour,
				Cast(AL.Fontcolour AS NVARCHAR)  AS AllocFontColour,
			   AL.Dutycomments,
 		 	   al.PersonComments,
			   SL.Fontcolour       AS StaffTextColour,
			   SL.Backgroundcolour AS StaffColour,
			   SP.ScheduledPersonID,
			   AL.DutyDate
		FROM   Allocations al
		INNER JOIN Scheduledpeople sp ON AL.Schedulingpersonid = SP.Scheduledpersonid
		LEFT OUTER JOIN Staffdetails sd ON SP.Staffdetailsid = SD.Staffid
		INNER JOIN Scheduledpersonteam_link sl ON SL.Scheduledpersonid = SP.Scheduledpersonid AND SL.Ishometeam = 1
		INNER JOIN Schedulingteams st ON SL.Teamid = ST.Schedulingteamid AND Schedulingteamname = 'Freelancers'
		INNER JOIN schedulingTeams STF on AL.SchedulingTeamId = STF.schedulingTeamId 
		WHERE  ( AL.Weeknumber = @intStartWeekNumber )
			   AND AL.Duration <> 0
			   AND AL.Dutydate BETWEEN Isnull(
				   SL.Startdate,
												AL.Dutydate) AND Isnull(
													SL.Enddate,
													AL.Dutydate)
			   AND SL.Scheduledtype = 1
			   AND AL.Schedulingteamid = @intTeamId
			   AND ( ISNULL(al.DutyTeamID,0) = 0 OR al.DutyTeamID = al.SchedulingTeamId )
		ORDER  BY   sp.DisplayLastname,
		            Dutyname,
					AL.Weeknumber,
					AL.Iday
	END


END
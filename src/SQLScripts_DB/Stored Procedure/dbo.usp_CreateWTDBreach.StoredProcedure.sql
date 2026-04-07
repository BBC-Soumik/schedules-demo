USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_CreateWTDBreach]    Script Date: 12/08/2025 18:55:44 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO

CREATE OR ALTER           PROCEDURE  [dbo].[usp_CreateWTDBreach]
@pStartDate                VARCHAR(22),
@pEndDate                  VARCHAR(22),
@pteamId			       INT	  ,
@pNetLogin                 VARCHAR(30),
@pSchedulingPersonID       INT = NULL

as
BEGIN

    SET NOCOUNT ON

    SET DATEFORMAT YMD

	DECLARE @vWeekNumber               INT = 0
	DECLARE @vStartWeek                INT = 0
	DECLARE @vEndWeek                  INT = 0
	DECLARE @vminwtdweek               DATE
	DECLARE @vmaxwtdweek               DATE
	DECLARE @vname                     VARCHAR(100)
	DECLARE @StartDate                 DATE
	DECLARE @EndDate                   DATE	
 	DECLARE @WTD_DutyName              NVARCHAR(100)
 	DECLARE @WTD_DutyDate              DATE
	DECLARE @LeaveDutyStartDate        DATE
	DECLARE @LeaveDutyEndDate          DATE
	DECLARE @HDate                     VARCHAR(100)
	DECLARE @schedulingpersonid        INT
	DECLARE @LeaveChkStartdate         DATE
	DECLARE @LeaveChkEnddate           DATE
	DECLARE  @workTimeDirectiveOptOut  TINYINT 
    DECLARE @checkOverSixDaysWorked    TINYINT ;
	
    BEGIN TRY    

	    SET @StartDate = CONVERT(DATETIME,@pStartDate,101)
		SET @EndDate   = CONVERT(DATETIME,@pEndDate,101)
	    SET @HDate = FORMAT(Getdate(),'HH:mm') + ' On ' + FORMAT(Getdate(),'dd/MM/yyyy')
		
		DECLARE @TempAllocationsWTD TABLE ( schedulingpersonid INT,
											weeknumber INT,
											duration INT,
											starttime INT,
											endtime INT,
											dutydate DATE,
											iDay INT,
											DutyName NVARCHAR(100))	

		DECLARE @AllocationBreachData TABLE ( SchedulingTeamId INT,
											  SchedulingPersonID INT, 
											  breachtype INT,
											  startdate DATE,
											  enddate DATE, 
											  BreachedBy VARCHAR(100),
											  BreachedDate DATETIME,
											  IsApproved INT,
											  History VARCHAR(250))		

        DECLARE @AllocationBreachDataTemp TABLE ( SchedulingPersonID INT,
                                                  WeekNumber INT,
												  StartDate DATE,
												  EndDate DATE,
												  WeekTotal FLOAT)	
												  
		DECLARE @AllocationBreachDataTP TABLE ( SchedulingTeamId INT,
        									  SchedulingPersonID INT, 
											  breachtype INT,
											  startdate DATE,
											  enddate DATE, 
											  BreachedBy VARCHAR(100),
											  BreachedDate DATETIME,
											  IsApproved INT,
											  History VARCHAR(250))	
											  
      SELECT  @vname =  CASE WHEN (sp.DisplayName IS NULL) 
	                         THEN CASE WHEN (sd.PreferredForename IS NULL or sd.PreferredForename = '')
                                       THEN (sd.Forename + ' ' + sd.Surname) 
									   ELSE (sd.PreferredForename + ' ' + sd.Surname)    END
                             ELSE sp.DisplayName END 
	    FROM StaffDetails sd (nolock)
		LEFT JOIN ScheduledPeople sp (nolock) on sp.StaffDetailsID = sd.StaffID
	   WHERE sd.NetLogin=@pNetLogin

         INSERT INTO @TempAllocationsWTD  ( schedulingpersonid,
											weeknumber,
											duration,
											starttime,
											endtime,
											dutydate,
											iDay,
											DutyName)			
		 SELECT Al.schedulingpersonid,
				AL.weeknumber,
				AL.duration,
				AL.starttime,
				AL.endtime,
				AL.dutydate,
				AL.iDay,
				AL.DutyName
		   FROM Allocations AL
		   INNER JOIN TimeDimension TD ON AL.WeekNumber = TD.ixYearWeek and AL.iDay = TD.ixDayInWeek
		  WHERE AL.SchedulingTeamId = @pteamId
			AND AL.schedulingpersonid <> 0
			AND TD.dDateTime between DATEADD (DAY, -21, @StartDate) AND DATEADD(DAY,21,@EndDate)
			AND AL.SchedulingPersonID = ISNULL(@pSchedulingPersonID,AL.SchedulingPersonID)

	   SELECT @workTimeDirectiveOptOut=workTimeDirectiveOptOut ,
			  @checkOverSixDaysWorked=checkOverSixDaysWorked
         FROM schedulingTeams  AS ST WITH(NOLOCK)
         WHERE ST.schedulingTeamId=@pteamId 
		 
           SELECT @LeaveChkStartdate = MAX(Dutydate)
		    FROM
		   ( SELECT TD.dDateTime as Dutydate, TWTD.DutyName as DutyName
		       FROM TimeDimension TD
			   LEFT JOIN @TempAllocationsWTD TWTD ON TWTD.dutydate = TD.dDateTime
			  WHERE TD.dDateTime between DATEADD (DAY, -21, @StartDate) and @StartDate
			 ) FD WHERE DutyName IS NULL

           SELECT @LeaveChkEnddate = MIN(Dutydate)
		    FROM
		   ( SELECT TD.dDateTime as Dutydate, TWTD.DutyName as DutyName
		       FROM TimeDimension TD
			   LEFT JOIN @TempAllocationsWTD TWTD ON TWTD.dutydate = TD.dDateTime
			  WHERE TD.dDateTime between @EndDate and DATEADD(DAY,21,@EndDate)
			 ) FD WHERE DutyName IS NULL
			
		     
		   SET @LeaveChkStartdate = CASE WHEN @LeaveChkStartdate IS NULL 
		                                 THEN DATEADD (DAY,-21,@StartDate)
										 ELSE DATEADD (DAY,1,@LeaveChkStartdate) END

		   SET @LeaveChkEnddate = CASE WHEN @LeaveChkEnddate IS NULL 
		                               THEN DATEADD(DAY,21,@EndDate)
									   ELSE DATEADD (DAY,-1,@LeaveChkEnddate) END

									   

            INSERT INTO @AllocationBreachData( SchedulingTeamId,
											   SchedulingPersonID, 
											   breachtype,
											   startdate,
											   enddate, 
											   BreachedBy,
											   BreachedDate,
											   IsApproved,
											   History)			
			SELECT @pteamId as SchedulingTeamId,
				   fd.SchedulingPersonID as SchedulingPersonID, 
				   4 as breachtype,
				   fd.startdate as startdate,
				   fd.enddate as enddate, 
				   @vname as BreachedBy, 
				   getdate() as BreachedDate,
				   CASE WHEN @workTimeDirectiveOptOut =1 THEN 1  WHEN
                          @checkOverSixDaysWorked=1 THEN 0 WHEN  
						  @checkOverSixDaysWorked =0 THEN 1
						  ELSE 0 END as IsApproved, 
				   'WTD Type 4 Breached By '+@vname+' '
				                   + CONVERT(VARCHAR, FORMAT(Getdate(),'HH:mm'), 108)
								   + ' On ' + CONVERT(VARCHAR, Getdate(), 103) as History	
			  FROM (
				  SELECT ST.SchedulingPersonID, 
						 st.DutyDate as startdate,
						 DATEADD(DAY,6,st.DutyDate) AS EndDate,
						 (SELECT count(1) 
							FROM @TempAllocationsWTD ET
						   WHERE ET.SchedulingPersonID = ST.SchedulingPersonID
							 AND et.DutyDate between st.DutyDate and DATEADD(DAY,6,st.DutyDate )
							 AND upper(ET.Dutyname) not in ('U-SICK','-SICK','ABSENT','U','OFF LEAVE')
							 AND ISNULL(ET.Duration,0) > 0
						  ) dutycount
					FROM @TempAllocationsWTD ST
				   WHERE upper(ST.Dutyname) not in ('U-SICK','-SICK','ABSENT','U','OFF LEAVE')
				    AND ISNULL(ST.Duration,0) > 0
					AND ST.DutyDate between DATEADD(DAY,-6, @StartDate ) and DATEADD(DAY,6, @EndDate ) 
				  ) FD where DutyCount > 6	  
		  
            INSERT INTO @AllocationBreachData( SchedulingTeamId,
											   SchedulingPersonID, 
											   breachtype,
											   startdate,
											   enddate, 
											   BreachedBy,
											   BreachedDate,
											   IsApproved,
											   History)	
			 SELECT @pteamId as SchedulingTeamId,
				   fd.SchedulingPersonID as SchedulingPersonID, 
				   1 as breachtype,
				   cast(fd.startdate as date) as startdate,
				   cast(fd.enddate as date) as enddate, 
				   @vname as BreachedBy,
				   getdate() as BreachedDate,
				   Case when @workTimeDirectiveOptOut =1 then 1 else 0 END as IsApproved,
				   'WTD Type 1 Breached By '+@vname+' '
				                   + CONVERT(VARCHAR, Getdate(), 108)
								   + ' On ' + CONVERT(VARCHAR, Getdate(), 103) as History		   
			from (
			select TD.SchedulingPersonID,
				   TD.DutyDate   as StartDate,
				   DATEADD(DAY,1,TD.DutyDate) as EndDate, 
				   ( SELECT top 1 ( case when TD.EndTime <= ET.StartTime 
		                            AND TD.EndTime < TD.StartTime then ET.StartTime - TD.EndTime
								   when TD.EndTime > ET.StartTime then (86400-TD.EndTime ) + ET.StartTime end ) as duration
					   FROM @TempAllocationsWTD ET
					  WHERE ET.SchedulingPersonID = TD.SchedulingPersonID
						AND et.DutyDate = DATEADD(DAY,1,TD.DutyDate)
						AND NOT (ET.starttime=0 and ET.endtime=0)
						AND upper(ET.Dutyname) not in ('U-SICK','SICK','-SICK','LEAVE','ABSENT','U','OFF LEAVE')
				   ) AS Duration
			  from @TempAllocationsWTD  TD
			  WHERE TD.DutyDate BETWEEN DATEADD(DAY,-1, @StartDate ) AND DATEADD(DAY,1, @EndDate )
			    AND NOT (TD.starttime=0 AND TD.endtime=0)
				AND upper(TD.Dutyname) NOT IN ('U-SICK','SICK','-SICK','LEAVE','ABSENT','U','OFF LEAVE')
					) FD where CAST(isnull(Duration,40000) AS FLOAT) / CAST(3600 AS FLOAT) < 11 

	BEGIN

       DECLARE CUR_WTD CURSOR FOR 
        SELECT DutyName, DutyDate, schedulingpersonid
		  FROM @TempAllocationsWTD
		 WHERE DutyName IN ('LEAVE','-')--,'OFF LEAVE') 
		   AND dutydate BETWEEN @LeaveChkStartdate and @LeaveChkEnddate
		 ORDER BY dutydate
     OPEN CUR_WTD
	 

     FETCH NEXT FROM CUR_WTD INTO @WTD_DutyName, @WTD_DutyDate, @schedulingpersonid

      WHILE @@FETCH_STATUS = 0
	  
	   BEGIN
	    IF ( UPPER(@WTD_DutyName) IN ('LEAVE','-'))--,'OFF LEAVE')  )
		 BEGIN
		   
		    SELECT @LeaveDutyEndDate = MIN(DutyDate) 
			  FROM @TempAllocationsWTD  
			 WHERE schedulingpersonid = @schedulingpersonid
			   AND DutyDate > @WTD_DutyDate
			   AND DutyDate < @LeaveChkEnddate
			   AND UPPER(DutyName) NOT IN ('LEAVE','-')--,'OFF LEAVE') 

		    SELECT @LeaveDutyStartDate = MAX(DutyDate) 
			  FROM @TempAllocationsWTD  
			 WHERE schedulingpersonid = @schedulingpersonid
			   AND DutyDate <  @WTD_DutyDate
			   AND DutyDate >  @LeaveChkStartdate
			   AND UPPER(DutyName) NOT IN ('LEAVE','-')--,'OFF LEAVE') 

            IF ( @LeaveDutyEndDate IS NOT NULL AND @LeaveDutyStartDate IS NOT NULL)
			 BEGIN
				 INSERT INTO @AllocationBreachDataTP  ( SchedulingTeamId,
													  SchedulingPersonID, 
													  breachtype,
													  startdate,
													  enddate, 
													  BreachedBy,
													  BreachedDate,
													  IsApproved,
													  History)
				 SELECT @pteamId as SchedulingTeamId,
					   fd.SchedulingPersonID as SchedulingPersonID, 
					   1 as breachtype,
					   cast(fd.startdate as date) as startdate,
					   cast(fd.enddate as date) as enddate, 
					   @vname as BreachedBy,
					   getdate() as BreachedDate,
					   				   		   CASE WHEN @workTimeDirectiveOptOut =1 THEN 1 ELSE 0 END AS IsApproved,
					   'WTD Type 1 Breached By '+@vname+' at ' + @HDate as History
				FROM (
				SELECT TD.SchedulingPersonID,
					   TD.DutyDate         as StartDate,
					   @LeaveDutyEndDate   as EndDate, 			
					   ( SELECT ( CASE WHEN TD.EndTime <= ET.StartTime 
										AND TD.EndTime < TD.StartTime THEN ET.StartTime - TD.EndTime
									   WHEN TD.EndTime >= ET.StartTime 
										AND TD.EndTime < TD.StartTime 
										AND ET.StartTime < ET.endtime THEN TD.EndTime - ET.StartTime
									   WHEN TD.EndTime > ET.StartTime then (86400-TD.EndTime ) + ET.StartTime end ) as TurnaroundTime
						   FROM @TempAllocationsWTD ET
						  WHERE ET.SchedulingPersonID = TD.SchedulingPersonID
							AND et.DutyDate = @LeaveDutyEndDate
							AND NOT (ET.starttime=0 and ET.endtime=0)
							AND upper(ET.Dutyname) not in ('U-SICK','SICK','-SICK','LEAVE','ABSENT','U','OFF LEAVE')
					   ) AS TurnaroundTime,
					   0 AS AllocationID	   
				  from @TempAllocationsWTD  TD
				  WHERE schedulingpersonid = @schedulingpersonid
				    AND TD.DutyDate = @LeaveDutyStartDate 
					AND NOT (TD.starttime=0 and TD.endtime=0)
					AND upper(TD.Dutyname) not in ('U-SICK','SICK','-SICK','LEAVE','ABSENT','U','OFF LEAVE')
						) FD where CAST(isnull(TurnaroundTime,54000) AS FLOAT)/CAST(3600 AS FLOAT) < 11	
						
			 END
		 END
		 	SET @LeaveDutyStartDate = NULL
		    SET @LeaveDutyEndDate = NULL
			SET @WTD_DutyName = NULL
			SET @WTD_DutyDate = NULL
			SET @schedulingpersonid = NULL

		 	FETCH NEXT FROM CUR_WTD INTO @WTD_DutyName, @WTD_DutyDate, @schedulingpersonid
	  END
	    CLOSE CUR_WTD;

        DEALLOCATE CUR_WTD;  
	 END 
	INSERT INTO @AllocationBreachData  ( SchedulingTeamId,
										 SchedulingPersonID, 
										 breachtype,
										 startdate,
										 enddate, 
										 BreachedBy,
										 BreachedDate,
										 IsApproved,
										 History)
	SELECT DISTINCT SchedulingTeamId,
					SchedulingPersonID, 
					breachtype,
					startdate,
					enddate, 
					BreachedBy,
					BreachedDate,
				    CASE WHEN @workTimeDirectiveOptOut =1 THEN 1 ELSE 0 END AS  IsApproved,
					History
			   FROM @AllocationBreachDataTP
		    INSERT INTO @AllocationBreachDataTemp
			            ( SchedulingPersonID,
                          WeekNumber,
						  StartDate,
						  EndDate,
						  WeekTotal )			  
			SELECT AL.schedulingpersonid,
				   AL.weeknumber,
				   min(AL.dutydate) AS StartDate,
				   max(AL.dutydate) AS EndDate,
				   CAST(Sum(Isnull(duration, 0)) AS FLOAT)/ ( CAST ( 3600 AS FLOAT) )  weektotal
			FROM   dbo.allocations AL
				   INNER JOIN (SELECT Min (startweek) AS startweek,
									  Max(endweek)    endweek
							   FROM   (SELECT DISTINCT td.ixyearweek,
									 (SELECT TOP 1 * FROM
									  (SELECT DISTINCT TOP 16 td1.ixyearweek
									   FROM   timedimension TD1
									   WHERE  td1.ixyearweek < ( td.ixyearweek )
									   ORDER  BY TD1.ixyearweek DESC) td2 order by 1) AS
													   startweek,
									 (SELECT TOP 1 * FROM
									  (SELECT DISTINCT TOP 17 TD3.ixyearweek
									   FROM   timedimension TD3
									   WHERE  td3.ixyearweek >= ( td.ixyearweek )
									   ORDER  BY TD3.ixyearweek) td4
														ORDER  BY TD4.ixyearweek DESC)
													   AS endweek
									   FROM   timedimension TD
									   WHERE  ddatetime BETWEEN @startDate AND @EndDate ) td) td4
						   ON al.weeknumber BETWEEN td4.startweek AND td4.endweek
			 WHERE AL.schedulingteamid = @PTeamID
			   AND AL.schedulingpersonid <> 0
			   AND AL.SchedulingPersonID = ISNULL(@pSchedulingPersonID,AL.SchedulingPersonID)
			GROUP  BY AL.schedulingpersonid, AL.weeknumber	
			BEGIN

				DECLARE CUR_Breach CURSOR FOR 
				SELECT DISTINCT td.ixyearweek,
								(SELECT TOP 1 *
								 FROM   (SELECT DISTINCT TOP 17 td1.ixyearweek
										 FROM   timedimension TD1
										 WHERE  td1.ixyearweek <= ( td.ixyearweek )
										 ORDER  BY TD1.ixyearweek DESC) td2 order by 1) AS startweek,
								td.ixyearweek    AS endweek
				FROM   timedimension TD
				WHERE  ddatetime BETWEEN @startDate AND @EndDate 

				OPEN CUR_Breach

				FETCH NEXT FROM CUR_Breach INTO
				 @vWeekNumber,
				 @vStartWeek,
				 @vEndWeek
				
				WHILE @@FETCH_STATUS = 0
				  BEGIN
					
                    INSERT INTO @AllocationBreachData( SchedulingTeamId,
											   SchedulingPersonID, 
											   breachtype,
											   startdate,
											   enddate, 
											   BreachedBy,
											   BreachedDate,
											   IsApproved,
											   History)
					SELECT @pteamId as SchedulingTeamId,
						   fd.schedulingpersonid as SchedulingPersonID, 
						   3 as breachtype,
						   fd.StartDate as StartDate ,
						   fd.EndDate as EndDate, 
						   @vname as BreachedBy,
						   getdate() as BreachedDate,
						   CASE WHEN @workTimeDirectiveOptOut =1 THEN 1 ELSE 0 END AS  IsApproved,
						   'WTD Type 3 Breached By '+@vname+' '
				                   + CONVERT(VARCHAR, Getdate(), 108)
								   + ' On ' + CONVERT(VARCHAR, Getdate(), 103) as History	
					 FROM (
					SELECT schedulingpersonid,
						   min(StartDate) as StartDate,
						   max(EndDate) as EndDate,
						   Round(Sum(weektotal) / ( CAST( 17 AS FLOAT)), 0) AS weekavg
					  FROM @AllocationBreachDataTemp
					 WHERE weeknumber between @vStartWeek and @vEndWeek	
					 GROUP BY schedulingpersonid
					 ) FD where fd.weekavg > 48
					FETCH NEXT FROM CUR_Breach INTO 
					 @vWeekNumber,
					 @vStartWeek,
					 @vEndWeek
				  END
				  
				CLOSE CUR_Breach;

				DEALLOCATE CUR_Breach;  
				
			END	

			BEGIN

				DECLARE CUR_Breach CURSOR FOR 
				SELECT DISTINCT td.ixyearweek, td.ixyearweek    AS StartWeek,
								(SELECT TOP 1 *
								 FROM   (SELECT DISTINCT TOP 17 td1.ixyearweek
										 FROM   timedimension TD1
										 WHERE  td1.ixyearweek >= ( td.ixyearweek )
										 ORDER  BY TD1.ixyearweek ) td2 order by 1 desc) AS EndWeek								
				FROM   timedimension TD
				WHERE  ddatetime BETWEEN @startDate AND @EndDate 

				OPEN CUR_Breach

				FETCH NEXT FROM CUR_Breach INTO
				 @vWeekNumber,
				 @vStartWeek,
				 @vEndWeek
				
				WHILE @@FETCH_STATUS = 0
				  BEGIN
					
                    INSERT INTO @AllocationBreachData( SchedulingTeamId,
											   SchedulingPersonID, 
											   breachtype,
											   startdate,
											   enddate, 
											   BreachedBy,
											   BreachedDate,
											   IsApproved,
											   History)
					SELECT @pteamId as SchedulingTeamId,
						   fd.schedulingpersonid as SchedulingPersonID, 
						   3 as breachtype,
						   fd.StartDate as StartDate ,
						   fd.EndDate as EndDate, 
						   @vname as BreachedBy,
						   getdate() as BreachedDate,
						  CASE WHEN @workTimeDirectiveOptOut =1 THEN 1 ELSE 0 END AS   IsApproved,			
						   'WTD Type 3 Breached By '+@vname+' '
				                   + CONVERT(VARCHAR, Getdate(), 108)
								   + ' On ' + CONVERT(VARCHAR, Getdate(), 103)  as History	
					 FROM (
					SELECT schedulingpersonid,
						   min(StartDate) as StartDate,
						   max(EndDate) as EndDate,
						   Round(Sum(weektotal) / ( CAST( 17 AS FLOAT) ), 0) AS weekavg
					  FROM @AllocationBreachDataTemp
					 WHERE weeknumber between @vStartWeek and @vEndWeek	
					 GROUP BY schedulingpersonid
					 ) FD where fd.weekavg > 48
					FETCH NEXT FROM CUR_Breach INTO 
					 @vWeekNumber,
					 @vStartWeek,
					 @vEndWeek
				  
				  END
				  
				CLOSE CUR_Breach;

				DEALLOCATE CUR_Breach;  
				
			END		
			

				INSERT INTO working_time_directive( 
						SchedulingPersonID, BreachType, StartDate,EndDate, 
						BreachedBy,BreachedDate,IsApproved,Comments,History )
				SELECT SchedulingPersonID,breachtype,StartDate,
					   EndDate,BreachedBy,BreachedDate, IsApproved,
					  CASE WHEN IsApproved =1 THEN  'Automatically approved due to team settings'
			          ELSE NULL END ,			   
			          CASE WHEN IsApproved =1 THEN  history +' <br> Comment added due to auto approval at '+ FORMAT(Getdate(),'HH:mm')
						        + ' On ' + FORMAT(Getdate(),'dd/MM/yyyy' )
			          ELSE History END
				 FROM @AllocationBreachData AD
				 WHERE NOT EXISTS (
								   SELECT 1 
									 FROM working_time_directive WD
									WHERE WD.SchedulingPersonID = AD.SchedulingPersonID
									  AND WD.breachtype = AD.breachtype
									  AND WD.Startdate = AD.Startdate
									  AND WD.enddate = AD.enddate
								   );	   
				WITH DBD (ID)
				AS
				(SELECT ID
				   FROM working_time_directive WD
				  WHERE WD.startdate >= DATEADD(DAY,-1, @startDate )
				    AND WD.EndDate <= DATEADD(DAY,1, @enddate ) 
				    AND DATEDIFF(DAY,WD.StartDate, WD.EndDate) = 1
				    AND WD.breachtype = 1
					AND WD.SchedulingPersonID IN (SELECT DISTINCT schedulingpersonid FROM @TempAllocationsWTD )
				    AND NOT EXISTS ( SELECT 1 
									   FROM @AllocationBreachData AD
									  WHERE WD.SchedulingPersonID = AD.SchedulingPersonID
									    AND WD.breachtype = AD.breachtype
									    AND WD.Startdate = AD.Startdate
									    AND WD.enddate = AD.enddate
										AND DATEDIFF(DAY, AD.startdate ,AD.enddate) = 1)
					)
					DELETE from DBD	;	

				WITH DBD (ID)
				AS
				(SELECT ID
				   FROM working_time_directive WD
				  WHERE WD.startdate >= DATEADD(DAY,-21,@startDate)
		            AND WD.EndDate <= DATEADD(DAY,21,@enddate)
				    AND DATEDIFF(DAY,WD.StartDate, WD.EndDate) > 1
				    AND WD.breachtype = 1
					AND WD.SchedulingPersonID IN (SELECT DISTINCT schedulingpersonid FROM @TempAllocationsWTD )
				    AND NOT EXISTS ( SELECT 1 
									   FROM @AllocationBreachData AD
									  WHERE WD.SchedulingPersonID = AD.SchedulingPersonID
									    AND WD.breachtype = AD.breachtype
									    AND WD.Startdate = AD.Startdate
									    AND WD.enddate = AD.enddate
										AND DATEDIFF(DAY, AD.startdate ,AD.enddate) > 1)
					)
					DELETE from DBD	;	

				WITH WBD (ID)
				AS
				(SELECT ID
				FROM working_time_directive WD
				where WD.startdate >= DATEADD(DAY, -6 , @startDate )
				  AND WD.EndDate <= DATEADD(DAY, 6 , @enddate )
				  AND WD.breachtype = 4		
				  AND WD.SchedulingPersonID IN (SELECT DISTINCT schedulingpersonid FROM @TempAllocationsWTD )				  
				  AND NOT EXISTS ( SELECT 1 
									 FROM @AllocationBreachData AD
									WHERE WD.SchedulingPersonID = AD.SchedulingPersonID
									  AND WD.breachtype = AD.breachtype
									  AND WD.Startdate = AD.Startdate
									  AND WD.enddate = AD.enddate)
					)
					DELETE from WBD;
					
					select @vminwtdweek = min(ddatetime), 
						   @vmaxwtdweek = max(ddatetime)
						from TimeDimension TD,
						(		SELECT DISTINCT td.ixyearweek,
											(SELECT TOP 1 *
											 FROM   (SELECT DISTINCT TOP 16 td1.ixyearweek
													 FROM   timedimension TD1
													 WHERE  td1.ixyearweek < ( td.ixyearweek )
													 ORDER  BY TD1.ixyearweek DESC) td2 order by 1) AS startweek,
											(SELECT TOP 1 *
											 FROM   (SELECT DISTINCT TOP 17 TD3.ixyearweek
													 FROM   timedimension TD3
													 WHERE  td3.ixyearweek >= ( td.ixyearweek )
													 ORDER  BY TD3.ixyearweek) td4
											 ORDER  BY TD4.ixyearweek DESC)              AS endweek
							FROM   timedimension TD
							WHERE  ddatetime BETWEEN @startdate AND @EndDate
						) TD1 where TD.ixYearWeek between TD1.startweek and TD1.endweek	;	

				WITH SWBD (ID)
				AS
				(SELECT ID
				FROM working_time_directive WD
				where WD.startdate >= @vminwtdweek
				  AND WD.EndDate <= @vmaxwtdweek
				  AND WD.breachtype = 3	
				  AND WD.SchedulingPersonID IN (SELECT DISTINCT schedulingpersonid FROM @TempAllocationsWTD )					  
				  and not exists ( SELECT 1 
									 FROM @AllocationBreachData AD
									WHERE WD.SchedulingPersonID = AD.SchedulingPersonID
									  AND WD.breachtype = AD.breachtype
									  AND WD.Startdate = AD.Startdate
									  AND WD.enddate = AD.enddate)
					)
					DELETE from SWBD;
					
	   select '' as errorMessage, 1 as spStatus;
					
    END TRY
    BEGIN CATCH

    	INSERT INTO ErrorLog VALUES (ERROR_NUMBER(),ERROR_STATE(),ERROR_SEVERITY(),ERROR_LINE(),
	           'usp_CreateWTDBreach',ERROR_MESSAGE(),GETDATE(),@pNetLogin)
	
       select ERROR_MESSAGE() as errorMessage, 0 as spStatus;
	
   END CATCH
END
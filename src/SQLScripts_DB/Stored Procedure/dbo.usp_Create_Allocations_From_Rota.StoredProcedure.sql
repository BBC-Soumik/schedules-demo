USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_Create_Allocations_From_Rota]    Script Date: 11/10/2024 17:26:33 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE OR ALTER         PROCEDURE  [dbo].[usp_Create_Allocations_From_Rota]
@AllocationID          INT,
@IsCreateDutyFromRota  INT,
@NetLogin              VARCHAR(30) 
AS
BEGIN

   SET NOCOUNT ON;
   SET DATEFORMAT YMD;
    
	   DECLARE  @vname               VARCHAR(50),
				@vuserID             INT,
				@WeekNumber          INT,
				@iDay                INT,
				@TeamID              INT,
				@ScheduledPersonID   INT,
				@return_value        INT,
				@RowCount            INT = 0 ;

    DECLARE     @DutyName NVARCHAR(100), 
				@Duration FLOAT, 
				@StartTime FLOAT, 
				@EndTime FLOAT,
				@BackColour BIGINT, 
				@FontColour BIGINT, 
				@StartDate DATETIME, 
				@EndDate DATETIME, 
				@SortCode NVARCHAR(30),
				@aftermidnight INT, 
				@dutyProgramId INT, 
				@dutyProgramId2 INT, 
				@dutyProgramId3 INT, 
				@dutyProgramId4 INT, 
				@dutyProgramId5 INT, 
				@dutyProgramId6 INT, 
				@dutyBreakTime INT,
				@dutyColorId INT, 
				@MasterDutyId INT,  
				@IsNeedCovering BIT,
				@DutyTypeID INT,
				@IsOverrideOver12 BIT;

      SELECT @vname =  CASE WHEN (sp.DisplayName IS NULL) 
	                         THEN CASE WHEN (sd.PreferredForename IS NULL or sd.PreferredForename = '')
                                       THEN (sd.Forename + ' ' + sd.Surname) 
									   ELSE (sd.PreferredForename + ' ' + sd.Surname)    END
                             ELSE sp.DisplayName END 
	    FROM StaffDetails sd (nolock)
		LEFT JOIN ScheduledPeople sp (nolock) on sp.StaffDetailsID = sd.StaffID
	   WHERE sd.NetLogin=@NetLogin
  
   select @vuserID = UserID 
     from [dbo].[Users]  (NOLOCK)
    where NetLogin = @NetLogin   

   SELECT @WeekNumber = WeekNumber,
          @iDay = iDay,
          @TeamID = SchedulingTeamId,
		  @ScheduledPersonID = SchedulingPersonID
     FROM Allocations AL
	WHERE ID = @AllocationID


    BEGIN TRY
        BEGIN TRANSACTION  

          -- Create week from Rota and schedule person list




	  SELECT    @DutyName = FD.dutyname,
				@Duration = FD.duration,
				@StartTime = FD.starttime,
				@EndTime = FD.endtime,
				@BackColour  = FD.backcolour,
				@FontColour = FD.fontcolour,
				@StartDate = FD.startdate,
				@EndDate = FD.enddate,
				@SortCode = FD.SortCode,
				@aftermidnight = FD.aftermidnight,
				@dutyProgramId = FD.dutyprogramid,
				@dutyProgramId2 = FD.DutyProgramId2,
				@dutyProgramId3 = FD.DutyProgramId3, 
				@dutyProgramId4 = FD.DutyProgramId4,
				@dutyProgramId5 = FD.DutyProgramId5, 
				@dutyProgramId6 = FD.DutyProgramId6, 
				@dutyBreakTime  = FD.dutybreaktime,
				@dutyColorId = FD.dutycolorid, 
				@MasterDutyId = FD.masterdutyid,  
				@IsNeedCovering = FD.IsNeedCovering,
				@IsOverrideOver12 = FD.IsOverrideOver12,
				@DutyTypeID = FD.DutyTypeID
	  FROM (
      SELECT md.dutyname           AS dutyname,
             case when md.dutyname  <> 'U' and ISNULL(md.duration,0) = 0 then 
                  case when md.endtime > md.starttime then md.endtime- md.starttime
                   when md.endtime < md.starttime then (86400-md.starttime)+md.endtime end
            else  md.duration end as duration,
             case when MD.StartTime >= 86400 then ( MD.StartTime - 86400) else MD.StartTime end     AS starttime,
             case when MD.EndTime >= 86400 then (MD.EndTime - 86400) else MD.EndTime end            AS endtime,
             td3.weeknumber        AS weeknumber,
             td3.iday              AS iday,
             md.backcolour         AS backcolour,
             MD.forecolour         AS fontcolour,
             stl.teamid            AS SchedulingTeamId,
             stl.scheduledpersonid AS SchedulingPersonID,
             td3.dutydate,
             cast(CASE
             WHEN md.starttime IS NOT NULL THEN Concat(
             Format (td3.dutydate, 'yyyy-MM-dd'),
                              ' ', (
                              RIGHT(
                              '0' + Cast(Cast( case when MD.StartTime >= 86400 then ( MD.StartTime - 86400) else MD.StartTime end AS INT)
                              / 3600
                              AS VARCHAR )
                              , 2)
                              +
                              ':'
                              + RIGHT('0' +
                              Cast((Cast( case when MD.StartTime >= 86400 then ( MD.StartTime - 86400) else MD.StartTime end AS INT) / 60
                              ) % 60
                              AS VARCHAR), 2)
                                  + ':'
                                  + RIGHT('0' +
                              Cast(Cast( case when MD.StartTime >= 86400 then ( MD.StartTime - 86400) else MD.StartTime end AS INT) % 60
                              AS
                              VARCHAR ), 2)
                                    + '.000' ))
             ELSE NULL
             END as datetime)                  AS StartDate,
             cast(CASE
             WHEN md.endtime IS NOT NULL THEN Concat(Format (CASE
                                       WHEN
                                 ( case when MD.EndTime >= 86400 then (MD.EndTime - 86400) else MD.EndTime end ) 
                                 < ( case when MD.StartTime >= 86400 then ( MD.StartTime - 86400) else MD.StartTime end ) THEN
                                       DATEADD(DAY,1,td3.dutydate)
                                       ELSE dutydate
                                     END, 'yyyy-MM-dd'), ' '
                              , (
                              RIGHT('0' + Cast(Cast( case when MD.EndTime >= 86400 then (MD.EndTime - 86400) else MD.EndTime end AS
                              INT) /
                              3600 AS VARCHAR ), 2)
                              + ':'
                              + RIGHT('0' + Cast((Cast( case when MD.EndTime >= 86400 then (MD.EndTime - 86400) else MD.EndTime end
                              AS INT)
                              / 60) % 60 AS VARCHAR), 2)
                              + ':'
                              + RIGHT('0' + Cast(Cast( case when MD.EndTime >= 86400 then (MD.EndTime - 86400) else MD.EndTime end
                              AS INT)
                              % 60 AS VARCHAR ), 2)
                              + '.000' ))
             ELSE NULL
             END  as datetime)                 AS EndDate,
			 ISNULL(STL.SortCode,'') as SortCode,
             CASE WHEN MD.EndTime >= 86400 then 1 
              WHEN MD.EndTime < MD.StartTime then 1 
              ELSE 0 END  AS aftermidnight,
             MD.DutyProgramId1       AS dutyprogramid,
			 MD.DutyProgramId2       AS dutyprogramid2,
			 MD.DutyProgramId3       AS dutyprogramid3,
			 MD.DutyProgramId4       AS dutyprogramid4,
			 MD.DutyProgramId5       AS dutyprogramid5,
			 MD.DutyProgramId6       AS dutyprogramid6,
             md.breaktime            AS dutybreaktime,
             md.dutycolourid         AS dutycolorid,
             md.masterdutyid         AS masterdutyid,
			 md.DutyTypeID           AS DutyTypeID,
			 isnull(md.IsNeedCovering,1)       AS IsNeedCovering,
			 isnull(md.IsOverrideOver12,1)     AS IsOverrideOver12,
			 Row_number() OVER( partition BY rp.scheduledpersonid, td3.weeknumber,td3.iday 
			              order by md.dutytypeid) as dutypriority
        FROM   RotaPeople AS rp
          INNER JOIN ScheduledPersonTeam_LINK AS stl
             ON rp.scheduledpersonid = stl.scheduledpersonid
              AND ( stl.ishometeam = 1
                 OR ( stl.ishometeam = 0
                    AND stl.IsAvailable = 1 ) )
          INNER JOIN MasterRotas AS mr ON mr.rotaid = rp.rotaid
          INNER JOIN RotaDuties AS rd (nolock) ON rd.rotaid = mr.rotaid
          INNER JOIN MasterDuties AS md ON md.masterdutyid = rd.masterdutyid
             AND ( @weekNumber BETWEEN ISNULL(md.startweek,@weekNumber) AND ISNULL(md.endweek,@weekNumber ) )
          INNER JOIN (SELECT td.ixyearweek,
                  CASE
                  WHEN Row_number()
                       OVER(
                       partition BY schedulingpersonid
                       ORDER BY td.ixyearweek) % td.weeksinrota =
                     0 THEN
                  td.weeksinrota
                  ELSE Row_number()
                       OVER(
                       partition BY schedulingpersonid
                       ORDER BY td.ixyearweek) % td.weeksinrota
                  END weeksinrota,
                  schedulingpersonid
               FROM   (SELECT DISTINCT ixyearweek,
                           er.weeksinrota,
                           er.schedulingpersonid
                   FROM   TimeDimension td,
                      (SELECT DISTINCT mr.rotastartweek
                               AssignmentStartWeek,
                               mr.weeksinrota
                               WeeksInRota,
                               rp.scheduledpersonid AS
                               SchedulingPersonID
                       FROM   RotaPeople rp
                      INNER JOIN MasterRotas AS mr ON mr.rotaid = rp.rotaid
                                AND mr.teamid = @teamId
                                AND rp.isactive = 1,
                         (SELECT Min(ddatetime) AS wStart_Date,
                             Max(ddatetime) AS wEnd_Date
                          FROM TimeDimension
                           WHERE ixyearweek = @weekNumber) as TD5
                           WHERE isnull(rp.startdate,TD5.wend_date)  <= TD5.wend_date
                           AND isnull(rp.enddate,TD5.wstart_date)  >= TD5.wstart_date
						   and rp.ScheduledPersonID = @ScheduledPersonID
                                ) er
                   WHERE  td.ixyearweek BETWEEN er.assignmentstartweek
                                AND
                                @weekNumber) TD
              ) TD1 ON rd.rotaweek = td1.weeksinrota
                AND rp.scheduledpersonid = td1.schedulingpersonid,
             (SELECT Min(ddatetime) AS wStart_Date,
                 Max(ddatetime) AS wEnd_Date
            FROM   TimeDimension
            WHERE  ixyearweek = @weekNumber) AS TD2,
             (SELECT ixyearweek  weeknumber,
                 ddatetime   dutydate,
                 ixdayinweek iday
            FROM   TimeDimension
            WHERE  ixyearweek = @weekNumber) TD3
        WHERE  td1.ixyearweek = @weekNumber
           AND stl.teamid = @teamId
           AND rd.dotw = TD3.iday
           AND isnull(rd.startdate,td2.wend_date)  <= td2.wend_date
           AND isnull(rd.enddate,td2.wstart_date)  >= td2.wstart_date
           AND isnull(rp.startdate,td2.wend_date)  <= td2.wend_date
           AND isnull(rp.enddate,td2.wstart_date)  >= td2.wstart_date
           AND TD3.dutydate between isnull(stl.StartDate,TD3.dutydate) 
           AND isnull(stl.EndDate,TD3.dutydate) 
           AND stl.scheduledtype = 1
           AND rp.isactive = 1
           AND md.IsActive = 1
           AND rd.isactive = 1  
		   AND rp.ScheduledPersonID = @ScheduledPersonID
           ) FD  
		  WHERE FD.dutypriority = 1 
		    AND FD.weeknumber = @WeekNumber
			AND FD.iday = @iDay

        IF ( @IsCreateDutyFromRota = 1 and @DutyTypeID is not null or ( @IsCreateDutyFromRota = 0 AND @DutyTypeID <> 1 ))
		 BEGIN

			 UPDATE Allocations
				SET dutyname = @DutyName,
					Duration = @duration,
					PlannedDuration = @Duration ,
					starttime = @starttime,
					endtime = @endtime,
					backcolour = @backcolour,
					fontcolour = @fontcolour,
					startdate = @startdate,
					enddate = @enddate,
					SortCode = @SortCode,
					aftermidnight = @aftermidnight,
					dutyprogramid = @dutyprogramid,
					DutyProgramId2 = @DutyProgramId2,
					DutyProgramId3 = @DutyProgramId3,
					DutyProgramId4 = @DutyProgramId4,
					DutyProgramId5 = @DutyProgramId5,
					DutyProgramId6 = @DutyProgramId6,
					dutybreaktime = @dutybreaktime,
					PlannedDutyBreakTime = @dutybreaktime,
					dutycolorid = @dutycolorid,
					masterdutyid = @masterdutyid,
					IsNeedCovering = @IsNeedCovering,
					IsOverrideOver12 = @IsOverrideOver12,
					AdhocDuty = 0,
					UpdatedBy = @vuserID, 
					UpdatedDate = getutcdate()
			  WHERE ID = @AllocationID
  
			  SET @RowCount =  @@ROWCOUNT
		END


		  IF ( @RowCount > 0 )
		   BEGIN

           -- Create assigned job start
 
			INSERT INTO [dbo].[Allocations_Jobs]
				  (allocateinstanceid,
				   departmentid,
				   allocationid,
				   allocatejobid,
				   weeknumber,
				   iday,
				   jobname,
				   starttime,
				   endtime,
				   jobbackcolour,
				   jobfontcolour,
				   masterjobid,
				   adhocduty,
				   unallocated,
				   programmeid,
				   aftermidnight,
				   ispublished,
				   isactive,
				   job_info,
				   [Location],
				   Contact)
			  SELECT 0 as allocateinstanceid,
				   0 as departmentid,
				   AL.ID as allocationID,
				   0     as allocatejobid,
				   0     as weeknumber,
				   0     as iday,
				   MJ.JobName,
				   case when MJ.starttime >= 86400 then (MJ.starttime - 86400) else MJ.starttime end as starttime,
				   case when MJ.endtime >= 86400 then (MJ.endtime - 86400) else MJ.endtime end as endtime,
				   JC.ColourBackground as jobbackcolour,
					 JC.ColourFont as jobfontcolour,
				   MJ.masterjobid,
				   0 as adhocduty,
				   0 as unallocated,
				   PG.ID as programmeid,
				   case when MJ.starttime >= 86400 then 1
						when MJ.endtime >= 86400 then 1
					when MJ.StartTime < al.StartTime THEN 1
					when MJ.EndTime < al.StartTime THEN 1 
					else 0 end as timeaftermidnight,
				   1 as ispublished,
				   1 as isactive,
				   mj.Details as job_info,
				   mj.[Location],
				   mj.Contact
			FROM MasterJobs MJ (NOLOCK)
			  INNER JOIN MasterDutiesMasterJobs_LINK as mdmj (NOLOCK) on MJ.MasterJobID = mdmj.MasterJobID
			  INNER JOIN Allocations AL on AL.MasterDutyId=mdmj.MasterDutyID    
			  LEFT JOIN LINK_MasterJobs_Programmes MLP (NOLOCK) ON MJ.MasterJobID=MLP.MasterJobID
			  LEFT JOIN Programmes PG (NOLOCK) ON MLP.ProgrammeID=PG.ID
			  LEFT JOIN REF_MasterJobColours JC (NOLOCK) ON MJ.MasterJobID=JC.MasterJobID and JC.IsActive=1
			WHERE MJ.IsActive=1 
			  and MJ.TeamID = @teamId
			  and AL.ID = @AllocationID   
   
        -- Create assigned job End
   
 
           
				UPDATE AL
				   SET al.DutyName = TAL.DutyName , al.Duration = TAL.Duration, 
					   al.StartTime = TAL.StartTime , al.EndTime = TAL.EndTime , 
					   AL.BackColour = TAL.BackColour , 
					   al.FontColour = TAL.FontColour , al.AdhocDuty = TAL.AdhocDuty , 
					   al.StartDate = TAL.StartDate , al.EndDate = TAL.EndDate , 
					   al.dutyProgramId = TAL.dutyProgramId , al.dutyBreakTime = TAL.dutyBreakTime , 
					   al.dutyColorId = TAL.dutyColorId , al.MasterDutyId = TAL.MasterDutyId,
					   al.isEdited = tal.isEdited, 
					   AL.aftermidnight = TAL.aftermidnight,
					   AL.PlannedDuration = TAL.PlannedDuration,  
					   AL.PlannedDutyBreakTime = TAL.PlannedDutyBreakTime,
					   AL.DutyTeamID = CASE WHEN ISNULL(TAL.DutyTeamID,0) > 0 then TAL.DutyTeamID
											ELSE TAL.SchedulingTeamId END,
					   AL.UpdatedBy = @vuserID,
					   AL.UpdatedDate = getutcdate()
               FROM Allocations AL 
			  INNER JOIN Allocations TAL ON AL.WeekNumber = TAL.WeekNumber  
					AND AL.iday = TAL.iDAy
					AND AL.SchedulingPersonID = TAL.SchedulingPersonID
			  WHERE AL.SchedulingTeamId <> @teamId
				AND AL.weeknumber = @weekNumber
				AND AL.ishometeam = 0
				AND AL.SchedulingPersonID > 0
				AND TAL.id = @AllocationID 


   
        -- Create Allocation history Start

          INSERT INTO history
                (
                  historytype,
                  attributeid,
                  datetime,
                  userid,
                  history,
				  HistorySubType
                )   
          SELECT ht.id AS historytype,
               al.id AS attributeid,
               getdate(),
               @vuserID,
               'Created '
               + ' On ' + FORMAT(Getdate(),'dd/MM/yyyy') + ' '
               + FORMAT(Getdate(),'HH:mm')
               + ' By ' + @vname 
			   + CASE WHEN ISNULL(AL.SchedulingPersonID,0) = 0 THEN ' in unallocated section'
			          WHEN AL.SchedulingPersonID > 0 
					   AND AL.DutyName NOT like '%Leave%'
					  THEN ' assigned to '+sp.DisplayName
					  ELSE '' END
			   + '. Duty: ' + dutyname 		   
			   +'.',			   
			   CASE WHEN AL.DutyName='U' THEN 'PH'
			        WHEN AL.DutyName like '%Leave' THEN 'PH'
			        WHEN ISNULL(AL.SchedulingPersonID,0) = 0 THEN 'DH'
					ELSE 'CH' END
          FROM   Allocations AL
		  LEFT JOIN ScheduledPeople SP on SP.ScheduledPersonID = al.SchedulingPersonID,
               (SELECT id
              FROM   HistoryTypes
              WHERE  historytype = 'AllocationDuty') HT
          WHERE  AL.ID = @AllocationID
        
        -- Create Allocation history End
    
            -- Create Job history Start   


        INSERT INTO history
              (
                    historytype,
                    attributeid,
                    datetime,
                    userid,
                    history
              )
        SELECT ht.id AS historytype,
               aj.id AS attributeid,
               getdate(),
               @vuserID,
               'New Job created by '+@vname+' On '+ FORMAT(Getdate(),'dd/MM/yyyy HH:mm') +'.'
        FROM   allocations_jobs aj
        INNER JOIN allocations al ON al.id=aj.allocationid,
               ( SELECT id
                   FROM historytypes
                  WHERE historytype='AllocationJobs') ht
        WHERE AL.ID = @AllocationID
  
            -- Create Job history End 
    
  
   
  
                -- WTD Verification Start
        
           BEGIN     
           
			EXEC	@return_value = usp_UpdateWTD @AllocationID, @NetLogin
          
           END 

	   
         END
           -- WTD Verification end 

         IF ( @@TRANCOUNT  > 0 ) 
			 BEGIN
			   COMMIT  TRANSACTION 
			 END   

          
		  IF ( isnull(@RowCount,0) > 0 )
		   BEGIN
            SELECT 1 as SPStatus, 'Success' as SPMessage
		   END
         
		  IF ( ISNULL(@RowCount,0) = 0 and @DutyTypeID IS NULL )
		   BEGIN
		    SELECT 0 as SPStatus, 'Failed - No ROTA available ' as SPMessage
		   END
          ELSE
		   BEGIN
		    IF ( ISNULL(@RowCount,0)= 0 and @IsCreateDutyFromRota = 0 AND isnull(@DutyTypeID,0) = 1 )	
		     BEGIN
		      SELECT 2 as SPStatus, 'Failed - Cannot create Master Duty from ROTA' as SPMessage
		     END		  
		   END
           
        END TRY
        
        BEGIN CATCH
        
         SELECT ERROR_NUMBER() AS ErrorNumber,
                ERROR_STATE() AS ErrorState,
            ERROR_SEVERITY() AS ErrorSeverity,
            ERROR_PROCEDURE() AS ErrorProcedure,
            ERROR_LINE() AS ErrorLine,
            ERROR_MESSAGE() AS ErrorMessage;
          
          ROLLBACK  TRANSACTION  
          
          SELECT 0 as SPStatus, 'Failed' as SPMessage
          
        END CATCH;
        
END
USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_GET_ConsecutiveSicknessRecord]    Script Date: 01/03/2024 14:26:14 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE OR ALTER  PROCEDURE [dbo].[usp_GET_ConsecutiveSicknessRecord]
@griddate VARCHAR(40),
@scheduledpersonid int
AS
BEGIN

	SET NOCOUNT ON;
	SET DATEFORMAT YMD;

	DECLARE @CounterNext INT ,@CounterPrev INT , @trigger varchar(10),@sickdate datetime,@currentDate INT
	DECLARE @sickStartDate date,@sickEndDate date
SET @CounterNext=0
SET @CounterPrev=0
SET @currentDate = 1
SET @trigger = 'on'
SET @sickdate = @griddate

--GET NEXT DAY SICKNESS
set @sickEndDate = @sickdate
WHILE ( @trigger = 'on')
BEGIN
	
		if @CounterNext = 0
		begin
			set @sickdate =  CAST(DATEADD(day,1,@sickdate) AS date)
			
		end
		
         IF EXISTS (SELECT * FROM AllocationSickness where SickDate =@sickdate and ScheduledPersonID = @scheduledpersonid and IsActive = 1)
			BEGIN
			 
			SET @CounterNext  = @CounterNext  + 1 
			set @sickEndDate = @sickdate
			set @sickdate = CAST(DATEADD(day,1,@sickdate) AS date)
			
			END
		ELSE 
			BEGIN
				SET @trigger= 'off'
			END
		

END
--END NEXT DAY WHILE LOOP

--GET PREV DAY SICKNESS
SET @trigger = 'on'
SET @sickdate = @griddate
set @sickStartDate = @sickdate
WHILE ( @trigger = 'on')
BEGIN
		if @CounterPrev = 0
		begin
			set @sickdate =  CAST(DATEADD(day,-1,@sickdate) AS date)
			
		end
		
         IF EXISTS (SELECT * FROM AllocationSickness where SickDate =@sickdate and ScheduledPersonID = @scheduledpersonid and IsActive = 1)
			BEGIN
			 
			SET @CounterPrev  = @CounterPrev  + 1 
			set @sickStartDate = @sickdate
			set @sickdate = CAST(DATEADD(day,-1,@sickdate) AS date)
			END
		ELSE 
			BEGIN
				SET @trigger= 'off'
			END

END
--END PREV DAY WHILE L00P
SELECT @CounterPrev PrevDay,@CounterNext NextDay,@CounterPrev + @CounterNext+ @currentDate totalcount,@sickStartDate sickstartdate,@sickEndDate sickenddate

						
END


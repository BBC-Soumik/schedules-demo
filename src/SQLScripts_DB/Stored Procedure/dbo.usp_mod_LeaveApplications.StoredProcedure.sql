USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_mod_LeaveApplications]    Script Date: 21/08/2025 19:34:12 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE OR ALTER      PROCEDURE [dbo].[usp_mod_LeaveApplications]
@dDate DATE,
@Login nvarchar(50),
@LeaveTypesID  INT,
@ShortNotice bit,
@oversummer tinyint,
@isOK bit,
@History VARCHAR(Max),
@currentuser  INT,
@status	INT OUTPUT,
@SchedulingPersonID INT,
@LeaveStartTime INT = NULL,
@LeaveEndTime INT = NULL
AS
BEGIN

   DECLARE @LeaveID INT,
   @allocationid INT;

   SET NOCOUNT ON;
   SET DATEFORMAT YMD;

	select @LeaveID = ID 
	from LeaveApplications (nolock) 
	WHERE Login = @Login
	  AND dDate = @dDate 

	select @allocationid = id
	  from Allocations 
	 where SchedulingPersonID = @SchedulingPersonID 
	   AND DutyDate =  @dDate 
	   AND IsHomeTeam = 1;

   IF ( ISNULL(@LeaveID,0) > 0 )   
	BEGIN              
			  
		UPDATE     LeaveApplications
		SET        LeaveTypesID = @LeaveTypesID, 
					LastModDate = getutcdate(),
					LastModBy =  @currentuser,
					Approved = 0, 
					Deleted = 0, 
					Sent = 0, 
					Attention = 0, 
					ShortNotice = @ShortNotice, 
					unlikely = 0, 
					oversummer = @oversummer, 
					isOK = @isOK,
					CountLeave = 1,
					SchedulingPersonID = @SchedulingPersonID,
					LeaveStartTime = @LeaveStartTime,
					LeaveEndTime = @LeaveEndTime,
					UserEmailSent = @ShortNotice
			WHERE  (Login = @Login) 
			  AND (dDate = @dDate); 

		EXEC [usp_mod_AllocationHistory] @LeaveID,15,@currentuser,@History,1;

			if (ISNULL(@allocationid,0) > 0)
			  EXEC [usp_mod_AllocationHistory] @allocationid,8,@currentuser,@History,1,'PH';

		SET @status = @LeaveID;
		select @status intstatus;
		return;

	END
   ELSE
   	BEGIN
		INSERT INTO  LeaveApplications
					( Login, 
						dDate, 
						LeaveTypesID, 
						ShortNotice, 
						Created,
						CreatedBy,
						LastModDate,
						LastModBy, 
						oversummer, 
						isOK,
						CountLeave,
						SchedulingPersonID,
						LeaveStartTime,
						LeaveEndTime ,
						UserEmailSent
					)
					VALUES 
					(
						@Login,
						@dDate,
						@LeaveTypesID,
						@ShortNotice,
						getutcdate(),
						@currentuser,
						getutcdate(),
						@currentuser,
						@oversummer,
						@isOK,
						1,
						@SchedulingPersonID,
						@LeaveStartTime,
						@LeaveEndTime,
						 @ShortNotice
						)

		   SET @LeaveID =SCOPE_IDENTITY();

		   EXEC [usp_mod_AllocationHistory] @LeaveID,15,@currentuser,@History,1;

			if (ISNULL(@allocationid,0) > 0)
			  EXEC [usp_mod_AllocationHistory] @allocationid,8,@currentuser,@History,1,'PH';

		   SET @status = @LeaveID;
		   select @status intstatus;
		   return;

	END

END
USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_get_LeaveApplicationsDetailsForApprove]    Script Date: 09/09/2024 14:43:40 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE OR ALTER    PROCEDURE [dbo].[usp_get_LeaveApplicationsDetailsForApprove]
	@login VARCHAR(30),
	@dDate VARCHAR(25),
	@IsSingleDay INT = NULL
AS
BEGIN
	-- SET NOCOUNT ON added to prevent extra result sets from
	-- interfering with SELECT statements.

   DECLARE 	@vSQL VARCHAR(MAX);

   SET @vSQL =
   'SELECT top(28) LeaveApplications.dDate, 
                  LeaveApplications.LeaveTypesID, 
				  LeaveApplications.ShortNotice, 
				  LeaveApplications.Approved,
				  LeaveApplications.oversummer, 
                  LeaveApplications.CountLeave,
				  LeaveApplications.unlikely, 
                  LeaveApplications.Login, 
				  LeaveApplications.Created, 
				  LeaveApplications.ID, 
				  LeaveApplications.isOK, 
				  LeaveApplications.IsAgreed, 
				  leave_types.description AS TypeDesc, 
                  LeaveRequestGroups.ID AS GroupID, 
				  LeaveRequestGroups.Description AS GroupDesc, 
				  CASE WHEN ScheduledPeople.ScheduledPersonID IS NULL  
				       THEN StaffDetails.Forename + '' '' + StaffDetails.Surname 
					   ELSE ScheduledPeople.DisplayFirstName + '' '' + ScheduledPeople.DisplayLastName 
			      END AS FullName, 
                  Users.UserID,
				  StaffDetails.StaffNumber,
				  ScheduledPeople.ScheduledPersonID
  FROM            dbo.LeaveApplications (nolock) 
  INNER JOIN dbo.leave_types (nolock) ON LeaveApplications.LeaveTypesID = leave_types.ID 
  INNER JOIN dbo.LeaveRequestGroups (nolock) ON leave_types.GroupID = LeaveRequestGroups.ID 
  INNER JOIN  dbo.StaffDetails (nolock) ON LeaveApplications.Login = StaffDetails.NetLogin 
  INNER JOIN dbo.Users (nolock) ON Users.NetLogin=StaffDetails.NetLogin	
  LEFT JOIN dbo.ScheduledPeople (nolock) on ScheduledPeople.StaffDetailsID = StaffDetails.StaffID						 
  WHERE LeaveApplications.Login = '''+@login+''''
  + CASE WHEN ISNULL(@IsSingleDay,0) = 0 THEN
    ' AND LeaveApplications.dDate >= CONVERT(DATETIME,'''+ @dDate+''', 102) '
	ELSE 
    ' AND LeaveApplications.dDate = CONVERT(DATETIME,'''+ @dDate+''', 102) '
	END
  +	' AND LeaveApplications.Deleted = 0
  ORDER BY LeaveApplications.dDate';

  EXEC (@vSQL)
				
END

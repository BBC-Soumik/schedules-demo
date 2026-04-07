USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_get_LeaveDetailsforComments]    Script Date: 08/12/2023 16:44:21 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE OR ALTER  PROCEDURE [dbo].[usp_get_LeaveDetailsforComments]
  -- Add the parameters for the stored procedure here
  @LeaveApplicationID int
AS
BEGIN

  SELECT CASE WHEN SP.ScheduledPersonID IS NULL  
              THEN sd.Forename + ' ' + sd.Surname 
        ELSE SP.DisplayFirstName + ' ' + SP.DisplayLastName 
      END AS FullName,
      LA.Login,
      LA.ID,
      LA.dDate,
      LA.Comments,
      LA.OfficeComments,
      LA.LeaveStartTime,
      LA.LeaveEndTime     
     FROM LeaveApplications (nolock) LA
    INNER JOIN StaffDetails (nolock) sd on sd.NetLogin = LA.Login
    INNER JOIN Users (nolock) u on u.NetLogin = sd.NetLogin
     LEFT JOIN ScheduledPeople (nolock) SP on SP.StaffDetailsID=sd.StaffID and SP.UserID = U.UserID
    WHERE (LA.ID  = @LeaveApplicationID)


END
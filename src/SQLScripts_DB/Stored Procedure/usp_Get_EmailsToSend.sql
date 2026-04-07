USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_Get_EmailsToSend]    Script Date: 04/09/2024 13:02:53 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO

CREATE OR ALTER    PROCEDURE [dbo].[usp_Get_EmailsToSend] 
	@netlogin varchar(100)
AS
BEGIN

	SET NOCOUNT ON;

	SET DATEFORMAT YMD

 SELECT LA.Login, 
        CASE WHEN SP.ScheduledPersonID IS NULL  
	        THEN SD.Forename + ' ' + SD.Surname 
			ELSE SP.DisplayFirstName + ' ' + SP.DisplayLastName 
			END AS FullName, 
        LR.Description AS GroupDescription, 
		LVT.description AS TypeDescription,
		LA.Approved,
		LA.ID,
		LA.dDate, 
		LR.ID AS GroupID,
		LR.email AS EmailFrom,
        LR.emailcopiesto,
		LA.OfficeComments, 
		LA.Comments,
		SD.InternalEmail AS UserEmail,
		LT.Description AS LeaveCategory,
		RL.Amount AS LeaveCategoryAmount,
		LA.sentOptionValue
  FROM  LeaveApplications  (NOLOCK) LA                    
  INNER JOIN leave_types (NOLOCK) LVT ON LA.LeaveTypesID = LVT.ID 
  INNER JOIN LeaveRequestGroups (NOLOCK) LR ON LVT.GroupID = LR.ID 
  INNER JOIN Staff_Web_Config_LeaveGroups_Link (NOLOCK) SW ON LR.ID = SW.LeaveGroupID					                 
  INNER  JOIN  StaffDetails (NOLOCK) SD ON LA.Login = SD.NetLogin 
   LEFT JOIN ScheduledPeople (nolock) SP on SP.ScheduledPersonID = la.SchedulingPersonID
   LEFT JOIN ref_LeaveApplications_Amounts RL ON RL.ApplicationID = LA.ID
   LEFT JOIN LeaveAllocateTypes LT ON LT.id = RL.LeaveTypeID
  WHERE LA.Sent = 0
    AND LA.Deleted = 0 
    AND LA.Approved = 1
    AND SW.Login = @netlogin 
	and SW.isActive = 1
  ORDER BY CASE WHEN SP.ScheduledPersonID IS NULL THEN SD.Surname ELSE SP.DisplayLastName END, LA.dDate ASC;
END


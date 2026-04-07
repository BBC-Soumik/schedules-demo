USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_get_StaffInMyAdminGroups]    Script Date: 28/10/2022 16:10:55 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE OR ALTER     PROCEDURE [dbo].[usp_get_StaffInMyAdminGroups]
	-- Add the parameters for the stored procedure here
	
	@NetLogin nvarchar(100)
	
AS
BEGIN

	-- SET NOCOUNT ON added to prevent extra result sets from
  SELECT CASE WHEN sp.ScheduledPersonID IS NULL THEN CASE WHEN (sd.PreferredForename IS NULL or sd.PreferredForename = '')
                THEN CASE WHEN (sd.Surname IS NULL or sd.Surname = '') THEN  LTRIM(sd.Forename) ELSE (LTRIM(sd.Surname) + ', ' + LTRIM(sd.Forename)) END  ELSE
				CASE WHEN (sd.Surname IS NULL or sd.Surname = '') THEN  LTRIM(sd.PreferredForename) ELSE (LTRIM(sd.Surname) + ', ' + LTRIM(sd.PreferredForename)) END   END
        ELSE CASE WHEN (sp.DisplayLastName IS NULL or sp.DisplayLastName = '') THEN LTRIM(sp.DisplayFirstName) ELSE (LTRIM(sp.DisplayLastName) + ', '+ LTRIM(sp.DisplayFirstName)) END END AS FullName,          
  Staff_Web_Config_LeaveGroups_Link_1.Login,Staff_Web_Config_LeaveGroups_Link_1.Admin    
  FROM  Staff_Web_Config_LeaveGroups_Link (nolock)
  INNER JOIN Staff_Web_Config_LeaveGroups_Link (nolock) AS Staff_Web_Config_LeaveGroups_Link_1 ON Staff_Web_Config_LeaveGroups_Link.LeaveGroupID = Staff_Web_Config_LeaveGroups_Link_1.LeaveGroupID 
  INNER  JOIN StaffDetails (nolock) sd on sd.NetLogin = Staff_Web_Config_LeaveGroups_Link_1.Login
  INNER JOIN Users (nolock) u on u.NetLogin = sd.NetLogin
  INNER JOIN ScheduledPeople (nolock) SP on SP.StaffDetailsID=sd.StaffID and SP.UserID =U.UserID
  WHERE  (Staff_Web_Config_LeaveGroups_Link.Login = @NetLogin AND Staff_Web_Config_LeaveGroups_Link.IsActive=1 ) 
  AND  (ISNULL(Staff_Web_Config_LeaveGroups_Link_1.Admin, 0) = 0 AND Staff_Web_Config_LeaveGroups_Link_1.IsActive=1) 
  AND Staff_Web_Config_LeaveGroups_Link.Admin >=1
  order by 1
				
END

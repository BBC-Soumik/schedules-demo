USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_get_LeaveCountApplications]    Script Date: 28/10/2022 16:22:46 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE OR ALTER   PROCEDURE [dbo].[usp_get_LeaveCountApplications]
@StartYear varchar(100),
@NextYear varchar(100),
@NetLogin varchar(100)
AS
BEGIN

SET NOCOUNT ON;

            Select     leave_types.ID As TypeID,LeaveApplications.dDate,Count(LeaveApplications.dDate) As CountApplications
               From Staff_Web_Config_LeaveGroups_Link (nolock) Inner Join
                 leave_types (nolock)  On Staff_Web_Config_LeaveGroups_Link.LeaveGroupID = leave_types.GroupID
                 Inner Join  LeaveApplications (nolock)  On leave_types.ID = LeaveApplications.LeaveTypesID
                 Where  Staff_Web_Config_LeaveGroups_Link.Login = @NetLogin And
                 Staff_Web_Config_LeaveGroups_Link.Admin = 0 And Staff_Web_Config_LeaveGroups_Link.IsActive=1 and
                 LeaveApplications.Deleted = 0  
				 And CountLeave=1 and
                 LeaveApplications.dDate >= Convert(DATETIME,@StartYear+'-04-01 00:00:00',102) And
                 LeaveApplications.dDate <= Convert(DATETIME,@NextYear+'-03-31 00:00:00',102)
               Group By leave_types.ID,LeaveApplications.dDate  Order By LeaveApplications.dDate

END
                 
              
                 
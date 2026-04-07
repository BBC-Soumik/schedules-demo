USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_GetNameAndEFTFromStaffNumber]    Script Date: 14/08/2023 14:06:26 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
-- =============================================
-- Author:		HCL
-- Create date: 08-05-2022
-- Description:	used to get EFT of staff
-- =============================================
CREATE OR ALTER    PROCEDURE [dbo].[usp_GetNameAndEFTFromStaffNumber] 
	-- Add the parameters for the stored procedure here
	@scheduledPersonId INT, 
	@teamId INT
AS
BEGIN

	SET NOCOUNT ON;

    select SP.DisplayName Fullname, 
	       SCP.EFT 
	  from ScheduledPeople SP WITH (NOLOCK)
	 INNER JOIN ScheduledPersonTeam_LINK SPTL  WITH (NOLOCK) ON SPTL.ScheduledPersonID = SP.ScheduledPersonID
	  LEFT JOIN Staffconfig_Processed SCP  WITH (NOLOCK) ON SCP.StaffID = SP.StaffDetailsID 
			AND GETDATE() between SCP.StartDate AND SCP.EndDate --AND SCP.IsActive = 1
	  LEFT JOIN StaffDetails SD  WITH (NOLOCK) ON sd.StaffID = SCP.StaffID
	  WHERE SPTL.TeamID = @teamId  
	    AND SPTL.scheduledType = 1 
		AND GETDATE() between SPTL.StartDate AND SPTL.EndDate 
		AND SP.ScheduledPersonID = @scheduledPersonId
END

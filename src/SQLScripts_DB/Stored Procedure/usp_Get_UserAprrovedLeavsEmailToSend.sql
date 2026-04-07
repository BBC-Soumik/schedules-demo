USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_Get_UserAprrovedLeavsEmailToSend]    Script Date: 05/09/2024 14:50:30 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO

CREATE OR ALTER      PROCEDURE [dbo].[usp_Get_UserAprrovedLeavsEmailToSend] 
	@netlogin varchar(100)
AS
BEGIN

	-- SET NOCOUNT ON added to prevent extra result sets from
	-- interfering with SELECT statements.
   SET NOCOUNT ON;

		SELECT LA.Login,
			   CASE
				 WHEN SP.ScheduledPersonID IS NULL THEN
				 SD.Forename + ' '
				 + SD.Surname
				 ELSE SP.DisplayFirstName + ' '
					  + SP.DisplayLastName
			   END                            AS FullName,
			   LRG.Description AS GroupDescription,
			   leave_types.description        AS TypeDescription,
			   LA.Approved,
			   LT.Description AS LeaveCategory,
			   RL.Amount AS LeaveCategoryAmount,
			   LA.ID,
			   LA.dDate,
			   LRG.ID          AS GroupID,
			   LRG.email       AS EmailFrom,
			   LRG.emailcopiesto,
			   LA.OfficeComments,
			   LA.Comments,
			   SD.InternalEmail     AS UserEmail,
			   LA.LeaveStartTime,
			   LA.LeaveEndTime,
			   LA.sentOptionValue
		FROM   LeaveApplications LA(NOLOCK)
			   INNER JOIN leave_types (NOLOCK)
					   ON LA.LeaveTypesID = leave_types.ID
			   INNER JOIN LeaveRequestGroups LRG (NOLOCK)
					   ON leave_types.GroupID = LRG.ID
			   INNER JOIN StaffDetails SD (NOLOCK)
					   ON LA.Login = SD.NetLogin
			   LEFT JOIN dbo.ScheduledPeople SP (nolock)
					  ON SP.StaffDetailsID = SD.StaffID
			   LEFT JOIN ref_LeaveApplications_Amounts RL ON RL.ApplicationID = LA.ID
			   LEFT JOIN LeaveAllocateTypes LT ON LT.id = RL.LeaveTypeID
		WHERE  ( LA.Sent = 0 )
			   AND ( LA.Deleted = 0 )
			   AND ( LA.Approved = 1 )
			   AND ( LA.Login = CASE WHEN @netlogin Is Null
			   THEN LA.Login else @netlogin end)
			   AND LA.sentOptionValue = 0
			   AND ( LA.sentOptionValue = CASE WHEN @netlogin Is Null 
			   then 0 
			   else la.sentOptionValue end)
		ORDER BY LA.dDate ASC;
END
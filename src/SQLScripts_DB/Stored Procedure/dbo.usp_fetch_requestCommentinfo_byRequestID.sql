USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_fetch_requestCommentinfo_byRequestID]    Script Date: 23/09/2022 09:46:01 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE OR ALTER  PROCEDURE  [dbo].[usp_fetch_requestCommentinfo_byRequestID]
	-- Add the parameters for the stored procedure here
	@requestID int
	
AS
BEGIN
	-- SET NOCOUNT ON added to prevent extra result sets from
	SET NOCOUNT ON;
	SELECT Requests.dDate, Requests.Login, Requests.Comments, Requests.UserComments, Requests.Created, Requests.ID, RequestTypes.description, 
    RequestTypes.SendEmails AS SentEmail, LeaveRequestGroups.Description AS GroupDescription, 
    CASE WHEN (sp.DisplayName IS NULL) THEN CASE WHEN (Staff.PreferredForename IS NULL or Staff.PreferredForename = ' ')
	  THEN (Staff.Forename + ' ' + Staff.Surname) ELSE (Staff.PreferredForename + ' ' + Staff.Surname) END
	  ELSE sp.DisplayFirstName + ' ' + sp.DisplayLastName END AS FullName,
    Staff.NetLogin AS Login,
    LeaveRequestGroups.email, LeaveRequestGroups.emailcopiesto
    FROM  Requests (Nolock)
    INNER JOIN RequestTypes (Nolock) ON Requests.RequestType = RequestTypes.ID 
    INNER JOIN LeaveRequestGroups (Nolock) ON RequestTypes.GroupID = LeaveRequestGroups.ID 
    INNER JOIN ScheduledPeople as sp (Nolock) ON sp.ScheduledPersonID = Requests.ScheduledPersonID 
    LEFT OUTER JOIN StaffDetails as Staff (Nolock) ON staff.StaffID = sp.StaffDetailsID
    WHERE (Requests.ID = @requestID)
END
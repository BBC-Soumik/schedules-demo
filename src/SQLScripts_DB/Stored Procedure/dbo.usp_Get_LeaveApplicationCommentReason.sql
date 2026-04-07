USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_Get_LeaveApplicationCommentReason]    Script Date: 03/12/2023 13:58:42 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO

CREATE OR ALTER          PROCEDURE [dbo].[usp_Get_LeaveApplicationCommentReason] 
	@startdate varchar(100),
	@enddate varchar(100),
	@schedulingpersonid int
AS
BEGIN
	-- SET NOCOUNT ON added to prevent extra result sets from
	-- interfering with SELECT statements.
	SET NOCOUNT ON;

		   SELECT distinct la.OfficeComments,
			      Name AS ReasonName , 
				  la.Comments as UserComments,
				  la.LeaveStartTime,
				  la.LeaveEndTime,
				  la.Approved
			 from LeaveApplications  la (nolock)
			INNER JOIN ref_LeaveApplications_Amounts RFL  (nolock) ON RFL.ApplicationID = la.ID
			 LEFT JOIN LeaveExceptionalTypes let  (nolock) on let.ID = RFL.ReasonID
			WHERE la.dDate >= CONVERT(DATETIME,@startdate,102) and dDate <= CONVERT(DATETIME,@enddate,102) 
			  and la.SchedulingPersonID = @schedulingpersonid 
			  and la.Deleted = 0
				
END


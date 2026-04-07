USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[Usp_GetStaffInTeam]    Script Date: 03/05/2023 18:31:18 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
-- =============================================
-- Author:		HCL
-- Create date: 24-05-2022
-- Description:	Used to get staff name and staff number of team
-- =============================================
CREATE OR ALTER   PROCEDURE [dbo].[Usp_GetStaffInTeam] 
	@teamId INT,
	@login VARCHAR(10),
	@sDate VARCHAR(10),
	@eDate VARCHAR(10)
AS
BEGIN
	IF(@login = 0)
	BEGIN
		SELECT DisplayName AS fullname, Sp.ScheduledPersonID FROM ScheduledPeople SP 
		INNER JOIN ScheduledPersonTeam_LINK SPTL ON SPTL.ScheduledPersonID = SP.ScheduledPersonID 
		WHERE (SPTL.TeamID = @teamId) AND SPTL.StartDate <= @eDate AND SPTL.EndDate >= @sDate and IsHomeTeam = 1 
		ORDER BY DisplayName
	END
	ELSE
	BEGIN
		SELECT DisplayName AS fullname FROM ScheduledPeople SP 
		INNER JOIN ScheduledPersonTeam_LINK SPTL ON SPTL.ScheduledPersonID = SP.ScheduledPersonID 
		WHERE (SPTL.TeamID = @teamId) AND SPTL.StartDate <= @eDate AND SPTL.EndDate >= @sDate and IsHomeTeam = 1 
		ORDER BY DisplayName
	END
END

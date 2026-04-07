USE [Allocate7]
GO
/****** Object:  StoredProcedure [dbo].[usp_get_xmaspoints]    Script Date: 03/11/2022 19:13:09 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO
CREATE OR ALTER   PROCEDURE [dbo].[usp_get_xmaspoints]
@strScheduledPersonID varchar(max)

AS
BEGIN


SET NOCOUNT ON;

DECLARE	@query  AS NVARCHAR(MAX)

SET @query ='Select X.Points, LOWER(U.NetLogin) AS Login from XmasPoints (nolock) X 
    INNER JOIN ScheduledPeople (nolock) S ON S.ScheduledPersonID=X.ScheduledPersonID
    INNER JOIN Users (nolock) U on U.UserID = S.UserID
    WHERE (X.ScheduledPersonID IN ('+@strScheduledPersonID+'))
    AND U.NetLogin is not null';
	
	exec sp_executesql @query
END
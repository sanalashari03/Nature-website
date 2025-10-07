<?php
	$host_name 		=	"localhost";
	$user_name		=	"root";
	$password		= 	"";
	$database_name	=	"online_blogging_application";


    $database_driver = new mysqli_driver();
	$database_driver->report_mode = MYSQLI_REPORT_OFF;
	
	$database_connection = mysqli_connect($host_name, $user_name, $password, $database_name);

	if(mysqli_connect_errno())
	{
		echo "<p><b style='color: lightgreen'><b>Database Connection Problem!...</b></p>";
		echo "<p><b style='color: lightgreen'><b>Error Code: </b>".mysqli_connect_errno()."</p>";
		echo "<p><b style='color: lightgreen'><b>Error Message: </b>".mysqli_connect_error()."</p>";
	}
   if($database_connection)
	{
		@mysqli_set_charset($database_connection, 'utf8mb4');
		@mysqli_query($database_connection, "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
	}
?>
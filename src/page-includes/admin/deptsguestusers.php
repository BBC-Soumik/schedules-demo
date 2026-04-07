<?php
session_start();
include_once '../../function-includes/init.php';
include_once '../../function-includes/adminfunctions.php';
include_once '../../function-includes/genericfunctions.php';

$intDeptID = $_REQUEST['id'];
$strUser = isset($_SESSION['user']['user']) && !empty($_SESSION['user']['user']) ?  $_SESSION['user']['user'] : $_COOKIE['editWeeklyUserNetLogin'];
$intSysAdmin = GetIsSysAdmin($strUser);

// ###################################################################### Get the departments this user can administer.....
$arrAdminDepts = GetAdminDepts($strUser, 1);
$arrGuestsInDepartment = GetGuestsInDepartment($intDeptID);

$arrGuestsAvailable = GetGuestsAvailable($intDeptID);


echo '<div class="tableheadersmall medtextboldcentre" style="position: relative; width:100%">'; 
echo '<br>Guest Department Administration for \''.$arrAdminDepts[$intDeptID]["Description"].'\'<br>
      Guest Users are people who are not in \'Grey Allocate\'<br>
      Once a user is added to the Department you can assign permissions to them..
      <br>Double-Click in the list on the right to add staff. Double-Click on the Name in the left table to remove someone.<br><br>';

  echo '<div class="DutyCellBottomLeft" onclick="javascript:NewGuestUser()";>';
  echo '<table>';
  echo '<tr>';
  echo '<td align="right">&nbsp;&nbsp;Add New&nbsp;</td>';
  echo '<td>';
  echo '<img border="0" src="images/button_add.png" width="30px" height="30px"></img>';
  echo '</td>';
  echo '</tr>';
  echo '</table>';
  echo '</div>';    
echo '</div>';


echo '<div style="width:1090px; height:1000px; position: absolute; left:20px; top:135px">';
  echo '<table class="tablesmall compact stripe" id="gueststable">';
  echo '<thead>';
  echo '<tr>';
  echo '<th title="Entered from \'Add New\'at the top of \'Available Guest Users\'">';
  echo 'Name';
  echo '</th>';
  echo '<th title="Entered from \'Add New\'at the top of \'Available Guest Users\'">';
  echo 'User Name';
  echo '</th>';
  echo '<th  title="Manually set here, and also can be set by the individual on their My Setup tab under Admin<br>It is used for two things:<br>&bull; The icons on the home page, and the equivalent shortcuts under the Allocations menu<br>&bull; If the person is scheduled in more than one department it sets the My options under the Allocations menu">';
  echo 'Default';
  echo '</th>';
  echo '<th  title="Gives Shiftleader permissions to the user:<br>&bull; Gives access to the Shiftleaders menu under Admin<br>
        &bull; Allows editing of Daily Allocations<br>&bull; Allows viewing of Person Comments as published from Grey Allocate or updated in the Daily View on the website<br>
        &bull; Allows user to see and use the Grid Checks boxes on the Daily View<br>
	      &bull; Allows user to see extra days in the Daily View which are only available to those with Shiftleader permissions and above">';
  echo 'Leader';
  echo '</th>';
  echo '<th title="&bull; Gives user permission to edit skills and use the Allocate Helper<br>
                   &bull; Shows Allocate Helper menu item<br>
                   &bull; Shows Skills Admin menu item">';
  echo 'Skills Admin';
  echo '</th>';
  echo '<th title="Gives Scheduler permissions to the user. These are to do with Leave and Request administration. When first giving Scheduler permissions, there is no visible change. It is only when the Scheduler is set up to administrate one or more Leave/Request Groups that they are then presented with the following menu items and associated functionalities<br> 
                   &bull; Under Leave menu: allows user to view and use Leave By Week (Admin) and Leave Admin menu items<br>
                   &bull; Under Requests & Locks: allows user to view and use Requests Admin menu item<br>
                   &bull; Under Admin menu: allows user to view Setup -> Leave & Request Groups READ ONLY, except for the Staff and Percentages tab<br>
                   &bull; Under Admin -> Setup -> Leave & Request Groups -> Staff & Percentages: allows user to add new people into a Leave/Request Group, or remove them from one<br>
                   &bull; Under Admin -> Setup: allows user to view Moves, FTCs & FWAs READ ONLY">';
  echo 'Sched<br>uler';
  echo '</th>';
  echo '<th title="Gives Department Admin permissions to the user. It is possible for a user to have Departmental Admin permissions for more than one Department. These are to do with four main areas, and the relationship between each Grey Allocate Department and the website:<br>1) the way the Department is configured within the website,<br>2) the way in which that department\'s Leave and Request Groups are configured within the website,<br>3) the website permissions of users within that Department,<br>4) the support network - mentors, appraiser and managers - within that Department. These are administered via the following functionality, all under the Admin -> Setup menu<br>
                   &bull; Allows user to view and use all functionality within the Departments & Staff menu item<br>
                   &bull; Allows user to view and use all functionality within the Leave & Request Groups menu item<br>
                   &bull; Allows user to view and use all functionality within the Moves, FTCs & FWAs menu item<br>
                   &bull; Allows user to view and use all functionality within the Staff Support menu item">';
  echo 'Dept Admin';
  echo '</th>';   
  echo '<th title="Allows the user to view and use Reports under the Admin menu">';
  echo 'Show Rpts';
  echo '</th>';  
  echo '<th title="Allows the user to be added to a list of Managers within the Department">';
  echo 'Is Mgr';
  echo '</th>'; 
  echo '<th title="Allows the user to be added to a list of Appraisers within the Department">';
  echo 'Is App';
  echo '</th>';
  echo '<th title="Allows the user to be added to a list of Mentors within the Department">';
  echo 'Is Mentor';
  echo '</th>';
  echo '<th>';
  echo 'History';
  echo '</th>';
  echo '</tr>';
  echo '</thead>';

  echo '<tbody>';
  if (isset($arrGuestsInDepartment)) {
    foreach ($arrGuestsInDepartment as $strLogin => $arrStaffDetails) {
    
    //print_r($arrStaffDetails);
    
      echo '<tr>'; 
      echo '<td ondblclick="javascript:RemoveUserFromDept(\''.$strLogin.'\');" class="handcursor">';
      echo utf8_encode($arrStaffDetails['Surname'].', '.$arrStaffDetails['Forename']);
      echo '</td>';
      echo '<td ondblclick="javascript:RemoveUserFromDept(\''.$strLogin.'\');" class="handcursor">';
      echo $strLogin;
      echo '</td>';
           
      // Default Department
      echo '<td align="center">';      
      if ($arrStaffDetails["Default"] == 1) {
        echo '<span style="display:none">1</span><img border="0" src="../images/green_tick.png" width="12px" height="12px">';    
      }
      else {
        echo '<span style="display:none">0</span><img onclick="javascript:EditAtributes(\''.$strLogin.'\', 0, 0);" border="0" src="../images/red_cross.png" class="handcursor" width="12px" height="12px">';    
      }
      echo '</td>'; 
      
      // is Shift Leader
      echo '<td align="center">';      
      if ($arrStaffDetails["isShiftLeader"] == 1) {
        echo '<span style="display:none">1</span><img onclick="javascript:EditAtributes(\''.$strLogin.'\', 3, 0);" border="0" src="../images/green_tick.png" class="handcursor" width="12px" height="12px">';    
      }
      else {
        echo '<span style="display:none">0</span><img onclick="javascript:EditAtributes(\''.$strLogin.'\', 3, 1);" border="0" src="../images/red_cross.png" class="handcursor" width="12px" height="12px">';    
      }
      echo '</td>';
      
      // is Skills Admin
      echo '<td align="center">';      
      if ($arrStaffDetails["isSkillsAdmin"] == 1) {
        echo '<span style="display:none">1</span><img border="0" onclick="javascript:EditAtributes(\''.$strLogin.'\', 2, 0);" src="../images/green_tick.png" class="handcursor" width="12px" height="12px">';    
      }
      else {
        echo '<span style="display:none">0</span><img onclick="javascript:EditAtributes(\''.$strLogin.'\', 2, 1);" border="0" src="../images/red_cross.png" class="handcursor" width="12px" height="12px">';    
      }
      echo '</td>';



      // is Scheduler
      echo '<td align="center">';      
      if ($arrStaffDetails["isScheduler"] == 1) {
        echo '<span style="display:none">1</span><img onclick="javascript:EditAtributes(\''.$strLogin.'\', 4, 0);" border="0" src="../images/green_tick.png" class="handcursor" width="12px" height="12px">';    
      }
      else {
        echo '<span style="display:none">0</span><img onclick="javascript:EditAtributes(\''.$strLogin.'\', 4, 1);" border="0" src="../images/red_cross.png" class="handcursor" width="12px" height="12px">';    
      }
      echo '</td>';
      // Are they an admin
      echo '<td align="center">';      
      if ($arrStaffDetails["Admin"] == 1) {
        if ($intSysAdmin == 1) {
          echo '<span style="display:none">1</span><img onclick="javascript:EditAtributes(\''.$strLogin.'\', 8, 0);" border="0" src="../images/green_tick.png" class="handcursor" width="12px" height="12px">';    
        }
        else {
          echo '<span style="display:none">1</span><img border="0" src="../images/green_tick.png" width="12px" height="12px">';    
        }
      }
      else {
        if ($intSysAdmin == 1) {      
          echo '<span style="display:none">0</span><img onclick="javascript:EditAtributes(\''.$strLogin.'\', 8, 1);" border="0" src="../images/red_cross.png" class="handcursor" width="12px" height="12px">';    
        }
        else {
          echo '<span style="display:none">0</span><img border="0" src="../images/red_cross.png" width="12px" height="12px">';            
        }
      }
      echo '</td>';
      
      // Advanced Reports
      echo '<td align="center">';      
      if ($arrStaffDetails["ShowReports"] == 1) {
        echo '<span style="display:none">1</span><img onclick="javascript:EditAtributes(\''.$strLogin.'\', 7, 0);" border="0" src="../images/green_tick.png" class="handcursor" width="12px" height="12px">';    
      }
      else {
        echo '<span style="display:none">0</span><img onclick="javascript:EditAtributes(\''.$strLogin.'\', 7, 1);" border="0" src="../images/red_cross.png" class="handcursor" width="12px" height="12px">';    
      }
      echo '</td>'; 

      // is Manager
      echo '<td align="center">';      
      if ($arrStaffDetails["isManager"] == 1) {
        echo '<span style="display:none">1</span><img onclick="javascript:EditAtributes(\''.$strLogin.'\', 10, 0);" border="0" src="../images/green_tick.png" class="handcursor" width="12px" height="12px">';    
      }
      else {
        echo '<span style="display:none">0</span><img onclick="javascript:EditAtributes(\''.$strLogin.'\', 10, 1);" border="0" src="../images/red_cross.png" class="handcursor" width="12px" height="12px">';    
      }
      echo '</td>';
      
      // is Appraiser
      echo '<td align="center">';      
      if ($arrStaffDetails["isAppraiser"] == 1) {
        echo '<span style="display:none">1</span><img onclick="javascript:EditAtributes(\''.$strLogin.'\', 1, 0);" border="0" src="../images/green_tick.png" class="handcursor" width="12px" height="12px">';    
      }
      else {
        echo '<span style="display:none">0</span><img onclick="javascript:EditAtributes(\''.$strLogin.'\', 1, 1);" border="0" src="../images/red_cross.png" class="handcursor" width="12px" height="12px">';    
      }
      echo '</td>';

      // is Mentor
      echo '<td align="center">';      
      if ($arrStaffDetails["isMentor"] == 1) {
        echo '<span style="display:none">1</span><img onclick="javascript:EditAtributes(\''.$strLogin.'\', 9, 0);" border="0" src="../images/green_tick.png" class="handcursor" width="12px" height="12px">';    
      }
      else {
        echo '<span style="display:none">0</span><img onclick="javascript:EditAtributes(\''.$strLogin.'\', 9, 1);" border="0" src="../images/red_cross.png" class="handcursor" width="12px" height="12px">';    
      }
      echo '</td>';
                  
      echo '<td align="center">';    
      ShowInfoHistory ($strLogin);
      echo '</td>';  
                        
      echo '</tr>';
    }
  }
echo '</tbody>';
echo '</table>';  
echo '</div>';
echo '<div style="width:425px; height:1000px; position: absolute; left:1120px; top: 135px">';
/*
echo '<div class="tableheadersmall medtextboldcentre" style="position: relative; width:100%">'; 

  echo '<table width="100%">';
  echo '<tr>';
  echo '<td align="left">Available Guest Users</td>';
  echo '<td align="right">&nbsp;&nbsp;Add New&nbsp;</td>';
  echo '<td class="handcursor" onclick="javascript:NewGuestUser()";>';
  echo '<img border="0" src="images/button_add.png" width="30px" height="30px"></img>';
  echo '</td>';
  echo '</tr>';
  echo '</table>';
  echo '</div>';  

*/


  // The staff that can be added....

  echo '<table class="tablesmall compact stripe" id="guestsavailabletable">';
  echo '<thead>';
  echo '<tr>';
  echo '<th>';
  echo 'Name';
  echo '</th>';
  echo '<th>';
  echo 'Login';
  echo '</th>';
  echo '</tr>';
  echo '</thead>';

  echo '<tbody>'; 
  
  if (isset($arrGuestsAvailable)) {
    foreach ($arrGuestsAvailable as $strLogin => $arrGuest) {  
      echo '<tr ondblclick="javascript:AddUserToDept(\''.$strLogin.'\');" class="handcursor">';
      if ($arrGuest['isInAllocate'] != 0) {
        echo '<td class="pinkeven">';
      }
      else {
        echo '<td>';
      }
      echo utf8_encode($arrGuest['Name']);
      echo '</td>';
      if ($arrGuest['isInAllocate'] == 1) {
        echo '<td class="pinkeven">';
      }
      else {
        echo '<td>';
      }
      echo $strLogin;
      echo '</td>';    
      echo '</tr>';
    }
  }
  echo '</tbody>';
  echo '</table>';
echo '</div>';

?>

<script type="text/javascript">

$(document).ready( function () {
  var gueststable = $("#gueststable").DataTable({
    paging: false,
    destroy: true,
    scrollY: 1000,
    info:     false,
    stateSave: true,
    deferRender: true,
    order: [0],
    autoWidth: false,
    "initComplete": function( settings, json ) {
      ResizeGuestDeptTables();
      $('#loading').hide();
    }     
  });
  yadcf.init(gueststable, [
    {column_number: 0,
       filter_type: 'text'
    },
    {column_number: 1,
      filter_type: 'text'
    },
  ]);
  if ( $.cookie("gueststable") !== null ) {
    scrollPos = $.cookie("gueststable");
    $('#gueststable').closest('.dataTables_scrollBody').scrollTop(scrollPos);      
  };
      
  var guestsavailabletable = $("#guestsavailabletable").DataTable({
    paging: false,
    destroy: true,
    scrollY: 1000,
    info:     false,
    stateSave: true,
    deferRender: true,
    order: [0],
    autoWidth: false,
    "initComplete": function( settings, json ) {
      ResizeGuestDeptTables();
      $('#loading').hide();
    }    
  });
  yadcf.init(guestsavailabletable, [
    {column_number: 0,
       filter_type: 'text'
    },
    {column_number: 1,
      filter_type: 'text'
    },
    ]);
  if ( $.cookie("guestsavailabletable") !== null ) {
    scrollPos = $.cookie("guestsavailabletable");
    $('#guestsavailabletable').closest('.dataTables_scrollBody').scrollTop(scrollPos);      
  };
  $('#admindeptstabs').height(600);
  $('[title]').qtip({
      position: {
        my: 'top center',
        at: 'bottom center',
        viewport: $(window)
    },
    style: 'qtip-rounded qtip-shadow qtip-light'
  });  
})

$('#gueststable').closest('.dataTables_scrollBody').on('scroll', function() { 
  var currpos = $('#gueststable').closest('.dataTables_scrollBody').scrollTop();
  $.cookie("gueststable", currpos);
});

$('#guestsavailabletable').closest('.dataTables_scrollBody').on('scroll', function() { 
  var currpos = $('#guestsavailabletable').closest('.dataTables_scrollBody').scrollTop();
  $.cookie("guestsavailabletable", currpos);
});



function EditAtributes(LogIn, ActionType, Action) {
  if ('<?php echo $strUser?>' == LogIn && <?php echo $intSysAdmin?> == 0) {
    $( "#dialog-no-edit" ).dialog(
      {
      width: 600,
      buttons: {
        "Cancel": function() {
          $( this ).dialog( "close" );
        }
      }
    });
  }
  else {
    $.post("page-includes/admin/deptschangestaffstatus.php", {
    login: LogIn,
    actiontype: ActionType,
    action: Action,
    department: <?php echo $intDeptID?>
    },
    function(data,status){
      ShowGuestsThisDepartment(<?php echo $intDeptID?>)
     }
    )
  }
}
function AddUserToDept (LogIn) {
  $.post("page-includes/admin/deptsadduser.php", {
  login: LogIn,
  department: <?php echo $intDeptID?>
  },
  function(data,status){
    ShowGuestsThisDepartment(<?php echo $intDeptID?>)
   }
  )
}

function RemoveUserFromDept (LogIn) {
  $( "#dialog-SA-Remove" ).dialog({
    width:600,
    buttons: {
      "Yes": function() {
        $( this ).dialog( "close" );
        $.post("page-includes/admin/deptsremoveuser.php", {
        login: LogIn,
        department: <?php echo $intDeptID?>
        },
        function(data,status){
          ShowGuestsThisDepartment(<?php echo $intDeptID?>)
         }
        )
      },
      "No": function() {
        $( this ).dialog( "close" );
      },
    }
  });
}
function NewGuestUser() {
  $.post("page-includes/admin/addnewguestuser.php", {
    departmentid: <?php echo $intDeptID?>
  },
  function(data,status){
	  $.facebox(data);
  })
}

$(window).resize(function() {
  ResizeGuestDeptTables();
})

function ResizeGuestDeptTables () {
  var offset = ($("#gueststable").offset().top);
  var windowheight = $(window).height() - offset - 30;
  $('.dataTables_scrollBody').height((windowheight));
}
</script>
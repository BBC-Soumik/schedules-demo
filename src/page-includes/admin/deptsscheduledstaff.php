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
$arrBreakTypes = GetBreaksTypes();
$intDefaultBreakID = GetDefaultBreakID($intDeptID);

$arrColours = GetNameColours();
$arrContratTypes = GetContractTypes();
$arrUsers = GetStaffInDepartment($intDeptID);

$arrSCMappings = GetSortCodeMappingByTeam($intDeptID);


if ($intDeptID > 0) {
  echo '<div class="tableheadersmall medtextboldcentre" style="position: relative; width:100%">'; 
  echo '<br>Department Administration for \''.$arrAdminDepts[$intDeptID]["Description"].'\'<br>
        Scheduled Staff are people scheduled in \'Grey Allocate\' within the department you selected.<br>Staff added in \'Grey\' Allocate will automatically appear here providing they have a Network ID.<br>
        Staff who have no Network Login in Allocate will not appear here.
        <br>';
        if (isset($arrBreakTypes[$intDefaultBreakID])) {
          echo 'The Default Breaks Type is \''.$arrBreakTypes[$intDefaultBreakID]['Description'].'\'<br><br>';
        }
        else {
          echo 'There is no Default Breaks Type defined<br><br>';
        }        
  echo '</div>'; 
}
else {
  echo '<div class="tableheadersmall medtextboldcentre" style="position: relative; width:100%">'; 
  echo '<br>Scheduled Staff - Department Administration for \''.$arrAdminDepts[$intDeptID]["Description"].'\'<br>
        This Department is assigned to ScheduAll Staff.<br>
        <br>Double-Click in the list on the right to add staff. Double-Click on the Name in the left table to remove someone.<br>';
        if (isset($arrBreakTypes[$intDefaultBreakID])) {
          echo 'The Default Breaks Type is \''.$arrBreakTypes[$intDefaultBreakID]['Description'].'\'<br><br>';
        }
        else {
          echo 'There is no Default Breaks Type defined<br><br>';
        }
  echo '<div class="DutyCellBottomLeft handcursor" onclick="javascript:AddUser();">';
  echo '<table>';
  echo '<tr>';
  echo '<td align="right">&nbsp;&nbsp;Add Person&nbsp;</td>';
  echo '<td>';
  echo '<img border="0" src="images/button_add.png" width="30px" height="30px"></img>';
  echo '</td>';
  echo '</tr>';
  echo '</table>';
 echo '</div>';       
        
  echo '</div>';
  //
}
//echo '<div style="width:2500px; position: absolute; overflow:scroll; left:20px; top:145px">';
//The table containing the people

  echo '<table class="tablesmall compact stripe" id="userdepttable">';
  echo '<thead>';
  echo '<tr>';
  echo '<th title="From Grey Allocate">';
  echo 'Name';
  echo '</th>';
  echo '<th title="From Grey Allocate">';
  echo 'Staff Number';
  echo '</th>';
  echo '<th  title="From Grey Allocate">';
  echo 'User Name';
  echo '</th>';
  echo '<th  title="From Grey Allocate">';
  echo 'SortCode';
  echo '</th>';
  echo '<th  title="Manually enter here">';
  echo 'Team';
  echo '</th>';
  echo '<th  title="Manually enter here">';
  echo 'Contract';
  echo '</th>';
  echo '<th  title="Manually enter here">';
  echo 'Breaks Type';
  echo '</th>';  
  echo '<th title="Manually enter here">';
  echo 'EFT';
  echo '</th>';
  if ($intDeptID > 0) {    
    echo '<th title="For this person, do not show anything beyond published weeks.<br>When this is left unticked, the person\'s underlying rota pattern is shown further into the future, beyond any published weeks">';
    echo 'Rota';
    echo '</th>';    
  }  
  echo '<th  title="Manually set here.<br>Affects the Daily, Weekly and Multi Week views.">';
  echo 'Name Colour';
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
  echo 'Is Appr';
  echo '</th>';
  echo '<th title="Allows the user to be added to a list of Mentors within the Department">';
  echo 'Is Mentor';
  echo '</th>';
       
  echo '<th>';
  echo 'Info<br>/History';
  echo '</th>';
  echo '</tr>';
  echo '</thead>';

  echo '<tbody>';
  if (isset($arrUsers)) {
    foreach ($arrUsers as $strLogin => $arrStaffDetails) {
      echo '<tr>';
      // Can Remove them or not?
      if ($intDeptID > 0) {      
        echo '<td>';
        echo utf8_encode($arrStaffDetails['Surname'].", ".$arrStaffDetails['Forename']);
        echo '</td>';
        echo '<td>';
        echo $arrStaffDetails['StaffNumber'];
        echo '</td>';
        echo '<td>';
        echo $strLogin;
        echo '</td>';
        echo '<td>';
        echo utf8_encode($arrStaffDetails['SortCode']);
        echo '</td>';
      }
      else {
    
        echo '<td ondblclick="javascript:RemoveSUAUserFromDept(\''.$strLogin.'\');" class="handcursor">';
        echo '<img class="handcursor" onclick="javascript:EditUser(\''.$strLogin.'\');" border="0" src="../images/edit.gif" width="12px" height="12px">&nbsp;';        
        echo utf8_encode($arrStaffDetails['Surname'].", ".$arrStaffDetails['Forename']);
        echo '</td>';
        echo '<td ondblclick="javascript:RemoveSUAUserFromDept(\''.$strLogin.'\');" class="handcursor">';
        echo $arrStaffDetails['StaffNumber'];
        echo '</td>';
        echo '<td ondblclick="javascript:RemoveSUAUserFromDept(\''.$strLogin.'\');" class="handcursor">';
        echo $strLogin;
        echo '</td>';
        echo '<td ondblclick="javascript:RemoveSUAUserFromDept(\''.$strLogin.'\');" class="handcursor">';
        echo utf8_encode($arrStaffDetails['SortCode']);
        echo '</td>';        
      }

      //Team (Mapping)//
      $intSortCodeMappingID = $arrStaffDetails['SortCodeMappingID'];
      if (isset($arrSCMappings[$intSortCodeMappingID])) {
        $strSCMappingDesc = $arrSCMappings[$intSortCodeMappingID]['Description'];
      }
      else {
        $strSCMappingDesc = 'Undefined';
      }
      echo '<td><span style="display:none">'.$strSCMappingDesc.'</span>';
      echo '<select style="width:100px;" size="1" name="SortCodeMappingID" onchange="javascript:ChangeSCMapping(\''.$strLogin.'\',value)";>';
      echo '<option value="0">Undefined</option>'; 
      if (isset($arrSCMappings)) {
        foreach ($arrSCMappings as $intKey => $arrSCMapping) {
          if ($intSortCodeMappingID == $intKey) {
           echo '<option value="'.$intKey.'" selected>'.$arrSCMapping['Description'].'</option>';  
         }
         else {
           echo '<option value="'.$intKey.'">'.$arrSCMapping['Description'].'</option>';
          }
        }
      }
      echo '</select>';
      echo '</td>';
            
      //$arrContratTypes//
      $intContractType = $arrStaffDetails['ContractTypeID'];
      echo '<td><span style="display:none">'.$arrContratTypes[$intContractType].'</span>';
      echo '<select  style="width:70px;" size="1" name="ContractTypeID" onchange="javascript:ChangeContract(\''.$strLogin.'\',value)";>';
      if (isset($arrContratTypes)) {
        foreach ($arrContratTypes as $intKey => $strValue) {
          if ($intContractType == $intKey) {
           echo '<option value="'.$intKey.'" selected>'.$strValue.'</option>';  
         }
          else {
            echo '<option value="'.$intKey.'">'.$strValue.'</option>';
          }
        }
      }
      echo '</select>';
      echo '</td>';
      
      echo '<td onclick="javascript:EditBreakForUser(\''.$strLogin.'\');" class="handcursor">';
      if (isset($arrBreakTypes[$arrStaffDetails['BreaksType']])) {
        echo $arrBreakTypes[$arrStaffDetails['BreaksType']]['Description'];
      }
      else {
        if ($intDefaultBreakID == 0) {
          echo 'Not Set';
        }
        else {
          echo 'Default';
        }
      
      }
      echo '</td>'; 
      echo '<td onclick="javascript:EditEFT(\''.$strLogin.'\')" class="handcursor">';
      echo round(($arrStaffDetails['EFT']), 3);
      echo '</td>';
      if ($intDeptID > 0) {
        echo '<td align="center">'; 
        echo '<select style="width:100px;" size="1" name="SortCodeMappingID" onchange="javascript:EditAtributes(\''.$strLogin.'\', 11, value)";>';
        foreach ($arrRotaHide as $intKey => $strRotaStatus) {
          if ($arrStaffDetails["HideRota"] == $intKey) {
           echo '<option value="'.$intKey.'" selected>'.$strRotaStatus.'</option>';  
         }
         else {
           echo '<option value="'.$intKey.'">'.$strRotaStatus.'</option>';
          }
        }
        echo '</select>';
        echo '</td>';
      }          
      $strCurrentColour = $arrStaffDetails['TextColour'];  
      echo '<td>';
      echo '<select  style="width:70px; font-weight:bold; background-color:#CCCCCC; color:'.$strCurrentColour.'" size="1" name="Colours" onchange="javascript:ChangeStaffColour(\''.$strLogin.'\',value)";>';
      if (isset($arrColours)) {
        foreach ($arrColours as $intKey => $strValue) {
          if ($strCurrentColour == $strValue) {
            echo '<option value="'.$strValue.'" style="font-weight:bold; color:'.$strValue.'" selected>'.$arrStaffDetails['Forename'].'</option>';  
          }
          else {
            echo '<option value="'.$strValue.'" style="font-weight:bold; color:'.$strValue.'">'.$arrStaffDetails['Forename'].'</option>';
          }
        }
      }
      echo '</select>';
      echo '</td>';
         
      // Default Department
      echo '<td align="center">';      
      if ($arrStaffDetails["Default"] == 1) {
        echo '<span style="display:none">1</span><img  class="handcursor" border="0" src="../images/green_tick.png" width="12px" height="12px">';    
      }
      else {
        echo '<span style="display:none">0</span><img  class="handcursor" onclick="javascript:EditAtributes(\''.$strLogin.'\', 0, 0);" border="0" src="../images/red_cross.png" width="12px" height="12px">';    
      }
      echo '</td>';      

      // is Shift Leader
      echo '<td align="center">';      
      if ($arrStaffDetails["isShiftLeader"] == 1) {
        echo '<span style="display:none">1</span><img class="handcursor" onclick="javascript:EditAtributes(\''.$strLogin.'\', 3, 0);" border="0" src="../images/green_tick.png" width="12px" height="12px">';    
      }
      else {
        echo '<span style="display:none">0</span><img class="handcursor" onclick="javascript:EditAtributes(\''.$strLogin.'\', 3, 1);" border="0" src="../images/red_cross.png" width="12px" height="12px">';    
      }
      echo '</td>';

      // is Skills Admin
      echo '<td align="center">';      
      if ($arrStaffDetails["isSkillsAdmin"] == 1) {
        echo '<span style="display:none">1</span><img class="handcursor" border="0" onclick="javascript:EditAtributes(\''.$strLogin.'\', 2, 0);" src="../images/green_tick.png" width="12px" height="12px">';    
      }
      else {
        echo '<span style="display:none">0</span><img class="handcursor" onclick="javascript:EditAtributes(\''.$strLogin.'\', 2, 1);" border="0" src="../images/red_cross.png" width="12px" height="12px">';    
      }
      echo '</td>';

      // is Scheduler
      echo '<td align="center">';      
      if ($arrStaffDetails["isScheduler"] == 1) {
        echo '<span style="display:none">1</span><img class="handcursor" onclick="javascript:EditAtributes(\''.$strLogin.'\', 4, 0);" border="0" src="../images/green_tick.png" width="12px" height="12px">';    
      }
      else {
        echo '<span style="display:none">0</span><img class="handcursor" onclick="javascript:EditAtributes(\''.$strLogin.'\', 4, 1);" border="0" src="../images/red_cross.png" width="12px" height="12px">';    
      }
      echo '</td>';

      // Are they an admin
      echo '<td align="center">';      
      if ($arrStaffDetails["Admin"] == 1) {
        if ($intSysAdmin == 1) {
          echo '<span style="display:none">1</span><img class="handcursor" onclick="javascript:EditAtributes(\''.$strLogin.'\', 8, 0);" border="0" src="../images/green_tick.png" width="12px" height="12px">';    
        }
        else {
          echo '<span style="display:none">1</span><img border="0" src="../images/green_tick.png" width="12px" height="12px">';    
        }
      }
      else {
        if ($intSysAdmin == 1) {      
          echo '<span style="display:none">0</span><img class="handcursor" onclick="javascript:EditAtributes(\''.$strLogin.'\', 8, 1);" border="0" src="../images/red_cross.png" width="12px" height="12px">';    
        }
        else {
          echo '<span style="display:none">0</span><img border="0" src="../images/red_cross.png" width="12px" height="12px">';            
        }
      }
      echo '</td>';
            
      // Advanced Reports
      echo '<td align="center">';      
      if ($arrStaffDetails["ShowReports"] == 1) {
        echo '<span style="display:none">1</span><img class="handcursor" onclick="javascript:EditAtributes(\''.$strLogin.'\', 7, 0);" border="0" src="../images/green_tick.png" width="12px" height="12px">';    
      }
      else {
        echo '<span style="display:none">0</span><img class="handcursor" onclick="javascript:EditAtributes(\''.$strLogin.'\', 7, 1);" border="0" src="../images/red_cross.png" width="12px" height="12px">';    
      }
      echo '</td>'; 
      
      // is Manager
      echo '<td align="center">';      
      if ($arrStaffDetails["isManager"] == 1) {
        echo '<span style="display:none">1</span><img class="handcursor" onclick="javascript:EditAtributes(\''.$strLogin.'\', 10, 0);" border="0" src="../images/green_tick.png" width="12px" height="12px">';    
      }
      else {
        echo '<span style="display:none">0</span><img class="handcursor" onclick="javascript:EditAtributes(\''.$strLogin.'\', 10, 1);" border="0" src="../images/red_cross.png" width="12px" height="12px">';    
      }
      echo '</td>';
      
      // is Appraiser
      echo '<td align="center">';      
      if ($arrStaffDetails["isAppraiser"] == 1) {
        echo '<span style="display:none">1</span><img class="handcursor" onclick="javascript:EditAtributes(\''.$strLogin.'\', 1, 0);" border="0" src="../images/green_tick.png" width="12px" height="12px">';    
      }
      else {
        echo '<span style="display:none">0</span><img class="handcursor" onclick="javascript:EditAtributes(\''.$strLogin.'\', 1, 1);" border="0" src="../images/red_cross.png" width="12px" height="12px">';    
      }
      echo '</td>';

      // is Mentor
      echo '<td align="center">';      
      if ($arrStaffDetails["isMentor"] == 1) {
        echo '<span style="display:none">1</span><img class="handcursor" onclick="javascript:EditAtributes(\''.$strLogin.'\', 9, 0);" border="0" src="../images/green_tick.png" width="12px" height="12px">';    
      }
      else {
        echo '<span style="display:none">0</span><img class="handcursor" onclick="javascript:EditAtributes(\''.$strLogin.'\', 9, 1);" border="0" src="../images/red_cross.png" width="12px" height="12px">';    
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
?>

<script type="text/javascript">

$(document).ready( function () {
  var table = $("#userdepttable").DataTable({
  paging: false,
  destroy: true,
  scrollY: 400,
  info: false,
  stateSave: true,
  deferRender: true,
  "initComplete": function( settings, json ) {
    ResizeUserDeptTable();
    $('#loading').hide();
  } 
  });

  yadcf.init(table, [
    {column_number: 0,
      filter_type: 'text'
    },
    {column_number: 3,
      filter_type: 'text'
    },
  ]);

  if ( $.cookie("userdepttable") !== null ) {
    scrollPos = $.cookie("userdepttable");
    $('#userdepttable').closest('.dataTables_scrollBody').scrollTop(scrollPos);      
  };

  $('[title]').qtip({
      position: {
        my: 'top center',
        at: 'bottom center',
        viewport: $(window)
    },
    style: 'qtip-rounded qtip-shadow qtip-light'
  });   
})

$('#userdepttable').closest('.dataTables_scrollBody').on('scroll', function() { 
  var currpos = $('#userdepttable').closest('.dataTables_scrollBody').scrollTop();
  $.cookie("userdepttable", currpos);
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
      ShowStaffThisDepartment(<?php echo $intDeptID?>)
     }
    )
  }  
}

function ChangeContract(login, contract) {
  $.post("page-includes/admin/depts-update-staff-contract.php", {
    login: login,
    contract: contract,
    department: <?php echo $intDeptID?>
  },
  function(data,status){
    ShowStaffThisDepartment(<?php echo $intDeptID?>);
  });
}


function ChangeSCMapping(login, team) {
  $.post("page-includes/admin/depts-update-staff-team.php", {
    login: login,
    team: team,
    department: <?php echo $intDeptID?>
  },
  function(data,status){
    ShowStaffThisDepartment(<?php echo $intDeptID?>);
  });
}


function EditBreakForUser (LogIn) {
  $.post("page-includes/admin/depts-update-staff-breaks.php", {
  login: LogIn,
  department: <?php echo $intDeptID?>,
  },
  function(data,status){
    $.facebox(data);
   }
  )
}

function AddUser () {
  $.post("page-includes/admin/depts-add-user.php", {
  department: <?php echo $intDeptID?>,
  },
  function(data,status){
    $.facebox(data);
   }
  )
}

function ChangeStaffColour(login, colour) {
  $.post("page-includes/admin/depts-update-staff-colour.php", {
    login: login,
    colour: colour,
    department: <?php echo $intDeptID?>
  },
  function(data,status){
    ShowStaffThisDepartment(<?php echo $intDeptID?>);
  });
}

function EditEFT (LogIn) {
  $.post("page-includes/admin/depts-change-eft.php", {
  login: LogIn,
  department: <?php echo $intDeptID?>,
  },
  function(data,status){
    $.facebox(data);
   }
  )
}

function EditUser (LogIn) {
  $.post("page-includes/admin/edituser.php", {
  login: LogIn,
  department: <?php echo $intDeptID?>,
  },
  function(data,status){
    $.facebox(data);
   }
  )
}
   
   
   
   
function RemoveSUAUserFromDept (LogIn) {
  $( "#dialog-SA-Remove" ).dialog({
    width:600,
    buttons: {
      "Yes": function() {
        $( this ).dialog( "close" );
        $.post("page-includes/admin/deptsremoveuser.php", {
          login: LogIn,
          department: <?php echo $intDeptID?>,
          isscheduled: 1
        },
        function(data,status){
          ShowStaffThisDepartment(<?php echo $intDeptID?>)
        })
      },
      "No": function() {
        $( this ).dialog( "close" );
      },
    }
  });
}

$(window).resize(function() {
  ResizeUserDeptTable();
})

function ResizeUserDeptTable () {
  var offset = ($("#userdepttable").offset().top);
  var windowheight = $(window).height() - offset - 40;
  $('.dataTables_scrollBody:has(#userdepttable)').height(windowheight+'px');
  $('#userdepttable').dataTable().fnAdjustColumnSizing(); 
}

</script>
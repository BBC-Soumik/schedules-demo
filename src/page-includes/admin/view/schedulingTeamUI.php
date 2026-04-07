<?php

include_once '../../../function-includes/DB_Functions.php';
include_once '../../../function-includes/testaccess.php';
include_once '../../../class-includes/pageperms.php';
include_once '../../../class-includes/userRolePermissions.php';
include_once '../../../function-includes/genericfunctions.php';


class schedulingTeamUI
{
    /*
    * @Description : Controller function for schedulling team UI.
    * @access : Public
    * @global : Not Applicable
    * @param  : N/A
    * @return : String data
    */
    public $hasProductionGroupAccess = false;

    public function __construct($userRole)
    {
        if(isset($userRole)){
          $this->hasProductionGroupAccess = $userRole;
        }
    }

    private function listingHtml() {
      $html = '<tr><th class="w150">Scheduling Team Name</th>
      <th class="w250">Scheduling Team Description</th>
      <th class="w150">Area Name</th>
      <th class="w150">Default Charge Code</th>
      <th class="w150">Active</th>
      <th class="w100">Default Sickness hours for Allocation</th>
      <th class="w100">Default Duty Duration (Exc Break)</th>
      <th class="w100">Work Time Directive Opt Out</th>
      <th>Check Over Six Days Worked</th>
      <th>Check Over Five Days Worked</th>
      <th>Sign-In</th>
      <th class="w100">Sign-In Days</th>
      <th class="w100">Allow In Building Sign-in</th>
      <th class="w100">Allow Overtime Requests</th>
      <th>Colour Week</th>
      <th>Locks</th>
      <th>Locks Start</th>
      <th>Locks End</th>
      <th class="w100">Locks Week At a Time</th>
      <th>Mask Type</th>
      <th>Mask After</th>
      <th class="w100">Daily View Masking</th>
      <th class="w100">Daily View Masking Days</th>
      <th>Freelancer Masking</th>
      <th>Freelancer Masking Days</th>
      <th>Restricted Editing</th>
      <th class="w100">Number of Days Allowed for Editing</th>
      <th class="w120">Editing Start</th>
      <th class="w120">Editing End</th>
      <th>Weekend Only</th>
      <th class="w100">Lock Current Day on Timer</th>
      <th class="w100">Show Grid Checks</th>
      <th>Show Production View</th>
      <th>Allow Master Duties in Create Duty from Rota</th>
      <th>Show Jobs In Weekly View</th>
      <th class="w100">Auto Import Weeks</th>
      <th class="w100">No. of Auto-import weeks</th>
      <th>Show Christmas Points</th>
      <th class="w100">Default Number of weeks in Rota Pattern</th>
      <th class="w80">Default Rota Start Date</th>
      <th>Current Leave Year</th>
      <th>Selectively Hide Leave</th>
      <th>Show Handovers</th>
      <th class="w100">Staff Availability Report Start Date</th>
      <th>Actions</th></tr>';

      return $html;
    } 

    private function addTeamTabs(){
      $html = '<ul role="tablist" class="ui-tabs-nav ui-corner-all ui-helper-reset ui-helper-clearfix ui-widget-header">
          <li role="tab" tabindex="1"
              class="ui-tabs-tab ui-corner-top ui-state-default ui-tab ui-tabs-active ui-state-active ui-state-focus schedulepersontab notclickable" id="identityTab"
              aria-controls="admindeptstabs-1" aria-labelledby="ui-id-1" aria-selected="true" aria-expanded="true">
              <a onclick="openTab(`identitytab`)" role="presentation" tabindex="1"
                  class="ui-tabs-anchor tablinks " id="ui-id-1">Identity</a>
          </li>
          <li role="tab" tabindex="2"
              class="ui-tabs-tab ui-corner-top ui-state-default ui-tab schedule-person-team schedulepersontab notclickable" id="allocationTab"
              aria-controls="admindeptstabs-2" aria-labelledby="ui-id-2" aria-selected="false"
              aria-expanded="false">
              <a onclick="openTab(`allocationtab`)" role="presentation" tabindex="2"
                  class="ui-tabs-anchor tablinks " id="ui-id-2">Allocations</a>
          </li>
          
          <li role="tab" tabindex="3"
              class="ui-tabs-tab ui-corner-top ui-state-default ui-tab schedule-person-team schedulepersontab notclickable" id="miscellaneousTab"
              aria-controls="admindeptstabs-3" aria-labelledby="ui-id-3" aria-selected="false"
              aria-expanded="false">
              <a onclick="openTab(`miscellaneoustab`)" role="presentation" tabindex="3"
                  class="ui-tabs-anchor tablinks" id="ui-id-3">Miscellaneous</a>
          </li>
      </ul>';
      
      return $html;
    }

    private function identityTabHtml($controlhideinput, $controlhideinput2) {
      $html = '<div id="identitytab" class="tabcontent" style="display: block;">
          <!-- Tab start Content -->
          <table id="identitytable" class="smalltable bluetable resetmargintopbottom" width="100%">
              <tbody>
                  <tr>
                      <td class="lightblue" width="20%"><label for="TeamName">Scheduling Team Name<span id="Addlabelstartdate" class="required">*</span></label></td>
                      <td width="30%">
                          <input id="schedulingTeamName" name="schedulingTeamName" class="widthpopupcontrols" type="text" maxlength="100">
                          <input id="identityTabDone" name="identityTabDone" type="hidden" value=0>
                          <input id="allocationTabDone" name="identityTabDone" type="hidden" value=0>
                          <input id="miscelTabDone" name="identityTabDone" type="hidden" value=0>
                      </td>
                  </tr>
                  
                  <tr>
                      <td class="lightblue" width="20%"><label for="sortcode">Scheduling Team Description </label></td>
                      <td width="30%">
                          <textarea id="schedulingTeamDescription" class="text-area" name="schedulingTeamDescription" type="text" class="widthpopupcontrols" maxlength="500"></textarea>
                      </td>
                  </tr>
                  <tr>
                      <td class="lightblue"><label for="PopupTeam">Area<span id="Addlabelstartdate" class="required">*</span></label></td>
                      <td colspan="3">
                          <select class="ddlTeams select_itemss" name="divisionId" id="divisionId" class="widthpopupcontrols"></select>
                          <input type="text" name="divisionName" class="divName activeclass" id="divisionName" value="" disabled="disabled">
                      </td>
                  </tr>
                      <td class="lightblue" width="20%"><label for="sortcode">Default Charge Code </label></td>
                      <td width="30%">
                          <input id="defaultChargeCode" name="defaultChargeCode" type="text" pattern="[0-9]{1,10}" maxlength="10">
                      </td>
                  </tr>
                  <tr>
                  <td class="lightblue" width="20%"><label for="sortcode">Default Charge Code Description </label></td>
                  <td width="30%">
                      <input id="defaultChargeCodeDesc" name="defaultChargeCodeDesc" type="text"  maxlength="75">
                  </td>
                  </tr>
                  <tr>
                      <td class="lightblue"><label for="PopupTeam">Default Activity Code</label></td>
                      <td colspan="3">
                          <select class="ddlTeams select_itemss" name="defaultActiveCode" id="defaultActiveCode" class="widthpopupcontrols"></select>
                          <input type="text" name="defaultActiveCodeId" class="divName activeclass" id="defaultActiveCode" value="" disabled="disabled">
                      </td>
                  </tr>

                  <tr>
                      <td>Active<span id="Addlabelstartdate" class="required">*</span></td>
                      <td>
                          <input id="isActive" name="isActive" type="checkbox">
                      </td>
                  </tr>
                  <tr>
                      <td colspan="2">
                          <input name="identitysubmit" class="handcursorimageall" id="identitysubmit" type="button" value="Next" ' . $controlhideinput . ' >
                          <!-- <input name="identitynext" class="handcursorimageall" id="identitynext" type="button" value="Next"> -->
                          <input name="identityclose" class="handcursorimageall cancelschteampopup" id="identityclose" type="button" value="Cancel">
                          <input id="intnewschteamid" type="hidden" value="0">
                      </td>
                  </tr>
              </tbody>
          </table>
      <!--Tab content closes-->
      </div>
      <!-- End Identity Tab -->';

      return $html;
    }
    private function allocationTabHtmlPre() {
      $html = '<div id="allocationtab" class="tabcontent" style="display: none;">
        <table id="rotanewedittable" class="smalltable bluetable" width="100%">
        <tbody>
          <tr>
            <td class="lightblue" id="w-25">
              <label for="PopupTeam">Default Sickness hours for Allocation
                <span id="Addlabelstartdate" class="required">*</span>
              </label>
            </td>
            <td id="w-25">
              <select class="ddlTeams widthallocationcontrols" name="defaultSicknessHoursAllocation" id="defaultSicknessHoursAllocation">
                <option value="1">7 Hours</option>
                <option value="2">Standard Day length from teampay config</option>
                <option value="3">Shift Length (without mealbreaks)</option> 
              </select>
            </td>
            <td class="lightblue" id="w-25">
              <label for="sortcode" id="w-25">Default Duty Duration (Exc Break)
                <span id="Addlabelstartdate" class="required">*</span></label>
            </td>
            <td id="w-25">
              <input id="defaultDutyDuration" name="defaultDutyDuration" type="text" class="widthallocationcontrols" maxlength="5">
            </td>
          </tr>
        </tbody>
      </table>
      <hr>
      <table id="rotanewedittable" class="smalltable bluetable" width="100%">
        <tbody>
          <tr>
            <td class="lightblue" id="w-25">
              <label for="sortcode">Mask Type</label>
            </td>
            <td id="w-25">
              <select class="ddlTeams widthallocationcontrols" name="maskType" id="maskType">
              </select>
            </td>
            <td class="lightblue" id="w-25">
              <label for="sortcode">Mask After</label>
              <span id="Addlabelstartdate" class="required">*</span>
            </td>
            <td id="w-25">
              <input id="maskAfter" name="maskAfter" maxlength="3" type="text" class="widthallocationcontrols">
            </td>
          </tr>
          <tr>
            <td class="lightblue" id="w-25">
              <label for="PopupTeam">Daily View Masking</label>
            </td>
            <td id="w-25">
              <input id="DailyViewMasking" name="DailyViewMasking" type="checkbox">
            </td>
            <td class="lightblue" id="w-25"><label for="PopupTeam">Daily View Masking Days</label>
            </td>
            <td id="w-25">
              <input id="dailyViewMaskingDays" name="dailyViewMaskingDays" maxlength="3" type="text" class="widthallocationcontrols">
            </td>
          </tr>
          <tr>
            <td class="lightblue"><label for="PopupTeam">Freelancer Masking
              </label></td>
            <td>
              <input id="freelancerMasking" name="freelancerMasking" type="checkbox">
            </td>

            <td class="lightblue"><label for="PopupTeam"> Freelancer Masking Days
              </label></td>
            <td>
              <input id="freelancerMaskingDays" name="freelancerMaskingDays" maxlength="3" type="text" class="widthallocationcontrols">
            </td>
          </tr>
        </tbody>
      </table>
      <hr>
      <table id="rotanewedittable" class="smalltable bluetable" width="100%">
        <tr>
          <td class="lightblue" id="w-25">
            <label for="PopupTeam"> Time Restricted </label>
          </td>
          <td id="w-25">
            <input id="restrictedEditing" name="restrictedEditing" type="checkbox">
          </td>
          <td class="lightblue" id="w-25">
            <label for="PopupTeam"> Number of Days Allowed for Editing
            </label>
            <span id="Addlabelstartdate" class="required">*</span>
          </td>
          <td>
            <input id="numberofDaysAllowedEditing" name="numberofDaysAllowedEditing" type="text" maxlength="3" class="widthallocationcontrols">
          </td>
        </tr>
        <tr>
          <td class="lightblue"><label for="PopupTeam">Weekend Only
            </label></td>
          <td>
            <input id="WeekendOnly" name="WeekendOnly" type="checkbox">
          </td>

          <td class="lightblue"><label for="PopupTeam">Editing Start
            </label><span id="Addlabelstartdate" class="required">*</span></td>
          <td>
            <select id="editingStartHour" name="editingStartHour" class="widthallocationcontrolstime"></select>
            : <select id="editingStartMinute" name="editingStartMinute" class="widthallocationcontrolstime"></select>
          </td>
        </tr>
        <tr>
          <td class="lightblue"><label for="PopupTeam"> Lock Current Day on Timer
            </label></td>
          <td>
            <input id="autoLockTodayTimer" name="autoLockTodayTimer" type="checkbox">
          </td>
          <td class="lightblue"><label for="PopupTeam"> Editing End
            </label><span id="Addlabelstartdate" class="required">*</span></td>
          <td>
            <select id="editingEndHour" name="editingEndHour" class="widthallocationcontrolstime"></select>
            : <select id="editingEndMinute" name="editingEndMinute" class="widthallocationcontrolstime"></select>
          </td>
        </tr>
        </tbody>
      </table>
      <hr>
      <table id="rotanewedittable" class="smalltable bluetable" width="100%">
        <tr>
          <td class="lightblue width-25Percent"><label for="PopupTeam">Work Time Directive Opt Out
            </label></td>
          <td colspan="9">
            <input id="workTimeDirectiveOptOut" name="workTimeDirectiveOptOut" type="checkbox">
          </td>
        </tr>
        <tr>
          <td class="lightblue"><label for="PopupTeam"> Check Over Six Days Worked
            </label></td>
          <td>
            <input id="checkOverSixDaysWorked" name="checkOverSixDaysWorked" type="checkbox">
          </td>
        </tr>
        <tr style="display:none;">
          <td class="lightblue"><label for="PopupTeam"> Check Over Five Days Worked
            </label></td>
          <td>
            <input id="checkOverFiveDaysWorked" name="checkOverFiveDaysWorked" type="checkbox" value="0">
          </td>
        </tr>
      </table><hr>';

      return $html;
    }

    private function allocationTabHtml($controlhideinput) {
      $html = $this->allocationTabHtmlPre();
      $html .= '<table id="rotanewedittable" class="smalltable bluetable" width="100%">
          <tr>
            <td class="lightblue" id="w-25">
              <label for="PopupTeam"> Locks</label>
            </td>
            <td id="w-25">
              <input id="locks" name="locks" type="checkbox">
            </td>
            <td class="lightblue">
              <label for="PopupTeam"> Locks Start</label><span id="Addlabelstartdate" class="required">*</span>
            </td>
            <td id="w-25">
              <input id="locksStart" name="locksStart" type="text" maxlength="3" class="widthallocationcontrols">
            </td>
          </tr>
          <tr>
            <td class="lightblue"><label for="PopupTeam"> Locks Week At a Time
              </label></td>
            <td>
              <input id="locksWeekataTime" name="locksWeekataTime" type="checkbox">
            </td>
            <td class="lightblue"><label for="PopupTeam"> Locks End
              </label><span id="Addlabelstartdate" class="required">*</span></td>
            <td>
              <input id="locksEnd" name="locksEnd" type="text" maxlength="3" class="widthallocationcontrols">
            </td>
          </tr>
        </table>
        <hr>
        <table id="rotanewedittable" class="smalltable bluetable" width="100%">
          <tr>
            <td class="lightblue" id="w-25">
              <label for="PopupTeam"> Sign-In</label>
            </td>
            <td colspan="3" id="w-25">
              <input id="signIn" name="signIn" type="checkbox">
            </td>
            <td class="lightblue" id="w-25">
              <label for="PopupTeam"> Sign-In Days</label>
              <span id="Addlabelstartdate" class="required">*</span>
            </td>
            <td colspan="6">
              <input id="signInDays" name="signInDays" type="text" maxlength="3" class="widthallocationcontrols">
            </td>
          </tr>
          <tr>
            <td class="lightblue"><label for="PopupTeam"> Allow In Building Sign-in
              </label></td>
            <td colspan="9">
              <input id="allowInBuilding" name="allowInBuilding" maxlength="3" type="checkbox">
            </td>
          </tr>
        </table>
        <hr>
        <table id="editYearlySettings" class="smalltable bluetable" width="100%">
          <tr>
            <td class="lightblue" id="w-25">
              <label for="PopupTeam"> Show Edit Yearly</label>
            </td>
            <td colspan="3" id="w-25">
              <input id="showEditYearly" name="showEditYearly" type="checkbox">
            </td>
            <td class="lightblue" id="w-25">
              <label for="PopupTeam"> Restrict Delete Duty</label>
            </td>
            <td colspan="6">
              <input id="restrictDeleteDuty" name="restrictDeleteDuty" type="checkbox">
            </td>
          </tr>
          <tr>
            <td class="lightblue"><label for="PopupTeam"> Restrict Apply Rota Pattern</label></td>
            <td colspan="9">
              <input id="restrictApplyRota" name="restrictApplyRota" type="checkbox">
            </td>
          </tr>
        </table>
        <hr>
        <table id="rotanewedittable" class="smalltable bluetable" width="100%">
          <tbody>
            <tr>
              <td class="lightblue" id="w-25">
                <label for="PopupTeam"> Show Grid Checks</label>
              </td>
              <td colspan="9">
                <input id="hasGridChecks" name="hasGridChecks" type="checkbox">
              </td>
            </tr>
            <tr>
              <td class="lightblue" id="w-25">
                <label for="PopupTeam"> Restrict Copy Duty</label>
              </td>
              <td colspan="9">
                <input id="restrictCopyDuty" name="restrictCopyDuty" type="checkbox" checked="checked">
              </td>
            </tr>
            <tr>
              <td class="lightblue">
                <label for="PopupTeam"> Show Production View </label>
              </td>
              <td colspan="9">
                <input id="showProductionView" name="showProductionView" type="checkbox">
              </td>
            </tr>
            <tr>
              <td class="lightblue">
                <label for="createDutyFromRota"> Allow Master Duties in Create Duty from Rota </label>
              </td>
              <td colspan="9">
                <input id="createDutyFromRota" name="createDutyFromRota" type="checkbox">
              </td>
            </tr>
            <tr>
              <td class="lightblue">
                <label for="showJobsInWeeklyView"> Show Jobs In Weekly View </label>
              </td>
              <td colspan="9">
                <input id="showJobsInWeeklyView" name="showJobsInWeeklyView" type="checkbox">
              </td>
            </tr>
            <tr>
              <td class="lightblue">
                <label for="PopupTeam"> Allow Overtime Requests </label>
              </td>
              <td colspan="9">
                <input id="allowOvertimeRequests" name="allowOvertimeRequests" type="checkbox">
              </td>
            </tr>
            <tr>
              <td class="lightblue">
                <label for="PopupTeam"> Colour cells on Weekly/Monthly Views</label>
              </td>
              <td colspan="9">
                <input id="colourWeek" name="colourWeek" type="checkbox">
              </td>
            </tr>
            <tr>
              <td colspan="12">
                <input name="AllocationsBack" id="AllocationsBack" type="button" value="Back">
                <input name="AllocationsSubmit" id="AllocationsSubmit" type="button" value="Next" ' . $controlhideinput . '>
                <!-- <input name="AllocationsNext" id="AllocationsNext" type="button" value="Next"> -->
                <input name="Allocationscancel" class="handcursorimageall cancelschteampopup" id="Allocationscancel" type="button" value="Cancel">
              </td>
            </tr>
          </tbody>
        </table>
      </div>';
      return $html;
    }

    private function miscellaneousTabHtml($controlhideinput) {
      $html = '<div id="miscellaneoustab" class="tabcontent" style="display: none;">
      <!-- Tab start -->
      <table id="miscellaneoustable" class="smalltable bluetable resetmargintopbottom" width="100%">
      <tbody>

          <tr>
              <td class="lightblue" width="30%"><label for="sortcode">Default Number of weeks in Rota Pattern <span id="Addlabelstartdate" class="required">*</span></label></td>
              <td width="30%">
                  <input id="defaultNumberweeksRotaPattern" name="defaultNumberweeksRotaPattern" maxlength="2" type="text" class="widthpopupcontrols">
              </td>
          </tr>
          
          <tr>
              <td>Selectively Hide Leave </td>
              <td>
                  <input id="leaveSelectiveHide" name="leaveSelectiveHide"  type="checkbox">
              </td>
          </tr>
          <tr>
              <td>Show Handovers </td>
              <td>
                  <input id="hasHandovers" name="hasHandovers"  type="checkbox">
              </td>
          </tr>
          <tr>
              <td class="lightblue"  ><label for="PopupTeam">Show Christmas Points</label></td>
              <td colspan="9">
                  <input id="hasXmasPoints" name="hasXmasPoints" type="checkbox">
              </td>
          </tr>
          
          <tr>
              <td class="lightblue"><label>Staff Availability Report Start Date <span id="" class="required">*</span></label></td>
              <td colspan="3">
              <input type="text" autocomplete="off" placeholder="dd-mm-yyyy" id="staffAvailabilityReportStartDate"
              name="staffAvailabilityReportStartDate" required="required" class="widthpopupcontrols">
              </td>
          </tr>
          <tr>
              <td class="lightblue"><label>eMail <br>(Use semi-colon to separate multiple entries)</label></td>
              <td><input type="text" autocomplete="off" id="schEmail" name="schEmail" class="widthpopupcontrols"></td>
          </tr>
          
          <tr>
              <td colspan="2">
                  <input name="miscellaneousBack" id="miscellaneousBack" type="button" value="Back" class="handcursorimageall" ' . $controlhideinput . '>
                  <input name="miscellaneoussubmit" id="miscellaneoussubmit" type="button" value="Save & close" class="handcursorimageall" ' . $controlhideinput . '>
                  <input name="miscellaneouscancel" class="handcursorimageall cancelschteampopup" id="miscellaneouscancel" type="button" value="Cancel">
              </td>
          </tr>
      </tbody>
      </table>
      </div>';

      return $html;
    }

    function schedulingTeamHtmlCall()
    {
        // Page Id / Form ID
        $pageid = 8;
        // Call User Permission function.
        $permissions = getUserRolePermissions($pageid);
        if ($permissions->cancreate == 0 && $permissions->canmodify == 0 ) {
            $controlhideinput = 'hidden';
            $controlhideinput2 = '';
        } else  if ($permissions->cancreate == 0 && $permissions->canmodify == 1 ) {
            $controlhideinput = '';
            $controlhideinput2 = 'hidden';
        } else {
            $controlhideinput = '';
            $controlhideinput2 = '';
        }
        echo '<script src="../../../js/schedulingTeam.js?v=' . time() . '"></script>';
		
		echo '<div id="adminuserstabs" class="ui-tabs ui-corner-all ui-widget ui-widget-content">
				<ul role="tablist" class="ui-tabs-nav ui-corner-all ui-helper-reset ui-helper-clearfix ui-widget-header">
				<li role="tab" tabindex="0" class="ui-tabs-tab ui-corner-top ui-state-default  ui-state-hover  ui-state-focus ui-state-active" aria-controls="scheduling" aria-labelledby="ui-id-1" aria-selected="true" aria-expanded="true" onclick="javascript:showSchedulingTeamUI()";><a href="#scheduling" role="presentation" tabindex="-1" class="ui-tabs-anchor" id="ui-id-1">Scheduling Team</a></li>';
				if($this->hasProductionGroupAccess){
          echo	'<li role="tab" tabindex="-1" class="ui-tabs-tab ui-corner-top ui-state-default ui-tab ui-state-hover  ui-state-focus" aria-controls="prodviewgroups" aria-labelledby="ui-id-4" aria-selected="false" aria-expanded="false" onclick="javascript:ShowProductionViewGroupFilters(0)";><a href="#prodviewgroups" role="presentation" tabindex="-1" class="ui-tabs-anchor" id="ui-id-2">Production View Groups</a></li>
                  <li role="tab" tabindex="-1" class="ui-tabs-tab ui-corner-top ui-state-default ui-tab ui-state-hover  ui-state-focus" aria-controls="christmas" aria-labelledby="ui-id-1" aria-selected="false" aria-expanded="false" onclick="javascript:showTeamXmasPoint()";><a href="#christmas" role="presentation" tabindex="-1" class="ui-tabs-anchor" id="ui-id-3">Christmas Points</a></li>
				          <li role="tab" tabindex="-1" class="ui-tabs-tab ui-corner-top ui-state-default ui-tab ui-state-hover  ui-state-focus" aria-controls="extra" aria-labelledby="ui-id-3" aria-selected="false" aria-expanded="false" onclick="javascript:showSchedulingTeamExtraXmasPointUI()";><a href="#extra" role="presentation" tabindex="-1" class="ui-tabs-anchor" id="ui-id-4">Extra Christmas Points</a></li>
              ';
        }
		echo '</ul></div>';
									
		echo '<div id="Searchfield">
                <div class="fieldsection">
                    <div class="parant_div_1 headertextallpages  main-heading" id="parant_div_1">
                    <div class="HeaderTitle">Scheduling Teams</div>';                   
                    if($permissions->cancreate) { 
                      echo '<div>Click on "Add New" to add a new Scheduling Team</div>';
                      }
                    if($permissions->canmodify) { 
                      echo '<div>Click on "Edit" icon to edit a Scheduling Team setup in action column</div>';
                      }
                    echo '<div>Click on "History" icon to view all history of a scheduling team in action column</div>';
                    if($permissions->cancreate) { 
                    echo '<button type="button" id="createschteambtn" class="btn-class addbtn m-30"><img src="../../../images/button_add.png" class="add-btn">&emsp;Add New</button>';
                    }
                  
                    echo '</div>
                </div>
                <section>
                        <div class="schedulingTeamContainer ui-widget ui-widget-content" >
                            <table class="oddevenclass tablesmall stripe bluetable dataTable no-footer" id="schedulingTeamDetails"
                                style="width: 100%;">
                                <thead>';
                          echo  $this->listingHtml();               
                          echo  '</thead>
                                <tbody class="context-menu-one">
 
                                </tbody>
                            </table>
                        </div>
                </section>
            </div>
            
            <!-- Trigger/Open The Modal -->
            <div id="myModalSchedTeam" class="modal schTeamOverlay">
            <!-- Modal content -->
                <div class="modal-content popupwidth-60"><span id="aligncloseschteam" class="closebox">&times;</span>
                    <div id="headerschteam" class="greyborderpopup"></div>
                    <!--Model content-->
                    
                    <!--new tabbs-->
                    <div id="admindeptstabs" class="ui-tabs ui-corner-all ui-widget ui-widget-content first-tab">';
                        echo $this->addTeamTabs();
                        echo $this->identityTabHtml($controlhideinput, $controlhideinput2);                        
                        echo $this->allocationTabHtml($controlhideinput);  
                        echo $this->miscellaneousTabHtml($controlhideinput);  
                    echo '</div>
                </div>
            </div>
            <!--new tabs ends-->
<!--*************************************************-->
            </div>
        </div>'
		;
							
    }

 /*
    * @Description : Call the Extra Xmas Point by Scheduling Team .
    * @access : Public
    * @global : Not Applicable
    * @param  : N/A
    * @return : String data
    */
    function extraXmasPointPopupHTML($scheduledPeopleLists,$param){
    
      $extraXmasPoint ='';
      $year = $param['extraxmaspoint'] == 0 ? " ":$param['extraXmasPointDetails']['year'];
      $points = $param['extraxmaspoint'] == 0 ? " ":$param['extraXmasPointDetails']['points'];
      $notes = $param['extraxmaspoint'] == 0 ? " ":$param['extraXmasPointDetails']['notes'];
      
      $extraXmasPoint.='<form id="newaddxmaspoint">
                      <table class="redtable" width="600px">
                      <tr height="30px">
                      <th colspan="2">'.$param['title'].' Additional Christmas Points</th>
                      </tr>
                        <tr height="30px">
                        <th width="200px">Person</th>
                        <td>';
                        if($param['extraxmaspoint'] == 0){
                          $extraXmasPoint.='<select class="chosen-select" name="userid">';
                              foreach($scheduledPeopleLists as $userdata){
                                $extraXmasPoint.='<option value="'.$userdata['ScheduledPersonID'].'">'.$userdata['Fullname'].'</option>';
                              }
                              $extraXmasPoint.='</select>';
                          }
                        else {
                          $extraXmasPoint.= $param['extraXmasPointDetails']['Fullname'];
                          $extraXmasPoint.='<input type="hidden" name="userid"  id = "userid" value="'.$param['extraXmasPointDetails']['ScheduledPersonID'].'">';
                         
                        }
                        $extraXmasPoint.=' </td>
                        </tr>
                        <tr>
                        <th width="100px">Year</th>
                        <td><input type="text" name="year" size="10" value="'.$year.'"></td>
                        </tr>
                        </tr>
                        <tr>
                        <th width="100px">Points</th>
                        <td><input type="text" name="points" size="10" value="'.$points.'"></td>
                        </tr>
                        </tr>
                        <tr>
                        <th width="100px">Notes</th>
                        <td> <textarea rows="2" name="notes" cols="40">'.$notes.'</textarea></td>
                        </tr>
                        </tr>
      
                        <tr>
                        <td>&nbsp;</td>
                        <td><input type="submit" value="'.$param['button'].'" name="addxtrapointubmit" id="js_addxtrapointubmit"></td>
                        </tr>
                        </table>
                        <input type="hidden" name="extraxmaspoint"  id = "extraxmaspoint" value="'.$param['extraxmaspoint'].'">
                        <input type="hidden" name="teamid"  id = "teamid" value="'.$param['teamid'].'">
                        <input type="hidden" value="'.$param['button'].'" name="js_xtrapointubmit" id="js_xtrapointubmit">
                        </form>';

      return $extraXmasPoint;
    }


    /*
    * @Description : Call the Extra Xmas Point by Scheduling Team .
    * @access : Public
    * @global : Not Applicable
    * @param  : N/A
    * @return : String data
    */
public function extraXmasPointListingHTML($scheduledTeamList,$isSysAdmin){
  
  $pageid = 13;
  // Call User Permission function.
  $activeclass = '';
  $permissions = getUserRolePermissions($pageid);
  //set the permissions
  if($permissions->highestrole > 2){
    if ($permissions->cancreate == 0 ) {
        $activeclass = 'activeclass';
    }
  }
  $extraXmasLists ='';
    if($this->hasProductionGroupAccess) {
        $extraXmasLists .= '<script src="../../../js/teamXmasPoint.js"></script>
    <div id="adminuserstabs" class="ui-tabs ui-corner-all ui-widget ui-widget-content">
		<ul role="tablist" class="ui-tabs-nav ui-corner-all ui-helper-reset ui-helper-clearfix ui-widget-header">
		<li role="tab" tabindex="0" class="ui-tabs-tab ui-corner-top ui-state-default ui-tab ui-state-hover  ui-state-focus" aria-controls="scheduling" aria-labelledby="ui-id-1" aria-selected="true" aria-expanded="true" onclick="javascript:showSchedulingTeamUI()";><a href="#scheduling" role="presentation" tabindex="-1" class="ui-tabs-anchor" id="ui-id-1">Scheduling Team</a></li>
		<li role="tab" tabindex="-1" class="ui-tabs-tab ui-corner-top ui-state-default ui-tab ui-state-hover  ui-state-focus" aria-controls="prodviewgroups" aria-labelledby="ui-id-4" aria-selected="false" aria-expanded="false" onclick="javascript:ShowProductionViewGroupFilters(0)";><a href="#prodviewgroups" role="presentation" tabindex="-1" class="ui-tabs-anchor" id="ui-id-2">Production View Groups</a></li>
    <li role="tab" tabindex="-1" class="ui-tabs-tab ui-corner-top ui-state-default ui-tab ui-state-hover  ui-state-focus" aria-controls="christmas" aria-labelledby="ui-id-1" aria-selected="false" aria-expanded="false" onclick="javascript:showTeamXmasPoint()";><a href="#christmas" role="presentation" tabindex="-1" class="ui-tabs-anchor" id="ui-id-3">Christmas Points</a></li>
		<li role="tab" tabindex="-1" class="ui-tabs-tab ui-corner-top ui-state-default ui-tab ui-state-hover  ui-state-focus ui-state-active" aria-controls="extra" aria-labelledby="ui-id-3" aria-selected="false" aria-expanded="false" onclick="javascript:showSchedulingTeamExtraXmasPointUI()";><a href="#extra" role="presentation" tabindex="-1" class="ui-tabs-anchor" id="ui-id-4">Extra Christmas Points</a></li>
		
		</ul>';
    } else {
            $extraXmasLists .='<script src="../../../js/teamXmasPoint.js"></script>
    <div id="adminuserstabs" class="ui-tabs ui-corner-all ui-widget ui-widget-content">
		<ul role="tablist" class="ui-tabs-nav ui-corner-all ui-helper-reset ui-helper-clearfix ui-widget-header">
		<li role="tab" tabindex="0" class="ui-tabs-tab ui-corner-top ui-state-default ui-tab ui-state-hover  ui-state-focus" aria-controls="scheduling" aria-labelledby="ui-id-1" aria-selected="true" aria-expanded="true" onclick="javascript:showSchedulingTeamUI()";><a href="#scheduling" role="presentation" tabindex="-1" class="ui-tabs-anchor" id="ui-id-1">Scheduling Team</a></li>
		<li role="tab" tabindex="-1" class="ui-tabs-tab ui-corner-top ui-state-default ui-tab ui-state-hover  ui-state-focus" aria-controls="christmas" aria-labelledby="ui-id-1" aria-selected="false" aria-expanded="false" onclick="javascript:showTeamXmasPoint()";><a href="#christmas" role="presentation" tabindex="-1" class="ui-tabs-anchor" id="ui-id-2">Christmas Points</a></li>
		<li role="tab" tabindex="-1" class="ui-tabs-tab ui-corner-top ui-state-default ui-tab ui-state-hover  ui-state-focus ui-state-active" aria-controls="extra" aria-labelledby="ui-id-3" aria-selected="false" aria-expanded="false" onclick="javascript:showSchedulingTeamExtraXmasPointUI()";><a href="#extra" role="presentation" tabindex="-1" class="ui-tabs-anchor" id="ui-id-3">Extra Christmas Points</a></li>
		</ul>';

        }
    $extraXmasLists .= '</div>
   
  <input type="hidden"  name = "js_sysadmin" value="'.$isSysAdmin  .'" id="js_sysadmin">    
  <input type="hidden"  name = "js_create" value="" id="js_create">    
                          <div id="searchScheduleperson">
                          <div class="tableheadersmall medtextboldcentr " style="position: relative; width:100%">
                             <h5 class="main-heading"><br><br>Extra Christmas Points <br>
                              <div class="'.$activeclass.'">You can add discretionary points for people here.</div><br><br></h5>
                          </div>
                              <div class="fieldsection m-1">
                                  <div class="parant_div_1" id="parant_div_1">
                                      <div class="no-border additonaltemtd ">
                                          <button class=" notclickable nonscheduledbtn  buttonDisabled btn-class addbtn '.$activeclass.'" id="js_addxmaspointuser" >
                                          <img src="images/button_add.png" alt="" >&nbsp;Add Extra Christmas Points
                                            </button>
                                              <div class="fields m-tb" id="">
                                                  <label for="hometeam"> Scheduling Team</label>
                                                  <select name="hometeam" id="js_teamdropdown" class="teams-seclect">
                                                      <option data-divisionid ="0"  value="">Select The Team</option>';
                                                    foreach ($scheduledTeamList as $team) {
														if($team['hasXmasPoints'])
														  {
															$extraXmasLists.='<option data-divisionid ="'.$team['DivisionId'].'" value="'. $team['TeamID'].'">'.$team['TeamName'].'</option>';
														  }
                                                      } 
                                                      $extraXmasLists.='</select>
                                              </div>
                                      </div>
                                </div>
                          </div>

                          <div class="tables">
                              <div class="">
                                  <table class="oddevenclass tablesmall stripe bluetable dataTable no-footer" id="extraxmaspoinlists"
                                        style="width: 100%;" role="grid" >
                                      <thead>
                                      
                                      <th>Name</th>
                                      <th>Year </th>
                                      <th>Points</th>
                                      <th>Notes </th>
                                      <th>Actions</th>
                                      </thead>
                                      <tbody class="context-menu-one">
                                      <tr>

                                          <td></td>
                                          <td></td>
                                          <td></td>
                                          <td class="no-record">Please Apply filter to display records.</td>
                                          <td></td>
                                          

                                      </tr>
                                        </tbody>
                                  </table>
                              </div>
                          </div>
                        </div>';
                    
  return $extraXmasLists;
} 
   
}

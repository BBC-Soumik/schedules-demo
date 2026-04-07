<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include_once '../../function-includes/DBHelper.php';
include_once '../../function-includes/DB_Functions.php';
include_once '../../function-includes/testaccess.php';
include_once '../../function-includes/helpers.php';
include_once '../../function-includes/masterduty_filter_functions.php';
include_once '../../function-includes/masterduty_functions.php';
include_once '../../class-includes/userRolePermissions.php';
    /*Set the permission of the user for this page*/
    //Check User Authentication
$pageid = 4;

// Call User Permission function.
$permissions = getUserRolePermissions($pageid);

$intTeamID = $_REQUEST['schedulingTeamId'] ?? $_COOKIE['masterdutyteams'] ?? 0;

//get all active master duties
$filterID = isset($_REQUEST['dataFilterID'])? $_REQUEST['dataFilterID']:0;
$intDutyTypeID = 1;

if(isset($_COOKIE["masterdutyteams"]) && !empty($_COOKIE["masterdutyteams"])){
    $strTeams = $_COOKIE["masterdutyteams"] ?: '0';
}else{
    $strTeams = 0;
}
$masterDutyIds= '';
if($_REQUEST['selectedDutyIds'] != ''){
$masterDutyIds =  json_decode(stripslashes($_REQUEST['selectedDutyIds']));
}


//get all the duties avaialble for filter
$rsAvailableDutiesJson  = GetAvaialbleDutiesToFilter($filterID,$intDutyTypeID, $strTeams);
$rsAvailableDutiesJson = json_decode($rsAvailableDutiesJson,true);

//get the assigned duties to the filter
$rsAssignedDutiesJson  = GetAssignedDutiesToFilter($filterID,$intDutyTypeID);
$rsAssignedDutiesJson = json_decode($rsAssignedDutiesJson,true);
 
$addview ='';
 $addview .='<legend>Duties Selection for filter: '.$_REQUEST['filterName'].'</legend>
                <div class="filtSection">
                    <div class="filtLeft" id="leftbox">
                        <fieldset>
                            <legend>Available Master Duties</legend>
                            <div class="outerDiv">
                                <div id="innerDiv">
                                  <select id="multiSelect1" multiple="multiple" class="js_masterduties">';
                                         foreach($rsAvailableDutiesJson  as $dutyData) {
                                            if($dutyData['DutyTypeID'] == 1){ 
                                            $addview.=' <option value='.  $dutyData['MasterDutyID'] .'>'.  $dutyData['DutyName'] .'</option>';
                                          }
                                        } 
                                        
                                $addview.=   ' </select>
                                </div>
                            </div>
                        </fieldset>
                        <fieldset> 
                            <legend>Available Misc Duties</legend>
                            <div class="outerDiv">
                                <div id="innerDiv">
                                    <select id="multiSelect2" multiple="multiple" id="lstBox1">';
                                    foreach($rsAvailableDutiesJson  as $dutyMiscData) {
                                      
                                        if($dutyMiscData['DutyTypeID'] != 1){
                                               
                                            $addview.=' <option value='.$dutyMiscData['MasterDutyID'] .'>'.  $dutyMiscData['DutyName'] .'</option>';
                                        }
                                    } 
                                
                            $addview.='</select>
                                 </div>
                            </div>
                        </fieldset>
                    </div>
                    <div class="filtLeft">
                    <div class="filterLeft" id="middlebox">
                        <div class="Buttons">';
                        if ($permissions->canmodify == 1 || $permissions->cancreate == 1 ) {
                        $addview.='<div class="fields">
                            <button id="btnAllRight">
                                <i class="fal fa-angle-right"></i>
                                <i class="fal fa-angle-right"></i>
                                <i class="fal fa-angle-right"></i>
                            </button>
                        </div>
                        <div class="fields">
                            <button id="btnRight">
                                <i class="fal fa-angle-right"></i>
                            </button>
                        </div>';
                        }
                        
                        $addview.='</div>
                        <div class="Buttons">';
                        if ($permissions->canmodify == 1 || $permissions->cancreate == 1 ) {
                        $addview.='<div class="fields">
                            <button id="btnLeft">
                                <i class="fal fa-angle-left"></i>
                            </button>
                        </div>
                        <div class="fields">
                            <button id="btnAllLeft">
                                <i class="fal fa-angle-left"></i>
                                <i class="fal fa-angle-left"></i>
                                <i class="fal fa-angle-left"></i>
                            </button>
                        </div>';
                        }
                        $addview.='</div>
                        <div class="Buttons movedownBtns">';
                        if ($permissions->canmodify == 1 || $permissions->cancreate == 1 ) {
                        $addview.=' <div class="fields">
                            <button id="miscdutiesMoveall">
                                <i class="fal fa-angle-right"></i>
                                <i class="fal fa-angle-right"></i>
                                <i class="fal fa-angle-right"></i>
                            </button>
                        </div>
                        <div class="fields">
                            <button id="miscduties">
                                <i class="fal fa-angle-right"></i>
                            </button>
                        </div>';
                        }
                        $addview.=' </div>
                    </div>
                    </div>
                    <div class="filtLeft">
                    <div class="filterLeft" id="rightbox">
                        <fieldset>
                            <legend>Current Masters & Misc Duties in Filter</legend>
                            <div class="outerDiv" id="outerDivright">
                                <div id="innerDiv">
                                  <select id="multiSelect3" multiple="multiple">';
                                    foreach($rsAssignedDutiesJson  as $dutyAssignedData) {
                                         $selected =  is_array($masterDutyIds) && in_array($dutyAssignedData['MasterDutyID'],$masterDutyIds)? 'selected': '';
                                        
                                        $addview.=' <option '.$selected.'  value='. $dutyAssignedData['MasterDutyID'].'>'.$dutyAssignedData['DutyName'] .'</option>';
                                    } 
                    $addview.=' </select>
                                </div>
                              </div>
                        </fieldset>
                    </div>
                    </div>
                </div>';

    $response_array = array('status'=>'success','view' =>$addview ); 

    header('Content-type: application/json');
    echo json_encode($response_array);             
                        
                        
?>

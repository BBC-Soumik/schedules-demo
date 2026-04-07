<?php 
$addnew.=''
 $addnew .='<legend>Duties Selection for filter: All Londan BST</legend>
                <div class="filtSection">
                    <div class="filtLeft" id="leftbox">
                        <fieldset>
                            <legend>Available Master Duties</legend>
                            <div class="outerDiv">
                                <div id="innerDiv">
                                  <select id="multiSelect1" multiple="multiple" class="js_masterduties">';
                                         foreach($rsAvailableDutiesJson  as $dutyData) {
                                            if($dutyData['DutyTypeID'] == 1){    
                                        
                                            $addnew.=' <option value='.  $dutyData['MasterDutyID'] .'>'.  $dutyData['DutyName'] .'</option>';
                                          }
                                        } 
                                        
                                $addnew.=   ' </select>
                                </div>
                            </div>
                        </fieldset>
                        <fieldset> 
                            <legend>Available Misc Duties</legend>
                            <div class="outerDiv">
                                <div id="innerDiv">
                                    <select id="multiSelect2" multiple="multiple" id="lstBox1">';
                                    foreach($rsAvailableDutiesJson  as $dutyData) {
                                            if($dutyData['DutyTypeID'] != 1){    
                                        $addnew.=' <option value='.  $dutyData['MasterDutyID'] .'>'.  $dutyData['DutyName'] /'</option>';
                                        }
                                    } 
                                
                            $addnew.='</select>
                                 </div>
                            </div>
                        </fieldset>
                    </div>
                    <div class="filtLeft">
                    <div class="filterLeft" id="middlebox">
                        <div class="Buttons">
                        <div class="fields">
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
                        </div>
                        </div>
                        <div class="Buttons">
                        <div class="fields">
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
                        </div>
                        </div>
                        <div class="Buttons movedownBtns">
                        <div class="fields">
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
                        </div>
                        </div>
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
                                        $addnew.=' <option value='. $dutyData['MasterDutyID'].'>'.$dutyData['DutyName'] .'</option>';
                                    } 
                    $addnew.=' </select>
                                </div>
                              </div>
                        </fieldset>
                    </div>
                    </div>
                </div>';
?>
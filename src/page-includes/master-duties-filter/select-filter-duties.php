<?php
include_once '../../function-includes/DBHelper.php';
include_once '../../function-includes/DB_Functions.php';
include_once '../../function-includes/testaccess.php';
include_once '../../function-includes/masterduty_filter_functions.php';
include_once '../../function-includes/masterduty_functions.php';

    //get all active master duties
    $intAreaID = $_SESSION['user']['AreaID'];
    $intFilterId = $_REQUEST['FilterID'];
    $FilterValue = 'new';//$_REQUEST['FilterValue'];
    $intDutyTypeID = 1;
    $strSearchText = '';
    $intArchived = 1;
    if($FilterValue == 'new'){
        $rsDutiesJson = ListAllMasterDutiesForRota($intAreaID, $intDutyTypeID, $intArchived, $strSearchText, $strTeams);
        $rsDuties = json_decode($rsDutiesJson,true);
    }else{
        $rsSelectFilterDutiesFJson = GetAllMasterDutiesForFilter($intFilterId);
        $rsDuties = json_decode($rsSelectFilterDutiesFJson,true);
    }
?>


<script src="js/masterDutiesFilter.js?v=<?php echo time(); ?>"></script>


<section class="duties-selection">
            <fieldset>
                <legend>Duties Selection for filter: All Londan BST</legend>
                <div class="filtSection">
                    <div class="filtLeft" id="leftbox">
                        <fieldset>
                            <legend>Available Master Duties</legend>
                            <div class="outerDiv">
                                <div id="innerDiv">
                                  <select id="multiSelect1" multiple="multiple" class="js_masterduties">
                                        <?php foreach($rsDuties  as $dutyData) {?>
                                            <option value=<?php echo $dutyData['id'] ?>><?php echo $dutyData['DutyName'] ?></option>
                                        <?php } ?>
                                  </select>
                                </div>
                              </div>
                        </fieldset>
                        <fieldset>
                            <legend>Available Misc Duties</legend>
                            <div class="outerDiv">
                                <div id="innerDiv">
                                  <select id="multiSelect2" multiple="multiple" id='lstBox1'>
                                    <option value="miscdutiescp">1 Clipboard</option>
                                    <option value="miscdutiescp1">2 Clipboard</option>
                                    <option value="miscdutiescp2">D01 Early Shieldleader</option>
                                    <option value="miscdutiescp3">D01 Early Shieldleader</option>
                                    <option value="miscdutiescp4">1 Clipboard</option>
                                    <option value="miscdutiescp5">2 Clipboard</option>
                                  </select>
                                </div>
                              </div>
                        </fieldset>
                    </div>
                    <div class="filtLeft">
                    <div class="filterLeft" id="middlebox">
                        <div class="Buttons">
                        <div class="fields">
                            <button id='btnAllRight'>
                                <i class="fal fa-angle-right"></i>
                                <i class="fal fa-angle-right"></i>
                                <i class="fal fa-angle-right"></i>
                            </button>
                        </div>
                        <div class="fields">
                            <button id='btnRight'>
                                <i class="fal fa-angle-right"></i>
                            </button>
                        </div>
                        </div>
                        <div class="Buttons">
                        <div class="fields">
                            <button id='btnLeft'>
                                <i class="fal fa-angle-left"></i>
                            </button>
                        </div>
                        <div class="fields">
                            <button id='btnAllLeft'>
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
                                  <select id="multiSelect3" multiple="multiple">
                                    <option value="1cpboard">1 Clipboard</option>
                                    <option value="2cpboard">2 Clipboard</option>
                                    <option value="d01early">D01 Early Shieldleader</option>
                                  </select>
                                </div>
                              </div>
                        </fieldset>
                    </div>
                    </div>
                </div>
            </fieldset>
        </section>
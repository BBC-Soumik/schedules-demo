<?php
session_start();
include_once '../process/classDivisionalAdmin.php';
include_once '../../../../function-includes/DB_Functions.php';
include_once '../../../users/process/classUserSetup.php';

$divisionobj = new ClassDivisionalAdmin;
$setupObj = new classUserSetup();
$userDivisionsList = json_decode($setupObj->getUserDivisions(), true);
$division_id = $_REQUEST["division_id"];
$disabled = 'noclass';
if($_REQUEST["disable_class"]) {
    $disabled = $_REQUEST["disable_class"];
}

$intSysAdmin =  $_SESSION['user']['SysAdmin'];

$haveAccess = $intSysAdmin == 1 ? true : false;
if(!empty($userDivisionsList) && !$haveAccess) {
    foreach($userDivisionsList as $userDivision) {
        if($userDivision['DivisionID'] == $division_id) {
            $haveAccess = true;
        }
    }
}
$disableReportClass = $haveAccess == false ? " notclickable buttonDisabled " : '';

if(isset($_REQUEST['unmap']) && $_REQUEST['unmap'] && isset($_REQUEST['DivisionalAdminId']) && $_REQUEST['DivisionalAdminId']) {
    $divisionobj->unmapAddionalUser($_REQUEST['division_id'], $_REQUEST['userId']);
}
if(isset($_REQUEST['changeRole']) && $_REQUEST['changeRole'] && isset($_REQUEST['DivisionalAdminId']) && $_REQUEST['DivisionalAdminId']) {
    $divisionobj->changeAreaAdminRole($_REQUEST['DivisionalAdminId'], $_REQUEST['roleId'], $_REQUEST['userId'], $division_id);
}
if(isset($_REQUEST['changeAreaReportRole']) && $_REQUEST['changeAreaReportRole'] && isset($_REQUEST['DivisionalAdminId']) && $_REQUEST['DivisionalAdminId']) {
    $divisionobj->changeAreaReportRole($_REQUEST['DivisionalAdminId'], $_REQUEST['roleId'], $_REQUEST['userId'], $division_id, $_REQUEST['action']);
}
$getMainRoleLists = json_decode(getRoleLists('all'), true); 
$userList = json_decode($divisionobj->getDivisonalMapList($division_id), true);
$userAreaAdminAdditonalRoles = json_decode($divisionobj->getDivisionalAdditionalRoleMapList($division_id), true);
$userAdditionalRole = [];
foreach($userAreaAdminAdditonalRoles ?? [] as $userAreaAdminAdditonalRole) {
    $userAdditionalRole[$userAreaAdminAdditonalRole['UserId']] = $userAreaAdminAdditonalRole['RoleId'];
}

if($division_id) {
if($userList && !empty($userList)) { 
    foreach($userList as $user) { 
        $fullname = '';
        if(isset($user['DisplayName']) && $user['DisplayName']) {
            $fullname = $user['DisplayName'];
        } else if(isset($user['PreferredForename']) && $user['PreferredForename']) {
            $fullname =   $user['PreferredForename'].' '.$user['Surname']; 
        } else {
            $fullname =   $user['Forename'].' '.$user['Surname'];      
        }     
?>
    <tr>
        <td><?php echo $fullname; ?></td>
        <td><?php echo $user['StaffNumber']; ?></td>

        <td><?php echo $user['NetLogin']; ?></td>
        <td>
            <?php if($intSysAdmin == 1) { ?>
            <select class="area-admin-role" data-user-id="<?php echo $user['UserId'];?>" data-division-admin-id="<?php echo $user['DivisionalAdminId']; ?>">
                <?php 
                //Only system admin can change role
                $areaReportRoleId = 0;
                foreach($getMainRoleLists as $getMainRoleList) { 
                    if(($getMainRoleList['RoleName'] == 'Area Admin') || $getMainRoleList['RoleName'] == 'Area Viewer') {
                        echo '<option value="' . $getMainRoleList['RoleID'] . '"
                        
                        ' . ($user['RoleId'] == $getMainRoleList['RoleID'] ? 'selected' : '') . '
                        
                        >' . $getMainRoleList['RoleName'] . '</option>';
                    }
                    if($getMainRoleList['RoleName'] == 'Area Reports') {
                        $areaReportRoleId = $getMainRoleList['RoleID'];
                    }
                } ?>
            </select>
            <?php } else { 
                $areaReportRoleId = 0;
                foreach($getMainRoleLists as $getMainRoleList) { 
                    if(($getMainRoleList['RoleName'] == 'Area Admin' || $getMainRoleList['RoleName'] == 'Area Viewer') && $user['RoleId'] == $getMainRoleList['RoleID']) {
                        echo  $getMainRoleList['RoleName'];
                    }
                    if($getMainRoleList['RoleName'] == 'Area Reports') {
                        $areaReportRoleId = $getMainRoleList['RoleID'];
                    }
                }
             } ?>
        </td>
        <td>
        <?php 
            echo !isset($userAdditionalRole[$user['UserId']]) ? '<span class="imgtransparent">0</span><div class="tick areaReportOption crossRedAreaAdmin ' . $disableReportClass . '"   data-user-id="' . $user['UserId'] . '" data-division-admin-id="' . $user['DivisionalAdminId'] . '" data-area-report-role-id="' . $areaReportRoleId . '" data-action="enable"></div>' : '<span class="imgtransparent">1</span><div class="tick areaReportOption crossGreenAreaAdmin ' . $disableReportClass . '" data-user-id="' . $user['UserId'] . '" data-division-admin-id="' . $user['DivisionalAdminId'] . '" data-area-report-role-id="' . $areaReportRoleId . '" data-action="disable"></div>';
        ?>
        </td>
        <td><span>
                                                    <a title="History" id="historydivisionalAdmin"
                                                       data-historydivisionId= <?php echo $user['DivisionalAdminId']; ?>  href="javascript:void(0);"><em
                                                                class="fa fa-hourglass-3"></em></a></span></td>
        <td><a title="Remove" href="javascript:void(0);" class="<?php echo $disabled; ?>" onclick="unMapUser('<?php echo $user['DivisionalAdminId'] . "','" . $user['UserId']; ?>')">Remove</a></td>
    </tr>
<?php } 
}else{ 
  ?>
  <tr><td colspan="7" style='text-align:center'>No Data Found.</td></tr>
  <?php  
} 
} else {
    echo '<tr><td colspan="6" id="textcenter">Please apply the filter</td></tr>';
} ?>

<script type="text/javascript">

    function unMapUser(DivisionalAdminId, userId) {
        var division_id = "<?php echo $division_id; ?>";
        var disable_class = "<?php echo $disabled; ?>";

        var hit_url = 'page-includes/admin/divisions/view/getDivisonalMapList.php';

        $.post(hit_url, {
                DivisionalAdminId: DivisionalAdminId,
                userId : userId,
                unmap : true,
                division_id: division_id,
                disable_class : disable_class
            },
            function(data,status){
                $('#divisionlisting').dataTable().fnClearTable();
                $('#divisionlisting').dataTable().fnDestroy();
                $("#user-mapping-list").html(data);
                let table = $('#divisionlisting').DataTable({
                    stateSave: true,
                    "fnDrawCallback": function (oSettings) {
                        $("#divisionlisting_info").css('display', 'none');
                        if ($('#divisionlisting tr').length >= 11) {
                            $("#divisionlisting_paginate").css('visibility', 'visible');
                            $("#divisionlisting_paginate ").css('font-size', '12px');
                        }
                    },
                    "columnDefs": [
                        {"orderable": true, "targets": 1},
                        {"orderable": true, "targets": 3},
                        {"orderable": true, "targets": 4},
                        {"orderable": true, "targets": 5}
                    ]
                });
                yadcf.init(table, [
                    {
                        column_number: 0,
                        filter_type: 'text'
                    }
                ]);
                
            }
        );
    }

    $(document).ready(function(){
        $(".area-admin-role").on( "change", function() {
            areaAdminChangeRole($(this));
        });     
        $(".areaReportOption").on("click", function() {
            areaReportRoleUpdate($(this));
        })   
    });

    function areaAdminChangeRole($select) {
        var division_id = "<?php echo $division_id; ?>";
        var disable_class = "<?php echo $disabled; ?>";

        var hit_url = 'page-includes/admin/divisions/view/getDivisonalMapList.php';

        $.post(hit_url, {
                DivisionalAdminId: $select.attr('data-division-admin-id'),
                changeRole : true,
                division_id: division_id,
                disable_class : disable_class,
                roleId: $select.val(),
                userId: $select.attr('data-user-id')
            },
            function(data,status){
                $('#divisionlisting').dataTable().fnClearTable();
                $('#divisionlisting').dataTable().fnDestroy();
                $("#user-mapping-list").html(data);
                let table = $('#divisionlisting').DataTable({
                    stateSave: true,
                    "fnDrawCallback": function (oSettings) {
                        $("#divisionlisting_info").css('display', 'none');
                        if ($('#divisionlisting tr').length >= 11) {
                            $("#divisionlisting_paginate").css('visibility', 'visible');
                            $("#divisionlisting_paginate ").css('font-size', '12px');
                        }
                    },
                    "columnDefs": [
                        {"orderable": true, "targets": 1},
                        {"orderable": true, "targets": 3},
                        {"orderable": true, "targets": 4},
                        {"orderable": true, "targets": 5}
                    ]
                });
                yadcf.init(table, [
                    {
                        column_number: 0,
                        filter_type: 'text'
                    }
                ]);
                
            }
        );
    }

    function areaReportRoleUpdate($element) {
        var division_id = "<?php echo $division_id; ?>";
        var disable_class = "<?php echo $disabled; ?>";

        var hit_url = 'page-includes/admin/divisions/view/getDivisonalMapList.php';

        $.post(hit_url, {
                DivisionalAdminId: $element.attr('data-division-admin-id'),
                changeAreaReportRole : true,
                division_id: division_id,
                disable_class : disable_class,
                action: $element.attr('data-action'),
                roleId: $element.attr('data-area-report-role-id'),
                userId: $element.attr('data-user-id')
            },
            function(data,status){
                $('#divisionlisting').dataTable().fnClearTable();
                $('#divisionlisting').dataTable().fnDestroy();
                $("#user-mapping-list").html(data);
                let table = $('#divisionlisting').DataTable({
                    stateSave: true,
                    "fnDrawCallback": function (oSettings) {
                        $("#divisionlisting_info").css('display', 'none');
                        if ($('#divisionlisting tr').length >= 11) {
                            $("#divisionlisting_paginate").css('visibility', 'visible');
                            $("#divisionlisting_paginate ").css('font-size', '12px');
                        }
                    },
                    "columnDefs": [
                        {"orderable": true, "targets": 1},
                        {"orderable": true, "targets": 3},
                        {"orderable": true, "targets": 4},
                        {"orderable": true, "targets": 5}
                    ]
                });
                yadcf.init(table, [
                    {
                        column_number: 0,
                        filter_type: 'text'
                    }
                ]);                
            }
        );
    }
</script>
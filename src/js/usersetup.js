$(document).ready(function () {
    //call the set up table list
    getSetUpLists();
    //create the allocate user
    $(document).on('click', "#js_defaultimg", function (e) {
        e.stopPropagation();
        let scheduledteamid = $(this).data('teamid');
        let defaultValue = $(this).data('default');
        let schedulepersonid = $(this).data('schedulepersonid');
        setDefaultTeam(scheduledteamid, schedulepersonid, defaultValue);
    });
});

/*
* @Description : Calling of function for  allocate userlist data.Append to datatables
* @access : Public
* @global : N/A
* @param  : N/A
* @return : N/A
*/
function getSetUpLists() {
    $.ajax({
        type: 'POST',
        url: '/page-includes/users/process/setUserSetup.php',
        dataType: "json",
        "data": {
            action: 'getUserSetup'
        },
        success: function (data) {
            var table_body = '';
            if(data.data) {
                $.each(data.data, function (index, obj) {
                    table_body += '<tr>';
                    $.each(obj, function (key, value) {
                        if(key != 14 && key != 15 && key != 16) {
                            if(value != null) {
                                if (value.search("green_tick.png") >= 0 ) {
                                    table_body += '<td data-order=1>'+value+'</td>';
                                } else if (value.search("red_cross.png") >= 0) {
                                    table_body += '<td data-order=0>'+value+'</td>';
                                } else {
                                    table_body += '<td>'+value+'</td>';
                                }
                            } else {
                                table_body += '<td></td>';
                            }
                        }
                    });
                    table_body += '</tr>';
                });
                $("#userSetUpLists tbody").html(table_body);
            }
            let table = $("#userSetUpLists").DataTable({
                paging: false,
                info: false,
                bDestroy : true,
                stateSave: true,
                bStateSave: true,
				columnDefs: [
					{ width: 245, targets: 0 }
                ]
            });
            yadcf.init(table, [
                {
                    column_number: 0,
                    filter_type: 'text'
                }
            ]);
            $(".dataTables_paginate").css('visibility', 'visible');
            $(".dataTables_length").css("display", "block");
        }
    });
}

/* Table ajax relaod datatables */
function reloadDataTablesAjax() {
    $('#userSetUpLists').DataTable().clear().destroy();
    getSetUpLists();
}

/*resize the grid */
function ResizeGrid() {
    var offset = ($("#userSetUpLists").offset().top);
    var windowheight = $(window).height() - offset;
    $('.dataTables_scrollBody').height((windowheight));
}


/*
* @Description : Set User Default Scheduling team .
* @access : Public
* @global : N/A
* @param  : N/A
* @return : N/A
*/
function setDefaultTeam(scheduledteamid, schedulepersonid, defaultValue) {
    $.ajax({
        type: 'POST',
        url: '/page-includes/users/process/setUserSetup.php',
        dataType: "json",
        data: {
            action: 'setdefault',
            defaultValue: defaultValue,
            scheduledteamid: scheduledteamid,
            schedulepersonid: schedulepersonid
        },
        success: function (data) {
            if (data.strstatus == 'success') {
                $('#userSetUpLists').dataTable().fnDestroy();
                var red_path = '../../../images/red_cross.png';
                var green_path = '../../../images/green_tick.png';
                $(".js_setdefault").each(function(idx, elem) {
                    var temp_teamId = $(elem).data('teamid');
                    $(elem).attr('src', red_path);
                    $(elem).parent().attr('data-order', 0);
                    if(temp_teamId == scheduledteamid) {
                        $(elem).attr('src', green_path);
                        $(elem).parent().attr('data-order', 1);
                    } else {
                        $(elem).attr('src', red_path);
                    }
                });

                let table = $("#userSetUpLists").DataTable({
                    paging: false,
                    info: false,
                    bDestroy : true,
                    stateSave: true,
                    bStateSave: true,
                    columnDefs: [
					{ width: 245, targets: 0 }
                    ]
                });
                yadcf.init(table, [
                    {
                        column_number: 0,
                        filter_type: 'text'
                    }
                ]);
                $(".dataTables_paginate").css('visibility', 'visible');
                $(".dataTables_length").css("display", "block");

                $("#yadcf-filter--userSetUpLists-0-reset").on("click", function (e) {
                    var state = table.state.loaded();
                    state.search.search = "";
                    state.columns[0].search.search = "";
                    localStorage.clear();
                    localStorage.setItem('DataTables_userSetUpLists_/', JSON.stringify(state));
                });
                $("#yadcf-filter--userSetUpLists-1-reset").on("click", function (e) {
                    var state = table.state.loaded();
                    state.search.search = "";
                    state.columns[1].search.search = "";
                    localStorage.clear();
                    localStorage.setItem('DataTables_userSetUpLists_/', JSON.stringify(state));
                });
            } else {
                alert(data.strreturnstring);
            }
        }
    });

}

function setWhosInFlag(scheduledteamid, schedulepersonid, whosInFlag) {
    $.ajax({
        type: 'POST',
        url: '/page-includes/users/process/setUserSetup.php',
        dataType: "json",
        data: {
            action: 'setwhosin',
            scheduledteamid: scheduledteamid,
            schedulepersonid: schedulepersonid,
			whosInFlag:whosInFlag
        },
        success: function (data) {
            if (data.strstatus == 'success') {
				whosInFlagNew = whosInFlag ? 0 : 1;
				document.getElementById("js_iswhosinimg"+data.schedulingteamId).src = data.view;
				document.getElementById("js_iswhosinimg"+data.schedulingteamId).setAttribute('onclick','setWhosInFlag(' + scheduledteamid + ', ' + schedulepersonid + ', ' + whosInFlagNew + ')');
            } else {
                alert(data.strreturnstring);
            }
        }
    });

}
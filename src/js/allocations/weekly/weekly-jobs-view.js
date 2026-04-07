$(function() {
    $(".view-job-details-icon > .fa-circle").on("mouseover", function (e) {
        jobsToolTip('showtooltip', $(this).parent());
    });
    $(".view-job-details-icon > .fa-circle").on("mouseleave", function (e) {
        jobsToolTip('hidetooltip', '');
    });
});


function jobsToolTip(type='',currObj){
	$('#loading').hide();
    $('#job-list-tooltip').remove();
    $('body').append($('<div class="tooltip-div" style="background:white;padding: 10px;width: 370px;"></div>').attr('id', 'job-list-tooltip'));
	if(type == 'showtooltip'){
        let tipHtml = '';
        let jobDetails = JSON.parse($(currObj).attr('data-job-detail'));
        jobDetails.sort((a, b) => {
            return a.jobStartTime.toString().localeCompare(b.jobStartTime);
        });
        tipHtml += '<table class="tablesmalltidy" width="100%"><tr height="30px"><th colspan="3"><b>Allocated Jobs<b></th></tr><tr><td colspan="3"><hr></td></tr><tr height="30px">		<td style="font-weight: bold; padding: 5px;">Job Name</td><td style="font-weight: bold; text-align: center; padding: 5px;">Start</td><td style="font-weight: bold; text-align: center; padding: 5px;">End</td></tr>';
        $.each(jobDetails, function (key, val) {
            tipHtml += '<tr>';
            tipHtml += '<td style="padding: 5px;">'+ val['jobName'] +'</td>';
            tipHtml += '<td style="padding: 5px;text-align: center;">'+ val['jobStartTime'] +'</td>';
            tipHtml += '<td style="padding: 5px;text-align: center;">'+ val['jobEndTime'] +'</td>';
            tipHtml += '</tr>';
        });

        tipHtml += '</table>';

        let nativeTopPos = $(currObj).offset().top;
        let nativeLeftPos = $(currObj).find('.fa-circle').offset().left;

        let topPos = nativeTopPos-159;
        let leftPos = nativeLeftPos-380;
        $('#job-list-tooltip').css('left',leftPos+'px');
        $('#job-list-tooltip').css('top',topPos+'px');
        $('#job-list-tooltip').html(tipHtml);
        $('#job-list-tooltip').show();        
        if($('#job-list-tooltip').offset().left < 0) {
            $('#job-list-tooltip').css('left', ($('#job-list-tooltip').offset().left + 60 ) +'px');
        }
        if ( typeof customtipweekly == 'function' ) { 
            customtipweekly('',currObj);
        }
	} else {
       $('#job-list-tooltip').hide();
    }
}
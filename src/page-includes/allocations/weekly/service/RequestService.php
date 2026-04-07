<?php
/*
 * Created on Wed 01 Dec 2021
 *
 * Author: Cagri S. Kirbiyik
 * Name:  Class RequestService
 * Description: A service to generate BBC specific requests 
 *
 * Copyright (c) 2021 BBC
 */


use Carbon\Carbon;
use Symfony\Component\HttpFoundation\Request;

require_once __DIR__ . "/TimeDimensionService.php";

class RequestService
{

    public static $request;

    public static function prepareRequestDates(Request $request) : Request
    {
    
        //check if already prepared
        if($request->get('startDate') && $request->get('endDate')){
            return $request;
        }
        $weekNum = 0;
        if ($request->get('weekNumber') != '' && (strpos($request->get('weekNumber'), '/') === false)) {
            $weekNum = str_pad($request->get('weekNumber'), 2, '0', STR_PAD_LEFT);
            $weekNum = $weekNum.'/'.date('Y');
        } else if (strpos($request->get('weekNumber'), '/')) {
            $weekNum = $request->get('weekNumber');
            list($week, $year) = explode('/', $weekNum);
            if (strlen($year) == 2){
                $year  = "20".$year;
            }
            $week = str_pad($week, 2, '0', STR_PAD_LEFT);
            $weekNum = sprintf('%s/%s', $week, $year);
        }
        
        if (isset($weekNum) && ($weekNum != 0)) {
            $request->request->set('weekNumber', $weekNum);
        }
        
        //prepare request
        //if specific date is set
        if(!empty($request->get('date', ""))){
            $timedimension = new TimeDimensionService();

            $dateStartWeekNum = $timedimension->findByDateWithoutCarbon(date('Y-m-d',strtotime($request->get('date'))))->ixYearWeek;
            $dateEndWeekNum = $timedimension->findImmediateNextWeekOfCurrentWeek($dateStartWeekNum)->ixYearWeek;

            $startDate = date('Y-m-d',strtotime($request->get('date')));

            $endDate = date('Y-m-d', strtotime($startDate. ' +7 days'));

			$request->request->set('startDate', $startDate);
			$request->request->set('endDate', $endDate);
			$request->request->set('days', 6);


			$request->request->set('startWeek', $dateStartWeekNum);
			$request->request->set('endWeek', $dateEndWeekNum);

			$request->request->set('startWeekDate', $startDate);
			$request->request->set('endWeekDate', $endDate);

            $weekYear = substr(strval($dateStartWeekNum),0,4);
            $weekNum = substr(strval($dateStartWeekNum),4,2);

			//set week number
			$request->request->set('weekNumber', $weekNum.'/'.$weekYear);

        }else{
            $startDate = new Carbon();
            $timedimension = new TimeDimensionService();
         
            //if current week is set to view
            $weekNumber = $request->get('weekNumber', $startDate->format('W/Y'));
            list($week, $year)= explode('/', $weekNumber);

            $startDate->setISODate($request->get('year', $year), $request->get('week', $week) );
    
            //if weekly wiew, set default BBC start day (Saturday);
            $startDate->startOfWeek(Allocation::BBC_CARBON_DAYS[0]);

            $endDate = clone $startDate;
            $endDate = $endDate->addWeeks($request->get('weeks', 1));
            
            $request->request->set('days', $endDate->diffInDays($startDate) -1);
            $request->request->set('startDate', $timedimension->getWeekStartDate($weekNumber)->dDateTime);
            $request->request->set('endDate', date('Y-m-d', strtotime('+1 day', strtotime($timedimension->getWeekEndDate($weekNumber)->dDateTime))));
           
            $startWeekDate = $startDate->startOfWeek(Allocation::BBC_CARBON_DAYS[0]);
			$endWeekDate = $endDate->endOfWeek(Allocation::BBC_CARBON_DAYS[0]);

            $request->request->set('startWeekDate', $timedimension->getWeekStartDate($weekNumber)->dDateTime);
            $request->request->set('endWeekDate', date('Y-m-d', strtotime('+1 day', strtotime($timedimension->getWeekEndDate($weekNumber)->dDateTime))));


            //set the start and end of week 
            $startWeek = str_pad($startDate->week, 2, '0', STR_PAD_LEFT); 
            $endWeek = str_pad($endDate->week, 2, '0', STR_PAD_LEFT); 
            
            $request->request->set('startWeek', $timedimension->findByDateWithoutCarbon(date('Y-m-d',strtotime($timedimension->getWeekStartDate($weekNumber)->dDateTime)))->ixYearWeek);
            $request->request->set('endWeek', $timedimension->findImmediateNextWeekOfCurrentWeek($timedimension->findByDateWithoutCarbon(date('Y-m-d',strtotime($timedimension->getWeekStartDate($weekNumber)->dDateTime)))->ixYearWeek)->ixYearWeek);
        }

        self::$request = $request;
        return $request;
    }
}
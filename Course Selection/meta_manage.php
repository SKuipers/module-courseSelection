<?php
/*
Gibbon: Course Selection & Timetabling Engine
Copyright (C) 2017, Sandra Kuipers
*/

use Gibbon\Services\Format;
use Gibbon\Tables\DataTable;
use Gibbon\Domain\System\SettingGateway;
use Gibbon\Module\CourseSelection\SchoolYearNavigation;
use Gibbon\Module\CourseSelection\Domain\MetaDataGateway;

// Module Bootstrap
require 'module.php';

if (isActionAccessible($guid, $connection2, '/modules/Course Selection/meta_manage.php') == false) {
    //Acess denied
    echo "<div class='error'>" ;
        echo __('You do not have access to this action.');
    echo "</div>" ;
} else {
    $page->breadcrumbs
    	->add(__m('Manage Meta Data'));

	$settingGateway = $container->get(SettingGateway::class);
    $gibbonSchoolYearID = $_REQUEST['gibbonSchoolYearID'] ?? $settingGateway->getSettingByScope('Course Selection', 'activeSchoolYear');

    $page->navigator->addSchoolYearNavigation($gibbonSchoolYearID);

    $navigation = new SchoolYearNavigation($pdo, $session);
    $nextYear = $navigation->getNextYear($gibbonSchoolYearID);

    $gateway = $container->get(MetaDataGateway::class);

    // QUERY
    $criteria = $gateway->newQueryCriteria(true)
        ->sortBy(['name'])
        ->pageSize(50)
        ->fromPOST();

    $metaData = $gateway->queryAllBySchoolYear($criteria, $gibbonSchoolYearID);

    // TABLE
    $table = DataTable::createPaginated('metaData', $criteria);
    $table->setTitle(__('View'));

    if (!empty($nextYear)) {
        $table->addHeaderAction('copy', __('Copy All To Next Year'))
            ->setURL('/modules/Course Selection/meta_manage_copyProcess.php')
            ->addParam('gibbonSchoolYearID', $gibbonSchoolYearID)
            ->addParam('gibbonSchoolYearIDNext', $nextYear['gibbonSchoolYearID'])
            ->setIcon('copy')
            ->addConfirmation(__('Are you sure you want to do this? All meta data from this year will be copied.'))
            ->displayLabel()
            ->directLink();
    }

    $table->addHeaderAction('add', __('Add'))
        ->addParam('gibbonSchoolYearID', $gibbonSchoolYearID)
        ->setURL('/modules/Course Selection/meta_manage_addEdit.php')
        ->displayLabel();

    $table->addColumn('name', __('Name'));

    $table->addColumn('nameShort', __('Short Name'));

    $table->addColumn('enrolmentGroup', __('Enrolment Group'));

    $table->addColumn('timetablePriority', __('Timetable Priority'));

    $table->addColumn('tags', __('Tags'));

    $actions = $table->addActionColumn()
        ->addParam('courseSelectionMetaDataID')
        ->addParam('gibbonSchoolYearID', $gibbonSchoolYearID)
        ->format(function ($resource, $actions) {
            $actions->addAction('edit', __('Edit'))
                ->setURL('/modules/Course Selection/meta_manage_addEdit.php');
            $actions->addAction('delete', __('Delete'))
                ->setURL('/modules/Course Selection/meta_manage_delete.php');
        });

    echo $table->render($metaData);
}

<?php
/*
Gibbon: Course Selection & Timetabling Engine
Copyright (C) 2017, Sandra Kuipers
*/

use Gibbon\Services\Format;
use Gibbon\Tables\DataTable;
use Gibbon\Domain\System\SettingGateway;
use Gibbon\Module\CourseSelection\Domain\BlocksGateway;
use Gibbon\Module\CourseSelection\SchoolYearNavigation;

// Module Bootstrap
require 'module.php';

if (isActionAccessible($guid, $connection2, '/modules/Course Selection/blocks_manage.php') == false) {
    //Acess denied
    echo "<div class='error'>" ;
        echo __('You do not have access to this action.');
    echo "</div>" ;
} else {
	$page->breadcrumbs
		->add(__m('Manage Course Blocks'));

	$settingGateway = $container->get(SettingGateway::class);
    $gibbonSchoolYearID = $_REQUEST['gibbonSchoolYearID'] ?? $settingGateway->getSettingByScope('Course Selection', 'activeSchoolYear');

    $page->navigator->addSchoolYearNavigation($gibbonSchoolYearID);

    $navigation = new SchoolYearNavigation($pdo, $session);
    $nextYear = $navigation->getNextYear($gibbonSchoolYearID);

    $gateway = $container->get(BlocksGateway::class);

    // QUERY
    $criteria = $gateway->newQueryCriteria(true)
        ->sortBy(['name'])
        ->pageSize(50)
        ->fromPOST();

    $blocks = $gateway->queryAllBySchoolYear($criteria, $gibbonSchoolYearID);

    // TABLE
    $table = DataTable::createPaginated('blocks', $criteria);
    $table->setTitle(__('View'));

    if (!empty($nextYear)) {
        $table->addHeaderAction('copy', __('Copy All To Next Year'))
            ->setURL('/modules/Course Selection/blocks_manage_copyProcess.php')
            ->addParam('gibbonSchoolYearID', $gibbonSchoolYearID)
            ->addParam('gibbonSchoolYearIDNext', $nextYear['gibbonSchoolYearID'])
            ->setIcon('copy')
            ->addConfirmation(__('Are you sure you want to do this? All course blocks, but not their requests, will be copied.'))
            ->displayLabel()
            ->directLink();
    }

    $table->addHeaderAction('add', __('Add'))
        ->addParam('gibbonSchoolYearID', $gibbonSchoolYearID)
        ->setURL('/modules/Course Selection/blocks_manage_addEdit.php')
        ->displayLabel();

    $table->addColumn('schoolYearName', __('School Year'));

    $table->addColumn('departmentName', __('Departments'));

    $table->addColumn('name', __('Name'));

    $table->addColumn('courseCount', __('Courses'));

    $actions = $table->addActionColumn()
        ->addParam('courseSelectionBlockID')
        ->addParam('gibbonSchoolYearID', $gibbonSchoolYearID)
        ->format(function ($resource, $actions) {
            $actions->addAction('edit', __('Edit'))
                ->setURL('/modules/Course Selection/blocks_manage_addEdit.php');
            $actions->addAction('delete', __('Delete'))
                ->setURL('/modules/Course Selection/blocks_manage_delete.php');
        });

    echo $table->render($blocks);
}

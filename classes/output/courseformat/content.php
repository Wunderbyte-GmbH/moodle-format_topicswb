<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Contains the default content output class.
 *
 * @package   format_topicswb
 * @copyright 2020 Ferran Recio <ferran@moodle.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace format_topicswb\output\courseformat;

use core_courseformat\output\local\content as content_base;
use renderer_base;

/**
 * Base class to render a course content.
 *
 * @package   format_topicswb
 * @copyright 2020 Ferran Recio <ferran@moodle.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class content extends content_base {

    /**
     * @var bool Topic format has also add section after each topic.
     */
    protected $hasaddsection = true;

    public function get_template_name(\renderer_base $renderer): string {
        return 'format_topicswb/local/content';
    }
    /**
     * Export this data so it can be used as the context for a mustache template (core/inplace_editable).
     *
     * @param renderer_base $output typically, the renderer that's calling this function
     * @return stdClass data context for a mustache template
     */
    public function export_for_template(renderer_base $output) {
        global $DB, $PAGE;
        $format = $this->format;    
        $PAGE->requires->js_call_amd('format_topics/mutations', 'init');
        $PAGE->requires->js_call_amd('format_topics/section', 'init');
        $singlesection = $this->format->get_sectionnum();
        $allsections = $this->export_sections($output);

        $firstsections = [];
        $lastsections = [];
        $coursesettings = $format->get_format_options();

        if ($coursesettings['usedefaultsectionslicer']) {
            foreach ($allsections as $index => $section) {
                if (stripos($section->sectionname, 'Coaching') !== false) {
                    $firstsections[] = array_slice($allsections, 0, $index);
                    $lastsections = array_slice($allsections, $index);
                    break;
                }
            }
        }

        $initialsection = '';
        $slicer = $coursesettings['topsections'];
        $firstsix = [];
        if (empty($lastsections)) {
            if ($slicer > 7 && $slicer < 8) {
                $firstsections[] = array_slice($allsections, 0, 4);
                $firstsections[] = array_slice($allsections, 4, $slicer - 4);
                $lastsections = array_slice($allsections, $slicer);
            } else {
                $firstsections[] = array_slice($allsections, 0, $slicer);
                $lastsections = array_slice($allsections, $slicer);
            }
        }
        $data = (object)[
            'editing' => $PAGE->user_is_editing(),
            'title' => $format->page_title(), // This method should be in the course_format class.
            'initialsection' => $initialsection,
            'allsections' => $allsections,
            'sections' => $allsections,
            'lastsections' => $lastsections,
            'firstsix' => $firstsections,
            'format' => $format->get_format(),
            'sectionreturn' => null,
            'single' => $singlesection,
        ];


        // The single section format has extra navigation.
        if ($this->format->get_sectionid()) {
            $singlesectionnum = $this->format->get_sectionnum();
            if (!$PAGE->theme->usescourseindex) {
                $sectionnavigation = new $this->sectionnavigationclass($format, $singlesectionnum);
                $data->sectionnavigation = $sectionnavigation->export_for_template($output);

                $sectionselector = new $this->sectionselectorclass($format, $sectionnavigation);
                $data->sectionselector = $sectionselector->export_for_template($output);
            }
            $data->hasnavigation = true;
            $data->singlesection = array_shift($data->sections);
            $data->sectionreturn = $singlesectionnum;
            $data->maincoursepage = "test";
            
        }

        if ($this->hasaddsection) {
            $addsection = new $this->addsectionclass($format);
            $data->numsections = $addsection->export_for_template($output);
        }

        if ($format->show_editor()) {
            $bulkedittools = new $this->bulkedittoolsclass($format);
            $data->bulkedittools = $bulkedittools->export_for_template($output);
        }

        return $data;
    }
}

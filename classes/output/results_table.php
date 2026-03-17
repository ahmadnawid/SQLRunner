<?php
namespace report_sqlrunner\output;

defined('MOODLE_INTERNAL') || die();

use html_table;
use moodle_url;
use html_writer;

class results_table {

    public static function from_records(array $records = null) {
        if (empty($records)) {
            return null;
        }

        $first   = reset($records);
        $columns = array_keys((array)$first);

        $table       = new html_table();
        $table->head = $columns;

        foreach ($records as $row) {
            $row = (array)$row;
            $cells = [];

            foreach ($columns as $col) {
                $value = $row[$col];

                // Make course links clickable
                if (in_array($col, ['courseid', 'course_id'])) {
                    if (!empty($value)) {
                        $url = new moodle_url('/course/view.php', ['id' => $value]);
                        $value = html_writer::link($url, $value);
                    }
                }

                // Make user links clickable
                if (in_array($col, ['userid', 'user_id'])) {
                    if (!empty($value)) {
                        $url = new moodle_url('/user/profile.php', ['id' => $value]);
                        $value = html_writer::link($url, $value);
                    }
                }

                // Do NOT escape HTML here
                $cells[] = $value;
            }

            $table->data[] = $cells;
        }

        return $table;
    }
}


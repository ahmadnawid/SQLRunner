<?php
namespace report_sqlrunner\local;

defined('MOODLE_INTERNAL') || die();

class query_manager {

    public static function get_all() {
        global $DB;
        return $DB->get_records('report_sqlrunner_queries', null, 'name ASC');
    }

    public static function get($id) {
        global $DB;
        return $DB->get_record('report_sqlrunner_queries', ['id' => $id]);
    }

    public static function delete($id) {
        global $DB;
        return $DB->delete_records('report_sqlrunner_queries', ['id' => $id]);
    }

    public static function update($id, $name, $sql) {
        global $DB;
        $record = $DB->get_record('report_sqlrunner_queries', ['id' => $id]);
        if (!$record) {
            return false;
        }
        $record->name         = $name;
        $record->querytext    = $sql;
        $record->timemodified = time();
        return $DB->update_record('report_sqlrunner_queries', $record);
    }

    public static function insert($name, $sql) {
        global $DB;
        $record = (object)[
            'name'         => $name,
            'querytext'    => $sql,
            'timecreated'  => time(),
            'timemodified' => time()
        ];
        return $DB->insert_record('report_sqlrunner_queries', $record);
    }
}


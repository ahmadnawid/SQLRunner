<?php
namespace report_sqlrunner\local;

defined('MOODLE_INTERNAL') || die();

class sql_validator {

    public static function is_safe_select(string $sql): bool {
        $lower = strtolower(trim($sql));

        if (strpos($lower, 'select') !== 0) {
            return false;
        }

        $blocked = ['delete', 'update', 'insert', 'drop', 'alter', 'truncate'];

        foreach ($blocked as $word) {
            if (preg_match('/\b' . $word . '\b/i', $sql)) {
                return false;
            }
        }

        return true;
    }
}


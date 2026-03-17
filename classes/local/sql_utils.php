<?php
namespace report_sqlrunner\local;

defined('MOODLE_INTERNAL') || die();

class sql_utils {

    /**
     * Remove trailing semicolon and whitespace.
     */
    public static function clean_sql(string $sql): string {
        return rtrim($sql, " \t\n\r\0\x0B;");
    }

    /**
     * Detect if SQL already contains LIMIT or OFFSET.
     */
    public static function has_limit_or_offset(string $sql): bool {
        $lower = strtolower($sql);
        $lower = preg_replace('/\s+/', ' ', $lower);
        return preg_match('/\blimit\b/', $lower) ||
               preg_match('/\boffset\b/', $lower);
    }
}


<?php
require('../../config.php');

require_login();
$context = context_system::instance();
require_capability('report/sqlrunner:view', $context);

$PAGE->set_context($context);
$PAGE->set_url('/report/sqlrunner/index.php');
$PAGE->set_title(get_string('pluginname', 'report_sqlrunner'));
$PAGE->set_heading(get_string('pluginname', 'report_sqlrunner'));
$PAGE->set_cacheable(false);

require_once($CFG->dirroot . '/report/sqlrunner/classes/form/sql_form.php');

use report_sqlrunner\local\sql_utils;
use report_sqlrunner\form\sql_form;
use report_sqlrunner\local\query_manager;
use report_sqlrunner\local\sql_validator;
use report_sqlrunner\output\results_table;



// ============================================================
// 0. Handle export requests (CSV / PDF) – currently unused
// ============================================================
if (!empty(optional_param('exportcsv', null, PARAM_RAW))) {
    $sql = required_param('exportquery', PARAM_RAW);
    export_csv($sql);
}

if (!empty(optional_param('exportpdf', null, PARAM_RAW))) {
    $sql = required_param('exportquery', PARAM_RAW);
    export_pdf($sql);
}

echo $OUTPUT->header();

echo "<style>
    select[name='loadquery'] option:checked {
        font-weight: bold;
        background-color: #d9edf7; /* light blue */
        color: #000;
    }
</style>";



/* ============================================================
   1. Load saved queries
   ============================================================ */
$saved = query_manager::get_all();

$loadid  = optional_param('loadquery', 0, PARAM_INT);
$prefill = null;

/* ============================================================
   2. Handle Load / Edit / Delete BEFORE creating the form
   ============================================================ */

// EDIT
if (optional_param('editbutton', null, PARAM_RAW) && $loadid) {
    $prefill = query_manager::get($loadid);
}

// DELETE
if (optional_param('deletebutton', null, PARAM_RAW)) {
    $deleteid = $loadid ?: optional_param('savedqueryid', 0, PARAM_INT);
    if ($deleteid) {
        query_manager::delete($deleteid);
        echo $OUTPUT->notification('Saved query deleted.', 'success');
        redirect(new moodle_url('/report/sqlrunner/index.php'));
    }
}

// LOAD
if ($loadid && !optional_param('editbutton', null, PARAM_RAW)) {
    $prefill = query_manager::get($loadid);
    $loadingmode = true;
}
else {
    $loadingmode = false;
}

/* ============================================================
   3. Create the form
   ============================================================ */
$mform = new sql_form(null, ['loadingmode' => $loadingmode]);

$query = optional_param('sql', '', PARAM_RAW);

if ($mform->is_submitted()) {
    $data = $mform->get_data();
    if (!empty($data->query)) {
        $query = $data->query;
    }
}


/* ============================================================
   4. Prefill form if loading/editing
   ============================================================ */
if ($prefill) {
    $mform->set_data([
        'query'        => $prefill->querytext,
        'savename'     => $prefill->name,
        'savedqueryid' => $prefill->id,
    ]);
}

/* ============================================================
   5. Show Saved Query Toolbar ONLY if form is NOT submitted
   ============================================================ */
if (!$mform->is_submitted() && $saved) {

    $options = ['' => 'Select saved query'];
    foreach ($saved as $s) {
        $options[$s->id] = $s->name;
    }

    echo html_writer::start_tag('form', [
        'method' => 'post',
        'style'  => 'display:flex; align-items:center; gap:10px; margin-top:15px;',
    ]);

    echo html_writer::select($options, 'loadquery', $loadid, null);

    echo html_writer::script("
        document.querySelector('select[name=\"loadquery\"]').addEventListener('change', function() {
            this.form.submit();
        });
    ");

    //echo html_writer::empty_tag('input', [
      //  'type'  => 'submit',
       // 'name'  => 'loadbutton',
       // 'value' => 'Load',
        //'class' => 'btn btn-primary',
    //]);

    echo html_writer::empty_tag('input', [
        'type'  => 'submit',
        'name'  => 'editbutton',
        'value' => 'Edit',
        'class' => 'btn btn-secondary',
    ]);

    echo html_writer::empty_tag('input', [
        'type'    => 'submit',
        'name'    => 'deletebutton',
        'value'   => 'Delete',
        'class'   => 'btn btn-danger',
        'onclick' => "var sel=document.getElementsByName('loadquery')[0];
                      var name=sel.options[sel.selectedIndex].text;
                      if (!sel.value) { alert('Please select a query to delete.'); return false; }
                      return confirm('Are you sure you want to delete \"' + name + '\"?');",
    ]);

    echo html_writer::end_tag('form');
}

/* ============================================================
   6. Process form submission (Run / Save)
   ============================================================ */

// If we have a query (from form or from URL), process it
if (!empty($query)) {

    // If form was submitted, we may have $data (for save/edit)
    if (!empty($data)) {
        /* ---------- SAVE ---------- */
        if (!empty($data->savequery)) {

            if (!empty($data->savename)) {

                if (!empty($data->savedqueryid)) {
                    query_manager::update($data->savedqueryid, $data->savename, $query);
                    echo $OUTPUT->notification('Query updated successfully', 'success');

                } else {
                    query_manager::insert($data->savename, $query);
                    echo $OUTPUT->notification('Query saved successfully', 'success');
                }

            } else {
                echo $OUTPUT->notification('Please enter a name before saving.', 'error');
            }
        }
    }


    /* ---------- RUN QUERY ---------- */
    if (!sql_validator::is_safe_select($query)) {
        echo $OUTPUT->notification('Only safe SELECT queries are allowed.', 'error');

    } else {
        try {
	    $cleanquery = sql_utils::clean_sql($query);
	    $haslimit   = sql_utils::has_limit_or_offset($cleanquery);

            if ($haslimit) {
                // User controls pagination → do NOT add LIMIT/OFFSET
                $paginatedsql = $cleanquery;
                $total = null; // no pagination bar

            } else {
                // Pagination setup
                $page     = optional_param('page', 0, PARAM_INT);
                $perpage  = 50;
                $offset   = $page * $perpage;

                // Add pagination safely
                $paginatedsql = $cleanquery . " LIMIT $perpage OFFSET $offset";

                // Count total rows using subquery
                $countsql = "SELECT COUNT(*) FROM ($cleanquery) AS sub";
                $total = $DB->get_field_sql($countsql);
            }

            // Execute final SQL
            $results = $DB->get_records_sql($paginatedsql);

            $table = results_table::from_records($results);

            if ($table) {
                echo html_writer::table($table);
            } else {
                echo $OUTPUT->notification('No results found.', 'info');
            }

            if ($total !== null) {
                // Pagination bar
                $baseurl = new moodle_url('/report/sqlrunner/index.php', [
                    'sql'     => $query,
                    'loadquery' => $loadid,
                ]);

                echo $OUTPUT->paging_bar($total, $page, $perpage, $baseurl);
            }

            // Export buttons (CSV / PDF)
            echo html_writer::start_tag('form', [
                'method' => 'post',
                'style'  => 'margin-top:20px;',
            ]);

            echo html_writer::empty_tag('input', [
                'type'  => 'hidden',
                'name'  => 'exportquery',
                'value' => $query,
            ]);

            echo html_writer::link(
                new moodle_url('/report/sqlrunner/export.php', [
                    'type' => 'csv',
                    'sql'  => urlencode($query),
                ]),
                'Export CSV',
                ['class' => 'btn btn-success', 'style' => 'margin-right:10px;']
            );

            echo html_writer::link(
                new moodle_url('/report/sqlrunner/export.php', [
                    'type' => 'pdf',
                    'sql'  => urlencode($query),
                ]),
                'Export PDF',
                ['class' => 'btn btn-warning']
            );

            echo html_writer::end_tag('form');

        } catch (Exception $e) {
            echo $OUTPUT->notification('Error running query: ' . $e->getMessage(), 'error');
        }
    }

    // Back button
    echo html_writer::tag(
        'p',
        html_writer::link(
            new moodle_url('/report/sqlrunner/index.php'),
            'Back to query form',
            ['class' => 'btn btn-secondary']
        ),
        ['style' => 'margin-top:20px;']
    );

} else {

    /* ============================================================
       7. Display form
       ============================================================ */
    $mform->display();

}

echo $OUTPUT->footer();


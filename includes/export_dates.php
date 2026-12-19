<?php
// Accept optional ISO dates, rejecting invalid or reversed ranges before CSV headers.
function exportDateRange() {
    $start = $_GET['start_date'] ?? '';
    $end = $_GET['end_date'] ?? '';
    foreach ([$start, $end] as $date) {
        if (!is_string($date)) { http_response_code(400); exit('Invalid date.'); }
        if ($date !== '') {
            $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            if (!$d || $d->format('Y-m-d') !== $date) { http_response_code(400); exit('Use valid dates in YYYY-MM-DD format.'); }
        }
    }
    if ($start !== '' && $end !== '' && $start > $end) { http_response_code(400); exit('Start date must be on or before end date.'); }
    return [$start, $end];
}

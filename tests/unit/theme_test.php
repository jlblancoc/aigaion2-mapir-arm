<?php
// helpers/theme_helper.php: the processing time in the footer.

require_once APPPATH.'helpers/theme_helper.php';

check_same('254 ms', format_duration(0.2539), 'three significant digits, in milliseconds');
check_same('12.3 ms', format_duration(0.01234), 'with one decimal under 100');
check_same('1.23 s', format_duration(1.234), 'in seconds from one');
check_same("590 \u{00B5}s", format_duration(0.00059), 'in microseconds under one millisecond');
check_same('1.00 s', format_duration(0.9996), 'rounding up to the next unit');

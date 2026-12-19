<?php
// helpers/escape_helper.php: escaping for views

require_once APPPATH.'helpers/escape_helper.php';

check_same('O&#039;Brien &amp; &lt;b&gt;&quot;x&quot;', e('O\'Brien & <b>"x"'), 'e() escapes text and attribute values');
check_same('Núñez', e('Núñez'), 'and keeps UTF-8 text');
check_same('', e(null), 'null is empty');
check_same('7', e(7), 'numbers are written as text');
check_same('"\u003C\/script\u003E \u0027a\u0027 \u0022b\u0022 \u0026"', e_js('</script> \'a\' "b" &'),
    'e_js() writes a JavaScript string that is safe in a script or an attribute');
check_same('[1,"x"]', e_js(array(1, 'x')), 'and arrays');

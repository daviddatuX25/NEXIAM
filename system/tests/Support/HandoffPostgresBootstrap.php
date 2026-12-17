<?php

$database = getenv('NEXIAM_HANDOFF_PG_TEST_DATABASE');
if (getenv('NEXIAM_HANDOFF_PG_TESTS') !== '1'
    || ! is_string($database)
    || preg_match('/\Acapstone_handoff_seed_test_[a-f0-9]{8}\z/', $database) !== 1
    || getenv('DB_DATABASE') !== $database
    || getenv('DB_CONNECTION') !== 'pgsql'
    || getenv('NEXIAM_TEST_PIN_SQLITE') !== '0'
    || ! in_array(getenv('DB_URL'), [false, ''], true)
    || ! is_string(getenv('DB_HOST')) || getenv('DB_HOST') === ''
    || ! is_string(getenv('DB_PORT')) || getenv('DB_PORT') === ''
    || ! is_string(getenv('DB_USERNAME')) || getenv('DB_USERNAME') === '') {
    throw new RuntimeException('Handoff PostgreSQL regressions require an explicitly isolated capstone_handoff_seed_test_<8 hex> database and exact console environment.');
}

require dirname(__DIR__, 2).'/vendor/autoload.php';

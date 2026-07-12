<?php
require_once __DIR__ . '/../src/validation.php';

function assert_true(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "FAILED: {$message}\n");
        exit(1);
    }
    fwrite(STDOUT, "PASSED: {$message}\n");
}

assert_true(validate_ticket('Cannot login', 'User sees a blank page.', 'high') === [], 'valid ticket passes validation');
assert_true(in_array('Ticket title is required.', validate_ticket('', 'Description is present.', 'medium'), true), 'empty title is rejected');
assert_true(in_array('Ticket description is required.', validate_ticket('Title', '', 'medium'), true), 'empty description is rejected');
assert_true(in_array('Invalid priority selected.', validate_ticket('Title', 'Description', 'urgent'), true), 'invalid priority is rejected');

fwrite(STDOUT, "All validation tests passed.\n");

<?php
require_once __DIR__ . '/../src/validation.php';

function assert_true(bool $condition, string $message, string $hint = ''): void
{
    if (!$condition) {
        fwrite(STDOUT, "FAILED: {$message}\n");
        if ($hint !== '') {
            fwrite(STDOUT, "HINT: {$hint}\n");
        }
        exit(1);
    }
    fwrite(STDOUT, "PASSED: {$message}\n");
}

assert_true(
    validate_ticket('Cannot login', 'User sees a blank page.', 'high') === [],
    'valid ticket passes validation'
);

assert_true(
    in_array('Ticket title is required.', validate_ticket('', 'Description is present.', 'medium'), true),
    'empty title is rejected',
    'The title validation block in app/src/validation.php is missing or commented out.'
);

assert_true(
    in_array('Ticket description is required.', validate_ticket('Title', '', 'medium'), true),
    'empty description is rejected',
    'The description validation block in app/src/validation.php is missing or commented out.'
);

assert_true(
    in_array('Invalid priority selected.', validate_ticket('Title', 'Description', 'urgent'), true),
    'invalid priority is rejected',
    'The priority validation block in app/src/validation.php is missing or changed.'
);

fwrite(STDOUT, "All validation tests passed.\n");
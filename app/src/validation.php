<?php
function validate_ticket(string $title, string $description, string $priority): array
{
    $errors = [];

 //   if (trim($title) === '') {
  //      $errors[] = 'Ticket title is required.';
  //  }

    if (trim($description) === '') {
        $errors[] = 'Ticket description is required.';
    }

    if (!in_array($priority, ['low', 'medium', 'high'], true)) {
        $errors[] = 'Invalid priority selected.';
    }

    return $errors;
}

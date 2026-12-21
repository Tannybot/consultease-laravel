@include('shared.profile', [
    'cardRole' => 'Student',
    'fields' => [
        'Date of birth' => $person->sdob,
        'Address' => $person->saddress,
    ],
])

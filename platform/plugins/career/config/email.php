<?php

// config/plugins/career.php or similar
return [
    'name'        => 'Career Job',
    'description' => 'Receive notification when someone applies for a job position.',
    'templates'   => [
        'notice' => [
            'title'       => 'Send notice to administrator',
            'description' => 'Email template to send notice to administrator when a new candidate applies for a job.',
            'subject'     => 'New Job Applicant: {{ candidate_name }} applied for {{ job_name }} at {{ site_title }}',
            'can_off'     => true,
        ],
    ],
    'variables'   => [
        'candidate_name'    => 'Applicant Full Name',
        'candidate_email'   => 'Applicant Email Address',
        'candidate_phone'   => 'Applicant Phone Number',
        // 'candidate_cover'   => 'Cover Letter / Message',
        'candidate_cv'      => 'CV/Resume Download Link',
        'job_name'          => 'Job Position Applied For',
        'site_title'        => 'Site Title',
    ],
];
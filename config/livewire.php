<?php

return [
    'component_layout' => 'filament-panels::components.layout.simple',
    'temporary_file_upload' => [
        'rules' => ['required', 'file', 'max:1048576'],
        'max_upload_time' => 30,
    ],
];

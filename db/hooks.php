<?php
defined('MOODLE_INTERNAL') || die();

$callbacks = [
    [
        'hook' => 'after_config',
        'callback' => 'local_chatbot_after_config'
    ]
];
<?php
defined('MOODLE_INTERNAL') || die();

$observers = [
    [
        'eventname' => '\core\event\course_created',
        'callback' => 'local_chatbot_invalidate_course_cache',
        'priority' => 0,
    ],
    [
        'eventname' => '\core\event\user_enrolment_created',
        'callback' => 'local_chatbot_invalidate_enrolment_cache',
        'priority' => 0,
    ],
    [
        'eventname' => '\core\event\user_enrolment_updated',
        'callback' => 'local_chatbot_invalidate_enrolment_cache',
        'priority' => 0,
    ],
    [
        'eventname' => '\core\event\course_module_created',  // Para nuevos módulos como tareas o quizzes
        'callback' => 'local_chatbot_invalidate_module_cache',
        'priority' => 0,
    ],
];
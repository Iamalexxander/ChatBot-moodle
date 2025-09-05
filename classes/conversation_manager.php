<?php
defined('MOODLE_INTERNAL') || die();

class conversation_manager {
    private $db;
    private $userid;
    private $session_key;
    
    public function __construct($userid, $db) {
        $this->userid = $userid;
        $this->db = $db;
        $this->session_key = 'chatbot_conversation_' . $userid;
        
        // Asegurar que la sesión esté iniciada
        if (!isset($_SESSION)) {
            @session_start();
        }
    }
    
    public function get_conversation_history() {
        $history = $_SESSION[$this->session_key] ?? [];
        return array_slice($history, -10);
    }
    
    public function add_message($role, $content) {
        if (!isset($_SESSION[$this->session_key])) {
            $_SESSION[$this->session_key] = [];
        }
        
        $_SESSION[$this->session_key][] = [
            'role' => $role,
            'content' => $content,
            'timestamp' => time()
        ];
        
        // Mantener solo los últimos 20 mensajes
        if (count($_SESSION[$this->session_key]) > 20) {
            $_SESSION[$this->session_key] = array_slice($_SESSION[$this->session_key], -20);
        }
    }
    
    public function clear_conversation() {
        unset($_SESSION[$this->session_key]);
    }
    
    public function get_user_context() {
        global $USER;
        
        $context = [];
        
        try {
            // Contar tareas pendientes con consulta segura
            $pending_assignments = $this->safe_count_query(
                "SELECT COUNT(*) FROM {assign} a
                 JOIN {enrol} e ON e.courseid = a.course
                 JOIN {user_enrolments} ue ON ue.enrolid = e.id
                 WHERE ue.userid = ? AND a.duedate > ?",
                [$this->userid, time()]
            );
            
            // Contar tareas vencidas
            $overdue_assignments = $this->safe_count_query(
                "SELECT COUNT(*) FROM {assign} a
                 JOIN {enrol} e ON e.courseid = a.course
                 JOIN {user_enrolments} ue ON ue.enrolid = e.id
                 WHERE ue.userid = ? AND a.duedate < ? AND a.duedate > 0",
                [$this->userid, time()]
            );
            
            // Contar cuestionarios disponibles
            $available_quizzes = $this->safe_count_query(
                "SELECT COUNT(*) FROM {quiz} q
                 JOIN {enrol} e ON e.courseid = q.course
                 JOIN {user_enrolments} ue ON ue.enrolid = e.id
                 WHERE ue.userid = ? AND (q.timeclose = 0 OR q.timeclose > ?)",
                [$this->userid, time()]
            );
            
            // Contar cursos activos
            $active_courses = $this->safe_count_query(
                "SELECT COUNT(*) FROM {course} c
                 JOIN {enrol} e ON e.courseid = c.id
                 JOIN {user_enrolments} ue ON ue.enrolid = e.id
                 WHERE ue.userid = ? AND c.visible = 1 AND c.id > 1",
                [$this->userid]
            );
            
            $context['user_stats'] = [
                'pending_assignments' => $pending_assignments,
                'overdue_assignments' => $overdue_assignments,
                'available_quizzes' => $available_quizzes,
                'active_courses' => $active_courses
            ];
            
            // Obtener elementos urgentes de forma segura
            $context['urgent_items'] = $this->get_urgent_items_safe();
            
        } catch (Exception $e) {
            // Si hay error en las consultas, usar valores por defecto
            $context['user_stats'] = [
                'pending_assignments' => 0,
                'overdue_assignments' => 0,
                'available_quizzes' => 0,
                'active_courses' => 0
            ];
            $context['urgent_items'] = [];
        }
        
        $context['conversation_history'] = $this->get_conversation_history();
        
        return $context;
    }
    
    private function safe_count_query($sql, $params) {
        try {
            return $this->db->count_records_sql($sql, $params);
        } catch (Exception $e) {
            return 0;
        }
    }
    
    private function get_urgent_items_safe() {
        try {
            $three_days = time() + (3 * 24 * 60 * 60);
            
            $sql = "SELECT a.id, a.name, a.duedate, 'assignment' as type
                    FROM {assign} a
                    JOIN {enrol} e ON e.courseid = a.course
                    JOIN {user_enrolments} ue ON ue.enrolid = e.id
                    WHERE ue.userid = ? AND a.duedate BETWEEN ? AND ?
                    UNION
                    SELECT q.id, q.name, q.timeclose as duedate, 'quiz' as type
                    FROM {quiz} q
                    JOIN {enrol} e ON e.courseid = q.course
                    JOIN {user_enrolments} ue ON ue.enrolid = e.id
                    WHERE ue.userid = ? AND q.timeclose BETWEEN ? AND ?
                    ORDER BY duedate ASC";
            
            return $this->db->get_records_sql($sql, [
                $this->userid, time(), $three_days,
                $this->userid, time(), $three_days
            ]) ?: [];
        } catch (Exception $e) {
            return [];
        }
    }
    
    public function get_user_name() {
        global $USER;
        
        if (!empty($USER->firstname)) {
            return $USER->firstname;
        }
        
        return 'Usuario';
    }
}
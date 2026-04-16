<?php
/**
 * ============================================================
 * UTILITY FUNCTIONS
 * ============================================================
 * Reusable helper functions used across the application.
 * These handle common tasks like input validation,
 * date formatting, and attendance calculations.
 * ============================================================
 */

require_once __DIR__ . '/supabase.php';

/**
 * Sanitize user input to prevent XSS attacks
 * 
 * Removes HTML tags and special characters from input.
 * ALWAYS use this on any data that comes from the user.
 *
 * @param string $input - Raw user input
 * @return string       - Cleaned, safe string
 */
function sanitize($input) {
    $input = trim($input);           // Remove whitespace from edges
    $input = strip_tags($input);     // Remove HTML tags
    $input = htmlspecialchars($input, ENT_QUOTES, 'UTF-8'); // Encode special chars
    return $input;
}

/**
 * Validate an email address
 *
 * @param string $email
 * @return bool
 */
function is_valid_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Get today's date in YYYY-MM-DD format
 *
 * @return string
 */
function today() {
    return date('Y-m-d');
}

/**
 * Get the current time in HH:MM:SS format
 *
 * @return string
 */
function now_time() {
    return date('H:i:s');
}

/**
 * Format a time string for display (HH:MM)
 *
 * @param string $time - Time in HH:MM:SS format
 * @return string      - Time in HH:MM format
 */
function format_time($time) {
    if (!$time) return '--:--';
    return substr($time, 0, 5); // Take only HH:MM
}

/**
 * Format a date for display in French style
 *
 * @param string $date - Date in YYYY-MM-DD format
 * @return string      - Date like "16 Avril 2026"
 */
function format_date_fr($date) {
    $months = [
        1 => 'Janvier', 2 => 'Fevrier', 3 => 'Mars', 4 => 'Avril',
        5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Aout',
        9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Decembre'
    ];

    $parts = explode('-', $date);
    $day = intval($parts[2]);
    $month = $months[intval($parts[1])];
    $year = $parts[0];

    return "{$day} {$month} {$year}";
}

/**
 * Convert minutes to a readable "Xh Ymin" format
 *
 * @param int $minutes - Total minutes
 * @return string      - Formatted like "7h 30min"
 */
function minutes_to_hours($minutes) {
    if ($minutes <= 0) return '0h 0min';

    $hours = floor($minutes / 60);
    $mins = $minutes % 60;

    return "{$hours}h {$mins}min";
}

/**
 * Calculate duration in minutes between two times
 *
 * @param string $start - Start time (HH:MM:SS)
 * @param string $end   - End time (HH:MM:SS)
 * @return int          - Duration in minutes
 */
function calculate_duration($start, $end) {
    $start_ts = strtotime($start);
    $end_ts = strtotime($end);

    if ($end_ts <= $start_ts) return 0;

    return round(($end_ts - $start_ts) / 60);
}

// -----------------------------------------------
// ATTENDANCE FUNCTIONS
// -----------------------------------------------

/**
 * Get today's attendance record for an employee
 *
 * @param string $employe_id - The employee's UUID
 * @return array|null        - The record, or null if not found
 */
function get_today_pointage($employe_id) {
    $date = today();
    $result = supabase_query('pointages', "employe_id=eq.{$employe_id}&date=eq.{$date}");

    if (!empty($result) && !isset($result['error'])) {
        return $result[0];
    }
    return null;
}

/**
 * Clock IN - Record the employee's entry time
 *
 * @param string $employe_id
 * @return array - Success or error
 */
function clock_in($employe_id) {
    // Check if already clocked in today
    $existing = get_today_pointage($employe_id);
    if ($existing) {
        return ['error' => 'Vous avez deja pointe votre entree aujourd\'hui.'];
    }

    // Create a new attendance record with entry time
    $data = [
        'employe_id' => $employe_id,
        'date' => today(),
        'heure_entree' => now_time()
    ];

    $result = supabase_insert('pointages', $data);

    if (isset($result['error'])) {
        return ['error' => 'Erreur lors du pointage. Veuillez reessayer.'];
    }

    return ['success' => 'Entree enregistree a ' . format_time(now_time())];
}

/**
 * Clock OUT - Record the employee's exit time
 *
 * @param string $employe_id
 * @return array - Success or error
 */
function clock_out($employe_id) {
    // Check if clocked in today
    $existing = get_today_pointage($employe_id);

    if (!$existing) {
        return ['error' => 'Vous devez d\'abord pointer votre entree.'];
    }

    if ($existing['heure_sortie']) {
        return ['error' => 'Vous avez deja pointe votre sortie aujourd\'hui.'];
    }

    // Calculate the duration
    $exit_time = now_time();
    $duration = calculate_duration($existing['heure_entree'], $exit_time);

    // Update the record with exit time and duration
    $result = supabase_update('pointages', 'id=eq.' . $existing['id'], [
        'heure_sortie' => $exit_time,
        'duree_minutes' => $duration
    ]);

    if (isset($result['error'])) {
        return ['error' => 'Erreur lors du pointage. Veuillez reessayer.'];
    }

    return ['success' => 'Sortie enregistree a ' . format_time($exit_time) . '. Duree: ' . minutes_to_hours($duration)];
}

/**
 * Get attendance history for an employee
 *
 * @param string $employe_id - Employee UUID
 * @param string $filter     - 'week', 'month', or 'all'
 * @return array             - List of attendance records
 */
function get_employe_history($employe_id, $filter = 'month') {
    $base_filter = "employe_id=eq.{$employe_id}";

    // Date filtering
    switch ($filter) {
        case 'week':
            // Get records from the last 7 days
            $start = date('Y-m-d', strtotime('-7 days'));
            $base_filter .= "&date=gte.{$start}";
            break;
        case 'month':
            // Get records from the last 30 days
            $start = date('Y-m-d', strtotime('-30 days'));
            $base_filter .= "&date=gte.{$start}";
            break;
        // 'all' = no date filter
    }

    return supabase_query('pointages', $base_filter, '*', 'date.desc');
}

/**
 * Get ALL attendance records (for admin)
 * Includes employee names via a joined query approach
 *
 * @param string $employe_filter - Specific employee ID or 'all'  
 * @param string $date_from      - Start date
 * @param string $date_to        - End date
 * @return array                  - Records with employee info
 */
function get_all_history($employe_filter = 'all', $date_from = '', $date_to = '') {
    $filters = '';

    if ($employe_filter && $employe_filter !== 'all') {
        $filters .= "employe_id=eq.{$employe_filter}";
    }

    if ($date_from) {
        $filters .= ($filters ? '&' : '') . "date=gte.{$date_from}";
    }

    if ($date_to) {
        $filters .= ($filters ? '&' : '') . "date=lte.{$date_to}";
    }

    // Use PostgREST embedded resource to get employee name
    $result = supabase_query('pointages', $filters, '*, employes(nom, prenom, poste)', 'date.desc');

    return $result;
}

// -----------------------------------------------
// ADMIN FUNCTIONS
// -----------------------------------------------

/**
 * Get list of all employees
 *
 * @return array - List of employee records
 */
function get_all_employes() {
    return supabase_query('employes', '', '*', 'nom.asc');
}

/**
 * Get employees who are present today
 *
 * @return array - List of today's attendance with employee info
 */
function get_present_today() {
    $date = today();
    return supabase_query('pointages', "date=eq.{$date}", '*, employes(nom, prenom, poste)', 'heure_entree.asc');
}

/**
 * Get count of present employees today
 *
 * @return int
 */
function count_present_today() {
    $present = get_present_today();
    if (isset($present['error'])) return 0;
    return count($present);
}

/**
 * Get employees who are absent today (not clocked in)
 *
 * @return array - List of absent employees
 */
function get_absent_today() {
    // Get all active employees
    $all_employes = supabase_query('employes', 'actif=eq.true');
    if (isset($all_employes['error'])) return [];

    // Get IDs of employees present today
    $present = get_present_today();
    $present_ids = [];
    if (!isset($present['error'])) {
        foreach ($present as $p) {
            $present_ids[] = $p['employe_id'];
        }
    }

    // Filter: keep only those NOT in present list
    $absent = [];
    foreach ($all_employes as $emp) {
        if (!in_array($emp['id'], $present_ids)) {
            $absent[] = $emp;
        }
    }

    return $absent;
}

/**
 * Display a flash message (success or error)
 * 
 * Stores message in session, displayed on next page load.
 *
 * @param string $type    - 'success' or 'error'
 * @param string $message - The message text
 */
function set_flash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Get and clear the flash message
 *
 * @return array|null - The flash message, or null
 */
function get_flash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']); // Clear after reading
        return $flash;
    }
    return null;
}

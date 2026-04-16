<?php
/**
 * ============================================================
 * SUPABASE CONNECTION HELPER
 * ============================================================
 * This file handles ALL communication with Supabase.
 * It uses PHP's cURL to make HTTP requests to the Supabase REST API.
 *
 * HOW IT WORKS:
 * - Supabase exposes a REST API (PostgREST) for database operations
 * - We send HTTP requests (GET, POST, PATCH, DELETE) to this API
 * - We authenticate using the service_role key (full access)
 * - Responses come back as JSON, which we decode into PHP arrays
 *
 * SETUP:
 * 1. Go to your Supabase project dashboard
 * 2. Go to Settings > API
 * 3. Copy your Project URL and service_role key
 * 4. Paste them below
 * ============================================================
 */

// -----------------------------------------------
// CONFIGURATION - Replace with YOUR Supabase credentials
// -----------------------------------------------
define('SUPABASE_URL', 'https://YOUR_PROJECT_ID.supabase.co');  // Your Supabase project URL
define('SUPABASE_KEY', 'YOUR_SERVICE_ROLE_KEY');                  // service_role key (NOT anon key!)
define('SUPABASE_ANON_KEY', 'YOUR_ANON_KEY');                     // anon key (for auth)

/**
 * Make a request to the Supabase REST API
 * 
 * This is the MAIN function that talks to Supabase.
 * All other functions use this one internally.
 *
 * @param string $endpoint  - The API path (e.g., '/rest/v1/employes')
 * @param string $method    - HTTP method: GET, POST, PATCH, DELETE
 * @param array  $data      - Data to send (for POST/PATCH)
 * @param array  $headers   - Extra headers to include
 * @return array            - The response from Supabase (decoded JSON)
 */
function supabase_request($endpoint, $method = 'GET', $data = null, $headers = []) {
    // Build the full URL
    $url = SUPABASE_URL . $endpoint;

    // Default headers that Supabase requires
    $default_headers = [
        'apikey: ' . SUPABASE_KEY,                    // API key for authentication
        'Authorization: Bearer ' . SUPABASE_KEY,       // Bearer token
        'Content-Type: application/json',              // We send JSON data
        'Prefer: return=representation'                // Return the created/updated record
    ];

    // Merge any extra headers
    $all_headers = array_merge($default_headers, $headers);

    // Initialize cURL (our HTTP client)
    $ch = curl_init();

    // Configure the request
    curl_setopt($ch, CURLOPT_URL, $url);                    // Where to send
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);         // Return response as string
    curl_setopt($ch, CURLOPT_HTTPHEADER, $all_headers);     // Set headers
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);                  // Timeout after 30 seconds

    // Set the HTTP method and data
    switch ($method) {
        case 'POST':
            curl_setopt($ch, CURLOPT_POST, true);
            if ($data) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            }
            break;
        case 'PATCH':
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PATCH');
            if ($data) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            }
            break;
        case 'DELETE':
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
            break;
        // GET is the default, no extra config needed
    }

    // Execute the request
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    // Handle errors
    if ($error) {
        return ['error' => 'cURL Error: ' . $error];
    }

    // Decode the JSON response into a PHP array
    $decoded = json_decode($response, true);

    // If HTTP status indicates an error, wrap it
    if ($http_code >= 400) {
        return [
            'error' => $decoded['message'] ?? $decoded['error_description'] ?? 'Unknown error',
            'status' => $http_code
        ];
    }

    return $decoded ?? [];
}

/**
 * Query data from a Supabase table
 * 
 * Example: supabase_query('employes', 'role=eq.admin&actif=eq.true')
 *
 * @param string $table   - Table name
 * @param string $filters - PostgREST filter string
 * @param string $select  - Columns to select (default: all)
 * @param string $order   - Order by clause
 * @return array          - Array of matching records
 */
function supabase_query($table, $filters = '', $select = '*', $order = '') {
    $endpoint = "/rest/v1/{$table}?select={$select}";

    // Add filters if provided
    if ($filters) {
        $endpoint .= '&' . $filters;
    }

    // Add ordering if provided
    if ($order) {
        $endpoint .= '&order=' . $order;
    }

    return supabase_request($endpoint, 'GET');
}

/**
 * Insert a new record into a Supabase table
 *
 * @param string $table - Table name
 * @param array  $data  - Associative array of column => value
 * @return array        - The created record
 */
function supabase_insert($table, $data) {
    return supabase_request("/rest/v1/{$table}", 'POST', $data);
}

/**
 * Update record(s) in a Supabase table
 *
 * @param string $table   - Table name
 * @param string $filters - Which records to update (e.g., 'id=eq.abc123')
 * @param array  $data    - Fields to update
 * @return array          - The updated record(s)
 */
function supabase_update($table, $filters, $data) {
    return supabase_request("/rest/v1/{$table}?{$filters}", 'PATCH', $data);
}

/**
 * Delete record(s) from a Supabase table
 *
 * @param string $table   - Table name
 * @param string $filters - Which records to delete
 * @return array          - The deleted record(s)
 */
function supabase_delete($table, $filters) {
    return supabase_request("/rest/v1/{$table}?{$filters}", 'DELETE');
}

/**
 * Authenticate a user with Supabase Auth
 * 
 * Sends email/password to Supabase Auth and gets back a JWT token.
 *
 * @param string $email    - User's email
 * @param string $password - User's password
 * @return array           - Contains access_token, user info, etc.
 */
function supabase_login($email, $password) {
    $data = [
        'email' => $email,
        'password' => $password
    ];

    // Use the anon key for auth requests
    $headers = [
        'apikey: ' . SUPABASE_ANON_KEY,
        'Authorization: Bearer ' . SUPABASE_ANON_KEY,
        'Content-Type: application/json'
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, SUPABASE_URL . '/auth/v1/token?grant_type=password');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);

    $response = curl_exec($ch);
    $error = curl_error($ch);
    curl_close($ch);

    if ($error) {
        return ['error' => 'Connection error: ' . $error];
    }

    return json_decode($response, true);
}

/**
 * Create a new user in Supabase Auth
 * 
 * Used by admins to create employee accounts.
 *
 * @param string $email    - New user's email
 * @param string $password - New user's password
 * @return array           - The created user info
 */
function supabase_create_user($email, $password) {
    $data = [
        'email' => $email,
        'password' => $password,
        'email_confirm' => true  // Auto-confirm email
    ];

    // Admin user creation uses the service_role key
    $headers = [
        'apikey: ' . SUPABASE_KEY,
        'Authorization: Bearer ' . SUPABASE_KEY,
        'Content-Type: application/json'
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, SUPABASE_URL . '/auth/v1/admin/users');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);

    $response = curl_exec($ch);
    $error = curl_error($ch);
    curl_close($ch);

    if ($error) {
        return ['error' => 'Connection error: ' . $error];
    }

    return json_decode($response, true);
}

<?php
/**
 * Plugin Name: Education Speaks CV Submission
 * Plugin URI: https://eshatechnologies.in
 * Description: CV submission form and admin dashboard for Education Speaks.
 * Version: 1.0.2
 * Author: Goverdhan verma
 * Author URI: https://eshatechnologies.in
 * License: GPL v2 or later
 * Text Domain: education-speaks-cv
 * Domain Path: /languages
 * Requires at least: 5.0
 * Requires PHP: 7.2
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Main plugin class
 */
class EducationSpeaksCVSubmission {

    public function __construct() {
        $this->init();
    }

    // Activation
    public static function activate() {
        $instance = new self();
        $instance->create_applications_table();
    }

    public function init() {
        add_action('plugins_loaded', array($this, 'load_textdomain'));
        add_action('init', array($this, 'create_applications_table'));
        // Enqueue scripts
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));

        // Admin menu
        add_action('admin_menu', array($this, 'add_admin_menu'));
        
        // AJAX handlers
        add_action('wp_ajax_app_bulk_update_status', array($this, 'app_ajax_bulk_update_status'));
        add_action('wp_ajax_nopriv_app_bulk_update_status', array($this, 'app_ajax_bulk_update_status'));
        add_action('wp_ajax_export_applications_csv', array($this, 'app_ajax_export_applications_csv'));
        add_action('wp_ajax_nopriv_export_applications_csv', array($this, 'app_ajax_export_applications_csv'));
        add_action('wp_ajax_get_applications', array($this, 'get_applications'));
        add_action('wp_ajax_nopriv_get_applications', array($this, 'get_applications'));
        add_action('wp_ajax_get_application_details', array($this, 'get_application_details'));
        add_action('wp_ajax_nopriv_get_application_details', array($this, 'get_application_details'));
        add_action('wp_ajax_send_application_email', array($this, 'app_ajax_send_application_email'));
        add_action('wp_ajax_nopriv_send_application_email', array($this, 'app_ajax_send_application_email'));
        add_action('wp_ajax_get_filter_options', array($this, 'get_filter_options'));
        add_action('wp_ajax_nopriv_get_filter_options', array($this, 'get_filter_options'));
        add_action('wp_ajax_get_partnerss_list', array($this, 'get_partnerss_list'));
        add_action('wp_ajax_nopriv_get_partnerss_list', array($this, 'get_partnerss_list'));
        add_action('wp_ajax_get_schools_by_nationality', array($this, 'get_schools_by_nationality'));
        add_action('wp_ajax_nopriv_get_schools_by_nationality', array($this, 'get_schools_by_nationality'));
        
        // Point configuration AJAX handlers
        add_action('wp_ajax_get_point_settings', array($this, 'get_point_settings'));
        add_action('wp_ajax_nopriv_get_point_settings', array($this, 'get_point_settings'));
        add_action('wp_ajax_save_point_settings', array($this, 'save_point_settings'));
        add_action('wp_ajax_nopriv_save_point_settings', array($this, 'save_point_settings'));
        add_action('wp_ajax_update_table_structure', array($this, 'update_table_structure'));
        add_action('wp_ajax_nopriv_update_table_structure', array($this, 'update_table_structure'));

        // Also check for regular form submissions
        add_action('elementor_pro/forms/new_record', function($record, $handler) {

            $form_data = $record->get_formatted_data(); 

            try {
                $result = $this->process_elementor_form_data($form_data);

                if ($result && !empty($result['id'])) {

                    // SUCCESS RESPONSE
                    $handler->add_success_message($result['message']);
                    $handler->add_response_data('success', true);
                    $handler->add_response_data('application_id', $result['id']);
                    $handler->add_response_data('score', $result['score']);
                    $handler->add_response_data('status', $result['status']);
                } else {
                    $handler->add_error_message('There was an error processing your application.');
                }

            } catch (Exception $e) {
                $handler->add_error_message('An unexpected error occurred. Please try again.');
            }

        }, 10, 2);

    }

    public function enqueue_scripts() {
        wp_enqueue_script('jquery');
        wp_enqueue_script('frontend-form', plugin_dir_url(__FILE__) . 'js/frontend-form.js', array('jquery'), '1.0', true);
        wp_localize_script('frontend-form', 'ajax_object', array('ajaxurl' => admin_url('admin-ajax.php')));
        
    }

    public function enqueue_admin_scripts() {
        wp_enqueue_script('jquery');
        wp_enqueue_script('admin-applications', plugin_dir_url(__FILE__) . 'js/admin-applications.js', array('jquery'), '1.0', true);
        wp_localize_script('admin-applications', 'ajax_object', array('ajaxurl' => admin_url('admin-ajax.php')));
        wp_enqueue_script('admin-points', plugin_dir_url(__FILE__) . 'js/admin-points.js', array('jquery'), '1.0', true);
        wp_localize_script('admin-points', 'ajax_object', array('ajaxurl' => admin_url('admin-ajax.php')));
    }

    public function load_textdomain() {
        load_plugin_textdomain('education-speaks-cv', false, dirname(plugin_basename(__FILE__)) . '/languages/');
    }

    private function get_country_name($code) {
        $countries = array(
            'Afghanistan' => 'Afghanistan',
            'Albania' => 'Albania',
            'Algeria' => 'Algeria',
            'American Samoa' => 'American Samoa',
            'Andorra' => 'Andorra',
            'AO' => 'Angola',
            'AI' => 'Anguilla',
            'AQ' => 'Antarctica',
            'AG' => 'Antigua and Barbuda',
            'AR' => 'Argentina',
            'AM' => 'Armenia',
            'AW' => 'Aruba',
            'AU' => 'Australia',
            'AT' => 'Austria',
            'AZ' => 'Azerbaijan',
            'BS' => 'Bahamas',
            'BH' => 'Bahrain',
            'BD' => 'Bangladesh',
            'BB' => 'Barbados',
            'BY' => 'Belarus',
            'BE' => 'Belgium',
            'BZ' => 'Belize',
            'BJ' => 'Benin',
            'BM' => 'Bermuda',
            'BT' => 'Bhutan',
            'BO' => 'Bolivia',
            'BA' => 'Bosnia and Herzegovina',
            'BW' => 'Botswana',
            'BV' => 'Bouvet Island',
            'BR' => 'Brazil',
            'IO' => 'British Indian Ocean Territory',
            'BN' => 'Brunei',
            'BG' => 'Bulgaria',
            'BF' => 'Burkina Faso',
            'BI' => 'Burundi',
            'KH' => 'Cambodia',
            'CM' => 'Cameroon',
            'CA' => 'Canada',
            'CV' => 'Cape Verde',
            'KY' => 'Cayman Islands',
            'CF' => 'Central African Republic',
            'TD' => 'Chad',
            'CL' => 'Chile',
            'CN' => 'China',
            'CX' => 'Christmas Island',
            'CC' => 'Cocos (Keeling) Islands',
            'CO' => 'Colombia',
            'KM' => 'Comoros',
            'CG' => 'Congo',
            'CD' => 'Congo (Democratic Republic)',
            'CK' => 'Cook Islands',
            'CR' => 'Costa Rica',
            'CI' => 'Côte d\'Ivoire',
            'HR' => 'Croatia',
            'CU' => 'Cuba',
            'CY' => 'Cyprus',
            'CZ' => 'Czech Republic',
            'DK' => 'Denmark',
            'DJ' => 'Djibouti',
            'DM' => 'Dominica',
            'DO' => 'Dominican Republic',
            'EC' => 'Ecuador',
            'EG' => 'Egypt',
            'SV' => 'El Salvador',
            'GQ' => 'Equatorial Guinea',
            'ER' => 'Eritrea',
            'EE' => 'Estonia',
            'ET' => 'Ethiopia',
            'FK' => 'Falkland Islands',
            'FO' => 'Faroe Islands',
            'FJ' => 'Fiji',
            'FI' => 'Finland',
            'FR' => 'France',
            'GF' => 'French Guiana',
            'PF' => 'French Polynesia',
            'TF' => 'French Southern Territories',
            'GA' => 'Gabon',
            'GM' => 'Gambia',
            'GE' => 'Georgia',
            'DE' => 'Germany',
            'GH' => 'Ghana',
            'GI' => 'Gibraltar',
            'GR' => 'Greece',
            'GL' => 'Greenland',
            'GD' => 'Grenada',
            'GP' => 'Guadeloupe',
            'GU' => 'Guam',
            'GT' => 'Guatemala',
            'GG' => 'Guernsey',
            'GN' => 'Guinea',
            'GW' => 'Guinea-Bissau',
            'GY' => 'Guyana',
            'HT' => 'Haiti',
            'HM' => 'Heard Island and McDonald Islands',
            'VA' => 'Holy See (Vatican City)',
            'HN' => 'Honduras',
            'HK' => 'Hong Kong',
            'HU' => 'Hungary',
            'IS' => 'Iceland',
            'IN' => 'India',
            'ID' => 'Indonesia',
            'IR' => 'Iran',
            'IQ' => 'Iraq',
            'IE' => 'Ireland',
            'IM' => 'Isle of Man',
            'IL' => 'Israel',
            'IT' => 'Italy',
            'JM' => 'Jamaica',
            'JP' => 'Japan',
            'JE' => 'Jersey',
            'JO' => 'Jordan',
            'KZ' => 'Kazakhstan',
            'KE' => 'Kenya',
            'KI' => 'Kiribati',
            'KP' => 'Korea (North)',
            'KR' => 'Korea (South)',
            'KW' => 'Kuwait',
            'KG' => 'Kyrgyzstan',
            'LA' => 'Laos',
            'LV' => 'Latvia',
            'LB' => 'Lebanon',
            'LS' => 'Lesotho',
            'LR' => 'Liberia',
            'LY' => 'Libya',
            'LI' => 'Liechtenstein',
            'LT' => 'Lithuania',
            'LU' => 'Luxembourg',
            'MO' => 'Macao',
            'MK' => 'Macedonia',
            'MG' => 'Madagascar',
            'MW' => 'Malawi',
            'MY' => 'Malaysia',
            'MV' => 'Maldives',
            'ML' => 'Mali',
            'MT' => 'Malta',
            'MH' => 'Marshall Islands',
            'MQ' => 'Martinique',
            'MR' => 'Mauritania',
            'MU' => 'Mauritius',
            'YT' => 'Mayotte',
            'MX' => 'Mexico',
            'FM' => 'Micronesia',
            'MD' => 'Moldova',
            'MC' => 'Monaco',
            'MN' => 'Mongolia',
            'ME' => 'Montenegro',
            'MS' => 'Montserrat',
            'MA' => 'Morocco',
            'MZ' => 'Mozambique',
            'MM' => 'Myanmar',
            'NA' => 'Namibia',
            'NR' => 'Nauru',
            'NP' => 'Nepal',
            'NL' => 'Netherlands',
            'AN' => 'Netherlands Antilles',
            'NC' => 'New Caledonia',
            'NZ' => 'New Zealand',
            'NI' => 'Nicaragua',
            'NE' => 'Niger',
            'NG' => 'Nigeria',
            'NU' => 'Niue',
            'NF' => 'Norfolk Island',
            'MP' => 'Northern Mariana Islands',
            'NO' => 'Norway',
            'OM' => 'Oman',
            'PK' => 'Pakistan',
            'PW' => 'Palau',
            'PS' => 'Palestine',
            'PA' => 'Panama',
            'PG' => 'Papua New Guinea',
            'PY' => 'Paraguay',
            'PE' => 'Peru',
            'PH' => 'Philippines',
            'PN' => 'Pitcairn',
            'PL' => 'Poland',
            'PT' => 'Portugal',
            'PR' => 'Puerto Rico',
            'QA' => 'Qatar',
            'RE' => 'Réunion',
            'RO' => 'Romania',
            'RU' => 'Russia',
            'RW' => 'Rwanda',
            'BL' => 'Saint Barthélemy',
            'SH' => 'Saint Helena',
            'KN' => 'Saint Kitts and Nevis',
            'LC' => 'Saint Lucia',
            'MF' => 'Saint Martin',
            'PM' => 'Saint Pierre and Miquelon',
            'VC' => 'Saint Vincent and the Grenadines',
            'WS' => 'Samoa',
            'SM' => 'San Marino',
            'ST' => 'São Tomé and Príncipe',
            'SA' => 'Saudi Arabia',
            'SN' => 'Senegal',
            'RS' => 'Serbia',
            'SC' => 'Seychelles',
            'SL' => 'Sierra Leone',
            'SG' => 'Singapore',
            'SK' => 'Slovakia',
            'SI' => 'Slovenia',
            'SB' => 'Solomon Islands',
            'SO' => 'Somalia',
            'ZA' => 'South Africa',
            'SS' => 'South Sudan',
            'ES' => 'Spain',
            'LK' => 'Sri Lanka',
            'SD' => 'Sudan',
            'SR' => 'Suriname',
            'SZ' => 'Swaziland',
            'SE' => 'Sweden',
            'CH' => 'Switzerland',
            'SY' => 'Syria',
            'TW' => 'Taiwan',
            'TJ' => 'Tajikistan',
            'TZ' => 'Tanzania',
            'TH' => 'Thailand',
            'TL' => 'Timor-Leste',
            'TG' => 'Togo',
            'TK' => 'Tokelau',
            'TO' => 'Tonga',
            'TT' => 'Trinidad and Tobago',
            'TN' => 'Tunisia',
            'TR' => 'Turkey',
            'TM' => 'Turkmenistan',
            'TC' => 'Turks and Caicos Islands',
            'TV' => 'Tuvalu',
            'UG' => 'Uganda',
            'UA' => 'Ukraine',
            'AE' => 'United Arab Emirates',
            'UK' => 'United Kingdom',
            'US' => 'United States',
            'UY' => 'Uruguay',
            'UZ' => 'Uzbekistan',
            'VU' => 'Vanuatu',
            'VE' => 'Venezuela',
            'VN' => 'Vietnam',
            'VG' => 'Virgin Islands (British)',
            'VI' => 'Virgin Islands (US)',
            'WF' => 'Wallis and Futuna',
            'EH' => 'Western Sahara',
            'YE' => 'Yemen',
            'ZM' => 'Zambia',
            'ZW' => 'Zimbabwe'
        );
        return isset($countries[$code]) ? $countries[$code] : $code;
    }

    // Extract country code from country name string (format: "Country Name (CODE)")
    private function extract_country_code($country_string) {
        $country_string = sanitize_text_field($country_string);

        // Check if it matches the pattern "Country Name (CODE)"
        if (preg_match('/\(([A-Z]{2})\)$/', $country_string, $matches)) {
            return $matches[1]; // Return the 2-letter code
        }

        // If no match, return the original string (might already be a code)
        return $country_string;
    }

    private function get_default_point_values() {
        return array(
            'qualification' => array(
                'Doctorate' => 5,
                "Master's" => 3,
                "Bachelor's" => 1
            ),
            'experience' => array(
                'level_8_plus' => 5,
                'level_4_to_7' => 3,
                'level_1_to_3' => 1
            ),
            'role' => array(
                'Leader' => 5,
                'Teacher' => 3,
                'Support Staff' => 1
            ),
            'specialisms' => array(
                'per_specialism' => 2,
                'max_count' => 2
            ),
            'thresholds' => array(
                'qualified' => 20,
                'possible' => 12
            ),

            // UPDATED
            'key_strengths' => array(
                'Leadership' => 2,
                'Innovation' => 2,
                'Equity' => 2,
                'max_count' => 3
            ),

            'allowed_form_ids' => array('5343d0c'),
            'custom_fields' => array()
        );
    }



    private function get_point_values() {
        $custom = get_option('education_speaks_point_settings');

        // Always use BACKEND settings — NO DEFAULTS
        if (empty($custom) || !is_array($custom)) {
            return array(); // return empty structure
        }

        return $custom;
    }

    private function normalize_quotes($text) {
        $text = str_replace(
            ["’", "‘", "“", "”"], // curly quotes
            ["'", "'", '"', '"'], // straight quotes
            $text
        );
        return $text;
    }


    private function calculate_score_custom($qualification, $experience, $role, $specialisms, $key_strengths = [], $custom_fields = [])
    {
        error_log("===== START SCORE CALCULATION =====");

        error_log("RAW INPUT:");
        error_log("Qualification: " . print_r($qualification, true));
        error_log("Experience: " . print_r($experience, true));
        error_log("Role: " . print_r($role, true));
        error_log("Specialisms: " . print_r($specialisms, true));
        error_log("Key Strengths: " . print_r($key_strengths, true));
        error_log("Custom Fields: " . print_r($custom_fields, true));

        $points = $this->get_point_values();
        error_log("POINT SETTINGS: " . print_r($points, true));

        $score  = 0;

        // Normalize quotes
        $normalize_quotes = function($text) {
            return str_replace(
                ["’", "‘", "“", "”"],
                ["'", "'", '"', '"'],
                $text
            );
        };

        /*
        |--------------------------------------------------------------------------
        | 1. QUALIFICATION
        |--------------------------------------------------------------------------
        */
        $qualification_original = $qualification;
        $qualification = $normalize_quotes(trim($qualification));

        error_log("Qualification Normalized: '$qualification_original' → '$qualification'");

        if (!empty($qualification) && isset($points['qualification'][$qualification])) {
            $score += intval($points['qualification'][$qualification]);
            error_log("Qualification MATCHED → +".$points['qualification'][$qualification]);
        } else {
            error_log("Qualification NOT MATCHED");
        }


        /*
        |--------------------------------------------------------------------------
        | 2. EXPERIENCE
        |--------------------------------------------------------------------------
        */
        error_log("Experience Received: $experience");

        if ($experience >= 8 && isset($points['experience']['level_8_plus'])) {
            $score += intval($points['experience']['level_8_plus']);
            error_log("Experience level_8_plus → +".$points['experience']['level_8_plus']);
        } elseif ($experience >= 4 && isset($points['experience']['level_4_to_7'])) {
            $score += intval($points['experience']['level_4_to_7']);
            error_log("Experience level_4_to_7 → +".$points['experience']['level_4_to_7']);
        } elseif ($experience >= 1 && isset($points['experience']['level_1_to_3'])) {
            $score += intval($points['experience']['level_1_to_3']);
            error_log("Experience level_1_to_3 → +".$points['experience']['level_1_to_3']);
        }


        /*
        |--------------------------------------------------------------------------
        | 3. ROLE
        |--------------------------------------------------------------------------
        */
        $role_original = $role;
        $role = $normalize_quotes(trim($role));

        error_log("Role Normalized: '$role_original' → '$role'");

        if (!empty($role) && isset($points['role'][$role])) {
            $score += intval($points['role'][$role]);
            error_log("Role MATCHED → +".$points['role'][$role]);
        } else {
            error_log("Role NOT MATCHED");
        }


        /*
        |--------------------------------------------------------------------------
        | 4. SPECIALISMS
        |--------------------------------------------------------------------------
        */
        error_log("Specialisms RAW: " . print_r($specialisms, true));

        $specialisms = is_array($specialisms) ? $specialisms : [];
        $specialisms = array_map('trim', $specialisms);
        $specialisms = array_map($normalize_quotes, $specialisms);
        $specialisms = array_map('strtolower', $specialisms);

        error_log("Specialisms Normalized: " . print_r($specialisms, true));

        if (isset($points['specialisms'])) {

            $spec_points = [];
            foreach ($points['specialisms'] as $k => $v) {
                if ($k === 'max_count') continue;
                $spec_points[strtolower(trim($normalize_quotes($k)))] = $v;
            }

            error_log("Specialisms SET Keys Normalized: " . print_r($spec_points, true));

            $selected = array_intersect($specialisms, array_keys($spec_points));

            error_log("Specialisms MATCHED: " . print_r($selected, true));

            foreach ($selected as $spec) {
                $score += intval($spec_points[$spec]);
                error_log("Specialism '$spec' → +" . $spec_points[$spec]);
            }
        }


        /*
        |--------------------------------------------------------------------------
        | 5. KEY STRENGTHS
        |--------------------------------------------------------------------------
        */
        error_log("Key Strengths RAW: " . print_r($key_strengths, true));

        $key_strengths = is_array($key_strengths) ? $key_strengths : [];
        $key_strengths = array_map('trim', $key_strengths);
        $key_strengths = array_map($normalize_quotes, $key_strengths);
        $key_strengths = array_map('strtolower', $key_strengths);

        error_log("Key Strengths Normalized: " . print_r($key_strengths, true));

        if (isset($points['key_strengths'])) {

            $strength_points = [];
            foreach ($points['key_strengths'] as $k => $v) {
                if ($k === 'max_count') continue;
                $strength_points[strtolower(trim($normalize_quotes($k)))] = $v;
            }

            error_log("Key Strengths SET Keys Normalized: " . print_r($strength_points, true));

            $selected = array_intersect($key_strengths, array_keys($strength_points));

            error_log("Key Strengths MATCHED: " . print_r($selected, true));

            foreach ($selected as $str) {
                $score += intval($strength_points[$str]);
                error_log("Strength '$str' → +" . $strength_points[$str]);
            }
        }


        /*
        |--------------------------------------------------------------------------
        | 6. CUSTOM FIELDS
        |--------------------------------------------------------------------------
        */
        error_log("Custom Fields RAW: " . print_r($custom_fields, true));

        if (!empty($custom_fields) && isset($points['custom_fields'])) {
            foreach ($custom_fields as $field_name => $value) {

                $field_name_n = $normalize_quotes($field_name);
                $value_n      = $normalize_quotes($value);

                if (isset($points['custom_fields'][$field_name_n][$value_n])) {
                    $score += intval($points['custom_fields'][$field_name_n][$value_n]);
                    error_log("Custom Field '$field_name_n' → +".$points['custom_fields'][$field_name_n][$value_n]);
                }
            }
        }

        error_log("===== FINAL SCORE: $score =====");

        return $score;
    }

    private function get_status_from_score($score) {
        $points = $this->get_point_values();
        $thresholds = $points['thresholds'] ?? ['qualified' => 999, 'possible' => 0];

        if ($score >= ($thresholds['qualified'] ?? 999)) {
            return 'Qualified';
        }
        if ($score >= ($thresholds['possible'] ?? 0)) {
            return 'Possible';
        }
        return 'Unqualified';
    }



    public function get_point_settings() {
        $nonce = isset($_POST['nonce']) ? $_POST['nonce'] : '';
        if (!wp_verify_nonce($nonce, 'point_nonce')) {
            wp_send_json_error('Nonce verification failed');
        }

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }

        wp_send_json_success($this->get_point_values());
    }

    public function save_point_settings() {
        $nonce = isset($_POST['nonce']) ? $_POST['nonce'] : '';
        if (!wp_verify_nonce($nonce, 'point_nonce')) {
            wp_send_json_error('Nonce verification failed');
        }

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permission denied');
        }

        $settings = isset($_POST['settings']) ? json_decode(stripslashes($_POST['settings']), true) : [];

        if (!$settings) {
            wp_send_json_error('Invalid settings');
        }

        $sanitized = [];

        // ----------------------------
        // Qualification
        // ----------------------------
        if (isset($settings['qualification'])) {
            foreach ($settings['qualification'] as $k => $v) {
                $sanitized['qualification'][$k] = intval($v);
            }
        }

        // ----------------------------
        // Experience
        // ----------------------------
        if (isset($settings['experience'])) {
            foreach ($settings['experience'] as $k => $v) {
                $sanitized['experience'][$k] = intval($v);
            }
        }

        // ----------------------------
        // Role
        // ----------------------------
        if (isset($settings['role'])) {
            foreach ($settings['role'] as $k => $v) {
                $sanitized['role'][$k] = intval($v);
            }
        }

        // ----------------------------
        // Specialisms (main fix)
        // ----------------------------
        if (isset($settings['specialisms'])) {
            foreach ($settings['specialisms'] as $spec => $val) {
                $sanitized['specialisms'][$spec] = intval($val);
            }
        }

        // ----------------------------
        // Key Strengths
        // ----------------------------
        if (!empty($settings['key_strengths'])) {
            foreach ($settings['key_strengths'] as $strength => $value) {
                $sanitized['key_strengths'][$strength] = intval($value);
            }
        }

        // ----------------------------
        // Custom Fields
        // ----------------------------
        if (isset($settings['custom_fields'])) {
            foreach ($settings['custom_fields'] as $field => $rule) {
                $sanitized['custom_fields'][$field] = $rule;
            }
        }

        update_option('education_speaks_point_settings', $sanitized);

        wp_send_json_success('Settings saved successfully');
    }



    // Add admin menu
    public function add_admin_menu() {
        add_menu_page(
            'Applications Dashboard',
            'Applications',
            'manage_options',
            'application-dashboard',
            array($this, 'render_dashboard'),
            'dashicons-groups',
            30
        );
    }

    // Render dashboard
    public function render_dashboard() {
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions to access this page.'));
        }

        global $wpdb;
        $table = $wpdb->prefix . 'applications';

        // Get distinct values for filters from database records
        $schools = $wpdb->get_col("SELECT DISTINCT school_applied FROM {$table} WHERE school_applied IS NOT NULL AND school_applied != '' ORDER BY school_applied");
        $nationalities = $wpdb->get_col("SELECT DISTINCT nationality FROM {$table} WHERE nationality IS NOT NULL AND nationality != '' ORDER BY nationality");
        $roles = $wpdb->get_col("SELECT DISTINCT role FROM {$table} WHERE role IS NOT NULL AND role != '' ORDER BY role");
        $statuses = array('pending', 'qualified', 'possible', 'unqualified');
        
        // Merge with form defaults to include all available form options
        $form_schools = array('International School of Education', 'Global Academy', 'Education Excellence Center', 'Bright Future School', 'World Learning Institute');
        $form_nationalities = array(
                'Afghanistan', 'Albania', 'Algeria', 'American Samoa', 'Andorra', 'Angola', 'Anguilla', 'Antarctica',
                'Antigua and Barbuda', 'Argentina', 'Armenia', 'Aruba', 'Australia', 'Austria', 'Azerbaijan', 'Bahamas',
                'Bahrain', 'Bangladesh', 'Barbados', 'Belarus', 'Belgium', 'Belize', 'Benin', 'Bermuda', 'Bhutan',
                'Bolivia', 'Bosnia and Herzegovina', 'Botswana', 'Bouvet Island', 'Brazil', 'British Indian Ocean Territory',
                'Brunei', 'Bulgaria', 'Burkina Faso', 'Burundi', 'Cambodia', 'Cameroon', 'Canada', 'Cape Verde',
                'Cayman Islands', 'Central African Republic', 'Chad', 'Chile', 'China', 'Christmas Island', 'Cocos (Keeling) Islands',
                'Colombia', 'Comoros', 'Congo', 'Congo (Democratic Republic)', 'Cook Islands', 'Costa Rica', 'Côte d\'Ivoire',
                'Croatia', 'Cuba', 'Cyprus', 'Czech Republic', 'Denmark', 'Djibouti', 'Dominica', 'Dominican Republic',
                'Ecuador', 'Egypt', 'El Salvador', 'Equatorial Guinea', 'Eritrea', 'Estonia', 'Ethiopia', 'Falkland Islands',
                'Faroe Islands', 'Fiji', 'Finland', 'France', 'French Guiana', 'French Polynesia', 'French Southern Territories',
                'Gabon', 'Gambia', 'Georgia', 'Germany', 'Ghana', 'Gibraltar', 'Greece', 'Greenland', 'Grenada', 'Guadeloupe',
                'Guam', 'Guatemala', 'Guernsey', 'Guinea', 'Guinea-Bissau', 'Guyana', 'Haiti', 'Heard Island and McDonald Islands',
                'Holy See (Vatican City)', 'Honduras', 'Hong Kong', 'Hungary', 'Iceland', 'India', 'Indonesia', 'Iran', 'Iraq',
                'Ireland', 'Isle of Man', 'Israel', 'Italy', 'Jamaica', 'Japan', 'Jersey', 'Jordan', 'Kazakhstan', 'Kenya',
                'Kiribati', 'Korea (North)', 'Korea (South)', 'Kuwait', 'Kyrgyzstan', 'Laos', 'Latvia', 'Lebanon', 'Lesotho',
                'Liberia', 'Libya', 'Liechtenstein', 'Lithuania', 'Luxembourg', 'Macao', 'Macedonia', 'Madagascar', 'Malawi',
                'Malaysia', 'Maldives', 'Mali', 'Malta', 'Marshall Islands', 'Martinique', 'Mauritania', 'Mauritius', 'Mayotte',
                'Mexico', 'Micronesia', 'Moldova', 'Monaco', 'Mongolia', 'Montenegro', 'Montserrat', 'Morocco', 'Mozambique',
                'Myanmar', 'Namibia', 'Nauru', 'Nepal', 'Netherlands', 'Netherlands Antilles', 'New Caledonia', 'New Zealand',
                'Nicaragua', 'Niger', 'Nigeria', 'Niue', 'Norfolk Island', 'Northern Mariana Islands', 'Norway', 'Oman',
                'Pakistan', 'Palau', 'Palestine', 'Panama', 'Papua New Guinea', 'Paraguay', 'Peru', 'Philippines', 'Pitcairn',
                'Poland', 'Portugal', 'Puerto Rico', 'Qatar', 'Réunion', 'Romania', 'Russia', 'Rwanda', 'Saint Barthélemy',
                'Saint Helena', 'Saint Kitts and Nevis', 'Saint Lucia', 'Saint Martin', 'Saint Pierre and Miquelon',
                'Saint Vincent and the Grenadines', 'Samoa', 'San Marino', 'São Tomé and Príncipe', 'Saudi Arabia', 'Senegal',
                'Serbia', 'Seychelles', 'Sierra Leone', 'Singapore', 'Slovakia', 'Slovenia', 'Solomon Islands', 'Somalia',
                'South Africa', 'South Sudan', 'Spain', 'Sri Lanka', 'Sudan', 'Suriname', 'Swaziland', 'Sweden', 'Switzerland',
                'Syria', 'Taiwan', 'Tajikistan', 'Tanzania', 'Thailand', 'Timor-Leste', 'Togo', 'Tokelau', 'Tonga',
                'Trinidad and Tobago', 'Tunisia', 'Turkey', 'Turkmenistan', 'Turks and Caicos Islands', 'Tuvalu', 'Uganda',
                'Ukraine', 'United Arab Emirates', 'United Kingdom', 'United States', 'Uruguay', 'Uzbekistan', 'Vanuatu',
                'Venezuela', 'Vietnam', 'Virgin Islands (British)', 'Virgin Islands (US)', 'Wallis and Futuna', 'Western Sahara',
                'Yemen', 'Zambia', 'Zimbabwe'
            );
        $form_roles = array('Teacher', 'Leader', 'Support Staff', 'Other');
        
        $schools = array_unique(array_merge($schools, $form_schools));
        sort($schools);
        $nationalities = array_unique(array_merge($nationalities, $form_nationalities));
        sort($nationalities);
        $roles = array_unique(array_merge($roles, $form_roles));
        sort($roles);

        ?>
        <style>
        .filters-section { margin-bottom:20px; padding:15px; background:#f9f9f9; border-radius:5px; }
        .filters-section select,
        .filters-section input { padding:2px 10px; border:1px solid #ddd; border-radius:4px; font-size:13px; }
        .filters-section button { padding:8px 15px; }
        .app-bulk-controls { margin-top:12px; display:flex; gap:8px; align-items:center; flex-wrap:wrap; padding:12px; background:#f5f5f5; border-radius:5px; }
        .app-bulk-controls select { padding:8px 10px; border:1px solid #ddd; border-radius:4px; font-size:13px; }
        .app-bulk-controls .button { margin-right:6px; }
        .table-row-select { width:18px; height:18px; cursor:pointer; }
        .table-selected { background:#d4edff !important; }
        #applications-table { width:100%; border-collapse:collapse; margin-top:15px; border:1px solid #ddd; border-radius:4px; overflow:hidden; }
        #applications-table thead { background-color:#f5f5f5; }
        #applications-table thead th { font-weight:600; padding:12px; text-align:left; border-bottom:2px solid #ddd; background:#f5f5f5; cursor:pointer; user-select:none; }
        #applications-table thead th:hover { background-color:#e8e8e8; }
        #applications-table tbody td { padding:12px; border-bottom:1px solid #e5e5e5; vertical-align:middle; }
        #applications-table tbody tr { transition:background-color 0.2s ease; }
        #applications-table tbody tr:hover { background-color:#f9f9f9; }
        #applications-table tbody tr:nth-child(odd) { background-color:#fafafa; }
        #applications-table tbody tr.table-selected { background-color:#d4edff !important; }
        #app-table-body tr td { vertical-align:middle; word-wrap:break-word; overflow-wrap:break-word; }
        #app-table-body button.view-details { padding:6px 12px; font-size:12px; }
        .hidden { display:none !important; }
        #pagination { margin-top:20px; padding:15px; background:#f9f9f9; border-radius:5px; border:1px solid #ddd; display:flex; gap:10px; align-items:center; flex-wrap:wrap; }
        #pagination button { padding:8px 12px; border:1px solid #ddd; background:#fff; cursor:pointer; border-radius:4px; }
        #pagination button:hover:not(:disabled) { background:#f5f5f5; }
        #pagination button:disabled { opacity:0.5; cursor:not-allowed; }
        #pagination select { padding:6px 8px; border:1px solid #ddd; border-radius:4px; }
        #pagination span { margin:0 5px; }
        #pagination button#export-csv { background:#0073aa; color:#fff; border-color:#0073aa; }
        #pagination button#export-csv:hover { background:#005177; }
        .modal-overlay { position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:9999; display:flex; align-items:center; justify-content:center; display: flex; align-items: center; justify-content: center;}
        .modal-content { background:white; padding:25px; max-width:600px; max-height:85vh; overflow-y:auto; border-radius:8px; box-shadow:0 5px 15px rgba(0,0,0,0.3); }
        .modal-content h2 { margin:0 0 20px 0; padding-bottom:15px; border-bottom:2px solid #f5f5f5; }
        .modal-content button.close-btn { float:right; font-size:24px; border:none; background:none; cursor:pointer; color:#999; margin-top:-5px; }
        .modal-content button.close-btn:hover { color:#333; }
        .form-group { margin:15px 0; }
        .form-group label { display:block; font-weight:600; margin-bottom:8px; color:#333; }
        .form-group input,
        .form-group select,
        .form-group textarea { width:100%; padding:10px; border:1px solid #ddd; border-radius:4px; font-family:inherit; font-size:14px; box-sizing:border-box; }
        .form-group textarea { resize:vertical; }
        .form-group small { display:block; margin-top:5px; color:#666; font-size:12px; }
        .modal-footer { margin-top:20px; padding-top:15px; border-top:1px solid #f5f5f5; display:flex; gap:10px; justify-content:flex-end; }
        .modal-footer button { padding:10px 20px; border:1px solid #ddd; border-radius:4px; cursor:pointer; font-size:14px; }
        .modal-footer button.primary { background:#0073aa; color:white; border-color:#0073aa; }
        .modal-footer button.primary:hover { background:#005177; }
        .modal-footer button.secondary { background:#f5f5f5; }
        .modal-footer button.secondary:hover { background:#e8e8e8; }
        .nav-tab-wrapper { margin:20px 0 0 0; padding:0; border-bottom:1px solid #ccc; background:#f5f5f5; }
        .nav-tab { display:inline-block; padding:8px 15px; margin:0 2px -1px 0; background:#e8e8e8; border:1px solid #ccc; border-bottom:none; color:#000; text-decoration:none; border-radius:3px 3px 0 0; cursor:pointer; }
        .nav-tab:hover { background:#f0f0f0; }
        .nav-tab.active { background:#fff; border-color:#ccc; border-bottom:1px solid #fff; }
        .tab-content { display:none; padding:20px; background:#fff; border:1px solid #ccc; border-top:1px solid #ccc; }
        .tab-content.active { display:block; }
        .settings-grid { display:grid; grid-template-columns:1fr 1fr; gap:20px; }
        .settings-group { padding:15px; background:#f9f9f9; border-radius:5px; border:1px solid #ddd; }
        .settings-group h3 { margin-top:0; }
        .settings-item { margin-bottom:15px; }
        .settings-item label { display:block; font-weight:600; margin-bottom:5px; }
        .settings-item input[type="number"] { width:80px; padding:5px; border:1px solid #ddd; border-radius:3px; }
        .point-value-display { display:inline-block; margin-left:10px; color:#666; font-size:12px; }
        #settings-modal { z-index:10000; }
        #bulk-status{ padding: 2px 10px;}
        </style>

        <div class="wrap">
            <h1>Applications Dashboard</h1>
            <input type="hidden" id="app_dashboard_nonce" value="<?php echo wp_create_nonce('app_dashboard_nonce'); ?>">
            <input type="hidden" id="point_nonce" value="<?php echo wp_create_nonce('point_nonce'); ?>">
            <input type="hidden" id="bulk_nonce" value="<?php echo wp_create_nonce('bulk_update_nonce'); ?>">
            <input type="hidden" id="details_nonce" value="<?php echo wp_create_nonce('details_nonce'); ?>">

            <!-- Navigation Tabs -->
            <div class="nav-tab-wrapper">
                <button class="nav-tab active" id="tab-applications" data-tab="applications">Applications</button>
                <button class="nav-tab" id="tab-settings" data-tab="settings">Point Settings</button>
            </div>

            <!-- Applications Tab -->
            <div id="applications-content" class="tab-content active">

            <!-- Filters -->
            <div class="filters-section">
                <select id="filter-school">
                    <!-- <option value="">All Schools</option>
                    <?php foreach ($schools as $school): ?>
                        <option value="<?php echo esc_attr($school); ?>"><?php echo esc_html($school); ?></option>
                    <?php endforeach; ?> -->
                </select>
                <select id="filter-nationality">
                    <option value="">All Nationalities</option>
                    <?php foreach ($nationalities as $nat): ?>
                        <option value="<?php echo esc_attr($nat); ?>"><?php echo esc_attr($nat); ?></option>
                    <?php endforeach; ?>
                </select>
                <select id="filter-role">
                    <option value="">All Roles</option>
                    <?php foreach ($roles as $role): ?>
                        <option value="<?php echo esc_attr($role); ?>"><?php echo esc_html($role); ?></option>
                    <?php endforeach; ?>
                </select>
                <select id="filter-status">
                    <option value="">All Status</option>
                    <?php foreach ($statuses as $status): ?>
                        <option value="<?php echo esc_attr($status); ?>"><?php echo esc_html(ucfirst($status)); ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="text" id="filter-score" placeholder="Score Range (e.g., 10-20)">
                <input type="text" id="filter-search" placeholder="Search Name/Email">
                <button id="filter-btn" class="button">Apply Filters</button>
            </div>

            <!-- Bulk Actions -->
            <div class="app-bulk-controls">
                <select id="bulk-status">
                    <option value="">--Select Status-- </option>
                    <option value="pending">Pending</option>
                    <option value="qualified">Qualified</option>
                    <option value="possible">Possible</option>
                    <option value="unqualified">Unqualified</option>
                </select>
                <button id="bulk-update-btn" class="button">Update Status</button>
                <button id="bulk-email-btn" class="button">Send Email</button>
            </div>

            <!-- Table -->
            <table id="applications-table" class="widefat fixed striped">
                <thead>
                    <tr>
                        <th></th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>School</th>
                        <th>Role</th>
                        <th>Experience</th>
                        <th>Score</th>
                        <th>Status</th>
                        <th>CV</th>
                        <th>Date Submitted</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="app-table-body">
                    <tr><td colspan="11" style="text-align:center;">Loading...</td></tr>
                </tbody>
            </table>

            <div id="pagination"></div>

            <!-- Details Modal -->
            <div id="details-modal" class="hidden modal-overlay">
                <div class="modal-content">
                    <button id="close-modal" class="close-btn">×</button>
                    <div id="modal-body"></div>
                </div>
            </div>

            <!-- Email Modal -->
            <div id="email-modal" class="hidden modal-overlay">
                <div class="modal-content" style="max-width:700px;">
                    <button id="close-email-modal" class="close-btn">×</button>
                    <h2>Send Email to Selected Applications</h2>
                    <input type="hidden" id="email-recipient-ids">
                    
                    <div class="form-group">
                        <label>Email Mode:</label>
                        <select id="email-mode-select">
                            <option value="template">Use Template</option>
                            <option value="custom">Custom Email</option>
                        </select>
                    </div>

                    <!-- Template Mode -->
                    <div id="email-template-section" class="form-group">
                        <label>Select Status Template:</label>
                        <select id="email-template-select">
                            <option value="">-- Choose Template --</option>
                            <option value="qualified">Qualified - Shortlist Notification</option>
                            <option value="possible">Possible - Talent Pool Notification</option>
                            <option value="unqualified">Unqualified - Rejection Notice</option>
                        </select>
                    </div>

                    <!-- Custom Email Mode -->
                    <div id="email-custom-section" style="display: none;">
                        <div class="form-group">
                            <label>Email Subject:</label>
                            <input type="text" id="email-custom-subject" placeholder="Enter email subject">
                        </div>
                        
                        <div class="form-group">
                            <label>Email Body:</label>
                            <textarea id="email-custom-body" placeholder="Enter email body..." style="height:200px;"></textarea>
                            <small>Use {name} for applicant name and {email} for their email address.</small>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button id="cancel-email" class="secondary">Cancel</button>
                        <button id="send-email-btn" class="primary">Send Email</button>
                    </div>
                </div>
            </div>
            </div>

            <!-- Settings Tab -->
            <div id="settings-content" class="tab-content">
                <h2>Customize Scoring Points</h2>
                <p>Adjust the points awarded for different criteria in the CV evaluation process.</p>
                
                <div class="settings-grid">
                    <!-- Qualification Points -->
                    <div class="settings-group">
                        <h3>Qualification Points</h3>
                        <div class="settings-item">
                            <label for="qual-doctorate">Doctorate</label>
                            <input type="number" id="qual-doctorate" min="0" value="5">
                        </div>
                        <div class="settings-item">
                            <label for="qual-masters">Master's Degree</label>
                            <input type="number" id="qual-masters" min="0" value="3">
                        </div>
                        <div class="settings-item">
                            <label for="qual-bachelors">Bachelor's Degree</label>
                            <input type="number" id="qual-bachelors" min="0" value="1">
                        </div>
                    </div>

                    <!-- Experience Points -->
                    <div class="settings-group">
                        <h3>Experience Points</h3>
                        <div class="settings-item">
                            <label for="exp-8plus">8+ Years</label>
                            <input type="number" id="exp-8plus" min="0" value="5">
                        </div>
                        <div class="settings-item">
                            <label for="exp-4to7">4-7 Years</label>
                            <input type="number" id="exp-4to7" min="0" value="3">
                        </div>
                        <div class="settings-item">
                            <label for="exp-1to3">1-3 Years</label>
                            <input type="number" id="exp-1to3" min="0" value="1">
                        </div>
                    </div>

                    <!-- Role Points -->
                    <div class="settings-group">
                        <h3>Role Points</h3>
                        <div class="settings-item">
                            <label for="role-leader">Leader</label>
                            <input type="number" id="role-leader" min="0" value="5">
                        </div>
                        <div class="settings-item">
                            <label for="role-teacher">Teacher</label>
                            <input type="number" id="role-teacher" min="0" value="3">
                        </div>
                        <div class="settings-item">
                            <label for="role-support">Support Staff</label>
                            <input type="number" id="role-support" min="0" value="1">
                        </div>
                    </div>

                   

                    <!-- Specialisms & Thresholds -->
                    <div class="settings-group">
                        <h3>Specialisms</h3>
                        <div class="settings-item">
                            <label for="spec-per">STEM</label>
                            <input type="number" id="spec-per" min="0" value="2">
                        </div>
                        <div class="settings-item">
                            <label for="spec-max">SEN</label>
                            <input type="number" id="spec-max" min="0" value="2">
                        </div>
                        
                        <div class="settings-item">
                            <label for="Languages">Languages</label>
                            <input type="number" id="Languages" min="0" value="2">
                        </div>
                        <div class="settings-item">
                            <label for="arts">Arts</label>
                            <input type="number" id="arts" min="0" value="2">
                        </div>
                        <div class="settings-item">
                            <label for="humanities">Humanities</label>
                            <input type="number" id="humanities" min="0" value="2">
                        </div>
                        <div class="settings-item">
                            <label for="others">Others</label>
                            <input type="number" id="others" min="0" value="2">
                        </div>
                    </div>
                     <!-- Key Strengths Points -->
                    <div class="settings-group">
                        <h3>Key Strengths Points</h3>
                        <div class="settings-item">
                            <label>Points  Key Leadership</label>
                            <input type="number" id="key-Leadership-points" min="0" value="2">
                        </div>
                        <div class="settings-item">
                            <label>Points  Key Innovation</label>
                            <input type="number" id="key-Innovation-points" min="0" value="2">
                        </div>
                        <div class="settings-item">
                            <label>Points  Key Equity</label>
                            <input type="number" id="key-Equity-points" min="0" value="2">
                        </div>
                    </div>

                    <!-- Elementor Form Configuration -->
                    <div class="settings-group" style="display:none;">
                        <h3>Elementor Form Configuration</h3>
                        <p style="font-size:12px; color:#666; margin-bottom:15px;">
                            Specify which Elementor form IDs should be processed for CV submissions.<br>
                            Enter form IDs separated by commas (e.g., 5343d0c, abc123, xyz789).<br>
                            Leave empty to process all Elementor forms.
                        </p>
                        <div class="settings-item">
                            <label for="allowed-form-ids">Allowed Form IDs</label>
                            <input type="text" id="allowed-form-ids" placeholder="5343d0c, abc123, xyz789" style="width:100%; max-width:400px;">
                            <small style="color:#666;">Current allowed IDs: <span id="current-allowed-ids"><?php
                                $point_settings = get_option('education_speaks_point_settings', array());
                                $allowed_ids = isset($point_settings['allowed_form_ids']) ? $point_settings['allowed_form_ids'] : ['5343d0c'];
                                echo esc_html(implode(', ', $allowed_ids));
                            ?></span></small>
                        </div>
                    </div>

                    <!-- Custom Fields Scoring -->
                    <div class="settings-group"  style="display:none;">
                        <h3>Custom Fields Scoring</h3>
                        <p style="font-size:12px; color:#666; margin-bottom:15px;">
                            Configure scoring rules for custom fields added to Elementor forms.<br>
                            Use format: field_name=value:points (e.g., certification=advanced:3)<br>
                            Or for fixed points: field_name:points (e.g., has_experience:2)<br>
                            Or for per-item: field_name:per_1 (e.g., awards:per_2)
                        </p>
                        <div id="custom-fields-container">
                            <!-- Custom field rules will be loaded here -->
                        </div>
                        <button id="add-custom-field-rule" class="button" style="margin-top:10px;">Add Custom Field Rule</button>
                    </div>
                </div>

                <div style="margin-top:30px; display:flex; gap:10px; align-items: center;">
                    <button id="save-settings" class="button button-primary">Save Settings</button>
                    <!-- <button id="reset-settings" class="button">Reset to Defaults</button> -->
                    <button id="update-table-structure" class="button" style="background:#ff6b35; color:white; border-color:#ff6b35;">Update Database</button>
                    <span id="settings-message" style="margin-left:10px; color:green;"></span>
                </div>
            </div>
        </div>
        <div id="loader-overlay">
            <div class="loader"></div>
        </div>
        <style>
        /* Overlay loader (optional) */
        #loader-overlay {
            display: none; /* hidden by default */
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.7);
            z-index: 9999;
           
            justify-content: center;
            align-items: center;
        }

        /* Circular spinner */
        

        /* Spin animation */
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

            
        </style>            
        <script>
        jQuery(document).ready(function($){

            var APP_DASH_ENH = {
                ajax_url: '<?php echo admin_url('admin-ajax.php'); ?>',
                nonce: '<?php echo wp_create_nonce('app_dashboard_nonce'); ?>',
                page_size_options: [10,25,50,100]
            };

            var currentPage = 1;
            var pageSize = 25;
            var currentOrderBy = 'score';
            var currentOrder = 'DESC';

            function buildFilters() {
                return {
                    action: 'get_applications',
                    _ajax_nonce: APP_DASH_ENH.nonce,
                    school: $('#filter-school').val(),
                    nationality: $('#filter-nationality').val(),
                    role: $('#filter-role').val(),
                    status: $('#filter-status').val(),
                    score: $('#filter-score').val(),
                    query: $('#filter-search').val(),
                    page: currentPage,
                    orderby: currentOrderBy,
                    order: currentOrder,
                    page_size: pageSize,
                        _t: new Date().getTime()
                };
            }

            function loadApplications(page) {
                if (typeof page !== 'undefined') currentPage = page;
                $('#app-table-body').html('<tr><td colspan="11" style="text-align:center;">Loading...</td></tr>');

                var data = buildFilters();
                data.page = currentPage;

                $.post(APP_DASH_ENH.ajax_url, data, function(resp){
                    console.log('AJAX RESPONSE:', resp);
                    
                    if (!resp.success) {
                        $('#app-table-body').html('<tr><td colspan="11" style="text-align:center;color:red;">Error loading data.</td></tr>');
                        return;
                    }

                    var results = resp.data.results || [];
                    var total = resp.data.total || 0;
                    
                    if (results.length > 0) {
                        console.log('First result:', results[0]);
                        console.log('First result keys:', Object.keys(results[0]));
                    }

                    if (!results.length) {
                        $('#app-table-body').html('<tr><td colspan="11" style="text-align:center;">No records found.</td></tr>');
                        renderPagination(0);
                        return;
                    }

                    var rows = '';
                    results.forEach(function(item, index){
                        if (index === 0) {
                            console.log('First item data:', item);
                            console.log('item.id type:', typeof item.id, 'value:', item.id);
                            console.log('Trying Number(item.id):', Number(item.id));
                        }
                        var itemId = item.id || item.ID || null;
                        if (!itemId && index === 0) {
                            console.error('NO ID FOUND! Item keys:', Object.keys(item));
                        }
                        var cvlink = item.cv_url ? '<a href="'+ item.cv_url +'" target="_blank" rel="noopener">Download</a>' : 'N/A';
                        var checkboxHtml = '<td><input class="table-row-select" type="checkbox" data-id="'+itemId+'"></td>';
                        if (index === 0) console.log('First checkbox HTML:', checkboxHtml);
                        rows += '<tr data-id="'+ itemId +'">' +
                        checkboxHtml +
                        '<td>'+ (item.name || '') +'</td>' +
                        '<td>'+ (item.email || '') +'</td>' +
                        '<td>'+ (item.school_applied || '') +'</td>' +
                        '<td>'+ (item.role || '') +'</td>' +
                        '<td>'+ (item.experience_years || '0') +'</td>' +
                        '<td>'+ (item.score || '0') +'</td>' +
                        '<td>'+ (item.status || 'pending') +'</td>' +
                        '<td>'+ cvlink +'</td>' +
                        '<td>'+ (item.date_submitted || '') +'</td>' +
                        '<td><button class="button view-details" data-id="'+ itemId +'">View</button></td>' +
                        '</tr>';
                    });

                    console.log('Setting HTML in #app-table-body');
                    $('#app-table-body').html(rows);
                    
                    
                    var allInputs = $('input[type="checkbox"]');
                    allInputs.each(function(i){
                        console.log('Checkbox', i, '- class:', $(this).attr('class'), '- data-id:', $(this).data('id'));
                    });
                    
                    $('input.table-row-select').on('click', function(){
                        console.log('Checkbox clicked!');
                        console.log('Before click - checked:', $(this).prop('checked'));
                        
                        var isChecked = $(this).prop('checked');
                        console.log('After reading - isChecked:', isChecked);
                        
                        if (isChecked) {
                            $(this).closest('tr').addClass('table-selected');
                            console.log('Added table-selected class');
                        } else {
                            $(this).closest('tr').removeClass('table-selected');
                            console.log('Removed table-selected class');
                        }
                    });
                    
                    renderPagination(total);

                }).fail(function(){
                    $('#app-table-body').html('<tr><td colspan="11" style="text-align:center;color:red;">Error loading data.</td></tr>');
                    renderPagination(0);
                });
            }

            function renderPagination(total) {
                var totalItems = parseInt(total) || 0;
                var totalPages = Math.max(1, Math.ceil(totalItems / pageSize));

                var html = '<div style="margin-top:12px; display:flex; gap:8px; align-items:center;">';
                html += '<button class="button" id="page-prev" ' + (currentPage<=1 ? 'disabled' : '') + '>« Prev</button>';
                html += '<span>Page ' + currentPage + ' of ' + totalPages + '</span>';
                html += '<button class="button" id="page-next" ' + (currentPage>=totalPages ? 'disabled' : '') + '>Next »</button>';
                html += '<label style="margin-left:12px;">Per page: <select id="page-size">';
                
                APP_DASH_ENH.page_size_options.forEach(function(opt){
                    html += '<option value="'+opt+'" '+(opt==pageSize ? 'selected' : '')+'>'+opt+'</option>';
                });

                html += '</select></label>';
                html += '<button class="button" id="export-csv" style="margin-left:18px;">Export CSV</button>';
                html += '</div>';

                $('#pagination').html(html);
            }

            function loadFilterOptions() {
                var filterTypes = ['schools', 'nationalities', 'roles', 'statuses'];

                filterTypes.forEach(function(type) {
                    $.post(APP_DASH_ENH.ajax_url, {
                        action: 'get_filter_options',
                        _ajax_nonce: APP_DASH_ENH.nonce,
                        filter_type: type
                    }, function(res){
                        if (res && res.success && res.data.options) {
                            var selectId = '#filter-' + type;
                            if (type === 'statuses') selectId = '#filter-status';

                            var $select = $(selectId);
                            var currentValue = $select.val();
                            var options = res.data.options || [];

                            // Ensure options is an array
                            if (!Array.isArray(options)) {
                                options = [];
                            }

                            $select.find('option:not(:first)').remove();

                            options.forEach(function(opt){
                                var displayText = opt;

                                if (type === 'nationalities') {
                                    var countries = {
                                        'US':'United States','UK':'United Kingdom','CA':'Canada','AU':'Australia',
                                        'IN':'India','NZ':'New Zealand','SG':'Singapore','AE':'United Arab Emirates','ZA':'South Africa'
                                    };
                                    displayText = countries[opt] || opt;
                                }

                                $select.append('<option value="'+opt+'">'+displayText+'</option>');
                            });

                            if (currentValue) $select.val(currentValue);
                        }
                    });
                });
            }

            loadFilterOptions();
            loadApplications(1);

            // CLOSE MODAL
            $(document).on('click', '#close-modal, .close-btn', function(){
                $('#details-modal, #email-modal').addClass('hidden');
            });

            // PAGE NAVIGATION
            $(document).on('click', '#page-prev', function(){
                if (currentPage > 1) loadApplications(currentPage - 1);
            });
            $(document).on('click', '#page-next', function(){
                loadApplications(currentPage + 1);
            });
            $(document).on('change', '#page-size', function(){
                pageSize = parseInt($(this).val());
                loadApplications(1);
            });

            // FILTER BUTTON
            $('#filter-btn').on('click', function(){
                loadApplications(1);
            });
                        // BULK UPDATE STATUS
            $(document).on('click', '#bulk-update-btn', function(){
                var status = $('#bulk-status').val();
                var ids = [];
                
                $('#app-table-body input[type="checkbox"]:checked').each(function(){
                    ids.push($(this).val());
                });

                if (!ids.length) {
                    alert('Please select at least one application');
                    return;
                }
                if (!status) {
                    alert('Please select a status');
                    return;
                }
                if (!confirm('Update status to ' + status + ' for ' + ids.length + ' record(s)?')) return;

                $.post(APP_DASH_ENH.ajax_url, {
                    action: 'app_bulk_update_status',
                    ids: ids,
                    status: status,
                    _ajax_nonce: APP_DASH_ENH.nonce
                }, function(resp){
                    if (resp.success) {
                        alert('Status updated successfully');
                        loadApplications(1);
                    } else {
                        alert('Error: ' + (resp.data || 'Unknown error'));
                    }
                });
            });

            // BULK EMAIL
            $(document).on('click', '#bulk-email-btn', function(){
                var ids = [];
                
                $('#app-table-body input[type="checkbox"]:checked').each(function(){
                    ids.push($(this).val());
                });

                if (!ids.length) {
                    alert('Please select at least one application');
                    return;
                }

                $('#email-recipient-ids').val(ids.join(','));
                $('#email-modal').removeClass('hidden');
            });



            // CLOSE EMAIL MODAL
            $(document).on('click', '#close-email-modal, #cancel-email', function(){
                $('#email-modal').addClass('hidden');
            });

            // SEND EMAIL
            $(document).on('click', '#send-email-btn', function(){
                var $loader = $('#loader-overlay');
                
                // Show loader
                $loader.show();

                var idsStr = $('#email-recipient-ids').val();
                if (!idsStr) {
                    alert('No recipients specified');
                    $loader.hide(); // hide loader
                    return;
                }
                
                var ids = idsStr.split(',').filter(function(v){ return v.trim(); });
                var mode = $('#email-mode-select').val();
                var subject = '';
                var body = '';

                if (mode === 'template') {
                    var template = $('#email-template-select').val();
                    if (!template) {
                        alert('Please select a template');
                        $loader.hide();
                        return;
                    }
                    subject = template.charAt(0).toUpperCase() + template.slice(1);
                } else {
                    subject = $('#email-custom-subject').val();
                    body = $('#email-custom-body').val();
                    if (!subject || !body) {
                        alert('Please enter subject and body');
                        $loader.hide();
                        return;
                    }
                }

                var postData = {
                    action: 'send_application_email',
                    ids: ids.join(','),
                    mode: mode,
                    template: mode === 'template' ? $('#email-template-select').val() : '',
                    subject: subject,
                    body: body,
                    _ajax_nonce: APP_DASH_ENH.nonce
                };

                $.post(APP_DASH_ENH.ajax_url, postData, function(resp){
                    $loader.hide(); // hide loader after response
                    if (resp.success) {
                        alert('Email sent to ' + resp.data.sent + ' recipient(s)');
                        $('#email-modal').addClass('hidden');
                        loadApplications(1);
                    } else {
                        alert('Error: ' + (resp.data || 'Unknown error'));
                    }
                }).fail(function(jqXHR){
                    $loader.hide();
                    alert('AJAX Error: ' + jqXHR.status + ' ' + jqXHR.statusText);
                });
            });



            // EXPORT CSV
            $(document).on('click', '#export-csv', function(){
                var data = buildFilters();
                var query = $.param(data);
                window.location.href = APP_DASH_ENH.ajax_url + '?action=export_applications_csv&' + query;
            });

            // EMAIL MODE TOGGLE
            $(document).on('change', '#email-mode-select', function(){
                var mode = $(this).val();
                if (mode === 'template') {
                    $('#email-template-section').show();
                    $('#email-custom-section').hide();
                } else {
                    $('#email-template-section').hide();
                    $('#email-custom-section').show();
                }
            });

            // TAB SWITCHING
            $('.nav-tab').on('click', function(){
                var tab = $(this).data('tab');
                $('.nav-tab').removeClass('active');
                $(this).addClass('active');
                $('.tab-content').removeClass('active').hide();
                $('#' + tab + '-content').addClass('active').show();
            });

        });
        </script>

        <?php
    }

    // Database table creation
    public function create_applications_table() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'applications';
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            name varchar(100) NOT NULL,
            email varchar(100) NOT NULL,
            phone varchar(20),
            nationality varchar(2) NOT NULL,
            country_residence varchar(2) NOT NULL,
            school_applied varchar(100) NOT NULL,
            current_school varchar(100),
            school_country varchar(2) NOT NULL,
            school_email varchar(100),
            role varchar(50) NOT NULL,
            qualification varchar(50) NOT NULL,
            experience_years int(2) NOT NULL,
            specialisms text,
            key_strengths text,
            cv_url varchar(255),
            consent tinyint(1) NOT NULL,
            score int(2) NOT NULL DEFAULT 0,
            status varchar(20) NOT NULL DEFAULT 'pending',
            meta_data longtext,
            date_submitted datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY email_idx (email)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);

        // Ensure all required columns exist (sometimes dbDelta doesn't add them properly)
        $columns_to_check = [
            'specialisms' => 'text',
            'key_strengths' => 'text',
            'cv_url' => 'varchar(255)',
            'consent' => 'tinyint(1) NOT NULL',
            'score' => 'int(2) NOT NULL DEFAULT 0',
            'status' => "varchar(20) NOT NULL DEFAULT 'pending'",
            'meta_data' => 'longtext',
            'date_submitted' => 'datetime DEFAULT CURRENT_TIMESTAMP'
        ];

        foreach ($columns_to_check as $column => $definition) {
            $column_exists = $wpdb->get_results("SHOW COLUMNS FROM $table_name LIKE '$column'");
            if (empty($column_exists)) {
                $alter_sql = "ALTER TABLE $table_name ADD COLUMN $column $definition";
                $wpdb->query($alter_sql);
                error_log("Added $column column to applications table");
            }
        }
    }

    // Manually update table structure (for fixing missing columns)
    public function update_table_structure() {
        $this->create_applications_table();
        error_log("Table structure update completed");
    }


    private function process_elementor_form_data($form_data)
    {
        error_log("PROCESSING ELEMENTOR FORM DATA: " . json_encode($form_data));

        // FIELD MAPPING - Based on actual Elementor submission data
        $field_mapping = [
            // Personal Information
            'name'              => ['Full Name', 'name', 'full_name'],
            'email'             => ['Email Address', 'email', 'email_address'],
            'phone'             => ['Phone Number', 'phone', 'phone_number'],
            'nationality'       => ['Nationality', 'nationality', 'form_field_country'],
            'country_residence' => ['Country of Residence', 'country_residence'],

            // School Application
            'school_applied'    => ['School Applied For', 'school_applied'],
            'current_school'    => ['Current/Previous School Name', 'current_school'],
            'school_email'      => ['School Email Contact', 'school_email'],
            'role'              => ['Role/Position Applied For', 'role'],
            'school_country'    => ['School Country', 'school_country'],

            // Qualifications & Experience
            'qualification'     => ['Highest Qualification', 'qualification'],
            'experience_years'  => ['Years of Experience', 'experience_years'],
            'specialisms'       => ['Specialisms / Subjects Taught', 'specialisms'],
            'key_strengths'     => ['Key Strengths', 'key_strengths'],

            // Files & Consent
            'cv'                => ['Upload CV (PDF only, max 2MB)', 'No Label cv_url', 'cv_url', 'cv'],
            'consent'           => ['No Label field_0c39602', 'consent']
        ];

        error_log("ALL SUBMITTED FIELD KEYS: " . implode(", ", array_keys($form_data)));

        // ------------- FIELD EXTRACTION -------------
        $extracted_data = [];
        foreach ($field_mapping as $db_field => $possible_keys) {
            $value = '';
            foreach ($possible_keys as $key) {
                if (isset($form_data[$key]) && $form_data[$key] !== '') {
                    $value = $form_data[$key];
                    error_log("FOUND {$db_field} IN FIELD '{$key}': " . json_encode($value));
                    break;
                }
            }
            $extracted_data[$db_field] = $value;
        }

        error_log("FIELD EXTRACTION RESULT: " . json_encode($extracted_data));

        // ------------- REQUIRED FIELDS CHECK -------------
        if (empty($extracted_data['name']) || empty($extracted_data['email'])) {
            error_log("VALIDATION FAILED - Name: '" . ($extracted_data['name'] ?? 'EMPTY') . "', Email: '" . ($extracted_data['email'] ?? 'EMPTY') . "'");
            wp_send_json_error(['message' => 'Name or Email missing']);
            return;
        }

        // SANITIZE
        $name  = sanitize_text_field($extracted_data['name']);
        $email = sanitize_email($extracted_data['email']);
        $phone = sanitize_text_field($extracted_data['phone']);

        // Extract country codes (format: "Country Name (CODE)")
        $nationality       = !empty($extracted_data['nationality']) ? sanitize_text_field($extracted_data['nationality']) : '';
        $country_residence = !empty($extracted_data['country_residence']) ? sanitize_text_field($extracted_data['country_residence']) : '';
        $school_country    = !empty($extracted_data['school_country']) ? sanitize_text_field($extracted_data['school_country']) : '';


        $school_applied  = sanitize_text_field($extracted_data['school_applied']);
        $current_school  = sanitize_text_field($extracted_data['current_school']);
        $school_email    = sanitize_email($extracted_data['school_email']);
        $role            = sanitize_text_field($extracted_data['role']);
        $qualification = $this->normalize_quotes(sanitize_text_field($extracted_data['qualification']));
        $experience_years = intval($extracted_data['experience_years']);

        // SPECIALISMS - Handle comma-separated string from Elementor
        $specialisms = [];
        if (!empty($extracted_data['specialisms'])) {
            if (is_array($extracted_data['specialisms'])) {
                $specialisms = $extracted_data['specialisms'];
            } else {
                // Split by comma and trim whitespace
                $specialisms = array_map('trim', explode(',', $extracted_data['specialisms']));
            }
            $specialisms = array_filter(array_map('sanitize_text_field', $specialisms));
        }
        error_log("PROCESSED SPECIALISMS: " . json_encode($specialisms));

        // KEY STRENGTHS - Handle comma-separated string from Elementor
        $key_strengths = [];
        if (!empty($extracted_data['key_strengths'])) {
            if (is_array($extracted_data['key_strengths'])) {
                $key_strengths = $extracted_data['key_strengths'];
            } else {
                // Split by comma and trim whitespace
                $key_strengths = array_map('trim', explode(',', $extracted_data['key_strengths']));
            }
            $key_strengths = array_slice(array_filter(array_map('sanitize_text_field', $key_strengths)), 0, 3);
        }
        error_log("PROCESSED KEY STRENGTHS: " . json_encode($key_strengths));

        // ------------- CV FILE HANDLING -------------
        $cv_url = '';
        $cv_path = '';
        
        // Get CV URL from extracted data (prioritize the actual uploaded file)
        if (!empty($extracted_data['cv'])) {
            $cv_url = esc_url_raw($extracted_data['cv']);
        }

        error_log("RECEIVED CV URL: " . $cv_url);

        if ($cv_url) {
            $upload_dir = wp_upload_dir();
            if (strpos($cv_url, $upload_dir['baseurl']) !== false) {
                $cv_path = str_replace($upload_dir['baseurl'], $upload_dir['basedir'], $cv_url);
                error_log("CV PATH COMPUTED: " . $cv_path);
                
                // Verify file exists
                if (!file_exists($cv_path)) {
                    error_log("WARNING: CV file does not exist at path: " . $cv_path);
                }
            } else {
                error_log("WARNING: CV URL does not match upload directory structure");
            }
        } else {
            error_log("WARNING: No CV URL found in form data");
        }

        // CONSENT - Handle "on" value from checkbox
        $consent = (!empty($extracted_data['consent']) && $extracted_data['consent'] === 'on') ? 1 : 0;
        error_log("CONSENT VALUE: " . $consent);

        // ------------- CUSTOM FIELDS -------------
        $standard_keys = [
            'A. Personal Information',
            'B. School Application', 
            'C. Qualifications & Experience'
        ];
        
        foreach ($field_mapping as $group) {
            foreach ($group as $k) {
                $standard_keys[] = $k;
            }
        }

        $custom_fields = [];
        foreach ($form_data as $key => $value) {
            if (!in_array($key, $standard_keys) && $value !== '') {
                $custom_fields[$key] = $value;
            }
        }

        error_log("CUSTOM FIELDS FOUND: " . json_encode($custom_fields));

        // SCORE CALCULATION
        $score = $this->calculate_score_custom(
            $qualification,
            $experience_years,
            $role,
            $specialisms,
            $key_strengths,
            $custom_fields
        );

        $status = $this->get_status_from_score($score);

        error_log("CALCULATED SCORE: {$score}, STATUS: {$status}");

        // ---------- SAVE IN DATABASE ----------
        global $wpdb;
        $table = $wpdb->prefix . "applications";

        $data = [
            'name'              => $name,
            'email'             => $email,
            'phone'             => $phone,
            'nationality'       => $nationality,
            'country_residence' => $country_residence,
            'school_applied'    => $school_applied,
            'current_school'    => $current_school,
            'school_country'    => $school_country,
            'school_email'      => $school_email,
            'role'              => $role,
            'qualification'     => $qualification,
            'experience_years'  => $experience_years,
            'specialisms'       => implode(", ", $specialisms),
            'key_strengths'     => implode(", ", $key_strengths),
            'cv_url'            => $cv_url,
            'cv_path'           => $cv_path,
            'consent'           => $consent,
            'score'             => $score,
            'status'            => $status,
            'meta_data'         => json_encode([
                'raw'           => $form_data,
                'custom_fields' => $custom_fields,
                'extracted'     => $extracted_data
            ], JSON_PRETTY_PRINT)
        ];

        error_log("FINAL DB SAVE DATA: " . json_encode($data, JSON_PRETTY_PRINT));

        $result = $wpdb->insert($table, $data);

        if (!$result) {
            error_log("DB INSERT FAILED - ERROR: " . $wpdb->last_error);
            error_log("LAST QUERY: " . $wpdb->last_query);
            wp_send_json_error(['message' => "Database Error: " . $wpdb->last_error]);
            return;
        }

        $this->send_application_email($email, $status, $name, true);
        $inserted_id = $wpdb->insert_id;
        error_log("APPLICATION SAVED SUCCESSFULLY - ID: {$inserted_id}");

        return [
                'message' => 'Application submitted successfully!',
                'id'      => $inserted_id,
                'score'   => $score,
                'status'  => $status
            ];
    }

    // Email function
    public function send_application_email($email, $status, $name, $send_ack = false) {
        if (empty($email) || !is_email($email)) {
            error_log("SEND_EMAIL: Invalid email address: $email");
            return;
        }

        // Use string headers for better compatibility
        $headers = "Content-Type: text/html; charset=UTF-8\r\n";
        $headers .= "From: Education Speaks <noreply@educationspeaks.com>\r\n";

        // Function to send email and log result
        $send_mail = function($to, $subject, $body) use ($headers) {
            $success = wp_mail($to, $subject, $body, $headers);
            if ($success) {
                error_log("SEND_EMAIL: Email successfully sent to $to | Subject: $subject");
            } else {
                error_log("SEND_EMAIL: Failed to send email to $to | Subject: $subject");
            }
        };

        // Send acknowledgement email if requested
        if ($send_ack) {
            $subject_ack = 'Application Received - Education Speaks';
            $body_ack = "
                <p>Dear {$name},</p>
                <p>Thank you for applying to Education Speaks. We have received your CV and application details. Our review process takes up to 10 business days, and you will receive a status update soon.</p>
                <p>We appreciate your interest in joining our mission to transform education.</p>
                <p>Best regards,<br>Education Speaks Team</p>
            ";
            $send_mail($email, $subject_ack, $body_ack);
        }

        // Send status email if not pending
        if ($status !== 'pending') {
            if ($status === 'qualified') {
                $subject = 'Congratulations - Shortlisted for Education Speaks';
                $body = "
                    <p>Dear {$name},</p>
                    <p>Congratulations! You have been shortlisted for a position at Education Speaks. We will contact you within 3-5 business days to schedule an interview or assessment.</p>
                    <p>Best regards,<br>Education Speaks Team</p>
                ";
            } elseif ($status === 'possible') {
                $subject = 'Application Update - Education Speaks Talent Pool';
                $body = "
                    <p>Dear {$name},</p>
                    <p>Thank you for your application. You have been placed in our Talent Pool for future opportunities at Education Speaks.</p>
                    <p>Best regards,<br>Education Speaks Team</p>
                ";
            } else { // unqualified
                $subject = 'Application Update - Education Speaks';
                $body = "
                    <p>Dear {$name},</p>
                    <p>We regret to inform you that your application does not meet the essential requirements for our current vacancies at Education Speaks.</p>
                    <p>Best regards,<br>Education Speaks Team</p>
                ";
            }
            $send_mail($email, $subject, $body);
        }
    }


    // Bulk update status
    public function app_ajax_bulk_update_status() {
        check_ajax_referer('app_dashboard_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permission denied', 403);
        }

        if (empty($_POST['ids']) || empty($_POST['status'])) {
            wp_send_json_error('Missing parameters', 400);
        }

        $ids = (array) $_POST['ids'];
        $status = sanitize_text_field($_POST['status']);

        if (!in_array($status, ['qualified', 'possible', 'unqualified', 'pending'])) {
            wp_send_json_error('Invalid status', 400);
        }

        global $wpdb;
        $table = $wpdb->prefix . 'applications';

        $clean_ids = array_map('intval', $ids);
        $clean_ids = array_filter($clean_ids, function($v){ return $v > 0; });
        if (empty($clean_ids)) wp_send_json_error('No valid ids', 400);

        $placeholders = implode(',', array_fill(0, count($clean_ids), '%d'));
        $query = "UPDATE {$table} SET status = %s WHERE id IN ({$placeholders})";
        $args = array_merge([ $status ], $clean_ids);
        $prepared = call_user_func_array([$wpdb, 'prepare'], array_merge([$query], $args));
        $updated = $wpdb->query($prepared);

        if ($updated === false) wp_send_json_error('DB update failed', 500);

        // Send status emails
        foreach ($clean_ids as $id) {
            $row = $wpdb->get_row($wpdb->prepare("SELECT email, name FROM {$table} WHERE id = %d", $id));
            if ($row) {
                $this->send_application_email($row->email, $status, $row->name, false);
            }
        }

        wp_send_json_success(['updated' => intval($updated)]);
    }

    // Export CSV
    public function app_ajax_export_applications_csv() {
        check_ajax_referer('app_dashboard_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_die('Permission denied', 403);
        }

        global $wpdb;
        $table = $wpdb->prefix . 'applications';

        $where = [];
        $params = [];

        if (!empty($_POST['school'])) { $where[] = 'school_applied = %s'; $params[] = sanitize_text_field($_POST['school']); }
        if (!empty($_POST['nationality'])) { $where[] = 'nationality = %s'; $params[] = sanitize_text_field($_POST['nationality']); }
        if (!empty($_POST['role'])) { $where[] = 'role = %s'; $params[] = sanitize_text_field($_POST['role']); }
        if (!empty($_POST['status'])) { $where[] = 'status = %s'; $params[] = sanitize_text_field($_POST['status']); }
        if (!empty($_POST['query'])) {
            $q = '%' . $wpdb->esc_like(sanitize_text_field($_POST['query'])) . '%';
            $where[] = '(name LIKE %s OR email LIKE %s OR school_applied LIKE %s)';
            $params[] = $q; $params[] = $q; $params[] = $q;
        }
        if (!empty($_POST['score'])) {
            $score = sanitize_text_field($_POST['score']);
            if (strpos($score, '-') !== false) {
                list($min,$max) = array_map('intval', explode('-', $score, 2));
                $where[] = 'score BETWEEN %d AND %d';
                $params[] = $min; $params[] = $max;
            }
        }

        $where_sql = '';
        if (!empty($where)) $where_sql = 'WHERE ' . implode(' AND ', $where);

        if (!empty($params)) {
            $query = "SELECT * FROM {$table} {$where_sql} ORDER BY date_submitted DESC";
            $prepare_args = $params;
            array_unshift($prepare_args, $query);
            $prepared = call_user_func_array([$wpdb, 'prepare'], $prepare_args);
            $rows = $wpdb->get_results($prepared, ARRAY_A);
        } else {
            $rows = $wpdb->get_results("SELECT * FROM {$table} ORDER BY score DESC", ARRAY_A);
        }

        $filename = 'applications_export_' . date('Y-m-d_H-i') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=' . $filename);
        $out = fopen('php://output', 'w');
        fputcsv($out, ['ID','Name','Email','Phone','Nationality','Country Residence','School Applied','Current School','School Country','School Email','Role','Qualification','Experience','Specialisms','Score','Status','CV URL','Date Submitted']);
        foreach ($rows as $r) {
            fputcsv($out, [
                $r['id'],
                $r['name'],
                $r['email'],
                $r['phone'],
                $r['nationality'],
                $r['country_residence'],
                $r['school_applied'],
                $r['current_school'],
                $r['school_country'],
                $r['school_email'],
                $r['role'],
                $r['qualification'],
                $r['experience_years'],
                $r['specialisms'],
                $r['score'],
                $r['status'],
                $r['cv_url'],
                $r['date_submitted']
            ]);
        }
        fclose($out);
        exit;
    }


    public function get_applications() {
        $nonce = isset($_POST['nonce']) ? $_POST['nonce'] : '';
        if (!wp_verify_nonce($nonce, 'app_dashboard_nonce')) {
            wp_send_json_error('Nonce verification failed');
        }

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permission denied');
        }

        global $wpdb;
        $table = $wpdb->prefix . 'applications';

        // Check table
        $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table'") == $table;
        $total_records = $wpdb->get_var("SELECT COUNT(*) FROM {$table}");

        $where = [];
        $params = [];

        // Filters
        if (!empty($_POST['school'])) {
            $where[] = 'school_applied = %s';
            $params[] = sanitize_text_field($_POST['school']);
        }
        if (!empty($_POST['nationality'])) {
            $where[] = 'nationality = %s';
            $params[] = sanitize_text_field($_POST['nationality']);
        }
        if (!empty($_POST['role'])) {
            $where[] = 'role = %s';
            $params[] = sanitize_text_field($_POST['role']);
        }
        if (!empty($_POST['status'])) {
            $where[] = 'status = %s';
            $params[] = sanitize_text_field($_POST['status']);
        }
        if (!empty($_POST['query'])) {
            $q = '%' . $wpdb->esc_like(sanitize_text_field($_POST['query'])) . '%';
            $where[] = '(name LIKE %s OR email LIKE %s OR school_applied LIKE %s)';
            $params[] = $q;
            $params[] = $q;
            $params[] = $q;
        }
        if (!empty($_POST['score'])) {
            $score = sanitize_text_field($_POST['score']);
            if (strpos($score, '-') !== false) {
                list($min, $max) = array_map('intval', explode('-', $score, 2));
                $where[] = 'score BETWEEN %d AND %d';
                $params[] = $min;
                $params[] = $max;
            }
        }

        $where_sql = '';
        if (!empty($where)) {
            $where_sql = 'WHERE ' . implode(' AND ', $where);
        }

        // Sorting
        $orderby = sanitize_text_field($_POST['orderby'] ?? 'date_submitted'); // default latest first
        $allowed_orderby = ['score', 'experience_years', 'date_submitted', 'name', 'email'];
        if (!in_array($orderby, $allowed_orderby)) {
            $orderby = 'date_submitted';
        }

        $order = strtoupper(sanitize_text_field($_POST['order'] ?? 'DESC')); // default DESC
        if (!in_array($order, ['ASC', 'DESC'])) {
            $order = 'DESC';
        }

        // Pagination
        $page = max(1, intval($_POST['page'] ?? 1));
        $page_size = max(1, intval($_POST['page_size'] ?? 25));
        $offset = ($page - 1) * $page_size;

        // Prepare query
        $query = "SELECT id, name, email, phone, nationality, country_residence, school_applied, current_school, school_country, school_email, role, qualification, experience_years, specialisms, key_strengths, cv_url, consent, score, status, date_submitted
                FROM {$table} {$where_sql}
                ORDER BY {$orderby} {$order}
                LIMIT %d OFFSET %d";

        $params_for_query = $params;
        $params_for_query[] = $page_size;
        $params_for_query[] = $offset;

        // Prepare SQL safely
        array_unshift($params_for_query, $query);
        $prepared = call_user_func_array([$wpdb, 'prepare'], $params_for_query);
        $results = $wpdb->get_results($prepared, ARRAY_A);

        // Convert IDs to int
        foreach ($results as &$row) {
            $row['id'] = intval($row['id']);
        }

        // Debug
        error_log('GET_APPLICATIONS DEBUG: ' . json_encode(['query' => $query, 'results_count' => count($results), 'first_result' => $results[0] ?? null]));

        // Count total filtered
        $count_query = "SELECT COUNT(*) FROM {$table} {$where_sql}";
        if (!empty($params)) {
            $count_prepare_args = $params;
            array_unshift($count_prepare_args, $count_query);
            $total = $wpdb->get_var(call_user_func_array([$wpdb, 'prepare'], $count_prepare_args));
        } else {
            $total = $wpdb->get_var($count_query);
        }

        wp_send_json_success(['results' => $results, 'total' => intval($total)]);
    }


    // Get application details
    public function get_application_details() {
        $nonce = isset($_POST['nonce']) ? $_POST['nonce'] : '';
        if (!wp_verify_nonce($nonce, 'app_dashboard_nonce')) {
            wp_send_json_error('Nonce verification failed');
        }

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permission denied');
        }

        $id = intval($_POST['id']);
        if (!$id) wp_send_json_error('Invalid ID');

        global $wpdb;
        $table = $wpdb->prefix . 'applications';
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $id), ARRAY_A);

        if (!$row) wp_send_json_error('Application not found');

        if (!empty($row['meta_data'])) {
            $decoded = json_decode($row['meta_data'], true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $row['meta_data'] = $decoded;
            }
        }

        wp_send_json_success($row);
    }

    public function get_filter_options() {
        $nonce = isset($_POST['nonce']) ? $_POST['nonce'] : '';
        if (!wp_verify_nonce($nonce, 'app_dashboard_nonce')) {
            wp_send_json_error('Nonce verification failed');
        }

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permission denied');
        }

        global $wpdb;
        $table = $wpdb->prefix . 'applications';

        $filter_type = sanitize_text_field($_POST['filter_type'] ?? '');

        $form_data = array(
            'schools' => array('International School of Education', 'Global Academy', 'Education Excellence Center', 'Bright Future School', 'World Learning Institute'),
            'nationalities' => array(),
            'roles' => array('Teacher', 'Leader', 'Support Staff', 'Other'),
            'statuses' => array('pending', 'qualified', 'possible', 'unqualified')
        );
        
        // Build nationalities from country codes
        $all_country_codes = array('AF', 'AL', 'DZ', 'AS', 'AD', 'AO', 'AI', 'AQ', 'AG', 'AR', 'AM', 'AW', 'AU', 'AT', 'AZ', 'BS', 'BH', 'BD', 'BB', 'BY', 'BE', 'BZ', 'BJ', 'BM', 'BT', 'BO', 'BA', 'BW', 'BV', 'BR', 'IO', 'BN', 'BG', 'BF', 'BI', 'KH', 'CM', 'CA', 'CV', 'KY', 'CF', 'TD', 'CL', 'CN', 'CX', 'CC', 'CO', 'KM', 'CG', 'CD', 'CK', 'CR', 'CI', 'HR', 'CU', 'CY', 'CZ', 'DK', 'DJ', 'DM', 'DO', 'EC', 'EG', 'SV', 'GQ', 'ER', 'EE', 'ET', 'FK', 'FO', 'FJ', 'FI', 'FR', 'GF', 'PF', 'TF', 'GA', 'GM', 'GE', 'DE', 'GH', 'GI', 'GR', 'GL', 'GD', 'GP', 'GU', 'GT', 'GG', 'GN', 'GW', 'GY', 'HT', 'HM', 'VA', 'HN', 'HK', 'HU', 'IS', 'IN', 'ID', 'IR', 'IQ', 'IE', 'IM', 'IL', 'IT', 'JM', 'JP', 'JE', 'JO', 'KZ', 'KE', 'KI', 'KP', 'KR', 'KW', 'KG', 'LA', 'LV', 'LB', 'LS', 'LR', 'LY', 'LI', 'LT', 'LU', 'MO', 'MK', 'MG', 'MW', 'MY', 'MV', 'ML', 'MT', 'MH', 'MQ', 'MR', 'MU', 'YT', 'MX', 'FM', 'MD', 'MC', 'MN', 'ME', 'MS', 'MA', 'MZ', 'MM', 'NA', 'NR', 'NP', 'NL', 'AN', 'NC', 'NZ', 'NI', 'NE', 'NG', 'NU', 'NF', 'MP', 'NO', 'OM', 'PK', 'PW', 'PS', 'PA', 'PG', 'PY', 'PE', 'PH', 'PN', 'PL', 'PT', 'PR', 'QA', 'RE', 'RO', 'RU', 'RW', 'BL', 'SH', 'KN', 'LC', 'MF', 'PM', 'VC', 'WS', 'SM', 'ST', 'SA', 'SN', 'RS', 'SC', 'SL', 'SG', 'SK', 'SI', 'SB', 'SO', 'ZA', 'SS', 'ES', 'LK', 'SD', 'SR', 'SZ', 'SE', 'CH', 'SY', 'TW', 'TJ', 'TZ', 'TH', 'TL', 'TG', 'TK', 'TO', 'TT', 'TN', 'TR', 'TM', 'TC', 'TV', 'UG', 'UA', 'AE', 'UK', 'US', 'UY', 'UZ', 'VU', 'VE', 'VN', 'VG', 'VI', 'WF', 'EH', 'YE', 'ZM', 'ZW');
        foreach ($all_country_codes as $code) {
            $form_data['nationalities'][$code] = $this->get_country_name($code);
        }

        $options = array();

        if ($filter_type === 'schools') {
            $db_values = $wpdb->get_col("SELECT DISTINCT school_applied FROM {$table} WHERE school_applied IS NOT NULL AND school_applied != ''");
            $options = array_unique(array_merge($db_values, $form_data['schools']));
            sort($options);
        } elseif ($filter_type === 'nationalities') {
            $db_values = $wpdb->get_col("SELECT DISTINCT nationality FROM {$table} WHERE nationality IS NOT NULL AND nationality != ''");
            $options = array_keys($form_data['nationalities']); // Get country codes as array

            // Add any additional nationalities from database that aren't already in the list
            foreach ($db_values as $db_nat) {
                if (!in_array($db_nat, $options)) {
                    $options[] = $db_nat;
                }
            }
            sort($options);
        } elseif ($filter_type === 'roles') {
            $db_values = $wpdb->get_col("SELECT DISTINCT role FROM {$table} WHERE role IS NOT NULL AND role != ''");
            $options = array_unique(array_merge($db_values, $form_data['roles']));
            sort($options);
        } elseif ($filter_type === 'statuses') {
            $options = $form_data['statuses'];
        }

        wp_send_json_success(array('options' => $options));
    }

    public function get_partnerss_list() {
        $nonce = isset($_POST['nonce']) ? $_POST['nonce'] : '';
        if (!wp_verify_nonce($nonce, 'app_dashboard_nonce')) {
            wp_send_json_error('Nonce verification failed');
        }

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permission denied');
        }

        $posts = get_posts([
        'post_type' => 'partnerss',
        'posts_per_page' => -1,
        'orderby' => 'title',
        'order' => 'ASC',
        ]);

        $result = [];

        foreach ($posts as $p) {
        $result[] = [
            'id' => $p->ID,
            'title' => $p->post_title
        ];
        }


        wp_send_json_success($result);
    }

    public function get_schools_by_nationality() {
        $nonce = isset($_POST['nonce']) ? $_POST['nonce'] : '';
        if (!wp_verify_nonce($nonce, 'app_dashboard_nonce')) {
            wp_send_json_error('Nonce verification failed');
        }

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Permission denied');
        }

        $nationality = isset($_POST['nationality']) ? sanitize_text_field($_POST['nationality']) : '';

        global $wpdb;
        $table = $wpdb->prefix . 'applications';

        if (empty($nationality)) {
            $schools = $wpdb->get_col("SELECT DISTINCT school_applied FROM {$table} WHERE school_applied IS NOT NULL AND school_applied != '' ORDER BY school_applied");
        } else {
            $schools = $wpdb->get_col($wpdb->prepare("SELECT DISTINCT school_applied FROM {$table} WHERE nationality = %s AND school_applied IS NOT NULL AND school_applied != '' ORDER BY school_applied", $nationality));
        }

        $partners_args = array(
            'post_type' => 'partners',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'orderby' => 'title',
            'order' => 'ASC'
        );
        $partners = get_posts($partners_args);
        $partner_titles = array();
        foreach ($partners as $partner) {
            $partner_titles[] = $partner->post_title;
        }

        $all_schools = array_unique(array_merge($schools, $partner_titles));
        sort($all_schools);

        wp_send_json_success(array('schools' => $all_schools));
    }

    public function app_ajax_send_application_email() {
        $nonce = isset($_POST['_ajax_nonce']) ? $_POST['_ajax_nonce'] : '';
        if (!wp_verify_nonce($nonce, 'app_dashboard_nonce')) {
            wp_send_json_error('Nonce verification failed');
        }

        $ids = array();
        if (isset($_POST['ids'])) {
            $ids_input = $_POST['ids'];
            if (is_string($ids_input)) {
                $ids = array_filter(array_map('intval', explode(',', $ids_input)));
            } elseif (is_array($ids_input)) {
                $ids = array_map('intval', $ids_input);
            }
        } elseif (isset($_POST['app_id'])) {
            $ids = array(intval($_POST['app_id']));
        }

        $mode = sanitize_text_field($_POST['mode'] ?? 'template');
        
        if (empty($ids)) {
            wp_send_json_error('No recipients specified: ' . json_encode($_POST));
        }

        global $wpdb;
        $table = $wpdb->prefix . 'applications';

        $sent_count = 0;
        $headers = array('Content-Type: text/html; charset=UTF-8', 'From: noreply@educationspeaks.com');

        if ($mode === 'template') {
            $template = sanitize_text_field($_POST['template'] ?? '');
            if (empty($template)) {
                wp_send_json_error('Template is required');
            }
            if (!in_array($template, array('qualified', 'possible', 'unqualified'))) {
                wp_send_json_error('Invalid template: ' . $template);
            }

            foreach ($ids as $id) {
                $row = $wpdb->get_row($wpdb->prepare("SELECT email, name FROM {$table} WHERE id = %d", $id));
                if ($row) {
                    $this->send_application_email($row->email, $template, $row->name, false);
                    $sent_count++;
                }
            }
        } else {
            $subject = sanitize_text_field($_POST['subject'] ?? '');
            $body = wp_kses_post($_POST['body'] ?? '');
            
            if (empty($subject)) {
                wp_send_json_error('Subject is required');
            }
            if (empty($body)) {
                wp_send_json_error('Body is required');
            }

            foreach ($ids as $id) {
                $row = $wpdb->get_row($wpdb->prepare("SELECT email, name FROM {$table} WHERE id = %d", $id));
                if ($row) {
                    $custom_body = str_replace(array('{name}', '{email}'), array($row->name, $row->email), $body);
                    $result = wp_mail($row->email, $subject, $custom_body, $headers);
                    if ($result) {
                        $sent_count++;
                    }
                }
            }
        }

        if ($sent_count === 0) {
            wp_send_json_error('No emails were sent. Sent count: ' . $sent_count . ', IDs: ' . json_encode($ids));
        }

        wp_send_json_success(array('sent' => $sent_count));
    }
}

// Activation hook
register_activation_hook(__FILE__, array('EducationSpeaksCVSubmission', 'activate'));

// Initialize the plugin
new EducationSpeaksCVSubmission();
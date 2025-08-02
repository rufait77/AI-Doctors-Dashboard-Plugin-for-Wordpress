<?php
/*
Plugin Name: AI Doctor's Dashboard
Description: Collects patient input and generates AI-based diagnosis using OpenAI API.
Version: 1.0
Author: Capt Rufait
*/

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('AI_DOCTOR_PLUGIN_URL', plugin_dir_url(__FILE__));
define('AI_DOCTOR_PLUGIN_PATH', plugin_dir_path(__FILE__));

class AI_Doctor_Dashboard {
    
    public function __construct() {
        add_action('init', array($this, 'init'));
        add_action('admin_menu', array($this, 'add_admin_menu'), 10);
        add_action('admin_init', array($this, 'register_settings'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_shortcode('ai_doctor_form', array($this, 'ai_doctor_form_structured'));
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
    }
    
    public function init() {
        // Remove admin bar from front end
        add_filter('show_admin_bar', '__return_false');
    }
    
    public function activate() {
        // Set default options
        add_option('ai_doctor_openai_key', '');
        add_option('ai_doctor_model', 'gpt-4');
        add_option('ai_doctor_temperature', '0.7');
    }
    
    public function deactivate() {
        // Clean up if needed
    }
    
    public function add_admin_menu() {
        add_options_page(
            'AI Doctor Dashboard Settings',
            'AI Doctor Dashboard',
            'manage_options',
            'ai-doctor-dashboard',
            array($this, 'admin_page')
        );
    }
    
    public function register_settings() {
        register_setting('ai_doctor_options', 'ai_doctor_openai_key');
        register_setting('ai_doctor_options', 'ai_doctor_model');
        register_setting('ai_doctor_options', 'ai_doctor_temperature');
    }
    
    public function admin_page() {
        ?>
        <div class="wrap">
            <h1>AI Doctor Dashboard Settings</h1>
            <form method="post" action="options.php">
                <?php
                settings_fields('ai_doctor_options');
                do_settings_sections('ai_doctor_options');
                ?>
                <table class="form-table">
                    <tr>
                        <th scope="row">OpenAI API Key</th>
                        <td>
                            <input type="password" name="ai_doctor_openai_key" 
                                   value="<?php echo esc_attr(get_option('ai_doctor_openai_key')); ?>" 
                                   class="regular-text" />
                            <p class="description">Enter your OpenAI API key here.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">AI Model</th>
                        <td>
                            <select name="ai_doctor_model">
                                <option value="gpt-4" <?php selected(get_option('ai_doctor_model'), 'gpt-4'); ?>>GPT-4</option>
                                <option value="gpt-3.5-turbo" <?php selected(get_option('ai_doctor_model'), 'gpt-3.5-turbo'); ?>>GPT-3.5 Turbo</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Temperature</th>
                        <td>
                            <input type="number" name="ai_doctor_temperature" 
                                   value="<?php echo esc_attr(get_option('ai_doctor_temperature', '0.7')); ?>" 
                                   step="0.1" min="0" max="2" />
                            <p class="description">Controls randomness in AI responses (0.0 = deterministic, 2.0 = very random)</p>
                        </td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
            
            <h2>Usage Instructions</h2>
            <p>Use the shortcode <code>[ai_doctor_form]</code> on any page or post to display the AI Doctor form.</p>
        </div>
        <?php
    }
    
    public function enqueue_scripts() {
        wp_enqueue_style('ai-doctor-style', AI_DOCTOR_PLUGIN_URL . 'assets/style.css', array(), '1.0');
    }
    
    public function get_ai_diagnosis_from_openai($patient_data) {
        $api_key = get_option('ai_doctor_openai_key');
        $model = get_option('ai_doctor_model', 'gpt-4');
        $temperature = floatval(get_option('ai_doctor_temperature', '0.7'));
        
        if (empty($api_key)) {
            return 'Error: OpenAI API key not configured. Please contact the administrator.';
        }
        
        $prompt = "You are an expert medical assistant.\n\n";
        $prompt .= "Analyze the following patient information and provide a diagnostic report:\n\n";
        $prompt .= $patient_data . "\n\n";
        $prompt .= "Based on this data, provide:\n";
        $prompt .= "1. Most likely diagnosis.\n";
        $prompt .= "2. Differential diagnoses (other possible conditions).\n";
        $prompt .= "3. Recommended tests or examinations.\n";
        $prompt .= "4. Possible treatment options.\n";
        $prompt .= "5. Any red flags or emergency indicators.\n";
        $prompt .= "6. Suggested Medication.";
        
        // Add medical disclaimer
        $prompt .= "\n\nIMPORTANT: This is an AI-generated analysis for educational purposes only. It should not replace professional medical advice. Always consult with a qualified healthcare provider for proper diagnosis and treatment.";

        $response = wp_remote_post('https://api.openai.com/v1/chat/completions', array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type'  => 'application/json',
            ),
            'timeout' => 30,
            'body' => json_encode(array(
                'model' => $model,
                'messages' => array(
                    array('role' => 'system', 'content' => 'You are an expert medical assistant. Provide detailed, professional medical analysis while always emphasizing the importance of consulting healthcare professionals.'),
                    array('role' => 'user', 'content' => $prompt)
                ),
                'temperature' => $temperature,
                'max_tokens' => 2000
            ))
        ));

        if (is_wp_error($response)) {
            return 'API Error: ' . $response->get_error_message();
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);
        
        if (isset($body['error'])) {
            return 'OpenAI API Error: ' . $body['error']['message'];
        }
        
        return isset($body['choices'][0]['message']['content']) ? $body['choices'][0]['message']['content'] : 'No response from AI.';
    }
    
    public function ai_doctor_form_structured() {
        ob_start();
        
        $result_html = '';
        $error_message = '';
        
        if (isset($_POST['submit_form']) && isset($_POST['ai_doctor_nonce']) && wp_verify_nonce($_POST['ai_doctor_nonce'], 'ai_doctor_form_nonce')) {
            // Sanitize all input fields
            $age = sanitize_text_field($_POST['age']);
            $gender = sanitize_text_field($_POST['gender']);
            $symptoms = sanitize_textarea_field($_POST['symptoms']);
            $history = sanitize_textarea_field($_POST['history']);
            $meds = sanitize_textarea_field($_POST['meds']);
            $notes = sanitize_textarea_field($_POST['notes']);

            // Validate required fields
            if (empty($age) || empty($gender) || empty($symptoms)) {
                $error_message = '<div class="ai-doctor-error">Please fill in all required fields.</div>';
            } else {
                // Combine inputs into a detailed prompt
                $combined_input = "Patient Information:\n";
                $combined_input .= "Age: " . esc_html($age) . "\n";
                $combined_input .= "Gender: " . esc_html($gender) . "\n";
                $combined_input .= "Symptoms: " . esc_html($symptoms) . "\n";
                $combined_input .= "Past Medical History: " . esc_html($history) . "\n";
                $combined_input .= "Current Medications: " . esc_html($meds) . "\n";
                $combined_input .= "Other Notes: " . esc_html($notes) . "\n";

                // Send to OpenAI function
                $result = $this->get_ai_diagnosis_from_openai($combined_input);
                
                $result_html = '<div class="ai-doctor-result">';
                $result_html .= '<h3>AI Diagnosis Report</h3>';
                $result_html .= '<div class="ai-doctor-disclaimer">';
                $result_html .= '<strong>⚠️ Important Disclaimer:</strong> This is an AI-generated analysis for educational purposes only. ';
                $result_html .= 'It should not replace professional medical advice. Always consult with a qualified healthcare provider for proper diagnosis and treatment.';
                $result_html .= '</div>';
                // Format the result to make section headings bold
                $formatted_result = $this->format_ai_result($result);
                $result_html .= '<div class="ai-doctor-content">' . $formatted_result . '</div>';
                $result_html .= '</div>';
            }
        }
        ?>

        <div class="ai-doctor-form-container">
            <h2>AI Doctor Consultation Form</h2>
            <p class="ai-doctor-intro">Please provide the following information for an AI-generated medical analysis. This is for educational purposes only and should not replace professional medical advice.</p>
            
            <div class="ai-doctor-form-section">
                <h3>Patient Information</h3>
                <form method="post" class="ai-doctor-form">
                    <?php wp_nonce_field('ai_doctor_form_nonce', 'ai_doctor_nonce'); ?>
                    <div class="form-group">
                        <label for="age">Age: <span class="required">*</span></label>
                        <input type="number" id="age" name="age" min="1" max="120" required>
                    </div>

                    <div class="form-group">
                        <label for="gender">Gender: <span class="required">*</span></label>
                        <select id="gender" name="gender" required>
                            <option value="">-- Select Gender --</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="symptoms">Symptoms: <span class="required">*</span></label>
                        <textarea id="symptoms" name="symptoms" rows="4" placeholder="Describe your symptoms in detail..." required></textarea>
                    </div>

                    <div class="form-group">
                        <label for="history">Past Medical History:</label>
                        <textarea id="history" name="history" rows="3" placeholder="Any previous medical conditions, surgeries, or chronic illnesses..."></textarea>
                    </div>

                    <div class="form-group">
                        <label for="meds">Current Medications:</label>
                        <textarea id="meds" name="meds" rows="3" placeholder="List any medications you are currently taking..."></textarea>
                    </div>

                    <div class="form-group">
                        <label for="notes">Additional Notes:</label>
                        <textarea id="notes" name="notes" rows="3" placeholder="Any other relevant information..."></textarea>
                    </div>

                    <div class="form-group">
                        <button type="submit" name="submit_form" class="ai-doctor-submit">Get AI Diagnosis</button>
                    </div>
                </form>
            </div>
            
            <div class="ai-doctor-result-section">
                <h3>AI Diagnosis Results</h3>
                <?php if (!empty($error_message)): ?>
                    <?php echo $error_message; ?>
                <?php elseif (!empty($result_html)): ?>
                    <?php echo $result_html; ?>
                <?php else: ?>
                    <p style="text-align: center; color: #666; font-style: italic;">Submit the form to see AI diagnosis results here.</p>
                <?php endif; ?>
            </div>
        </div>

        <?php
        return ob_get_clean();
    }
    
    private function format_ai_result($result) {
        // Convert line breaks to HTML
        $result = nl2br(esc_html($result));
        
        // Make section headings bold
        $patterns = array(
            '/1\.\s*Most likely diagnosis:/i',
            '/2\.\s*Differential diagnoses:/i',
            '/3\.\s*Recommended tests:/i',
            '/4\.\s*Possible treatment options:/i',
            '/5\.\s*Any red flags:/i',
            '/6\.\s*Suggested Medication:/i',
            '/Most likely diagnosis:/i',
            '/Differential diagnoses:/i',
            '/Recommended tests:/i',
            '/Possible treatment options:/i',
            '/Any red flags:/i',
            '/Suggested Medication:/i',
            '/Red flags:/i',
            '/Treatment options:/i',
            '/Tests recommended:/i'
        );
        
        $replacements = array(
            '<strong>1. Most Likely Diagnosis:</strong>',
            '<strong>2. Differential Diagnoses:</strong>',
            '<strong>3. Recommended Tests:</strong>',
            '<strong>4. Possible Treatment Options:</strong>',
            '<strong>5. Red Flags:</strong>',
            '<strong>6. Suggested Medication:</strong>',
            '<strong>Most Likely Diagnosis:</strong>',
            '<strong>Differential Diagnoses:</strong>',
            '<strong>Recommended Tests:</strong>',
            '<strong>Possible Treatment Options:</strong>',
            '<strong>Red Flags:</strong>',
            '<strong>Suggested Medication:</strong>',
            '<strong>Red Flags:</strong>',
            '<strong>Treatment Options:</strong>',
            '<strong>Tests Recommended:</strong>'
        );
        
        $result = preg_replace($patterns, $replacements, $result);
        
        return $result;
    }
}

// Initialize the plugin
new AI_Doctor_Dashboard();

// Create assets directory and CSS file
function ai_doctor_create_assets() {
    $assets_dir = AI_DOCTOR_PLUGIN_PATH . 'assets';
    if (!file_exists($assets_dir)) {
        wp_mkdir_p($assets_dir);
    }
    
    $css_file = $assets_dir . '/style.css';
    if (!file_exists($css_file)) {
        $css_content = '
/* AI Doctor Dashboard Styles */
.ai-doctor-form-container {
    max-width: 800px;
    margin: 0 auto;
    padding: 20px;
    background: #fff;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.ai-doctor-form-container h2 {
    color: #2c3e50;
    text-align: center;
    margin-bottom: 20px;
}

.ai-doctor-intro {
    text-align: center;
    color: #666;
    margin-bottom: 30px;
    font-style: italic;
}

.ai-doctor-form {
    display: grid;
    gap: 20px;
}

.form-group {
    display: flex;
    flex-direction: column;
}

.form-group label {
    font-weight: bold;
    margin-bottom: 5px;
    color: #2c3e50;
}

.required {
    color: #e74c3c;
}

.form-group input,
.form-group select,
.form-group textarea {
    padding: 12px;
    border: 2px solid #ddd;
    border-radius: 5px;
    font-size: 16px;
    transition: border-color 0.3s ease;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    outline: none;
    border-color: #3498db;
}

.ai-doctor-submit {
    background: #3498db;
    color: white;
    padding: 15px 30px;
    border: none;
    border-radius: 5px;
    font-size: 18px;
    cursor: pointer;
    transition: background 0.3s ease;
    width: 100%;
}

.ai-doctor-submit:hover {
    background: #2980b9;
}

.ai-doctor-result {
    margin-top: 30px;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 10px;
    border-left: 5px solid #3498db;
}

.ai-doctor-result h3 {
    color: #2c3e50;
    margin-bottom: 15px;
}

.ai-doctor-disclaimer {
    background: #fff3cd;
    border: 1px solid #ffeaa7;
    color: #856404;
    padding: 15px;
    border-radius: 5px;
    margin-bottom: 20px;
    font-size: 14px;
}

.ai-doctor-content {
    background: white;
    padding: 20px;
    border-radius: 5px;
    line-height: 1.6;
    white-space: pre-line;
}

.ai-doctor-error {
    background: #f8d7da;
    color: #721c24;
    padding: 15px;
    border-radius: 5px;
    margin-bottom: 20px;
    border: 1px solid #f5c6cb;
}

/* Responsive Design */
@media (max-width: 768px) {
    .ai-doctor-form-container {
        margin: 10px;
        padding: 15px;
    }
    
    .ai-doctor-submit {
        padding: 12px 20px;
        font-size: 16px;
    }
}
';
        file_put_contents($css_file, $css_content);
    }
}

// Initialize the plugin
new AI_Doctor_Dashboard();

// Create assets on plugin activation
register_activation_hook(__FILE__, 'ai_doctor_create_assets');

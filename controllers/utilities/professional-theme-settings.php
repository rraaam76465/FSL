<?php
/**
 * Professional Theme Settings Controller
 * First Streamline Water Works
 * 
 * Handles comprehensive theme management with CSS custom properties
 */

require_once __DIR__ . '/../../core/Database.php';
require_once __DIR__ . '/../../core/Auth.php';

class ProfessionalThemeController {
    private $db;
    private $auth;
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->auth = new Auth($this->db);
        $this->ensureTableExists();
    }

    private function ensureTableExists() {
        $pdo = $this->db->getConnection();
        $exists = $pdo->query("SHOW TABLES LIKE 'theme_settings'")->rowCount() > 0;
        if (!$exists) {
            $pdo->exec("CREATE TABLE theme_settings (
                id INT AUTO_INCREMENT PRIMARY KEY,
                category VARCHAR(50) NOT NULL,
                variable_name VARCHAR(100) NOT NULL,
                css_property VARCHAR(100) NOT NULL,
                value_type ENUM('color','size','font','shadow','duration','string') NOT NULL,
                current_value VARCHAR(255) NOT NULL,
                default_value VARCHAR(255) NOT NULL,
                description TEXT,
                min_value DECIMAL(10,4) DEFAULT NULL,
                max_value DECIMAL(10,4) DEFAULT NULL,
                unit VARCHAR(10) DEFAULT NULL,
                is_active BOOLEAN DEFAULT TRUE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY unique_variable (variable_name),
                INDEX idx_category (category)
            )");
        }
        $count = (int)$pdo->query("SELECT COUNT(*) FROM theme_settings")->fetchColumn();
        // Re-seed if table is missing entries (< 50 means incomplete seed)
        if ($count < 50) {
            $this->seedDefaults($pdo);
            $this->generateCSS();
        }
    }

    private function seedDefaults($pdo) {
        $pdo->exec("INSERT IGNORE INTO theme_settings (category,variable_name,css_property,value_type,current_value,default_value,description,min_value,max_value,unit) VALUES
('colors','color_primary_50','--color-primary-50','color','#eff6ff','#eff6ff','Primary - Lightest',NULL,NULL,NULL),
('colors','color_primary_100','--color-primary-100','color','#dbeafe','#dbeafe','Primary - Very Light',NULL,NULL,NULL),
('colors','color_primary_200','--color-primary-200','color','#bfdbfe','#bfdbfe','Primary - Light',NULL,NULL,NULL),
('colors','color_primary_300','--color-primary-300','color','#93c5fd','#93c5fd','Primary - Light Medium',NULL,NULL,NULL),
('colors','color_primary_400','--color-primary-400','color','#60a5fa','#60a5fa','Primary - Medium Light',NULL,NULL,NULL),
('colors','color_primary_500','--color-primary-500','color','#3b82f6','#3b82f6','Primary - Main Brand Color',NULL,NULL,NULL),
('colors','color_primary_600','--color-primary-600','color','#2563eb','#2563eb','Primary - Medium Dark',NULL,NULL,NULL),
('colors','color_primary_700','--color-primary-700','color','#1d4ed8','#1d4ed8','Primary - Dark',NULL,NULL,NULL),
('colors','color_primary_800','--color-primary-800','color','#1e40af','#1e40af','Primary - Very Dark',NULL,NULL,NULL),
('colors','color_primary_900','--color-primary-900','color','#1e3a8a','#1e3a8a','Primary - Darkest',NULL,NULL,NULL),
('colors','color_success_500','--color-success-500','color','#22c55e','#22c55e','Success - Main',NULL,NULL,NULL),
('colors','color_success_600','--color-success-600','color','#16a34a','#16a34a','Success - Dark',NULL,NULL,NULL),
('colors','color_warning_500','--color-warning-500','color','#f59e0b','#f59e0b','Warning - Main',NULL,NULL,NULL),
('colors','color_warning_600','--color-warning-600','color','#d97706','#d97706','Warning - Dark',NULL,NULL,NULL),
('colors','color_error_500','--color-error-500','color','#ef4444','#ef4444','Error - Main',NULL,NULL,NULL),
('colors','color_error_600','--color-error-600','color','#dc2626','#dc2626','Error - Dark',NULL,NULL,NULL),
('colors','color_gray_50','--color-gray-50','color','#f8fafc','#f8fafc','Gray - Lightest',NULL,NULL,NULL),
('colors','color_gray_100','--color-gray-100','color','#f1f5f9','#f1f5f9','Gray - Very Light',NULL,NULL,NULL),
('colors','color_gray_200','--color-gray-200','color','#e2e8f0','#e2e8f0','Gray - Light',NULL,NULL,NULL),
('colors','color_gray_300','--color-gray-300','color','#cbd5e1','#cbd5e1','Gray - Light Medium',NULL,NULL,NULL),
('colors','color_gray_400','--color-gray-400','color','#94a3b8','#94a3b8','Gray - Medium Light',NULL,NULL,NULL),
('colors','color_gray_500','--color-gray-500','color','#64748b','#64748b','Gray - Medium',NULL,NULL,NULL),
('colors','color_gray_600','--color-gray-600','color','#475569','#475569','Gray - Medium Dark',NULL,NULL,NULL),
('colors','color_gray_700','--color-gray-700','color','#334155','#334155','Gray - Dark',NULL,NULL,NULL),
('colors','color_gray_800','--color-gray-800','color','#1e293b','#1e293b','Gray - Very Dark',NULL,NULL,NULL),
('colors','color_gray_900','--color-gray-900','color','#0f172a','#0f172a','Gray - Darkest',NULL,NULL,NULL),
('colors','color_background','--color-background','color','#ffffff','#ffffff','Main Background',NULL,NULL,NULL),
('colors','color_surface','--color-surface','color','#f8fafc','#f8fafc','Surface Background',NULL,NULL,NULL),
('colors','color_card','--color-card','color','#ffffff','#ffffff','Card Background',NULL,NULL,NULL),
('colors','color_text_primary','--color-text-primary','color','#1e293b','#1e293b','Primary text color',NULL,NULL,NULL),
('colors','color_border_default','--color-border-default','color','#e2e8f0','#e2e8f0','Default border color',NULL,NULL,NULL),
('typography','font_size_xs','--font-size-xs','size','0.75','0.75','Extra Small Text',0.5,2.0,'rem'),
('typography','font_size_sm','--font-size-sm','size','0.875','0.875','Small Text',0.5,2.0,'rem'),
('typography','font_size_base','--font-size-base','size','1','1','Base Text',0.5,2.0,'rem'),
('typography','font_size_lg','--font-size-lg','size','1.125','1.125','Large Text',0.5,2.0,'rem'),
('typography','font_size_xl','--font-size-xl','size','1.25','1.25','Extra Large Text',0.5,2.0,'rem'),
('typography','font_size_2xl','--font-size-2xl','size','1.5','1.5','2X Large Text',0.5,3.0,'rem'),
('spacing','space_1','--space-1','size','0.25','0.25','Spacing 4px',0,4.0,'rem'),
('spacing','space_2','--space-2','size','0.5','0.5','Spacing 8px',0,4.0,'rem'),
('spacing','space_3','--space-3','size','0.75','0.75','Spacing 12px',0,4.0,'rem'),
('spacing','space_4','--space-4','size','1','1','Spacing 16px',0,4.0,'rem'),
('spacing','space_6','--space-6','size','1.5','1.5','Spacing 24px',0,4.0,'rem'),
('spacing','space_8','--space-8','size','2','2','Spacing 32px',0,4.0,'rem'),
('borders','radius_sm','--radius-sm','size','0.125','0.125','Small Radius',0,2.0,'rem'),
('borders','radius_base','--radius-base','size','0.25','0.25','Base Radius',0,2.0,'rem'),
('borders','radius_md','--radius-md','size','0.375','0.375','Medium Radius',0,2.0,'rem'),
('borders','radius_lg','--radius-lg','size','0.5','0.5','Large Radius',0,2.0,'rem'),
('borders','radius_xl','--radius-xl','size','0.75','0.75','Extra Large Radius',0,2.0,'rem'),
('components','button_padding_y','--button-padding-y','size','0.5','0.5','Button Vertical Padding',0.125,2.0,'rem'),
('components','button_padding_x','--button-padding-x','size','1','1','Button Horizontal Padding',0.25,4.0,'rem'),
('components','button_border_radius','--button-border-radius','size','0.375','0.375','Button Border Radius',0,2.0,'rem'),
('components','form_input_padding_y','--form-input-padding-y','size','0.5','0.5','Input Vertical Padding',0.125,2.0,'rem'),
('components','form_input_padding_x','--form-input-padding-x','size','0.75','0.75','Input Horizontal Padding',0.25,4.0,'rem'),
('components','card_padding','--card-padding','size','1.5','1.5','Card Padding',0.5,4.0,'rem'),
('components','card_border_radius','--card-border-radius','size','0.5','0.5','Card Border Radius',0,2.0,'rem')
        ");
    }
    
    /**
     * Get all theme settings organized by category
     */
    public function getSettings() {
        $settings = $this->db->select("
            SELECT category, variable_name, css_property, value_type, current_value, 
                   default_value, description, min_value, max_value, unit
            FROM theme_settings 
            WHERE is_active = 1 
            ORDER BY category, variable_name
        ");
        
        $organized = [];
        foreach ($settings as $setting) {
            $category = $setting['category'];
            if (!isset($organized[$category])) {
                $organized[$category] = [];
            }
            $organized[$category][] = $setting;
        }
        
        return $organized;
    }
    
    /**
     * Get settings for a specific category
     */
    public function getSettingsByCategory($category) {
        return $this->db->select("
            SELECT variable_name, css_property, value_type, current_value, 
                   default_value, description, min_value, max_value, unit
            FROM theme_settings 
            WHERE category = ? AND is_active = 1 
            ORDER BY variable_name
        ", [$category]);
    }
    
    /**
     * Update a theme setting
     */
    public function updateSetting($variableName, $value) {
        // Validate the setting exists
        $setting = $this->db->select("
            SELECT value_type, min_value, max_value, unit 
            FROM theme_settings 
            WHERE variable_name = ? AND is_active = 1
        ", [$variableName]);
        
        if (!$setting) {
            throw new Exception("Theme setting '$variableName' not found");
        }
        
        $settingInfo = $setting[0];
        
        // Validate the value
        if (!$this->validateValue($value, $settingInfo)) {
            throw new Exception("Invalid value for setting '$variableName'");
        }
        
        // Update the setting
        $this->db->query("
            UPDATE theme_settings 
            SET current_value = ?, updated_at = CURRENT_TIMESTAMP 
            WHERE variable_name = ?
        ", [$value, $variableName]);
        
        return true;
    }
    
    /**
     * Update multiple settings at once
     */
    public function updateMultipleSettings($settings) {
        $this->db->beginTransaction();
        
        try {
            foreach ($settings as $variableName => $value) {
                $this->updateSetting($variableName, $value);
            }
            
            $this->db->commit();
            
            // Regenerate CSS after successful update
            $this->generateCSS();
            
            return true;
        } catch (Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }
    
    /**
     * Reset a setting to default
     */
    public function resetSetting($variableName) {
        $this->db->query("
            UPDATE theme_settings 
            SET current_value = default_value, updated_at = CURRENT_TIMESTAMP 
            WHERE variable_name = ?
        ", [$variableName]);
        
        return true;
    }
    
    /**
     * Reset all settings to defaults
     */
    public function resetAllSettings() {
        $this->db->query("
            UPDATE theme_settings 
            SET current_value = default_value, updated_at = CURRENT_TIMESTAMP 
            WHERE is_active = 1
        ");
        
        $this->generateCSS();
        
        return true;
    }
    
    /**
     * Generate CSS file from current settings
     */
    public function generateCSS() {
        $settings = $this->db->select("
            SELECT css_property, current_value, unit, value_type
            FROM theme_settings 
            WHERE is_active = 1 
            ORDER BY category, variable_name
        ");
        
        $css = "/* AUTO-GENERATED THEME CSS - DO NOT EDIT MANUALLY */\n";
        $css .= "/* Generated: " . date('Y-m-d H:i:s') . " */\n\n";
        $css .= ":root {\n";
        
        foreach ($settings as $setting) {
            $value = $setting['current_value'];
            
            // Format the value based on type
            if ($setting['value_type'] === 'size' && $setting['unit']) {
                $value .= $setting['unit'];
            }
            
            $css .= "  {$setting['css_property']}: {$value};\n";
        }
        
        $css .= "}\n";
        
        // Save to file
        $cssFile = __DIR__ . '/../../assets/css/theme-generated.css';
        file_put_contents($cssFile, $css);
        
        return $cssFile;
    }
    
    /**
     * Get generated CSS content
     */
    public function getGeneratedCSS() {
        $cssFile = __DIR__ . '/../../assets/css/theme-generated.css';
        if (file_exists($cssFile)) {
            return file_get_contents($cssFile);
        }
        
        // Generate if doesn't exist
        $this->generateCSS();
        return file_get_contents($cssFile);
    }
    
    /**
     * Export settings as JSON
     */
    public function exportSettings() {
        $settings = $this->getSettings();
        return json_encode($settings, JSON_PRETTY_PRINT);
    }
    
    /**
     * Import settings from JSON
     */
    public function importSettings($json) {
        $data = json_decode($json, true);
        if (!$data) {
            throw new Exception('Invalid JSON format');
        }
        
        $updates = [];
        foreach ($data as $category => $categorySettings) {
            foreach ($categorySettings as $setting) {
                $updates[$setting['variable_name']] = $setting['current_value'];
            }
        }
        
        return $this->updateMultipleSettings($updates);
    }
    
    /**
     * Validate a value against setting constraints
     */
    private function validateValue($value, $settingInfo) {
        switch ($settingInfo['value_type']) {
            case 'color':
                return $this->validateColor($value);
            case 'size':
                return $this->validateSize($value, $settingInfo['min_value'], $settingInfo['max_value']);
            case 'font':
                return is_string($value) && !empty(trim($value));
            default:
                return true;
        }
    }
    
    /**
     * Validate color value
     */
    private function validateColor($value) {
        // Check hex color format
        return preg_match('/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/', $value);
    }
    
    /**
     * Validate size value
     */
    private function validateSize($value, $min, $max) {
        $numValue = floatval($value);
        
        if ($min !== null && $numValue < $min) {
            return false;
        }
        
        if ($max !== null && $numValue > $max) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Get theme statistics
     */
    public function getStats() {
        $total = $this->db->select("SELECT COUNT(*) as count FROM theme_settings WHERE is_active = 1")[0]['count'];
        $categories = $this->db->select("
            SELECT category, COUNT(*) as count 
            FROM theme_settings 
            WHERE is_active = 1 
            GROUP BY category 
            ORDER BY category
        ");
        
        $lastUpdated = $this->db->select("
            SELECT MAX(updated_at) as last_updated 
            FROM theme_settings 
            WHERE is_active = 1
        ")[0]['last_updated'];
        
        return [
            'total_settings' => $total,
            'categories' => $categories,
            'last_updated' => $lastUpdated
        ];
    }
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    header('Content-Type: application/json');
    
    try {
        $controller = new ProfessionalThemeController();
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
            case 'get_settings':
                echo json_encode([
                    'success' => true,
                    'data' => $controller->getSettings(),
                    'stats' => $controller->getStats()
                ]);
                break;
                
            case 'get_category':
                $category = $_POST['category'] ?? '';
                echo json_encode([
                    'success' => true,
                    'data' => $controller->getSettingsByCategory($category)
                ]);
                break;
                
            case 'update_setting':
                $variableName = $_POST['variable_name'] ?? '';
                $value = $_POST['value'] ?? '';
                $controller->updateSetting($variableName, $value);
                echo json_encode(['success' => true, 'message' => 'Setting updated']);
                break;
                
            case 'update_multiple':
                $settings = json_decode($_POST['settings'], true);
                $controller->updateMultipleSettings($settings);
                echo json_encode(['success' => true, 'message' => 'Settings updated']);
                break;
                
            case 'reset_setting':
                $variableName = $_POST['variable_name'] ?? '';
                $controller->resetSetting($variableName);
                echo json_encode(['success' => true, 'message' => 'Setting reset']);
                break;
                
            case 'reset_all':
                $controller->resetAllSettings();
                echo json_encode(['success' => true, 'message' => 'All settings reset']);
                break;
                
            case 'generate_css':
                $cssFile = $controller->generateCSS();
                echo json_encode(['success' => true, 'message' => 'CSS generated', 'file' => $cssFile]);
                break;
                
            case 'get_css':
                echo json_encode(['success' => true, 'css' => $controller->getGeneratedCSS()]);
                break;
                
            case 'export':
                echo json_encode(['success' => true, 'data' => $controller->exportSettings()]);
                break;
                
            case 'import':
                $data = $_POST['data'] ?? '';
                $controller->importSettings($data);
                echo json_encode(['success' => true, 'message' => 'Settings imported']);
                break;
                
            default:
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
        }
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    
    exit;
}

// Load current settings for display
try {
    $controller = new ProfessionalThemeController();
    $themeSettings = $controller->getSettings();
    $themeStats = $controller->getStats();
} catch (Exception $e) {
    $themeSettings = [];
    $themeStats = [];
    $error = $e->getMessage();
}
?>
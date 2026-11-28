<?php
// Theme Settings Controller
// Handles saving/loading theme settings and generating dynamic CSS

// Load core classes
require_once __DIR__ . '/../../core/Database.php';
require_once __DIR__ . '/../../core/Auth.php';

class ThemeSettingsController {
    private $db;
    private $auth;
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->auth = new Auth($this->db);
        
        // For AJAX requests, check session differently
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            // In AJAX context, check session directly
            if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'system_administrator') {
                throw new Exception('Access denied. Theme management requires admin privileges.');
            }
        } else {
            // Check admin permission normally
            if (!$this->auth->isAuthenticated() || !$this->auth->hasPermission('theme.manage')) {
                throw new Exception('Access denied. Theme management requires admin privileges.');
            }
        }
    }
    
    /**
     * Get all theme settings
     */
    public function getSettings() {
        $settings = $this->db->select("SELECT setting_key, setting_value, setting_type FROM theme_settings ORDER BY setting_key");
        
        $organized = [];
        foreach ($settings as $setting) {
            $organized[$setting['setting_key']] = [
                'value' => $setting['setting_value'],
                'type' => $setting['setting_type']
            ];
        }
        
        return $organized;
    }
    
    /**
     * Save theme settings
     */
    public function saveSettings($settings) {
        try {
            $this->db->beginTransaction();
            
            foreach ($settings as $key => $data) {
                $this->db->query("
                    INSERT INTO theme_settings (setting_key, setting_value, setting_type) 
                    VALUES (?, ?, ?)
                    ON DUPLICATE KEY UPDATE 
                    setting_value = VALUES(setting_value),
                    updated_at = CURRENT_TIMESTAMP
                ", [$key, $data['value'], $data['type']]);
            }
            
            $this->db->commit();
            
            // Regenerate CSS file
            $this->generateCSS();
            
            return ['success' => true, 'message' => 'Theme settings saved successfully'];
            
        } catch (Exception $e) {
            $this->db->rollback();
            throw new Exception('Failed to save settings: ' . $e->getMessage());
        }
    }
    
    /**
     * Generate dynamic CSS file from settings
     */
    public function generateCSS() {
        $settings = $this->getSettings();
        
        $css = "/* AUTO-GENERATED THEME CSS - DO NOT EDIT MANUALLY */\n";
        $css .= "/* Generated: " . date('Y-m-d H:i:s') . " */\n\n";
        
        // CSS Variables
        $css .= ":root {\n";
        foreach ($settings as $key => $data) {
            $cssVar = '--' . str_replace('_', '-', $key);
            $css .= "  {$cssVar}: {$data['value']};\n";
        }
        $css .= "}\n\n";
        
        // Button Classes
        $css .= $this->generateButtonCSS($settings);
        $css .= $this->generateFormCSS($settings);
        $css .= $this->generateTableCSS($settings);
        
        // Save to file
        $cssFile = __DIR__ . '/../../assets/css/theme-generated.css';
        file_put_contents($cssFile, $css);
        
        return $cssFile;
    }
    
    /**
     * Generate button-specific CSS
     */
    private function generateButtonCSS($settings) {
        $css = "/* BUTTONS */\n";
        
        // Primary buttons
        $primaryBg = $settings['primary_bg']['value'] ?? '#3b82f6';
        $primaryText = $settings['primary_text']['value'] ?? '#ffffff';
        $primaryHover = $settings['primary_hover']['value'] ?? '#2563eb';
        $primaryRadius = $settings['primary_radius']['value'] ?? '6';
        
        $css .= ".btn-primary {\n";
        $css .= "  background-color: {$primaryBg} !important;\n";
        $css .= "  color: {$primaryText} !important;\n";
        $css .= "  border-color: {$primaryBg} !important;\n";
        $css .= "  border-radius: {$primaryRadius}px !important;\n";
        $css .= "}\n\n";
        
        $css .= ".btn-primary:hover {\n";
        $css .= "  background-color: {$primaryHover} !important;\n";
        $css .= "  border-color: {$primaryHover} !important;\n";
        $css .= "}\n\n";
        
        // Action buttons
        $actionBg = $settings['action_bg']['value'] ?? '#f8fafc';
        $actionIcon = $settings['action_icon']['value'] ?? '#64748b';
        $actionEditHover = $settings['action_edit_hover']['value'] ?? '#3b82f6';
        $actionDeleteHover = $settings['action_delete_hover']['value'] ?? '#ef4444';
        $actionRadius = $settings['action_radius']['value'] ?? '4';
        
        $css .= ".action-btn {\n";
        $css .= "  background-color: {$actionBg} !important;\n";
        $css .= "  color: {$actionIcon} !important;\n";
        $css .= "  border-radius: {$actionRadius}px !important;\n";
        $css .= "}\n\n";
        
        $css .= ".action-btn i {\n";
        $css .= "  color: {$actionIcon} !important;\n";
        $css .= "}\n\n";
        
        $css .= ".action-btn:hover .bi-pencil,\n";
        $css .= ".action-btn:hover .bi-eye {\n";
        $css .= "  color: {$actionEditHover} !important;\n";
        $css .= "}\n\n";
        
        $css .= ".action-btn:hover .bi-trash {\n";
        $css .= "  color: {$actionDeleteHover} !important;\n";
        $css .= "}\n\n";
        
        // Form buttons
        $successBg = $settings['success_bg']['value'] ?? '#22c55e';
        $secondaryBg = $settings['secondary_bg']['value'] ?? '#6b7280';
        $formGap = $settings['form_gap']['value'] ?? '8';
        
        $css .= ".btn-success {\n";
        $css .= "  background-color: {$successBg} !important;\n";
        $css .= "  border-color: {$successBg} !important;\n";
        $css .= "}\n\n";
        
        $css .= ".btn-secondary {\n";
        $css .= "  background-color: {$secondaryBg} !important;\n";
        $css .= "  border-color: {$secondaryBg} !important;\n";
        $css .= "}\n\n";
        
        $css .= ".form-actions {\n";
        $css .= "  gap: {$formGap}px !important;\n";
        $css .= "}\n\n";
        
        return $css;
    }
    
    /**
     * Generate form-specific CSS
     */
    private function generateFormCSS($settings) {
        $css = "/* FORMS */\n";
        
        $formBorder = $settings['form_border']['value'] ?? '#d1d5db';
        $formFocus = $settings['form_focus']['value'] ?? '#3b82f6';
        $formBg = $settings['form_bg']['value'] ?? '#ffffff';
        
        $css .= ".form-control {\n";
        $css .= "  border-color: {$formBorder} !important;\n";
        $css .= "  background-color: {$formBg} !important;\n";
        $css .= "}\n\n";
        
        $css .= ".form-control:focus {\n";
        $css .= "  border-color: {$formFocus} !important;\n";
        $css .= "  box-shadow: 0 0 0 2px {$formFocus}33 !important;\n";
        $css .= "}\n\n";
        
        return $css;
    }
    
    /**
     * Generate table-specific CSS
     */
    private function generateTableCSS($settings) {
        $css = "/* TABLES */\n";
        
        // Add table-specific styling based on settings
        $css .= ".data-table {\n";
        $css .= "  /* Table styles will be generated from settings */\n";
        $css .= "}\n\n";
        
        return $css;
    }
    
    /**
     * Get default theme settings
     */
    public function getDefaults() {
        return [
            'primary_bg' => ['value' => '#3b82f6', 'type' => 'color'],
            'primary_text' => ['value' => '#ffffff', 'type' => 'color'],
            'primary_hover' => ['value' => '#2563eb', 'type' => 'color'],
            'primary_radius' => ['value' => '6', 'type' => 'size'],
            
            'action_bg' => ['value' => '#f8fafc', 'type' => 'color'],
            'action_icon' => ['value' => '#64748b', 'type' => 'color'],
            'action_edit_hover' => ['value' => '#3b82f6', 'type' => 'color'],
            'action_delete_hover' => ['value' => '#ef4444', 'type' => 'color'],
            'action_radius' => ['value' => '4', 'type' => 'size'],
            
            'success_bg' => ['value' => '#22c55e', 'type' => 'color'],
            'secondary_bg' => ['value' => '#6b7280', 'type' => 'color'],
            'form_gap' => ['value' => '8', 'type' => 'spacing'],
            
            'form_border' => ['value' => '#d1d5db', 'type' => 'color'],
            'form_focus' => ['value' => '#3b82f6', 'type' => 'color'],
            'form_bg' => ['value' => '#ffffff', 'type' => 'color'],
        ];
    }
    
    /**
     * Reset to defaults
     */
    public function resetToDefaults() {
        $defaults = $this->getDefaults();
        return $this->saveSettings($defaults);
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
        $settings = json_decode($json, true);
        if (!$settings) {
            throw new Exception('Invalid JSON format');
        }
        
        return $this->saveSettings($settings);
    }
}

// Handle requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $controller = new ThemeSettingsController();
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
            case 'save':
                $settings = json_decode($_POST['settings'], true);
                $result = $controller->saveSettings($settings);
                break;
                
            case 'get_settings':
                $result = ['success' => true, 'data' => $controller->getSettings()];
                break;
                
            case 'reset':
                $result = $controller->resetToDefaults();
                break;
                
            case 'export':
                $result = ['success' => true, 'data' => $controller->exportSettings()];
                break;
                
            case 'export_css':
                $cssFile = $controller->generateCSS();
                if (file_exists($cssFile)) {
                    header('Content-Type: text/css');
                    echo file_get_contents($cssFile);
                    exit;
                } else {
                    $result = ['success' => false, 'message' => 'CSS file not found'];
                }
                break;
                
            case 'import':
                $result = $controller->importSettings($_POST['data']);
                break;
                
            case 'generate_css':
                $cssFile = $controller->generateCSS();
                $result = ['success' => true, 'message' => 'CSS generated', 'file' => $cssFile];
                break;
                
            default:
                $result = ['success' => false, 'message' => 'Invalid action'];
        }
        
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode($result);
            exit;
        }
        
    } catch (Exception $e) {
        $error = $e->getMessage();
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => $error]);
            exit;
        }
    }
}

// Load current settings for display
try {
    $controller = new ThemeSettingsController();
    $currentSettings = $controller->getSettings();
    if (empty($currentSettings)) {
        $currentSettings = $controller->getDefaults();
    }
} catch (Exception $e) {
    $currentSettings = [];
    $error = $e->getMessage();
}
?>
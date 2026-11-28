<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Theme & Component Settings - First Streamline</title>
    <link rel="stylesheet" href="../../assets/css/index.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .settings-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .settings-header {
            background: white;
            padding: 30px;
            border-radius: 8px;
            margin-bottom: 30px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        .settings-tabs {
            display: flex;
            border-bottom: 1px solid #e2e8f0;
            margin-bottom: 30px;
            background: white;
            border-radius: 8px 8px 0 0;
            overflow: hidden;
        }
        
        .tab-button {
            padding: 15px 25px;
            background: #f8fafc;
            border: none;
            cursor: pointer;
            font-weight: 500;
            color: #64748b;
            transition: all 0.2s;
            border-bottom: 3px solid transparent;
        }
        
        .tab-button.active {
            background: white;
            color: #3b82f6;
            border-bottom-color: #3b82f6;
        }
        
        .tab-content {
            display: none;
            background: white;
            border-radius: 0 0 8px 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        .tab-content.active {
            display: block;
        }
        
        .settings-section {
            padding: 30px;
            border-bottom: 1px solid #f1f5f9;
        }
        
        .settings-section:last-child {
            border-bottom: none;
        }
        
        .section-title {
            font-size: 18px;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .section-description {
            color: #6b7280;
            margin-bottom: 25px;
            font-size: 14px;
        }
        
        .settings-grid {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 40px;
            align-items: start;
        }
        
        .settings-controls {
            display: grid;
            gap: 20px;
        }
        
        .control-group {
            background: #f8fafc;
            padding: 20px;
            border-radius: 6px;
            border: 1px solid #e2e8f0;
        }
        
        .control-label {
            font-weight: 500;
            color: #374151;
            margin-bottom: 8px;
            display: block;
            font-size: 13px;
        }
        
        .control-input {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #d1d5db;
            border-radius: 4px;
            font-size: 14px;
        }
        
        .color-input-group {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        .color-preview {
            width: 30px;
            height: 30px;
            border-radius: 4px;
            border: 1px solid #d1d5db;
            cursor: pointer;
        }
        
        .preview-area {
            background: #fafbfc;
            padding: 30px;
            border-radius: 6px;
            border: 1px solid #e2e8f0;
            min-height: 400px;
        }
        
        .preview-title {
            font-weight: 600;
            color: #374151;
            margin-bottom: 20px;
            font-size: 16px;
        }
        
        .component-demo {
            margin-bottom: 25px;
            padding: 20px;
            background: white;
            border-radius: 4px;
            border: 1px solid #e5e7eb;
        }
        
        .demo-label {
            font-size: 12px;
            font-weight: 500;
            color: #6b7280;
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .demo-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .save-settings {
            position: sticky;
            bottom: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin: 30px auto 0 auto;
            max-width: 1400px;
            padding: 20px 30px;
            background: white;
            border-top: 1px solid #e2e8f0;
            box-shadow: 0 -2px 10px rgba(0,0,0,0.1);
        }
        
        .preset-buttons {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        
        .preset-btn {
            padding: 8px 16px;
            border: 1px solid #d1d5db;
            background: white;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 500;
        }
        
        .preset-btn.active {
            background: #3b82f6;
            color: white;
            border-color: #3b82f6;
        }
        
        .export-section {
            background: #f0fdf4;
            padding: 20px;
            border-radius: 6px;
            border: 1px solid #bbf7d0;
            margin-top: 20px;
        }
        
        .import-section {
            background: #eff6ff;
            padding: 20px;
            border-radius: 6px;
            border: 1px solid #bfdbfe;
            margin-top: 10px;
        }
        
        .status-indicator {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 500;
            text-transform: uppercase;
        }
        
        .status-saved { background: #f0fdf4; color: #16a34a; }
        .status-unsaved { background: #fef2f2; color: #dc2626; }
        .status-applying { background: #fffbeb; color: #d97706; }
    </style>
</head>
<body>
    <div class="settings-container">
        <!-- Header -->
        <div class="settings-header">
            <div style="display: flex; justify-content: space-between; align-items: start;">
                <div>
                    <h1 style="margin: 0; color: #1f2937; font-size: 28px;">
                        <i class="bi bi-palette"></i> Theme & Component Settings
                    </h1>
                    <p style="margin: 10px 0 0 0; color: #6b7280;">
                        Customize the visual appearance of the entire system
                    </p>
                </div>
                <div style="text-align: right;">
                    <div class="status-indicator status-unsaved" id="save-status">
                        UNSAVED CHANGES
                    </div>
                    <div style="margin-top: 10px; font-size: 12px; color: #6b7280;">
                        Last saved: Never
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabs -->
        <div class="settings-tabs">
            <button class="tab-button active" onclick="showTab('buttons')">
                <i class="bi bi-square"></i> Buttons
            </button>
            <button class="tab-button" onclick="showTab('forms')">
                <i class="bi bi-ui-checks"></i> Forms
            </button>
            <button class="tab-button" onclick="showTab('tables')">
                <i class="bi bi-table"></i> Tables
            </button>
            <button class="tab-button" onclick="showTab('colors')">
                <i class="bi bi-palette2"></i> Colors
            </button>
            <button class="tab-button" onclick="showTab('typography')">
                <i class="bi bi-fonts"></i> Typography
            </button>
            <button class="tab-button" onclick="showTab('spacing')">
                <i class="bi bi-distribute-horizontal"></i> Spacing
            </button>
            <button class="tab-button" onclick="showTab('export')">
                <i class="bi bi-download"></i> Export/Import
            </button>
        </div>

        <!-- BUTTONS TAB -->
        <div id="buttons-tab" class="tab-content active">
            
            <!-- Primary Buttons -->
            <div class="settings-section">
                <div class="section-title">
                    Primary Action Buttons
                </div>
                <div class="section-description">
                    Used for main actions like "Add Village", "Add Customer", "New Item"
                </div>
                
                <div class="settings-grid">
                    <div class="settings-controls">
                        <div class="preset-buttons">
                            <button class="preset-btn active" onclick="applyPreset('primary', 'blue')">Blue</button>
                            <button class="preset-btn" onclick="applyPreset('primary', 'green')">Green</button>
                            <button class="preset-btn" onclick="applyPreset('primary', 'purple')">Purple</button>
                            <button class="preset-btn" onclick="applyPreset('primary', 'custom')">Custom</button>
                        </div>
                        
                        <div class="control-group">
                            <label class="control-label">Background Color</label>
                            <div class="color-input-group">
                                <input type="color" id="primary-bg" value="#3b82f6" onchange="updatePrimaryButtons()">
                                <input type="text" class="control-input" id="primary-bg-hex" value="#3b82f6" onchange="updatePrimaryButtons()">
                                <div class="color-preview" id="primary-bg-preview"></div>
                            </div>
                        </div>
                        
                        <div class="control-group">
                            <label class="control-label">Text Color</label>
                            <div class="color-input-group">
                                <input type="color" id="primary-text" value="#ffffff" onchange="updatePrimaryButtons()">
                                <input type="text" class="control-input" id="primary-text-hex" value="#ffffff" onchange="updatePrimaryButtons()">
                            </div>
                        </div>
                        
                        <div class="control-group">
                            <label class="control-label">Hover Color</label>
                            <div class="color-input-group">
                                <input type="color" id="primary-hover" value="#2563eb" onchange="updatePrimaryButtons()">
                                <input type="text" class="control-input" id="primary-hover-hex" value="#2563eb" onchange="updatePrimaryButtons()">
                            </div>
                        </div>
                        
                        <div class="control-group">
                            <label class="control-label">Border Radius (px)</label>
                            <input type="range" class="control-input" id="primary-radius" min="0" max="20" value="6" onchange="updatePrimaryButtons()">
                            <div style="text-align: center; margin-top: 5px; font-size: 12px;" id="primary-radius-value">6px</div>
                        </div>
                        
                        <div class="control-group">
                            <label class="control-label">Padding</label>
                            <select class="control-input" id="primary-padding" onchange="updatePrimaryButtons()">
                                <option value="small">Small (6px 12px)</option>
                                <option value="medium" selected>Medium (8px 16px)</option>
                                <option value="large">Large (12px 24px)</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="preview-area">
                        <div class="preview-title">Live Preview</div>
                        <div class="component-demo">
                            <div class="demo-label">Primary Buttons</div>
                            <div class="demo-buttons">
                                <button class="btn btn-primary preview-primary">
                                    <i class="bi bi-plus"></i> Add Village
                                </button>
                                <button class="btn btn-primary preview-primary">
                                    <i class="bi bi-plus"></i> Add Customer
                                </button>
                                <button class="btn btn-primary preview-primary">
                                    <i class="bi bi-plus"></i> Add Format
                                </button>
                            </div>
                        </div>
                        
                        <div class="component-demo">
                            <div class="demo-label">In Context (Table Header)</div>
                            <div class="card">
                                <div class="table-header">
                                    <h3 style="margin: 0;">Villages List (5 total)</h3>
                                    <button class="btn btn-primary preview-primary">
                                        <i class="bi bi-plus"></i> Add Village
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <div class="component-demo">
                            <div class="demo-label">Generated CSS</div>
                            <textarea readonly class="control-input" rows="6" id="primary-css-output" style="font-family: monospace; font-size: 12px;"></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="settings-section">
                <div class="section-title">
                    Icon Action Buttons
                </div>
                <div class="section-description">
                    Used for edit, view, delete actions in tables and file uploads
                </div>
                
                <div class="settings-grid">
                    <div class="settings-controls">
                        <div class="preset-buttons">
                            <button class="preset-btn active" onclick="applyPreset('action', 'neutral')">Neutral</button>
                            <button class="preset-btn" onclick="applyPreset('action', 'minimal')">Minimal</button>
                            <button class="preset-btn" onclick="applyPreset('action', 'colored')">Colored</button>
                        </div>
                        
                        <div class="control-group">
                            <label class="control-label">Default Background</label>
                            <div class="color-input-group">
                                <input type="color" id="action-bg" value="#f8fafc" onchange="updateActionButtons()">
                                <input type="text" class="control-input" id="action-bg-hex" value="#f8fafc" onchange="updateActionButtons()">
                            </div>
                        </div>
                        
                        <div class="control-group">
                            <label class="control-label">Default Icon Color</label>
                            <div class="color-input-group">
                                <input type="color" id="action-icon" value="#64748b" onchange="updateActionButtons()">
                                <input type="text" class="control-input" id="action-icon-hex" value="#64748b" onchange="updateActionButtons()">
                            </div>
                        </div>
                        
                        <div class="control-group">
                            <label class="control-label">Edit/View Hover Color</label>
                            <div class="color-input-group">
                                <input type="color" id="action-edit-hover" value="#3b82f6" onchange="updateActionButtons()">
                                <input type="text" class="control-input" id="action-edit-hover-hex" value="#3b82f6" onchange="updateActionButtons()">
                            </div>
                        </div>
                        
                        <div class="control-group">
                            <label class="control-label">Delete Hover Color</label>
                            <div class="color-input-group">
                                <input type="color" id="action-delete-hover" value="#ef4444" onchange="updateActionButtons()">
                                <input type="text" class="control-input" id="action-delete-hover-hex" value="#ef4444" onchange="updateActionButtons()">
                            </div>
                        </div>
                        
                        <div class="control-group">
                            <label class="control-label">Border Radius (px)</label>
                            <input type="range" class="control-input" id="action-radius" min="0" max="12" value="4" onchange="updateActionButtons()">
                            <div style="text-align: center; margin-top: 5px; font-size: 12px;" id="action-radius-value">4px</div>
                        </div>
                        
                        <div class="control-group">
                            <label class="control-label">Button Size</label>
                            <select class="control-input" id="action-size" onchange="updateActionButtons()">
                                <option value="small">Small (24px)</option>
                                <option value="medium" selected>Medium (32px)</option>
                                <option value="large">Large (40px)</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="preview-area">
                        <div class="preview-title">Live Preview</div>
                        <div class="component-demo">
                            <div class="demo-label">Action Buttons (Hover to test colors)</div>
                            <div class="demo-buttons">
                                <button class="action-btn preview-action" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button class="action-btn preview-action" title="View">
                                    <i class="bi bi-eye"></i>
                                </button>
                                <button class="action-btn preview-action action-btn-danger" title="Delete">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </div>
                        
                        <div class="component-demo">
                            <div class="demo-label">In Table Context</div>
                            <table class="data-table" style="width: 100%;">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Status</th>
                                        <th style="width: 100px;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>Sample Village</td>
                                        <td><span class="status-badge status-active">Active</span></td>
                                        <td>
                                            <div style="display: flex; gap: 4px;">
                                                <button class="action-btn preview-action" title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <button class="action-btn preview-action action-btn-danger" title="Delete">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="component-demo">
                            <div class="demo-label">File Upload Context</div>
                            <div style="display: flex; align-items: center; gap: 10px; padding: 10px; background: #f9fafb; border-radius: 4px;">
                                <i class="bi bi-file-earmark" style="font-size: 18px; color: #6b7280;"></i>
                                <span style="flex: 1; font-size: 14px;">contract_scan.jpg</span>
                                <button class="action-btn preview-action" title="View">
                                    <i class="bi bi-eye"></i>
                                </button>
                                <button class="action-btn preview-action action-btn-danger" title="Delete">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Form Buttons -->
            <div class="settings-section">
                <div class="section-title">
                    Form Action Buttons
                </div>
                <div class="section-description">
                    Used for Save, Cancel, Update actions in forms
                </div>
                
                <div class="settings-grid">
                    <div class="settings-controls">
                        <div class="control-group">
                            <label class="control-label">Success Color (Save/Update)</label>
                            <div class="color-input-group">
                                <input type="color" id="success-bg" value="#22c55e" onchange="updateFormButtons()">
                                <input type="text" class="control-input" id="success-bg-hex" value="#22c55e" onchange="updateFormButtons()">
                            </div>
                        </div>
                        
                        <div class="control-group">
                            <label class="control-label">Secondary Color (Cancel)</label>
                            <div class="color-input-group">
                                <input type="color" id="secondary-bg" value="#6b7280" onchange="updateFormButtons()">
                                <input type="text" class="control-input" id="secondary-bg-hex" value="#6b7280" onchange="updateFormButtons()">
                            </div>
                        </div>
                        
                        <div class="control-group">
                            <label class="control-label">Button Gap (px)</label>
                            <input type="range" class="control-input" id="form-gap" min="4" max="20" value="8" onchange="updateFormButtons()">
                            <div style="text-align: center; margin-top: 5px; font-size: 12px;" id="form-gap-value">8px</div>
                        </div>
                    </div>
                    
                    <div class="preview-area">
                        <div class="preview-title">Live Preview</div>
                        <div class="component-demo">
                            <div class="demo-label">Form Actions</div>
                            <div class="form-actions preview-form-actions">
                                <button class="btn btn-success preview-success">
                                    <i class="bi bi-check-circle"></i> Save
                                </button>
                                <button class="btn btn-secondary preview-secondary">
                                    <i class="bi bi-x-circle"></i> Cancel
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- FORMS TAB -->
        <div id="forms-tab" class="tab-content">
            <div class="settings-section">
                <div class="section-title">
                    Form Controls
                </div>
                <div class="section-description">
                    Input fields, selects, textareas, and form layouts
                </div>
                
                <div class="settings-grid">
                    <div class="settings-controls">
                        <div class="control-group">
                            <label class="control-label">Border Color</label>
                            <div class="color-input-group">
                                <input type="color" id="form-border" value="#d1d5db" onchange="updateFormControls()">
                                <input type="text" class="control-input" id="form-border-hex" value="#d1d5db" onchange="updateFormControls()">
                            </div>
                        </div>
                        
                        <div class="control-group">
                            <label class="control-label">Focus Color</label>
                            <div class="color-input-group">
                                <input type="color" id="form-focus" value="#3b82f6" onchange="updateFormControls()">
                                <input type="text" class="control-input" id="form-focus-hex" value="#3b82f6" onchange="updateFormControls()">
                            </div>
                        </div>
                        
                        <div class="control-group">
                            <label class="control-label">Background Color</label>
                            <div class="color-input-group">
                                <input type="color" id="form-bg" value="#ffffff" onchange="updateFormControls()">
                                <input type="text" class="control-input" id="form-bg-hex" value="#ffffff" onchange="updateFormControls()">
                            </div>
                        </div>
                    </div>
                    
                    <div class="preview-area">
                        <div class="preview-title">Live Preview</div>
                        <div class="component-demo">
                            <div class="demo-label">Form Controls</div>
                            <div style="display: grid; gap: 15px;">
                                <input type="text" class="form-control preview-form-control" placeholder="Text Input">
                                <select class="form-control preview-form-control">
                                    <option>Select Option</option>
                                    <option>Option 1</option>
                                </select>
                                <textarea class="form-control preview-form-control" placeholder="Textarea" rows="3"></textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- EXPORT TAB -->
        <div id="export-tab" class="tab-content">
            <div class="settings-section">
                <div class="section-title">
                    Export & Import Settings
                </div>
                
                <div class="export-section">
                    <h4 style="margin: 0 0 15px 0; color: #16a34a;">
                        <i class="bi bi-file-earmark-code"></i> Export Current Settings
                    </h4>
                    <p style="margin: 0 0 15px 0; color: #4b5563; font-size: 14px;">
                        Download your current theme settings as a CSS file or JSON configuration
                    </p>
                    <div style="display: flex; gap: 10px;">
                        <button class="btn btn-success" onclick="exportCSS()">
                            <i class="bi bi-filetype-css"></i> Export CSS
                        </button>
                        <button class="btn btn-primary" onclick="exportJSON()">
                            <i class="bi bi-filetype-json"></i> Export JSON
                        </button>
                        <button class="btn btn-secondary" onclick="copyToClipboard()">
                            <i class="bi bi-clipboard"></i> Copy CSS
                        </button>
                    </div>
                </div>
                
                <div class="import-section">
                    <h4 style="margin: 0 0 15px 0; color: #3b82f6;">
                        <i class="bi bi-upload"></i> Import Settings
                    </h4>
                    <p style="margin: 0 0 15px 0; color: #4b5563; font-size: 14px;">
                        Load theme settings from a JSON file or paste CSS/JSON directly
                    </p>
                    <div style="display: flex; gap: 10px; margin-bottom: 15px;">
                        <input type="file" id="import-file" accept=".json,.css" style="display: none;" onchange="importFile()">
                        <button class="btn btn-primary" onclick="document.getElementById('import-file').click()">
                            <i class="bi bi-upload"></i> Import File
                        </button>
                    </div>
                    <textarea class="control-input" rows="6" placeholder="Or paste JSON/CSS here..." id="import-text"></textarea>
                    <div style="margin-top: 10px;">
                        <button class="btn btn-secondary" onclick="importFromText()">
                            <i class="bi bi-check"></i> Apply Imported Settings
                        </button>
                    </div>
                    
                    <script>
                        function importFile() {
                            const file = document.getElementById('import-file').files[0];
                            if (!file) return;
                            
                            const reader = new FileReader();
                            reader.onload = function(e) {
                                const content = e.target.result;
                                document.getElementById('import-text').value = content;
                            };
                            reader.readAsText(file);
                        }

                        function importFromText() {
                            const content = document.getElementById('import-text').value.trim();
                            if (!content) {
                                alert('Please paste JSON settings to import');
                                return;
                            }
                            
                            if (confirm('Import these settings? This will overwrite your current settings.')) {
                                markApplying();
                                
                                fetch('?page=theme-settings', {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/x-www-form-urlencoded',
                                        'X-Requested-With': 'XMLHttpRequest'
                                    },
                                    body: new URLSearchParams({
                                        'action': 'import',
                                        'data': content
                                    })
                                })
                                .then(response => response.json())
                                .then(result => {
                                    if (result.success) {
                                        loadSettings(); // Reload all settings
                                        showSuccessMessage('Settings imported successfully!');
                                    } else {
                                        alert('Failed to import settings: ' + result.message);
                                        markUnsaved();
                                    }
                                })
                                .catch(error => {
                                    console.error('Error importing settings:', error);
                                    alert('Error importing settings');
                                    markUnsaved();
                                });
                            }
                        }
                    </script>
                </div>
            </div>
        </div>

    </div>

    <!-- Save Settings Fixed Button -->
    <div class="save-settings">
        <button class="btn btn-secondary" onclick="resetAllSettings()">
            <i class="bi bi-arrow-clockwise"></i> Reset
        </button>
        <button class="btn btn-success" onclick="saveSettings()">
            <i class="bi bi-floppy"></i> Save Settings
        </button>
        <button class="btn btn-primary" onclick="applyToSystem()">
            <i class="bi bi-gear"></i> Apply to System
        </button>
    </div>

    <script src="theme-settings.js"></script>
    <script>
        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadSettings();
            initializePreviewUpdates();
        });

        function showTab(tabName) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            document.querySelectorAll('.tab-button').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Show selected tab
            document.getElementById(tabName + '-tab').classList.add('active');
            event.target.classList.add('active');
        }

        function updatePrimaryButtons() {
            const bg = document.getElementById('primary-bg').value;
            const text = document.getElementById('primary-text').value;
            const hover = document.getElementById('primary-hover').value;
            const radius = document.getElementById('primary-radius').value;
            
            // Update hex inputs
            document.getElementById('primary-bg-hex').value = bg;
            document.getElementById('primary-text-hex').value = text;
            document.getElementById('primary-hover-hex').value = hover;
            document.getElementById('primary-radius-value').textContent = radius + 'px';
            
            // Update preview
            const style = `
                .preview-primary {
                    background-color: ${bg} !important;
                    color: ${text} !important;
                    border-color: ${bg} !important;
                    border-radius: ${radius}px !important;
                }
                .preview-primary:hover {
                    background-color: ${hover} !important;
                    border-color: ${hover} !important;
                }
            `;
            updateStyleSheet('preview-primary', style);
            
            // Update CSS output
            document.getElementById('primary-css-output').value = 
`.btn-primary {
    background-color: ${bg} !important;
    color: ${text} !important;
    border-color: ${bg} !important;
    border-radius: ${radius}px !important;
}

.btn-primary:hover {
    background-color: ${hover} !important;
    border-color: ${hover} !important;
}`;
            
            markUnsaved();
        }

        function updateActionButtons() {
            const bg = document.getElementById('action-bg').value;
            const icon = document.getElementById('action-icon').value;
            const editHover = document.getElementById('action-edit-hover').value;
            const deleteHover = document.getElementById('action-delete-hover').value;
            const radius = document.getElementById('action-radius').value;
            
            // Update hex inputs
            document.getElementById('action-bg-hex').value = bg;
            document.getElementById('action-icon-hex').value = icon;
            document.getElementById('action-edit-hover-hex').value = editHover;
            document.getElementById('action-delete-hover-hex').value = deleteHover;
            document.getElementById('action-radius-value').textContent = radius + 'px';
            
            const style = `
                .preview-action {
                    background-color: ${bg} !important;
                    color: ${icon} !important;
                    border-radius: ${radius}px !important;
                }
                .preview-action i {
                    color: ${icon} !important;
                }
                .preview-action:hover .bi-pencil,
                .preview-action:hover .bi-eye {
                    color: ${editHover} !important;
                }
                .preview-action.action-btn-danger:hover .bi-trash {
                    color: ${deleteHover} !important;
                }
            `;
            updateStyleSheet('preview-action', style);
            
            markUnsaved();
        }

        function updateFormButtons() {
            const successBg = document.getElementById('success-bg').value;
            const secondaryBg = document.getElementById('secondary-bg').value;
            const gap = document.getElementById('form-gap').value;
            
            document.getElementById('success-bg-hex').value = successBg;
            document.getElementById('secondary-bg-hex').value = secondaryBg;
            document.getElementById('form-gap-value').textContent = gap + 'px';
            
            const style = `
                .preview-success {
                    background-color: ${successBg} !important;
                    border-color: ${successBg} !important;
                }
                .preview-secondary {
                    background-color: ${secondaryBg} !important;
                    border-color: ${secondaryBg} !important;
                }
                .preview-form-actions {
                    gap: ${gap}px !important;
                }
            `;
            updateStyleSheet('preview-form', style);
            
            markUnsaved();
        }

        function updateFormControls() {
            const border = document.getElementById('form-border').value;
            const focus = document.getElementById('form-focus').value;
            const bg = document.getElementById('form-bg').value;
            
            document.getElementById('form-border-hex').value = border;
            document.getElementById('form-focus-hex').value = focus;
            document.getElementById('form-bg-hex').value = bg;
            
            const style = `
                .preview-form-control {
                    border-color: ${border} !important;
                    background-color: ${bg} !important;
                }
                .preview-form-control:focus {
                    border-color: ${focus} !important;
                    box-shadow: 0 0 0 2px ${focus}33 !important;
                }
            `;
            updateStyleSheet('preview-form-controls', style);
            
            markUnsaved();
        }

        function updateStyleSheet(id, css) {
            let styleSheet = document.getElementById(id);
            if (!styleSheet) {
                styleSheet = document.createElement('style');
                styleSheet.id = id;
                document.head.appendChild(styleSheet);
            }
            styleSheet.textContent = css;
        }

        function markUnsaved() {
            document.getElementById('save-status').className = 'status-indicator status-unsaved';
            document.getElementById('save-status').textContent = 'UNSAVED CHANGES';
        }

        function markSaved() {
            document.getElementById('save-status').className = 'status-indicator status-saved';
            document.getElementById('save-status').textContent = 'SAVED';
        }

        function initializePreviewUpdates() {
            updatePrimaryButtons();
            updateActionButtons();
            updateFormButtons();
            updateFormControls();
        }

        function saveSettings() {
            const settings = getCurrentSettingsForBackend();
            
            markApplying();
            
            fetch('?page=theme-settings', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: new URLSearchParams({
                    'action': 'save',
                    'settings': JSON.stringify(settings)
                })
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    markSaved();
                    console.log('Settings saved successfully!');
                    // Update last saved time
                    updateLastSavedTime();
                } else {
                    alert('Failed to save settings: ' + result.message);
                    markUnsaved();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error saving settings');
                markUnsaved();
            });
        }

        function applyToSystem() {
            markApplying();
            
            // First save the settings, then generate CSS
            saveSettings();
            
            setTimeout(() => {
                fetch('?page=theme-settings', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: new URLSearchParams({
                        'action': 'generate_css'
                    })
                })
                .then(response => response.json())
                .then(result => {
                    if (result.success) {
                        markSaved();
                        console.log('Theme applied to system! CSS regenerated.');
                        // Show success message
                        showSuccessMessage('Theme applied! CSS file updated successfully.');
                    } else {
                        alert('Failed to apply theme: ' + result.message);
                        markUnsaved();
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error applying theme to system');
                    markUnsaved();
                });
            }, 500); // Small delay to ensure settings are saved first
        }

        function showSuccessMessage(message) {
            // Create and show success notification
            const notification = document.createElement('div');
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                background: #10b981;
                color: white;
                padding: 15px 20px;
                border-radius: 6px;
                box-shadow: 0 4px 6px rgba(0,0,0,0.1);
                z-index: 10000;
                font-weight: 500;
            `;
            notification.textContent = message;
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.remove();
            }, 3000);
        }

        function markApplying() {
            document.getElementById('save-status').className = 'status-indicator status-applying';
            document.getElementById('save-status').textContent = 'APPLYING...';
        }

        function exportCSS() {
            fetch('?page=theme-settings', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: new URLSearchParams({
                    'action': 'export_css'
                })
            })
            .then(response => response.text())
            .then(css => {
                const blob = new Blob([css], { type: 'text/css' });
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = `theme-settings-${new Date().toISOString().split('T')[0]}.css`;
                a.click();
                URL.revokeObjectURL(url);
                showSuccessMessage('CSS file exported successfully!');
            })
            .catch(error => {
                console.error('Error exporting CSS:', error);
                alert('Error exporting CSS file');
            });
        }

        function exportJSON() {
            fetch('?page=theme-settings', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: new URLSearchParams({
                    'action': 'export'
                })
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    const blob = new Blob([result.data], { type: 'application/json' });
                    const url = URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = `theme-settings-${new Date().toISOString().split('T')[0]}.json`;
                    a.click();
                    URL.revokeObjectURL(url);
                    showSuccessMessage('Settings exported successfully!');
                } else {
                    alert('Failed to export settings: ' + result.message);
                }
            })
            .catch(error => {
                console.error('Error exporting JSON:', error);
                alert('Error exporting settings');
            });
        }

        function copyToClipboard() {
            fetch('?page=theme-settings', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: new URLSearchParams({
                    'action': 'export_css'
                })
            })
            .then(response => response.text())
            .then(css => {
                navigator.clipboard.writeText(css).then(() => {
                    showSuccessMessage('CSS copied to clipboard!');
                }).catch(err => {
                    console.error('Could not copy text: ', err);
                    // Fallback method
                    const textArea = document.createElement('textarea');
                    textArea.value = css;
                    document.body.appendChild(textArea);
                    textArea.focus();
                    textArea.select();
                    try {
                        document.execCommand('copy');
                        showSuccessMessage('CSS copied to clipboard!');
                    } catch (err) {
                        alert('Could not copy CSS to clipboard');
                    }
                    document.body.removeChild(textArea);
                });
            })
            .catch(error => {
                console.error('Error copying CSS:', error);
                alert('Error copying CSS to clipboard');
            });
        }

        function getCurrentSettings() {
            return {
                primary: {
                    background: document.getElementById('primary-bg').value,
                    text: document.getElementById('primary-text').value,
                    hover: document.getElementById('primary-hover').value,
                    radius: document.getElementById('primary-radius').value
                },
                action: {
                    background: document.getElementById('action-bg').value,
                    icon: document.getElementById('action-icon').value,
                    editHover: document.getElementById('action-edit-hover').value,
                    deleteHover: document.getElementById('action-delete-hover').value,
                    radius: document.getElementById('action-radius').value
                },
                form: {
                    successBg: document.getElementById('success-bg').value,
                    secondaryBg: document.getElementById('secondary-bg').value,
                    gap: document.getElementById('form-gap').value,
                    border: document.getElementById('form-border').value,
                    focus: document.getElementById('form-focus').value,
                    bg: document.getElementById('form-bg').value
                }
            };
        }

        function getCurrentSettingsForBackend() {
            // Format settings in the way the backend expects (flat structure with _key format)
            return {
                'primary_bg': { value: document.getElementById('primary-bg').value, type: 'color' },
                'primary_text': { value: document.getElementById('primary-text').value, type: 'color' },
                'primary_hover': { value: document.getElementById('primary-hover').value, type: 'color' },
                'primary_radius': { value: document.getElementById('primary-radius').value, type: 'size' },
                
                'action_bg': { value: document.getElementById('action-bg').value, type: 'color' },
                'action_icon': { value: document.getElementById('action-icon').value, type: 'color' },
                'action_edit_hover': { value: document.getElementById('action-edit-hover').value, type: 'color' },
                'action_delete_hover': { value: document.getElementById('action-delete-hover').value, type: 'color' },
                'action_radius': { value: document.getElementById('action-radius').value, type: 'size' },
                
                'success_bg': { value: document.getElementById('success-bg').value, type: 'color' },
                'secondary_bg': { value: document.getElementById('secondary-bg').value, type: 'color' },
                'form_gap': { value: document.getElementById('form-gap').value, type: 'spacing' },
                'form_border': { value: document.getElementById('form-border').value, type: 'color' },
                'form_focus': { value: document.getElementById('form-focus').value, type: 'color' },
                'form_bg': { value: document.getElementById('form-bg').value, type: 'color' }
            };
        }

        function updateLastSavedTime() {
            const now = new Date();
            const timeString = now.toLocaleString();
            document.querySelector('.settings-header p').innerHTML = `Last saved: ${timeString}`;
        }

        function loadSettings() {
            // Load settings from backend
            fetch('?page=theme-settings', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: new URLSearchParams({
                    'action': 'get_settings'
                })
            })
            .then(response => response.json())
            .then(result => {
                if (result.success && result.data) {
                    applyLoadedSettings(result.data);
                } else {
                    // Use defaults if no settings found
                    console.log('Using default settings');
                }
                initializePreviewUpdates();
            })
            .catch(error => {
                console.error('Error loading settings:', error);
                initializePreviewUpdates();
            });
        }

        function applyLoadedSettings(settings) {
            // Apply settings to form controls
            if (settings.primary_bg) document.getElementById('primary-bg').value = settings.primary_bg.value;
            if (settings.primary_text) document.getElementById('primary-text').value = settings.primary_text.value;
            if (settings.primary_hover) document.getElementById('primary-hover').value = settings.primary_hover.value;
            if (settings.primary_radius) document.getElementById('primary-radius').value = settings.primary_radius.value;
            
            if (settings.action_bg) document.getElementById('action-bg').value = settings.action_bg.value;
            if (settings.action_icon) document.getElementById('action-icon').value = settings.action_icon.value;
            if (settings.action_edit_hover) document.getElementById('action-edit-hover').value = settings.action_edit_hover.value;
            if (settings.action_delete_hover) document.getElementById('action-delete-hover').value = settings.action_delete_hover.value;
            if (settings.action_radius) document.getElementById('action-radius').value = settings.action_radius.value;
            
            if (settings.success_bg) document.getElementById('success-bg').value = settings.success_bg.value;
            if (settings.secondary_bg) document.getElementById('secondary-bg').value = settings.secondary_bg.value;
            if (settings.form_gap) document.getElementById('form-gap').value = settings.form_gap.value;
            if (settings.form_border) document.getElementById('form-border').value = settings.form_border.value;
            if (settings.form_focus) document.getElementById('form-focus').value = settings.form_focus.value;
            if (settings.form_bg) document.getElementById('form-bg').value = settings.form_bg.value;
            
            markSaved();
        }

        function resetAllSettings() {
            if (confirm('Reset all settings to defaults? This will permanently remove your custom settings.')) {
                markApplying();
                
                fetch('?page=theme-settings', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: new URLSearchParams({
                        'action': 'reset'
                    })
                })
                .then(response => response.json())
                .then(result => {
                    if (result.success) {
                        // Reset all form inputs to defaults
                        document.getElementById('primary-bg').value = '#3b82f6';
                        document.getElementById('primary-text').value = '#ffffff';
                        document.getElementById('primary-hover').value = '#2563eb';
                        document.getElementById('primary-radius').value = '6';
                        
                        document.getElementById('action-bg').value = '#f8fafc';
                        document.getElementById('action-icon').value = '#64748b';
                        document.getElementById('action-edit-hover').value = '#3b82f6';
                        document.getElementById('action-delete-hover').value = '#ef4444';
                        document.getElementById('action-radius').value = '4';
                        
                        document.getElementById('success-bg').value = '#22c55e';
                        document.getElementById('secondary-bg').value = '#6b7280';
                        document.getElementById('form-gap').value = '8';
                        
                        document.getElementById('form-border').value = '#d1d5db';
                        document.getElementById('form-focus').value = '#3b82f6';
                        document.getElementById('form-bg').value = '#ffffff';
                        
                        initializePreviewUpdates();
                        markSaved();
                        showSuccessMessage('All settings reset to defaults and saved!');
                    } else {
                        alert('Failed to reset settings: ' + result.message);
                        markUnsaved();
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error resetting settings');
                    markUnsaved();
                });
            }
        }

        function applyPreset(type, preset) {
            // Apply predefined color schemes
            if (type === 'primary') {
                switch(preset) {
                    case 'blue':
                        document.getElementById('primary-bg').value = '#3b82f6';
                        document.getElementById('primary-hover').value = '#2563eb';
                        break;
                    case 'green':
                        document.getElementById('primary-bg').value = '#22c55e';
                        document.getElementById('primary-hover').value = '#16a34a';
                        break;
                    case 'purple':
                        document.getElementById('primary-bg').value = '#8b5cf6';
                        document.getElementById('primary-hover').value = '#7c3aed';
                        break;
                }
                updatePrimaryButtons();
            }
            
            // Update preset button active state
            const presetContainer = event.target.parentNode;
            presetContainer.querySelectorAll('.preset-btn').forEach(btn => btn.classList.remove('active'));
            event.target.classList.add('active');
        }
    </script>
</body>
</html>
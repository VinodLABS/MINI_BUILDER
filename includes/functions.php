<?php
/**
 * Helper Functions
 */

/**
 * Sanitize input data
 */
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

/**
 * Generate URL slug
 */
function generateSlug($text) {
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9-]/', '-', $text);
    $text = preg_replace('/-+/', '-', $text);
    return trim($text, '-');
}

/**
 * Redirect to a URL
 */
function redirect($url) {
    header("Location: " . $url);
    exit;
}

/**
 * Set flash message
 */
function setFlash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

/**
 * Get flash message
 */
function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Display flash message
 */
function displayFlash() {
    $flash = getFlash();
    if ($flash) {
        echo '<div class="alert alert-' . $flash['type'] . '">' . $flash['message'] . '</div>';
    }
}

/**
 * Format date
 */
function formatDate($date, $format = 'M d, Y H:i') {
    return date($format, strtotime($date));
}

/**
 * Get page status badge
 */
function getStatusBadge($status) {
    $class = $status === 'publish' ? 'success' : 'secondary';
    return '<span class="badge bg-' . $class . '">' . ucfirst($status) . '</span>';
}

/**
 * Validate CSRF token
 */
function validateCsrfToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Generate CSRF token
 */
function generateCsrfToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Escape HTML for output
 */
function escape($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Get all pages
 */
function getAllPages($includeDeleted = false) {
    $db = getDb();
    $sql = "SELECT * FROM pages";
    if (!$includeDeleted) {
        $sql .= " WHERE deleted_at IS NULL";
    }
    $sql .= " ORDER BY created_at DESC";
    $stmt = $db->query($sql);
    return $stmt->fetchAll();
}

/**
 * Get page by slug
 */
function getPageBySlug($slug) {
    $db = getDb();
    $stmt = $db->prepare("SELECT * FROM pages WHERE slug = ? AND deleted_at IS NULL");
    $stmt->execute([$slug]);
    return $stmt->fetch();
}

/**
 * Get page by ID
 */
function getPageById($id) {
    $db = getDb();
    $stmt = $db->prepare("SELECT * FROM pages WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

/**
 * Get sections for a page
 */
function getSectionsByPageId($pageId) {
    $db = getDb();
    $stmt = $db->prepare("SELECT * FROM sections WHERE page_id = ? AND deleted_at IS NULL ORDER BY section_order ASC");
    $stmt->execute([$pageId]);
    return $stmt->fetchAll();
}

/**
 * Create a new page
 */
function createPage($data) {
    $db = getDb();
    $stmt = $db->prepare("
        INSERT INTO pages (title, slug, meta_title, meta_description, content, status, template)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $data['title'],
        $data['slug'],
        $data['meta_title'] ?? '',
        $data['meta_description'] ?? '',
        $data['content'] ?? '',
        $data['status'] ?? 'draft',
        $data['template'] ?? 'default'
    ]);
    return $db->lastInsertId();
}

/**
 * Update a page
 */
function updatePage($id, $data) {
    $db = getDb();
    $stmt = $db->prepare("
        UPDATE pages SET
            title = ?,
            slug = ?,
            meta_title = ?,
            meta_description = ?,
            content = ?,
            status = ?,
            template = ?
        WHERE id = ?
    ");
    return $stmt->execute([
        $data['title'],
        $data['slug'],
        $data['meta_title'] ?? '',
        $data['meta_description'] ?? '',
        $data['content'] ?? '',
        $data['status'] ?? 'draft',
        $data['template'] ?? 'default',
        $id
    ]);
}

/**
 * Soft delete a page
 */
function deletePage($id) {
    $db = getDb();
    $stmt = $db->prepare("UPDATE pages SET deleted_at = NOW() WHERE id = ?");
    return $stmt->execute([$id]);
}

/**
 * Create a section
 */
function createSection($data) {
    $db = getDb();
    $stmt = $db->prepare("
        INSERT INTO sections (page_id, section_type, section_order, title, content, settings)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $data['page_id'],
        $data['section_type'],
        $data['section_order'] ?? 0,
        $data['title'] ?? '',
        $data['content'] ?? '',
        $data['settings'] ?? null
    ]);
    return $db->lastInsertId();
}

/**
 * Update a section
 */
function updateSection($id, $data) {
    $db = getDb();
    $stmt = $db->prepare("
        UPDATE sections SET
            section_type = ?,
            section_order = ?,
            title = ?,
            content = ?,
            settings = ?
        WHERE id = ?
    ");
    return $stmt->execute([
        $data['section_type'],
        $data['section_order'] ?? 0,
        $data['title'] ?? '',
        $data['content'] ?? '',
        $data['settings'] ?? null,
        $id
    ]);
}

/**
 * Delete a section (soft delete)
 */
function deleteSection($id) {
    $db = getDb();
    $stmt = $db->prepare("UPDATE sections SET deleted_at = NOW() WHERE id = ?");
    return $stmt->execute([$id]);
}

/**
 * Get section by ID
 */
function getSectionById($id) {
    $db = getDb();
    $stmt = $db->prepare("SELECT * FROM sections WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

/**
 * Get section type label for display
 */
function getSectionTypeLabel($type) {
    $labels = [
        'heading' => 'Heading',
        'paragraph' => 'Paragraph',
        'split-50-50' => '50/50 Split',
        'fullpage' => 'Full Page Editor',
        'hero' => 'Hero Banner',
        'text' => 'Text Block',
        'image' => 'Image',
        'gallery' => 'Gallery',
        'features' => 'Features',
        'testimonials' => 'Testimonials',
        'cta' => 'Call to Action',
        'contact' => 'Contact Form',
        'html' => 'Custom HTML'
    ];
    return $labels[$type] ?? ucfirst($type);
}

/**
 * Get site settings
 */
function getSettings() {
    $db = getDb();
    $stmt = $db->query("SELECT * FROM settings LIMIT 1");
    $settings = $stmt->fetch();
    
    if (!$settings) {
        return [
            'site_name' => SITE_NAME,
            'site_tagline' => '',
            'site_url' => '',
            'admin_email' => '',
            'site_status' => 'live'
        ];
    }
    
    return $settings;
}

/**
 * Update site settings
 */
function updateSettings($data) {
    $db = getDb();
    
    // Check if settings exist
    $stmt = $db->query("SELECT COUNT(*) as count FROM settings");
    $exists = $stmt->fetch()['count'] > 0;
    
    if ($exists) {
        $stmt = $db->prepare("
            UPDATE settings SET
                site_name = ?,
                site_tagline = ?,
                site_url = ?,
                admin_email = ?,
                site_status = ?,
                site_logo = ?
            LIMIT 1
        ");
        return $stmt->execute([
            $data['site_name'],
            $data['site_tagline'] ?? '',
            $data['site_url'] ?? '',
            $data['admin_email'] ?? '',
            $data['site_status'] ?? 'live',
            $data['site_logo'] ?? ''
        ]);
    } else {
        $stmt = $db->prepare("
            INSERT INTO settings (site_name, site_tagline, site_url, admin_email, site_status, site_logo)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        return $stmt->execute([
            $data['site_name'],
            $data['site_tagline'] ?? '',
            $data['site_url'] ?? '',
            $data['admin_email'] ?? '',
            $data['site_status'] ?? 'live',
            $data['site_logo'] ?? ''
        ]);
    }
}

/**
 * Render section preview in admin
 */
function renderSectionPreview($section) {
    $settings = json_decode($section['settings'] ?? '{}', true);
    $content = $section['content'] ?? '';
    $title = $section['title'] ?? '';
    
    switch ($section['section_type']) {
        case 'heading':
            $level = $settings['heading_level'] ?? 'h2';
            $alignment = $settings['alignment'] ?? 'center';
            $subtitle = $settings['subtitle'] ?? '';
            echo '<' . $level . ' style="text-align: ' . $alignment . ';">' . escape($title) . '</' . $level . '>';
            if ($subtitle) {
                echo '<p style="text-align: ' . $alignment . ';">' . escape($subtitle) . '</p>';
            }
            break;
            
        case 'paragraph':
            if ($title) {
                echo '<h4>' . escape($title) . '</h4>';
            }
            echo '<div style="text-align: ' . ($settings['alignment'] ?? 'left') . ';">' . $content . '</div>';
            break;
            
        case 'split-50-50':
            $imagePos = $settings['image_position'] ?? 'left';
            $textColor = $settings['text_color'] ?? '#333333';
            $padding = $settings['padding'] ?? 'medium';
            $paddingMap = ['small' => '20px', 'medium' => '40px', 'large' => '60px'];
            $paddingValue = $paddingMap[$padding] ?? '40px';
            
            echo '<div class="split-preview-admin" style="display: flex; gap: 20px; flex-direction: ' . ($imagePos === 'left' ? 'row' : 'row-reverse') . '; padding: ' . $paddingValue . ';">';
            if (!empty($settings['image_url'])) {
                echo '<div style="flex: 1;"><img src="' . escape($settings['image_url']) . '" alt="' . escape($settings['image_alt'] ?? '') . '" style="max-width: 100%; height: auto;"></div>';
            }
            echo '<div style="flex: 1; color: ' . escape($textColor) . ';">';
            if ($title) echo '<h4>' . escape($title) . '</h4>';
            echo '<div>' . $content . '</div>';
            if (!empty($settings['button_text'])) {
                echo '<a href="' . escape($settings['button_link'] ?? '#') . '" class="btn btn-primary" style="margin-top: 15px; display: inline-block;">' . escape($settings['button_text']) . '</a>';
            }
            echo '</div></div>';
            break;
            
        case 'fullpage':
            if ($title) {
                echo '<h3>' . escape($title) . '</h3>';
            }
            echo '<div class="fullpage-preview">' . $content . '</div>';
            break;
            
        case 'hero':
            echo '<div class="hero-preview" style="background: #f0f0f0; padding: 30px; text-align: center;">';
            echo '<h2>' . escape($title) . '</h2>';
            if (!empty($settings['subtitle'])) {
                echo '<p>' . escape($settings['subtitle']) . '</p>';
            }
            echo '</div>';
            break;
            
        case 'gallery':
            $columns = $settings['columns'] ?? 3;
            $images = $settings['images'] ?? [];
            echo '<div class="gallery-preview" style="display: grid; grid-template-columns: repeat(' . $columns . ', 1fr); gap: 10px;">';
            foreach ($images as $img) {
                if ($img) {
                    echo '<img src="' . escape($img) . '" style="width: 100%; height: 100px; object-fit: cover;">';
                }
            }
            echo '</div>';
            break;
            
        case 'features':
            $icons = $settings['feature_icons'] ?? [];
            $titles = $settings['feature_titles'] ?? [];
            $descs = $settings['feature_descriptions'] ?? [];
            echo '<div class="features-preview" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px;">';
            foreach ($titles as $i => $ftTitle) {
                $icon = $icons[$i] ?? 'fa-star';
                $desc = $descs[$i] ?? '';
                echo '<div style="text-align: center; padding: 15px; border: 1px solid #ddd;">';
                echo '<i class="fas ' . escape($icon) . '" style="font-size: 24px; margin-bottom: 10px;"></i>';
                echo '<h5>' . escape($ftTitle) . '</h5>';
                echo '<p>' . escape(substr($desc, 0, 50)) . '</p>';
                echo '</div>';
            }
            echo '</div>';
            break;
            
        case 'cta':
            echo '<div class="cta-preview" style="background: #f8f9fa; padding: 25px; text-align: center;">';
            if ($title) echo '<h3>' . escape($title) . '</h3>';
            echo '<p>' . escape(substr($content, 0, 100)) . '</p>';
            if (!empty($settings['button_text'])) {
                echo '<button class="btn btn-primary">' . escape($settings['button_text']) . '</button>';
            }
            echo '</div>';
            break;
            
        default:
            if ($title) {
                echo '<h4>' . escape($title) . '</h4>';
            }
            echo '<p>' . escape(substr($content, 0, 100)) . '</p>';
    }
}

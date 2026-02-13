<?php
/**
 * Mini Website Builder - Frontend
 */

// Include required files
require_once __DIR__ . '/database/connection.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/module_helpers.php';  // For visible sections support

// Get requested page slug
$slug = isset($_GET['page']) ? sanitize($_GET['page']) : 'home';

// Try to get page by slug
$page = getPageBySlug($slug);

// If page not found, try 'home' as fallback
if (!$page && $slug !== 'home') {
    $page = getPageBySlug('home');
}

// If still no page found, show a default landing page
if (!$page) {
    $page = [
        'title' => SITE_NAME,
        'meta_title' => SITE_NAME,
        'meta_description' => 'Welcome to ' . SITE_NAME,
        'content' => '',
        'status' => 'publish'
    ];
    $sections = [];
} else {
    // Get sections for this page - use visible sections only (respects is_visible flag)
    // Fallback to regular function if position column doesn't exist yet
    $sections = function_exists('getVisibleSectionsByPageId') 
        ? getVisibleSectionsByPageId($page['id']) 
        : getSectionsByPageId($page['id']);
}

// Get all published pages for navigation
$navPages = getAllPages();
$publishedNavPages = array_filter($navPages, function($p) { return $p['status'] === 'publish'; });

// Set SEO meta
$metaTitle = $page['meta_title'] ?: $page['title'];
$metaDescription = $page['meta_description'] ?: '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?php echo escape($metaDescription); ?>">
    <title><?php echo escape($metaTitle); ?></title>
<link rel="stylesheet" href="/mini_builder/assets/css/frontend.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
   
</head>
<body>
    <!-- Header -->
    <header class="site-header">
        <div class="header-inner">
            <div class="site-logo">
                <a href="<?php echo SITE_URL; ?>">
                    <?php 
                    $siteSettings = getSettings();
                    if (!empty($siteSettings['site_logo'])): 
                    ?>
                        <img src="<?php echo escape($siteSettings['site_logo']); ?>" alt="<?php echo escape($siteSettings['site_name'] ?? SITE_NAME); ?>" style="max-height: 40px; max-width: 150px;">
                    <?php 
                    else: 
                    ?>
                        <?php echo escape($siteSettings['site_name'] ?? SITE_NAME); ?>
                    <?php endif; ?>
                </a>
            </div>
            <nav class="main-nav">
                <ul>
                    <li><a href="<?php echo SITE_URL; ?>" <?php echo !$slug || $slug === 'home' ? 'class="active"' : ''; ?>>Home</a></li>
                    <?php foreach ($publishedNavPages as $navPage): ?>
                        <?php if ($navPage['slug'] !== 'home'): ?>
                            <li><a href="<?php echo SITE_URL; ?>/?page=<?php echo urlencode($navPage['slug']); ?>" 
                                   <?php echo $slug === $navPage['slug'] ? 'class="active"' : ''; ?>>
                                <?php echo escape($navPage['title']); ?>
                            </a></li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </ul>
            </nav>
        </div>
    </header>

    <!-- Main Content -->
    <main class="page-content">
        <?php
        // Render sections
        if (!empty($sections)) {
            foreach ($sections as $section) {
                renderSection($section);
            }
        } else {
            // Default home page content if no sections
            if (!$slug || $slug === 'home') {
                echo '<section class="hero-section">';
                echo '<div class="container">';
                echo '<div class="hero-content">';
                echo '<h1>Welcome to ' . escape(SITE_NAME) . '</h1>';
                echo '<p>Build beautiful websites with our mini website builder.</p>';
                echo '<div class="hero-buttons">';
                echo '<a href="admin/login.php" class="btn btn-light">Admin Login</a>';
                echo '<a href="#features" class="btn btn-outline">Learn More</a>';
                echo '</div>';
                echo '</div>';
                echo '</div>';
                echo '</section>';

                echo '<section id="features" class="section section-dark">';
                echo '<div class="container">';
                echo '<div class="section-header">';
                echo '<h2>Features</h2>';
                echo '<p>Everything you need to create amazing websites</p>';
                echo '</div>';
                echo '<div class="features-grid">';
                echo '<div class="feature-card">';
                echo '<div class="feature-icon"><i class="fas fa-file-alt"></i></div>';
                echo '<h3>Page Management</h3>';
                echo '<p>Create and manage multiple pages with ease.</p>';
                echo '</div>';
                echo '<div class="feature-card">';
                echo '<div class="feature-icon"><i class="fas fa-layer-group"></i></div>';
                echo '<h3>Sections</h3>';
                echo '<p>Add various sections like hero, features, testimonials, and more.</p>';
                echo '</div>';
                echo '<div class="feature-card">';
                echo '<div class="feature-icon"><i class="fas fa-mobile-alt"></i></div>';
                echo '<h3>Responsive Design</h3>';
                echo '<p>All pages look great on desktop, tablet, and mobile devices.</p>';
                echo '</div>';
                echo '</div>';
                echo '</div>';
                echo '</section>';
            } else {
                // Generic page content
                echo '<section class="section">';
                echo '<div class="container">';
                echo '<div class="text-block">';
                echo '<h1>' . escape($page['title']) . '</h1>';
                if (!empty($page['content'])) {
                    echo $page['content'];
                } else {
                    echo '<p>This page has no content yet.</p>';
                }
                echo '</div>';
                echo '</div>';
                echo '</section>';
            }
        }

        // Render main content if exists
        if (!empty($page['content'])) {
            echo '<section class="section">';
            echo '<div class="container">';
            echo '<div class="text-block">';
            echo $page['content'];
            echo '</div>';
            echo '</div>';
            echo '</section>';
        }
        ?>
    </main>

    <!-- Footer -->
    <footer class="site-footer">
        <div class="footer-inner">
            <div class="footer-section">
                <h3><?php echo SITE_NAME; ?></h3>
                <p>Build amazing websites with our easy-to-use website builder.</p>
            </div>
            <div class="footer-section">
                <h3>Quick Links</h3>
                <ul class="footer-links">
                    <li><a href="<?php echo SITE_URL; ?>">Home</a></li>
                    <?php foreach ($publishedNavPages as $navPage): ?>
                        <?php if ($navPage['slug'] !== 'home'): ?>
                            <li><a href="<?php echo SITE_URL; ?>/?page=<?php echo urlencode($navPage['slug']); ?>">
                                <?php echo escape($navPage['title']); ?>
                            </a></li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="footer-section">
                <h3>Admin</h3>
                <ul class="footer-links">
                    <li><a href="<?php echo SITE_URL; ?>/admin/login.php">Login</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All rights reserved.</p>
        </div>
    </footer>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js"></script>
</body>
</html>

<?php
/**
 * Render a section based on its type
 */
function renderSection($section) {
    $type = $section['section_type'] ?? 'text';
    $title = $section['title'] ?? '';
    $content = $section['content'] ?? '';
    $settings = json_decode($section['settings'] ?? '{}', true);

    switch ($type) {
        case 'heading':
            renderHeadingSection($title, $settings);
            break;
        case 'paragraph':
            renderParagraphSection($title, $content, $settings);
            break;
        case 'split-50-50':
            renderSplitSection($title, $content, $settings);
            break;
        case 'fullpage':
            renderFullPageSection($title, $content, $settings);
            break;
        case 'hero':
            renderHeroSection($title, $content, $settings);
            break;
        case 'text':
            renderTextBlock($title, $content, $settings);
            break;
        case 'image':
            renderImageSection($title, $content, $settings);
            break;
        case 'gallery':
            renderGallerySection($title, $content, $settings);
            break;
        case 'features':
            renderFeaturesSection($title, $content, $settings);
            break;
        case 'testimonials':
            renderTestimonialsSection($title, $content, $settings);
            break;
        case 'cta':
            renderCTASection($title, $content, $settings);
            break;
        case 'contact':
            renderContactSection($title, $content, $settings);
            break;
        case 'html':
            renderCustomHTML($content, $settings);
            break;
        default:
            renderTextBlock($title, $content, $settings);
    }
}

function getSectionStyle($settings) {
    $bgColor = !empty($settings['background_color']) ? 'background-color: ' . escape($settings['background_color']) . ';' : '';
    $textColor = !empty($settings['text_color']) ? 'color: ' . escape($settings['text_color']) . ';' : '';
    $padding = $settings['padding'] ?? 'medium';
    $paddingMap = ['small' => '20px', 'medium' => '40px', 'large' => '60px'];
    $paddingValue = $paddingMap[$padding] ?? '40px';
    return 'style="' . $bgColor . $textColor . 'padding: ' . $paddingValue . ';"';
}

function renderHeroSection($title, $content, $settings) {
    $bgImage = !empty($settings['background_image']) ? 'background-image: url(' . escape($settings['background_image']) . ');' : '';
    $textColor = !empty($settings['text_color']) ? 'color: ' . escape($settings['text_color']) . ';' : '';
    $padding = $settings['padding'] ?? 'medium';
    $paddingMap = ['small' => '20px', 'medium' => '40px', 'large' => '60px'];
    $paddingValue = $paddingMap[$padding] ?? '40px';
    $heroStyle = $settings['hero_style'] ?? 'centered';
    $style = 'style="' . $bgImage . $textColor . 'padding: ' . $paddingValue . ';"';
    
    echo '<section class="hero-section" ' . $style . '>';
    echo '<div class="container">';
    echo '<div class="hero-content ' . escape($heroStyle) . '">';
    echo '<h1>' . escape($title) . '</h1>';
    if (!empty($settings['subtitle'])) {
        echo '<p class="hero-subtitle">' . escape($settings['subtitle']) . '</p>';
    }
    if (!empty($content)) {
        echo '<p>' . escape($content) . '</p>';
    }
    echo '<div class="hero-buttons">';
    if (!empty($settings['button_text']) && !empty($settings['button_url'])) {
        echo '<a href="' . escape($settings['button_url']) . '" class="btn btn-light">' . escape($settings['button_text']) . '</a>';
    }
    echo '</div>';
    echo '</div>';
    echo '</div>';
    echo '</section>';
}

function renderHeadingSection($title, $settings) {
    $level = $settings['heading_level'] ?? 'h2';
    $alignment = $settings['alignment'] ?? 'center';
    $subtitle = $settings['subtitle'] ?? '';
    $bgColor = !empty($settings['background_color']) ? 'background-color: ' . escape($settings['background_color']) . ';' : '';
    $textColor = !empty($settings['text_color']) ? 'color: ' . escape($settings['text_color']) . ';' : '';
    $padding = $settings['padding'] ?? 'medium';
    $paddingMap = ['small' => '10px', 'medium' => '20px', 'large' => '40px'];
    $paddingValue = $paddingMap[$padding] ?? '20px';
    $style = 'style="' . $bgColor . $textColor . 'padding-top: ' . $paddingValue . '; padding-bottom: ' . $paddingValue . ';"';
    
    echo '<section class="heading-section" ' . $style . '>';
    echo '<div class="container">';
    echo '<' . $level . ' class="section-heading" style="text-align: ' . escape($alignment) . ';">' . escape($title) . '</' . $level . '>';
    if (!empty($subtitle)) {
        echo '<p class="section-subtitle" style="text-align: ' . escape($alignment) . ';">' . escape($subtitle) . '</p>';
    }
    echo '</div>';
    echo '</section>';
}

function renderParagraphSection($title, $content, $settings = []) {
    $maxWidth = $settings['max_width'] ?? 'medium';
    $alignment = $settings['alignment'] ?? 'left';
    $bgColor = !empty($settings['background_color']) ? 'background-color: ' . escape($settings['background_color']) . ';' : '';
    $textColor = !empty($settings['text_color']) ? 'color: ' . escape($settings['text_color']) . ';' : '';
    $padding = $settings['padding'] ?? 'medium';
    $paddingMap = ['small' => '20px', 'medium' => '40px', 'large' => '60px'];
    $paddingValue = $paddingMap[$padding] ?? '40px';
    $style = 'style="' . $bgColor . $textColor . 'padding-top: ' . $paddingValue . '; padding-bottom: ' . $paddingValue . ';"';
    
    echo '<section class="paragraph-section" ' . $style . '>';
    echo '<div class="container container-' . escape($maxWidth) . '">';
    echo '<div class="paragraph-content" style="text-align: ' . escape($alignment) . ';">';

    if (!empty($title)) {
        echo '<h2>' . escape($title) . '</h2>';
    }

    if (!empty($content)) {
        echo '<p>' . nl2br($content) . '</p>';
    }

    echo '</div>';
    echo '</div>';
    echo '</section>';
}

function renderSplitSection($title, $content, $settings = []) {
    $imagePosition = $settings['image_position'] ?? 'left';
    $imageUrl = $settings['image_url'] ?? '';
    $imageAlt = $settings['image_alt'] ?? '';
    $buttonText = $settings['button_text'] ?? '';
    $buttonLink = $settings['button_link'] ?? ($settings['button_url'] ?? '');
    $bgColor = !empty($settings['background_color']) ? 'background-color: ' . escape($settings['background_color']) . ';' : '';
    $textColor = !empty($settings['text_color']) ? 'color: ' . escape($settings['text_color']) . ';' : '';
    $padding = $settings['padding'] ?? 'medium';
    $paddingMap = ['small' => '20px', 'medium' => '40px', 'large' => '60px'];
    $paddingValue = $paddingMap[$padding] ?? '40px';
    $style = 'style="' . $bgColor . $textColor . 'padding-top: ' . $paddingValue . '; padding-bottom: ' . $paddingValue . ';"';
    $contentStyle = 'style="' . $textColor . '"';
    
    echo '<section class="split-section" ' . $style . '>';
    echo '<div class="container">';
    echo '<div class="split-layout split-' . escape($imagePosition) . '">';
    
    // Image side
    echo '<div class="split-image">';
    if (!empty($imageUrl)) {
        echo '<img src="' . escape($imageUrl) . '" alt="' . escape($imageAlt) . '">';
    }
    echo '</div>';
    
    // Text side
    echo '<div class="split-content" ' . $contentStyle . '>';
    echo '<div class="split-text">';
    if (!empty($title)) {
        echo '<h2>' . escape($title) . '</h2>';
    }
    if (!empty($content)) {
        echo '<div>' . $content . '</div>';
    }
    if (!empty($buttonText) && !empty($buttonLink)) {
        echo '<a href="' . escape($buttonLink) . '" class="btn btn-primary">' . escape($buttonText) . '</a>';
    }
    echo '</div>';
    echo '</div>';
    
    echo '</div>';
    echo '</div>';
    echo '</section>';
}

function renderFullPageSection($title, $content, $settings) {
    $bgColor = !empty($settings['background_color']) ? escape($settings['background_color']) : '#ffffff';
    $textColor = !empty($settings['text_color']) ? escape($settings['text_color']) : '#333333';
    $padding = $settings['padding'] ?? 'medium';
    $paddingMap = ['small' => '20px', 'medium' => '40px', 'large' => '60px'];
    $paddingValue = $paddingMap[$padding] ?? '40px';
    
    echo '<section class="fullpage-section" style="background-color: ' . $bgColor . '; color: ' . $textColor . '; padding-top: ' . $paddingValue . '; padding-bottom: ' . $paddingValue . ';">';
    echo '<div class="container container-wide">';
    if (!empty($title)) {
        echo '<h2 class="fullpage-title">' . escape($title) . '</h2>';
    }
    if (!empty($content)) {
        echo '<div class="fullpage-content">';
        echo $content;
        echo '</div>';
    }
    echo '</div>';
    echo '</section>';
}

function renderTextBlock($title, $content, $settings = []) {
    $style = getSectionStyle($settings);
    echo '<section class="section" ' . $style . '>';
    echo '<div class="container">';
    echo '<div class="text-block">';
    if (!empty($title)) {
        echo '<h2>' . escape($title) . '</h2>';
    }
    if (!empty($content)) {
        echo $content;
    }
    echo '</div>';
    echo '</div>';
    echo '</section>';
}

function renderImageSection($title, $content, $settings = []) {
    $style = getSectionStyle($settings);
    echo '<section class="section" ' . $style . '>';
    echo '<div class="container">';
    echo '<figure class="image-section">';
    if (!empty($content)) {
        echo '<img src="' . escape($content) . '" alt="' . escape($title) . '">';
    }
    if (!empty($title)) {
        echo '<figcaption>' . escape($title) . '</figcaption>';
    }
    echo '</figure>';
    echo '</div>';
    echo '</section>';
}

function renderGallerySection($title, $content, $settings = []) {
    $images = array_filter(array_map('trim', explode("\n", $content)));
    $style = getSectionStyle($settings);
    echo '<section class="section" ' . $style . '>';
    echo '<div class="container">';
    if (!empty($title)) {
        echo '<div class="section-header">';
        echo '<h2>' . escape($title) . '</h2>';
        echo '</div>';
    }
    echo '<div class="gallery-grid">';
    foreach ($images as $image) {
        echo '<div class="gallery-item">';
        echo '<img src="' . escape($image) . '" alt="Gallery image">';
        echo '</div>';
    }
    echo '</div>';
    echo '</div>';
    echo '</section>';
}

function renderFeaturesSection($title, $content, $settings = []) {
    $bgColor = !empty($settings['background_color']) ? 'background-color: ' . escape($settings['background_color']) . ';' : '';
    $textColor = !empty($settings['text_color']) ? 'color: ' . escape($settings['text_color']) . ';' : '';
    $padding = $settings['padding'] ?? 'medium';
    $paddingMap = ['small' => '20px', 'medium' => '40px', 'large' => '60px'];
    $paddingValue = $paddingMap[$padding] ?? '40px';
    $style = 'style="' . $bgColor . $textColor . 'padding: ' . $paddingValue . ';"';
    
    // Check if settings contain feature data (JSON format)
    $featureTitles = !empty($settings['feature_titles']) ? $settings['feature_titles'] : [];
    $featureIcons = !empty($settings['feature_icons']) ? $settings['feature_icons'] : [];
    $featureDescriptions = !empty($settings['feature_descriptions']) ? $settings['feature_descriptions'] : [];
    
    echo '<section class="section" ' . $style . '>';
    echo '<div class="container">';
    if (!empty($title)) {
        echo '<div class="section-header">';
        echo '<h2>' . escape($title) . '</h2>';
        echo '</div>';
    }
    echo '<div class="features-grid">';
    
    // Use settings data if available, otherwise parse content
    if (!empty($featureTitles)) {
        foreach ($featureTitles as $index => $ftTitle) {
            $icon = $featureIcons[$index] ?? 'fa-star';
            $desc = $featureDescriptions[$index] ?? '';
            echo '<div class="feature-card">';
            echo '<div class="feature-icon"><i class="fas ' . escape($icon) . '"></i></div>';
            echo '<h3>' . escape($ftTitle) . '</h3>';
            echo '<p>' . escape($desc) . '</p>';
            echo '</div>';
        }
    } else {
        // Fallback to newline-separated content
        $features = array_filter(array_map('trim', explode("\n", $content)));
        foreach ($features as $index => $feature) {
            echo '<div class="feature-card">';
            echo '<div class="feature-icon"><i class="fas fa-star"></i></div>';
            echo '<h3>Feature ' . ($index + 1) . '</h3>';
            echo '<p>' . escape($feature) . '</p>';
            echo '</div>';
        }
    }
    
    echo '</div>';
    echo '</div>';
    echo '</section>';
}

function renderTestimonialsSection($title, $content, $settings = []) {
    $testimonials = array_filter(array_map('trim', explode("\n", $content)));
    $style = getSectionStyle($settings);
    echo '<section class="section section-dark" ' . $style . '>';
    echo '<div class="container">';
    if (!empty($title)) {
        echo '<div class="section-header">';
        echo '<h2>' . escape($title) . '</h2>';
        echo '</div>';
    }
    echo '<div class="testimonials-grid">';
    foreach ($testimonials as $index => $testimonial) {
        echo '<div class="testimonial-card">';
        echo '<div class="testimonial-content">';
        echo '"' . escape($testimonial) . '"';
        echo '</div>';
        echo '<div class="testimonial-author">';
        echo '<div class="author-avatar">' . ($index + 1) . '</div>';
        echo '<div class="author-info">';
        echo '<h4>Customer ' . ($index + 1) . '</h4>';
        echo '<span>Happy Customer</span>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
    }
    echo '</div>';
    echo '</div>';
    echo '</section>';
}

function renderCTASection($title, $content, $settings = []) {
    $buttonText = $settings['button_text'] ?? '';
    $buttonLink = $settings['button_link'] ?? ($settings['button_url'] ?? '');
    $bgColor = !empty($settings['background_color']) ? 'background-color: ' . escape($settings['background_color']) . ';' : '';
    $textColor = !empty($settings['text_color']) ? 'color: ' . escape($settings['text_color']) . ';' : '';
    $padding = $settings['padding'] ?? 'medium';
    $paddingMap = ['small' => '20px', 'medium' => '40px', 'large' => '60px'];
    $paddingValue = $paddingMap[$padding] ?? '40px';
    $style = 'style="' . $bgColor . $textColor . 'padding: ' . $paddingValue . ';"';
    
    echo '<section class="cta-section" ' . $style . '>';
    echo '<div class="container">';
    echo '<div class="cta-content">';
    echo '<h2>' . escape($title) . '</h2>';
    if (!empty($content)) {
        echo '<p>' . escape($content) . '</p>';
    }
    echo '<div class="cta-buttons">';
    if (!empty($buttonText) && !empty($buttonLink)) {
        echo '<a href="' . escape($buttonLink) . '" class="btn btn-light">' . escape($buttonText) . '</a>';
    }
    if (!empty($settings['button_text_2']) && !empty($settings['button_url_2'])) {
        echo '<a href="' . escape($settings['button_url_2']) . '" class="btn btn-outline">' . escape($settings['button_text_2']) . '</a>';
    }
    echo '</div>';
    echo '</div>';
    echo '</div>';
    echo '</section>';
}

function renderContactSection($title, $content, $settings = []) {
    $style = getSectionStyle($settings);
    echo '<section class="section" ' . $style . '>';
    echo '<div class="container">';
    if (!empty($title)) {
        echo '<div class="section-header">';
        echo '<h2>' . escape($title) . '</h2>';
        echo '</div>';
    }
    if (!empty($content)) {
        echo '<p>' . escape($content) . '</p>';
    }
    echo '<form class="contact-form" method="POST">';
    echo '<div class="form-group">';
    echo '<label for="name">Name</label>';
    echo '<input type="text" id="name" name="name" required>';
    echo '</div>';
    echo '<div class="form-group">';
    echo '<label for="email">Email</label>';
    echo '<input type="email" id="email" name="email" required>';
    echo '</div>';
    echo '<div class="form-group">';
    echo '<label for="message">Message</label>';
    echo '<textarea id="message" name="message" rows="5" required></textarea>';
    echo '</div>';
    echo '<button type="submit" class="btn btn-primary">Send Message</button>';
    echo '</form>';
    echo '</div>';
    echo '</section>';
}

function renderCustomHTML($content, $settings = []) {
    $style = getSectionStyle($settings);
    if (!empty($content)) {
        echo '<section class="section" ' . $style . '>';
        echo '<div class="container">';
        echo '<div class="custom-html">';
        echo $content;
        echo '</div>';
        echo '</div>';
        echo '</section>';
    }
}

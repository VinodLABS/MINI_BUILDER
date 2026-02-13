<?php
/**
 * Demo Content Setup Script
 * Run this file to create sample pages and sections for your mini website builder
 */

require_once __DIR__ . '/database/connection.php';
require_once __DIR__ . '/includes/functions.php';

// Clear existing demo content
$db = getDb();

// Delete existing sections
$db->exec("DELETE FROM sections WHERE page_id > 0");

// Delete existing pages (except home if you want to keep it)
$db->exec("DELETE FROM pages WHERE slug NOT IN ('home')");

// Create Home Page
$homeId = createPage([
    'title' => 'Home',
    'slug' => 'home',
    'meta_title' => 'Welcome to Our Website',
    'meta_description' => 'Build beautiful websites with our mini website builder.',
    'content' => '<p>Welcome to our modern website builder platform.</p>',
    'status' => 'publish'
]);

// Home Page Sections
// Hero Section
createSection([
    'page_id' => $homeId,
    'section_type' => 'hero',
    'section_order' => 0,
    'title' => 'Build Your Dream Website',
    'settings' => json_encode([
        'subtitle' => 'Create stunning websites with our easy-to-use builder',
        'background_image' => 'https://images.unsplash.com/photo-1467232004584-a241de8bcf5d?w=1920',
        'alignment' => 'center'
    ])
]);

// Features Section
createSection([
    'page_id' => $homeId,
    'section_type' => 'features',
    'section_order' => 1,
    'title' => 'Why Choose Us',
    'settings' => json_encode([
        'feature_icons' => ['fa-rocket', 'fa-palette', 'fa-mobile-alt'],
        'feature_titles' => ['Fast & Easy', 'Beautiful Designs', 'Fully Responsive'],
        'feature_descriptions' => [
            'Build your site in minutes, not hours',
            'Choose from stunning pre-made templates',
            'Looks great on all devices'
        ]
    ])
]);

// CTA Section
createSection([
    'page_id' => $homeId,
    'section_type' => 'cta',
    'section_order' => 2,
    'title' => 'Ready to Get Started?',
    'content' => 'Join thousands of satisfied customers who have built amazing websites with our platform.',
    'settings' => json_encode([
        'button_text' => 'Create Your Website',
        'button_link' => '#',
        'alignment' => 'center'
    ])
]);

echo "Home page created with sections!\n";

// Create About Page
$aboutId = createPage([
    'title' => 'About Us',
    'slug' => 'about',
    'meta_title' => 'About Us - Our Story',
    'meta_description' => 'Learn about our mission to make website building accessible to everyone.',
    'content' => '',
    'status' => 'publish'
]);

// About Page Sections
createSection([
    'page_id' => $aboutId,
    'section_type' => 'heading',
    'section_order' => 0,
    'title' => 'About Our Company',
    'settings' => json_encode([
        'heading_level' => 'h1',
        'alignment' => 'center',
        'subtitle' => 'We are passionate about helping you succeed online'
    ])
]);

$aboutContent = '<p>Founded in 2024, our mission is to democratize website creation. We believe that everyone deserves a beautiful, professional online presence - regardless of technical skill level.</p><p>Our team of designers and developers work tirelessly to create tools that make website building simple, enjoyable, and accessible to all.</p>';

createSection([
    'page_id' => $aboutId,
    'section_type' => 'paragraph',
    'section_order' => 1,
    'title' => 'Our Mission',
    'content' => $aboutContent,
    'settings' => json_encode([
        'alignment' => 'left'
    ])
]);

$valuesContent = '<ul><li><strong>Simplicity:</strong> We make complex things simple</li><li><strong>Quality:</strong> We never compromise on excellence</li><li><strong>Support:</strong> We are here for you 24/7</li><li><strong>Innovation:</strong> We constantly improve our tools</li></ul>';

createSection([
    'page_id' => $aboutId,
    'section_type' => 'split-50-50',
    'section_order' => 2,
    'title' => 'Our Values',
    'content' => $valuesContent,
    'settings' => json_encode([
        'image_url' => 'https://images.unsplash.com/photo-1522071820081-009f0129c71c?w=800',
        'image_position' => 'left'
    ])
]);

echo "About page created with sections!\n";

// Create Services Page
$servicesId = createPage([
    'title' => 'Our Services',
    'slug' => 'services',
    'meta_title' => 'Services - What We Offer',
    'meta_description' => 'Explore our range of website building and design services.',
    'content' => '',
    'status' => 'publish'
]);

createSection([
    'page_id' => $servicesId,
    'section_type' => 'heading',
    'section_order' => 0,
    'title' => 'Our Services',
    'settings' => json_encode([
        'heading_level' => 'h1',
        'alignment' => 'center',
        'subtitle' => 'Everything you need to succeed online'
    ])
]);

createSection([
    'page_id' => $servicesId,
    'section_type' => 'features',
    'section_order' => 1,
    'title' => 'What We Do',
    'settings' => json_encode([
        'feature_icons' => ['fa-laptop-code', 'fa-shopping-cart', 'fa-search', 'fa-shield-alt'],
        'feature_titles' => ['Web Development', 'E-Commerce', 'SEO Optimization', 'Security'],
        'feature_descriptions' => [
            'Custom websites tailored to your needs',
            'Powerful online stores that sell',
            'Rank higher in search results',
            'Keep your site safe and secure'
        ]
    ])
]);

echo "Services page created with sections!\n";

// Create Contact Page
$contactId = createPage([
    'title' => 'Contact Us',
    'slug' => 'contact',
    'meta_title' => 'Get In Touch',
    'meta_description' => 'Have questions? We would love to hear from you.',
    'content' => '',
    'status' => 'publish'
]);

createSection([
    'page_id' => $contactId,
    'section_type' => 'heading',
    'section_order' => 0,
    'title' => 'Contact Us',
    'settings' => json_encode([
        'heading_level' => 'h1',
        'alignment' => 'center',
        'subtitle' => 'We would love to hear from you. Send us a message!'
    ])
]);

createSection([
    'page_id' => $contactId,
    'section_type' => 'cta',
    'section_order' => 1,
    'title' => 'Get In Touch',
    'content' => 'Have questions about our website builder? Our team is here to help!',
    'settings' => json_encode([
        'button_text' => 'Send us an Email',
        'button_link' => 'mailto:hello@example.com',
        'alignment' => 'center'
    ])
]);

echo "Contact page created with sections!\n";

echo "\n===================================\n";
echo "Demo content setup complete!\n";
echo "===================================\n";
echo "\nPages created:\n";
echo "- Home (http://localhost/mini_builder/)\n";
echo "- About (http://localhost/mini_builder/?page=about)\n";
echo "- Services (http://localhost/mini_builder/?page=services)\n";
echo "- Contact (http://localhost/mini_builder/?page=contact)\n";
echo "\nLogin at: http://localhost/mini_builder/admin/login.php\n";

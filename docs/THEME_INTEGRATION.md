# SaaS Dark Theme - Integration Guide

Transform your admin dashboard into a modern, startup-style dark interface inspired by Stripe and Linear.

## 📦 Files Created

| File | Purpose |
|------|---------|
| `assets/css/saas-dark-theme.css` | Main theme file with all styles |
| `admin/dashboard-saas-demo.php` | Example dashboard with all components |

---

## 🚀 Quick Integration (2 Minutes)

### Option 1: Use the Demo Dashboard

Simply open the demo dashboard in your browser:

```
http://localhost/mini_builder/admin/dashboard-saas-demo.php
```

This shows all components with the new theme applied.

### Option 2: Apply Theme to Existing Pages

Add the theme CSS file to any admin page by including it after the main CSS:

```php
<head>
    <!-- Existing styles -->
    <link rel="stylesheet" href="/mini_builder/assets/css/admin.css">
    
    <!-- NEW: Add SaaS dark theme -->
    <link rel="stylesheet" href="/mini_builder/assets/css/saas-dark-theme.css">
</head>

<body class="saas-dark-theme">
    <!-- Your existing content -->
</body>
```

---

## 🎨 Theme Components

### Buttons

```html
<!-- Primary Gradient Button -->
<button class="btn btn-primary">
    <i class="fas fa-save"></i>
    Save Changes
</button>

<!-- Secondary Button -->
<button class="btn btn-secondary">
    Cancel
</button>

<!-- Ghost Button -->
<button class="btn btn-ghost">
    Learn More
</button>

<!-- Danger Button -->
<button class="btn btn-danger">
    <i class="fas fa-trash"></i>
    Delete
</button>
```

### Cards

```html
<!-- Standard Card -->
<div class="content-card">
    <div class="card-header">
        <h3 class="card-title">Card Title</h3>
    </div>
    <div class="card-body">
        Card content here
    </div>
</div>

<!-- Glass Effect Card -->
<div class="content-card glass">
    <div class="card-body">
        Frosted glass effect
    </div>
</div>

<!-- Gradient Border Glow Card -->
<div class="content-card glow">
    <div class="card-body">
        Glowing border effect
    </div>
</div>
```

### Stats Cards

```html
<div class="stat-card">
    <div class="stat-icon primary">
        <i class="fas fa-users"></i>
    </div>
    <div class="stat-info">
        <h3>1,234</h3>
        <p>Total Users</p>
    </div>
    <span class="stat-trend up"><i class="fas fa-arrow-up"></i> 12%</span>
</div>
```

### Tables

```html
<table class="data-table striped">
    <thead>
        <tr>
            <th>Column 1</th>
            <th>Column 2</th>
            <th>Status</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>Data 1</td>
            <td>Data 2</td>
            <td><span class="status-badge success">Active</span></td>
        </tr>
    </tbody>
</table>
```

### Forms

```html
<div class="form-group">
    <label class="form-label">Email Address</label>
    <input type="email" class="form-input glow" placeholder="Enter email">
</div>

<div class="form-group">
    <label class="form-label">Category</label>
    <select class="form-select glow">
        <option>Option 1</option>
        <option>Option 2</option>
    </select>
</div>

<div class="form-group">
    <label class="form-check">
        <input type="checkbox" class="form-check-input">
        <span class="form-check-label">Enable feature</span>
    </label>
</div>
```

### Toast Notifications

```html
<!-- Add container to page -->
<div class="toast-container" id="toastContainer"></div>

<!-- JavaScript to show toast -->
<script>
function showToast(type, title, message) {
    const container = document.getElementById('toastContainer');
    
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.innerHTML = `
        <div class="toast-icon ${type}">
            <i class="fas fa-check"></i>
        </div>
        <div class="toast-content">
            <div class="toast-title">${title}</div>
            <div class="toast-message">${message}</div>
        </div>
        <button class="toast-close" onclick="this.parentElement.remove()">
            <i class="fas fa-times"></i>
        </button>
    `;
    
    container.appendChild(toast);
    
    // Auto remove after 5 seconds
    setTimeout(() => toast.remove(), 5000);
}

// Usage examples:
showToast('success', 'Success!', 'Changes saved.');
showToast('error', 'Error!', 'Something went wrong.');
showToast('warning', 'Warning', 'Check your input.');
showToast('info', 'Info', 'New update available.');
</script>
```

### Loading Skeletons

```html
<!-- Avatar skeleton -->
<div class="skeleton skeleton-avatar"></div>

<!-- Text skeleton -->
<div class="skeleton skeleton-text"></div>

<!-- Title skeleton -->
<div class="skeleton skeleton-title"></div>

<!-- Button skeleton -->
<div class="skeleton skeleton-button"></div>

<!-- Pulse variant -->
<div class="skeleton skeleton-pulse"></div>
```

---

## 🎭 Animation Classes

```html
<!-- Fade In -->
<div class="fade-in">Content</div>

<!-- Fade Up (recommended for cards) -->
<div class="fade-up">Content</div>

<!-- Fade Down -->
<div class="fade-down">Content</div>

<!-- Scale In -->
<div class="scale-in">Content</div>

<!-- Hover Effects -->
<div class="hover-lift">Lift on hover</div>
<div class="hover-scale">Scale on hover</div>
<div class="hover-glow">Glow on hover</div>
```

---

## 🔧 CSS Variables

Customize the theme by overriding these variables:

```css
:root {
    /* Color Palette */
    --bg-main: #0f172a;
    --bg-secondary: #1e293b;
    --bg-tertiary: #334155;
    
    /* Accent Colors */
    --accent-primary: #7c3aed;
    --accent-secondary: #2563eb;
    --accent-gradient: linear-gradient(135deg, #7c3aed, #2563eb);
    
    /* Text Colors */
    --text-primary: #e5e7eb;
    --text-secondary: #94a3b8;
    
    /* Borders */
    --border-color: rgba(255, 255, 255, 0.08);
    
    /* Shadows */
    --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.4);
    --shadow-glow: 0 0 20px rgba(124, 58, 237, 0.15);
    
    /* Border Radius */
    --radius-md: 10px;
    --radius-lg: 14px;
    
    /* Transitions */
    --transition-fast: 150ms;
    --transition-normal: 250ms;
}
```

---

## 📱 Responsive Behavior

The theme includes responsive styles for:

- **Desktop (> 768px)**: Full sidebar visible
- **Tablet (768px)**: 2-column stats grid
- **Mobile (< 480px)**: Single column layout, collapsible sidebar

Sidebar automatically collapses on mobile with slide-in animation.

---

## 🔄 Updating Existing Admin Pages

### Step 1: Update header.php (Optional - For All Pages)

Modify `admin/includes/header.php` to include the theme CSS:

```php
<!-- Around line 33-34 -->
<link rel="stylesheet" href="/mini_builder/assets/css/admin.css">
<!-- ADD THIS LINE: -->
<link rel="stylesheet" href="/mini_builder/assets/css/saas-dark-theme.css">
```

### Step 2: Add Body Class

In your `<body>` tag, add the theme class:

```php
<body class="saas-dark-theme">
```

### Step 3: Update Sidebar (Optional)

Replace sidebar navigation items with modern hover effects:

```html
<a href="page.php" class="nav-item">
    <i class="fas fa-icon"></i>
    <span>Label</span>
</a>
```

### Step 4: Use New Components

Gradually replace old cards and buttons with new theme components.

---

## 🎯 Sidebar Styling

The sidebar automatically receives modern styling:

- **Background**: Dark matte (#1e293b)
- **Active Item**: Gradient highlight
- **Hover**: Slide animation
- **Logo**: Gradient text effect

---

## 🔒 No Breaking Changes

The theme is designed to be non-disruptive:

1. **CSS classes are prefixed** with `.saas-dark-theme` to avoid conflicts
2. **Existing functionality** remains unchanged
3. **Toggle support** - Can add a theme switcher to toggle between light/dark
4. **Easy rollback** - Simply remove the CSS include to restore original theme

---

## 📦 Full Component Reference

### All Button Variants

| Class | Description |
|-------|-------------|
| `.btn` | Base button |
| `.btn-primary` | Gradient primary |
| `.btn-secondary` | Dark secondary |
| `.btn-ghost` | Transparent ghost |
| `.btn-danger` | Red danger |
| `.btn-sm` | Small size |
| `.btn-lg` | Large size |

### All Card Variants

| Class | Description |
|-------|-------------|
| `.content-card` | Standard card |
| `.content-card.glass` | Frosted glass effect |
| `.content-card.glow` | Gradient border glow |

### All Badge Variants

| Class | Description |
|-------|-------------|
| `.status-badge.success` | Green success |
| `.status-badge.warning` | Yellow warning |
| `.status-badge.danger` | Red danger |
| `.status-badge.info` | Blue info |
| `.status-badge.neutral` | Gray neutral |

### All Toast Variants

| Class | Description |
|-------|-------------|
| `.toast.success` | Success toast |
| `.toast.error` | Error toast |
| `.toast.warning` | Warning toast |
| `.toast.info` | Info toast |

---

## ✨ Animation Durations

| Duration | CSS Variable | Use Case |
|----------|--------------|----------|
| 150ms | `--transition-fast` | Hover states, focus |
| 250ms | `--transition-normal` | Most animations |
| 350ms | `--transition-slow` | Page transitions |
| 500ms | `--transition-spring` | Bouncy animations |

---

## 🐛 Troubleshooting

### Theme not loading

1. Check browser console for 404 errors
2. Verify CSS file path: `/mini_builder/assets/css/saas-dark-theme.css`
3. Clear browser cache

### Styles overlapping

1. Ensure `saas-dark-theme.css` is loaded AFTER `admin.css`
2. Use browser dev tools to inspect element specificity

### Animations not working

1. Ensure animations are inside `.saas-dark-theme` scope
2. Check for JavaScript errors

### Mobile sidebar not working

1. Verify viewport meta tag: `<meta name="viewport" content="width=device-width, initial-scale=1.0">`
2. Check for JavaScript errors

---

## 📈 Performance Tips

1. **Font loading**: Add `font-display: swap` to Font Awesome
2. **CSS minification**: Minify `saas-dark-theme.css` for production
3. **Animations**: Use `will-change` for complex animations
4. **Backdrop filter**: May impact performance on older devices

---

## 🔮 Future Enhancements

Potential additions for later:

- Theme toggle (light/dark switch)
- Compact sidebar mode
- Notification dropdown
- Search modal
- Quick actions toolbar
- Breadcrumb navigation
- Data visualization charts

---

## 📄 License

This theme is provided as-is for use with Mini Builder. No external dependencies required.

---

**Created:** 2024
**Theme:** SaaS Dark - Modern Admin Interface

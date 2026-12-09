<?php
/**
 * Shared <head> partial — CDN links + Tailwind config
 * Include BEFORE closing </head> tag on every public page.
 * Pass $pageTitle before including this file.
 */
$pageTitle = $pageTitle ?? 'PFC – Fresh Food Delivered Fast';
?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle) ?></title>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle) ?></title>
<link rel="icon" type="image/png" href="/favicon.png">
<link rel="apple-touch-icon" href="/favicon.png">

<!-- Plus Jakarta Sans -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<!-- Material Symbols Outlined -->
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200">

<!-- Tailwind CDN -->
<script src="https://cdn.tailwindcss.com"></script>
<script>
  tailwind.config = {
    darkMode: 'class',
    theme: {
      extend: {
        colors: {
          /* Stitch Material Design 3 tokens — exact from Stitch HTML */
          'primary':                  '#b8000b',
          'primary-container':        '#e50914',
          'on-primary':               '#ffffff',
          'on-primary-container':     '#fff7f6',
          'primary-fixed':            '#ffdad5',
          'primary-fixed-dim':        '#ffb4aa',
          'on-primary-fixed':         '#410001',
          'on-primary-fixed-variant': '#930007',
          'secondary':                '#775a00',
          'secondary-container':      '#fec300',
          'on-secondary':             '#ffffff',
          'on-secondary-container':   '#6d5200',
          'secondary-fixed':          '#ffdf99',
          'secondary-fixed-dim':      '#f7be00',
          'on-secondary-fixed':       '#251a00',
          'on-secondary-fixed-variant':'#5a4300',
          'surface':                  '#fcf9f8',
          'surface-dim':              '#dcd9d9',
          'surface-bright':           '#fcf9f8',
          'surface-container-lowest': '#ffffff',
          'surface-container-low':    '#f6f3f2',
          'surface-container':        '#f0edec',
          'surface-container-high':   '#ebe7e7',
          'surface-container-highest':'#e5e2e1',
          'surface-tint':             '#c0000c',
          'surface-variant':          '#e5e2e1',
          'on-surface':               '#1c1b1b',
          'on-surface-variant':       '#5e3f3b',
          'background':               '#fcf9f8',
          'on-background':            '#1c1b1b',
          'outline':                  '#936e69',
          'outline-variant':          '#e9bcb6',
          'inverse-surface':          '#313030',
          'inverse-on-surface':       '#f3f0ef',
          'inverse-primary':          '#ffb4aa',
          'tertiary':                 '#5b5a55',
          'tertiary-container':       '#74726d',
          'on-tertiary':              '#ffffff',
          'on-tertiary-container':    '#fcf8f1',
          'tertiary-fixed':           '#e6e2db',
          'tertiary-fixed-dim':       '#c9c6c0',
          'on-tertiary-fixed':        '#1c1c18',
          'on-tertiary-fixed-variant':'#484742',
          'error':                    '#ba1a1a',
          'error-container':          '#ffdad6',
          'on-error':                 '#ffffff',
          'on-error-container':       '#93000a',

          /* Shorthand aliases for quick use */
          'canvas':     '#FBF7F0',
          'primary-red':'#E50914',
          'gold':       '#FFC400',
        },
        borderRadius: {
          'DEFAULT': '1rem',
          'lg':      '2rem',
          'xl':      '3rem',
          'full':    '9999px',
          'pill':    '9999px',
        },
        spacing: {
          'margin':        '3rem',
          'space-lg':      '1.5rem',
          'space-xs':      '0.25rem',
          'margin-mobile': '1.25rem',
          'space-xl':      '2.5rem',
          'space-md':      '1rem',
          'gutter-mobile': '1rem',
          'space-sm':      '0.5rem',
          'gutter':        '1.5rem',
        },
        fontFamily: {
          sans:          ['Plus Jakarta Sans', 'sans-serif'],
          'body-md':     ['Plus Jakarta Sans'],
          'label-lg':    ['Plus Jakarta Sans'],
          'body-lg':     ['Plus Jakarta Sans'],
          'headline-md': ['Plus Jakarta Sans'],
          'display':     ['Plus Jakarta Sans'],
          'headline-sm': ['Plus Jakarta Sans'],
          'headline-lg': ['Plus Jakarta Sans'],
          'label-md':    ['Plus Jakarta Sans'],
          'label-sm':    ['Plus Jakarta Sans'],
          'body-sm':     ['Plus Jakarta Sans'],
        },
        fontSize: {
          'body-md':          ['15px', { lineHeight: '24px', fontWeight: '400' }],
          'label-lg':         ['14px', { lineHeight: '20px', letterSpacing: '0.01em', fontWeight: '600' }],
          'body-lg':          ['18px', { lineHeight: '28px', fontWeight: '400' }],
          'headline-md':      ['28px', { lineHeight: '36px', letterSpacing: '-0.015em', fontWeight: '700' }],
          'display':          ['56px', { lineHeight: '64px', letterSpacing: '-0.03em', fontWeight: '800' }],
          'display-mobile':   ['36px', { lineHeight: '44px', letterSpacing: '-0.02em', fontWeight: '800' }],
          'body-sm':          ['13px', { lineHeight: '18px', fontWeight: '400' }],
          'label-md':         ['12px', { lineHeight: '16px', letterSpacing: '0.04em', fontWeight: '700' }],
          'label-sm':         ['11px', { lineHeight: '14px', letterSpacing: '0.02em', fontWeight: '600' }],
          'headline-sm':      ['20px', { lineHeight: '28px', letterSpacing: '-0.01em', fontWeight: '600' }],
          'headline-lg':      ['40px', { lineHeight: '48px', letterSpacing: '-0.02em', fontWeight: '700' }],
          'headline-lg-mobile':['28px', { lineHeight: '36px', letterSpacing: '-0.015em', fontWeight: '700' }],
        },
        boxShadow: {
          'card': '0 8px 24px -4px rgba(180,140,90,0.08)',
          'nav':  '0 1px 8px rgba(0,0,0,0.06)',
        },
      }
    }
  }
</script>

<style>
  /* Base reset */
  *, *::before, *::after { box-sizing: border-box; }
  html { scroll-behavior: smooth; overflow-x: hidden; }
  body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #FBF7F0; color: #1C1C1C; overflow-x: hidden; }

  /* Material Symbols sizing utility */
  .material-symbols-outlined {
    font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
    line-height: 1;
    display: inline-flex;
    align-items: center;
  }
  .icon-filled { font-variation-settings: 'FILL' 1, 'wght' 400, 'GRAD' 0, 'opsz' 24; }

  /* Smooth hover transitions */
  a, button { transition: all 0.2s ease; }

  /* Nav active underline */
  .nav-link-active {
    color: #E50914 !important;
    font-weight: 600;
  }
  .nav-link-active::after {
    content: '';
    display: block;
    height: 2px;
    background: #E50914;
    border-radius: 9999px;
    margin-top: 2px;
  }

  /* Scrollbar */
  ::-webkit-scrollbar { width: 6px; }
  ::-webkit-scrollbar-track { background: #f1f1f1; }
  ::-webkit-scrollbar-thumb { background: #ddd; border-radius: 9999px; }
</style>

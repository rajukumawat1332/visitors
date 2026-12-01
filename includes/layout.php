<?php
function icon($n) {
    $i = [
      'camera' => '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>',
      'upload' => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>',
      'trash' => '<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>',
      'check' => '<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>',
      'eyeoff' => '<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>',
    ];
    return isset($i[$n]) ? $i[$n] : '';
}

function page_header($title, $active = '') {
    $links = ['home' => ['index.php', 'Home'], 'upload' => ['upload.php', 'Upload'],
              'slideshow' => ['display.php', 'Slideshow'], 'privacy' => ['privacy.php', 'Privacy'],
              'admin' => ['admin.php', 'Admin']];
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8">'
       . '<meta name="viewport" content="width=device-width,initial-scale=1">'
       . '<title>' . e($title) . ' · ' . e(SITE_NAME) . '</title>'
       . '<link rel="stylesheet" href="assets/style.css"></head><body>';
    echo '<header class="nav"><div class="nav-in"><a class="brand" href="index.php"><span class="logo">' . icon('camera') . '</span>' . e(SITE_NAME) . '</a><nav>';
    foreach ($links as $k => $l) {
        echo '<a href="' . $l[0] . '"' . ($k === $active ? ' class="on"' : '') . '>' . $l[1] . '</a>';
    }
    echo '</nav></div></header>';
    foreach (take_flashes() as $f) {
        echo '<div class="wrap narrow"><div class="msg ' . e($f[0]) . '">' . e($f[1]) . '</div></div>';
    }
}

function page_footer() {
    echo '<footer class="foot">&copy; ' . date('Y') . ' ' . e(SITE_NAME) . ' &middot; Share moments, together.</footer></body></html>';
}

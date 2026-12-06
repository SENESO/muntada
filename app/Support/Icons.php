<?php

namespace App\Support;

/**
 * Line icons drawn on a 24x24 grid.
 *
 * Everything here is plain geometry rendered as inline SVG so the interface
 * never depends on an emoji font being installed on the visitor's machine.
 */
class Icons
{
    public const PATHS = [
        'ban' => '<circle cx="12" cy="12" r="9"/><path d="M5.6 5.6l12.8 12.8"/>',
        'wrench' => '<path d="M14.5 6.2a4.2 4.2 0 015.6 5.4l-2.3-2.2-1.6 1.6-2.2-2.3 1.6-1.6z"/><path d="M13.6 7.1L4.8 15.9a2.2 2.2 0 003.1 3.1l8.8-8.8"/>',
        'sliders' => '<path d="M4 7h10M18 7h2M4 12h4M12 12h8M4 17h12M20 17h0"/><circle cx="16" cy="7" r="2"/><circle cx="10" cy="12" r="2"/><circle cx="18" cy="17" r="2"/>',
        'chart' => '<path d="M4 20h16"/><path d="M7 20v-6M12 20V6M17 20v-9"/>',
        'pin' => '<path d="M9.5 3.5h5l-.8 5.6 3 2.9H7.3l3-2.9z"/><path d="M12 12v8.5"/>',
        'lock' => '<rect x="4.8" y="10.5" width="14.4" height="9.7" rx="2.6"/><path d="M8.6 10.5V8a3.4 3.4 0 016.8 0v2.5"/>',
        'eye' => '<path d="M2.6 12S6.2 6.2 12 6.2 21.4 12 21.4 12 17.8 17.8 12 17.8 2.6 12 2.6 12z"/><circle cx="12" cy="12" r="2.6"/>',
        'eye-off' => '<path d="M2.6 12S6.2 6.2 12 6.2c1.7 0 3.2.5 4.5 1.2M21.4 12s-3.6 5.8-9.4 5.8c-1.7 0-3.2-.5-4.5-1.2"/><path d="M4 4l16 16"/>',
        'pencil' => '<path d="M4 20l4.3-.9L19 8.4a2.3 2.3 0 00-3.3-3.3L5 15.7 4 20z"/>',
        'arrow-right' => '<path d="M4 12h15"/><path d="M13.5 6.5L19.5 12l-6 5.5"/>',
        'merge' => '<circle cx="6.5" cy="6" r="2.2"/><circle cx="6.5" cy="18" r="2.2"/><circle cx="17.5" cy="12" r="2.2"/><path d="M8.7 6h3.3a3.5 3.5 0 013.5 3.5v0M8.7 18h3.3a3.5 3.5 0 003.5-3.5v0"/>',
        'restore' => '<path d="M20 12a8 8 0 11-2.6-5.9"/><path d="M20 4.5V9h-4.5"/>',
        'trash' => '<path d="M4.5 7h15"/><path d="M9.5 7V5.2h5V7"/><path d="M6.8 7l.8 12.1a2 2 0 002 1.9h4.8a2 2 0 002-1.9L17.2 7"/>',
        'check' => '<path d="M4.8 12.6l4.9 4.9L19.6 6.6"/>',
        'close' => '<path d="M6.5 6.5l11 11M17.5 6.5l-11 11"/>',
        'tag' => '<path d="M20.3 13.4l-6.9 6.9a2 2 0 01-2.8 0l-7-7A2 2 0 013 11.9V5.4a2 2 0 012-2h6.5a2 2 0 011.4.6l7.4 7.4a1.4 1.4 0 010 2z"/><circle cx="7.6" cy="7.6" r="1.3"/>',
        'paperclip' => '<path d="M19.6 11.8l-8.3 8.3a4.5 4.5 0 01-6.4-6.4l8.3-8.3a3 3 0 014.3 4.3l-8.3 8.3a1.5 1.5 0 01-2.1-2.1l7.6-7.6"/>',
        'thumbs-up' => '<path d="M7.2 20.6h9.1a2 2 0 002-1.6l1.3-6.7a2 2 0 00-2-2.4h-4.7l.9-4.4a2 2 0 00-2-2.4L7.2 10z"/><path d="M3.2 10v10.6h3.9V10z"/>',
        'flag' => '<path d="M5.4 21V3.6"/><path d="M5.4 4.4h10.8l-1.9 3.9 1.9 3.9H5.4"/>',
        'bookmark' => '<path d="M6.4 3.6h11.2v17l-5.6-4.3-5.6 4.3z"/>',
        'warning' => '<path d="M12 3.8l8.8 15.6H3.2z"/><path d="M12 9.6v4.6"/><circle cx="12" cy="16.9" r="0.6" fill="currentColor" stroke="none"/>',
        'search' => '<circle cx="10.6" cy="10.6" r="6.4"/><path d="M15.4 15.4l5.2 5.2"/>',
        'link' => '<path d="M10 14a4.2 4.2 0 006 0l2.6-2.6a4.2 4.2 0 00-6-6l-1.3 1.3"/><path d="M14 10a4.2 4.2 0 00-6 0l-2.6 2.6a4.2 4.2 0 006 6l1.3-1.3"/>',
        'image' => '<rect x="3.2" y="5" width="17.6" height="14" rx="2.4"/><circle cx="8.6" cy="10" r="1.4"/><path d="M4 17.4l5-4.6 3.9 3.4 3-2.6 4.1 3.8"/>',
        'quote' => '<path d="M9.6 6.4c-2.7 1.2-4.2 3.5-4.2 6.2v5h5.2v-5.2H7.9c0-1.7.8-3.1 2.3-3.9z"/><path d="M19.4 6.4c-2.7 1.2-4.2 3.5-4.2 6.2v5h5.2v-5.2h-2.7c0-1.7.8-3.1 2.3-3.9z"/>',
        'list' => '<path d="M8.6 6.6h11.4M8.6 12h11.4M8.6 17.4h11.4"/><circle cx="4.6" cy="6.6" r="0.9" fill="currentColor" stroke="none"/><circle cx="4.6" cy="12" r="0.9" fill="currentColor" stroke="none"/><circle cx="4.6" cy="17.4" r="0.9" fill="currentColor" stroke="none"/>',
        'bell' => '<path d="M18.2 15.4V10a6.2 6.2 0 10-12.4 0v5.4L4 18.6h16z"/><path d="M9.6 21a2.6 2.6 0 004.8 0"/>',
        'envelope' => '<rect x="3.2" y="5.4" width="17.6" height="13.2" rx="2.4"/><path d="M3.8 7l8.2 5.9L20.2 7"/>',
        'user' => '<circle cx="12" cy="8.2" r="3.7"/><path d="M4.8 20.4a7.2 7.2 0 0114.4 0"/>',
        'sun' => '<circle cx="12" cy="12" r="4.1"/><path d="M12 2.6v2.2M12 19.2v2.2M2.6 12h2.2M19.2 12h2.2M5.4 5.4l1.6 1.6M17 17l1.6 1.6M18.6 5.4L17 7M7 17l-1.6 1.6"/>',
        'moon' => '<path d="M20 14.6A8.6 8.6 0 019.4 4 8.6 8.6 0 1020 14.6z"/>',
        'laptop' => '<rect x="4.2" y="5" width="15.6" height="10.4" rx="1.8"/><path d="M2.4 18.4h19.2"/>',
        'logout' => '<path d="M14.6 4h3.6a1.6 1.6 0 011.6 1.6v12.8a1.6 1.6 0 01-1.6 1.6h-3.6"/><path d="M10.4 8.2L6.2 12l4.2 3.8"/><path d="M6.4 12h9.4"/>',
        'contrast' => '<circle cx="12" cy="12" r="8.4"/><path d="M12 3.6v16.8a8.4 8.4 0 000-16.8z" fill="currentColor" stroke="none"/>',
        'chat' => '<path d="M4.2 5.4h15.6v11.2H9.4l-5.2 4z"/>',
        'star' => '<path d="M12 3.6l2.6 5.5 6 .8-4.4 4.2 1.1 5.9-5.3-3-5.3 3 1.1-5.9L3.4 9.9l6-.8z" fill="currentColor" stroke="none"/>',
        'star-outline' => '<path d="M12 3.6l2.6 5.5 6 .8-4.4 4.2 1.1 5.9-5.3-3-5.3 3 1.1-5.9L3.4 9.9l6-.8z"/>',
        'folder' => '<path d="M3.4 7.6a2 2 0 012-2h3.9l2.1 2.6h7.2a2 2 0 012 2v8.2a2 2 0 01-2 2H5.4a2 2 0 01-2-2z"/>',
        'map-pin' => '<path d="M12 21.2s6.2-5.4 6.2-10.2a6.2 6.2 0 10-12.4 0c0 4.8 6.2 10.2 6.2 10.2z"/><circle cx="12" cy="10.6" r="2.3"/>',
        'globe' => '<circle cx="12" cy="12" r="8.6"/><path d="M3.6 12h16.8"/><path d="M12 3.4c2.4 2.4 3.6 5.4 3.6 8.6s-1.2 6.2-3.6 8.6c-2.4-2.4-3.6-5.4-3.6-8.6S9.6 5.8 12 3.4z"/>',
        'sparkles' => '<path d="M9.4 3.6l1.5 3.9 3.9 1.5-3.9 1.5-1.5 3.9-1.5-3.9L4 9l3.9-1.5z"/><path d="M17 13.4l1 2.6 2.6 1-2.6 1-1 2.6-1-2.6-2.6-1 2.6-1z"/>',
        'trophy' => '<path d="M8.2 3.8h7.6v4.1a3.8 3.8 0 01-7.6 0z"/><path d="M8.2 5.4H5.6a3.1 3.1 0 003 3.6M15.8 5.4h2.6a3.1 3.1 0 01-3 3.6"/><path d="M12 11.9v4.3"/><path d="M8.6 20.4h6.8"/>',
    ];

    public static function render(string $name, string $class = ''): string
    {
        $paths = self::PATHS[$name] ?? self::PATHS['chat'];
        $classes = trim('icon '.$class);

        return '<svg class="'.$classes.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" '
            .'stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" '
            .'aria-hidden="true" focusable="false">'.$paths.'</svg>';
    }
}

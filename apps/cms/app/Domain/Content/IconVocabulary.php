<?php

namespace App\Domain\Content;

/**
 * The icon keys the CMS Icon select offers (ServiceIconItem.icon and the sub-service item icons), with
 * the labels the reference sub-service editors show. The reference lists each page's own icons; the CMS
 * offers the whole vocabulary, in key order as the reference does. Synonym keys (`dash`/`dashboard`,
 * `clip`/`clipboard`, `db`/`database`) stay so stored keys round-trip (contract-gaps T5).
 */
final class IconVocabulary
{
    /** @var array<string, string> */
    public const array ICONS = [
        'access' => 'Accessibility',
        'atom' => 'Atom',
        'bell' => 'Bell',
        'blocks' => 'Blocks',
        'book' => 'Book',
        'bug' => 'Bug',
        'calendar' => 'Calendar',
        'cart' => 'Cart',
        'chart' => 'Chart',
        'clip' => 'Clipboard',
        'clipboard' => 'Clipboard',
        'clock' => 'Clock',
        'code' => 'Code',
        'compass' => 'Compass',
        'cpu' => 'Chip',
        'dash' => 'Dash',
        'dashboard' => 'Dashboard',
        'database' => 'Database',
        'db' => 'Database',
        'devices' => 'Devices',
        'eye' => 'Eye',
        'file' => 'File',
        'fingerprint' => 'Fingerprint',
        'flask' => 'Flask',
        'gauge' => 'Gauge',
        'globe' => 'Globe',
        'grid' => 'Grid',
        'image' => 'Image',
        'inboxcheck' => 'Inboxcheck',
        'key' => 'Key',
        'layers' => 'Layers',
        'layout' => 'Layout',
        'link' => 'Link',
        'list' => 'List',
        'megaphone' => 'Megaphone',
        'message' => 'Message',
        'mouse' => 'Mouse',
        'package' => 'Package',
        'palette' => 'Palette',
        'pen' => 'Pen',
        'pentool' => 'Pen tool',
        'pin' => 'Map pin',
        'plug' => 'Plug',
        'refresh' => 'Refresh',
        'rocket' => 'Rocket',
        'search' => 'Search',
        'share' => 'Share',
        'shield' => 'Shield',
        'sitemap' => 'Sitemap',
        'sliders' => 'Sliders',
        'smartphone' => 'Smartphone',
        'sparkles' => 'Sparkles',
        'split' => 'Split',
        'store' => 'Store',
        'target' => 'Target',
        'truck' => 'Truck',
        'type' => 'Type',
        'users' => 'Users',
        'users2' => 'People',
        'wallet' => 'Wallet',
        'wifioff' => 'Offline',
        'workflow' => 'Workflow',
        'zap' => 'Zap',
    ];

    /**
     * The select options: no icon, then every key.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        return ['' => 'None', ...self::ICONS];
    }
}

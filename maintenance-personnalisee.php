<?php
/**
 * Plugin Name: Mode Maintenance
 * Description: Affiche une page de maintenance personnalisable et programmable. Développé par Luc Lagasquie — Studio We Are
 * Version: 1.0.2
 * Author: Luc Lagasquie — Studio We Are
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 */

namespace MaintenancePersonnalisee;

defined('ABSPATH') || exit;

const OPTION = 'maintenance_personnalisee';
const VERSION = '1.0.2';

function defaults() {
    return [
        'enabled' => 0,
        'start' => '',
        'end' => '',
        'title' => 'Site en maintenance',
        'description' => 'Nous revenons bientôt.',
        'logo' => 0,
        'background' => '#f8f8f5',
        'title_font' => 'system',
        'title_size' => 48,
        'title_color' => '#20241f',
        'description_font' => 'system',
        'description_size' => 19,
        'description_color' => '#4b5148',
        'instagram' => '',
        'email' => '',
        'facebook' => '',
        'linkedin' => '',
        'phone' => '',
    ];
}

function settings() {
    return array_replace(defaults(), (array) get_option(OPTION, []));
}

function fonts() {
    return [
        'system' => ['Système', 'system-ui, -apple-system, "Segoe UI", sans-serif'],
        'arial' => ['Arial', 'Arial, Helvetica, sans-serif'],
        'verdana' => ['Verdana', 'Verdana, Geneva, sans-serif'],
        'georgia' => ['Georgia', 'Georgia, "Times New Roman", serif'],
        'palatino' => ['Palatino', '"Palatino Linotype", Palatino, Georgia, serif'],
        'courier' => ['Courier New', '"Courier New", Courier, monospace'],
    ];
}

function link_labels() {
    return [
        'email' => 'E-mail',
        'phone' => 'Téléphone',
        'instagram' => 'Instagram',
        'facebook' => 'Facebook',
        'linkedin' => 'LinkedIn',
    ];
}

function parse_date($value) {
    if ($value === '') {
        return null;
    }

    if (!preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}$/D', $value)) {
        return false;
    }

    $date = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value, wp_timezone());
    return $date && $date->format('Y-m-d\TH:i') === $value ? $date : false;
}

function is_active($options, $now) {
    if (empty($options['enabled'])) {
        return false;
    }

    $start = parse_date($options['start']);
    $end = parse_date($options['end']);

    return $start !== false && $end !== false
        && (!$start || $now >= $start)
        && (!$end || $now < $end);
}

function show_for_visitors() {
    if (is_user_logged_in() && current_user_can('manage_options')) {
        return;
    }

    $options = settings();
    if (is_active($options, current_datetime())) {
        render_page($options);
    }
}

function preview() {
    if (!current_user_can('manage_options')) {
        wp_die('Accès réservé à l’administration.', '', ['response' => 403]);
    }

    render_page(settings(), true);
}

function render_page($options, $preview = false) {
    if (!defined('DONOTCACHEPAGE')) {
        define('DONOTCACHEPAGE', true);
    }

    status_header($preview ? 200 : 503);
    nocache_headers();
    header('Cache-Control: no-store, private, max-age=0, must-revalidate');
    header('Content-Type: text/html; charset=UTF-8');

    $end = parse_date($options['end']);
    if (!$preview && $end) {
        header('Retry-After: ' . gmdate('D, d M Y H:i:s', $end->getTimestamp()) . ' GMT');
    }

    require __DIR__ . '/page.php';
    exit;
}

add_action('template_redirect', __NAMESPACE__ . '\show_for_visitors', 0);
add_action('admin_post_maintenance_personnalisee_preview', __NAMESPACE__ . '\preview');

if (is_admin()) {
    require __DIR__ . '/admin.php';
}

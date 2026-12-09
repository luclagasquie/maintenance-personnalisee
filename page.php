<?php

namespace MaintenancePersonnalisee;

defined('ABSPATH') || exit;

$fonts = fonts();
$styles = sprintf(
    '--background:%s;--title-color:%s;--description-color:%s;--title-font:%s;--description-font:%s;--title-size:%srem;--description-size:%srem',
    $options['background'],
    $options['title_color'],
    $options['description_color'],
    $fonts[$options['title_font']][1],
    $fonts[$options['description_font']][1],
    $options['title_size'] / 16,
    $options['description_size'] / 16
);

$icons = [
    'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><path d="M17.5 6.5h.01"/>',
    'email' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
    'facebook' => '<path fill="currentColor" stroke="none" d="M14 22v-9h3l.5-3.5H14V7.3c0-1 .3-1.8 1.8-1.8H18V2.3a22 22 0 0 0-2.8-.2c-2.9 0-4.9 1.7-4.9 5v2.4H7V13h3.3v9z"/>',
    'linkedin' => '<path fill="currentColor" stroke="none" d="M4.6 8.5a2 2 0 1 1 0-4 2 2 0 0 1 0 4ZM3 10h3.2v11H3Zm5.7 0h3.1v1.5a3.7 3.7 0 0 1 3.4-1.8c3.5 0 4.2 2.2 4.2 5.2V21h-3.2v-5.4c0-1.3 0-3-1.9-3s-2.3 1.5-2.3 2.9V21H8.7Z"/>',
    'phone' => '<path d="M8 3H5a2 2 0 0 0-2 2c0 8.8 7.2 16 16 16a2 2 0 0 0 2-2v-3l-5-2-2 2a12 12 0 0 1-6-6l2-2Z"/>',
];

$links = [];
foreach (link_labels() as $key => $label) {
    if ($options[$key] === '') {
        continue;
    }

    $protocol = ['email' => 'mailto:', 'phone' => 'tel:'][$key] ?? '';
    $url = esc_url($protocol . $options[$key], ['http', 'https', 'mailto', 'tel']);
    if ($url !== '') {
        $links[$key] = ['url' => $url, 'label' => $label];
    }
}
$title = $options['title'] !== '' ? $options['title'] : get_bloginfo('name');
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?php echo esc_html($title); ?></title>
    <style><?php readfile(__DIR__ . '/assets/page.css'); ?></style>
</head>
<body style="<?php echo esc_attr($styles); ?>">
    <main>
        <?php if ($options['logo']) : ?>
            <?php
            echo wp_get_attachment_image($options['logo'], 'medium', false, [
                'class' => 'logo',
                'alt' => get_post_meta($options['logo'], '_wp_attachment_image_alt', true) ?: get_bloginfo('name'),
                'loading' => 'eager',
            ]);
            ?>
        <?php endif; ?>
        <?php if ($options['title'] !== '') : ?>
            <h1><?php echo esc_html($options['title']); ?></h1>
        <?php endif; ?>
        <?php if ($options['description'] !== '') : ?>
            <p><?php echo esc_html($options['description']); ?></p>
        <?php endif; ?>
        <?php if ($links) : ?>
            <nav aria-label="Réseaux sociaux et contact">
                <?php foreach ($links as $key => $link) : ?>
                    <a href="<?php echo $link['url']; ?>" aria-label="<?php echo esc_attr($link['label']); ?>" title="<?php echo esc_attr($link['label']); ?>">
                        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><?php echo $icons[$key]; ?></svg>
                    </a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
    </main>
</body>
</html>

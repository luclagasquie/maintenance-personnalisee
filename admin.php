<?php

namespace MaintenancePersonnalisee;

defined('ABSPATH') || exit;

add_action('admin_menu', __NAMESPACE__ . '\add_settings_page');
add_action('admin_init', __NAMESPACE__ . '\register_settings');
add_action('admin_enqueue_scripts', __NAMESPACE__ . '\enqueue_settings_assets');

function add_settings_page() {
    add_options_page(
        'Mode Maintenance',
        'Maintenance',
        'manage_options',
        OPTION,
        __NAMESPACE__ . '\settings_page'
    );
}

function register_settings() {
    register_setting(OPTION, OPTION, [
        'type' => 'array',
        'sanitize_callback' => __NAMESPACE__ . '\sanitize_settings',
    ]);
}

function enqueue_settings_assets($hook) {
    if ($hook !== 'settings_page_' . OPTION) {
        return;
    }

    wp_enqueue_media();
    wp_enqueue_script(
        'maintenance-personnalisee-admin',
        plugins_url('assets/admin.js', __FILE__),
        ['media-editor'],
        VERSION,
        true
    );
}

function sanitize_settings($input) {
    $values = array_filter((array) $input, 'is_scalar');
    $clean = defaults();
    $errors = [];

    $clean['enabled'] = empty($values['enabled']) ? 0 : 1;
    $clean['title'] = sanitize_text_field($values['title'] ?? '');
    $clean['description'] = sanitize_textarea_field($values['description'] ?? '');
    $logo = absint($values['logo'] ?? 0);
    $clean['logo'] = $logo && wp_attachment_is_image($logo) ? $logo : 0;

    foreach (['background', 'title_color', 'description_color'] as $key) {
        $color = sanitize_hex_color($values[$key] ?? '');
        if ($color) {
            $clean[$key] = strlen($color) === 4 ? '#' . $color[1] . $color[1] . $color[2] . $color[2] . $color[3] . $color[3] : $color;
        }
    }

    $fonts = fonts();
    foreach (['title' => [12, 144], 'description' => [12, 72]] as $key => $range) {
        $font = $values[$key . '_font'] ?? '';
        if (isset($fonts[$font])) {
            $clean[$key . '_font'] = $font;
        }

        $size = filter_var($values[$key . '_size'] ?? '', FILTER_VALIDATE_INT);
        if ($size !== false) {
            $clean[$key . '_size'] = max($range[0], min($range[1], $size));
        }
    }

    foreach (['start' => 'début', 'end' => 'fin'] as $key => $label) {
        $clean[$key] = trim((string) ($values[$key] ?? ''));
        if (parse_date($clean[$key]) === false) {
            $errors[$key] = sprintf('La date et l’heure de %s sont invalides dans le fuseau horaire du site.', $label);
        }
    }

    if (!$errors && $clean['start'] !== '' && $clean['end'] !== ''
        && parse_date($clean['end']) <= parse_date($clean['start'])) {
        $errors['period'] = 'La fin doit être postérieure au début.';
    }

    foreach (['instagram' => 'Instagram', 'facebook' => 'Facebook', 'linkedin' => 'LinkedIn'] as $key => $label) {
        $value = trim((string) ($values[$key] ?? ''));
        if ($value === '') {
            continue;
        }

        $url = esc_url_raw($value, ['http', 'https']);
        if (!$url || !wp_parse_url($url, PHP_URL_HOST) || !wp_parse_url($url, PHP_URL_SCHEME)) {
            $errors[$key] = sprintf('Saisissez une URL valide pour %s.', $label);
        } else {
            $clean[$key] = $url;
        }
    }

    $email = trim((string) ($values['email'] ?? ''));
    if ($email !== '' && !is_email($email)) {
        $errors['email'] = 'Saisissez une adresse e-mail valide.';
    } else {
        $clean['email'] = $email;
    }

    $phone = trim((string) ($values['phone'] ?? ''));
    if ($phone !== '') {
        $number = preg_replace('/[\s().-]/u', '', preg_replace('/^tel:/i', '', $phone));
        if (!is_string($number) || !preg_match('/^\+?[0-9]{3,15}$/D', $number)) {
            $errors['phone'] = 'Saisissez un numéro de téléphone valide, par exemple +33 1 23 45 67 89.';
        } else {
            $clean['phone'] = $number;
        }
    }

    if ($errors) {
        foreach ($errors as $key => $message) {
            add_settings_error(OPTION, $key, $message);
        }

        return settings();
    }

    return $clean;
}

function input_row($label, $key, $type, $value, $attributes = []) {
    ?>
    <tr>
        <th scope="row"><label for="mp-<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></label></th>
        <td>
            <input id="mp-<?php echo esc_attr($key); ?>" name="<?php echo esc_attr(OPTION . '[' . $key . ']'); ?>"
                type="<?php echo esc_attr($type); ?>" value="<?php echo esc_attr($value); ?>"
                <?php foreach ($attributes as $attribute => $attribute_value) : ?>
                    <?php echo esc_attr($attribute); ?>="<?php echo esc_attr($attribute_value); ?>"
                <?php endforeach; ?>
            >
        </td>
    </tr>
    <?php
}

function typography_fields($key, $options, $max) {
    ?>
    <tr>
        <th scope="row"><label for="mp-<?php echo esc_attr($key); ?>-font">Police</label></th>
        <td>
            <select id="mp-<?php echo esc_attr($key); ?>-font" name="<?php echo esc_attr(OPTION . '[' . $key . '_font]'); ?>">
                <?php foreach (fonts() as $id => $font) : ?>
                    <option value="<?php echo esc_attr($id); ?>" <?php selected($options[$key . '_font'], $id); ?>>
                        <?php echo esc_html($font[0]); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </td>
    </tr>
    <?php
    input_row('Taille de police (px)', $key . '_size', 'number', $options[$key . '_size'], ['min' => 12, 'max' => $max]);
    input_row('Couleur du texte', $key . '_color', 'color', $options[$key . '_color']);
}

function settings_page() {
    if (!current_user_can('manage_options')) {
        return;
    }

    $options = settings();
    $logo = $options['logo'] ? wp_get_attachment_image_url($options['logo'], 'thumbnail') : false;
    $preview_url = add_query_arg('action', 'maintenance_personnalisee_preview', admin_url('admin-post.php'));
    ?>
    <div class="wrap">
        <h1>Mode Maintenance</h1>
        <p>Les administrateurs connectés continuent à voir le site. L’aperçu affiche les réglages enregistrés.</p>
        <a class="button" href="<?php echo esc_url($preview_url); ?>" target="_blank" rel="noopener">Ouvrir l’aperçu</a>

        <form method="post" action="options.php">
            <?php settings_fields(OPTION); ?>

            <h2>Activation</h2>
            <p id="mp-schedule-help">
                Fuseau horaire du site&nbsp;: <?php echo esc_html(wp_timezone_string()); ?>.
                Début vide&nbsp;: activation immédiate. Fin vide&nbsp;: activation sans échéance.
                La case ci-dessous doit être cochée pour appliquer la période.
            </p>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row">Mode maintenance</th>
                    <td>
                        <label>
                            <input name="<?php echo esc_attr(OPTION . '[enabled]'); ?>" type="checkbox" value="1" <?php checked($options['enabled'], 1); ?>>
                            Activer la maintenance
                        </label>
                        <p class="description">
                            <?php
                            if (is_active($options, current_datetime())) {
                                echo 'La maintenance est active pour les visiteurs.';
                            } elseif ($options['enabled']) {
                                echo 'La maintenance est inactive à cette heure.';
                            } else {
                                echo 'La maintenance est désactivée.';
                            }
                            ?>
                        </p>
                    </td>
                </tr>
                <?php
                input_row('Date et heure de début', 'start', 'datetime-local', $options['start'], ['aria-describedby' => 'mp-schedule-help']);
                input_row('Date et heure de fin', 'end', 'datetime-local', $options['end'], ['aria-describedby' => 'mp-schedule-help']);
                ?>
            </table>

            <h2>Logo et fond de page</h2>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row">Logo</th>
                    <td>
                        <p id="mp-logo-preview" <?php echo $logo ? '' : 'hidden'; ?>>
                            <img <?php if ($logo) : ?>src="<?php echo esc_url($logo); ?>"<?php endif; ?> alt="Logo sélectionné" style="max-width: 150px; max-height: 100px;">
                        </p>
                        <input id="mp-logo" type="hidden" name="<?php echo esc_attr(OPTION . '[logo]'); ?>" value="<?php echo esc_attr($options['logo']); ?>">
                        <button id="mp-logo-select" class="button" type="button">Choisir une image</button>
                        <button id="mp-logo-remove" class="button" type="button" <?php echo $logo ? '' : 'hidden'; ?>>Retirer le logo</button>
                    </td>
                </tr>
                <?php input_row('Couleur de fond', 'background', 'color', $options['background']); ?>
            </table>

            <h2>Titre</h2>
            <table class="form-table" role="presentation">
                <?php
                input_row('Titre', 'title', 'text', $options['title'], ['class' => 'regular-text']);
                typography_fields('title', $options, 144);
                ?>
            </table>

            <h2>Description</h2>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="mp-description">Description</label></th>
                    <td><textarea class="large-text" id="mp-description" name="<?php echo esc_attr(OPTION . '[description]'); ?>" rows="4"><?php echo esc_textarea($options['description']); ?></textarea></td>
                </tr>
                <?php typography_fields('description', $options, 72); ?>
            </table>

            <h2>Liens de contact et réseaux sociaux</h2>
            <p>Seuls les liens renseignés apparaissent sur la page, sous forme d’icônes.</p>
            <table class="form-table" role="presentation">
                <?php
                $types = ['email' => 'email', 'phone' => 'tel'];
                foreach (link_labels() as $key => $label) {
                    input_row($label, $key, $types[$key] ?? 'url', $options[$key], ['class' => 'regular-text']);
                }
                ?>
            </table>
            <?php submit_button(); ?>
        </form>
    </div>
    <?php
}

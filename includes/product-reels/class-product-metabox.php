<?php

namespace ReelsWP\Product_Reels;

defined('ABSPATH') || exit;

/**
 * "ReelsWP Reels" metabox on the classic WooCommerce product edit screen.
 */
class Product_Metabox
{
    const NONCE         = 'reelswp_product_reels_box';
    const FIELD         = 'reelswp_product_reels';
    const DISPLAY_FIELD = 'reelswp_product_reels_display';

    public function __construct()
    {
        add_action('add_meta_boxes_product', [$this, 'register']);
        add_action('save_post_product', [$this, 'save']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue']);
    }

    public function register(): void
    {
        add_meta_box(
            'reelswp_product_reels',
            __('ReelsWP Reels', 'ecomm-reels'),
            [$this, 'render'],
            'product',
            'side',
            'default'
        );
    }

    public function enqueue(string $hook): void
    {
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;

        if (!in_array($hook, ['post.php', 'post-new.php'], true) || !$screen || 'product' !== $screen->post_type) {
            return;
        }

        wp_enqueue_style('reelswp-product-reels-box', ECOMMREELS_ASSETS . 'assets/admin/css/product-reels-box.css', [], WP_REELS_VER);
        wp_enqueue_script('reelswp-product-reels-box', ECOMMREELS_ASSETS . 'assets/admin/js/product-reels-box.js', [], WP_REELS_VER, true);
    }

    /**
     * Sort linked reels with chosen custom order first.
     *
     * @param object[] $reels   Linked reels.
     * @param int[]    $ordered Saved order.
     * @return object[]
     */
    protected function sort_reels(array $reels, array $ordered): array
    {
        $position = array_flip($ordered);

        usort(
            $reels,
            static function ($a, $b) use ($position) {
                $pa = isset($position[(int) $a->id]) ? $position[(int) $a->id] : PHP_INT_MAX;
                $pb = isset($position[(int) $b->id]) ? $position[(int) $b->id] : PHP_INT_MAX;
                return $pa <=> $pb;
            }
        );

        return $reels;
    }

    public function render(\WP_Post $post): void
    {
        $reels    = Reel_Lookup::linked_reels((int) $post->ID);
        $override = Reel_Lookup::get_override((int) $post->ID);
        $mode     = Reel_Lookup::MODE_CUSTOM === $override['mode'] ? Reel_Lookup::MODE_CUSTOM : Reel_Lookup::MODE_AUTO;

        wp_nonce_field(self::NONCE, self::NONCE);

        if (empty($reels)) {
            printf(
                '<p class="reelswp-prb__empty">%1$s <a href="%2$s">%3$s</a></p>',
                esc_html__('No ReelsWP reels link to this product yet.', 'ecomm-reels'),
                esc_url(admin_url('admin.php?page=reels-wp-groups#/?view=all-reels')),
                esc_html__('Tag this product in a reel', 'ecomm-reels')
            );
            return;
        }

        $reels   = $this->sort_reels($reels, $override['ids']);
        $checked = Reel_Lookup::MODE_CUSTOM === $mode
            ? array_map('intval', $override['ids'])
            : array_map('intval', wp_list_pluck($reels, 'id'));
        $modes   = [
            Reel_Lookup::MODE_AUTO   => __('Show all linked reels', 'ecomm-reels'),
            Reel_Lookup::MODE_CUSTOM => __('Choose reels and order', 'ecomm-reels'),
        ];
        ?>
        <div class="reelswp-prb" data-reelswp-prb>
            <?php $this->render_display($post); ?>

            <fieldset class="reelswp-prb__group reelswp-prb__modes">
                <legend class="reelswp-prb__legend"><?php esc_html_e('Reels', 'ecomm-reels'); ?></legend>
                <?php foreach ($modes as $value => $label) : ?>
                    <label class="reelswp-prb__mode">
                        <input type="radio" name="<?php echo esc_attr(self::FIELD); ?>[mode]" value="<?php echo esc_attr($value); ?>" <?php checked($mode, $value); ?> />
                        <?php echo esc_html($label); ?>
                    </label>
                <?php endforeach; ?>
            </fieldset>

            <ol class="reelswp-prb__list" data-reelswp-prb-list <?php echo Reel_Lookup::MODE_CUSTOM === $mode ? '' : 'hidden'; ?>>
                <?php foreach ($reels as $reel) : ?>
                    <?php
                    $reel_id  = (int) $reel->id;
                    $no_media = empty($reel->has_file);
                    $thumb    = !empty($reel->thumbnail) ? (string) $reel->thumbnail : '';
                    $title    = '' !== trim((string) $reel->title) ? (string) $reel->title : sprintf(__('Reel #%d', 'ecomm-reels'), $reel_id);
                    ?>
                    <li class="reelswp-prb__item">
                        <label class="reelswp-prb__pick">
                            <input type="checkbox" name="<?php echo esc_attr(self::FIELD); ?>[ids][]" value="<?php echo esc_attr($reel_id); ?>" <?php checked(in_array($reel_id, $checked, true)); ?> />
                            <?php if ($thumb) : ?>
                                <img src="<?php echo esc_url($thumb); ?>" alt="" width="28" height="40" loading="lazy" />
                            <?php endif; ?>
                            <span class="reelswp-prb__title">
                                <?php echo esc_html($title); ?>
                                <?php if ($no_media) : ?>
                                    <em class="reelswp-prb__status"><?php esc_html_e('No media, not shown', 'ecomm-reels'); ?></em>
                                <?php endif; ?>
                            </span>
                        </label>
                        <span class="reelswp-prb__move">
                            <button type="button" class="button-link" data-reelswp-move="up">
                                <span aria-hidden="true">&uarr;</span>
                                <span class="screen-reader-text">
                                    <?php
                                    /* translators: %s: reel title. */
                                    echo esc_html(sprintf(__('Move up: %s', 'ecomm-reels'), $title));
                                    ?>
                                </span>
                            </button>
                            <button type="button" class="button-link" data-reelswp-move="down">
                                <span aria-hidden="true">&darr;</span>
                                <span class="screen-reader-text">
                                    <?php
                                    /* translators: %s: reel title. */
                                    echo esc_html(sprintf(__('Move down: %s', 'ecomm-reels'), $title));
                                    ?>
                                </span>
                            </button>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ol>
        </div>
        <?php
    }

    protected function render_display(\WP_Post $post): void
    {
        $current = Display::get((int) $post->ID);
        $main    = [];
        $more    = [];

        foreach (Display::fields(Options::get()) as $field) {
            if (Display::GROUP_MORE === $field['group']) {
                $more[] = $field;
            } else {
                $main[] = $field;
            }
        }

        $open = false;
        foreach ($more as $field) {
            $open = $open || Display::USE_DEFAULT !== $current[$field['key']];
        }
        ?>
        <fieldset class="reelswp-prb__group">
            <legend class="reelswp-prb__legend"><?php esc_html_e('Display', 'ecomm-reels'); ?></legend>
            <?php
            foreach ($main as $field) {
                $this->render_select($field, $current[$field['key']]);
            }
            ?>
            <?php if ($more) : ?>
                <details class="reelswp-prb__more" <?php echo $open ? 'open' : ''; ?>>
                    <summary><?php esc_html_e('More display options', 'ecomm-reels'); ?></summary>
                    <?php
                    foreach ($more as $field) {
                        $this->render_select($field, $current[$field['key']]);
                    }
                    ?>
                </details>
            <?php endif; ?>
            <p class="reelswp-prb__note"><?php esc_html_e('ReelsWP shortcodes and blocks may still show reels depending on placement rules.', 'ecomm-reels'); ?></p>
            <p class="reelswp-prb__links">
                <?php $this->render_link(Display::settings_url(), __('Change store default', 'ecomm-reels')); ?>
                <?php if ('publish' === $post->post_status) : ?>
                    <?php $this->render_link((string) get_permalink($post), __('View on product page', 'ecomm-reels')); ?>
                <?php endif; ?>
            </p>
        </fieldset>
        <?php
    }

    protected function render_select(array $field, string $current): void
    {
        $id = 'reelswp-prb-' . $field['key'];
        ?>
        <p class="reelswp-prb__field">
            <label for="<?php echo esc_attr($id); ?>"><?php echo esc_html($field['label']); ?></label>
            <select id="<?php echo esc_attr($id); ?>" name="<?php echo esc_attr(self::DISPLAY_FIELD . '[' . $field['key'] . ']'); ?>">
                <?php foreach ($field['options'] as $option) : ?>
                    <option value="<?php echo esc_attr($option['value']); ?>" <?php selected($current, $option['value']); ?>><?php echo esc_html($option['label']); ?></option>
                <?php endforeach; ?>
            </select>
        </p>
        <?php
    }

    protected function render_link(string $url, string $text): void
    {
        printf(
            '<a href="%1$s" target="_blank" rel="noopener">%2$s<span class="screen-reader-text"> %3$s</span></a>',
            esc_url($url),
            esc_html($text),
            esc_html__('(opens in a new tab)', 'ecomm-reels')
        );
    }

    public function save(int $post_id): void
    {
        if (!isset($_POST[self::NONCE]) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST[self::NONCE])), self::NONCE)) {
            return;
        }

        if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || wp_is_post_revision($post_id) || !current_user_can('edit_post', $post_id)) {
            return;
        }

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $raw = isset($_POST[self::FIELD]) && is_array($_POST[self::FIELD]) ? wp_unslash($_POST[self::FIELD]) : [];

        Reel_Lookup::save_override($post_id, Reel_Lookup::clean_for_product($post_id, $raw));

        if (isset($_POST[self::DISPLAY_FIELD]) && is_array($_POST[self::DISPLAY_FIELD])) {
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
            Display::save($post_id, wp_unslash($_POST[self::DISPLAY_FIELD]));
        }
    }
}

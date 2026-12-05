<?php
// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery

namespace ReelsWP\Product_Reels;

defined('ABSPATH') || exit;

/**
 * "ReelsWP Reels" column, Quick Edit, and Bulk Edit on the WooCommerce Products list.
 */
class Products_List
{
    const COLUMN      = 'reelswp_reels';
    const FIELD       = 'reelswp_product_reels_show';
    const NONCE       = 'reelswp_product_reels_list';
    const NONCE_FIELD = 'reelswp_product_reels_list_nonce';
    const NO_CHANGE   = '';

    /**
     * Usable linked reel IDs per product on this page, or null before the batch query.
     *
     * @var array<int, int[]>|null
     */
    protected $linked = null;

    /**
     * Store settings, read once per request.
     *
     * @var array|null
     */
    protected $site = null;

    public function __construct()
    {
        add_filter('manage_edit-product_columns', [$this, 'add_column'], 20);
        add_action('manage_product_posts_custom_column', [$this, 'render_column'], 10, 2);
        add_action('woocommerce_product_bulk_edit_end', [$this, 'render_bulk_field']);
        add_action('woocommerce_product_quick_edit_end', [$this, 'render_quick_field']);
        add_action('woocommerce_product_bulk_edit_save', [$this, 'save_bulk']);
        add_action('woocommerce_product_quick_edit_save', [$this, 'save_quick']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue']);
    }

    public function add_column(array $columns): array
    {
        $label = __('ReelsWP Reels', 'ecomm-reels');
        $out   = [];

        foreach ($columns as $key => $title) {
            if ('date' === $key) {
                $out[self::COLUMN] = $label;
            }
            $out[$key] = $title;
        }

        if (!isset($out[self::COLUMN])) {
            $out[self::COLUMN] = $label;
        }

        return $out;
    }

    public function enqueue(string $hook): void
    {
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;

        if ('edit.php' !== $hook || !$screen || 'product' !== $screen->post_type) {
            return;
        }

        wp_enqueue_style('reelswp-products-list', ECOMMREELS_ASSETS . 'assets/admin/css/products-list.css', [], WP_REELS_VER);
        wp_enqueue_script('reelswp-products-list', ECOMMREELS_ASSETS . 'assets/admin/js/products-list.js', ['inline-edit-post'], WP_REELS_VER, true);
    }

    public function render_column(string $column, int $post_id): void
    {
        if (self::COLUMN !== $column) {
            return;
        }

        $status = $this->column_status($post_id);

        echo '<span class="reelswp-reels-col">' . esc_html($status['text']) . '</span>';

        if ('' !== $status['note']) {
            echo '<span class="reelswp-reels-col__note">' . esc_html($status['note']) . '</span>';
        }

        printf(
            '<span class="hidden" id="reelswp-inline-%1$d" data-show="%2$s"></span>',
            absint($post_id),
            esc_attr(Display::get($post_id)['show'])
        );
    }

    /**
     * Cell text and note for a product row.
     *
     * @param int $post_id Product ID.
     * @return array{text:string, note:string}
     */
    public function column_status(int $post_id): array
    {
        $count = count($this->shown_ids($post_id));
        $show  = Display::get($post_id)['show'];

        if (!$count) {
            return [
                'text' => '—',
                'note' => '',
            ];
        }

        /* translators: %d: number of reels attached to the product. */
        $text = sprintf(_n('%d reel', '%d reels', $count, 'ecomm-reels'), $count);

        if (Display::HIDE === $show) {
            return [
                'text' => $text,
                'note' => __('Hidden', 'ecomm-reels'),
            ];
        }

        $store_on = !empty($this->site()['product_reels_enabled']);

        if (!$store_on && Display::USE_DEFAULT === $show) {
            return [
                'text' => $text,
                'note' => __('Off (store default)', 'ecomm-reels'),
            ];
        }

        return [
            'text' => $text,
            'note' => $store_on ? '' : __('Shown (store default off)', 'ecomm-reels'),
        ];
    }

    protected function shown_ids(int $post_id): array
    {
        if (null === $this->linked) {
            $this->prime($this->page_ids($post_id));
        }

        if (!isset($this->linked[$post_id])) {
            $this->prime([$post_id]);
        }

        $linked   = $this->linked[$post_id];
        $override = Reel_Lookup::get_override($post_id);

        return Reel_Lookup::MODE_CUSTOM === $override['mode']
            ? array_values(array_intersect($override['ids'], $linked))
            : $linked;
    }

    protected function page_ids(int $post_id): array
    {
        global $wp_query;

        $ids = ($wp_query && !empty($wp_query->posts)) ? wp_list_pluck($wp_query->posts, 'ID') : [];

        return array_map('intval', $ids ? $ids : [$post_id]);
    }

    /**
     * Batch-load usable linked reel IDs for all products on the current list page.
     *
     * @param int[] $ids Product IDs.
     * @return void
     */
    public function prime(array $ids): void
    {
        global $wpdb;

        $ids          = array_values(array_unique(array_filter(array_map('absint', $ids))));
        $this->linked = (array) $this->linked;

        foreach ($ids as $id) {
            $this->linked[$id] = [];
        }

        if (!$ids) {
            return;
        }

        $id_lookup     = array_flip($ids);
        $stories_table = $wpdb->prefix . 'reels_stories';
        $files_table   = $wpdb->prefix . 'reels_files';

        $rows = $wpdb->get_results(
            "SELECT s.id, s.links
             FROM {$stories_table} s
             WHERE s.links IS NOT NULL AND s.links <> ''
               AND EXISTS (SELECT 1 FROM {$files_table} f WHERE f.story_id = s.id)
             ORDER BY s.id DESC"
        );

        foreach ((array) $rows as $row) {
            $decoded = json_decode((string) ($row->links ?? ''), true);
            if (!is_array($decoded)) {
                continue;
            }

            foreach ($decoded as $link) {
                if (!is_array($link) || 'product' !== ($link['btn_type'] ?? '')) {
                    continue;
                }
                $pid = isset($link['product_id']) ? (int) $link['product_id'] : 0;
                if ($pid && isset($id_lookup[$pid]) && !in_array((int) $row->id, $this->linked[$pid], true)) {
                    $this->linked[$pid][] = (int) $row->id;
                }
            }
        }
    }

    protected function site(): array
    {
        if (null === $this->site) {
            $this->site = Options::get();
        }

        return $this->site;
    }

    protected function show_options(): array
    {
        foreach (Display::fields($this->site()) as $field) {
            if ('show' === $field['key']) {
                return $field['options'];
            }
        }

        return [];
    }

    public function render_bulk_field(): void
    {
        $options = array_merge(
            [
                [
                    'value' => self::NO_CHANGE,
                    'label' => __('— No change —', 'ecomm-reels'),
                ],
            ],
            $this->show_options()
        );

        $this->render_field($options, 'reelswp-bulk-show');
    }

    public function render_quick_field(): void
    {
        $this->render_field($this->show_options(), 'reelswp-quick-show', 'alignleft');
    }

    protected function render_field(array $options, string $css_class, string $wrap = ''): void
    {
        ?>
        <label class="reelswp-list-field <?php echo esc_attr($wrap); ?>">
            <span class="title"><?php esc_html_e('ReelsWP Reels', 'ecomm-reels'); ?></span>
            <span class="input-text-wrap">
                <select class="<?php echo esc_attr($css_class); ?>" name="<?php echo esc_attr(self::FIELD); ?>">
                    <?php foreach ($options as $option) : ?>
                        <option value="<?php echo esc_attr($option['value']); ?>"><?php echo esc_html($option['label']); ?></option>
                    <?php endforeach; ?>
                </select>
            </span>
        </label>
        <?php
        printf('<input type="hidden" name="%1$s" value="%2$s" />', esc_attr(self::NONCE_FIELD), esc_attr(wp_create_nonce(self::NONCE)));
    }

    public function save_bulk($product): void
    {
        $this->save_from_request($product, true);
    }

    public function save_quick($product): void
    {
        $this->save_from_request($product, false);
    }

    protected function save_from_request($product, bool $bulk): void
    {
        if (!is_object($product) || !is_callable([$product, 'get_id'])) {
            return;
        }

        $product_id = (int) $product->get_id();
        // phpcs:disable WordPress.Security.NonceVerification.Recommended
        $nonce = isset($_REQUEST[self::NONCE_FIELD]) ? sanitize_text_field(wp_unslash($_REQUEST[self::NONCE_FIELD])) : '';
        $value = isset($_REQUEST[self::FIELD]) ? sanitize_key(wp_unslash($_REQUEST[self::FIELD])) : self::NO_CHANGE;
        // phpcs:enable

        if (!wp_verify_nonce($nonce, self::NONCE) || !current_user_can('edit_post', $product_id)) {
            return;
        }

        if (($bulk && self::NO_CHANGE === $value) || !in_array($value, Display::allowed()['show'], true)) {
            return;
        }

        Display::save_show($product_id, $value);
    }
}

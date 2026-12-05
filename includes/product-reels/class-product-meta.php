<?php

namespace ReelsWP\Product_Reels;

defined('ABSPATH') || exit;

/**
 * Registers product-reels post meta for REST/block editor and routes REST saves through Reel_Lookup and Display.
 */
class Product_Meta
{
    public function __construct()
    {
        add_action('init', [$this, 'register']);
        add_filter('woocommerce_rest_pre_insert_product_object', [$this, 'clean_wc_request'], 10, 2);
        add_action('woocommerce_rest_insert_product_object', [$this, 'save_wc_request'], 10, 2);
        add_action('rest_after_insert_product', [$this, 'save_wp_request'], 10, 2);
    }

    /**
     * Register both meta keys for REST API access.
     *
     * @return void
     */
    public function register(): void
    {
        $this->register_display();

        register_post_meta(
            'product',
            Reel_Lookup::META_KEY,
            [
                'type'              => 'object',
                'description'       => __('Which ReelsWP reels show on this product page, and their order.', 'ecomm-reels'),
                'single'            => true,
                'default'           => [
                    'mode' => Reel_Lookup::MODE_AUTO,
                    'ids'  => [],
                ],
                'sanitize_callback' => [$this, 'sanitize'],
                'auth_callback'     => [$this, 'can_edit'],
                'show_in_rest'      => [
                    'schema' => [
                        'type'                 => 'object',
                        'additionalProperties' => false,
                        'properties'           => [
                            'mode' => [
                                'type' => 'string',
                                'enum' => [Reel_Lookup::MODE_AUTO, Reel_Lookup::MODE_CUSTOM],
                            ],
                            'ids'  => [
                                'type'  => 'array',
                                'items' => ['type' => 'integer'],
                            ],
                        ],
                    ],
                ],
            ]
        );
    }

    /**
     * Register display meta: show, position, and playback.
     *
     * @return void
     */
    public function register_display(): void
    {
        $properties = [];

        foreach (Display::allowed() as $key => $values) {
            $properties[$key] = [
                'type' => 'string',
                'enum' => $values,
            ];
        }

        register_post_meta(
            'product',
            Display::META_KEY,
            [
                'type'              => 'object',
                'description'       => __('Whether, where, and how ReelsWP reels show on this product page; "default" follows ReelsWP > Settings.', 'ecomm-reels'),
                'single'            => true,
                'default'           => Display::defaults(),
                'sanitize_callback' => [$this, 'sanitize_display'],
                'auth_callback'     => [$this, 'can_edit'],
                'show_in_rest'      => [
                    'schema' => [
                        'type'                 => 'object',
                        'additionalProperties' => false,
                        'properties'           => $properties,
                    ],
                ],
            ]
        );
    }

    public function sanitize_display($value): array
    {
        return Display::sanitize($value);
    }

    public function sanitize($value): array
    {
        return Reel_Lookup::sanitize_override($value);
    }

    public function can_edit($allowed, $meta_key, $post_id, $user_id = 0): bool
    {
        return user_can($user_id ? (int) $user_id : get_current_user_id(), 'edit_post', (int) $post_id);
    }

    protected function submitted($meta_data): array
    {
        $sent = [];

        foreach (is_array($meta_data) ? $meta_data : [] as $meta) {
            if (is_array($meta) && isset($meta['key']) && in_array($meta['key'], [Reel_Lookup::META_KEY, Display::META_KEY], true)) {
                $sent[$meta['key']] = $meta['value'] ?? null;
            }
        }

        return $sent;
    }

    protected function clean_sent(int $product_id, array $sent): array
    {
        $reels   = array_key_exists(Reel_Lookup::META_KEY, $sent) ? Reel_Lookup::clean_for_product($product_id, $sent[Reel_Lookup::META_KEY]) : null;
        $display = array_key_exists(Display::META_KEY, $sent) ? Display::sanitize($sent[Display::META_KEY]) : null;

        return [$reels, $display];
    }

    protected function set_object_meta($product, string $key, ?array $value): void
    {
        if (null === $value) {
            $product->delete_meta_data($key);
        } else {
            $product->update_meta_data($key, $value);
        }
    }

    public function clean_wc_request($product, $request)
    {
        $sent = $this->submitted($request['meta_data']);

        if (!$sent || !is_object($product) || !is_callable([$product, 'update_meta_data'])) {
            return $product;
        }

        list($reels, $display) = $this->clean_sent((int) $product->get_id(), $sent);

        if (null !== $reels) {
            $this->set_object_meta($product, Reel_Lookup::META_KEY, Reel_Lookup::MODE_AUTO === $reels['mode'] ? null : $reels);
        }

        if (null !== $display) {
            $this->set_object_meta($product, Display::META_KEY, Display::is_default($display) ? null : $display);
        }

        return $product;
    }

    public function save_wc_request($product, $request): void
    {
        $sent = $this->submitted($request['meta_data']);

        if ($sent && is_object($product) && is_callable([$product, 'get_id'])) {
            $this->save((int) $product->get_id(), $sent);
        }
    }

    public function save_wp_request($post, $request): void
    {
        $meta = $request['meta'];
        $sent = [];

        if (!is_array($meta)) {
            return;
        }

        if (array_key_exists(Reel_Lookup::META_KEY, $meta)) {
            $sent[Reel_Lookup::META_KEY] = Reel_Lookup::get_override((int) $post->ID);
        }

        if (array_key_exists(Display::META_KEY, $meta)) {
            $sent[Display::META_KEY] = Display::stored((int) $post->ID);
        }

        if ($sent) {
            $this->save((int) $post->ID, $sent);
        }
    }

    protected function save(int $product_id, array $sent): void
    {
        list($reels, $display) = $this->clean_sent($product_id, $sent);

        if (null !== $reels) {
            Reel_Lookup::save_override($product_id, $reels);
        }

        if (null !== $display) {
            Display::save($product_id, $display);
        }
    }
}

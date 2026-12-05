<?php

namespace ReelsWP\Product_Reels;

defined('ABSPATH') || exit;

/**
 * Automatic single-product-page reel placement via WooCommerce hooks.
 */
class Placement
{
    /**
     * Product shown on this page.
     *
     * @var int
     */
    protected $product_id = 0;

    /**
     * Resolved display settings for this product.
     *
     * @var array{enabled:bool, position:string, playback:string}
     */
    protected $resolved = [];

    /**
     * Contexts already printed on this page.
     *
     * @var array<string, bool>
     */
    protected $printed = [];

    /**
     * Whether the default WooCommerce gallery template is in use.
     *
     * @var bool
     */
    protected $default_gallery = false;

    /**
     * Whether a reel item was injected into the gallery.
     *
     * @var bool
     */
    protected $injected = false;

    public function __construct()
    {
        add_action('wp', [$this, 'setup']);
    }

    public function setup(): void
    {
        if (!function_exists('is_product') || !is_product()) {
            return;
        }

        $this->product_id = (int) get_queried_object_id();
        $this->resolved   = Display::resolve($this->product_id, Options::get());

        if (empty($this->resolved['enabled'])) {
            return;
        }

        if (empty(Reel_Lookup::reel_ids($this->product_id))) {
            return;
        }

        add_action('wp_enqueue_scripts', [Renderer::class, 'enqueue_assets'], 20);

        switch ($this->resolved['position']) {
            case Options::BELOW_ADD_TO_CART:
                add_action('woocommerce_after_add_to_cart_form', [$this, 'print_below_add_to_cart']);
                add_action('woocommerce_single_product_summary', [$this, 'print_without_cart_form'], 31);
                add_filter('render_block_woocommerce/add-to-cart-with-options', [$this, 'append_below_add_to_cart']);
                break;

            case Options::IN_GALLERY:
                add_filter('woocommerce_single_product_image_gallery_classes', [$this, 'gallery_classes']);
                add_filter('woocommerce_single_product_image_thumbnail_html', [$this, 'inject_gallery_item'], 20, 2);
                $this->hook_below_gallery();
                break;

            default:
                $this->hook_below_gallery();
        }
    }

    protected function hook_below_gallery(): void
    {
        add_action('woocommerce_before_single_product_summary', [$this, 'print_below_gallery'], 21);
        add_filter('render_block_woocommerce/product-image-gallery', [$this, 'append_below_gallery']);
        add_filter('render_block_woocommerce/product-gallery', [$this, 'append_below_gallery']);
    }

    protected function is_page_product(): bool
    {
        global $product;

        if (is_object($product) && is_a($product, 'WC_Product')) {
            return (int) $product->get_id() === $this->product_id;
        }

        return true;
    }

    protected function row_once(string $context, bool $relocate = false): string
    {
        if (!empty($this->printed[$context]) || !$this->is_page_product()) {
            return '';
        }

        $this->printed[$context] = true;
        $fallback = Options::IN_GALLERY === $this->resolved['position'];

        return Renderer::row($this->product_id, $context, $this->resolved['playback'], $relocate, $fallback);
    }

    public function print_below_gallery(): void
    {
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo $this->row_once(Options::BELOW_GALLERY, true);
    }

    public function append_below_gallery(string $content): string
    {
        return $content . $this->row_once(Options::BELOW_GALLERY);
    }

    public function print_below_add_to_cart(): void
    {
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo $this->row_once(Options::BELOW_ADD_TO_CART);
    }

    public function print_without_cart_form(): void
    {
        if (!$this->has_cart_form()) {
            $this->print_below_add_to_cart();
        }
    }

    protected function has_cart_form(): bool
    {
        $product = function_exists('wc_get_product') ? wc_get_product($this->product_id) : null;

        if (!$product) {
            return false;
        }

        if ($product->is_type(['variable', 'grouped', 'external'])) {
            return true;
        }

        return $product->is_purchasable() && $product->is_in_stock();
    }

    public function append_below_add_to_cart(string $content): string
    {
        return $content . $this->row_once(Options::BELOW_ADD_TO_CART);
    }

    public function gallery_classes(array $classes): array
    {
        if ($this->is_page_product()) {
            $this->default_gallery = true;
        }

        return $classes;
    }

    public function inject_gallery_item(string $html, $attachment_id): string
    {
        if ($this->injected || !$this->default_gallery || !$this->is_page_product()) {
            return $html;
        }

        if (!preg_match('/^\s*<div[^>]*class="(?:[^"]*\s)?woocommerce-product-gallery__image(?:\s[^"]*)?"/', $html)) {
            return $html;
        }

        $item = Renderer::gallery_item($this->product_id, (int) $attachment_id, $this->resolved['playback']);

        if ('' === $item) {
            return $html;
        }

        $this->injected = true;

        return $item . $html;
    }
}

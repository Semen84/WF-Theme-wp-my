<?php

/**
 * Plugin Name: Theme Addon – Product Category Extra Images (Single File)
 * Description: Adds a multi-image field to WooCommerce product categories (product_cat). No shortcodes, no auto-output.
 * Author: You
 * Version: 1.0.1
 */

if (! defined('ABSPATH')) {
    exit;
}

if (! class_exists('Theme_Product_Cat_Extra_Images_Single')) {

    class Theme_Product_Cat_Extra_Images_Single
    {

        const TAXONOMY = 'product_cat';
        const META_KEY = '_extra_image_ids';
        const NONCE    = 'theme_cat_extra_images_nonce';

        public function __construct()
        {
            // Admin UI
            add_action(self::TAXONOMY . '_add_form_fields',  [$this, 'add_field_new']);
            add_action(self::TAXONOMY . '_edit_form_fields', [$this, 'add_field_edit'], 10, 2);

            // Save
            add_action('created_' . self::TAXONOMY, [$this, 'save_term_meta']);
            add_action('edited_'  . self::TAXONOMY, [$this, 'save_term_meta']);

            // Admin assets (inline; single file)
            add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
        }

        /* ---------- Helpers (static) ---------- */

        public static function get_ids($term_id): array
        {
            $ids = get_term_meta($term_id, self::META_KEY, true);
            if (! is_array($ids)) {
                $ids = [];
            }
            $ids = array_values(array_filter(array_map('absint', $ids)));
            return $ids;
        }

        /* ---------- Admin fields ---------- */

        public function add_field_new()
        { ?>
            <div class="form-field">
                <label for="theme-cat-extra-images">Extra images</label>
                <div id="theme-cat-extra-images-wrap">
                    <p><a href="#" class="button button-secondary theme-cat-extra-add">Add images</a></p>
                    <ul class="theme-cat-extra-list"></ul>
                    <input type="hidden" name="theme_cat_extra_image_ids" id="theme_cat_extra_image_ids" value="" />
                    <p class="description">Select multiple images. Drag to reorder.</p>
                </div>
            </div>
        <?php }

        public function add_field_edit($term, $taxonomy)
        {
            $ids = self::get_ids($term->term_id);
            wp_nonce_field(self::NONCE, self::NONCE); ?>
            <tr class="form-field">
                <th scope="row"><label>Extra images</label></th>
                <td>
                    <div id="theme-cat-extra-images-wrap">
                        <p><a href="#" class="button button-secondary theme-cat-extra-add">Add images</a></p>
                        <ul class="theme-cat-extra-list">
                            <?php foreach ($ids as $id) :
                                $thumb = wp_get_attachment_image($id, 'thumbnail');
                                if (! $thumb) {
                                    continue;
                                } ?>
                                <li class="theme-cat-extra-item" data-id="<?php echo esc_attr($id); ?>">
                                    <?php echo $thumb; ?>
                                    <a href="#" class="theme-cat-extra-remove" title="Remove">×</a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <input type="hidden" name="theme_cat_extra_image_ids" id="theme_cat_extra_image_ids" value="<?php echo esc_attr(implode(',', $ids)); ?>" />
                        <p class="description">Select multiple images. Drag to reorder.</p>
                    </div>
                </td>
            </tr>
<?php }

        /* ---------- Save ---------- */

        public function save_term_meta($term_id)
        {
            // Nonce present on edit form; on "add new" there's no nonce by default.
            if (isset($_POST[self::NONCE]) && ! wp_verify_nonce($_POST[self::NONCE], self::NONCE)) {
                return;
            }

            if (isset($_POST['theme_cat_extra_image_ids'])) {
                $raw = sanitize_text_field(wp_unslash($_POST['theme_cat_extra_image_ids']));
                $ids = array_filter(array_map('absint', array_filter(array_map('trim', explode(',', $raw)))));
                update_term_meta($term_id, self::META_KEY, $ids);
            }
        }

        /* ---------- Admin assets (inline NOWDOC to avoid PHP interpolation) ---------- */

        public function enqueue_admin_assets()
        {
            $screen = function_exists('get_current_screen') ? get_current_screen() : null;
            if (empty($screen) || ($screen->taxonomy ?? '') !== self::TAXONOMY) {
                return;
            }

            wp_enqueue_media();
            wp_enqueue_script('jquery-ui-sortable');

            // Inline JS (NOWDOC — no variable interpolation)
            $inline_js = <<<'JS'
jQuery(function ($) {
  function updateHidden($wrap) {
    const ids = [];
    $wrap.find('.theme-cat-extra-list .theme-cat-extra-item').each(function () {
      const id = parseInt($(this).attr('data-id'), 10);
      if (!isNaN(id)) ids.push(id);
    });
    $wrap.find('#theme_cat_extra_image_ids').val(ids.join(','));
  }

  function addItems($wrap, attachments) {
    const $list = $wrap.find('.theme-cat-extra-list');
    attachments.forEach(att => {
      const id = parseInt(att.id, 10);
      if (isNaN(id)) return;
      // skip duplicates
      if ($list.find('.theme-cat-extra-item[data-id="'+id+'"]').length) return;

      const thumb = att.sizes && att.sizes.thumbnail ? att.sizes.thumbnail.url : att.url;
      const $li = $(
        '<li class="theme-cat-extra-item" data-id="'+id+'">' +
          '<img src="'+thumb+'" alt="" />' +
          '<a href="#" class="theme-cat-extra-remove" title="Remove">×</a>' +
        '</li>'
      );
      $list.append($li);
    });
    updateHidden($wrap);
  }

  $(document)
    .on('click', '.theme-cat-extra-add', function (e) {
      e.preventDefault();
      const $wrap = $(this).closest('#theme-cat-extra-images-wrap');
      const frame = wp.media({
        title: 'Select images',
        button: { text: 'Add' },
        multiple: true,
        library: { type: 'image' }
      });

      frame.on('select', function () {
        const selection = frame.state().get('selection');
        const atts = [];
        selection.each(function (m) { atts.push(m.toJSON()); });
        addItems($wrap, atts);
      });

      frame.open();
    })
    .on('click', '.theme-cat-extra-remove', function (e) {
      e.preventDefault();
      const $wrap = $(this).closest('#theme-cat-extra-images-wrap');
      $(this).closest('.theme-cat-extra-item').remove();
      updateHidden($wrap);
    });

  $('.theme-cat-extra-list').sortable({
    items: '> .theme-cat-extra-item',
    update: function () {
      const $wrap = $(this).closest('#theme-cat-extra-images-wrap');
      updateHidden($wrap);
    }
  });
});
JS;

            // Register -> add inline -> enqueue (ensures inline printed before handle)
            wp_register_script('theme-cat-extra-inline', false, ['jquery', 'jquery-ui-sortable'], '1.0.1', true);
            wp_add_inline_script('theme-cat-extra-inline', $inline_js);
            wp_enqueue_script('theme-cat-extra-inline');

            // Inline CSS (NOWDOC too)
            $inline_css = <<<'CSS'
#theme-cat-extra-images-wrap .theme-cat-extra-list {
  display: flex; flex-wrap: wrap; gap: 8px;
  margin: 8px 0 0; padding: 0; list-style: none;
}
#theme-cat-extra-images-wrap .theme-cat-extra-item {
  position: relative; width: 80px; height: 80px;
  border: 1px solid #ddd; border-radius: 4px; overflow: hidden;
  display: flex; align-items: center; justify-content: center; background: #fafafa;
}
#theme-cat-extra-images-wrap .theme-cat-extra-item img {
  max-width: 100%; max-height: 100%; display: block;
}
#theme-cat-extra-images-wrap .theme-cat-extra-remove {
  position: absolute; top: -6px; right: -6px;
  background: #d63638; color: #fff; text-decoration: none;
  width: 20px; height: 20px; line-height: 20px; text-align: center;
  border-radius: 50%; font-weight: bold; box-shadow: 0 1px 2px rgba(0,0,0,.2);
}
CSS;

            wp_register_style('theme-cat-extra-inline', false, [], '1.0.1');
            wp_add_inline_style('theme-cat-extra-inline', $inline_css);
            wp_enqueue_style('theme-cat-extra-inline');
        }
    }

    new Theme_Product_Cat_Extra_Images_Single();
}

/* ===== Public template helpers (no auto-output) ===== */

/**
 * Get extra image IDs for a product category.
 *
 * @param int|null $term_id  If null, tries current queried product_cat on archive.
 * @return int[]             Array of attachment IDs (sorted).
 */
if (! function_exists('theme_get_product_cat_extra_image_ids')) {
    function theme_get_product_cat_extra_image_ids($term_id = null): array
    {
        if (! $term_id) {
            $qo = get_queried_object();
            if ($qo && isset($qo->term_id) && ($qo->taxonomy ?? '') === 'product_cat') {
                $term_id = (int) $qo->term_id;
            }
        }
        if (! $term_id) {
            return [];
        }
        $ids = get_term_meta($term_id, Theme_Product_Cat_Extra_Images_Single::META_KEY, true);
        if (! is_array($ids)) {
            return [];
        }
        return array_values(array_filter(array_map('absint', $ids)));
    }
}

/**
 * Build HTML for extra images of a product category.
 * Returns HTML string (does NOT echo).
 *
 * @param array $args {
 *   @type int|null    $term_id Category term ID (default: current queried product_cat when available).
 *   @type string      $size    Image size for wp_get_attachment_image() (default 'large').
 *   @type string      $class   CSS class applied to each <img> (default 'cat-extra-img').
 *   @type string      $before  HTML before images (default '').
 *   @type string      $after   HTML after images (default '').
 *   @type int         $limit   Max images to render (0 = no limit).
 *   @type bool        $figure  Wrap each image with <figure> (default false).
 * }
 * @return string
 */
if (! function_exists('theme_render_product_cat_extra_images')) {
    function theme_render_product_cat_extra_images(array $args = []): string
    {
        $args = wp_parse_args($args, [
            'term_id' => null,
            'size'    => 'large',
            'class'   => 'cat-extra-img',
            'before'  => '',
            'after'   => '',
            'limit'   => 0,
            'figure'  => false,
        ]);

        $ids = theme_get_product_cat_extra_image_ids($args['term_id']);
        if (empty($ids)) {
            return '';
        }

        if ($args['limit'] > 0) {
            $ids = array_slice($ids, 0, (int) $args['limit']);
        }

        $html = $args['before'];
        foreach ($ids as $id) {
            $img = wp_get_attachment_image($id, $args['size'], false, ['class' => $args['class']]);
            if (! $img) {
                continue;
            }
            $html .= $args['figure'] ? '<figure class="cat-extra-figure">' . $img . '</figure>' : $img;
        }
        $html .= $args['after'];

        return $html;
    }
}

<?php
use Rebroker\Views\Frontend;

defined('ABSPATH') || exit;

if (!wp_is_block_theme()) {
    get_header();
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escapes fields and validates structural markup.
    echo Frontend::content();
    get_footer();
    return;
}

// Render block parts before wp_head so their styles are included.
$rebrokerBody = do_blocks('<!-- wp:template-part {"slug":"header","tagName":"header"} /-->')
    . Frontend::content()
    . do_blocks('<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->');
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div class="wp-site-blocks">
    <?php echo $rebrokerBody; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Theme parts and rendered view. ?>
</div>
<?php wp_footer(); ?>
</body>
</html>

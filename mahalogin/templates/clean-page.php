<?php
namespace Mahamir\Login;

defined('ABSPATH') || exit;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class('mhl-clean-page'); ?>>
<?php wp_body_open(); ?>
<a class="mhl-clean-skip" href="#mhl-clean-main">رفتن به محتوای اصلی</a>
<div class="mhl-clean-wrap" lang="fa" dir="rtl">
    <div class="mhl-clean-top">
        <a class="mhl-clean-home" href="<?php echo esc_url(home_url('/')); ?>">بازگشت به صفحه اصلی <span aria-hidden="true">←</span></a>
    </div>
    <main class="mhl-clean-main" id="mhl-clean-main" tabindex="-1">
    <?php while (have_posts()) : the_post(); the_content(); endwhile; ?>
    </main>
</div>
<?php wp_footer(); ?>
</body>
</html>

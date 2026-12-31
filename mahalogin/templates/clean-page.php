<?php
namespace Mahamir\Login;

defined('ABSPATH') || exit;

get_header();
?>
<main class="mhl-clean-main" id="main-content" lang="fa" dir="rtl">
    <?php while (have_posts()) : the_post(); the_content(); endwhile; ?>
</main>
<?php get_footer(); ?>

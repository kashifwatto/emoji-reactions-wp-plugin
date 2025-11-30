<?php
/*
 * Plugin Name: Emoji Reactions For Blog Posts By Kashif Watto
 * Description: Adds 5 emoji reactions (Like, Love, Wow, Sad, Angry) to blog posts with counters + admin settings.
 * Version:           1.1.2
 * Requires at least: 5.2
 * Requires PHP:      7.2
 * Author:            Kashif Watto
 * Author URI:        https://kashifwatto.com/
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: emoji-reactions-by-kashif
 */

if ( ! defined('ABSPATH') ) exit;

/*
|--------------------------------------------------------------------------
| Register Post Meta for Reactions
|--------------------------------------------------------------------------
*/
function erbk_register_reactions_meta() {
    $emojis = ['like', 'love', 'wow', 'sad', 'angry'];

    foreach ($emojis as $emoji) {
        register_post_meta('post', "erbk_{$emoji}_count", [
            'type' => 'integer',
            'single' => true,
            'show_in_rest' => true,
            'default' => 0
        ]);
    }
}
add_action('init', 'erbk_register_reactions_meta');


/*
|--------------------------------------------------------------------------
| Load CSS + JS
|--------------------------------------------------------------------------
*/
function erbk_scripts() {
    wp_enqueue_style('erbk-style', plugin_dir_url(__FILE__) . 'style.css');
    wp_enqueue_script(
        'erbk-js',
        plugin_dir_url(__FILE__) . 'script.js',
        array('jquery'),
        false,
        true
    );

    wp_localize_script('erbk-js', 'ERBK_AJAX', array(
        'ajax_url' => admin_url('admin-ajax.php'),
    ));
}
add_action('wp_enqueue_scripts', 'erbk_scripts');


/*
|--------------------------------------------------------------------------
| Display emoji reactions under posts (with settings control)
|--------------------------------------------------------------------------
*/
function erbk_display_reactions($content) {

    // CHECK SETTINGS
    if (get_option('erbk_enable') != 1) {
        return $content; // disabled
    }

    if (!is_single()) return $content;

    $show_counts = get_option('erbk_show_counts');

    $emojis = [
        'like'  => '👍',
        'love'  => '❤️',
        'wow'   => '😮',
        'sad'   => '😢',
        'angry' => '😡'
    ];

    $html = '<div class="erbk-reactions">';
    $html .= '<h4 style"margin-top:1px;">React to this post:</h4>';

    foreach ($emojis as $key => $emoji) {
        $count = get_post_meta(get_the_ID(), "erbk_{$key}_count", true);

        $count_html = ($show_counts == 1)
            ? "<span class='count'>{$count}</span>"
            : "";

        $html .= "
            <button class='erbk-btn' data-emoji='{$key}' data-post='" . get_the_ID() . "' style='color:#000000'>
                <span class='emoji'>{$emoji}</span>
                {$count_html}
            </button>
        ";
    }

    $html .= '</div>';

    return $content . $html;
}
add_filter('the_content', 'erbk_display_reactions');



/*
|--------------------------------------------------------------------------
| AJAX Handler (supports reaction change)
|--------------------------------------------------------------------------
*/
function erbk_add_reaction() {

    $post_id = intval($_POST['post_id']);
    $new_emoji = sanitize_text_field($_POST['emoji']);
    $old_emoji = sanitize_text_field($_POST['old_emoji']);

    // --- Decrease old emoji count ---
    if ($old_emoji && $old_emoji !== $new_emoji) {
        $old_key = "erbk_{$old_emoji}_count";
        $old_count = (int) get_post_meta($post_id, $old_key, true);
        if ($old_count > 0) {
            update_post_meta($post_id, $old_key, $old_count - 1);
        }
    }

    // --- Increase new emoji count ---
    $new_key = "erbk_{$new_emoji}_count";
    $new_count = (int) get_post_meta($post_id, $new_key, true);
    update_post_meta($post_id, $new_key, $new_count + 1);

    // Return updated counts for all emojis
    $response = [
        'like'  => get_post_meta($post_id, 'erbk_like_count', true),
        'love'  => get_post_meta($post_id, 'erbk_love_count', true),
        'wow'   => get_post_meta($post_id, 'erbk_wow_count', true),
        'sad'   => get_post_meta($post_id, 'erbk_sad_count', true),
        'angry' => get_post_meta($post_id, 'erbk_angry_count', true)
    ];

    wp_send_json($response);
}
add_action('wp_ajax_erbk_add_reaction', 'erbk_add_reaction');
add_action('wp_ajax_nopriv_erbk_add_reaction', 'erbk_add_reaction');



/*
|--------------------------------------------------------------------------
| Admin Menu Page (Settings)
|--------------------------------------------------------------------------
*/
function erbk_add_settings_page() {
    add_submenu_page(
        'edit.php',
        'Emoji Reaction Settings',
        'Emoji Reactions',
        'manage_options',
        'emoji-reaction-settings',
        'erbk_render_settings_page'
    );
}
add_action('admin_menu', 'erbk_add_settings_page');


/*
|--------------------------------------------------------------------------
| Register Settings
|--------------------------------------------------------------------------
*/
function erbk_register_settings() {
    register_setting('erbk_settings_group', 'erbk_enable');
    register_setting('erbk_settings_group', 'erbk_show_counts');
    register_setting('erbk_settings_group', 'show_emoji_on_adminside');
}
add_action('admin_init', 'erbk_register_settings');


/*
|--------------------------------------------------------------------------
| Settings Page HTML
|--------------------------------------------------------------------------
*/
function erbk_render_settings_page() {
    ?>
    <div class="wrap">
        <h1>Emoji Reaction Settings</h1>
        <form method="post" action="options.php">

            <?php settings_fields('erbk_settings_group'); ?>

            <table class="form-table">
                <tr>
                    <th scope="row">Enable Emoji Reactions</th>
                    <td>
                        <input type="checkbox" 
                               name="erbk_enable" 
                               value="1"
                               <?php checked(1, get_option('erbk_enable')); ?>
                        >
                        <label>Show emoji reaction buttons under blog posts</label>
                    </td>
                </tr>

                <tr>
                    <th scope="row">Show Emoji Counts</th>
                    <td>
                        <input type="checkbox" 
                               name="erbk_show_counts" 
                               value="1"
                               <?php checked(1, get_option('erbk_show_counts')); ?>
                        >
                        <label>Show number of reactions next to each emoji</label>
                    </td>
                </tr>
                <tr>
                    <th scope="row">Show Emoji Counts On Amin Side</th>
                    <td>
                        <input type="checkbox" 
                               name="show_emoji_on_adminside" 
                               value="1"
                               <?php checked(1, get_option('show_emoji_on_adminside')); ?>
                        >
                        <label>Enable if you want to shos emojies and count on admin side</label>
                    </td>
                </tr>
            </table>

            <?php submit_button(); ?>

        </form>
    </div>
    <?php
}



/*
|--------------------------------------------------------------------------
| Add Admin Column to Posts Screen
|--------------------------------------------------------------------------
*/
function erbk_add_posts_column($columns) {
        if (get_option('show_emoji_on_adminside') ) {

    $columns['emoji_reactions'] = 'Reactions';

}
return $columns;
}
add_filter('manage_posts_columns', 'erbk_add_posts_column');

function erbk_render_posts_column($column, $post_id) {
    if ($column == 'emoji_reactions') {
        $like = get_post_meta($post_id, 'erbk_like_count', true);
        $love = get_post_meta($post_id, 'erbk_love_count', true);
        $wow  = get_post_meta($post_id, 'erbk_wow_count', true);
        $sad  = get_post_meta($post_id, 'erbk_sad_count', true);
        $angry= get_post_meta($post_id, 'erbk_angry_count', true);

        echo "👍 {$like} | ❤️ {$love} | 😮 {$wow} | 😢 {$sad} | 😡 {$angry}";
    }
}
add_action('manage_posts_custom_column', 'erbk_render_posts_column', 10, 2);

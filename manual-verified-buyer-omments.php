<?php
/**
 * Plugin Name: Manual Verified Buyer for Comments
 * Description: مدیریت دستی برچسب "خریدار محصول" برای دیدگاه‌ها (با ذخیره‌سازی آنی و ایجکس).
 * Version: 1.1
 * Author: hassan ali askari
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_filter( 'manage_edit-comments_columns', function( $columns ) {
    $columns['manual_verified_buyer'] = 'خریدار';
    return $columns;
} );

add_action( 'manage_comments_custom_column', function( $column, $comment_ID ) {
    if ( $column === 'manual_verified_buyer' ) {
        $is_verified = get_comment_meta( $comment_ID, 'is_verified_buyer_manual', true );
        echo '<input type="checkbox" class="verified-buyer-checkbox" data-id="' . esc_attr( $comment_ID ) . '" ' . checked( $is_verified, '1', false ) . ' />';
    }
}, 10, 2 );

add_action( 'wp_ajax_save_verified_buyer', function() {
    if ( ! current_user_can( 'edit_comment', intval( $_POST['comment_id'] ) ) ) {
        wp_send_json_error( 'دسترسی نداری' );
    }

    $comment_id  = intval( $_POST['comment_id'] );
    $is_verified = ( isset( $_POST['is_verified'] ) && $_POST['is_verified'] === 'true' ) ? '1' : '';

    if ( $is_verified ) {
        update_comment_meta( $comment_id, 'is_verified_buyer_manual', '1' );
    } else {
        delete_comment_meta( $comment_id, 'is_verified_buyer_manual' );
    }

    wp_send_json_success();
} );

add_action( 'admin_footer-edit-comments.php', function() { ?>
    <script type="text/javascript">
    jQuery(document).ready(function($){

        $(document).on('change', '.verified-buyer-checkbox', function(){
            var checkbox = $(this);
            var commentID = checkbox.data('id');

            $.post(ajaxurl, {
                action: 'save_verified_buyer',
                comment_id: commentID,
                is_verified: checkbox.is(':checked')
            });
        });

        var headerContent = '<label style="cursor:pointer;">' +
                            '<input type="checkbox" id="verified-buyer-checkall" /> ' +
                            'خریدار محصول' +
                            '</label>';
        $('th#manual_verified_buyer').html(headerContent);

        $(document).on('change', '#verified-buyer-checkall', function(){
            var status = $(this).is(':checked');
            $('.verified-buyer-checkbox').each(function(){
                $(this).prop('checked', status).trigger('change');
            });
        });

    });
    </script>
    <style>
        .verified-buyer-checkbox {
            transform: scale(1.2);
            cursor: pointer;
        }
        th#manual_verified_buyer {
            text-align: center;
            width: 120px;
        }
        td.column-manual_verified_buyer {
            text-align: center;
        }
    </style>
<?php });

add_filter( 'get_comment_author', function( $author, $comment_id, $comment ) {
    if ( get_comment_meta( $comment->comment_ID, 'is_verified_buyer_manual', true ) ) {
        $author .= ' <span class="verified-customer" style="color:green; font-weight:bold;">✔ خریدار محصول</span>';
    }
    return $author;
}, 10, 3 );

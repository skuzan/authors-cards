<?php
/**
 * Plugin Name: Authors Cards – Last Posts (iOS Light, Custom Authors)
 * Description: Seçilen yazarları açık renk iOS tarzı kartlarla listeler. Son yazı tarihine göre sıralar. Shortcode: [authors_cards include="user1,user2"]
 * Version: 1.4.0
 * Author: Atlas
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class Authors_Cards_Plugin {
    const VERSION = '1.4.0';
    const SLUG = 'authors-cards';

    public function __construct() {
        add_shortcode( 'authors_cards', [ $this, 'shortcode' ] );
        add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_assets' ] );
    }

    public function enqueue_assets() {
        wp_register_style( self::SLUG . '-styles', plugins_url( 'assets/authors-cards.css', __FILE__ ), [], self::VERSION );
        if ( is_singular() ) {
            global $post;
            if ( $post && has_shortcode( $post->post_content, 'authors_cards' ) ) {
                wp_enqueue_style( self::SLUG . '-styles' );
            }
        }
    }

    public function shortcode( $atts = [] ) {
        $atts = shortcode_atts([
            'posts_per_author' => 2,
            'include'          => '',   // kullanıcı login, slug veya ID
            'roles'            => 'author,editor,administrator',
            'avatar_size'      => 96,
        ], $atts, 'authors_cards' );

        // Kullanıcıları seç
        $users = [];
        if ( ! empty( $atts['include'] ) ) {
            $slugs = array_map( 'trim', explode( ',', $atts['include'] ) );
            foreach ( $slugs as $slug ) {
                if ( is_numeric( $slug ) ) {
                    $u = get_user_by( 'id', intval( $slug ) );
                } else {
                    $u = get_user_by( 'login', $slug );
                    if ( ! $u ) $u = get_user_by( 'slug', $slug );
                }
                if ( $u ) $users[] = $u;
            }
        } else {
            $roles = array_map( 'trim', explode( ',', $atts['roles'] ) );
            foreach ( $roles as $role ) {
                $role_users = get_users([
                    'role'    => $role,
                    'orderby' => 'display_name',
                    'order'   => 'ASC',
                    'fields'  => [ 'ID', 'display_name', 'user_nicename' ]
                ]);
                $users = array_merge( $users, $role_users );
            }
        }

        if ( empty( $users ) ) return '<p>Hiç yazar bulunamadı.</p>';

        // Son yazıya göre sırala
        $author_data = [];
        foreach ( $users as $user ) {
            $posts = get_posts([
                'author'         => $user->ID,
                'posts_per_page' => intval( $atts['posts_per_author'] ),
                'post_status'    => 'publish'
            ]);
            if ( empty( $posts ) ) continue;
            $author_data[] = [
                'user'      => $user,
                'posts'     => $posts,
                'last_date' => get_the_date( 'U', $posts[0] ),
            ];
        }
        usort( $author_data, fn($a,$b) => $b['last_date'] <=> $a['last_date'] );

        // Çıktı
        ob_start();
        echo '<div class="authors-cards ios-light">';
        foreach ( $author_data as $data ) {
            $u      = $data['user'];
            $posts  = $data['posts'];
            $name   = esc_html( $u->display_name );
            $alink  = esc_url( get_author_posts_url( $u->ID, $u->user_nicename ) );
            $avatar = get_avatar( $u->ID, $atts['avatar_size'], '', $name, [ 'class'=>'authors-cards__avatar' ] );

            echo '<section class="authors-cards__card">';
              echo '<div class="authors-cards__header">';
                echo '<div class="authors-cards__name"><a href="'.$alink.'">'.$name.'</a></div>';
                echo '<div class="authors-cards__avatar-wrap">'.$avatar.'</div>';
              echo '</div>';

              echo '<ul class="authors-cards__list">';
              foreach ( $posts as $p ) {
                  $title = esc_html( get_the_title( $p ) );
                  $perma = esc_url( get_permalink( $p ) );
                  $date  = esc_html( get_the_date( '', $p ) );
                  echo '<li class="authors-cards__item">';
                    echo '<a class="authors-cards__post" href="'.$perma.'">'.$title.'</a>';
                    echo '<div class="authors-cards__date">'.$date.'</div>';
                  echo '</li>';
              }
              echo '</ul>';
            echo '</section>';
        }
        echo '</div>';
        return ob_get_clean();
    }
}
new Authors_Cards_Plugin();
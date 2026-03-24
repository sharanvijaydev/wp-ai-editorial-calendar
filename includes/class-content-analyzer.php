<?php
/**
 * Content Analyzer — Calendar data, publishing stats, gap detection
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WAEC_Content_Analyzer {

    /**
     * Get all posts for the calendar view
     */
    public static function get_calendar_events( $start, $end ) {

        $settings   = get_option( 'waec_settings', array() );
        $post_types = isset( $settings['post_types'] ) ? $settings['post_types'] : array( 'post' );

        $posts = get_posts( array(
            'post_type'      => $post_types,
            'post_status'    => array( 'publish', 'future', 'draft', 'pending' ),
            'posts_per_page' => -1,
            'date_query'     => array(
                array(
                    'after'     => $start,
                    'before'    => $end,
                    'inclusive' => true,
                ),
            ),
            'orderby' => 'date',
            'order'   => 'ASC',
        ) );

        $events = array();

        $status_colors = array(
            'publish' => '#28a745',
            'future'  => '#007bff',
            'draft'   => '#6c757d',
            'pending' => '#ffc107',
        );

        foreach ( $posts as $post ) {

            $color = isset( $status_colors[ $post->post_status ] ) ? $status_colors[ $post->post_status ] : '#999';

            $categories = get_the_category( $post->ID );
            $cat_names  = ! empty( $categories ) ? wp_list_pluck( $categories, 'name' ) : array();

            $events[] = array(
                'id'              => $post->ID,
                'title'           => $post->post_title,
                'start'           => get_the_date( 'Y-m-d', $post ),
                'url'             => get_edit_post_link( $post->ID, 'raw' ),
                'backgroundColor' => $color,
                'borderColor'     => $color,
                'textColor'       => '#fff',
                'extendedProps'   => array(
                    'status'     => $post->post_status,
                    'post_type'  => $post->post_type,
                    'author'     => get_the_author_meta( 'display_name', $post->post_author ),
                    'categories' => implode( ', ', $cat_names ),
                    'word_count' => str_word_count( wp_strip_all_tags( $post->post_content ) ),
                    'edit_url'   => get_edit_post_link( $post->ID, 'raw' ),
                    'view_url'   => $post->post_status === 'publish' ? get_permalink( $post->ID ) : '',
                ),
            );
        }

        return $events;
    }

    /**
     * Get publishing statistics
     */
    public static function get_publishing_stats() {

        $cached = get_transient( 'waec_publishing_stats' );
        if ( false !== $cached ) return $cached;

        $settings   = get_option( 'waec_settings', array() );
        $post_types = isset( $settings['post_types'] ) ? $settings['post_types'] : array( 'post' );

        // Last 90 days of content
        $posts = get_posts( array(
            'post_type'      => $post_types,
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'date_query'     => array(
                array( 'after' => '90 days ago' ),
            ),
            'orderby' => 'date',
            'order'   => 'ASC',
        ) );

        $total = count( $posts );

        // Posts per week
        $weeks = array();
        foreach ( $posts as $p ) {
            $week = date( 'Y-W', strtotime( $p->post_date ) );
            $weeks[ $week ] = ( $weeks[ $week ] ?? 0 ) + 1;
        }

        $avg_per_week = count( $weeks ) > 0 ? round( $total / count( $weeks ), 1 ) : 0;

        // Publishing gaps (days with no content when expected)
        $days_with_posts = array();
        foreach ( $posts as $p ) {
            $day = date( 'Y-m-d', strtotime( $p->post_date ) );
            $days_with_posts[ $day ] = true;
        }

        // Find last publish date
        $last_publish = $total > 0 ? get_the_date( 'Y-m-d', end( $posts ) ) : '';
        $days_since   = $last_publish ? ( strtotime( 'today' ) - strtotime( $last_publish ) ) / DAY_IN_SECONDS : 0;

        // Drafts count
        $drafts = get_posts( array(
            'post_type'      => $post_types,
            'post_status'    => 'draft',
            'posts_per_page' => -1,
            'fields'         => 'ids',
        ) );

        // Scheduled count
        $scheduled = get_posts( array(
            'post_type'      => $post_types,
            'post_status'    => 'future',
            'posts_per_page' => -1,
            'fields'         => 'ids',
        ) );

        // Total published ever
        $all_published = wp_count_posts( $post_types[0] );
        $total_ever    = isset( $all_published->publish ) ? $all_published->publish : 0;

        // Category distribution
        $cat_counts = array();
        foreach ( $posts as $p ) {
            $cats = get_the_category( $p->ID );
            foreach ( $cats as $cat ) {
                $cat_counts[ $cat->name ] = ( $cat_counts[ $cat->name ] ?? 0 ) + 1;
            }
        }
        arsort( $cat_counts );

        // Weekly chart data (last 12 weeks)
        $chart_data = array();
        for ( $i = 11; $i >= 0; $i-- ) {
            $week_start = date( 'Y-W', strtotime( "-{$i} weeks" ) );
            $chart_data[] = array(
                'week'  => $week_start,
                'count' => $weeks[ $week_start ] ?? 0,
            );
        }

        $stats = array(
            'total_90_days'    => $total,
            'total_published'  => $total_ever,
            'avg_per_week'     => $avg_per_week,
            'days_since_last'  => intval( $days_since ),
            'last_published'   => $last_publish,
            'drafts_count'     => count( $drafts ),
            'scheduled_count'  => count( $scheduled ),
            'category_dist'    => array_slice( $cat_counts, 0, 10 ),
            'weekly_chart'     => $chart_data,
        );

        set_transient( 'waec_publishing_stats', $stats, 2 * HOUR_IN_SECONDS );

        return $stats;
    }

    /**
     * Get all existing content titles & categories for AI context
     */
    public static function get_content_summary() {

        $settings   = get_option( 'waec_settings', array() );
        $post_types = isset( $settings['post_types'] ) ? $settings['post_types'] : array( 'post' );

        $posts = get_posts( array(
            'post_type'      => $post_types,
            'post_status'    => 'publish',
            'posts_per_page' => 200,
            'orderby'        => 'date',
            'order'          => 'DESC',
        ) );

        $content_list = array();
        $categories   = array();

        foreach ( $posts as $i => $p ) {
            $cats = get_the_category( $p->ID );
            $cat_names = ! empty( $cats ) ? wp_list_pluck( $cats, 'name' ) : array( 'Uncategorized' );

            $content_list[] = ( $i + 1 ) . '. "' . $p->post_title . '" [' . implode( ', ', $cat_names ) . '] (' . get_the_date( 'M Y', $p ) . ')';

            foreach ( $cat_names as $cn ) {
                $categories[ $cn ] = ( $categories[ $cn ] ?? 0 ) + 1;
            }
        }

        return array(
            'content_text'  => implode( "\n", $content_list ),
            'total'         => count( $posts ),
            'categories'    => $categories,
        );
    }

    /**
     * Reschedule a post to a new date
     */
    public static function reschedule_post( $post_id, $new_date ) {

        $post = get_post( $post_id );
        if ( ! $post ) return new WP_Error( 'not_found', 'Post not found.' );

        $date_obj = date_create( $new_date );
        if ( ! $date_obj ) return new WP_Error( 'invalid_date', 'Invalid date format.' );

        $formatted = date_format( $date_obj, 'Y-m-d H:i:s' );
        $gmt       = get_gmt_from_date( $formatted );

        // Determine status
        $is_future = strtotime( $formatted ) > current_time( 'timestamp' );
        $new_status = $post->post_status;

        if ( $post->post_status === 'publish' && $is_future ) {
            $new_status = 'future';
        } elseif ( $post->post_status === 'future' && ! $is_future ) {
            $new_status = 'publish';
        }

        $result = wp_update_post( array(
            'ID'            => $post_id,
            'post_date'     => $formatted,
            'post_date_gmt' => $gmt,
            'post_status'   => $new_status,
        ), true );

        if ( is_wp_error( $result ) ) return $result;

        delete_transient( 'waec_publishing_stats' );

        return true;
    }

    /**
     * Create a draft post from a topic suggestion
     */
    public static function create_draft( $title, $category_name = '', $outline = '' ) {

        $post_data = array(
            'post_title'   => sanitize_text_field( $title ),
            'post_content' => '',
            'post_status'  => 'draft',
            'post_type'    => 'post',
            'post_author'  => get_current_user_id(),
        );

        // Build outline as content
        if ( ! empty( $outline ) ) {
            $lines   = explode( "\n", $outline );
            $content = '';
            foreach ( $lines as $line ) {
                $line = trim( $line );
                if ( empty( $line ) ) continue;
                // If starts with number or dash, treat as heading
                if ( preg_match( '/^(\d+[\.\)]\s*|[-•]\s*)(.+)/', $line, $m ) ) {
                    $content .= '<!-- wp:heading {"level":2} -->' . "\n";
                    $content .= '<h2 class="wp-block-heading">' . esc_html( trim( $m[2] ) ) . '</h2>' . "\n";
                    $content .= '<!-- /wp:heading -->' . "\n\n";
                    $content .= '<!-- wp:paragraph -->' . "\n";
                    $content .= '<p></p>' . "\n";
                    $content .= '<!-- /wp:paragraph -->' . "\n\n";
                }
            }
            $post_data['post_content'] = $content;
        }

        $post_id = wp_insert_post( $post_data, true );

        if ( is_wp_error( $post_id ) ) return $post_id;

        // Assign category
        if ( ! empty( $category_name ) ) {
            $term = get_term_by( 'name', $category_name, 'category' );
            if ( $term ) {
                wp_set_post_categories( $post_id, array( $term->term_id ) );
            } else {
                // Create category if it doesn't exist
                $new_term = wp_insert_term( $category_name, 'category' );
                if ( ! is_wp_error( $new_term ) ) {
                    wp_set_post_categories( $post_id, array( $new_term['term_id'] ) );
                }
            }
        }

        delete_transient( 'waec_publishing_stats' );

        return $post_id;
    }
}
<?php
/**
 * The Desktop Mode widgets, for the Dashboard too.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets\BuiltIn
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets\BuiltIn;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets\BuiltIn;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets\Registry;

/**
 * Recent Comments, Clock, Sticky Note, Drafts, Scheduled, Awaiting Moderation, Calendar,
 * Updates, Today, World Clock and Publishing: what a desktop offers (desktop-mode/widgets.js).
 * All but Recent Comments are Pro: registered here, drawn by Pro (Widgets/Desktop.php).
 */
final class Desktop {

	/** The one of them a site without Pro can use. */
	const FREE = array( 'recent-comments' );

	/**
	 * @param Registry $registry The registry.
	 * @return void
	 */
	public static function register( Registry $registry ): void {
		$widgets = array(
			'recent-comments'     => array( __( 'Recent Comments', 'adminify' ), __( 'The latest comments on the site.', 'adminify' ), 'message-square', 4, 'edit_posts' ),
			'clock'               => array( __( 'Clock', 'adminify' ), __( 'The site’s time and date.', 'adminify' ), 'clock', 3, 'read' ),
			'sticky-note'         => array( __( 'Sticky Note', 'adminify' ), __( 'A note on coloured paper.', 'adminify' ), 'sticky-note', 3, 'read' ),
			'drafts'              => array( __( 'Drafts', 'adminify' ), __( 'Your unfinished posts, click one to open it.', 'adminify' ), 'pencil-line', 4, 'edit_posts' ),
			'scheduled'           => array( __( 'Scheduled', 'adminify' ), __( 'Posts waiting for their date.', 'adminify' ), 'calendar-clock', 4, 'edit_posts' ),
			'awaiting-moderation' => array( __( 'Awaiting Moderation', 'adminify' ), __( 'Comments waiting to be approved.', 'adminify' ), 'message-square-warning', 4, 'moderate_comments' ),
			'calendar'            => array( __( 'Calendar', 'adminify' ), __( 'This month, with today picked out.', 'adminify' ), 'calendar', 3, 'read' ),
			'updates'             => array( __( 'Updates', 'adminify' ), __( 'How many plugins, themes and core updates are waiting.', 'adminify' ), 'refresh-cw', 3, 'update_plugins' ),
			'today'               => array( __( 'Today', 'adminify' ), __( 'The date, large, and what is scheduled next.', 'adminify' ), 'calendar-days', 3, 'read' ),
			'world-clock'         => array( __( 'World Clock', 'adminify' ), __( 'The site’s time beside London, New York and Tokyo.', 'adminify' ), 'globe', 6, 'read' ),
			'publishing'          => array( __( 'Publishing', 'adminify' ), __( 'Posts published each day this week, as bars.', 'adminify' ), 'chart-column', 4, 'read' ),
		);

		foreach ( $widgets as $slug => list( $title, $description, $icon, $span, $capability ) ) {
			$fields = array();
			if ( 'sticky-note' === $slug ) {
				$fields = array(
					'content' => array(
						'type'  => 'textarea',
						'label' => __( 'Note', 'adminify' ),
					),
					'paper'   => array(
						'type'    => 'select',
						'label'   => __( 'Paper colour', 'adminify' ),
						'default' => 'yellow',
						'options' => array(
							'yellow' => __( 'Yellow', 'adminify' ),
							'pink'   => __( 'Pink', 'adminify' ),
							'blue'   => __( 'Blue', 'adminify' ),
							'green'  => __( 'Green', 'adminify' ),
							'purple' => __( 'Purple', 'adminify' ),
						),
					),
				);
			}

			$registry->register(
				'adminify/' . $slug,
				array(
					'title'        => $title,
					'description'  => $description,
					'icon'         => $icon,
					'pro'          => ! in_array( $slug, self::FREE, true ),
					'capability'   => $capability,
					'default_span' => $span,
					'fields'       => $fields,
					'render'       => in_array( $slug, self::FREE, true ) ? array( self::class, 'recent_comments' ) : BuiltIn::pro( 'adminify/' . $slug ),
				)
			);
		}
	}

	/**
	 * @param array<string, mixed> $settings Settings.
	 * @param array<string, mixed> $ctx      Render context.
	 * @return string
	 */
	public static function recent_comments( array $settings, array $ctx ): string {
		return BuiltIn::card( 'recent-comments', $settings, $ctx, self::comments( 'approve', 4 ) );
	}

	/**
	 * Comments of one status, each a link to edit it.
	 *
	 * @param string $status approve or hold.
	 * @param int    $number How many.
	 * @return string
	 */
	public static function comments( string $status, int $number ): string {
		$rows = array();
		foreach ( get_comments(
			array(
				'status' => $status,
				'number' => $number,
			)
		) as $comment ) {
			$rows[] = sprintf(
				'<li><a href="%1$s"><strong>%2$s</strong> %3$s</a></li>',
				esc_url( admin_url( 'comment.php?action=editcomment&c=' . (int) $comment->comment_ID ) ),
				esc_html( $comment->comment_author ),
				esc_html( mb_substr( wp_strip_all_tags( $comment->comment_content ), 0, 90 ) )
			);
		}

		return self::list( $rows );
	}

	/**
	 * @param array<int, string> $rows Escaped list items.
	 * @return string
	 */
	public static function list( array $rows ): string {
		return $rows ? '<ul class="pxlbsadminify-desk-list">' . implode( '', $rows ) . '</ul>' : BuiltIn::note( __( 'Nothing here yet.', 'adminify' ) );
	}
}

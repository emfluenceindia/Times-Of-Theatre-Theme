<?php
/**
 * YouTube playlists: [tot_youtube_playlists] shortcode.
 *
 * Shows the latest videos of each group as a grid of thumbnails with titles,
 * under the group's name, with a "Show more" button. Groups, in order:
 *
 * - "latest": the channel's newest uploads; Show more opens the channel's
 *   Videos page on YouTube.
 * - A playlist ID: that playlist, titled as on YouTube; Show more opens the
 *   playlist on YouTube.
 * - "other": uploads that are in none of the listed playlists; there is no
 *   YouTube page for these, so Show more reveals the rest in place.
 *
 * Data comes from the YouTube Data API (key: YOUTUBE_DATA_API) and is cached;
 * if YouTube cannot be reached the last good copy is shown.
 *
 * Usage: [tot_youtube_playlists] (latest, the playlists defined in
 * functions.php, other) or [tot_youtube_playlists ids="latest,PLxxx,other" count="4"].
 *
 * @package timesoftheatre
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * How long fetched playlist data is reused before asking YouTube again.
 */
const TIMESOFTHEATRE_YT_CACHE_TTL = 6 * HOUR_IN_SECONDS;

/**
 * Calls a YouTube Data API v3 endpoint.
 *
 * @param string $endpoint Endpoint name, for example "playlistItems".
 * @param array  $args     Query arguments (the API key is added).
 * @return array|WP_Error Decoded response.
 */
function timesoftheatre_yt_request( $endpoint, $args ) {
	if ( ! defined( 'YOUTUBE_DATA_API' ) || ! YOUTUBE_DATA_API ) {
		return new WP_Error( 'timesoftheatre_yt_no_key', 'YOUTUBE_DATA_API is not defined.' );
	}

	$url      = add_query_arg( array_merge( $args, array( 'key' => YOUTUBE_DATA_API ) ), 'https://www.googleapis.com/youtube/v3/' . $endpoint );
	$response = wp_remote_get( $url, array( 'timeout' => 15 ) );

	if ( is_wp_error( $response ) ) {
		return $response;
	}

	$body = json_decode( wp_remote_retrieve_body( $response ), true );

	if ( 200 !== wp_remote_retrieve_response_code( $response ) || ! is_array( $body ) ) {
		$message = isset( $body['error']['message'] ) ? $body['error']['message'] : 'Unexpected response.';

		return new WP_Error( 'timesoftheatre_yt_api', $message );
	}

	return $body;
}

/**
 * Fetches a playlist's title and all its public videos, newest first.
 *
 * @param string $playlist_id Playlist ID.
 * @return array|WP_Error array( 'title' => string, 'videos' => array of id/title/thumb/published ).
 */
function timesoftheatre_yt_fetch_playlist( $playlist_id ) {
	$meta = timesoftheatre_yt_request(
		'playlists',
		array(
			'part' => 'snippet',
			'id'   => $playlist_id,
		)
	);

	if ( is_wp_error( $meta ) ) {
		return $meta;
	}

	if ( empty( $meta['items'][0]['snippet']['title'] ) ) {
		return new WP_Error( 'timesoftheatre_yt_not_found', 'Playlist not found: ' . $playlist_id );
	}

	$videos = array();
	$token  = '';

	// 50 items per page; stop after 20 pages as a safety net.
	for ( $page = 0; $page < 20; $page++ ) {
		$args = array(
			'part'       => 'snippet,contentDetails,status',
			'playlistId' => $playlist_id,
			'maxResults' => 50,
		);

		if ( $token ) {
			$args['pageToken'] = $token;
		}

		$items = timesoftheatre_yt_request( 'playlistItems', $args );

		if ( is_wp_error( $items ) ) {
			return $items;
		}

		foreach ( (array) $items['items'] as $item ) {
			// Private and deleted videos stay in playlists but cannot be watched.
			if ( 'public' !== ( $item['status']['privacyStatus'] ?? '' ) || empty( $item['contentDetails']['videoPublishedAt'] ) ) {
				continue;
			}

			$thumbs = $item['snippet']['thumbnails'] ?? array();
			$thumb  = $thumbs['high'] ?? $thumbs['medium'] ?? $thumbs['default'] ?? null;

			$videos[] = array(
				'id'        => $item['contentDetails']['videoId'],
				'title'     => $item['snippet']['title'],
				'thumb'     => $thumb ? $thumb['url'] : '',
				'published' => $item['contentDetails']['videoPublishedAt'],
			);
		}

		$token = $items['nextPageToken'] ?? '';

		if ( ! $token ) {
			break;
		}
	}

	usort(
		$videos,
		function ( $a, $b ) {
			return strcmp( $b['published'], $a['published'] );
		}
	);

	return array(
		'title'  => $meta['items'][0]['snippet']['title'],
		'videos' => $videos,
	);
}

/**
 * Returns a playlist's data from the cache, refreshing it when it expires.
 *
 * A copy of the last successful fetch is kept without expiry, so a YouTube
 * outage or quota error shows slightly old videos instead of nothing.
 *
 * @param string $playlist_id Playlist ID.
 * @return array|null Playlist data, or null if it has never been fetched.
 */
function timesoftheatre_yt_playlist( $playlist_id ) {
	$key  = 'tot_yt_pl_' . md5( $playlist_id );
	$data = get_transient( $key );

	if ( false !== $data ) {
		return $data;
	}

	$data = timesoftheatre_yt_fetch_playlist( $playlist_id );

	if ( is_wp_error( $data ) ) {
		$stale = get_option( $key . '_last', null );

		// Retry in 15 minutes rather than on every page view.
		set_transient( $key, $stale, 15 * MINUTE_IN_SECONDS );

		return $stale;
	}

	set_transient( $key, $data, TIMESOFTHEATRE_YT_CACHE_TTL );
	update_option( $key . '_last', $data, false );

	return $data;
}

/**
 * Returns the ID of the channel's "uploads" playlist (all its public videos).
 *
 * @return string Empty if YOUTUBE_CHANNEL_ID is not defined.
 */
function timesoftheatre_yt_uploads_playlist_id() {
	// A channel's uploads playlist is its ID with the "UC" prefix swapped for "UU".
	return defined( 'YOUTUBE_CHANNEL_ID' ) ? 'UU' . substr( YOUTUBE_CHANNEL_ID, 2 ) : '';
}

/**
 * Resolves the shortcode's group list into renderable groups.
 *
 * @param string[] $ids Group tokens: "latest", "other" or playlist IDs.
 * @return array[] Each: title, videos, list (playlist ID for video links, or
 *                 ''), more_url (YouTube page for Show more, or '' to reveal
 *                 the remaining videos in place).
 */
function timesoftheatre_yt_groups( $ids ) {
	$uploads_id = timesoftheatre_yt_uploads_playlist_id();
	$uploads    = $uploads_id ? timesoftheatre_yt_playlist( $uploads_id ) : null;
	$channel    = defined( 'YOUTUBE_CHANNEL_ID' ) ? 'https://www.youtube.com/channel/' . rawurlencode( YOUTUBE_CHANNEL_ID ) . '/videos' : '';
	$groups     = array();
	$listed     = array();

	foreach ( $ids as $id ) {
		if ( 'latest' === $id ) {
			$groups[ $id ] = array(
				'title'    => __( 'Latest Uploads', 'timesoftheatre' ),
				'videos'   => $uploads ? $uploads['videos'] : array(),
				'list'     => '',
				'more_url' => $channel,
			);
		} elseif ( 'other' === $id ) {
			$groups[ $id ] = null; // Filled in once every listed playlist is known.
		} else {
			$playlist = timesoftheatre_yt_playlist( $id );

			if ( ! $playlist ) {
				continue;
			}

			foreach ( $playlist['videos'] as $video ) {
				$listed[ $video['id'] ] = true;
			}

			$groups[ $id ] = array(
				'title'    => $playlist['title'],
				'videos'   => $playlist['videos'],
				'list'     => $id,
				'more_url' => 'https://www.youtube.com/playlist?list=' . rawurlencode( $id ),
			);
		}
	}

	if ( array_key_exists( 'other', $groups ) ) {
		$groups['other'] = array(
			'title'    => __( 'Other', 'timesoftheatre' ),
			'videos'   => array_values(
				array_filter(
					$uploads ? $uploads['videos'] : array(),
					function ( $video ) use ( $listed ) {
						return empty( $listed[ $video['id'] ] );
					}
				)
			),
			'list'     => '',
			'more_url' => '',
		);
	}

	return $groups;
}

/**
 * Renders the [tot_youtube_playlists] shortcode.
 *
 * @param array $atts Shortcode attributes: ids (comma-separated), count.
 * @return string
 */
function timesoftheatre_yt_playlists_shortcode( $atts ) {
	$defaults = array_filter(
		array(
			'latest',
			defined( 'TOTCAST_PLAYLIST_ID' ) ? TOTCAST_PLAYLIST_ID : '',
			defined( 'MONK_PLAYLIST_ID' ) ? MONK_PLAYLIST_ID : '',
			defined( 'AUDIO_PLAYLIST_ID' ) ? AUDIO_PLAYLIST_ID : '',
			defined( 'ADDA_PLAYLIST_ID' ) ? ADDA_PLAYLIST_ID : '',
			'other',
		)
	);

	$atts  = shortcode_atts(
		array(
			'ids'   => implode( ',', $defaults ),
			'count' => 4,
		),
		$atts,
		'tot_youtube_playlists'
	);
	$ids   = array_filter( array_map( 'trim', explode( ',', $atts['ids'] ) ) );
	$count = max( 1, (int) $atts['count'] );

	ob_start();

	foreach ( timesoftheatre_yt_groups( $ids ) as $group_key => $group ) {
		if ( empty( $group['videos'] ) ) {
			continue;
		}

		$has_more = count( $group['videos'] ) > $count;
		$reveal   = $has_more && ! $group['more_url'];
		$grid_id  = 'yt-grid-' . sanitize_html_class( $group_key );
		$shown    = $reveal ? $group['videos'] : array_slice( $group['videos'], 0, $count );
		?>
		<div class="yt-playlist">
			<h3 class="yt-playlist__title"><?php echo esc_html( $group['title'] ); ?></h3>

			<ul class="yt-grid" id="<?php echo esc_attr( $grid_id ); ?>">
				<?php
				foreach ( $shown as $index => $video ) :
					$url = 'https://www.youtube.com/watch?v=' . rawurlencode( $video['id'] );

					if ( $group['list'] ) {
						$url .= '&list=' . rawurlencode( $group['list'] );
					}
					?>
					<li<?php echo $index >= $count ? ' hidden' : ''; ?>>
						<a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener noreferrer">
							<span class="yt-grid__thumb"><img src="<?php echo esc_url( $video['thumb'] ); ?>" alt="" width="480" height="270" loading="lazy" decoding="async"></span>
							<span class="yt-grid__title"><?php echo esc_html( $video['title'] ); ?></span>
							<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'timesoftheatre' ); ?></span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>

			<?php if ( $has_more ) : ?>
				<div class="wp-block-buttons tot-cta">
					<div class="wp-block-button">
						<?php if ( $reveal ) : ?>
							<button type="button" class="wp-block-button__link yt-more-toggle" aria-controls="<?php echo esc_attr( $grid_id ); ?>" aria-expanded="false">
								<?php esc_html_e( 'Show more', 'timesoftheatre' ); ?>
							</button>
						<?php else : ?>
							<a class="wp-block-button__link" href="<?php echo esc_url( $group['more_url'] ); ?>" target="_blank" rel="noopener noreferrer">
								<?php esc_html_e( 'Show more', 'timesoftheatre' ); ?>
								<span class="screen-reader-text"><?php echo esc_html( sprintf( /* translators: %s: group name. */ __( 'from %s on YouTube (opens in a new tab)', 'timesoftheatre' ), $group['title'] ) ); ?></span>
							</a>
						<?php endif; ?>
					</div>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	$html = trim( ob_get_clean() );

	return $html ? '<div class="yt-playlists">' . $html . '</div>' : '';
}
add_shortcode( 'tot_youtube_playlists', 'timesoftheatre_yt_playlists_shortcode' );

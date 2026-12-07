<?php
/**
 * The live chat's REST endpoint.
 *
 * @package Diromax\Portal
 */

declare( strict_types = 1 );

namespace Diromax\Portal\Portal;

use Diromax\Portal\Data\CaseRecord;
use Diromax\Portal\Plugin;
use Diromax\Portal\Service\Errors;
use Diromax\Portal\Service\MessageService;
use Diromax\Portal\Support\Ids;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * The chat of a case, for the portal and the staff screens (spec 31):
 *   GET  /wp-json/diromax-portal/v1/chat/{case}?after=ID&active=1  new messages, read marks, unread count
 *   POST /wp-json/diromax-portal/v1/chat/{case}                    write a message (body)
 *   POST /wp-json/diromax-portal/v1/chat/{case}/away               the chat left the screen
 *
 * Only for a signed-in person who may see the case; a case they may not
 * see answers like a missing one. The REST cookie check needs the
 * wp_rest nonce (X-WP-Nonce, or _wpnonce in the body of the beacon a page
 * sends as it closes), so another site cannot post in their name.
 * Writing goes through MessageService, which checks the role and limits
 * the rate; reading is limited per person too. The answers are never
 * cached.
 */
final class ChatApi {

	/** Reads per person per window: a chat asks every few seconds. */
	private const READS = 1200;

	/** Read window, seconds. */
	private const WINDOW = HOUR_IN_SECONDS;

	/** Route of a case's chat. */
	private const ROUTE = '/chat/(?P<case>[a-f0-9]{24})';

	/**
	 * Constructor.
	 *
	 * @param Plugin $app Object graph.
	 */
	public function __construct( private readonly Plugin $app ) {}

	/**
	 * Register.
	 */
	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
	}

	/**
	 * URL of a case's chat endpoint.
	 *
	 * @param CaseRecord $client_case Case.
	 * @return string
	 */
	public static function url( CaseRecord $client_case ): string {
		return rest_url( Webhooks::NAMESPACE . '/chat/' . $client_case->public_id );
	}

	/**
	 * URL a chat calls when it leaves the screen.
	 *
	 * @param CaseRecord $client_case Case.
	 * @return string
	 */
	public static function away_url( CaseRecord $client_case ): string {
		return rest_url( Webhooks::NAMESPACE . '/chat/' . $client_case->public_id . '/away' );
	}

	/**
	 * The routes.
	 */
	public function routes(): void {
		register_rest_route(
			Webhooks::NAMESPACE,
			self::ROUTE,
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'read' ),
					'permission_callback' => array( $this, 'allowed' ),
					'args'                => array(
						'after'  => array(
							'type'              => 'integer',
							'minimum'           => 0,
							'default'           => 0,
							'sanitize_callback' => 'absint',
						),
						'active' => array(
							'type'    => 'boolean',
							'default' => false,
						),
					),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'write' ),
					'permission_callback' => array( $this, 'allowed' ),
					'args'                => array(
						'body' => array(
							'type'      => 'string',
							'required'  => true,
							'maxLength' => MessageService::MAX_LENGTH * 4,
						),
					),
				),
			)
		);
		register_rest_route(
			Webhooks::NAMESPACE,
			self::ROUTE . '/away',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'away' ),
				'permission_callback' => array( $this, 'allowed' ),
			)
		);
	}

	/**
	 * May the signed-in person use this case's chat?
	 *
	 * @param WP_REST_Request $request Request.
	 * @return true|WP_Error
	 */
	public function allowed( WP_REST_Request $request ): bool|WP_Error {
		$user = get_current_user_id();

		if ( $user <= 0 ) {
			return new WP_Error( 'rest_forbidden', __( 'צריך להתחבר מחדש.', 'diromax-portal' ), array( 'status' => 401 ) );
		}

		if ( null === $this->find( $request, $user ) ) {
			return self::missing();
		}

		return true;
	}

	/**
	 * New messages since the last one the chat shows.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function read( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$user        = get_current_user_id();
		$client_case = $this->find( $request, $user );

		if ( null === $client_case ) {
			return self::missing();
		}

		if ( ! $this->app->limiter->attempt( 'chat_read', (string) $user, self::READS, self::WINDOW ) ) {
			return new WP_Error( 'dx_rate_limited', __( 'יותר מדי בקשות. נסו שוב מאוחר יותר.', 'diromax-portal' ), array( 'status' => 429 ) );
		}

		$staff = $this->app->policy->can_manage_case( $user, $client_case );
		$live  = ( new MessageService( $this->app ) )->live( $client_case, $user, $staff, absint( $request->get_param( 'after' ) ), true === $request->get_param( 'active' ) );

		return self::respond( $live, 200 );
	}

	/**
	 * The chat left the person's screen: email them again from now on.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function away( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$user        = get_current_user_id();
		$client_case = $this->find( $request, $user );

		if ( null === $client_case ) {
			return self::missing();
		}

		if ( ! $this->app->limiter->attempt( 'chat_read', (string) $user, self::READS, self::WINDOW ) ) {
			return new WP_Error( 'dx_rate_limited', __( 'יותר מדי בקשות. נסו שוב מאוחר יותר.', 'diromax-portal' ), array( 'status' => 429 ) );
		}

		( new MessageService( $this->app ) )->away( $client_case, $user );

		return self::respond( array( 'away' => true ), 200 );
	}

	/**
	 * Write a message: a client to the project manager, staff to the clients.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function write( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$user        = get_current_user_id();
		$client_case = $this->find( $request, $user );

		if ( null === $client_case ) {
			return self::missing();
		}

		$staff   = $this->app->policy->can_manage_case( $user, $client_case );
		$service = new MessageService( $this->app );
		$body    = sanitize_textarea_field( (string) $request->get_param( 'body' ) );
		$id      = $staff ? $service->reply( $client_case, $user, $body ) : $service->post( $client_case, $user, $body );

		if ( $id instanceof WP_Error ) {
			return self::refused( $id );
		}

		return self::respond( array( 'message' => $service->one( $client_case, $id, $user, $staff ) ), 201 );
	}

	/**
	 * The case named in the route, when the person may see it.
	 *
	 * @param WP_REST_Request $request Request.
	 * @param int             $user    Person.
	 * @return CaseRecord|null
	 */
	private function find( WP_REST_Request $request, int $user ): ?CaseRecord {
		$id          = (string) $request->get_param( 'case' );
		$client_case = Ids::is_public_id( $id ) ? $this->app->cases->find_by_public_id( $id ) : null;

		return null !== $client_case && $this->app->policy->can_view_case( $user, $client_case ) ? $client_case : null;
	}

	/**
	 * Why a message was not saved, in words the screen can show.
	 *
	 * @param WP_Error $error From MessageService.
	 * @return WP_Error
	 */
	private static function refused( WP_Error $error ): WP_Error {
		$field = Errors::fields( $error )['body'] ?? '';

		return match ( true ) {
			'dx_rate_limited' === $error->get_error_code() => new WP_Error( 'dx_rate_limited', $error->get_error_message(), array( 'status' => 429 ) ),
			/* translators: %d: maximum length. */
			'too_long' === $field                          => new WP_Error( 'dx_invalid', sprintf( __( 'ההודעה ארוכה מדי: עד %d תווים.', 'diromax-portal' ), MessageService::MAX_LENGTH ), array( 'status' => 400 ) ),
			'' !== $field                                  => new WP_Error( 'dx_invalid', __( 'צריך לכתוב משהו בהודעה.', 'diromax-portal' ), array( 'status' => 400 ) ),
			'dx_forbidden' === $error->get_error_code()    => new WP_Error( 'dx_forbidden', __( 'אי אפשר לכתוב בתיק הזה.', 'diromax-portal' ), array( 'status' => 403 ) ),
			'dx_not_found' === $error->get_error_code()    => self::missing(),
			default                                        => new WP_Error( 'dx_failed', __( 'ההודעה לא נשמרה. נסו שוב.', 'diromax-portal' ), array( 'status' => 500 ) ),
		};
	}

	/**
	 * A case that is not there, or not the person's.
	 *
	 * @return WP_Error
	 */
	private static function missing(): WP_Error {
		return new WP_Error( 'dx_not_found', __( 'לא נמצא.', 'diromax-portal' ), array( 'status' => 404 ) );
	}

	/**
	 * A JSON answer no cache keeps.
	 *
	 * @param array<string, mixed> $data   Data.
	 * @param int                  $status HTTP status.
	 * @return WP_REST_Response
	 */
	private static function respond( array $data, int $status ): WP_REST_Response {
		$response = new WP_REST_Response( $data, $status );
		$response->header( 'Cache-Control', 'private, no-store, max-age=0' );

		return $response;
	}
}

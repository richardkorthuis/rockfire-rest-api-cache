<?php
/**
 * A route rule together with the layer that produced it.
 *
 * @since 1.0.0
 *
 * @package Rockfire_Rest_Api_Cache
 */

namespace Rockfire\Rest_Api_Cache\Config;

use Rockfire\Rest_Api_Cache\Read_Only_Trait;

defined( 'ABSPATH' ) || exit;

/**
 * One entry of {@see Config::route_rules()}.
 *
 * The properties are private and read as `$effective->rule` through {@see Read_Only_Trait}.
 *
 * @since 1.0.0
 *
 * @property-read Route_Rule $rule   The effective rule.
 * @property-read string     $source `default`, `settings`, `constant` or `filter`.
 */
final class Effective_Rule {

	use Read_Only_Trait;

	public const SOURCE_DEFAULT  = 'default';
	public const SOURCE_SETTINGS = 'settings';
	public const SOURCE_CONSTANT = 'constant';
	public const SOURCE_FILTER   = 'filter';

	/**
	 * The effective rule.
	 *
	 * @var Route_Rule
	 */
	private Route_Rule $rule;

	/**
	 * `default`, `settings`, `constant` or `filter`.
	 *
	 * @var string
	 */
	private string $source;

	/**
	 * Constructor.
	 *
	 * @param Route_Rule $rule   The effective rule.
	 * @param string     $source `default`, `settings`, `constant` or `filter`.
	 */
	public function __construct( Route_Rule $rule, string $source ) {
		$this->rule   = $rule;
		$this->source = $source;
	}
}

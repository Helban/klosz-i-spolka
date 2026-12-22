<?php
/**
 * Plugin Name:       Klosz i Spółka: katalog
 * Description:       Lamps and finished projects the owner adds in the dashboard, with a filtered catalogue. The theme shows them through this plugin's blocks.
 * Version:           0.1.0
 * Requires at least: 7.0
 * Requires PHP:      8.1
 * Author:            Adam Kramarczyk
 * Author URI:        https://helban.dev
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       klosz-katalog
 * Domain Path:       /languages
 * Update URI:        false
 *
 * @package Klosz
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/autoload.php';

( new Klosz\Plugin( __FILE__ ) )->register();

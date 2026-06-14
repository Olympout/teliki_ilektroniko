<?php
/**
 * The base configuration for WordPress
 *
 * The wp-config.php creation script uses this file during the installation.
 * You don't have to use the web site, you can copy this file to "wp-config.php"
 * and fill in the values.
 *
 * This file contains the following configurations:
 *
 * * Database settings
 * * Secret keys
 * * Database table prefix
 * * Localized language
 * * ABSPATH
 *
 * @link https://wordpress.org/support/article/editing-wp-config-php/
 *
 * @package WordPress
 */

// ** Database settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define( 'DB_NAME', 'local' );

/** Database username */
define( 'DB_USER', 'root' );

/** Database password */
define( 'DB_PASSWORD', 'root' );

/** Database hostname */
define( 'DB_HOST', 'localhost' );

/** Database charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8' );

/** The database collate type. Don't change this if in doubt. */
define( 'DB_COLLATE', '' );

/**#@+
 * Authentication unique keys and salts.
 *
 * Change these to different unique phrases! You can generate these using
 * the {@link https://api.wordpress.org/secret-key/1.1/salt/ WordPress.org secret-key service}.
 *
 * You can change these at any point in time to invalidate all existing cookies.
 * This will force all users to have to log in again.
 *
 * @since 2.6.0
 */
define( 'AUTH_KEY',          '0$w~0ANyl+#n#>v.0n0o,b31`~XAI)QAz-R&|4b51#XrAF,%NF)dG/rK.KWFr<F0' );
define( 'SECURE_AUTH_KEY',   'sH&1Kn`Zee8,[QGjr/ J,4!pJXYa_ce.Hm.An`WQj~R3#R7D2~)Jvv2OMN6so3~s' );
define( 'LOGGED_IN_KEY',     '+Zq)7x:LC),em;: ,[(XRE cDUVr<AlYZB6K$~S[od0d&+5;W<FbdHQtm=rP|FeD' );
define( 'NONCE_KEY',         ';y@GnA1QuMhjj~6DWeOi+qtc_)Pc{Lm!yzY18HxbF`CM[fI&pFCuRFrw^(:IWxpg' );
define( 'AUTH_SALT',         '~8ic~iI_+O^oqCUT(+o1v9#$B!{>qYgcC!/L9W)|z8u-i;HHmW1mT??lL2#m/C.9' );
define( 'SECURE_AUTH_SALT',  '6/Ou2Tpf39eK.`];+la`5o_5(:*b<PyjqL?|1Q21pKG$oJ=/7&kN~4IQ|8&vMwCe' );
define( 'LOGGED_IN_SALT',    '50 #%(p^6pUAbMWt]Ubn$y^pjSXzCF_,%}G|_k+|0*+SEZ0LF7+%-u^$+cT2ox@n' );
define( 'NONCE_SALT',        '{^^vy lz?5ri2DkAV!nmdsZ*;Fy0Pns;aj|^hEY3+X3;R(B<OI8l|jWFHJrCC:^2' );
define( 'WP_CACHE_KEY_SALT', 'pVgn2o=:lRVPUs3{gZwJ<K=?:DB//?,lm54Nf g4hQRRC[1wzNLW K N+Mq`^.B2' );
define('ANTHROPIC_API_KEY', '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');

/**#@-*/

/**
 * WordPress database table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 */
$table_prefix = 'wp_';


/* Add any custom values between this line and the "stop editing" line. */



/**
 * For developers: WordPress debugging mode.
 *
 * Change this to true to enable the display of notices during development.
 * It is strongly recommended that plugin and theme developers use WP_DEBUG
 * in their development environments.
 *
 * For information on other constants that can be used for debugging,
 * visit the documentation.
 *
 * @link https://wordpress.org/support/article/debugging-in-wordpress/
 */
if ( ! defined( 'WP_DEBUG' ) ) {
	define( 'WP_DEBUG', true );
}

define( 'WP_ENVIRONMENT_TYPE', 'local' );
define( 'WP_DEBUG_LOG', true );
define( 'WP_DEBUG_DISPLAY', false );
/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';

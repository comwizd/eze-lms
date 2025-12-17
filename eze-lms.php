<?php
/**
 * Plugin Name: EzE LMS
 * Description: Custom LMS for ezenursingexamquestions.com.
 * Version: 0.1.0
 * Author: Dior Otto
 * Text Domain: eze-lms
 */

    if ( ! defined( 'ABSPATH' ) ) exit;

    define( 'EZE_LMS_VERSION', '0.1.0' );
    define( 'EZE_LMS_DIR', plugin_dir_path( __FILE__ ) );
    define( 'EZE_LMS_URL', plugin_dir_url( __FILE__ ) );
    define('EZE_LMS_PATH', plugin_dir_path(__FILE__));

    
    spl_autoload_register( function( $class ) {
        if ( strpos( $class, 'EZE_LMS\\' ) !== 0 ) return;
        $rel = str_replace('\\', '/', substr( $class, strlen('EZE_LMS\\') ) );
        $path = EZE_LMS_DIR . 'includes/' . $rel . '.php';
        if ( file_exists( $path ) ) require_once $path;
    });
    
    add_action( 'plugins_loaded', function(){
        load_plugin_textdomain( 'eze-lms', false, dirname( plugin_basename(__FILE__) ) . '/languages' );
        $core = new EZE_LMS\Core();
        $core->run();
    });

?>
<?php
/**
 * This is automatically added by Prime Mover to the must use plugins directory. This code will only run when doing export process with Prime Mover. This will be deleted automatically when plugin is deactivated.
 */

if (defined('PRIME_MOVER_OVERRIDE_PLUGIN_MANAGER') && PRIME_MOVER_OVERRIDE_PLUGIN_MANAGER) {
    return;
}

if (!defined('PRIME_MOVER_DEFAULT_FREE_BASENAME')) {
    define('PRIME_MOVER_DEFAULT_FREE_BASENAME', 'prime-mover/prime-mover.php');
}

if (!defined('PRIME_MOVER_DEFAULT_PRO_BASENAME')) {
    define('PRIME_MOVER_DEFAULT_PRO_BASENAME', 'prime-mover-pro/prime-mover.php');
}

const PRIME_MOVER_CORE_EXPORT_PROCESSES = ['prime_mover_process_export', 'prime_mover_monitor_export_progress', 'prime_mover_shutdown_export_process'];
const PRIME_MOVER_CORE_UPLOAD_PROCESSES = ['prime_mover_process_uploads'];

if (primeMoverMaybeLoadPluginManager()) {    
  
    add_filter('site_option_active_sitewide_plugins', 'loadOnlyPrimeMoverPlugin');    
    add_filter('option_active_plugins', 'loadOnlyPrimeMoverPlugin');     
    
    function loadOnlyPrimeMoverPlugin($plugins)
    {        
        $required = [PRIME_MOVER_DEFAULT_PRO_BASENAME, PRIME_MOVER_DEFAULT_FREE_BASENAME];
        
        if ('site_option_active_sitewide_plugins' === current_filter()) {            
            $plugins = array_filter(
                $plugins,
                function ($key) use ($required) {
                    return in_array($key, $required);
                },
                ARRAY_FILTER_USE_KEY
                );
        }
        
        if ('option_active_plugins' === current_filter()) {
            $plugins = array_filter($plugins, function($plugin) {
                return (in_array($plugin, [PRIME_MOVER_DEFAULT_PRO_BASENAME, PRIME_MOVER_DEFAULT_FREE_BASENAME]));
            });
        }
        
        if (defined('PRIME_MOVER_PLUGIN_MANAGER_LOG') && PRIME_MOVER_PLUGIN_MANAGER_LOG && file_exists(PRIME_MOVER_PLUGIN_MANAGER_LOG)) {
            file_put_contents(PRIME_MOVER_PLUGIN_MANAGER_LOG, "Filtered plugins in export mode." . PHP_EOL, FILE_APPEND | LOCK_EX);
            file_put_contents(PRIME_MOVER_PLUGIN_MANAGER_LOG, print_r($plugins, true)  . PHP_EOL, FILE_APPEND | LOCK_EX);
        } 
        
        return $plugins;   
    }
}

function primeMoverMaybeLoadPluginManager()
{    
    $input_post = filter_input_array(INPUT_POST, FILTER_SANITIZE_STRING);
    $input_get = filter_input_array(INPUT_GET, FILTER_SANITIZE_STRING);
    if (!wp_doing_ajax() && isset($input_get['prime_mover_export_hash']) && isset($input_get['prime_mover_blogid'])) {
        return true;
    }
    if (wp_doing_ajax() && isset($input_post['action']) && in_array($input_post['action'], PRIME_MOVER_CORE_EXPORT_PROCESSES)) {
        return true;
    }
    
    $bypass_upload_plugin_control = false;
    if (defined('PRIME_MOVER_BYPASS_UPLOAD_PLUGIN_CONTROL') && true === PRIME_MOVER_BYPASS_UPLOAD_PLUGIN_CONTROL) {
        $bypass_upload_plugin_control = true;
    }
    if (wp_doing_ajax() && isset($input_post['action']) && in_array($input_post['action'], PRIME_MOVER_CORE_UPLOAD_PROCESSES) & false === $bypass_upload_plugin_control) {
        return true;
    }
    return false;
}

<?php
namespace Codexonics\PrimeMoverFramework\utilities;

/*
 * This file is part of the Codexonics.PrimeMoverFramework package.
 *
 * (c) Codexonics Ltd
 *
 * This package is Open Source Software. For the full copyright and license
 * information, please view the LICENSE file which was distributed with this
 * source code.
 */

use Codexonics\PrimeMoverFramework\classes\PrimeMoverSystemFunctions;
use WP_Error;
use ZipArchive;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Prime Mover System Check Utilities
 * Helper functionality for System check class
 *
 */
class PrimeMoverSystemCheckUtilities
{      
    private $system_functions;
    
    /**
     * Constructor
     * @param PrimeMoverSystemFunctions $system_functions
     */
    public function __construct(
        PrimeMoverSystemFunctions $system_functions
        ) 
    {
            $this->system_functions = $system_functions;
    }
    
    /**
     * Get system functions
     * @return \Codexonics\PrimeMoverFramework\classes\PrimeMoverSystemFunctions
     * @compatible 5.6
     */
    public function getSystemFunctions()
    {
        return $this->system_functions;
    }
    
    /**
     * Get System Initialization
     * @return \Codexonics\PrimeMoverFramework\classes\PrimeMoverSystemInitialization
     */
    public function getSystemInitialization()
    {
        return $this->getSystemFunctions()->getSystemInitialization();
    }
    
    /**
     * Get System authorization
     * @return \Codexonics\PrimeMoverFramework\classes\PrimeMoverSystemAuthorization
     */
    public function getSystemAuthorization()
    {
        return $this->getSystemFunctions()->getSystemAuthorization();
    }
    
    /**
     * Initialize hooks
     * @compatible 5.6
     * @tested Codexonics\PrimeMoverFramework\Tests\TestPrimeMoverSystemCheckUtilities::itAddsInitHoooks() (1.0.4 updated)
     */
    public function initHooks() 
    {
        if (! $this->getSystemAuthorization()->isUserAuthorized()) {
            return;
        }
        add_filter('prime_mover_footprint_keys', [ $this, 'addLegacyBaseURLtoFootPrint' ], 25, 2);        
        add_filter('prime_mover_validate_site_footprint_data', [ $this, 'validateLegacySiteIfBaseURLSet' ], 25, 2);
        add_filter('prime_mover_filter_replaceables', [ $this, 'replaceLegacyBaseUrls' ], 75, 2);   
        
        add_filter('prime_mover_filter_site_footprint', [ $this, 'addVersionToFootPrint' ], 25, 2);
        add_filter('prime_mover_footprint_keys', [ $this, 'addVersionKeysToFootPrint' ], 30, 2); 
        add_filter('prime_mover_validate_site_footprint_data', [ $this, 'validateVersionIfSet' ], 35, 2);
        
        add_action('prime_mover_after_actual_import', [$this, 'maybeDeactivateSomePlugins'], 10, 2);
    }
    
    /**
     * Maybe deactivate some plugins based on exported footprint config
     * @param array $ret
     * @param number $blogid_to_import
     * @return void
     */
    public function maybeDeactivateSomePlugins($ret = [], $blogid_to_import = 0)
    {
        if (! $this->getSystemAuthorization()->isUserAuthorized()) {
            return;
        }
        
        if (isset($ret['error']) || isset($ret['diff'])) {            
            return;
        }        
        
        if (! isset($ret['imported_package_footprint']['plugins'])) {
            return;
        }
        $source_site_active_plugins = $ret['imported_package_footprint']['plugins'];
        if (empty($source_site_active_plugins) || ! is_array($source_site_active_plugins)) {
            return;
        }  
        $source_activated = array_keys($source_site_active_plugins);
        $this->getSystemFunctions()->switchToBlog($blogid_to_import);
        
        wp_cache_delete('alloptions', 'options');
        $active_plugins = $this->getSystemFunctions()->getBlogOption($blogid_to_import, 'active_plugins');
       
        if ( ! is_array($active_plugins)) {
            return $ret;
        }

        foreach ($active_plugins as $k => $active_plugin) {           
            if ( ! in_array($active_plugin, $source_activated )) {
                deactivate_plugins($active_plugin, true, false);
            }
        }        
        $this->getSystemFunctions()->restoreCurrentBlog();
    }
  
    /**
     *Validate if version set in footprint is valid
     * @param bool $overall_valid
     * @param array $footprint_temp
     * @return boolean
     * @compatible 5.6
     */
    public function validateVersionIfSet($overall_valid = true, array $footprint_temp) 
    {
        if (! $this->getSystemAuthorization()->isUserAuthorized()) {
            return $overall_valid;
        }
        if (! isset($footprint_temp['prime_mover_plugin_version'])) {
            $overall_valid = false;
        }        
        return $overall_valid;
    }
    
    /**
     * Add version to footprint
     * @param array $footprint
     * @param int $blogid_to_export
     * @return array
     * @compatible 5.6
     */
    public function addVersionToFootPrint(array $footprint, $blogid_to_export = 0) 
    {
        if (! $this->getSystemAuthorization()->isUserAuthorized()) {
            $footprint;
        }
        $footprint['prime_mover_plugin_version'] = PRIME_MOVER_VERSION;        
        
        return $footprint;        
    }

    /**
     * Added version keys to footprint
     * @param array $footprint_keys
     * @param array $footprint
     * @return array
     * @compatible 5.6
     */
    public function addVersionKeysToFootPrint(array $footprint_keys, array $footprint)
    {
        if (! $this->getSystemAuthorization()->isUserAuthorized()) {
            return $footprint_keys;
        }
        if ( ! isset( $footprint['prime_mover_plugin_version'] ) ) {
            return $footprint_keys;
        }
        if (in_array( 'prime_mover_plugin_version', $footprint_keys )) {
            return $footprint_keys;
        }
        
        $footprint_keys[] = 'prime_mover_plugin_version';
        return $footprint_keys;
    }
    
    /**
     * Add in replaceables the legacy base URLS whenever applicable
     * @param array $replaceables
     * @param array $ret
     * @compatible 5.6
     */
    public function replaceLegacyBaseUrls( array $replaceables, array $ret) 
    {
        if (! $this->getSystemAuthorization()->isUserAuthorized()) {
            return $replaceables;
        }
        if ( empty( $ret['imported_package_footprint']['legacy_upload_information_url'] ) ) {
            return $replaceables;
        }
        if ( empty( $replaceables['wpupload_url']['replace'] ) ) {
            return $replaceables;
        }
        if ( ! empty( $replaceables['legacybase_url'] ) ) {
            return $replaceables;
        }
        
        $reference_index = array_search("wpupload_url",array_keys($replaceables));
        
        $offset = $reference_index + 1;
        $replaceables = array_slice($replaceables, 0, $offset, true) +
        array('legacybase_url' => array( 'search' => $ret['imported_package_footprint']['legacy_upload_information_url'], 'replace' => $replaceables['wpupload_url']['replace'] ) ) +
        array_slice($replaceables, $offset, NULL, true);
        
        return $replaceables;        
    }
    
     /**
     * Analyze if the site being exported uses legacy upload base URLs
     * @param int $blog_id
     * @return boolean
     * @compatible 5.6
     */
    public function isLegacyMultisiteBaseURL( $blog_id = 0) 
    {
        $legacy = false;
        if (! $this->getSystemAuthorization()->isUserAuthorized()) {
            return $legacy;
        }
        if ( ! $blog_id ) {
            return $legacy;
        }
        
        $this->getSystemFunctions()->switchToBlog($blog_id);
        if ( $this->getSystemFunctions()->getSiteOption( 'ms_files_rewriting' ) && defined( 'UPLOADS' ) ) {
            $legacy = true;
            $this->getSystemInitialization()->setLegacyMultisite($legacy);
        }  
        
        $this->getSystemFunctions()->restoreCurrentBlog();
        return $legacy;        
    }
    
    /**
     * Return legacy base URLs for old multisites
     * @param int $blog_id
     * @return string
     * @compatible 5.6
     */
    public function getLegacyBaseURL($blog_id = 0) 
    {
        $ret = '';
        if (! $this->getSystemAuthorization()->isUserAuthorized()) {
            return $ret;
        }
        if ( ! $blog_id ) {
            return $ret;
        }
        
        $this->getSystemFunctions()->switchToBlog($blog_id);
        $siteurl = get_option( 'siteurl' );
        if ( ! $siteurl ) {
            return $ret;
        }
        
        $this->getSystemFunctions()->restoreCurrentBlog();
        return trailingslashit( $siteurl ) . 'files';        
    }
    
    /**
     * Adds Legacy base URl to footprint config if site is legacy
     * @param array $footprint_keys
     * @param array $footprint
     * @return array
     * @compatible 5.6
     */
    public function addLegacyBaseURLtoFootPrint(array $footprint_keys, array $footprint) 
    {
        if (! $this->getSystemAuthorization()->isUserAuthorized()) {
            return $footprint_keys;
        }
        if ( ! $this->getSystemInitialization()->getLegacyMultisite()) {
            return $footprint_keys;
        }
        if ( ! isset( $footprint['legacy_upload_information_url'] ) ) {
            return $footprint_keys;
        }
        if (in_array( 'legacy_upload_information_url', $footprint_keys )) {
            return $footprint_keys;
        }
        
        $footprint_keys[] = 'legacy_upload_information_url';
        return $footprint_keys;
    }
    
    /**
     * 
     * @param bool $overall_valid
     * @param array $footprint_temp
     * @return boolean
     * @compatible 5.6
     */
    public function validateLegacySiteIfBaseURLSet($overall_valid = true, array $footprint_temp) 
    {
        if (! $this->getSystemAuthorization()->isUserAuthorized()) {
            return $overall_valid;
        }
        if ( ! $this->getSystemInitialization()->getLegacyMultisite()) {
            return $overall_valid;
        }
        if (! isset($footprint_temp['legacy_upload_information_url'])) {
            $overall_valid = false;
        }
        
        return $overall_valid;        
    }
    
    /**
     * Return MySQL executable based on base directory location
     * @param string $command
     * @return void|string
     * @tested PrimeMoverFramework\Tests\TestPrimeMoverSystemCheckUtilities::itGetsMySQLBaseDirExecutablePath() 
     * @tested PrimeMoverFramework\Tests\TestPrimeMoverSystemCheckUtilities::itReturnsNullWhenThereIsNoResult()
     * @tested PrimeMoverFramework\Tests\TestPrimeMoverSystemCheckUtilities::itReturnsEmptyWhenExecutableDoesNotExist()
     */
    public function getMySQLBaseDirExecutablePath($command = 'mysql', $is_windows = false)
    {
        global $wp_filesystem, $wpdb;
        $executable = '';
        $result = $wpdb->get_results("SHOW VARIABLES WHERE Variable_name = 'basedir'", ARRAY_N);
        if ( ! is_array($result) ) {
            return;
        }
        if (empty($result[0])) {
            return;
        }
        $data = $result[0];
        if ( ! is_array($data)) {
            return;
        }
        if ( empty($data[1]) ) {
            return;
        }
        $basedir = $data[1];
        $basedir = rtrim($basedir, DIRECTORY_SEPARATOR);
        if ($is_windows) {
            $command = $command . '.exe';
        }
        $path = $basedir . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . $command;
        if ($wp_filesystem->exists($path)) {
            $executable = $path;
        }
        return $executable;
    }
    
    /**
     * Process file helper of copyDir() method
     * @param string $source
     * @param string $destination
     * @param boolean $move
     * @param number $blog_id
     * @return boolean
     */
    protected function processFile($source = '', $destination = '', $move = false, $blog_id = 0)
    {
        if ( ! $source || ! $destination ) {
            return false;
        }
        global $wp_filesystem;
        
        $copy_result = false;
        $delete_result = false;
        
        if ($move) {          
            do_action('prime_mover_log_processed_events', "MOVING $source TO $destination", $blog_id, 'import', 'processFile', $this, true);
            $copy_result = $wp_filesystem->copy( $source, $destination, true, FS_CHMOD_FILE );            
        } else {            
            do_action('prime_mover_log_processed_events', "COPYING $source TO $destination", $blog_id, 'import', 'processFile', $this, true);
            $copy_result = $wp_filesystem->copy( $source, $destination, true, FS_CHMOD_FILE );
        }
        
        if ($copy_result && $move) {
            do_action('prime_mover_log_processed_events', "File $source SUCCESSFULY MOVED TO $destination", $blog_id, 'import', 'processFile', $this, true);
            $delete_result = $wp_filesystem->delete( $source, true);
        }
        
        if ($delete_result) {
            do_action('prime_mover_log_processed_events', "File $source SUCCESSFULY DELETED AFTER MOVING.", $blog_id, 'import', 'processFile', $this, true);
        }
        
        return $copy_result;
    }
    
    /**
     * Maybe test slow copy
     */
    protected function maybeTestSlowCopy()
    {
        $delay = 0;
        if (defined('PRIME_MOVER_TEST_SLOW_COPY') && PRIME_MOVER_TEST_SLOW_COPY) {
            $delay = (int)PRIME_MOVER_TEST_SLOW_COPY;
        }
        if ($delay) {
            $this->getSystemInitialization()->setProcessingDelay($delay, true);
        }
    }
    
    /**
     * Cross platform compatible copy dir function
     * Derived as improvement from WordPress core version:
     * Source: https://developer.wordpress.org/reference/functions/copy_dir/
     * @param string $from
     * @param string $to
     * @param array $skip_list
     * @param array $excluded_filetypes
     * @param boolean $copy_by_parts
     * @param boolean $move
     * @param number $start
     * @param number $blog_id
     * @param number $processed
     * @param boolean $delete_source
     * @return \WP_Error|number|boolean|\WP_Error|number|boolean
     */
    public function copyDir( $from = '', $to = '', $skip_list = [], $excluded_filetypes = [], $copy_by_parts = false, $move = false, $start = 0, $blog_id = 0, $processed = 0, $delete_source = true) 
    {
        global $wp_filesystem;        
        $dirlist = $wp_filesystem->dirlist($from);       
        
        $from = rtrim($from, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $to   = rtrim($to, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        
        $escape = DIRECTORY_SEPARATOR;
        if ('\\' === DIRECTORY_SEPARATOR) {
            $escape = '\\\\';
        }
      
        foreach ( (array) $dirlist as $filename => $fileinfo ) {
            $this->maybeTestSlowCopy();
            $filename = (string)$filename;
            if ( in_array( $filename, $skip_list, true ) ) {
                do_action('prime_mover_log_processed_events', "$filename is in skip list, skipping copy.", $blog_id, 'import', 'copyDir', $this, true);
                $processed++;
                continue;
            }
            if ( 'f' == $fileinfo['type'] ) {                
                $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                if (in_array($ext, $excluded_filetypes, true)) {
                    do_action('prime_mover_log_processed_events', "$ext is skip extensions, skipping copy.", $blog_id, 'import', 'copyDir', $this, true);
                    $processed++;
                    continue;
                }             
                
                if ( ! $this->processFile($from . $filename, $to . $filename, $move, $blog_id) ) {                    
                    do_action('prime_mover_log_processed_events', 'ERROR copying file ' . $from . $filename . ", retrying with improved permissions.", $blog_id, 'import', 'copyDir', $this, true);
                    $wp_filesystem->chmod( $to . $filename, FS_CHMOD_FILE );
                    if ( ! $this->processFile($from . $filename, $to . $filename, $move, $blog_id) ) {
                        do_action('prime_mover_log_processed_events', 'STILL HAVING ERROR copying file ' . $from . $filename . " , bailing out.", $blog_id, 'import', 'copyDir', $this, true);
                        return new WP_Error( 'copy_failed_copy_dir', __( 'Could not copy file.' ), $to . $filename );
                    }
                } else {
                          
                    $processed++;
                    $retry_timeout = apply_filters('prime_mover_retry_timeout_seconds', PRIME_MOVER_RETRY_TIMEOUT_SECONDS, 'copyDir');
                    if ($copy_by_parts && ((microtime(true) - $start) > $retry_timeout)) {                                               
                        do_action('prime_mover_log_processed_events', "$retry_timeout seconds time out reached, retrying for another copying requests. In this batch, $processed has been copied.", $blog_id, 'import', 'copyDir', $this);
                        $processed = (int)$processed;
                        return $processed;
                    }
                    
                }
            } elseif ( 'd' == $fileinfo['type'] ) {
                if ( ! $wp_filesystem->is_dir( $to . $filename ) ) {
                    if ( ! $wp_filesystem->mkdir( $to . $filename, FS_CHMOD_DIR ) ) {                        
                        do_action('prime_mover_log_processed_events', 'ERROR: Unable to create directory: ' . $to . $filename . " as requisite for copying, bail out.", $blog_id, 'import', 'copyDir', $this, true);
                        return new WP_Error( 'mkdir_failed_copy_dir', __( 'Could not create directory.' ), $to . $filename );
                    } else {
                        
                        if ($copy_by_parts) {                            
                            $processed++;
                        }
                    }
                } else {
 
                    if ($copy_by_parts) {
                        $processed++;
                    }
                }
                $sub_skip_list = array();
                foreach ( $skip_list as $skip_item ) {
                    if ( 0 === strpos( $skip_item, $filename . DIRECTORY_SEPARATOR ) ) {                        
                        $sub_skip_list[] = preg_replace( '!^' . preg_quote( $filename, '!' ) . $escape . '!i', '', $skip_item );
                    }
                }                
                $result = $this->copyDir( $from . $filename, $to . $filename, $sub_skip_list, $excluded_filetypes, $copy_by_parts, $move, $start, $blog_id, $processed, $delete_source);                  
                if ( is_wp_error( $result ) || is_integer($result) && $result > 0) {                    
                    do_action('prime_mover_log_processed_events', 'ERROR: copyDir FROM ' . $from . $filename . ' TO ' . $to . $filename, $blog_id, 'import', 'copyDir', $this, true);
                    return $result;
                } 
                if (true === $result && true === $delete_source) {
                    do_action('prime_mover_log_processed_events',  'Copydir success FROM ' . $from . $filename . ' TO ' . $to . $filename . ' , deleting source.', $blog_id, 'import', 'copyDir', $this, true);
                    $wp_filesystem->delete($from . $filename, true);
                }
            }
        }        
        return true;
    }
   
    /**
     * Resumable zip extractor
     * @param string $zipfile
     * @param string $extraction_path
     * @param number $start
     * @param number $index
     * @param number $bytes_offset
     * @param array $return
     * @param boolean $shell
     * @param string $mode
     * @param number $blogid
     * @return array
     */
    protected function resumableZipExtractor($zipfile = '', $extraction_path = '', $start = 0, $index = 0, $bytes_offset = 0, $return = [],
        $shell = false, $mode = '', $blogid = 0)
    {
        $zip = new ZipArchive();
        if (true !== $zip->open($zipfile)) {
            $return['error'] = sprintf(esc_html__('%s Error opening zip path', 'prime-mover'), $mode);
            return $return;
        }
        
        $zip = $this->getSystemInitialization()->setEncryptionPassword($zip);
        $extraction_failed = sprintf(esc_html__('%s Extraction failed.', 'prime-mover'), $mode);
        
        $total_numfiles_zip = $zip->numFiles;
        $return['total_numfiles_zip'] = $total_numfiles_zip;
        $retry_timeout = apply_filters('prime_mover_retry_timeout_seconds', PRIME_MOVER_RETRY_TIMEOUT_SECONDS, 'resumableZipExtractor');
        
        for($i = $index; $i < $total_numfiles_zip; $i++) {
            $result = false;
            $resource = null;
            $statindex = $zip->statindex($i);
            $size = $statindex['size'];
            $name = $zip->getNameIndex($i);
            
            do_action('prime_mover_log_processed_events', "Extracting from main package: " . $name . " to $extraction_path", $blogid, 'import', 'resumableZipExtractor', $this, true);
            
            $path = $extraction_path . $name;
            $directory = rtrim($name, '/');
            if ($directory !== $name ) {
                $result = wp_mkdir_p($path);
                continue;
            }
            
            $use_extract_to = true;
            $chunkSize = $size;
            if ($size > 1048576) {
                $use_extract_to = false;
                $chunkSize = 1048576;
            }
            
            if ( ! $use_extract_to ) {
                $resource = $zip->getStream($name);
                if ( ! is_resource($resource) ) {
                    $use_extract_to = true;
                    unset($resource);
                }
            }
            
            if ($use_extract_to) {
                $result = $zip->extractTo($extraction_path, [$name]);
                $finished = microtime(true) - $start;
                if ($result && $finished > $retry_timeout && false === $shell) {
                    
                    $return['media_zip_last_index'] = $i;
                    $return['zip_bytes_offset'] = 0;
                    
                    do_action('prime_mover_log_processed_events', "Zip extraction retry needed on index $i for file $name", $blogid, 'import', 'resumableZipExtractor', $this, true);
                    
                    return $return;
                }
                
            } else {
                $mode = "wb";
                if ($bytes_offset) {
                    $mode = "ab";
                }
                do_action('prime_mover_log_processed_events', "Opening file $name in $mode for writing.", $blogid, 'import', 'resumableZipExtractor', $this, true);
                $unzipped = fopen($path, $mode);
                if (! is_resource($unzipped)) {
                    $return['error'] = esc_html__("Target path cannot be written", 'prime-mover');
                    return $return;
                }
                if (! is_resource($resource) ) {
                    $return['error'] = esc_html__("Invalid zip stream resource", 'prime-mover');
                    return $return;
                }
                $seek_position = 0;
                if ($bytes_offset) {
                    $seek_position = $bytes_offset;
                }
                while (!feof($resource)) {
                    if ( ! $chunkSize ) {
                        break;
                    }
                    $chunk = fread($resource, $chunkSize);
                    if (false === $chunk) {
                        do_action('prime_mover_log_processed_events', "Fread error detected on seek position $seek_position for entry $name", $blogid, 'import', 'resumableZipExtractor', $this, true);
                    }
                    $current_position = ftell($resource);
                    if (false === $current_position) {
                        do_action('prime_mover_log_processed_events', "Ftell error detected on seek position $seek_position for entry $name", $blogid, 'import', 'resumableZipExtractor', $this, true);
                    }
                    if ($seek_position && $current_position <= $seek_position) {
                        unset($chunk);
                        continue;
                    }
                    if(false !== $chunk) {
                        $result = fwrite($unzipped, $chunk);
                    } else {
                        do_action('prime_mover_log_processed_events', "Missed write error on seek position $seek_position for entry $name", $blogid, 'import', 'resumableZipExtractor', $this, true);
                    }
                    $finished = microtime(true) - $start;
                    if ($finished > $retry_timeout && false === $shell) {
                        $return['media_zip_last_index'] = $i;
                        $return['zip_bytes_offset'] = $current_position;
                        
                        do_action('prime_mover_log_processed_events', "Zip extraction retry needed on index $i and last position $current_position for file $name", $blogid, 'import', 'resumableZipExtractor', $this, true);
                        return $return;
                    }
                }
                
                $result = fclose($unzipped);
            }
            
            if ($result) {
                $bytes_offset = 0;
                
            } else {
                $error = $zip->getStatusString();
                do_action('prime_mover_log_processed_events', "Some $mode extraction error found.", $blogid, 'import', 'resumableZipExtractor', $this);
                if ($error) {
                    $extraction_failed = $extraction_failed . ' ' . $error;
                }
                
                $return['error'] = $extraction_failed;
                if (is_resource($zip)) {
                    $zip->close();
                }
                
                return $return;
            }
        }
        
        $return['media_zip_extraction_done'] = true;
        return $return;
    }
    
    /**
     * Extract zip by parts
     * @param string $media_path
     * @param array $ret
     * @param string $extraction_path
     * @param number $blogid_to_import
     * @param number $extract_start
     * @param string $mode
     * @param boolean $shell
     * @return array
     */
    public function primeMoverExtractZipByParts($media_path = '', $ret = [], $extraction_path = '', $blogid_to_import = 0, $extract_start = 0, $mode = '', $shell = false)
    {
        $return = [];
        if ( ! $mode ) {
            $mode = esc_html__('Media', 'prime-mover');
        }
        if ( ! $media_path ) {
            $return['error'] = sprintf(esc_html__('%s archive path does not exist', 'prime-mover'), $mode);
            return $return;
        }
        if ( ! $extraction_path) {
            $return['error'] = sprintf(esc_html__('%s extraction path does not exist', 'prime-mover'), $mode);
            return $return;
        }        
        
        $index = 0;
        if ( ! empty($ret['media_zip_last_index'])) {
            $index = (int) $ret['media_zip_last_index'];
        }
        
        $bytes_offset = 0;
        if ( ! empty($ret['zip_bytes_offset'])) {
            $bytes_offset = (int) $ret['zip_bytes_offset'];            
        }
        
        return $this->resumableZipExtractor($media_path, $extraction_path, $extract_start, $index, $bytes_offset, $return, $shell, $mode, $blogid_to_import);
    }    
}
